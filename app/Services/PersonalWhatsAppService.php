<?php

namespace App\Services;

use App\Models\PersonalWhatsAppSetting;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Free Personal WhatsApp via local Baileys bridge (whatsapp-session-server).
 */
class PersonalWhatsAppService
{
    public const BASE_URL = 'local-baileys';

    private static bool $autoStartAttempted = false;

    public static function forBranch(int $branchId): PersonalWhatsAppSetting
    {
        PersonalWhatsAppSetting::ensureTable();

        return PersonalWhatsAppSetting::firstOrCreate(
            ['branch_id' => $branchId],
            [
                'send_method' => PersonalWhatsAppSetting::SEND_API,
                'message_template' => PersonalWhatsAppSetting::DEFAULT_TEMPLATE,
                'send_to_party' => true,
                'copy_to_self' => false,
                'attach_pdf' => true,
                'api_url' => self::BASE_URL,
            ]
        );
    }

    public static function isPersonalSelected(int $branchId): bool
    {
        PersonalWhatsAppSetting::ensureTable();

        $row = PersonalWhatsAppSetting::where('branch_id', $branchId)->first();

        return $row ? $row->isPersonalSelected() : false;
    }

    public static function publicPayload(PersonalWhatsAppSetting $row, ?array $live = null): array
    {
        return [
            'id' => $row->id,
            'branch_id' => $row->branch_id,
            'send_method' => $row->send_method ?: PersonalWhatsAppSetting::SEND_API,
            'has_token' => $row->hasCredentials(),
            'connected_phone' => ! empty($live['connected']) ? ($live['phone'] ?? $row->connected_phone) : null,
            'message_template' => $row->templateText(),
            ...$row->notificationSettings(),
            'send_to_party' => (bool) $row->send_to_party,
            'copy_to_self' => (bool) $row->copy_to_self,
            'attach_pdf' => (bool) $row->attach_pdf,
            'connected' => (bool) ($live['connected'] ?? false),
            'state' => $live['state'] ?? 'notAuthorized',
            'bridge_online' => (bool) ($live['bridge_online'] ?? false),
            'qr' => $live['qr'] ?? null,
            'message' => $live['message'] ?? null,
            'daily_usage' => PersonalWhatsAppQuota::usage((int) $row->branch_id),
        ];
    }

    private static function bridge(): WhatsappSessionService
    {
        return app(WhatsappSessionService::class);
    }

    public static function ensureSessionRow(PersonalWhatsAppSetting $row): PersonalWhatsAppSetting
    {
        $sessionId = $row->sessionId();
        if ($row->instance_id !== $sessionId || $row->api_url !== self::BASE_URL) {
            $row->instance_id = $sessionId;
            $row->api_url = self::BASE_URL;
            if (empty($row->api_token) || $row->api_token === 'wasender') {
                $row->api_token = 'local-bridge';
            }
            $row->save();
        }

        return $row;
    }

    public static function ensureBridgeOnline(): array
    {
        $bridge = self::bridge();
        if ($bridge->isServiceOnline()) {
            return ['online' => true, 'message' => null];
        }

        if (self::$autoStartAttempted) {
            return ['online' => false, 'message' => 'WhatsApp bridge is offline.'];
        }

        self::$autoStartAttempted = true;
        $restart = $bridge->restartServer();
        $online = ! empty($restart['bridgeOnline']) || $bridge->isServiceOnline();

        return [
            'online' => $online,
            'message' => $restart['message'] ?? null,
        ];
    }

