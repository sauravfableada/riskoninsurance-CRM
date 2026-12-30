<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_event_automations')) return;

        DB::table('whatsapp_event_automations')
            ->where('event_key', 'policy_created')
            ->where(function ($query) {
                $query->whereNull('personal_template')
                    ->orWhere('personal_template', "Dear {client_name},\nYour policy has been issued successfully.\nPolicy number: {policy_number}\nPremium: ₹{premium_amount}\nExpiry date: {expiry_date}\nThe policy PDF is attached for your records.\nThank you for choosing {company_name}.");
            })
            ->update([
                'personal_template' => "Dear {client_name},\nYour insurance policy has been issued successfully.\nPolicy number: {policy_number}\nPolicy type: {policy_type}\nInsurance company: {insurance_company}\nPremium: ₹{premium_amount}\nCoverage starts: {start_date}\nExpiry date: {expiry_date}\nThe policy PDF is attached for your records. Please keep it for future reference.\nFor help with your policy, reply to this message or contact {company_name}.\nRegards,\n{company_name}.",
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Preserve user-edited templates on rollback.
    }
};
