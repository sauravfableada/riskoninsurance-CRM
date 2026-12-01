<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PushDeviceController extends Controller
{
    public const DEVICE_COOKIE = 'crm_push_device';

    public function store(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->canReceiveLeadAssignmentPush(), 403);
        abort_unless(config('firebase.credentials'), 503);

        $token = $request->validate(['token' => ['required', 'string', 'max:4096']])['token'];
        $hash = hash('sha256', $token);
        $previous = $request->cookie(self::DEVICE_COOKIE);

        DB::transaction(function () use ($user, $token, $hash, $previous) {
            DB::table('push_devices')->upsert([
                ['token_hash' => $hash, 'token' => $token, 'user_id' => $user->id],
            ], ['token_hash'], ['user_id']);

            if ($previous && $previous !== $hash) {
                DB::table('push_devices')->where('token_hash', $previous)
                    ->where('user_id', $user->id)->delete();
            }
        });

        return response()->noContent()->cookie(self::DEVICE_COOKIE, $hash, 60 * 24 * 365);
    }

    public function worker(): Response
    {
        return response()->view('push.worker', [], 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
