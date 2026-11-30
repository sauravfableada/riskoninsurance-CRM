<?php

namespace App\Jobs;

use App\Mail\AccountCredentialsMail;
use App\Services\FallbackMailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendAccountCredentialsEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(
        public readonly int $userId,
        public readonly string $toEmail,
        public readonly AccountCredentialsMail $mailable
    ) {
    }

    public function handle(FallbackMailService $fallbackMailService): void
    {
        try {
            $sent = $fallbackMailService->sendMailable($this->toEmail, $this->mailable, [
                'feature' => 'account_credentials',
                'user_id' => $this->userId,
                'idempotency_key' => "account_credentials_{$this->userId}",
            ]);

            if (!$sent) {
                Log::error('Account credentials email delivery failed on all configured mailers.', [
                    'user_id' => $this->userId,
                    'email' => $this->toEmail,
                ]);
            }
        } catch (Throwable $e) {
            Log::error('Account credentials email job failed.', [
                'user_id' => $this->userId,
                'email' => $this->toEmail,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
