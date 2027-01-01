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
        $rule = WhatsappEventAutomation::where('event_key', $event)->first();
        if (!$rule?->is_enabled) {
            Log::info('WhatsApp automation skipped because rule is disabled or missing', ['event' => $event, 'record_id' => $recordId]);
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
        $businessApiEnabled = (Setting::where('key', 'whatsapp_integration_enabled')->value('value') ?? '0') === '1';

        if ($phone) {
            if ($businessApiEnabled && $rule->meta_enabled) {
                try {
                    $template = $this->resolveMetaTemplate($event, $rule);
                    if ($template) {
                        $alreadySent = $event === 'policy_created' && $recordId && WhatsappLog::where('module', $event)->where('module_id', $recordId)->where('to_number', $phone)->where('template_name', $template->name)->where('status', 'sent')->exists();
                        if (!$alreadySent) {
                            $params = $this->metaParameters($event, $values, $template);
                            if ($event === 'policy_created' && $resolvedPdf && $this->templateHasDocumentHeader($template)) {
                                app(WhatsAppService::class)->sendDocumentTemplate($phone, $template->name, $params, $resolvedPdf['path'], $event, $recordId, $resolvedPdf['disk']);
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
                        $fallbackText = $this->render($rule->personal_template ?: WhatsappEventAutomation::defaults($event)[0], $values);
                        app(WhatsAppService::class)->sendText($phone, $fallbackText, $event, $recordId);
                    }
                } catch (\Throwable $e) { Log::warning('WhatsApp event Meta send failed', ['event'=>$event,'error'=>$e->getMessage()]); }
            }
            if (!$businessApiEnabled && $rule->personal_enabled) {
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
            if ($businessApiEnabled && $rule->meta_enabled) {
                try {
                    $template = $this->resolveMetaTemplate($event, $rule, $teamEvent);
                    if ($template) {
                        app(WhatsAppService::class)->sendTemplate($staffPhone, $template->name, $this->metaParameters($event, $staffValues, $template, $teamEvent), $event, $recordId);
                    }
                } catch (\Throwable $e) { Log::warning('WhatsApp event Meta staff send failed', ['event'=>$event,'error'=>$e->getMessage()]); }
            }
            if (!$businessApiEnabled && $rule->personal_enabled) {
                $messageTemplate = $teamEvent
                    ? ($rule->staff_template ?: WhatsappEventAutomation::teamDefaults($event)[0])
                    : ($rule->personal_template ?: WhatsappEventAutomation::defaults($event)[0]);
                $this->sendPersonal($staffPhone, $this->render($messageTemplate, $staffValues));
            }
        }
    }

    private function resolveMetaTemplate(string $event, WhatsappEventAutomation $rule, bool $teamRecipient = false): ?\App\Models\WhatsappMessageTemplate
    {
        $configuredName = $teamRecipient ? $rule->meta_staff_template_name : $rule->meta_template_name;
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

        $mapped = \App\Models\WhatsappMessageTemplate::query()
            ->whereRaw('LOWER(TRIM(use_for_module)) = ?', [strtolower($event)])
            ->where('is_active', true)
            ->whereRaw('UPPER(TRIM(status)) = ?', ['APPROVED'])
            ->first();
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
        $components = is_array($template->components_json) ? $template->components_json : [];
        foreach ($components as $component) {
            if (strtoupper((string)($component['type'] ?? '')) !== 'BODY') continue;
            $bodyText = (string)($component['text'] ?? '');
            preg_match_all('/\{\{\s*(\d+)\s*\}\}/', $bodyText, $matches);
            $placeholderNumbers = array_values(array_unique(array_map('intval', $matches[1] ?? [])));
            sort($placeholderNumbers, SORT_NUMERIC);
            $examples = data_get($component, 'example.body_text.0', []);
            $reverse = array_flip(WhatsAppMetaTemplateCreator::SAMPLES);
            if ($placeholderNumbers === []) return [];
            if (is_array($examples) && count($examples) === count($placeholderNumbers) && $examples !== []) {
                $keys = array_map(fn ($sample) => $reverse[(string)$sample] ?? null, $examples);
                if (!in_array(null, $keys, true)) {
                    return array_map(fn ($key) => (string)($values[$key] ?? ''), $keys);
                }
            }
            break;
        }

        $keys = $teamRecipient ? match ($event) {
            'followup_created' => ['recipient_name', 'recipient_role', 'client_name', 'date', 'purpose', 'notes', 'priority', 'status', 'company_name'],
            'meeting_created' => ['recipient_name', 'recipient_role', 'client_name', 'title', 'date', 'meeting_type', 'location', 'agenda', 'status', 'company_name'],
            default => ['recipient_name', 'recipient_role', 'client_name', 'company_name'],
        } : match ($event) {
            'policy_created' => ['client_name', 'policy_number', 'premium_amount', 'expiry_date', 'company_name'],
            'policy_expiring' => ['client_name', 'policy_type', 'policy_number', 'insurance_company', 'days_remaining_text', 'expiry_date', 'premium_amount', 'company_name'],
            'followup_created' => ['client_name', 'date', 'purpose', 'notes', 'priority', 'status', 'staff_name', 'company_name'],
            'meeting_created' => ['client_name', 'title', 'date', 'meeting_type', 'location', 'agenda', 'status', 'staff_name', 'company_name'],
            'birthday', 'anniversary' => ['client_name', 'occasion_date', 'company_name'],
            default => ['client_name', 'company_name'],
        };
        return array_map(fn (string $key) => (string) ($values[$key] ?? ''), $keys);
    }

    private function normalize(?string $phone): ?string
    {
        if (!$phone) return null;
        $number = preg_replace('/\D+/', '', $phone);
        if (strlen($number) === 10) $number = '91'.$number;
        return preg_match('/^[1-9]\d{7,14}$/', $number) ? $number : null;
    }
}
