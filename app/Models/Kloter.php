<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kloter extends Model
{
    protected $fillable = [
        'hajj_season_id',
        'code',
        'embarkation_code',
        'flight_no',
        'departure_at',
        'capacity',
        'lead_officer_name',
        'medical_officer_name',
        'notes',
    ];

    protected $casts = [
        'departure_at' => 'datetime',
    ];

    public function hajjSeason(): BelongsTo
    {
        return $this->belongsTo(HajjSeason::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(PilgrimEnrollment::class);
    }
}
