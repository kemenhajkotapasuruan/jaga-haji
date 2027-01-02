<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PilgrimPayment extends Model
{
    use LogsActivity;

    public const DAM_CATEGORY_LUAR_NEGERI = 'LUAR_NEGERI';
    public const DAM_CATEGORY_DALAM_NEGERI = 'DALAM_NEGERI';
    public const DAM_CATEGORY_PUASA = 'PUASA';
    public const DAM_CATEGORY_HAJI_IFRAD = 'HAJI_IFRAD';

    public const DAM_LUAR_NEGERI_SQL = "UPPER(COALESCE(pay.dam_type, '')) LIKE '%LUAR%'";
    public const DAM_PUASA_SQL = "UPPER(COALESCE(pay.dam_type, '')) LIKE '%PUASA%'";
    public const DAM_HAJI_IFRAD_SQL = "UPPER(COALESCE(pay.dam_type, '')) LIKE '%IFRAD%'";
    public const DAM_DALAM_NEGERI_SQL = "(pay.dam_type IS NULL OR (UPPER(pay.dam_type) NOT LIKE '%LUAR%' AND UPPER(pay.dam_type) NOT LIKE '%PUASA%' AND UPPER(pay.dam_type) NOT LIKE '%IFRAD%'))";

    protected $fillable = [
        'enrollment_id',
        'payment_status',
        'siskohat_pay_code',
        'initial_deposit',
        'bpih_cost',
        'previous_deposit',
        'repayment_amount',
        'visa_fee',
        'benefit_value',
        'paid_at',
        'delayed_paid_year',
        'ex_bank',
        'is_reserve_payment',
        'dam_status',
        'dam_confirm_code',
        'dam_type',
        'dam_bank_name',
        'dam_depositor_name',
        'dam_reference_note',
        'dam_paid_at',
        'dam_handed_to_laz_at',
        'dam_distributed_by_laz_at',
        'dam_receipt_no',
        'dam_source_file',
    ];

    protected $casts = [
        'initial_deposit' => 'decimal:2',
        'bpih_cost' => 'decimal:2',
        'previous_deposit' => 'decimal:2',
        'repayment_amount' => 'decimal:2',
        'visa_fee' => 'decimal:2',
        'benefit_value' => 'decimal:2',
        'paid_at' => 'date',
        'is_reserve_payment' => 'boolean',
        'dam_paid_at' => 'date',
        'dam_handed_to_laz_at' => 'date',
        'dam_distributed_by_laz_at' => 'date',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(PilgrimEnrollment::class, 'enrollment_id');
    }

    public static function classifyDamType(?string $damType): string
    {
        $upper = strtoupper(trim((string) $damType));

        return match (true) {
            str_contains($upper, 'LUAR') => self::DAM_CATEGORY_LUAR_NEGERI,
            str_contains($upper, 'PUASA') => self::DAM_CATEGORY_PUASA,
            str_contains($upper, 'IFRAD') => self::DAM_CATEGORY_HAJI_IFRAD,
            default => self::DAM_CATEGORY_DALAM_NEGERI,
        };
    }

    public static function damCategoryOptions(): array
    {
        return [
            self::DAM_CATEGORY_LUAR_NEGERI => 'Luar Negeri',
            self::DAM_CATEGORY_DALAM_NEGERI => 'Dalam Negeri (BAZNAS / LAZ)',
            self::DAM_CATEGORY_PUASA => 'Puasa (Pengganti DAM)',
            self::DAM_CATEGORY_HAJI_IFRAD => 'Haji Ifrad',
        ];
    }

    public static function damCategoryLabel(?string $damType): string
    {
        return self::damCategoryOptions()[self::classifyDamType($damType)] ?? 'Dalam Negeri (BAZNAS / LAZ)';
    }

    public static function damTypeSuggestions(): array
    {
        return [
            'LUAR NEGERI',
            'PUASA',
            'HAJI IFRAD',
            'Badan Amil Zakat Nasional (BAZNAS)',
            'LAZ Nurul Hayat',
            'LAZIS Muhammadiyah (LAZISMU)',
            'LAZNAS Dewan Dakwah Islamiyah Indonesia',
            'LAZNAS Syarikat Islam',
            'LAZNAS Baitul Maal Hidayatullah (BMH)',
            'LAZISKU KB PII',
            'LAZNAS IKADI',
            'LAZNAS Al-Irsyad',
            'LAZNAS Al-Washliyah',
            'LAZNAS Wadah Inspirasi Zakat',
        ];
    }

    public static function shortDamType(?string $damType): string
    {
        $type = trim((string) $damType);
        if ($type === '') {
            return '';
        }

        return match (self::classifyDamType($type)) {
            self::DAM_CATEGORY_LUAR_NEGERI => 'Luar Negeri',
            self::DAM_CATEGORY_PUASA => 'Puasa (Pengganti DAM)',
            self::DAM_CATEGORY_HAJI_IFRAD => 'Haji Ifrad',
            default => mb_strimwidth(
                str_ireplace(
                    [
                        'DAM DALAM NEGERI - ',
                        'Badan Amil Zakat Nasional (BAZNAS)',
                        'LAZIS Muhammadiyah (LAZISMU)',
                        'LAZNAS Dewan Dakwah Islamiyah Indonesia',
                        'LAZNAS Baitul Maal Hidayatullah (BMH)',
                    ],
                    [
                        '',
                        'BAZNAS',
                        'LAZISMU',
                        'LAZNAS DDII',
                        'LAZNAS BMH',
                    ],
                    $type
                ),
                0,
                24,
                '…'
            ),
        };
    }

    /**
     * Terapkan filter multi-kategori DAM pada query model PilgrimPayment.
     *
     * @param  array<int, string>  $categories
     */
    public static function applyDamCategoriesFilter(Builder $query, array $categories): Builder
    {
        $categories = array_values(array_filter($categories));
        if ($categories === []) {
            return $query;
        }

        return $query
            ->where('dam_status', 'SUDAH')
            ->where(function (Builder $sub) use ($categories) {
                foreach ($categories as $category) {
                    $sub->orWhere(function (Builder $c) use ($category) {
                        match ($category) {
                            self::DAM_CATEGORY_LUAR_NEGERI => $c->whereRaw("UPPER(COALESCE(dam_type, '')) LIKE '%LUAR%'"),
                            self::DAM_CATEGORY_PUASA => $c->whereRaw("UPPER(COALESCE(dam_type, '')) LIKE '%PUASA%'"),
                            self::DAM_CATEGORY_HAJI_IFRAD => $c->whereRaw("UPPER(COALESCE(dam_type, '')) LIKE '%IFRAD%'"),
                            self::DAM_CATEGORY_DALAM_NEGERI => $c->whereRaw("(dam_type IS NULL OR (UPPER(dam_type) NOT LIKE '%LUAR%' AND UPPER(dam_type) NOT LIKE '%PUASA%' AND UPPER(dam_type) NOT LIKE '%IFRAD%'))"),
                            default => null,
                        };
                    });
                }
            });
    }
}
