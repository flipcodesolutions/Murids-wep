<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Question;
use App\Models\UserAnswer;
use App\Services\DailyProgressService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ProgressController extends Controller
{
    public function __construct(private DailyProgressService $progressService)
    {
    }

    #[OA\Post(
        path: "/api/user/device-info",
        summary: "Update user FCM device token and timezone",
        tags: ["Progress"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "device_token", type: "string", nullable: true, example: "fcm_token_here"),
                    new OA\Property(property: "timezone", type: "string", nullable: true, example: "Asia/Kolkata")
                ]
            )
        ),
        responses: [new OA\Response(response: 200, description: "Device info updated")]
    )]
    public function updateDeviceInfo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_token' => 'nullable|string',
            'timezone' => 'nullable|string|max:100',
        ]);

        $user = $request->user();
        $data = array_filter($validated, fn ($v) => !is_null($v));

        if (!empty($data)) {
            \App\Models\UserProfile::updateOrCreate(
                ['user_id' => $user->id],
                $data
            );
        }

        $profile = $user->profile()->first();

        return response()->json([
            'success' => true,
            'message' => 'Device info updated successfully.',
            'data' => [
                'device_token' => $profile?->device_token,
                'timezone' => $profile?->timezone,
            ],
        ]);
    }

    #[OA\Get(
        path: "/api/history",
        summary: "Get sent notifications history for a date",
        tags: ["Progress"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "date", in: "query", required: false, schema: new OA\Schema(type: "string", example: "2026-12-15"))],
        responses: [new OA\Response(response: 200, description: "History retrieved")]
    )]
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        $religionId = $user->profile?->religion_id;
        $timezone = $user->profile?->timezone ?: config('app.timezone', 'UTC');
        if (strtoupper(trim($timezone)) === 'IST') {
            $timezone = 'Asia/Kolkata';
        }

        try {
            $now = Carbon::now($timezone);
        } catch (\Throwable) {
            $now = Carbon::now('UTC');
        }

        $date = $request->query('date', $now->toDateString());
        $targetDate = Carbon::parse($date, $now->timezone)->startOfDay();
        $startUtc = $targetDate->copy()->setTimezone('UTC');
        $endUtc = $targetDate->copy()->endOfDay()->setTimezone('UTC');

        $sentNotifications = Notification::where('user_id', $user->id)
            ->where(function ($q) {
                $q->where('type', 'like', 'question:%')
                  ->orWhere('type', 'manual');
            })
            ->whereBetween('sent_at', [$startUtc, $endUtc])
            ->orderBy('sent_at')
            ->get();

        if ($sentNotifications->isEmpty()) {
            return response()->json([
                'success' => true,
                'date' => $targetDate->toDateString(),
                'data' => [],
            ]);
        }

        $questionIds = $sentNotifications
            ->filter(fn ($n) => str_starts_with((string) $n->type, 'question:'))
            ->map(fn ($n) => (int) str_replace('question:', '', $n->type))
            ->unique()
            ->values();

        $questions = Question::whereIn('id', $questionIds)->get()->keyBy('id');
        $answers = UserAnswer::where('user_id', $user->id)
            ->whereIn('question_id', $questionIds)
            ->get()
            ->keyBy('question_id');

        $history = [];
        foreach ($sentNotifications as $notification) {
            $isQuestion = str_starts_with((string) $notification->type, 'question:');
            $qId = $isQuestion ? (int) str_replace('question:', '', $notification->type) : null;
            $question = $qId ? $questions->get($qId) : null;
            $userAnswer = $qId ? $answers->get($qId) : null;

            $history[] = [
                'question_id' => $qId,
                'title' => $notification->title,
                'question' => $question?->question ?? $notification->body,
                'image_url' => ($question && $question->image) ? asset('images/' . ltrim($question->image, '/')) : null,
                'scheduled_time' => $notification->sent_at->copy()->timezone($now->timezone)->format('H:i'),
                'is_responded' => !is_null($userAnswer),
                'answer' => is_null($userAnswer) ? null : ($userAnswer->answer ? 'Yes' : 'No'),
                'answer_value' => $userAnswer ? $userAnswer->answer : null,
                'answered_at' => $userAnswer?->answered_at?->toDateTimeString(),
            ];
        }

        return response()->json([
            'success' => true,
            'date' => $targetDate->toDateString(),
            'data' => $history,
        ]);
    }

    #[OA\Get(
        path: "/api/progress/today",
        summary: "Get today's progress summary",
        tags: ["Progress"],
        security: [["bearerAuth" => []]],
        responses: [new OA\Response(response: 200, description: "Today's progress retrieved")]
    )]
    public function today(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->progressService->getDailyProgressSummary($request->user()),
        ]);
    }

    #[OA\Post(
        path: "/api/progress/app-open",
        summary: "Record app opening (updates daily progress & level)",
        tags: ["Progress"],
        security: [["bearerAuth" => []]],
        responses: [new OA\Response(response: 200, description: "App opening recorded")]
    )]
    public function appOpen(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'App opening recorded.',
            'data' => $this->progressService->recordAppOpen($request->user()),
        ]);
    }

    #[OA\Post(
        path: "/api/progress/reminder-open",
        summary: "Record reminder notification open",
        tags: ["Progress"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["question_id"],
                properties: [new OA\Property(property: "question_id", type: "integer", example: 12)]
            )
        ),
        responses: [new OA\Response(response: 200, description: "Reminder open recorded")]
    )]
    public function reminderOpen(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => 'required|integer|exists:questions,id',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Reminder open recorded.',
            'data' => $this->progressService->recordReminderOpen($request->user(), (int) $validated['question_id']),
        ]);
    }

    #[OA\Post(
        path: "/api/progress/reminder-respond",
        summary: "Record Yes/No response to a reminder",
        tags: ["Progress"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["question_id"],
                properties: [
                    new OA\Property(property: "question_id", type: "integer", example: 12),
                    new OA\Property(property: "answer", type: "boolean", nullable: true, example: true)
                ]
            )
        ),
        responses: [new OA\Response(response: 200, description: "Reminder response recorded")]
    )]
    public function reminderRespond(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => 'required|integer|exists:questions,id',
            'answer' => 'nullable',
        ]);

        $user = $request->user();
        $questionId = (int) $validated['question_id'];

        if ($request->has('answer') && $request->answer !== null && $request->answer !== '') {
            $raw = $request->answer;
            if (is_bool($raw)) {
                $answerVal = $raw ? 1 : 0;
            } elseif (is_string($raw)) {
                $lower = strtolower(trim($raw));
                $answerVal = in_array($lower, ['yes', 'true', '1'], true)
                    ? 1
                    : (in_array($lower, ['no', 'false', '0'], true) ? 0 : (int) $raw);
            } else {
                $answerVal = (int) $raw;
            }

            $question = Question::find($questionId);

            UserAnswer::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'question_id' => $questionId,
                ],
                [
                    'religion_id' => $user->profile?->religion_id ?? $question?->religion_id ?? 1,
                    'time_slot_id' => null,
                    'answer' => $answerVal,
                    'answered_at' => now(),
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Reminder response recorded.',
            'data' => $this->progressService->recordReminderRespond($user, $questionId),
        ]);
    }
}
