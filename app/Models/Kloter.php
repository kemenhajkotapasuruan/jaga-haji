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
        'embarkation_name',
        'airline',
        'flight_no',
        'departure_at',
        'capacity',
        'officer_seat_count',
        'tphd_seat_count',
        'total_rombongan',
        'total_kafilah',
        'is_last_kloter',
        'lead_officer_name',
        'worship_guide_name',
        'medical_officer_name',
        'nurse_officer_name',
        'phd_officer_name',
        'pramanifest_status',
        'pramanifest_finalized_at',
        'pramanifest_finalized_by',
        'spma_number',
        'spma_issued_at',
        'notes',
    ];

    protected $casts = [
        'departure_at' => 'datetime',
        'is_last_kloter' => 'boolean',
        'pramanifest_finalized_at' => 'datetime',
        'spma_issued_at' => 'date',
    ];

    public function hajjSeason(): BelongsTo
    {
        return $this->belongsTo(HajjSeason::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(PilgrimEnrollment::class);
    }

    public function replacements(): HasMany
    {
        return $this->hasMany(KloterReplacement::class);
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pramanifest_finalized_by');
    }

    /**
     * Jumlah maksimal jemaah dalam pramanifest sesuai SE-3/PL/2026 E.7.f:
     * total seat tersedia dikurangi jumlah seat petugas kloter dan TPHD.
     */
    public function maxPilgrimSeats(): int
    {
        $officers = (int) ($this->officer_seat_count ?? 4);
        $tphd = (int) ($this->tphd_seat_count ?? 2);

        return max(0, (int) $this->capacity - $officers - $tphd);
    }

    public function isPramanifestFinal(): bool
    {
        return $this->pramanifest_status === 'REQUEST_VISA_FINAL';
    }
}
