<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\SchedulerNotification;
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
        $todayDate = $now->copy()->startOfDay();
        $userCreatedDate = $user->created_at
            ? $user->created_at->copy()->timezone($now->timezone)->startOfDay()
            : $todayDate;

        if ($targetDate->greaterThan($todayDate) || $targetDate->lessThan($userCreatedDate) || !$religionId) {
            return response()->json([
                'success' => true,
                'date' => $targetDate->toDateString(),
                'data' => [],
            ]);
        }

        $count = min(8, max(0, (int) ($user->profile?->reminder_count ?? 0)));
        if ($count <= 0) {
            return response()->json([
                'success' => true,
                'date' => $targetDate->toDateString(),
                'data' => [],
            ]);
        }

        $schedule = SchedulerNotification::with('questions')
            ->where('religion_id', $religionId)
            ->whereDate('start_date', '<=', $targetDate->toDateString())
            ->whereDate('end_date', '>=', $targetDate->toDateString())
            ->orderByDesc('id')
            ->first();

        $questions = ($schedule && $schedule->questions->isNotEmpty())
            ? $schedule->questions->values()
            : Question::where('religion_id', $religionId)
                ->where('status', true)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->limit(8)
                ->get()
                ->values();

        if ($questions->isEmpty()) {
            return response()->json([
                'success' => true,
                'date' => $targetDate->toDateString(),
                'data' => [],
            ]);
        }

        $answers = UserAnswer::where('user_id', $user->id)
            ->whereIn('question_id', $questions->pluck('id'))
            ->get()
            ->keyBy('question_id');

        $start = $targetDate->copy()->setTime(8, 0, 0);
        $isToday = $targetDate->equalTo($todayDate);
        $history = [];

        for ($i = 0; $i < $count; $i++) {
            $minutes = $count === 1 ? 0 : (int) round($i * 720 / ($count - 1));
            $slotTime = $start->copy()->addMinutes($minutes);

            if ($isToday && $slotTime->greaterThan($now)) {
                continue;
            }

            $qIdx = $count === 1 ? 0 : (int) round($i * ($questions->count() - 1) / ($count - 1));
            $question = $questions->get($qIdx);
            if (!$question) {
                continue;
            }

            $userAnswer = $answers->get($question->id);

            $history[] = [
                'question_id' => $question->id,
                'question' => $question->question,
                'image_url' => $question->image ? asset('images/' . ltrim($question->image, '/')) : null,
                'scheduled_time' => $slotTime->format('H:i'),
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
