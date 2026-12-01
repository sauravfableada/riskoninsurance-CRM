<?php

namespace App\Services;

use App\Models\UserFcmToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmNotificationService
{
    /**
     * Send a push notification for a CRM module if its setting is enabled.
     * Admin actions notify the assigned staff; staff actions notify admins.
     */
    public function sendModuleNotification(
        string $settingKey,
        ?int $assignedUserId,
        string $title,
        string $body,
        array $data = []
    ): void {
        try {
            if ((\App\Models\Setting::where('key', $settingKey)->value('value') ?? '1') !== '1') {
                return;
            }

            $actor = auth()->user();
            if (!$actor) {
                return;
            }

            $isAdmin = method_exists($actor, 'isAdmin')
                ? $actor->isAdmin()
                : in_array($actor->type ?? '', ['admin', 'super_admin'], true);

            $recipientIds = [];
            if ($isAdmin) {
                if (!empty($assignedUserId) && (int) $assignedUserId !== (int) $actor->id) {
                    $recipientIds[] = (int) $assignedUserId;
                }
            } else {
                $recipientIds = \App\Models\User::whereIn('type', ['admin', 'super_admin'])
                    ->orWhere('id', 1)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => $id !== (int) $actor->id)
                    ->unique()
                    ->values()
                    ->all();
            }

            foreach ($recipientIds as $recipientId) {
                $this->sendToUser($recipientId, $title, $body, $data);
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Send a push notification to all registered devices (web, android, ios) for a user.
     */
    public function sendToUser(int $userId, string $title, string $body, array $data = []): array
    {
        $tokens = UserFcmToken::where('user_id', $userId)->pluck('token')->all();
        if (empty($tokens)) {
            return ['sent' => 0, 'failed' => 0, 'reason' => 'no_tokens'];
        }

        $credentials = $this->loadCredentials();
        if (!$credentials) {
            return ['sent' => 0, 'failed' => count($tokens), 'reason' => 'missing_credentials'];
        }

        $accessToken = $this->getAccessToken($credentials);
        if (!$accessToken) {
            return ['sent' => 0, 'failed' => count($tokens), 'reason' => 'auth_failed'];
        }

        $projectId = $credentials['project_id'];
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $payloadData = array_map('strval', array_merge([
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        ], $data));

        $sent = 0;
        $failed = 0;

        foreach ($tokens as $token) {
            $response = Http::withToken($accessToken)->post($endpoint, [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => $payloadData,
                    'android' => [
                        'priority' => 'high',
                        'notification' => [
                            'channel_id' => 'riskon_high_importance',
                            'sound' => 'default',
                        ],
                    ],
                    'apns' => [
                        'payload' => [
                            'aps' => [
                                'sound' => 'default',
                            ],
                        ],
                    ],
                ],
            ]);

            if ($response->successful()) {
                $sent++;
                continue;
            }

            $failed++;
            $errorBody = $response->json();
            $errorCode = $errorBody['error']['details'][0]['errorCode'] ?? $errorBody['error']['status'] ?? '';

            if (in_array($errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT', 'NOT_FOUND'], true)) {
                UserFcmToken::where('token', $token)->delete();
            } else {
                Log::warning('FCM send failed', ['token_prefix' => substr($token, 0, 12), 'response' => $errorBody]);
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    private function loadCredentials(): ?array
    {
        $path = env('FIREBASE_CREDENTIALS', storage_path('app/firebase/riskon-app-cd68f.json'));
        if (!$path || !file_exists($path)) {
            Log::warning('Firebase service account JSON not found at: ' . $path);
            return null;
        }

        $json = json_decode(file_get_contents($path), true);
        if (!is_array($json) || empty($json['client_email']) || empty($json['private_key']) || empty($json['project_id'])) {
            Log::warning('Invalid Firebase service account JSON.');
            return null;
        }

        return $json;
    }

    private function getAccessToken(array $credentials): ?string
    {
        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signature = '';
        $ok = openssl_sign("{$header}.{$claims}", $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
        if (!$ok) {
            return null;
        }

        $jwt = "{$header}.{$claims}." . $this->base64UrlEncode($signature);

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        return $response->successful() ? $response->json('access_token') : null;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
