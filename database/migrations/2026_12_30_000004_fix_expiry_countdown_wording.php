<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_event_automations')) return;

        DB::table('whatsapp_event_automations')
            ->where('event_key', 'policy_expiring')
            ->where(function ($query) {
                $query->whereNull('personal_template')
                    ->orWhere('personal_template', "Dear {client_name},\nPolicy renewal reminder: your {policy_type} policy {policy_number} with {insurance_company} expires in {days_remaining} days, on {expiry_date}.\nPremium: ₹{premium_amount}\nPlease contact {company_name} today to review your renewal options and keep your coverage continuous. Reply to this message or call our office for assistance.\nRegards,\n{company_name}.");
            })
            ->update([
                'personal_template' => "Dear {client_name},\nPolicy renewal reminder: your {policy_type} policy {policy_number} with {insurance_company} expires in {days_remaining_text}, on {expiry_date}.\nPremium: ₹{premium_amount}\nPlease contact {company_name} today to review your renewal options and keep your coverage continuous. Reply to this message or call our office for assistance.\nRegards,\n{company_name}.",
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Preserve user-edited templates on rollback.
    }
};
