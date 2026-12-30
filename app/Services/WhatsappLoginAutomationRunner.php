<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsappLoginAutomationRunner
{
    /** Run the daily WhatsApp event scan after the first successful CRM login of the day. */
    public function scheduleDailyRunAfterResponse(): void
    {
        $localNow = now('Asia/Kolkata');
        $cacheKey = 'whatsapp:event-automations:login-run:'.$localNow->toDateString();

        try {
            if (!Cache::add($cacheKey, true, $localNow->copy()->endOfDay())) return;

            app()->terminating(function () use ($cacheKey): void {
                try {
                    Log::info('Login-triggered WhatsApp event scan started', ['date' => now('Asia/Kolkata')->toDateString()]);
                    $exitCode = Artisan::call('whatsapp:send-event-automations');
                    Log::info('Login-triggered WhatsApp event scan finished', ['exit_code' => $exitCode]);
                    if ($exitCode !== 0) {
                        Cache::forget($cacheKey);
                    }
                } catch (Throwable $e) {
                    Cache::forget($cacheKey);
                    Log::error('WhatsApp login-triggered automation scan failed', ['error' => $e->getMessage()]);
                }
            });
        } catch (Throwable $e) {
            Log::error('Could not register WhatsApp login-triggered automation scan', ['error' => $e->getMessage()]);
        }
    }
}
