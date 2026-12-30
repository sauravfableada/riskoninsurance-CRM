<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PersonalWhatsAppQuota
{
    public const LIMIT = 100;
    private const TABLE = 'personal_whatsapp_daily_usage';

    public static function ensureTable(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            Schema::create(self::TABLE, function (Blueprint $table) {
                $table->unsignedBigInteger('branch_id');
                $table->date('usage_date');
                $table->unsignedSmallInteger('used')->default(0);
                $table->primary(['branch_id', 'usage_date']);
            });
        }
    }

    public static function utcDate(): string
    {
        return now('UTC')->toDateString();
    }

    public static function usage(int $branchId): array
    {
        self::ensureTable();
        $utcToday = now('UTC')->startOfDay();
        $used = (int) DB::table(self::TABLE)
            ->where('branch_id', $branchId)
            ->where('usage_date', $utcToday->toDateString())
            ->value('used');

        return [
            'sent' => $used,
            'limit' => self::LIMIT,
            'remaining' => max(0, self::LIMIT - $used),
            'limit_reached' => $used >= self::LIMIT,
            'resets_at' => $utcToday->copy()->addDay()->format('d M Y, g:i a') . ' UTC',
        ];
    }

    public static function send(int $branchId, callable $send): array
    {
        self::ensureTable();
        $key = ['branch_id' => $branchId, 'usage_date' => self::utcDate()];
        DB::table(self::TABLE)->insertOrIgnore(array_merge($key, ['used' => 0]));
        $day = DB::table(self::TABLE)->where($key);

        // Atomic conditional increment ensures concurrent requests cannot both claim slot 100.
        if (! (clone $day)->where('used', '<', self::LIMIT)->increment('used')) {
            return [
                'success' => false,
                'limit_reached' => true,
                'message' => 'Daily limit reached. Messages are now sent by Business API.',
            ];
        }

        $result = null;
        try {
            $result = $send();

            return $result;
        } finally {
            if (empty($result['success'])) {
                $day->where('used', '>', 0)->decrement('used');
            }
        }
    }
}
