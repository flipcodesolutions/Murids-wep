<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDailyProgress;
use Carbon\Carbon;

class DailyProgressService
{
    public function getTodayDateForUser(User $user): string
    {
        $timezone = $user->profile?->timezone ?: config('app.timezone', 'UTC');
        if (strtoupper(trim($timezone)) === 'IST') {
            $timezone = 'Asia/Kolkata';
        }

        try {
            return Carbon::now($timezone)->toDateString();
        } catch (\Throwable) {
            return Carbon::now('UTC')->toDateString();
        }
    }

    public function getOrCreateToday(User $user): UserDailyProgress
    {
        $date = $this->getTodayDateForUser($user);

        return UserDailyProgress::firstOrCreate(
            ['user_id' => $user->id, 'progress_date' => $date],
            [
                'app_open_count' => 0,
                'app_open_points' => 0,
                'reminder_open_count' => 0,
                'reminder_respond_count' => 0,
                'reminder_points' => 0,
                'consistency_points' => 0,
                'opened_question_ids' => [],
                'responded_question_ids' => [],
            ]
        );
    }

    public function recordAppOpen(User $user): array
    {
        $progress = $this->getOrCreateToday($user);

        if ($progress->app_open_count === 0) {
            $progress->app_open_points = 5;
        } elseif ($progress->app_open_points < 10) {
            $progress->app_open_points = min(10, $progress->app_open_points + 1);
        }

        $progress->app_open_count += 1;

        if ($progress->consistency_points === 0) {
            $progress->consistency_points = 5;
        }

        $progress->save();

        return $this->getDailyProgressSummary($user);
    }

    public function recordReminderOpen(User $user, int $questionId): array
    {
        $progress = $this->getOrCreateToday($user);
        $opened = $progress->opened_question_ids ?? [];

        if (!in_array($questionId, $opened, true)) {
            $opened[] = $questionId;
            $progress->opened_question_ids = $opened;
            $progress->reminder_open_count += 1;
            $progress->reminder_points += 3;
        }

        if ($progress->consistency_points === 0) {
            $progress->consistency_points = 5;
        }

        $progress->save();

        return $this->getDailyProgressSummary($user);
    }

    public function recordReminderRespond(User $user, int $questionId): array
    {
        $progress = $this->getOrCreateToday($user);
        $opened = $progress->opened_question_ids ?? [];
        $responded = $progress->responded_question_ids ?? [];

        if (!in_array($questionId, $opened, true)) {
            $opened[] = $questionId;
            $progress->opened_question_ids = $opened;
            $progress->reminder_open_count += 1;
            $progress->reminder_points += 3;
        }

        if (!in_array($questionId, $responded, true)) {
            $responded[] = $questionId;
            $progress->responded_question_ids = $responded;
            $progress->reminder_respond_count += 1;
            $progress->reminder_points += 5;
        }

        if ($progress->consistency_points === 0) {
            $progress->consistency_points = 5;
        }

        $progress->save();

        return $this->getDailyProgressSummary($user);
    }

    public function getDailyProgressSummary(User $user): array
    {
        $today = $this->getTodayDateForUser($user);
        $progress = UserDailyProgress::where('user_id', $user->id)
            ->where('progress_date', $today)
            ->first();

        $appPoints = $progress ? $progress->app_open_points : 0;
        $appPercentage = min(100, ($appPoints / 10) * 100);

        $reminderCount = (int) ($user->profile?->reminder_count ?? 0);
        $maxReminderPoints = $reminderCount > 0 ? ($reminderCount * 8) : 0;
        $reminderPoints = $progress ? $progress->reminder_points : 0;
        $reminderPercentage = $maxReminderPoints > 0
            ? min(100, ($reminderPoints / $maxReminderPoints) * 100)
            : 0;

        $weekStart = Carbon::parse($today)->subDays(6)->toDateString();
        $activeDays = UserDailyProgress::where('user_id', $user->id)
            ->whereBetween('progress_date', [$weekStart, $today])
            ->where('consistency_points', '>', 0)
            ->count();

        $consistencyPercentage = min(100, ($activeDays / 5) * 100);

        $dailyProgress = round(
            ($appPercentage * 0.10) + ($reminderPercentage * 0.75) + ($consistencyPercentage * 0.15),
            2
        );

        return [
            'date' => $today,
            'percentage' => (int) round($dailyProgress),
            'exact_percentage' => $dailyProgress,
            'app_opening' => [
                'points' => $appPoints,
                'max_points' => 10,
                'percentage' => round($appPercentage, 2),
                'weight' => 10,
            ],
            'reminder_engagement' => [
                'points' => $reminderPoints,
                'max_points' => $maxReminderPoints,
                'reminder_count' => $reminderCount,
                'percentage' => round($reminderPercentage, 2),
                'weight' => 75,
            ],
            'daily_consistency' => [
                'active_days' => $activeDays,
                'target_days' => 5,
                'points' => $progress ? $progress->consistency_points : 0,
                'percentage' => round($consistencyPercentage, 2),
                'weight' => 15,
            ],
        ];
    }
}
