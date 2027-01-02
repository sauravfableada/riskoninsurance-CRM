<?php

namespace App\Services;

use App\Models\PersonalWhatsAppSetting;
use App\Models\Policy;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsappLog;
use App\Models\WhatsappEventAutomation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class WhatsappEventDispatcher
{
    public function send(string $event, ?string $phone, array $values, ?int $recordId = null, ?string $pdfPath = null, array $staff = []): void
    {
        $businessApiEnabled = (Setting::where('key', 'whatsapp_integration_enabled')->value('value') ?? '0') === '1';
        $rule = WhatsappEventAutomation::where('event_key', $event)->first();
        $mappedBusinessTemplate = $businessApiEnabled ? $this->resolveMappedModuleTemplate($event) : null;
        $allowBusinessSend = $businessApiEnabled && (($rule?->is_enabled && $rule?->meta_enabled) || $mappedBusinessTemplate !== null);
        $allowPersonalSend = !$businessApiEnabled && (bool) ($rule?->is_enabled && $rule?->personal_enabled);

        if (!$allowBusinessSend && !$allowPersonalSend) {
            Log::info('WhatsApp automation skipped because rule is disabled or missing', [
                'event' => $event,
                'record_id' => $recordId,
                'business_api_enabled' => $businessApiEnabled,
            ]);
            return;
        }

        $resolvedPdf = $this->resolvePdf($pdfPath);
        $phone = $this->normalize($phone);
        $company = Setting::where('key', 'company_name')->value('value') ?: config('app.name');
        $values['company_name'] = $company;
        $values['staff_name'] = $values['staff_name'] ?? '';
        if ($event === 'policy_created') {
            $values = array_merge($values, [
                'firm_name'=>$company,
                'transaction_type'=>'Policy',
                'invoice_amount'=>(string)($values['premium_amount'] ?? ''),
                'transaction_balance'=>(string)($values['premium_amount'] ?? ''),
                'invoice_no'=>(string)($values['policy_number'] ?? ''),
                'customer_name'=>(string)($values['client_name'] ?? 'Client'),
            ]);
        }

        if ($phone) {
            if ($allowBusinessSend) {
                try {
                    $template = $this->resolveMetaTemplate($event, $rule) ?: $mappedBusinessTemplate;
                    if ($template) {
                        $alreadySent = $event === 'policy_created' && $recordId && WhatsappLog::where('module', $event)->where('module_id', $recordId)->where('to_number', $phone)->where('template_name', $template->name)->where('status', 'sent')->exists();
                        if (!$alreadySent) {
                            $params = $this->metaParameters($event, $values, $template);
                            if ($this->templateHasDocumentHeader($template)) {
                                if ($resolvedPdf) {
                                    app(WhatsAppService::class)->sendDocumentTemplate($phone, $template->name, $params, $resolvedPdf['path'], $event, $recordId, $resolvedPdf['disk']);
                                } else {
                                    $pdfBytes = $this->buildFallbackPolicyPdfBytes($event, $values, $recordId);
                                    $fileSlug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string) ($values['policy_number'] ?? $recordId ?? 'document'));
                                    app(WhatsAppService::class)->sendDocumentBytes($phone, $template->name, $params, $pdfBytes, "Policy_{$fileSlug}.pdf", $event, $recordId);
                                }
                            } else {
                                app(WhatsAppService::class)->sendTemplate($phone, $template->name, $params, $event, $recordId);
                            }
                        }
                    } else {
                        Log::warning('WhatsApp Meta send: no approved template configured for event; attempting direct text fallback', [
                            'event' => $event,
                            'record_id' => $recordId,
                            'to' => $phone,
                        ]);
                        $fallbackText = $this->render($rule?->personal_template ?: WhatsappEventAutomation::defaults($event)[0], $values);
                        app(WhatsAppService::class)->sendText($phone, $fallbackText, $event, $recordId);
                    }
                } catch (\Throwable $e) { Log::warning('WhatsApp event Meta send failed', ['event'=>$event,'error'=>$e->getMessage()]); }
            }
            if ($allowPersonalSend) {
                $alreadySent = $event === 'policy_created' && $recordId && WhatsappLog::where('module', $event)->where('module_id', $recordId)->where('to_number', $phone)->where('template_name', 'personal_whatsapp')->where('status', 'sent')->exists();
                if (!$alreadySent) {
                    $this->sendPersonal(
                        $phone,
                        $this->render($rule->personal_template ?: WhatsappEventAutomation::defaults($event)[0], $values),
                        $pdfPath,
                        null,
                        false,
                        $event === 'policy_created' ? $event : null,
                        $event === 'policy_created' ? $recordId : null
                    );
                }
            }
        } else {
            Log::warning('WhatsApp event skipped because client phone number is missing or invalid', [
                'event' => $event,
                'record_id' => $recordId,
            ]);
        }
        $teamEvent = in_array($event, ['followup_created', 'meeting_created'], true);
        $staffRecipients = collect($staff)->filter();
        if ($teamEvent) {
            $admins = User::query()->where('is_active', true)->get()->filter(fn (User $user) => $user->isAdmin());
            $staffRecipients = $staffRecipients->merge($admins);
        }

        foreach ($staffRecipients->unique('id') as $user) {
            if (!$user instanceof User) continue;
            $roleLabel = $user->isAdmin()
                ? 'Admin'
                : (in_array(strtolower((string) $user->type), ['sub_agent', 'sub_agents', 'sub-agent'], true) ? 'Sub-agent' : 'Staff');
            $staffValues = array_merge($values, [
                'staff_name' => $user->name,
                'recipient_name' => $user->name,
                'recipient_role' => $roleLabel,
            ]);
            $staffPhone = $this->normalize($user->whatsapp ?: $user->phone);
            if (!$staffPhone) continue;
            if ($allowBusinessSend && $rule?->meta_enabled) {
                try {
                    $template = $this->resolveMetaTemplate($event, $rule, $teamEvent);
                    if ($template) {
                        app(WhatsAppService::class)->sendTemplate($staffPhone, $template->name, $this->metaParameters($event, $staffValues, $template, $teamEvent), $event, $recordId);
                    }
                } catch (\Throwable $e) { Log::warning('WhatsApp event Meta staff send failed', ['event'=>$event,'error'=>$e->getMessage()]); }
            }
            if ($allowPersonalSend) {
                $messageTemplate = $teamEvent
                    ? ($rule->staff_template ?: WhatsappEventAutomation::teamDefaults($event)[0])
                    : ($rule->personal_template ?: WhatsappEventAutomation::defaults($event)[0]);
                $this->sendPersonal($staffPhone, $this->render($messageTemplate, $staffValues));
            }
        }
    }

    private function resolveMappedModuleTemplate(string $event): ?\App\Models\WhatsappMessageTemplate
    {
        return \App\Models\WhatsappMessageTemplate::query()
            ->whereRaw('LOWER(TRIM(use_for_module)) = ?', [strtolower($event)])
            ->where('is_active', true)
            ->whereRaw('UPPER(TRIM(status)) = ?', ['APPROVED'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();
    }

    private function resolveMetaTemplate(string $event, ?WhatsappEventAutomation $rule, bool $teamRecipient = false): ?\App\Models\WhatsappMessageTemplate
    {
        $configuredName = $teamRecipient ? $rule?->meta_staff_template_name : $rule?->meta_template_name;
        if (filled($configuredName)) {
            $tpl = \App\Models\WhatsappMessageTemplate::where('name', $configuredName)
                ->where('is_active', true)
                ->whereRaw('UPPER(status) = ?', ['APPROVED'])
                ->first();
            if ($tpl) {
                return $tpl;
            }
        }

        if ($teamRecipient) {
            return null;
        }

        $mapped = $this->resolveMappedModuleTemplate($event);
        if ($mapped) {
            return $mapped;
        }

        return \App\Models\WhatsappMessageTemplate::query()
            ->where('name', 'like', $event . '%')
            ->where('is_active', true)
            ->whereRaw('UPPER(TRIM(status)) = ?', ['APPROVED'])
            ->orderBy('id')
            ->first();
    }

    private function buildFallbackPolicyPdfBytes(string $event, array $values, ?int $recordId = null): string
    {
        try {
            if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
                $company = e((string) ($values['company_name'] ?? 'Riskon Insurance'));
                $client = e((string) ($values['client_name'] ?? 'Client'));
                $policyNo = e((string) ($values['policy_number'] ?? $recordId ?? '-'));
                $policyType = e((string) ($values['policy_type'] ?? 'Insurance'));
                $insurer = e((string) ($values['insurance_company'] ?? '-'));
                $premium = e((string) ($values['premium_amount'] ?? '-'));
                $startDate = e((string) ($values['start_date'] ?? '-'));
                $expiryDate = e((string) ($values['expiry_date'] ?? '-'));

                $html = "<div style='font-family:DejaVu Sans,sans-serif;padding:24px;'>"
                    . "<h2 style='margin:0 0 8px;color:#0f172a;'>{$company}</h2>"
                    . "<p style='margin:0 0 18px;color:#475569;font-size:13px;'>Policy Summary (" . e($event) . ")</p>"
                    . "<table width='100%' cellpadding='8' cellspacing='0' border='1' style='border-collapse:collapse;border-color:#cbd5e1;font-size:13px;'>"
                    . "<tr><th align='left' width='38%'>Client Name</th><td>{$client}</td></tr>"
                    . "<tr><th align='left'>Policy Number</th><td>{$policyNo}</td></tr>"
                    . "<tr><th align='left'>Policy Type</th><td>{$policyType}</td></tr>"
                    . "<tr><th align='left'>Insurance Company</th><td>{$insurer}</td></tr>"
                    . "<tr><th align='left'>Premium Amount</th><td>INR {$premium}</td></tr>"
                    . "<tr><th align='left'>Start Date</th><td>{$startDate}</td></tr>"
                    . "<tr><th align='left'>Expiry Date</th><td>{$expiryDate}</td></tr>"
                    . "</table>"
                    . "<p style='margin-top:18px;color:#64748b;font-size:11px;'>Generated automatically by {$company} CRM.</p>"
                    . "</div>";

                return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->output();
            }
        } catch (\Throwable $e) {
            Log::warning('DomPDF fallback generation failed; using minimal PDF bytes', ['error' => $e->getMessage()]);
        }

        return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 200 200]/Parent 2 0 R>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000054 00000 n \n0000000103 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n169\n%%EOF";
    }

    private function templateHasDocumentHeader(\App\Models\WhatsappMessageTemplate $template): bool
    {
        $components = is_array($template->components_json) ? $template->components_json : [];
        foreach ($components as $component) {
            if (strtoupper((string) ($component['type'] ?? '')) === 'HEADER'
                && strtoupper((string) ($component['format'] ?? '')) === 'DOCUMENT') {
                return true;
            }
        }

        return false;
    }

    private function resolvePdf(?string $pdfPath): ?array
    {
        if (!$pdfPath) {
            return null;
        }
        $candidates = array_values(array_unique([$pdfPath, 'policies/' . basename($pdfPath)]));
        foreach (['public', 'local'] as $disk) {
            foreach ($candidates as $candidate) {
                if (Storage::disk($disk)->exists($candidate)) {
                    return ['disk' => $disk, 'path' => $candidate];
                }
            }
        }
        return null;
    }

    private function sendPersonal(string $phone, string $message, ?string $pdfPath = null, ?array $documentTemplateVars = null, bool $requireDocumentEnabled = false, ?string $logEvent = null, ?int $recordId = null): void
    {
        try {
            $branchId = 1;
            $row = PersonalWhatsAppService::forBranch($branchId);
            if (!$row->isPersonalSelected()) {
                Log::warning('Personal WhatsApp send skipped: send_method is not personal', ['event' => $logEvent, 'record_id' => $recordId]);
                return;
            }
            if ($requireDocumentEnabled && !$row->document_enabled) {
                Log::warning('Personal WhatsApp send skipped: document_enabled is disabled', ['event' => $logEvent, 'record_id' => $recordId]);
                return;
            }
            if ($documentTemplateVars !== null) $message = PersonalWhatsAppService::fillTemplate($row->templateText(), $documentTemplateVars);
            $live = PersonalWhatsAppService::liveStatus($row);
            if (!($live['connected'] ?? false)) {
                Log::warning('Personal WhatsApp send skipped: session not connected', [
                    'event' => $logEvent,
                    'record_id' => $recordId,
                    'state' => $live['state'] ?? null,
                    'message' => $live['message'] ?? null,
                ]);
                return;
            }
            $resolvedPdf = $this->resolvePdf($pdfPath);
            $result = PersonalWhatsAppQuota::send($branchId, function () use ($row, $phone, $message, $resolvedPdf) {
                if ($resolvedPdf) {
                    $bytes = Storage::disk($resolvedPdf['disk'])->get($resolvedPdf['path']);
                    return app(WhatsappSessionService::class)->sendDocument($row->sessionId(), $phone, 'data:application/pdf;base64,'.base64_encode($bytes), basename($resolvedPdf['path']), $message, 'application/pdf');
                }
                return app(WhatsappSessionService::class)->sendMessage($row->sessionId(), $phone, $message);
            });
            if ($logEvent === 'policy_created' && $recordId && !empty($result['success'])) {
                WhatsappLog::create([
                    'to_number' => $phone,
                    'template_name' => 'personal_whatsapp',
                    'module' => $logEvent,
                    'module_id' => $recordId,
                    'variables' => ['document' => $pdfPath],
                    'status' => 'sent',
                    'error_message' => null,
                    'meta_message_id' => $result['message_id'] ?? null,
                    'sent_by' => auth()->id(),
                ]);
            } elseif (empty($result['success'])) {
                Log::warning('WhatsApp event Personal send failed', [
                    'event' => $logEvent,
                    'module_id' => $recordId,
                    'error' => $result['message'] ?? $result['error'] ?? 'Bridge did not confirm the send.',
                ]);
            }
        } catch (\Throwable $e) { Log::warning('WhatsApp event Personal send failed', ['error'=>$e->getMessage()]); }
    }

    private function render(string $template, array $values): string
    {
        $map = [];
        foreach ($values as $key => $value) {
            $key = (string) $key;
            $value = (string) ($value ?? '');
            $map['{'.strtolower($key).'}'] = $value;
            $map['{'.ucwords(str_replace('_', ' ', $key)).'}'] = $value;
            $map['{'.str_replace(' ', '_', ucwords(str_replace('_', ' ', $key))).'}'] = $value;
        }
        return strtr($template, $map);
    }

    private function metaParameters(string $event, array $values, \App\Models\WhatsappMessageTemplate $template, bool $teamRecipient = false): array
    {
        $defaultKeys = $teamRecipient ? match ($event) {
            'followup_created' => ['recipient_name', 'recipient_role', 'client_name', 'date', 'purpose', 'notes', 'priority', 'status', 'company_name'],
            'meeting_created' => ['recipient_name', 'recipient_role', 'client_name', 'title', 'date', 'meeting_type', 'location', 'agenda', 'status', 'company_name'],
            default => ['recipient_name', 'recipient_role', 'client_name', 'company_name'],
        } : match ($event) {
            'policy_created' => ['client_name', 'policy_number', 'policy_type', 'insurance_company', 'premium_amount', 'start_date', 'expiry_date', 'company_name'],
            'policy_expiring' => ['client_name', 'policy_type', 'policy_number', 'insurance_company', 'days_remaining_text', 'expiry_date', 'premium_amount', 'company_name'],
            'followup_created' => ['client_name', 'date', 'purpose', 'notes', 'priority', 'status', 'staff_name', 'company_name'],
            'meeting_created' => ['client_name', 'title', 'date', 'meeting_type', 'location', 'agenda', 'status', 'staff_name', 'company_name'],
            'birthday', 'anniversary' => ['client_name', 'occasion_date', 'company_name'],
            default => ['client_name', 'company_name'],
        };

        $components = is_array($template->components_json) ? $template->components_json : [];
        foreach ($components as $component) {
            if (strtoupper((string) ($component['type'] ?? '')) !== 'BODY') continue;
            $bodyText = (string) ($component['text'] ?? '');

            // Check positional placeholders {{1}}, {{2}}, ...
            preg_match_all('/\{\{\s*(\d+)\s*\}\}/', $bodyText, $matches, PREG_OFFSET_CAPTURE);
            if (!empty($matches[1])) {
                $placeholderNumbers = array_values(array_unique(array_map(fn ($m) => (int) $m[0], $matches[1])));
                sort($placeholderNumbers, SORT_NUMERIC);
                $expectedCount = count($placeholderNumbers);

                $examples = data_get($component, 'example.body_text.0', []);
                $reverse = array_flip(WhatsAppMetaTemplateCreator::SAMPLES);
                if (is_array($examples) && count($examples) === $expectedCount && $examples !== []) {
                    $keys = array_map(fn ($sample) => $reverse[(string) $sample] ?? null, $examples);
                    if (!in_array(null, $keys, true)) {
                        return array_map(fn ($key) => (string) ($values[$key] ?? '-'), $keys);
                    }
                }

                // Infer each positional variable from preceding text in template body, falling back to unused default keys.
                $usedKeys = [];
                $resolved = [];
                foreach ($placeholderNumbers as $idx => $num) {
                    $pattern = '/\{\{\s*' . $num . '\s*\}\}/';
                    $snippet = '';
                    if (preg_match($pattern, $bodyText, $m, PREG_OFFSET_CAPTURE)) {
                        $offset = $m[0][1];
                        $snippet = strtolower(substr($bodyText, max(0, $offset - 60), min(60, $offset)));
                    }
                    $key = $this->inferKeyFromSnippet($snippet, $event, $usedKeys);
                    if ($key === null) {
                        foreach ($defaultKeys as $candidate) {
                            if (!in_array($candidate, $usedKeys, true)) {
                                $key = $candidate;
                                break;
                            }
                        }
                    }
                    $usedKeys[] = $key;
                    $resolved[] = (string) ($key ? ($values[$key] ?? '-') : '-');
                }

                return $resolved;
            }

            // Check named placeholders {{client_name}}, {{policy_number}}, ...
            preg_match_all('/\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/', $bodyText, $namedMatches);
            $namedParams = array_values(array_unique($namedMatches[1] ?? []));
            if (!empty($namedParams)) {
                $namedValues = [];
                foreach ($namedParams as $paramName) {
                    $lower = strtolower($paramName);
                    $namedValues[$paramName] = (string) ($values[$lower] ?? $values[$paramName] ?? '-');
                }
                return $namedValues;
            }

            return [];
        }

        return array_map(fn (string $key) => (string) ($values[$key] ?? '-'), $defaultKeys);
    }

    private function inferKeyFromSnippet(string $snippet, string $event, array $usedKeys): ?string
    {
        $rules = [
            'policy_number' => ['policy no', 'policy number', 'policy #'],
            'policy_type' => ['policy type', 'plan type', 'coverage type', 'insurance type'],
            'insurance_company' => ['insurance company', 'insurer', 'company name'],
            'premium_amount' => ['premium', 'amount', '₹', 'rs'],
            'start_date' => ['start date', 'starts', 'commencement', 'from date'],
            'expiry_date' => ['expir', 'end date', 'renewal date', 'due date', 'valid till'],
            'days_remaining_text' => ['remaining', 'days left', 'expires in'],
            'client_name' => ['dear ', 'hello ', 'hi ', 'customer', 'client', 'proposer', 'holder'],
            'company_name' => ['regards', 'team ', 'from ', 'contact '],
            'purpose' => ['purpose'],
            'notes' => ['note'],
            'priority' => ['priority'],
            'status' => ['status'],
            'staff_name' => ['assigned', 'staff', 'agent'],
            'title' => ['meeting:', 'title'],
            'location' => ['location', 'link'],
            'agenda' => ['agenda'],
            'occasion_date' => ['occasion'],
            'date' => ['date'],
        ];

        foreach ($rules as $key => $needles) {
            if (in_array($key, $usedKeys, true)) continue;
            foreach ($needles as $needle) {
                if (str_contains($snippet, $needle)) {
                    return $key;
                }
            }
        }

        return null;
    }

    private function normalize(?string $phone): ?string
    {
        if (!$phone) return null;
        $number = preg_replace('/\D+/', '', $phone);
        if (strlen($number) === 11 && str_starts_with($number, '0')) {
            $number = substr($number, 1);
        }
        if (strlen($number) === 10) $number = '91'.$number;
        return preg_match('/^[1-9]\d{7,14}$/', $number) ? $number : null;
    }
}
