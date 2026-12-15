<?php

namespace App\Console\Commands;

use App\Models\Notification;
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
            if (strtoupper(trim($timezone)) === 'IST') {
                $timezone = 'Asia/Kolkata';
            }

            try {
                $now = Carbon::now($timezone);
            } catch (\Throwable) {
                $now = Carbon::now('UTC');
            }

            $count = min(8, max(1, (int) $profile->reminder_count));
            $slots = $this->buildTimeSlots($count, $now);

            $slotIndex = null;
            foreach ($slots as $idx => $slotTime) {
                $diff = abs($now->diffInMinutes($slotTime, false));
                if ($diff <= 1) {
                    $slotIndex = $idx;
                    break;
                }
            }
            if ($slotIndex === null) {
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
                $result = $firebase->sendToToken(
                    $profile->device_token,
                    'Daily Reminder',
                    $question->question,
                    [
                        'question_id' => (string) $question->id,
                        'religion_id' => (string) $profile->religion_id,
                        'image' => $question->image ? asset('images/' . ltrim($question->image, '/')) : '',
                    ]
                );

                if (!empty($result['success'])) {
                    $sentCount++;
                    Notification::create([
                        'user_id' => $profile->user_id,
                        'title' => 'Daily Reminder',
                        'body' => $question->question,
                        'type' => 'question:' . $question->id,
                        'sent_at' => now(),
                        'is_read' => false,
                    ]);
                    Log::info("Scheduled notification sent to user {$profile->user_id} (slot {$slotIndex}, question {$question->id})");
                } else {
                    Log::error("Scheduled notification FCM error for user {$profile->user_id}: " . ($result['message'] ?? 'Unknown error'));
                }
            } catch (\Throwable $e) {
                Log::error("Scheduled notification failed for user {$profile->user_id}: {$e->getMessage()}");
            }
        }

        $this->info("Sent {$sentCount} scheduled reminder notification(s).");

        return self::SUCCESS;
    }

    private function buildTimeSlots(int $count, Carbon $now): array
    {
        $start = $now->copy()->setTime(8, 0, 0);

        if ($count === 1) {
            return [$start];
        }

        $slots = [];
        for ($i = 0; $i < $count; $i++) {
            $minutes = (int) round($i * 720 / ($count - 1));
            $slots[] = $start->copy()->addMinutes($minutes);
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
            ->where('is_default', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(8)
            ->get()
            ->values();
    }
}