    public static function connect(PersonalWhatsAppSetting $row): array
    {
        $row->send_method = PersonalWhatsAppSetting::SEND_PERSONAL;
        $row = self::ensureSessionRow($row);

        $bridge = self::bridge();
        $bridgeState = self::ensureBridgeOnline();
        if (! $bridgeState['online']) {
            return [
                'success' => false,
                'message' => $bridgeState['message'] ?: 'WhatsApp bridge could not start automatically. Check whatsapp-session-server/server.log or cron setup.',
                'bridge_online' => false,
            ];
        }

        $init = $bridge->initSession($row->sessionId());
        if (($init['status'] ?? '') === 'error') {
            return [
                'success' => false,
                'message' => $init['message'] ?? 'Could not start WhatsApp session.',
                'bridge_online' => true,
            ];
        }

        $status = $init;
        if (empty($status['qr']) && ($status['status'] ?? '') !== 'connected' && empty($status['is_connected'])) {
            for ($i = 0; $i < 4; $i++) {
                usleep(400000);
                $nextStatus = $bridge->getSessionStatus($row->sessionId());
                if (($nextStatus['status'] ?? '') !== 'error') {
                    $status = $nextStatus;
                }
                if (! empty($status['qr']) || ($status['status'] ?? '') === 'connected' || ! empty($status['is_connected'])) {
                    break;
                }
            }
        }

        return self::mapBridgeStatus($row, $status, true);
    }

    public static function liveStatus(PersonalWhatsAppSetting $row): array
    {
        $bridge = self::bridge();
        $online = $bridge->isServiceOnline();
        if (! $online && $row->isPersonalSelected()) {
            $online = self::ensureBridgeOnline()['online'];
        }
        if (! $online) {
            return [
                'connected' => false,
                'state' => 'bridgeOffline',
                'phone' => null,
                'bridge_online' => false,
                'qr' => null,
                'message' => 'WhatsApp bridge offline. Click Connect / show QR to start it automatically.',
            ];
        }

        if (! $row->isPersonalSelected()) {
            return [
                'connected' => false,
                'state' => 'notConfigured',
                'phone' => null,
                'bridge_online' => true,
                'qr' => null,
                'message' => 'Select Personal WhatsApp, then click Connect.',
            ];
        }

        $row = self::ensureSessionRow($row);
        $status = $bridge->getSessionStatus($row->sessionId());

        return self::mapBridgeStatus($row, $status, false);
    }

    private static function mapBridgeStatus(PersonalWhatsAppSetting $row, array $status, bool $fromConnect): array
    {
        $state = strtolower((string) ($status['status'] ?? 'unknown'));
        $connected = ! empty($status['is_connected'])
            || in_array($state, ['connected', 'open', 'ready'], true);
        $phone = $status['phone'] ?? null;
        if (is_string($phone) && $phone !== '') {
            $phone = preg_replace('/[^0-9]/', '', $phone) ?: $phone;
        } else {
            $phone = $connected ? $row->connected_phone : null;
        }

        if ($connected && $phone && $phone !== $row->connected_phone) {
            $row->connected_phone = $phone;
            $row->save();
        } elseif (! $connected && in_array($state, ['disconnected', 'logged_out'], true) && ! empty($row->connected_phone)) {
            $row->connected_phone = null;
            $row->save();
        }

        $qr = $status['qr'] ?? null;
        if (is_string($qr) && $qr !== '' && ! str_starts_with($qr, 'data:image')) {
            $qr = 'data:image/png;base64,' . $qr;
        }

        return [
            'success' => true,
            'connected' => $connected,
            'already_logged' => $connected,
            'state' => $connected ? 'authorized' : ($qr ? 'qr_ready' : $state),
            'phone' => $connected ? $phone : null,
            'bridge_online' => true,
            'qr' => $connected ? null : $qr,
            'message' => $connected
                ? 'Connected'
                : ($qr ? 'Scan the QR from WhatsApp -> Linked devices.' : ($status['message'] ?? ($fromConnect ? 'Waiting for QR...' : 'Click Connect to generate QR.'))),
        ];
    }

