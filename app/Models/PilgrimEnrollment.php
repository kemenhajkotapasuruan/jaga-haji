<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PilgrimEnrollment extends Model
{
    use LogsActivity;

    protected $fillable = [
        'hajj_season_id',
        'pilgrim_id',
        'quota_category',
        'repayment_stage',
        'is_eligible_repayment',
        'eligible_verified_at',
        'stage2_reason',
        'is_system_failure',
        'system_failure_note',
        'estimated_departure_year',
        'embarkation_code',
        'kbihu_id',
        'bank_branch_id',
        'bank_account_no',
        'departure_status',
        'mutation_status',
        'delay_reason_id',
        'delay_reason_note',
        'kloter_id',
        'kloter',
        'kafilah',
        'rombongan',
        'regu',
        'kloter_role',
        'seat_order',
        'business_class_priority',
        'business_class_companion_for_id',
        'is_disability',
        'is_resti',
        'is_delayed_prev_kloter',
        'nusuk_card_status',
        'nusuk_distributed_at',
        'suitcase_status',
        'has_suitcase',
        'has_uniform',
        'has_bracelet',
        'has_manasik_book',
        'monitoring_sheet_no',
        'last_monitored_at',
    ];

    protected $casts = [
        'last_monitored_at' => 'datetime',
        'eligible_verified_at' => 'datetime',
        'is_eligible_repayment' => 'boolean',
        'is_system_failure' => 'boolean',
        'has_suitcase' => 'boolean',
        'has_uniform' => 'boolean',
        'has_bracelet' => 'boolean',
        'has_manasik_book' => 'boolean',
        'is_disability' => 'boolean',
        'is_resti' => 'boolean',
        'is_delayed_prev_kloter' => 'boolean',
        'nusuk_distributed_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    public function isCadangan(): bool
    {
        return $this->quota_category === 'CADANGAN';
    }

    public function scopeEligibleRepayment(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('is_eligible_repayment'), true);
    }

    public static function isCadanganByPorsi(?string $noPorsi, ?int $seasonId = null): bool
    {
        $clean = preg_replace('/\D+/', '', (string) $noPorsi);
        if ($clean === '') {
            return false;
        }

        $targetSeasonId = $seasonId ?? HajjSeason::active()?->id;

        return static::where('quota_category', 'CADANGAN')
            ->when($targetSeasonId, fn (Builder $q) => $q->where('hajj_season_id', $targetSeasonId))
            ->whereHas('pilgrim', fn (Builder $q) => $q->where('no_porsi', $clean))
            ->exists();
    }

    public function hajjSeason(): BelongsTo
    {
        return $this->belongsTo(HajjSeason::class);
    }

    public function pilgrim(): BelongsTo
    {
        return $this->belongsTo(Pilgrim::class);
    }

    public function kbihu(): BelongsTo
    {
        return $this->belongsTo(Kbihu::class);
    }

    public function bankBranch(): BelongsTo
    {
        return $this->belongsTo(BankBranch::class);
    }

    public function delayReason(): BelongsTo
    {
        return $this->belongsTo(DelayReason::class);
    }

    public function healthRecord(): HasOne
    {
        return $this->hasOne(PilgrimHealthRecord::class, 'enrollment_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(PilgrimPayment::class, 'enrollment_id');
    }

    public function document(): HasOne
    {
        return $this->hasOne(PilgrimDocument::class, 'enrollment_id');
    }

    public function mitigationCases(): HasMany
    {
        return $this->hasMany(MitigationCase::class, 'enrollment_id');
    }

    public function openMitigationCases(): HasMany
    {
        return $this->hasMany(MitigationCase::class, 'enrollment_id')
            ->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH']);
    }

    public function kloterRef(): BelongsTo
    {
        return $this->belongsTo(Kloter::class, 'kloter_id');
    }

    public function businessClassCompanionFor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'business_class_companion_for_id');
    }

    public function operationalTags(): BelongsToMany
    {
        return $this->belongsToMany(OperationalTag::class, 'enrollment_operational_tag');
    }

    public function files(): HasMany
    {
        return $this->hasMany(PilgrimFile::class, 'enrollment_id');
    }

    public function scopeForUser(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query;
        }

        if ($user->isAdminKbihu() && $user->kbihu_id) {
            return $query->where('kbihu_id', $user->kbihu_id);
        }

        if ($user->isPetugasKua() && $user->district_id) {
            return $query->whereHas('pilgrim', fn (Builder $q) => $q->where('district_id', $user->district_id));
        }

        return $query;
    }

    public function scopeNotMutatedOut(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $q) {
                $q->whereNull('pilgrim_enrollments.mutation_status')
                    ->orWhere('pilgrim_enrollments.mutation_status', '!=', 'MUTASI_KELUAR_SELESAI');
            })
            ->where(function (Builder $q) {
                $q->where('pilgrim_enrollments.departure_status', '!=', 'MUTASI_KELUAR')
                    ->orWhere('pilgrim_enrollments.mutation_status', 'MUTASI_KELUAR_PROSES');
            });
    }

    public function scopeActiveDeparting(Builder $query): Builder
    {
        return $query->notMutatedOut()
            ->where('pilgrim_enrollments.departure_status', 'BERANGKAT');
    }

    public function getIsReadyToFlyAttribute(): bool
    {
        return $this->departure_status === 'BERANGKAT'
            && $this->mutation_status !== 'MUTASI_KELUAR_SELESAI'
            && in_array($this->healthRecord?->istithaah_status, ['MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN'], true)
            && $this->payment?->payment_status === 'LUNAS'
            && $this->document?->verification_status === 'TERIMA'
            && $this->document?->biovisa_status === 'SUDAH';
    }
}
