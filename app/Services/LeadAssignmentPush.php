<?php

namespace App\Services;

use App\Models\Lead;
use App\Support\SanctumLogin;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class LeadAssignmentPush
{
    public function schedule(Lead $lead): void
    {
        if (!$lead->assigned_user_id || !config('firebase.credentials')) {
            return;
        }

        $leadId = $lead->getKey();
        $userId = (int) $lead->assigned_user_id;

        $lead->getConnection()->afterCommit(function () use ($leadId, $userId) {
            app()->terminating(fn () => $this->send($leadId, $userId));
        });
    }

    private function send(int $leadId, int $userId): void
    {
        try {
            $lead = Lead::withoutGlobalScopes()->find($leadId);
            if (!$lead || $lead->trashed() || (int) $lead->assigned_user_id !== $userId) {
                return;
            }

            $user = $lead->assignedUser;
            if (!$user || !$user->canReceiveLeadAssignmentPush()
                || !SanctumLogin::findActiveUserByEmail($user->email)?->is($user)) {
                return;
            }

            $devices = DB::table('push_devices')->where('user_id', $userId)->get();
            if ($devices->isEmpty()) {
                return;
            }

            $project = config('firebase.web.projectId');
            $credentials = new ServiceAccountCredentials(
                'https://www.googleapis.com/auth/firebase.messaging',
                config('firebase.credentials')
            );
            $handler = HttpHandlerFactory::build(new Client(['connect_timeout' => 3, 'timeout' => 5]));
            $accessToken = $credentials->fetchAuthToken($handler)['access_token'] ?? null;
            if (!$accessToken) {
                Log::warning('Firebase did not return an access token for lead push.');
                return;
            }

            foreach ($devices as $device) {
                try {
                    $response = Http::withToken($accessToken)->connectTimeout(3)->timeout(5)
                        ->post("https://fcm.googleapis.com/v1/projects/{$project}/messages:send", [
                            'message' => [
                                'token' => $device->token,
                                'notification' => [
                                    'title' => 'New lead assigned',
                                    'body' => 'Open Riskon CRM to view your assigned lead.',
                                ],
                                'data' => ['type' => 'lead_assigned', 'lead_id' => (string) $leadId],
                                'webpush' => [
                                    'fcm_options' => ['link' => route('leads.show', $leadId)],
                                ],
                            ],
                        ]);

                    if (collect($response->json('error.details', []))->contains('errorCode', 'UNREGISTERED')) {
                        DB::table('push_devices')->where('token_hash', $device->token_hash)
                            ->where('user_id', $userId)->delete();
                    } elseif ($response->failed()) {
                        Log::warning('Firebase rejected a lead assignment push.', ['status' => $response->status()]);
                    }
                } catch (Throwable $error) {
                    Log::warning('Lead assignment push could not be sent.', ['error_type' => $error::class]);
                }
            }
        } catch (Throwable $error) {
            Log::warning('Lead assignment push could not be prepared.', ['error_type' => $error::class]);
        }
    }
}