    public static function qr(PersonalWhatsAppSetting $row): array
    {
        $row->send_method = PersonalWhatsAppSetting::SEND_PERSONAL;
        $connect = self::connect($row);
        if (! ($connect['success'] ?? true) && empty($connect['qr']) && empty($connect['connected'])) {
            return [
                'success' => false,
                'message' => $connect['message'] ?? 'Could not load QR code.',
            ];
        }

        if (! empty($connect['connected'])) {
            return [
                'success' => true,
                'already_logged' => true,
                'connected' => true,
                'phone' => $connect['phone'] ?? $row->connected_phone,
                'message' => 'Already connected.',
            ];
        }

        if (! empty($connect['qr'])) {
            return [
                'success' => true,
                'already_logged' => false,
                'qr' => $connect['qr'],
                'message' => $connect['message'] ?? null,
            ];
        }

        $live = self::liveStatus($row);
        if (! empty($live['connected'])) {
            return [
                'success' => true,
                'already_logged' => true,
                'connected' => true,
                'phone' => $live['phone'] ?? $row->connected_phone,
                'message' => 'Already connected.',
            ];
        }
        if (! empty($live['qr'])) {
            return [
                'success' => true,
                'already_logged' => false,
                'qr' => $live['qr'],
            ];
        }

        return [
            'success' => false,
            'message' => $live['message'] ?? $connect['message'] ?? 'Could not load QR code.',
        ];
    }

    public static function logout(PersonalWhatsAppSetting $row): array
    {
        $row = self::ensureSessionRow($row);
        $bridge = self::bridge();
        if ($bridge->isServiceOnline()) {
            $bridge->deleteSession($row->sessionId());
        }
        $row->connected_phone = null;
        $row->save();

        return [
            'success' => true,
            'message' => 'Logged out.',
        ];
    }

    public static function sendSaleMessage(
        int $branchId,
        string $toPhone,
        array $vars,
        ?array $documentMeta = null,
        bool $reserveQuota = true
    ): array {
        $row = self::forBranch($branchId);
        if (! $row->isPersonalSelected()) {
            return ['success' => false, 'skipped' => true, 'message' => 'Personal WhatsApp is not selected.'];
        }

        if ($row->document_enabled === false) {
            return ['success' => false, 'skipped' => true, 'message' => 'Personal WhatsApp document messages are disabled.'];
        }

        $live = self::liveStatus($row);
        if (! ($live['connected'] ?? false)) {
            return ['success' => false, 'message' => 'Personal WhatsApp is not connected. Click Connect and scan the QR.'];
        }

        $text = self::fillTemplate($row->templateText(), $vars);

        $executeSend = function () use ($row, $toPhone, $text, $documentMeta, $live): array {
            $results = [];

            if ($row->send_to_party) {
                $results[] = self::deliver($row, $toPhone, $text, $documentMeta, (bool) $row->attach_pdf, false);
            }

            if ($row->copy_to_self && ! empty($live['phone'])) {
                $results[] = self::deliver($row, (string) $live['phone'], $text, $documentMeta, (bool) $row->attach_pdf, false);
            }

            $ok = collect($results)->contains(fn ($r) => ! empty($r['success']));
            $pdfOk = collect($results)->contains(fn ($r) => ! empty($r['pdf']));

            return [
                'success' => $ok,
                'pdf' => $pdfOk,
                'message' => $ok
                    ? ($pdfOk ? 'WhatsApp sent with PDF.' : (data_get($results, '0.message') ?: 'Message sent.'))
                    : (data_get($results, '0.message') ?: 'Send failed.'),
                'results' => $results,
            ];
        };

        if ($reserveQuota) {
            return PersonalWhatsAppQuota::send($branchId, $executeSend);
        }

        return $executeSend();
    }

    public static function sendNotification(PersonalWhatsAppSetting $row, string $phone, string $message): array
    {
        return self::deliver($row, $phone, $message, null, false);
    }

