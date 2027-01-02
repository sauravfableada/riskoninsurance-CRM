<?php

namespace App\Http\Controllers;

use App\Models\WhatsappConfig;
use App\Models\WhatsappLog;
use App\Models\WhatsappMessageTemplate;
use App\Services\WhatsAppService;
use App\Services\WhatsAppMetaTemplateCreator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class WhatsappConfigController extends Controller
{
    private function whatsappApiClient(bool $verifySsl = true)
    {
        $client = Http::timeout(20)
            ->withOptions([
                'proxy' => '',
                'curl' => [
                    CURLOPT_PROXY => '',
                ],
            ])
            ->retry(1, 250);

        if (!$verifySsl || app()->environment(['local', 'development'])) {
            $client = $client->withoutVerifying();
        }

        return $client;
    }

    private function whatsappApiRequest(string $businessAccountId, string $accessToken)
    {
        try {
            return $this->whatsappApiClient()->get("https://graph.facebook.com/v19.0/{$businessAccountId}/message_templates", [
                'access_token' => $accessToken,
                'limit' => 100,
            ]);
        } catch (\Throwable $e) {
            if (!str_contains(strtolower($e->getMessage()), 'ssl certificate')) {
                throw $e;
            }

            return $this->whatsappApiClient(false)->get("https://graph.facebook.com/v19.0/{$businessAccountId}/message_templates", [
                'access_token' => $accessToken,
                'limit' => 100,
            ]);
        }
    }

    public function show()
    {
        $config = WhatsappConfig::first();

        return response()->json($config);
    }

    public function store(Request $request)
    {
        $userId = Auth::id();

        $config = WhatsappConfig::first();

        // Validation: App Secret is required only when it doesn't exist yet
        $rules = [
            'app_id' => 'required|string',
            'phone_number_id' => 'required|string',
            'business_account_id' => 'required|string',
            'access_token' => 'required|string',
            'webhook_url' => 'nullable|string',
        ];

        if (!$config || !$config->app_secret) {
            $rules['app_secret'] = 'required|string';
        } else {
            $rules['app_secret'] = 'nullable|string';
        }

        $data = $request->validate($rules);

        if (!$config) {
            $data['created_by'] = $userId;
            $data['modified_by'] = $userId;
            $config = WhatsappConfig::create($data);
        } else {
            if (!empty($data['app_secret'])) {
                $config->app_secret = $data['app_secret'];
            }

            $config->fill(collect($data)->except('app_secret')->toArray());
            $config->modified_by = $userId;
            $config->save();
        }

        try {
            $sync = $this->whatsappApiRequest($config->business_account_id, $config->access_token);
            if ($sync->successful()) {
                $this->upsertMetaTemplates($sync->json('data') ?? []);
            }
        } catch (\Throwable $e) {
            // Keep config save successful even if Meta template sync fails.
        }

        return response()->json(['status' => 'ok']);
    }

    private function upsertMetaTemplates(array $data): void
    {
        foreach ($data as $tpl) {
            // Only create / update core template fields.
            // Do NOT touch use_for_module or is_active so manual mappings stay intact.
            $template = WhatsappMessageTemplate::firstOrNew([
                'name' => $tpl['name'] ?? '',
            ]);

            $template->language = $tpl['language'] ?? $template->language;
            $template->status = $tpl['status'] ?? $template->status;
            $template->category = $tpl['category'] ?? $template->category;
            $template->components_json = $tpl['components'] ?? $template->components_json;

            $template->save();
        }
    }

    /**
     * Refresh WhatsApp message templates from Meta API and store in DB.
     */
    public function refreshTemplates()
    {
        $config = WhatsappConfig::first();

        if (!$config || !$config->access_token || !$config->business_account_id) {
            return response()->json([
                'message' => 'WhatsApp configuration is incomplete. Please save App ID, Business Account ID and Access Token first.',
            ], 422);
        }

        try {
            $response = $this->whatsappApiRequest($config->business_account_id, $config->access_token);
        } catch (\Throwable $e) {
            if (app()->environment(['local', 'development'])) {
                return response()->json([
                    'message' => 'WhatsApp API could not be reached from local. Showing cached templates from database.',
                    'warning' => true,
                    'templates' => WhatsappMessageTemplate::visibleForSettings()->orderBy('name')->get(),
                ]);
            }

            return response()->json([
                'message' => 'Failed to contact WhatsApp API.',
            ], 500);
        }

        if (!$response->successful()) {
            $apiError = $response->json('error.message') ?: ('HTTP ' . $response->status());
            if (app()->environment(['local', 'development'])) {
                return response()->json([
                    'message' => 'WhatsApp API error (' . $apiError . '). Showing cached templates from database.',
                    'warning' => true,
                    'details' => $response->json(),
                    'templates' => WhatsappMessageTemplate::visibleForSettings()->orderBy('name')->get(),
                ]);
            }

            return response()->json([
                'message' => 'WhatsApp API error: ' . $apiError,
                'details' => $response->json(),
            ], $response->status());
        }

        $this->upsertMetaTemplates($response->json('data') ?? []);

        $templates = WhatsappMessageTemplate::visibleForSettings()->orderBy('name')->get();

        return response()->json([
            'message' => 'Templates refreshed successfully.',
            'templates' => $templates,
        ]);
    }

    public function createTemplate(Request $request, WhatsAppMetaTemplateCreator $creator)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $data = $request->validate([
            'name' => ['required','string','max:60','regex:/^[a-z][a-z0-9_]*$/'],
            'language' => ['required','string','max:10','regex:/^[a-z]{2}(_[A-Z]{2})?$/'],
            'category' => 'required|in:UTILITY,MARKETING',
            'body' => 'required|string|max:1024',
            'document_header' => 'nullable|boolean',
        ]);
        $result = $creator->create($data);
        return response()->json($result, !empty($result['success']) ? 200 : 422);
    }

    /**
     * Update "Use For Module" mapping for a template.
     */
    public function updateTemplateModule(WhatsappMessageTemplate $template, Request $request)
    {
        $data = $request->validate([
            'use_for_module' => 'nullable|string|max:255',
        ]);

        $module = $data['use_for_module'] ?? null;
        if (filled($module)) {
            WhatsappMessageTemplate::where('id', '!=', $template->id)
                ->whereRaw('LOWER(TRIM(use_for_module)) = ?', [strtolower(trim((string) $module))])
                ->update(['use_for_module' => null]);
        }

        $template->use_for_module = $module;
        $template->save();

        return response()->json(['status' => 'ok']);
    }

    /**
     * Update active / inactive status for a template.
     */
    public function updateTemplateStatus(WhatsappMessageTemplate $template, Request $request)
    {
        $data = $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $template->is_active = (bool) $data['is_active'];
        $template->save();

        return response()->json(['status' => 'ok']);
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'to_number' => 'required|string',
            'template_name' => 'required|string',
            'variables' => 'nullable|array',
            'module' => 'nullable|string',
            'module_id' => 'nullable|integer',
        ]);

        $businessApiEnabled = (\App\Models\Setting::where('key', 'whatsapp_integration_enabled')->value('value') ?? '0') === '1';

        if (!$businessApiEnabled) {
            $branchId = 1;
            $row = \App\Services\PersonalWhatsAppService::forBranch($branchId);
            if ($row->isPersonalSelected()) {
                $live = \App\Services\PersonalWhatsAppService::liveStatus($row);
                if (!($live['connected'] ?? false)) {
                    return response()->json(['success' => false, 'message' => $live['message'] ?? 'Personal WhatsApp is not connected.'], 422);
                }

                $text = implode(' ', array_map('strval', $data['variables'] ?? []));
                if ($text === '') {
                    $text = (string) $data['template_name'];
                }

                $result = \App\Services\PersonalWhatsAppQuota::send($branchId, function () use ($row, $data, $text) {
                    return app(\App\Services\WhatsappSessionService::class)->sendMessage($row->sessionId(), $data['to_number'], $text);
                });

                if (!empty($result['limit_reached'])) {
                    return response()->json(['success' => false, 'limit_reached' => true, 'message' => $result['message'] ?? 'Daily limit reached.'], 429);
                }

                if (!empty($result['success'])) {
                    WhatsappLog::create([
                        'to_number' => $data['to_number'],
                        'template_name' => 'personal_whatsapp',
                        'module' => $data['module'] ?? null,
                        'module_id' => $data['module_id'] ?? null,
                        'variables' => $data['variables'] ?? [],
                        'status' => 'sent',
                        'error_message' => null,
                        'meta_message_id' => $result['message_id'] ?? null,
                        'sent_by' => auth()->id(),
                    ]);
                }

                return response()->json([
                    'success' => !empty($result['success']),
                    'message' => !empty($result['success']) ? 'Message sent successfully.' : ($result['message'] ?? 'Failed to send message.'),
                ], !empty($result['success']) ? 200 : 500);
            }
        }

        $service = app(WhatsAppService::class);

        if (!$service->isConfigured()) {
            return response()->json(['success' => false, 'message' => 'WhatsApp is not configured.'], 422);
        }

        $sent = $service->sendTemplate(
            $data['to_number'],
            $data['template_name'],
            $data['variables'] ?? [],
            $data['module'] ?? null,
            $data['module_id'] ?? null
        );

        return response()->json([
            'success' => $sent,
            'message' => $sent ? 'Message sent successfully.' : 'Failed to send message.',
        ], $sent ? 200 : 500);
    }

    public function logs(Request $request)
    {
        $logs = WhatsappLog::with('sender')
            ->when($request->module, fn($query) => $query->where('module', $request->module))
            ->latest()
            ->paginate(20);

        return response()->json($logs);
    }
}
