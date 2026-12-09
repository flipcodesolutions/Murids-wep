<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use App\Services\FirebaseNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SendNotificationController extends Controller
{
    public function index()
    {
        $users = User::with(['profile.religion'])
            ->where('user_type', '!=', 'admin')
            ->orderByDesc('id')
            ->get();

        return view('admin.send_notifications.index', compact('users'));
    }

    public function send(Request $request, FirebaseNotificationService $firebase): JsonResponse
    {
        $validated = $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'required|exists:users,id',
            'title' => 'required|string|max:255',
            'message' => 'required|string',
        ], [
            'user_ids.required' => 'Please select at least one user.',
            'user_ids.min' => 'Please select at least one user.',
        ]);

        $users = User::with('profile')
            ->whereIn('id', $validated['user_ids'])
            ->get();

        $sentCount = 0;
        $failedCount = 0;

        foreach ($users as $user) {
            $token = $user->profile?->device_token;
            if (!$token) {
                $failedCount++;
                continue;
            }

            try {
                $result = $firebase->sendToToken($token, $validated['title'], $validated['message']);
                if (!empty($result['success'])) {
                    $sentCount++;
                    Notification::create([
                        'user_id' => $user->id,
                        'title' => $validated['title'],
                        'body' => $validated['message'],
                        'type' => 'manual',
                        'sent_at' => now(),
                        'is_read' => false,
                    ]);
                    Log::info("Manual notification sent to user {$user->id}");
                } else {
                    $failedCount++;
                    Log::error("Manual notification FCM error for user {$user->id}: " . ($result['message'] ?? 'Unknown error'));
                }
            } catch (\Throwable $e) {
                $failedCount++;
                Log::error("Manual notification failed for user {$user->id}: {$e->getMessage()}");
            }
        }

        return response()->json([
            'success' => true,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'message' => "Notification sent to {$sentCount} user(s)." . ($failedCount > 0 ? " ({$failedCount} failed/no token)" : ''),
        ]);
    }
}
