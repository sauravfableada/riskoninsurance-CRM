<?php

namespace App\Services;

use App\Jobs\SendAccountCredentialsEmailJob;
use App\Mail\AccountCredentialsMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailService
{
    public function __construct(private readonly FallbackMailService $fallbackMailService)
    {
    }

    /**
     * Verify SMTP transport connectivity and authentication.
     *
     * @return array{ok: bool, mailer: string, host: ?string, port: mixed, encryption: ?string, error?: string}
     */
    public function verifyConnection(?string $mailer = null): array
    {
        $mailerName = $mailer ?: (string) Config::get('mail.default', 'smtp');

        if ($mailerName === 'smtp') {
            $this->fallbackMailService->configurePrimaryMailer();
        } elseif ($mailerName === 'smtp_fallback') {
            $this->fallbackMailService->configureFallbackMailer();
        }

        $host = Config::get("mail.mailers.{$mailerName}.host");
        $port = Config::get("mail.mailers.{$mailerName}.port");
        $encryption = Config::get("mail.mailers.{$mailerName}.encryption");

        if (empty($host)) {
            $error = "SMTP host is not configured for mailer [{$mailerName}].";
            Log::warning('SMTP verification failed.', [
                'mailer' => $mailerName,
                'error' => $error,
            ]);

            return [
                'ok' => false,
                'mailer' => $mailerName,
                'host' => null,
                'port' => $port,
                'encryption' => $encryption,
                'error' => $error,
            ];
        }

        try {
            $transport = Mail::mailer($mailerName)->getSymfonyTransport();

            if (method_exists($transport, 'start')) {
                $transport->start();
                if (method_exists($transport, 'stop')) {
                    $transport->stop();
                }
            }

            Log::info('SMTP connection verified successfully.', [
                'mailer' => $mailerName,
                'host' => $host,
                'port' => $port,
                'encryption' => $encryption ?: 'none',
            ]);

            return [
                'ok' => true,
                'mailer' => $mailerName,
                'host' => $host,
                'port' => $port,
                'encryption' => $encryption,
            ];
        } catch (Throwable $e) {
            Log::error('SMTP connection verification failed.', [
                'mailer' => $mailerName,
                'host' => $host,
                'port' => $port,
                'encryption' => $encryption ?: 'none',
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'mailer' => $mailerName,
                'host' => $host,
                'port' => $port,
                'encryption' => $encryption,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verify SMTP connectivity once on startup (cached to avoid blocking every request).
     */
    public function verifyOnStartup(): void
    {
        if (!Config::get('mail.verify_on_startup', false)) {
            return;
        }

        try {
            $cacheKey = 'smtp_startup_verify_' . md5((string) Config::get('mail.mailers.smtp.host') . ':' . (string) Config::get('mail.mailers.smtp.port'));
            Cache::remember($cacheKey, now()->addMinutes(10), function () {
                return $this->verifyConnection('smtp');
            });
        } catch (Throwable $e) {
            Log::warning('SMTP startup verification encountered an exception.', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Dispatch credentials email asynchronously so account creation is never blocked or failed.
     *
     * @return array{dispatched: bool, warning: ?string}
     */
    public function sendAccountCredentialsEmail(User $user, string $plainPassword, string $roleLabel = 'Team Member'): array
    {
        if (empty($user->email)) {
            $warning = 'Account created, but credentials email was skipped because the user has no email address.';
            Log::warning($warning, ['user_id' => $user->id]);

            return ['dispatched' => false, 'warning' => $warning];
        }

        try {
            $this->fallbackMailService->configurePrimaryMailer();

            $mailable = new AccountCredentialsMail(
                userName: (string) $user->name,
                userEmail: (string) $user->email,
                userPhone: (string) ($user->phone ?: $user->whatsapp ?: '--'),
                plainPassword: $plainPassword,
                roleLabel: $roleLabel,
                loginUrl: (string) Config::get('mail.login_url', url('/login')),
                supportEmail: (string) Config::get('mail.from.address', 'support@riskoninsurance.com')
            );

            $job = new SendAccountCredentialsEmailJob(
                userId: (int) $user->id,
                toEmail: (string) $user->email,
                mailable: $mailable
            );

            if (Config::get('queue.default') === 'sync') {
                dispatch($job)->afterResponse();
            } else {
                dispatch($job);
            }

            return ['dispatched' => true, 'warning' => null];
        } catch (Throwable $e) {
            Log::error('Failed to dispatch account credentials email.', [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $roleLabel,
                'error' => $e->getMessage(),
            ]);

            return [
                'dispatched' => false,
                'warning' => 'Account created, but the credentials email could not be queued. Please share login details manually.',
            ];
        }
    }
}
