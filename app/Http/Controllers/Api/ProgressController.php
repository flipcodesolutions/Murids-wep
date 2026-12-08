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

class ProgressController extends Controller
{
    public function __construct(private DailyProgressService $progressService)
    {
    }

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

    public function today(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->progressService->getDailyProgressSummary($request->user()),
        ]);
    }

    public function appOpen(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'App opening recorded.',
            'data' => $this->progressService->recordAppOpen($request->user()),
        ]);
    }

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
