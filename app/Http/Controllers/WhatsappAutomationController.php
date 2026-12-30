<?php

namespace App\Http\Controllers;

use App\Models\PersonalWhatsAppSetting;
use App\Models\WhatsappEventAutomation;
use App\Models\WhatsappMessageTemplate;
use App\Services\PersonalWhatsAppService;
use Illuminate\Http\Request;

class WhatsappAutomationController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        return redirect()->to(route('settings.index') . '#personal-whatsapp');
    }

    public function save(Request $request)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $data = $request->validate(['events'=>'required|array']);
        foreach (WhatsappEventAutomation::EVENTS as $key => $label) {
            $entry = (array) ($data['events'][$key] ?? []);
            $row = WhatsappEventAutomation::firstOrCreate(['event_key'=>$key]);
            $row->fill([
                'is_enabled'=>filter_var($entry['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'personal_enabled'=>filter_var($entry['personal_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'meta_enabled'=>filter_var($entry['meta_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'personal_template'=>$entry['personal_template'] ?? $row->personal_template,
                'staff_template'=>$entry['staff_template'] ?? $row->staff_template,
                'meta_template_name'=>$entry['meta_template_name'] ?? null,
                'meta_staff_template_name'=>$entry['meta_staff_template_name'] ?? null,
                'meta_language'=>$entry['meta_language'] ?? 'en',
            ])->save();
        }
        return redirect()->to(route('settings.index') . '#personal-whatsapp')->with('success', 'WhatsApp notification templates saved.');
    }

    public function personal(Request $request)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $row = PersonalWhatsAppService::forBranch(1);
        if ($request->input('action') === 'save_template') {
            $data = $request->validate([
                'message_template' => 'nullable|string|max:4000',
                'document_enabled' => 'required|boolean',
            ]);
            $row->message_template = (string) ($data['message_template'] ?? '');
            $row->document_enabled = (bool) $data['document_enabled'];
            $row->save();
            return response()->json(['success'=>true, 'message'=>'Personal WhatsApp document template saved.']);
        }
        if ($request->input('action') === 'connect') {
            $row->send_method = PersonalWhatsAppSetting::SEND_PERSONAL;
            $row->save();
            return response()->json(PersonalWhatsAppService::connect($row));
        }
        if ($request->input('action') === 'qr') {
            return response()->json(PersonalWhatsAppService::qr($row));
        }
        if ($request->input('action') === 'logout') return response()->json(PersonalWhatsAppService::logout($row));
        return response()->json(PersonalWhatsAppService::publicPayload($row, PersonalWhatsAppService::liveStatus($row)));
    }
}
