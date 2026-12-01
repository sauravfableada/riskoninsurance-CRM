<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Policy;
use App\Models\RiskonClaim;
use App\Models\User;
use App\Models\VehiclePolicyModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RiskonClaimController extends Controller
{
    private const STATUSES = ['Processed', 'Query', 'Closed', 'Rejected'];
    private const VEHICLE_FIELDS = [
        'registration' => 'Registration number',
        'model' => 'Vehicle model',
        'engine' => 'Engine number',
        'chassis' => 'Chassis number',
    ];

    public function __construct()
    {
        $this->middleware(function (Request $request, $next) {
            abort_unless($request->user() instanceof User, 403);

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $claims = RiskonClaim::with(['customer', 'policy'])
            ->whereHas('customer', fn ($query) => $query->visibleToUser())
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('incident_date', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('incident_date', '<=', $date))
            ->orderByDesc('incident_date')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('riskon-claim.index', compact('claims'));
    }

    public function create()
    {
        return view('riskon-claim.create', [
            'parties' => Customer::visibleToUser()->orderBy('name')->get(['id', 'name']),
            'statuses' => self::STATUSES,
            'vehicleFields' => self::VEHICLE_FIELDS,
        ]);
    }

    public function history(Customer $customer)
    {
        abort_unless(Customer::visibleToUser()->whereKey($customer->id)->exists(), 404);

        return response()->json([
            'party' => $customer->only(['name', 'phone', 'email', 'address']),
            'policies' => $this->policyHistory($customer->id),
        ]);
    }

    public function store(Request $request)
    {
        $claim = $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'policy_id' => ['required', 'integer'],
            'incident_date' => ['required', 'date_format:Y-m-d'],
            'reference' => ['nullable', 'string', 'max:255'],
            'vehicle' => ['required', 'array:registration,model,engine,chassis'],
            'vehicle.*' => ['nullable', 'string', 'max:255'],
        ]);

        abort_unless(Customer::visibleToUser()->whereKey($claim['customer_id'])->exists(), 404);

        if (!$this->partyPolicies($claim['customer_id'])->whereKey($claim['policy_id'])->exists()) {
            throw ValidationException::withMessages(['policy_id' => 'Select a policy belonging to this party.']);
        }

        $this->saveEntry($request, fn () => RiskonClaim::create($claim));

        return redirect()->route('riskon-claim.index')->with('success', 'Riskon claim created.');
    }

    public function show(RiskonClaim $riskonClaim)
    {
        $this->ensureVisible($riskonClaim);
        $riskonClaim->load(['customer', 'policy', 'entries']);

        return view('riskon-claim.show', [
            'claim' => $riskonClaim,
            'policies' => $this->policyHistory($riskonClaim->customer_id),
            'statuses' => self::STATUSES,
            'vehicleFields' => self::VEHICLE_FIELDS,
        ]);
    }

    public function storeEntry(Request $request, RiskonClaim $riskonClaim)
    {
        $this->ensureVisible($riskonClaim);
        $this->saveEntry($request, fn () => $riskonClaim);

        return redirect()->route('riskon-claim.show', $riskonClaim)->with('success', 'Claim update added.');
    }

    public function download(Request $request, RiskonClaim $riskonClaim, int $entry, int $attachment)
    {
        $this->ensureVisible($riskonClaim);
        $file = $riskonClaim->entries()->findOrFail($entry)->attachments[$attachment] ?? null;
        $disk = Storage::disk('local');
        abort_unless($file && $disk->exists($file['path']), 404);

        if ($request->boolean('preview') && $file['kind'] === 'photos') {
            return $disk->response($file['path'], null, [
                'Content-Type' => $file['mime'],
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $disk->download($file['path'], $file['name'], [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function ensureVisible(RiskonClaim $claim): void
    {
        abort_unless($claim->customer()->visibleToUser()->exists(), 404);
    }

    private function partyPolicies(int $customerId)
    {
        return Policy::query()->where('holder_id', $customerId)->whereNull('deleted_at');
    }

    private function policyHistory(int $customerId)
    {
        $policies = $this->partyPolicies($customerId)->with(['company:id,name', 'policyType:id,name'])
            ->orderByDesc('start_date')->orderByDesc('id')->get();
        $vehicles = VehiclePolicyModel::whereIn('policy_id', $policies->modelKeys())->get()->keyBy('policy_id');

        return $policies->map(function (Policy $policy) use ($vehicles) {
            $vehicle = $vehicles->get($policy->id);

            return [
                'id' => $policy->id,
                'number' => $policy->policy_number_no,
                'company' => $policy->company?->name,
                'type' => $policy->policyType?->name,
                'start_date' => $policy->start_date,
                'end_date' => $policy->end_date,
                'vehicle' => [
                    'registration' => $vehicle?->vehicle_reg_no ?: $policy->vehicle_registration_number,
                    'model' => $vehicle?->vehicle_model ?: $policy->vehicle_model,
                    'engine' => $vehicle?->engine_no ?: $policy->engine_number,
                    'chassis' => $vehicle?->chassis_no ?: $policy->chassis_number,
                ],
            ];
        });
    }

    private function saveEntry(Request $request, callable $getClaim): void
    {
        $entry = $request->validate([
            'entry_date' => ['required', 'date_format:Y-m-d'],
            'received_date' => ['nullable', 'date_format:Y-m-d'],
            'submitted_date' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('received_date'), ['after_or_equal:received_date'])],
            'status' => ['required', Rule::in(self::STATUSES)],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'notes' => ['nullable', 'string', 'max:30000'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,txt,jpeg,png,webp', 'max:10240'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:10240'],
        ]);

        $attachments = [];
        $disk = Storage::disk('local');

        try {
            DB::transaction(function () use ($request, $getClaim, $entry, $disk, &$attachments) {
                $claim = $getClaim();

                foreach (['documents', 'photos'] as $kind) {
                    foreach ($request->file($kind, []) as $upload) {
                        $path = $disk->putFile("riskon-claims/{$claim->id}", $upload);
                        if ($path === false) {
                            throw new RuntimeException('Could not store a claim attachment.');
                        }

                        $attachments[] = [
                            'path' => $path,
                            'name' => $upload->getClientOriginalName(),
                            'kind' => $kind,
                            'mime' => $kind === 'photos' ? $upload->getMimeType() : null,
                        ];
                    }
                }

                $claim->entries()->create([
                    'entry_date' => $entry['entry_date'],
                    'received_date' => $entry['received_date'] ?? null,
                    'submitted_date' => $entry['submitted_date'] ?? null,
                    'status' => $entry['status'],
                    'amount' => $entry['amount'] ?? null,
                    'notes' => $entry['notes'] ?? null,
                    'attachments' => $attachments,
                ]);
            });
        } catch (Throwable $exception) {
            $disk->delete(array_column($attachments, 'path'));
            throw $exception;
        }
    }
}
