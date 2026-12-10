<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HajjSeason extends Model
{
    protected $fillable = [
        'hijri_year',
        'gregorian_year',
        'name',
        'default_bpih_amount',
        'repayment_deadline',
        'stage1_deadline',
        'stage2_doc_deadline',
        'final_deadline',
        'mutation_deadline',
        'passport_deadline',
        'is_active',
    ];

    protected $casts = [
        'default_bpih_amount' => 'decimal:2',
        'repayment_deadline' => 'date',
        'stage1_deadline' => 'date',
        'stage2_doc_deadline' => 'date',
        'final_deadline' => 'date',
        'mutation_deadline' => 'date',
        'passport_deadline' => 'date',
        'is_active' => 'boolean',
    ];

    public function enrollments(): HasMany
    {
        return $this->hasMany(PilgrimEnrollment::class);
    }

    public function mahramMergers(): HasMany
    {
        return $this->hasMany(MahramMerger::class);
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(PilgrimMutation::class);
    }

    protected static ?self $activeSeasonCache = null;

    protected static bool $activeSeasonLoaded = false;

    protected static function booted(): void
    {
        static::saved(fn () => static::clearActiveCache());
        static::deleted(fn () => static::clearActiveCache());
    }

    public static function clearActiveCache(): void
    {
        static::$activeSeasonCache = null;
        static::$activeSeasonLoaded = false;
    }

    public static function active(): ?self
    {
        if (! static::$activeSeasonLoaded) {
            static::$activeSeasonCache = static::where('is_active', true)->first()
                ?? static::latest('hijri_year')->first();
            static::$activeSeasonLoaded = true;
        }

        return static::$activeSeasonCache;
    }
}
