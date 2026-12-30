<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Policy;
use App\Models\WhatsappEventAutomation;
use App\Services\WhatsappEventDispatcher;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendWhatsappEventAutomations extends Command
{
    protected $signature = 'whatsapp:send-event-automations';
    protected $description = 'Send enabled WhatsApp policy expiry and celebration automations when triggered by a successful CRM login.';

    public function handle(): int
    {
        $sender = app(WhatsappEventDispatcher::class);
        if (WhatsappEventAutomation::where('event_key', 'policy_expiring')->where('is_enabled', true)->exists()) {
            $today = Carbon::today('Asia/Kolkata');
            Policy::currentTerms()
                ->whereDate('end_date', '>=', $today->copy()->addDay())
                ->whereDate('end_date', '<=', $today->copy()->addDays(10))
                ->with(['holder','user','creator','company','policyType'])
                ->chunkById(100, function ($policies) use ($sender, $today) {
                foreach ($policies as $policy) {
                    $expiryDate = Carbon::parse($policy->end_date)->startOfDay();
                    $daysRemaining = (int) $today->copy()->startOfDay()->diffInDays($expiryDate);
                    $sender->send('policy_expiring', $policy->holder?->whatsapp ?: $policy->holder?->phone, [
                        'client_name' => $policy->holder?->name ?: 'Client', 'policy_number' => $policy->policy_number_no ?: $policy->policy_number ?: $policy->id,
                        'policy_type' => $policy->policyType?->name ?: 'Insurance',
                        'insurance_company' => $policy->company?->name ?: 'your insurer',
                        'expiry_date' => $expiryDate->format('d M Y'), 'days_remaining' => (string) $daysRemaining,
                        'days_remaining_text' => $daysRemaining === 1 ? '1 day' : $daysRemaining.' days',
                        'premium_amount' => number_format((float) ($policy->premium_amount ?? 0), 2),
                    ], $policy->id, null, [$policy->user, $policy->creator]);
                }
            });
        }
        foreach (['birthday' => 'dob', 'anniversary' => 'anniversary_date'] as $event => $column) {
            if (!WhatsappEventAutomation::where('event_key', $event)->where('is_enabled', true)->exists() || !\Illuminate\Support\Facades\Schema::hasColumn('customers', $column)) continue;
            $today = Carbon::today('Asia/Kolkata');
            Customer::whereMonth($column, $today->month)->whereDay($column, $today->day)->chunkById(100, function ($customers) use ($sender, $event, $column, $today) {
                foreach ($customers as $customer) {
                    $occasionDate = $customer->{$column} ? Carbon::parse($customer->{$column})->format('d M') : $today->format('d M');
                    $sender->send($event, $customer->whatsapp ?: $customer->phone, [
                        'client_name' => $customer->name,
                        'occasion_date' => $occasionDate,
                    ], $customer->id);
                }
            });
        }
        return self::SUCCESS;
    }
}
