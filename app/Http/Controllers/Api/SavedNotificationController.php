<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Question;
use App\Models\SavedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class SavedNotificationController extends Controller
{
    #[OA\Get(
        path: "/api/saved-notifications",
        summary: "Get user's saved notifications",
        tags: ["Saved Notifications"],
        security: [["bearerAuth" => []]],
        responses: [new OA\Response(response: 200, description: "Saved notifications retrieved")]
    )]
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $timezone = $user->profile?->timezone ?: config('app.timezone', 'UTC');
        if (strtoupper(trim($timezone)) === 'IST') {
            $timezone = 'Asia/Kolkata';
        }

        $saved = SavedNotification::where('user_id', $user->id)
            ->orderByDesc('id')
            ->get()
            ->map(function ($item) use ($timezone) {
                $arr = $item->toArray();
                try {
                    $local = $item->created_at?->copy()->timezone($timezone);
                } catch (\Throwable) {
                    $local = $item->created_at;
                }
                $arr['created_at'] = $local?->format('Y-m-d H:i:s');
                $arr['saved_at'] = $local?->format('Y-m-d H:i:s');
                $arr['saved_time'] = $local?->format('H:i');
                return $arr;
            });

        return response()->json([
            'success' => true,
            'data' => $saved,
        ]);
    }

    #[OA\Post(
        path: "/api/saved-notifications",
        summary: "Save a notification",
        tags: ["Saved Notifications"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "question_id", type: "integer", nullable: true, example: 12),
                    new OA\Property(property: "notification_id", type: "integer", nullable: true, example: 5),
                    new OA\Property(property: "title", type: "string", nullable: true, example: "Daily Reminder"),
                    new OA\Property(property: "body", type: "string", nullable: true, example: "Have you offered your morning prayer today?")
                ]
            )
        ),
        responses: [new OA\Response(response: 201, description: "Notification saved successfully")]
    )]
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

    #[OA\Delete(
        path: "/api/saved-notifications/{id}",
        summary: "Unsave a notification",
        tags: ["Saved Notifications"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [
            new OA\Response(response: 200, description: "Notification unsaved successfully"),
            new OA\Response(response: 404, description: "Not found")
        ]
    )]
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
