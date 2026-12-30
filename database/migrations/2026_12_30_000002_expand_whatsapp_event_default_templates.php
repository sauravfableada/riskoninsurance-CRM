<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_event_automations')) return;

        $templates = [
            'policy_created' => [
                'old' => 'Policy {policy_number} for {client_name} has been created. Thank you for choosing {company_name}.',
                'new' => "Dear {client_name},\nYour policy has been issued successfully.\nPolicy number: {policy_number}\nPremium: ₹{premium_amount}\nExpiry date: {expiry_date}\nThe policy PDF is attached for your records.\nThank you for choosing {company_name}.",
            ],
            'policy_expiring' => [
                'old' => 'Dear {client_name}, your policy {policy_number} expires on {expiry_date}. Please contact us for renewal.',
                'new' => "Dear {client_name},\nThis is a reminder that your policy {policy_number} will expire in {days_remaining} days, on {expiry_date}.\nPlease contact {company_name} to discuss renewal and avoid a break in coverage.\nWe are happy to help.",
            ],
            'followup_created' => [
                'old' => 'Follow-up scheduled for {client_name} on {date}. Purpose: {purpose}.',
                'new' => "Dear {client_name},\nA follow-up has been scheduled.\nDate and time: {date}\nPurpose: {purpose}\nNotes: {notes}\nYour assigned team member: {staff_name}\nRegards, {company_name}.",
            ],
            'meeting_created' => [
                'old' => 'Meeting {title} with {client_name} is scheduled for {date}. Location: {location}.',
                'new' => "Dear {client_name},\nYour meeting has been scheduled.\nMeeting: {title}\nDate and time: {date}\nType: {meeting_type}\nLocation or link: {location}\nAgenda: {agenda}\nYour assigned team member: {staff_name}\nRegards, {company_name}.",
            ],
            'birthday' => [
                'old' => 'Dear {client_name}, wishing you a very happy birthday! Warm wishes, {company_name}.',
                'new' => "Dear {client_name},\nWishing you a very happy birthday! May the year ahead bring you happiness, good health, and success.\nWarm wishes,\n{company_name}\n{occasion_date}",
            ],
            'anniversary' => [
                'old' => 'Dear {client_name}, wishing you a very happy anniversary! Warm wishes, {company_name}.',
                'new' => "Dear {client_name},\nWishing you a very happy anniversary! May the year ahead bring you happiness and many wonderful moments.\nWarm wishes,\n{company_name}\n{occasion_date}",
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
        // User-edited notification templates are intentionally preserved on rollback.
    }
};
