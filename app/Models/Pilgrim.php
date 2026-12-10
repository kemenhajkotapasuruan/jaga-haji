<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Pilgrim extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'no_porsi',
        'no_spph',
        'nik',
        'nik_is_valid',
        'full_name',
        'father_name',
        'passport_name',
        'gender',
        'birth_place',
        'birth_date',
        'blood_type',
        'occupation_code',
        'occupation',
        'education_code',
        'education',
        'address',
        'rt',
        'rw',
        'subdistrict_id',
        'raw_subdistrict',
        'district_id',
        'family_group_id',
        'family_role',
        'postal_code',
        'city_name',
        'province_name',
        'phone_home',
        'phone_mobile',
        'phone_is_valid',
        'registered_at',
        'delegated_at',
        'hajj_history_status',
        'siskohat_active_status',
    ];

    protected $casts = [
        'nik_is_valid' => 'boolean',
        'phone_is_valid' => 'boolean',
        'birth_date' => 'date',
        'registered_at' => 'date',
        'delegated_at' => 'date',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function subdistrict(): BelongsTo
    {
        return $this->belongsTo(Subdistrict::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(PilgrimEnrollment::class);
    }

    public function mahramMergersAsPrimary(): HasMany
    {
        return $this->hasMany(MahramMerger::class, 'primary_pilgrim_id');
    }

    public function mahramMergersAsMerged(): HasMany
    {
        return $this->hasMany(MahramMerger::class, 'merged_pilgrim_id');
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(PilgrimMutation::class);
    }

    public function familyGroup(): BelongsTo
    {
        return $this->belongsTo(FamilyGroup::class);
    }

    public function delegations(): HasMany
    {
        return $this->hasMany(PilgrimDelegation::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(PilgrimFile::class);
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        if (! $this->phone_is_valid || ! $this->phone_mobile) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $this->phone_mobile);
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }

        return "https://wa.me/{$digits}";
    }

    public function getMaskedNikAttribute(): ?string
    {
        if (! $this->nik) {
            return null;
        }

        if (strlen($this->nik) < 10) {
            return $this->nik;
        }

        return substr($this->nik, 0, 6) . '******' . substr($this->nik, -4);
    }
}
