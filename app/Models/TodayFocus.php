<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TodayFocus extends Model
{
    protected $table = 'today_focuses';

    protected $fillable = [
        'title',
        'description',
        'image',
        'focus_date',
    ];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return [
            'focus_date' => 'date:Y-m-d',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        return asset('images/' . ltrim($this->image, '/'));
    }
}
