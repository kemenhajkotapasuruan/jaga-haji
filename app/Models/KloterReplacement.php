<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KloterReplacement extends Model
{
    protected $fillable = [
        'kloter_id',
        'hajj_season_id',
        'replaced_enrollment_id',
        'replacement_enrollment_id',
        'reason',
        'reason_notes',
        'kafilah',
        'rombongan',
        'regu',
        'seat_order',
        'processed_by',
        'replaced_at',
    ];

    protected $casts = [
        'replaced_at' => 'datetime',
    ];

    public function kloter(): BelongsTo
    {
        return $this->belongsTo(Kloter::class);
    }

    public function hajjSeason(): BelongsTo
    {
        return $this->belongsTo(HajjSeason::class);
    }

    public function replacedEnrollment(): BelongsTo
    {
        return $this->belongsTo(PilgrimEnrollment::class, 'replaced_enrollment_id');
    }

    public function replacementEnrollment(): BelongsTo
    {
        return $this->belongsTo(PilgrimEnrollment::class, 'replacement_enrollment_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
