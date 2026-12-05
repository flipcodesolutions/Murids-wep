<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDailyProgress extends Model
{
    protected $table = 'user_daily_progress';

    protected $fillable = [
        'user_id',
        'progress_date',
        'app_open_count',
        'app_open_points',
        'reminder_open_count',
        'reminder_respond_count',
        'reminder_points',
        'consistency_points',
        'opened_question_ids',
        'responded_question_ids',
    ];

    protected function casts(): array
    {
        return [
            'progress_date' => 'date:Y-m-d',
            'opened_question_ids' => 'array',
            'responded_question_ids' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
