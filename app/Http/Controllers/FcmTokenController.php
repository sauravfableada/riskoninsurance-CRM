<?php

namespace App\Http\Controllers;

use App\Models\UserFcmToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FcmTokenController extends Controller
{
    /**
     * Save or update the authenticated user's FCM token for a device.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'device_type' => ['nullable', 'in:web,android,ios'],
        ]);

        $userId = auth()->id();
        if (!$userId) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        UserFcmToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id' => $userId,
                'device_type' => $validated['device_type'] ?? 'web',
            ]
        );

        return response()->json(['success' => true]);
    }

    /**
     * Remove only the current device's FCM token on logout.
     */
    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:512'],
        ]);

        $query = UserFcmToken::where('token', $validated['token']);
        if (auth()->check()) {
            $query->where('user_id', auth()->id());
        }
        $query->delete();

        return response()->json(['success' => true]);
    }
}
