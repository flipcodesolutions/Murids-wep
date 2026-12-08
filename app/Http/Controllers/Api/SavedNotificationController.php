<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Question;
use App\Models\SavedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $saved = SavedNotification::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $saved,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'notification_id' => 'nullable|integer|exists:notifications,id',
            'question_id' => 'nullable|integer|exists:questions,id',
            'title' => 'nullable|string|max:255',
            'body' => 'required_without_all:notification_id,question_id|nullable|string',
        ]);

        $userId = $request->user()->id;
        $title = $validated['title'] ?? null;
        $body = $validated['body'] ?? null;

        if (!empty($validated['notification_id'])) {
            $notif = Notification::find($validated['notification_id']);
            $title = $title ?? $notif?->title;
            $body = $body ?? $notif?->body;
        }

        if (!empty($validated['question_id']) && !$body) {
            $question = Question::find($validated['question_id']);
            $title = $title ?? 'Daily Reminder';
            $body = $question?->question;
        }

        $query = SavedNotification::where('user_id', $userId);
        if (!empty($validated['notification_id'])) {
            $query->where('notification_id', $validated['notification_id']);
        } elseif (!empty($validated['question_id'])) {
            $query->where('question_id', $validated['question_id']);
        } else {
            $query->where('body', $body);
        }

        $existing = $query->first();
        if ($existing) {
            return response()->json([
                'success' => true,
                'message' => 'Notification already saved.',
                'data' => $existing,
            ]);
        }

        $saved = SavedNotification::create([
            'user_id' => $userId,
            'notification_id' => $validated['notification_id'] ?? null,
            'question_id' => $validated['question_id'] ?? null,
            'title' => $title ?? 'Murids Notification',
            'body' => $body ?? '',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification saved successfully.',
            'data' => $saved,
        ], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $saved = SavedNotification::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();

        if (!$saved) {
            return response()->json([
                'success' => false,
                'message' => 'Saved notification not found.',
            ], 404);
        }

        $saved->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification unsaved successfully.',
        ]);
    }
}
