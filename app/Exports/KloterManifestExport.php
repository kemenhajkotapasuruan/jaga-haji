<?php

namespace App\Exports;

use App\Models\Kloter;
use App\Models\PilgrimEnrollment;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KloterManifestExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected Kloter $kloter,
        protected Collection $enrollments
    ) {}

    public function title(): string
    {
        return 'Manifest ' . $this->kloter->code;
    }

    public function headings(): array
    {
        return [
            'No',
            'Kloter',
            'Rombongan',
            'Regu',
            'No. Porsi',
            'Nama Jamaah',
            'Nama Paspor',
            'No. Paspor',
            'JK',
            'Usia',
            'KBIHU',
            'Kecamatan',
            'Pendampingan Medis',
            'Tag Khusus',
            'Koper',
            'Seragam',
            'Gelang',
            'Buku Manasik',
        ];
    }

    public function collection(): Collection
    {
        return $this->enrollments->values()->map(fn (PilgrimEnrollment $e, int $i) => [
            $i + 1,
            $this->kloter->code,
            $e->rombongan ?? '-',
            $e->regu ?? '-',
            $e->pilgrim?->no_porsi ?? '-',
            $e->pilgrim?->full_name ?? '-',
            $e->pilgrim?->passport_name ?? $e->pilgrim?->full_name ?? '-',
            $e->document?->passport_no ?? '-',
            $e->pilgrim?->gender ?? '-',
            $e->pilgrim?->age ?? '-',
            $e->kbihu?->name ?? '-',
            $e->pilgrim?->district?->name ?? '-',
            $e->healthRecord?->needs_companion ? 'YA (Pendampingan)' : 'Mandiri',
            $e->operationalTags->pluck('name')->implode(', ') ?: '-',
            $e->has_suitcase ? 'Sudah' : 'Belum',
            $e->has_uniform ? 'Sudah' : 'Belum',
            $e->has_bracelet ? 'Sudah' : 'Belum',
            $e->isCadangan() ? 'Tidak Berlaku (Cadangan)' : ($e->has_manasik_book ? 'Sudah' : 'Belum'),
        ]);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '047857']],
            ],
        ];
    }
}
