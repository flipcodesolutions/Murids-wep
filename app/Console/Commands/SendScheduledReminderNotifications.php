<?php

namespace App\Console\Commands;

use App\Models\Question;
use App\Models\SchedulerNotification;
use App\Models\UserProfile;
use App\Services\FirebaseNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendScheduledReminderNotifications extends Command
{
    protected $signature = 'notifications:send-scheduled';

    protected $description = 'Send scheduled reminder push notifications between 8:00 AM and 8:00 PM based on user reminder_count and timezone';

    public function handle(FirebaseNotificationService $firebase): int
    {
        $profiles = UserProfile::query()
            ->where('notification_enabled', true)
            ->whereNotNull('device_token')
            ->where('device_token', '!=', '')
            ->where('reminder_count', '>', 0)
            ->whereNotNull('religion_id')
            ->get();

        $sentCount = 0;

        foreach ($profiles as $profile) {
            $timezone = $profile->timezone ?: config('app.timezone', 'UTC');

            try {
                $now = Carbon::now($timezone);
            } catch (\Throwable) {
                $now = Carbon::now('UTC');
            }

            $count = min(8, max(1, (int) $profile->reminder_count));
            $slots = $this->buildTimeSlots($count);
            $currentHm = $now->format('H:i');

            $slotIndex = array_search($currentHm, $slots, true);
            if ($slotIndex === false) {
                continue;
            }

            $cacheKey = "reminder_sent_{$profile->user_id}_{$now->toDateString()}_slot_{$slotIndex}";
            if (!Cache::add($cacheKey, true, now()->addHours(24))) {
                continue;
            }

            $questions = $this->getQuestionsForDate($profile->religion_id, $now->toDateString());
            if ($questions->isEmpty()) {
                continue;
            }

            $questionIndex = $count === 1
                ? 0
                : (int) round($slotIndex * ($questions->count() - 1) / ($count - 1));

            $question = $questions->get($questionIndex);
            if (!$question) {
                continue;
            }

            try {
                $firebase->sendToToken(
                    $profile->device_token,
                    'Daily Reminder',
                    $question->question,
                    [
                        'question_id' => (string) $question->id,
                        'religion_id' => (string) $profile->religion_id,
                        'image' => $question->image ? asset('images/' . ltrim($question->image, '/')) : '',
                    ]
                );
                $sentCount++;
            } catch (\Throwable $e) {
                Log::error("Scheduled notification failed for user {$profile->user_id}: {$e->getMessage()}");
            }
        }

        $this->info("Sent {$sentCount} scheduled reminder notification(s).");

        return self::SUCCESS;
    }

    private function buildTimeSlots(int $count): array
    {
        $start = Carbon::createFromTime(8, 0, 0);

        if ($count === 1) {
            return [$start->format('H:i')];
        }

        $slots = [];
        for ($i = 0; $i < $count; $i++) {
            $minutes = (int) round($i * 720 / ($count - 1));
            $slots[] = $start->copy()->addMinutes($minutes)->format('H:i');
        }

        return $slots;
    }

    private function getQuestionsForDate(int $religionId, string $date)
    {
        $schedule = SchedulerNotification::with('questions')
            ->where('religion_id', $religionId)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->orderByDesc('id')
            ->first();

        if ($schedule && $schedule->questions->isNotEmpty()) {
            return $schedule->questions->values();
        }

        return Question::query()
            ->where('religion_id', $religionId)
            ->where('status', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->limit(8)
            ->get()
            ->values();
    }
}
