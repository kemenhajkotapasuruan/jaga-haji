<?php

namespace App\Services\Imports;

use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\DelayReason;
use App\Models\District;
use App\Models\Kbihu;
use App\Models\Subdistrict;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class DataSanitizerService
{
    private ?array $kbihuCache = null;
    private ?array $districtCache = null;
    private ?array $subdistrictCache = null;
    private ?array $delayReasonCache = null;

    public function cleanText(mixed $value): ?string
    {
        if ($value === null || is_bool($value)) {
            return null;
        }

        $str = (string) $value;
        $str = str_replace(["\r", "\n", "\u{00A0}"], ' ', $str);
        $cleaned = trim(preg_replace('/\s+/', ' ', $str));

        if (
            $cleaned === ''
            || $cleaned === "'"
            || str_starts_with($cleaned, '=')
            || in_array(strtoupper($cleaned), ['NAN', '-', '--', '---', '----', 'NULL', '#N/A', '#REF!', '#VALUE!', '#NAME?', '#DIV/0!', '#NUM!', '#NULL!'], true)
        ) {
            return null;
        }

        return $cleaned;
    }

    public function cleanNoPorsi(mixed $raw): ?string
    {
        $val = $this->cleanText($raw);
        if (! $val) {
            return null;
        }

        $val = ltrim($val, "'");
        $digits = preg_replace('/\D+/', '', $val);

        return strlen($digits) >= 8 ? $digits : null;
    }

    public function cleanPostalCode(mixed $raw): ?string
    {
        $val = $this->cleanText($raw);
        if (! $val) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $val) ?? '';

        return (strlen($digits) >= 4 && strlen($digits) <= 10) ? $digits : null;
    }

    /**
     * @return array{nik: ?string, is_valid: bool, anomaly: ?string}
     */
    public function cleanNik(mixed $raw): array
    {
        $val = $this->cleanText($raw);
        if (! $val) {
            return ['nik' => null, 'is_valid' => false, 'anomaly' => 'INVALID_NIK'];
        }

        $val = ltrim($val, "'");

        if (preg_match('/[eE]\+/', $val)) {
            return ['nik' => $val, 'is_valid' => false, 'anomaly' => 'INVALID_NIK'];
        }

        $digitsOnly = preg_replace('/\D+/', '', $val);
        if (strlen($digitsOnly) === 16 && $digitsOnly === $val) {
            return ['nik' => $digitsOnly, 'is_valid' => true, 'anomaly' => null];
        }

        return ['nik' => $val, 'is_valid' => false, 'anomaly' => 'INVALID_NIK'];
    }

    /**
     * @return array{phone: ?string, is_valid: bool}
     */
    public function cleanPhone(mixed $raw): array
    {
        $val = $this->cleanText($raw);
        if (! $val) {
            return ['phone' => null, 'is_valid' => false];
        }

        $digits = preg_replace('/\D+/', '', $val);
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            return ['phone' => null, 'is_valid' => false];
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return ['phone' => $digits, 'is_valid' => true];
    }

    public function cleanGender(mixed $raw): ?string
    {
        $val = strtoupper((string) $this->cleanText($raw));
        if (in_array($val, ['L', 'LAKI-LAKI', 'PRIA'], true)) {
            return 'L';
        }
        if (in_array($val, ['P', 'PEREMPUAN', 'WANITA'], true)) {
            return 'P';
        }

        return null;
    }

    public function cleanPassportNo(mixed $raw): ?string
    {
        $val = $this->cleanText($raw);
        if (! $val || $val === '0') {
            return null;
        }

        return strtoupper(str_replace(' ', '', $val));
    }

    public function parseDate(mixed $raw): ?Carbon
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        // Excel numeric serial date
        if (is_numeric($raw) && (float) $raw > 2000 && (float) $raw < 90000) {
            try {
                $dt = Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw));
                return $dt->year > 1905 ? $dt->startOfDay() : null;
            } catch (\Throwable) {
                return null;
            }
        }

        $val = $this->cleanText($raw);
        if (! $val) {
            return null;
        }

        $val = str_replace('\\', '/', $val);

        $indonesianMonths = [
            'Januari' => 'January', 'Februari' => 'February', 'Maret' => 'March',
            'April' => 'April', 'Mei' => 'May', 'Juni' => 'June',
            'Juli' => 'July', 'Agustus' => 'August', 'September' => 'September',
            'Oktober' => 'October', 'November' => 'November', 'Desember' => 'December',
        ];
        $val = str_ireplace(array_keys($indonesianMonths), array_values($indonesianMonths), $val);

        $formats = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'j F Y', 'd F Y'];
        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat($format, $val);
                if ($date && $date->year > 1905) {
                    return $date->startOfDay();
                }
            } catch (\Throwable) {
                // try next format
            }
        }

        try {
            $date = Carbon::parse($val);
            return $date->year > 1905 ? $date->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function parseRupiah(mixed $raw): ?float
    {
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }

        $val = $this->cleanText($raw);
        if (! $val) {
            return null;
        }

        if (str_contains($val, ',')) {
            $normalized = str_replace('.', '', $val);
            $normalized = str_replace(',', '.', $normalized);
            if (str_starts_with($normalized, '.')) {
                $normalized = '0' . $normalized;
            }
            return is_numeric($normalized) ? (float) $normalized : null;
        }

        $numeric = preg_replace('/[^\d.]/', '', $val);
        return is_numeric($numeric) ? (float) $numeric : null;
    }

    public function parseYesNo(mixed $raw): bool
    {
        $val = strtoupper((string) $this->cleanText($raw));
        return in_array($val, ['SUDAH', 'YA', 'YES', 'V', '1', 'TRUE', 'TERIMA', 'LUNAS'], true);
    }

    public function mapQuotaCategory(mixed $raw, string $default = 'URUT_PORSI'): string
    {
        $val = strtoupper((string) $this->cleanText($raw));
        return match (true) {
            str_contains($val, 'LANSIA') => 'LANSIA',
            str_contains($val, 'LUNAS TUNDA') => 'LUNAS_TUNDA',
            str_contains($val, 'CADANGAN') => 'CADANGAN',
            str_contains($val, 'URUT') => 'URUT_PORSI',
            default => $default,
        };
    }

    public function mapDepartureStatus(mixed $raw): ?string
    {
        $val = strtoupper((string) $this->cleanText($raw));
        if (! $val) {
            return null;
        }

        return match (true) {
            str_contains($val, 'BERANGKAT') => 'BERANGKAT',
            str_contains($val, 'TUNDA') => 'TUNDA',
            str_contains($val, 'BATAL') => 'BATAL',
            str_contains($val, 'WAFAT') => 'WAFAT',
            default => null,
        };
    }

    public function mapIstithaahStatus(mixed $raw): ?string
    {
        $val = strtoupper((string) $this->cleanText($raw));
        if (! $val) {
            return null;
        }

        if (str_contains($val, 'TIDAK MEMENUHI')) {
            return 'TIDAK_MEMENUHI';
        }
        if (str_contains($val, 'PENDAMPINGAN')) {
            return 'MEMENUHI_DENGAN_PENDAMPINGAN';
        }
        if (str_contains($val, 'MEMENUHI')) {
            return 'MEMENUHI';
        }

        return null;
    }

    public function mapVerificationStatus(mixed $raw): ?string
    {
        $val = strtoupper((string) $this->cleanText($raw));
        if (! $val || $val === '0') {
            return null;
        }

        return match (true) {
            str_contains($val, 'TERIMA') => 'TERIMA',
            str_contains($val, 'TOLAK') => 'TOLAK',
            str_contains($val, 'DIPERBAIKI') || str_contains($val, 'PERBAIK') => 'DIPERBAIKI',
            str_contains($val, 'BELUM') => 'BELUM_PASPOR',
            default => null,
        };
    }

    public function mapMergerType(mixed $raw): string
    {
        $val = strtoupper((string) $this->cleanText($raw));
        return match (true) {
            str_contains($val, 'LANSIA') => 'LANSIA_ANAK_KANDUNG',
            str_contains($val, 'ORTU') || str_contains($val, 'ANAK') => 'MAHRAM_ORTU_ANAK',
            str_contains($val, 'SUAMI') || str_contains($val, 'ISTRI') => 'MAHRAM_SUAMI_ISTRI',
            default => 'LAINNYA',
        };
    }

    public function mapMutationStatus(mixed $raw): ?string
    {
        $val = strtoupper((string) $this->cleanText($raw));
        if (! $val) {
            return null;
        }

        return match (true) {
            str_contains($val, 'TOLAK') || str_contains($val, 'BATAL') || str_contains($val, 'REJECT') => 'DITOLAK',
            str_contains($val, 'SELESAI')
                || str_contains($val, 'DISETUJUI')
                || str_contains($val, 'APPROVED')
                || str_contains($val, 'TERBIT')
                || str_contains($val, 'FINAL') => 'SELESAI',
            str_contains($val, 'APPROVAL')
                || str_contains($val, 'PROSES')
                || str_contains($val, 'VERIF')
                || str_contains($val, 'DRAFT')
                || str_contains($val, 'MENUNGGU') => 'DIPROSES',
            str_contains($val, 'AJU')
                || str_contains($val, 'USUL')
                || str_contains($val, 'INPUT')
                || str_contains($val, 'BARU') => 'DIAJUKAN',
            default => null,
        };
    }

    /**
     * Resolve KBIHU by exact name or alias.
     * Also detects if 'WAFAT' was mistakenly entered in KBIHU column!
     *
     * @return array{kbihu_id: ?int, is_wafat: bool, unknown: ?string}
     */
    public function resolveKbihu(mixed $raw): array
    {
        $val = strtoupper((string) $this->cleanText($raw));
        if (! $val) {
            return ['kbihu_id' => null, 'is_wafat' => false, 'unknown' => null];
        }

        if ($val === 'WAFAT') {
            return ['kbihu_id' => null, 'is_wafat' => true, 'unknown' => null];
        }

        if ($this->kbihuCache === null) {
            $this->kbihuCache = [];
            foreach (Kbihu::all() as $k) {
                $this->kbihuCache[strtoupper($k->name)] = $k->id;
                $this->kbihuCache[strtoupper($k->code)] = $k->id;
                foreach (($k->aliases ?? []) as $alias) {
                    $this->kbihuCache[strtoupper($alias)] = $k->id;
                }
            }
        }

        if (isset($this->kbihuCache[$val])) {
            return ['kbihu_id' => $this->kbihuCache[$val], 'is_wafat' => false, 'unknown' => null];
        }

        return ['kbihu_id' => null, 'is_wafat' => false, 'unknown' => $val];
    }

    /**
     * @return array{district_id: ?int, subdistrict_id: ?int, raw_subdistrict: ?string}
     */
    public function resolveRegion(mixed $subdistrictRaw, mixed $districtRaw): array
    {
        if ($this->districtCache === null) {
            $this->districtCache = District::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [strtoupper($name) => $id])->toArray();
            $this->subdistrictCache = Subdistrict::all()->mapWithKeys(fn ($s) => [strtoupper($s->name) => ['id' => $s->id, 'district_id' => $s->district_id]])->toArray();
        }

        $subText = strtoupper((string) $this->cleanText($subdistrictRaw));
        $distText = strtoupper((string) $this->cleanText($districtRaw));

        $subMatch = $subText ? ($this->subdistrictCache[$subText] ?? null) : null;
        $districtId = $distText ? ($this->districtCache[$distText] ?? null) : null;

        if (! $districtId && $subMatch) {
            $districtId = $subMatch['district_id'];
        }

        return [
            'district_id' => $districtId,
            'subdistrict_id' => $subMatch['id'] ?? null,
            'raw_subdistrict' => ($subText && ! $subMatch) ? $subText : null,
        ];
    }

    public function resolveDelayReasonId(mixed $rawNote): ?int
    {
        $text = strtoupper((string) $this->cleanText($rawNote));
        if (! $text) {
            return null;
        }

        if ($this->delayReasonCache === null) {
            $this->delayReasonCache = DelayReason::pluck('id', 'code')->toArray();
        }

        $code = match (true) {
            str_contains($text, 'EKONOMI') || str_contains($text, 'FINANSIAL') || str_contains($text, 'REJEKI') || str_contains($text, 'MENABUNG') => 'EKONOMI',
            str_contains($text, 'ISTRI') || str_contains($text, 'SUAMI') => 'MENUNGGU_PASANGAN',
            str_contains($text, 'MAHRAM') || str_contains($text, 'PENGGABUNGAN') || str_contains($text, 'ADIK') => 'PENGGABUNGAN_MAHRAM',
            str_contains($text, 'PERNAH HAJI') => 'SUDAH_HAJI',
            str_contains($text, 'KESEHATAN') || str_contains($text, 'SAKIT') => 'KESEHATAN',
            str_contains($text, 'KULIAH') || str_contains($text, 'KERJA') => 'PENDIDIKAN_PEKERJAAN',
            str_contains($text, 'WAFAT') => 'WAFAT',
            default => 'LAINNYA',
        };

        return $this->delayReasonCache[$code] ?? null;
    }

    public function resolveBankBranch(mixed $bankNameRaw, mixed $branchNameRaw, mixed $userCodeRaw, mixed $bankCodeRaw = null): ?int
    {
        $userCode = strtoupper((string) $this->cleanText($userCodeRaw));
        if ($userCode) {
            $existing = BankBranch::where('user_code', $userCode)->first();
            if ($existing) {
                return $existing->id;
            }
        }

        $bankName = strtoupper((string) $this->cleanText($bankNameRaw));
        if (! $bankName) {
            return null;
        }

        $bank = Bank::firstOrCreate(
            ['name' => $bankName],
            ['code' => $this->cleanText($bankCodeRaw)]
        );

        $branchName = strtoupper((string) $this->cleanText($branchNameRaw)) ?: ($userCode ?: 'CABANG UMUM');

        $branch = BankBranch::firstOrCreate(
            ['bank_id' => $bank->id, 'branch_name' => $branchName],
            ['user_code' => $userCode ?: null]
        );

        return $branch->id;
    }
}
