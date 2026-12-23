<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HajjSeason extends Model
{
    protected $fillable = [
        'hijri_year',
        'gregorian_year',
        'name',
        'allocated_quota',
        'regulation_ref',
        'default_bpih_amount',
        'repayment_hours',
        'repayment_deadline',
        'stage1_start_date',
        'stage1_deadline',
        'stage2_doc_deadline',
        'stage2_start_date',
        'final_deadline',
        'mutation_deadline',
        'mutation_regulation_ref',
        'passport_deadline',
        'passport_regulation_ref',
        'is_active',
    ];

    protected $casts = [
        'allocated_quota' => 'integer',
        'default_bpih_amount' => 'decimal:2',
        'repayment_deadline' => 'date',
        'stage1_start_date' => 'date',
        'stage1_deadline' => 'date',
        'stage2_doc_deadline' => 'date',
        'stage2_start_date' => 'date',
        'final_deadline' => 'date',
        'mutation_deadline' => 'date',
        'passport_deadline' => 'date',
        'is_active' => 'boolean',
    ];

    public static function formatDateShort(?Carbon $date): string
    {
        return $date ? $date->copy()->locale('id')->translatedFormat('d M Y') : 'Belum diatur';
    }

    public static function formatDateLong(?Carbon $date): string
    {
        return $date ? $date->copy()->locale('id')->translatedFormat('d F Y') : 'Belum diatur';
    }

    public function stage1PeriodLabel(): string
    {
        if ($this->stage1_start_date && $this->stage1_deadline) {
            $start = $this->stage1_start_date->copy()->locale('id');
            $end = $this->stage1_deadline->copy()->locale('id');
            if ($start->year === $end->year && $start->month === $end->month) {
                return $start->format('d') . ' – ' . $end->translatedFormat('d M Y');
            }
            if ($start->year === $end->year) {
                return $start->translatedFormat('d M') . ' – ' . $end->translatedFormat('d M Y');
            }

            return $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y');
        }

        return $this->stage1_deadline ? 's.d. ' . self::formatDateShort($this->stage1_deadline) : 'Belum diatur';
    }

    public function stage2PeriodLabel(): string
    {
        if ($this->stage2_start_date && $this->final_deadline) {
            $start = $this->stage2_start_date->copy()->locale('id');
            $end = $this->final_deadline->copy()->locale('id');
            if ($start->year === $end->year && $start->month === $end->month) {
                return $start->format('d') . ' – ' . $end->translatedFormat('d M Y');
            }
            if ($start->year === $end->year) {
                return $start->translatedFormat('d M') . ' – ' . $end->translatedFormat('d M Y');
            }

            return $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y');
        }

        return $this->final_deadline ? 's.d. ' . self::formatDateShort($this->final_deadline) : 'Belum diatur';
    }

    /**
     * Batas akhir pengajuan / entri usulan Gagal Sistem -> Tahap II.
     * Mengacu pada batas entri usulan Tahap II di SISKOHAT (stage2_doc_deadline),
     * atau fallback ke batas akhir pelunasan Tahap II (final_deadline) bila belum diisi.
     */
    public function systemFailureDeadline(): ?Carbon
    {
        return $this->stage2_doc_deadline ?? $this->final_deadline;
    }

    /**
     * Cek apakah fitur usulan Gagal Sistem masih dibuka pada tanggal tertentu (inklusif s.d. tanggal batas).
     */
    public function isSystemFailureProposalOpen(?Carbon $at = null): bool
    {
        $deadline = $this->systemFailureDeadline();
        if (! $deadline) {
            return true;
        }

        $today = ($at ?? Carbon::today())->copy()->startOfDay();

        return $today->lte($deadline->copy()->startOfDay());
    }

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
        static::saving(function (self $season) {
            if ($season->stage1_deadline && (! $season->repayment_deadline || $season->isDirty('stage1_deadline'))) {
                $season->repayment_deadline = $season->stage1_deadline;
            }
        });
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
