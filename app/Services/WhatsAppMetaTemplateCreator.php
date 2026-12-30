<?php

namespace App\Services;

use App\Models\WhatsappConfig;
use App\Models\WhatsappMessageTemplate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppMetaTemplateCreator
{
    public const SAMPLES = [
        'client_name'=>'Asha Patel', 'policy_number'=>'POLICY-2026-001', 'expiry_date'=>'10 Jan 2027',
        'date'=>'12 Jan 2027, 11:00 AM', 'purpose'=>'Policy review', 'notes'=>'Please bring your documents',
        'title'=>'Policy review meeting', 'location'=>'Riskon Insurance office', 'company_name'=>'Riskon Insurance Group',
        'firm_name'=>'Riskon Insurance', 'transaction_type'=>'Policy', 'invoice_amount'=>'25000.00',
        'transaction_balance'=>'15000.00', 'invoice_no'=>'DOC-2026-001', 'customer_name'=>'Riya Shah', 'staff_name'=>'Kiran Mehta',
        'premium_amount'=>'25000.00', 'days_remaining'=>'10', 'meeting_type'=>'In-person',
        'agenda'=>'Policy review and renewal options', 'occasion_date'=>'30 Dec',
        'policy_type'=>'Motor Insurance', 'insurance_company'=>'ABC General Insurance',
        'priority'=>'High', 'status'=>'Scheduled', 'days_remaining_text'=>'10 days',
        'start_date'=>'30 Dec 2026',
        'recipient_name'=>'Kiran Mehta', 'recipient_role'=>'Staff',
    ];

    public function create(array $input): array
    {
        $config = WhatsappConfig::first();
        if (!$config || !filled($config->app_id) || !filled($config->business_account_id) || !filled($config->access_token)) {
            return ['success'=>false, 'message'=>'Save the WhatsApp App ID, Business Account ID and Access Token in Configuration first.'];
        }

        $body = trim(preg_replace("/\r\n?/", "\n", $input['body']) ?? $input['body']);
        $compiled = $this->compileBody($body);
        if ($compiled['unsupported'] !== []) {
            return ['success'=>false, 'message'=>'Unsupported placeholders: '.implode(', ', array_map(fn ($key) => '{'.$key.'}', $compiled['unsupported'])).'. Use the listed CRM placeholders.'];
        }
        $components = [];
        if (!empty($input['document_header'])) {
            $handle = $this->uploadDocumentSample($config->app_id, $config->access_token);
            if (!$handle) return ['success'=>false, 'message'=>'Meta did not accept the sample PDF upload. Check the App ID and access token permissions.'];
            $components[] = ['type'=>'HEADER', 'format'=>'DOCUMENT', 'example'=>['header_handle'=>[$handle]]];
        }
        $components[] = ['type'=>'BODY', 'text'=>$compiled['text']];
        if ($compiled['examples'] !== []) $components[count($components)-1]['example'] = ['body_text'=>[$compiled['examples']]];

        $payload = ['name'=>$input['name'], 'language'=>$input['language'], 'category'=>strtoupper($input['category']), 'components'=>$components];
        try {
            $response = $this->client()->withToken($config->access_token)
                ->post("https://graph.facebook.com/v23.0/{$config->business_account_id}/message_templates", $payload);
            $data = $response->json() ?: [];
            if (!$response->successful() || empty($data['id'])) {
                return ['success'=>false, 'message'=>data_get($data,'error.error_user_msg') ?: data_get($data,'error.message') ?: 'Meta rejected the template creation request.', 'details'=>$data];
            }

            $status = strtoupper((string)($data['status'] ?? 'PENDING'));
            $template = WhatsappMessageTemplate::withTrashed()->firstOrNew(['name'=>$input['name']]);
            $template->language = $input['language'];
            $template->status = $status;
            $template->category = strtoupper($input['category']);
            $template->components_json = $components;
            // Pending templates stay ineligible for sends because status is checked separately.
            // Keep them enabled so an approved status refresh makes the template selectable immediately.
            $template->is_active = true;
            $template->deleted_at = null;
            $template->save();

            return ['success'=>true, 'status'=>$status, 'template'=>$template, 'message'=>"Template '{$input['name']}' submitted to Meta ({$status}). Refresh templates after Meta review."];
        } catch (\Throwable $e) {
            Log::error('Meta WhatsApp template creation failed', ['error'=>$e->getMessage(), 'name'=>$input['name']]);
            return ['success'=>false, 'message'=>'Could not contact Meta: '.$e->getMessage()];
        }
    }

    private function compileBody(string $body): array
    {
        $order = [];
        $examples = [];
        $unsupported = [];
        $text = preg_replace_callback('/\{([A-Za-z_][A-Za-z0-9_]*)\}/', function ($match) use (&$order, &$examples, &$unsupported) {
            $key = strtolower($match[1]);
            if (!array_key_exists($key, self::SAMPLES)) {
                $unsupported[] = $match[1];
                return $match[0];
            }
            if (!isset($order[$key])) {
                $order[$key] = count($order) + 1;
                $examples[] = self::SAMPLES[$key];
            }
            return '{{'.$order[$key].'}}';
        }, $body);

        if (preg_match('/^[[:punct:]\s]*\{\{\d+\}\}/', (string)$text)) $text = "Hello,\n".$text;
        if (preg_match('/\{\{\d+\}\}[[:punct:]\s]*$/', (string)$text)) $text = rtrim((string)$text)."\nThank you.";
        return ['text'=>trim((string)$text), 'examples'=>$examples, 'variable_keys'=>array_keys($order), 'unsupported'=>array_values(array_unique($unsupported))];
    }

    private function uploadDocumentSample(string $appId, string $accessToken): ?string
    {
        $bytes = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 200 200]/Parent 2 0 R>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000054 00000 n \n0000000103 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n169\n%%EOF";
        try {
            $session = $this->client()->post("https://graph.facebook.com/v23.0/{$appId}/uploads", [
                'file_name'=>'riskon_template_sample.pdf', 'file_length'=>strlen($bytes), 'file_type'=>'application/pdf', 'access_token'=>$accessToken,
            ]);
            $uploadId = $session->json('id');
            if (!$session->successful() || !$uploadId) return null;
            $upload = $this->client()->withHeaders(['Authorization'=>'OAuth '.$accessToken, 'file_offset'=>'0'])
                ->withBody($bytes, 'application/pdf')->post("https://graph.facebook.com/v23.0/{$uploadId}");
            return $upload->successful() ? ($upload->json('h') ?: null) : null;
        } catch (\Throwable $e) {
            Log::warning('Meta sample document upload failed', ['error'=>$e->getMessage()]);
            return null;
        }
    }

    private function client()
    {
        $client = Http::timeout(30)->withOptions(['proxy'=>'', 'curl'=>[CURLOPT_PROXY=>'']]);
        return app()->environment(['local','development']) ? $client->withoutVerifying() : $client;
    }
}
