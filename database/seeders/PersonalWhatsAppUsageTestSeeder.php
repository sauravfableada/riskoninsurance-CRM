<?php

namespace Database\Seeders;

use App\Services\PersonalWhatsAppQuota;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PersonalWhatsAppUsageTestSeeder extends Seeder
{
    public function run(): void
    {
        PersonalWhatsAppQuota::ensureTable();
        $date = PersonalWhatsAppQuota::utcDate();

        $branchIds = DB::table('users')
            ->pluck('id')
            ->filter()
            ->values();

        if ($branchIds->isEmpty()) {
            $branchIds = collect([1]);
        }

        foreach ($branchIds as $branchId) {
            DB::table('personal_whatsapp_daily_usage')->updateOrInsert(
                ['branch_id' => (int) $branchId, 'usage_date' => $date],
                ['used' => 98]
            );
        }
    }
}