    public static function fillTemplate(string $template, array $vars): string
    {
        $firmName = (string) ($vars['firm_name'] ?? $vars['company_name'] ?? '');
        $customerName = (string) ($vars['customer_name'] ?? $vars['client_name'] ?? '');
        $invoiceNo = (string) ($vars['invoice_no'] ?? $vars['policy_number'] ?? '');
        $map = [
            '{Firm_Name}' => $firmName,
            '{firm_name}' => $firmName,
            '{Company_Name}' => $firmName,
            '{company_name}' => $firmName,
            '{Transaction_Type}' => (string) ($vars['transaction_type'] ?? 'Invoice'),
            '{transaction_type}' => (string) ($vars['transaction_type'] ?? 'Invoice'),
            '{Invoice_Amount}' => (string) ($vars['invoice_amount'] ?? ''),
            '{invoice_amount}' => (string) ($vars['invoice_amount'] ?? ''),
            '{Transaction_Balance}' => (string) ($vars['transaction_balance'] ?? ''),
            '{transaction_balance}' => (string) ($vars['transaction_balance'] ?? ''),
            '{Invoice_No}' => $invoiceNo,
            '{invoice_no}' => $invoiceNo,
            '{Policy_Number}' => $invoiceNo,
            '{policy_number}' => $invoiceNo,
            '{Expiry_Date}' => (string) ($vars['expiry_date'] ?? ''),
            '{expiry_date}' => (string) ($vars['expiry_date'] ?? ''),
            '{Policy_Expiry_Date}' => (string) ($vars['expiry_date'] ?? ''),
            '{Customer_Name}' => $customerName,
            '{customer_name}' => $customerName,
            '{Client_Name}' => $customerName,
            '{client_name}' => $customerName,
        ];

        return strtr($template, $map);
    }

    public static function documentVars($record, $customer, string $transactionType = 'Invoice', ?array $documentMeta = null): array
    {
        $firmName = Setting::where('key', 'company_name')->value('value') ?: config('app.name', 'Fablead CRM');
        $rawTotal = (float) ($record->grand_total ?? $record->total_amount ?? $record->amount ?? 0);
        $total = number_format($rawTotal, 2);

        if (isset($documentMeta['pending'])) {
            $pending = number_format((float) $documentMeta['pending'], 2);
        } elseif (isset($record->pending_amount)) {
            $pending = number_format((float) $record->pending_amount, 2);
        } elseif (isset($record->paid_amount)) {
            $pending = number_format(max(0, $rawTotal - (float) $record->paid_amount), 2);
        } elseif (strtolower((string) ($record->status ?? '')) === 'paid') {
            $pending = number_format(0, 2);
        } else {
            $pending = $total;
        }

        $docNo = $record->number ?? $record->invoice_no ?? $record->quotation_no ?? $record->id;

        return [
            'firm_name' => $firmName,
            'transaction_type' => $transactionType,
            'invoice_amount' => $total,
            'transaction_balance' => $pending,
            'invoice_no' => (string) $docNo,
            'customer_name' => (string) ($customer->name ?? 'Customer'),
        ];
    }

    private static function deliver(PersonalWhatsAppSetting $row, string $phone, string $text, ?array $documentMeta, bool $attachPdf, bool $consumeQuota = true): array
    {
        $to = self::toNumber($phone);
        if (! $to) {
            return ['success' => false, 'message' => 'Invalid phone number.'];
        }

        $sessionId = $row->sessionId();
        $bridge = self::bridge();

        if ($attachPdf) {
            $pdf = self::sendPdfDocument($row, $to, $text, $documentMeta, $consumeQuota);
            if (! empty($pdf['success'])) {
                return ['success' => true, 'message' => 'Sent with PDF.', 'pdf' => true];
            }
            if (! empty($pdf['limit_reached'])) {
                return $pdf;
            }
            Log::warning('Personal WhatsApp PDF send failed; falling back to text', [
                'to' => $to,
                'error' => $pdf['message'] ?? 'unknown',
            ]);
        }

        $sendText = fn () => $bridge->sendMessage($sessionId, $to, $text);
        $msg = $consumeQuota
            ? PersonalWhatsAppQuota::send((int) $row->branch_id, $sendText)
            : $sendText();

        if (! ($msg['success'] ?? false)) {
            return [
                'success' => false,
                'pdf' => false,
                'limit_reached' => ! empty($msg['limit_reached']),
                'message' => $msg['message'] ?? 'Send failed.',
            ];
        }

        if ($attachPdf) {
            $fileLabel = (string) data_get($documentMeta, 'file_name', 'document.pdf');
            $pdf = self::sendPdfDocument($row, $to, $fileLabel, $documentMeta, false);
            if (! empty($pdf['success'])) {
                return ['success' => true, 'message' => 'WhatsApp sent with PDF.', 'pdf' => true];
            }

            return [
                'success' => true,
                'pdf' => false,
                'message' => 'Message sent, but the PDF could not be attached.',
            ];
        }

        return ['success' => true, 'pdf' => false, 'message' => 'Message sent.'];
    }

