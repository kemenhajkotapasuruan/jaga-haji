<?php

namespace App\Exports;

use App\Models\MitigationCase;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MitigationPriorityExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(protected Collection $cases) {}

    public function title(): string
    {
        return 'Daftar Prioritas Mitigasi';
    }

    public function headings(): array
    {
        return [
            'No',
            'Prioritas',
            'Kode Aturan',
            'Kategori',
            'No. Porsi',
            'Nama Jamaah',
            'KBIHU',
            'Kecamatan',
            'Kelurahan',
            'No. HP / WA',
            'Judul Masalah',
            'Rekomendasi / Keterangan',
            'Status Tiket',
            'PIC Penanggung Jawab',
        ];
    }

    public function collection(): Collection
    {
        return $this->cases->values()->map(fn (MitigationCase $c, int $i) => [
            $i + 1,
            $c->severity,
            $c->rule_code,
            $c->category,
            $c->enrollment?->pilgrim?->no_porsi ?? '-',
            $c->enrollment?->pilgrim?->full_name ?? '-',
            $c->enrollment?->kbihu?->name ?? '-',
            $c->enrollment?->pilgrim?->district?->name ?? '-',
            $c->enrollment?->pilgrim?->subdistrict?->name ?? '-',
            $c->enrollment?->pilgrim?->phone_mobile ?? '-',
            $c->title,
            $c->description ?? '-',
            $c->status,
            $c->assignee?->name ?? 'Belum Ditugaskan',
        ]);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'BE123C']],
            ],
        ];
    }
}
