<?php

namespace App\Exports\Pramanifest;

use App\Models\Kloter;
use App\Models\PilgrimEnrollment;
use App\Services\Kloter\PramanifestService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PramanifestPilgrimsSheet extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected Kloter $kloter,
        protected Collection $enrollments,
        protected array $leaderMap
    ) {}

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value) && preg_match('/^\d{8,}$/', $value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function title(): string
    {
        return 'Pramanifest Jemaah';
    }

    public function headings(): array
    {
        return [
            'No',
            'Kloter',
            'Embarkasi',
            'Kafilah / Group',
            'Pemimpin Kafilah (E.8)',
            'Rombongan',
            'Regu',
            'Peran Kloter',
            'No. Porsi',
            'Nama Jemaah',
            'Nama Paspor',
            'No. Paspor',
            'JK',
            'Usia',
            'Kategori Kuota',
            'Kecamatan',
            'Kelurahan',
            'KBIHU',
            'Kelompok Keluarga',
            'Prioritas Kelas Bisnis (E.6)',
            'Keterangan Medis (Resti/Disab)',
            'Status Pelunasan',
            'Verifikasi Paspor/Visa',
            'Kartu Nusuk Masar (OSS)',
            'Koper',
            'Seragam',
            'Gelang',
            'Buku Manasik',
        ];
    }

    public function collection(): Collection
    {
        return $this->enrollments->values()->map(function (PilgrimEnrollment $e, int $i) {
            $kaf = $e->kafilah ?: PramanifestService::kafilahForRombongan(is_numeric($e->rombongan) ? (int) $e->rombongan : null);
            $leader = $kaf && isset($this->leaderMap[$kaf])
                ? $this->leaderMap[$kaf]['role_title'] . ($this->leaderMap[$kaf]['officer_name'] ? ' (' . $this->leaderMap[$kaf]['officer_name'] . ')' : '')
                : '-';

            $roleLabel = match ($e->kloter_role) {
                'KAROM' => 'Ketua Rombongan (Karom)',
                'KARU' => 'Ketua Regu (Karu)',
                default => 'Jemaah',
            };

            $bizLabel = match ($e->business_class_priority) {
                'LANSIA' => 'Lansia (E.6.a)',
                'DISABILITAS' => 'Disabilitas (E.6.b)',
                'RESTI' => 'Resiko Tinggi / Resti (E.6.c)',
                'PENDAMPING' => 'Pendamping (E.6.d)' . ($e->businessClassCompanionFor?->pilgrim ? ' — ' . $e->businessClassCompanionFor->pilgrim->full_name : ''),
                default => '-',
            };

            $medFlags = [];
            if ($e->is_disability) {
                $medFlags[] = 'Disabilitas';
            }
            if ($e->is_resti || $e->healthRecord?->needs_companion) {
                $medFlags[] = 'Resti / Pendampingan';
            }
            if ($e->operationalTags->isNotEmpty()) {
                $medFlags[] = $e->operationalTags->pluck('name')->implode(', ');
            }

            $nusukLabel = match ($e->nusuk_card_status) {
                'DIDISTRIBUSIKAN_OSS' => 'Didistribusikan di OSS',
                'TERBIT' => 'Terbit',
                default => 'Belum',
            };

            return [
                $i + 1,
                $this->kloter->code,
                $this->kloter->embarkation_name ?: $this->kloter->embarkation_code,
                $kaf ? "Kafilah {$kaf}" : '-',
                $leader,
                $e->rombongan ? "Romb. {$e->rombongan}" : '-',
                $e->kloter_role === 'KAROM' ? 'KAROM' : ($e->regu ? "Regu {$e->regu}" : '-'),
                $roleLabel,
                (string) ($e->pilgrim?->no_porsi ?? '-'),
                $e->pilgrim?->full_name ?? '-',
                $e->pilgrim?->passport_name ?? $e->pilgrim?->full_name ?? '-',
                $e->document?->passport_no ?? '-',
                $e->pilgrim?->gender ?? '-',
                $e->pilgrim?->age ?? '-',
                str_replace('_', ' ', (string) $e->quota_category),
                $e->pilgrim?->district?->name ?? '-',
                $e->pilgrim?->subdistrict?->name ?? '-',
                $e->kbihu?->name ?? '-',
                $e->pilgrim?->familyGroup?->group_code ?? '-',
                $bizLabel,
                implode('; ', $medFlags) ?: 'Mandiri',
                $e->payment?->payment_status === 'LUNAS' ? 'Lunas' : 'Belum Lunas',
                $e->document?->verification_status ?? 'BELUM_PASPOR',
                $nusukLabel,
                $e->has_suitcase ? 'Sudah' : 'Belum',
                $e->has_uniform ? 'Sudah' : 'Belum',
                $e->has_bracelet ? 'Sudah' : 'Belum',
                $e->isCadangan() ? 'Tidak Berlaku (Cadangan)' : ($e->has_manasik_book ? 'Sudah' : 'Belum'),
            ];
        });
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F6938']],
            ],
        ];
    }
}
