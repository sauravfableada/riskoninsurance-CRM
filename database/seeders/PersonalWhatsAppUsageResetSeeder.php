<?php

namespace Database\Seeders;

use App\Services\PersonalWhatsAppQuota;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PersonalWhatsAppUsageResetSeeder extends Seeder
{
    public function run(): void
    {
        PersonalWhatsAppQuota::ensureTable();
        $date = PersonalWhatsAppQuota::utcDate();

        DB::table('personal_whatsapp_daily_usage')
            ->where('usage_date', $date)
            ->delete();
    }
}