    private static function sendPdfDocument(PersonalWhatsAppSetting $row, string $to, string $caption, ?array $documentMeta, bool $consumeQuota = true): array
    {
        $fileName = (string) data_get($documentMeta, 'file_name', 'document.pdf');
        if (! str_ends_with(strtolower($fileName), '.pdf')) {
            $fileName .= '.pdf';
        }
        $fileName = preg_replace('/[^A-Za-z0-9._-]/', '_', $fileName) ?: 'document.pdf';
        $caption = mb_substr($caption, 0, 1024);

        $bytes = self::documentPdfBytes($documentMeta);
        if ($bytes === null || $bytes === '') {
            return ['success' => false, 'message' => 'PDF file was not found.'];
        }

        $dataUri = 'data:application/pdf;base64,' . base64_encode($bytes);
        $sendDoc = fn () => self::bridge()->sendDocument($row->sessionId(), $to, $dataUri, $fileName, $caption, 'application/pdf');
        $res = $consumeQuota
            ? PersonalWhatsAppQuota::send((int) $row->branch_id, $sendDoc)
            : $sendDoc();

        if ($res['success'] ?? false) {
            return ['success' => true, 'message' => 'Sent with PDF.'];
        }

        return [
            'success' => false,
            'limit_reached' => ! empty($res['limit_reached']),
            'message' => $res['message'] ?? 'Could not attach PDF.',
        ];
    }

    public static function servePublicInvoice(string $token, string $file)
    {
        $file = basename($file);
        if (! preg_match('/^(invoice|quotation|estimate)_[\w.-]+\.pdf$/i', $file)) {
            abort(404);
        }
        if (! hash_equals(self::documentPublicToken($file), $token)) {
            abort(404);
        }

        $path = Storage::disk('public')->path('wa-documents/' . $file);
        if (! is_file($path)) {
            $path = public_path('wa-invoices' . DIRECTORY_SEPARATOR . $file);
        }
        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $file . '"',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public static function documentPublicToken(string $fileName): string
    {
        return substr(hash_hmac('sha256', $fileName, (string) config('app.key')), 0, 24);
    }

    private static function documentPdfBytes(?array $documentMeta): ?string
    {
        $rawBytes = data_get($documentMeta, 'bytes');
        if (is_string($rawBytes) && $rawBytes !== '') {
            return $rawBytes;
        }

        $relative = (string) data_get($documentMeta, 'relative_path', '');
        if ($relative !== '' && Storage::disk('public')->exists($relative)) {
            return Storage::disk('public')->get($relative);
        }

        $local = (string) data_get($documentMeta, 'local_path', '');
        if ($local !== '' && is_file($local)) {
            $bytes = file_get_contents($local);

            return $bytes === false ? null : $bytes;
        }

        $fileName = (string) data_get($documentMeta, 'file_name', '');
        if ($fileName !== '') {
            $publicCopy = public_path('wa-invoices' . DIRECTORY_SEPARATOR . $fileName);
            if (is_file($publicCopy)) {
                $bytes = file_get_contents($publicCopy);

                return $bytes === false ? null : $bytes;
            }
        }

        return null;
    }

    public static function toNumber(string $phone): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if ($digits === '') {
            return null;
        }
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = '91' . substr($digits, 1);
        }

        if (strlen($digits) < 10 || strlen($digits) > 15) {
            return null;
        }

        return $digits;
    }
}
