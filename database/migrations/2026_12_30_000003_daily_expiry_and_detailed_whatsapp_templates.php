<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_event_automations')) return;

        $templates = [
            'policy_expiring' => [
                'old' => "Dear {client_name},\nThis is a reminder that your policy {policy_number} will expire in {days_remaining} days, on {expiry_date}.\nPlease contact {company_name} to discuss renewal and avoid a break in coverage.\nWe are happy to help.",
                'new' => "Dear {client_name},\nPolicy renewal reminder: your {policy_type} policy {policy_number} with {insurance_company} expires in {days_remaining_text}, on {expiry_date}.\nPremium: ₹{premium_amount}\nPlease contact {company_name} today to review your renewal options and keep your coverage continuous. Reply to this message or call our office for assistance.\nRegards,\n{company_name}.",
            ],
            'followup_created' => [
                'old' => "Dear {client_name},\nA follow-up has been scheduled.\nDate and time: {date}\nPurpose: {purpose}\nNotes: {notes}\nYour assigned team member: {staff_name}\nRegards, {company_name}.",
                'new' => "Dear {client_name},\nA follow-up has been scheduled for you.\nDate and time: {date}\nPurpose: {purpose}\nNotes: {notes}\nPriority: {priority}\nStatus: {status}\nAssigned team member: {staff_name}\nPlease reply here if you need to reschedule.\nRegards,\n{company_name}.",
            ],
            'meeting_created' => [
                'old' => "Dear {client_name},\nYour meeting has been scheduled.\nMeeting: {title}\nDate and time: {date}\nType: {meeting_type}\nLocation or link: {location}\nAgenda: {agenda}\nYour assigned team member: {staff_name}\nRegards, {company_name}.",
                'new' => "Dear {client_name},\nYour meeting has been scheduled. Please keep these details handy.\nMeeting: {title}\nDate and time: {date}\nMeeting type: {meeting_type}\nLocation or meeting link: {location}\nAgenda: {agenda}\nStatus: {status}\nAssigned team member: {staff_name}\nPlease reply here if you need to reschedule.\nRegards,\n{company_name}.",
            ],
        ];

        foreach ($templates as $event => $template) {
            DB::table('whatsapp_event_automations')
                ->where('event_key', $event)
                ->where(function ($query) use ($template) {
                    $query->whereNull('personal_template')->orWhere('personal_template', $template['old']);
                })
                ->update(['personal_template' => $template['new'], 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Do not replace user-edited message templates during rollback.
    }
};
