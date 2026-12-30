<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Run marketing automations daily without overlapping in production.
        $schedule->command('marketing:send-automations')
            ->dailyAt('09:00')
            ->withoutOverlapping()
            ->onOneServer();

        // Keep Baileys WhatsApp bridge alive without PM2 (shared host / cron only)
        $schedule->call(function () {
            if (! file_exists(base_path('whatsapp-session-server/server.js'))) {
                return;
            }

            try {
                $sessionService = app(\App\Services\WhatsappSessionService::class);
                if (! $sessionService->isServiceOnline()) {
                    \Illuminate\Support\Facades\Log::warning('[WhatsApp Session Bridge Monitor] Node server was down. Auto-restarting in background...');
                    $sessionService->restartServer();
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[WhatsApp Session Bridge Monitor] Auto-restart check failed: ' . $e->getMessage());
            }
        })->name('whatsapp-bridge-keepalive')->everyMinute()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
