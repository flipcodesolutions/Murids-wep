<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quote;
use App\Models\Religion;
use App\Models\SchedulerNotification;
use App\Models\TodayFocus;
use App\Services\DailyProgressService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class QuoteController extends Controller
{
    #[OA\Get(
        path: "/api/quotes",
        summary: "Get quotes, today's focus, and today's progress for logged-in user",
        description: "Returns today's progress, today's focus, and quotes matching the authenticated user's registered religion and today's date",
        operationId: "getUserQuotes",
        tags: ["Quotes"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(response: 200, description: "Data retrieved successfully"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 404, description: "User religion not found")
        ]
    )]
    public function index(Request $request, DailyProgressService $progressService): JsonResponse
    {
        $user = $request->user();
        $religionId = $user?->profile?->religion_id;

        if (!$religionId) {
            return response()->json([
                'success' => false,
                'message' => 'User religion not found.',
                'data' => [],
            ], 404);
        }

        $today = $progressService->getTodayDateForUser($user);

        $todayQuote = Quote::with('religion:id,name')
            ->where('religion_id', $religionId)
            ->whereDate('quote_date', $today)
            ->orderByDesc('id')
            ->first();

        if (!$todayQuote) {
            $todayQuote = Quote::with('religion:id,name')
                ->where('religion_id', $religionId)
                ->orderByDesc('id')
                ->first();
        }

        $quotes = Quote::with('religion:id,name')
            ->where('religion_id', $religionId)
            ->orderByDesc('id')
            ->get();

        $todayFocus = TodayFocus::whereDate('focus_date', $today)
            ->orderByDesc('id')
            ->first()
            ?? TodayFocus::orderByDesc('id')->first();

        $nextReflection = $this->getNextReflection($user, $religionId, $today);

        $religion = Religion::find($religionId);

        return response()->json([
            'success' => true,
            'message' => 'Quotes retrieved successfully.',
            'religion_id' => $religionId,
            'religious_greeting' => $religion?->religious_greeting,
            'level_info' => $progressService->getLevelInfo($user),
            'today_progress' => $progressService->getDailyProgressSummary($user),
            'today_focus' => $todayFocus,
            'next_reflection' => $nextReflection,
            'quote' => $todayQuote,
            'data' => $quotes,
        ], 200);
    }

    private function getNextReflection($user, int $religionId, string $today): ?array
    {
        $count = min(8, max(0, (int) ($user->profile?->reminder_count ?? 0)));
        if ($count <= 0) {
            return null;
        }

        $timezone = $user->profile?->timezone ?: config('app.timezone', 'UTC');
        if (strtoupper(trim($timezone)) === 'IST') {
            $timezone = 'Asia/Kolkata';
        }
        try {
            $now = Carbon::now($timezone);
        } catch (\Throwable) {
            $now = Carbon::now('UTC');
        }

        $start = Carbon::createFromTime(8, 0, 0, $now->timezone);
        $slots = [];
        if ($count === 1) {
            $slots[] = $start->copy();
        } else {
            for ($i = 0; $i < $count; $i++) {
                $minutes = (int) round($i * 720 / ($count - 1));
                $slots[] = $start->copy()->addMinutes($minutes);
            }
        }

        $nextSlotIndex = null;
        $nextSlotTime = null;
        foreach ($slots as $idx => $slotTime) {
            if ($slotTime->greaterThan($now)) {
                $nextSlotIndex = $idx;
                $nextSlotTime = $slotTime;
                break;
            }
        }

        if ($nextSlotIndex === null) {
            return null;
        }

        $schedule = SchedulerNotification::with('questions')
            ->where('religion_id', $religionId)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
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
            return null;
        }

        $qIdx = $count === 1
            ? 0
            : (int) round($nextSlotIndex * ($questions->count() - 1) / ($count - 1));
        $question = $questions->get($qIdx);

        if (!$question) {
            return null;
        }

        $diffMinutes = (int) $now->diffInMinutes($nextSlotTime);
        $hours = intdiv($diffMinutes, 60);
        $mins = $diffMinutes % 60;
        $inText = $hours > 0
            ? ($mins > 0 ? "In {$hours}h {$mins}m" : "In {$hours}h")
            : "In {$mins}m";

        return [
            'question_id' => $question->id,
            'question' => $question->question,
            'image_url' => $question->image ? asset('images/' . ltrim($question->image, '/')) : null,
            'scheduled_time' => $nextSlotTime->format('H:i'),
            'in_minutes' => $diffMinutes,
            'in_text' => $inText,
        ];
    }
}
