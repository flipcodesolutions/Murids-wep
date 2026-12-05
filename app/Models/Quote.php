<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quote extends Model
{
    protected $fillable = [
        'religion_id',
        'quote',
        'quote_date',
    ];

    protected function casts(): array
    {
        return [
            'quote_date' => 'date:Y-m-d',
        ];
    }

    public function religion(): BelongsTo
    {
        return $this->belongsTo(Religion::class);
    }
}
