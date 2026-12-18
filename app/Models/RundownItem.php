<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RundownItem extends Model
{
    protected $fillable = [
        'rundown_id',
        'activity',
        'location',
        'start_time',
        'end_time',
        'person_in_charge',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    // ── Relationships ──
    public function rundown(): BelongsTo
    {
        return $this->belongsTo(Rundown::class);
    }
}
