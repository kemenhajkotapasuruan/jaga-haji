<?php

namespace App\Exports;

use App\Models\Pilgrim;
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

class PilgrimDirectoryExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected Collection $pilgrims,
        protected bool $showFullNik = false,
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
        return 'Data Jamaah';
    }

    public function headings(): array
    {
        return [
            'No',
            'No. Porsi',
            'Nama Lengkap',
            'Nama Ayah',
            'NIK',
            'JK',
            'Tempat Lahir',
            'Tgl. Lahir',
            'Usia',
            'No. HP / WA',
            'Kecamatan',
            'Kelurahan',
            'Alamat',
            'Kategori Kuota',
            'Tahap Pelunasan',
            'Status Berangkat',
            'KBIHU',
            'Kelompok Keluarga',
            'Tgl. Daftar',
        ];
    }

    public function collection(): Collection
    {
        return $this->pilgrims->values()->map(function (Pilgrim $p, int $i) {
            $enrollment = $p->enrollments->first();

            return [
                $i + 1,
                (string) ($p->no_porsi ?? '-'),
                $p->full_name ?? '-',
                $p->father_name ?? '-',
                (string) ($this->showFullNik ? ($p->nik ?? '-') : ($p->masked_nik ?? '-')),
                $p->gender ?? '-',
                $p->birth_place ?? '-',
                $p->birth_date?->format('d/m/Y') ?? '-',
                $p->age ?? '-',
                (string) ($p->phone_mobile ?? '-'),
                $p->district?->name ?? '-',
                $p->subdistrict?->name ?? $p->raw_subdistrict ?? '-',
                $p->address ?? '-',
                $enrollment?->quota_category ?? '-',
                $enrollment ? ($enrollment->repayment_stage === 'TAHAP_2' ? 'Tahap II' : 'Tahap I') : '-',
                $enrollment?->departure_status ?? '-',
                $enrollment?->kbihu?->name ?? '-',
                $p->familyGroup?->name ?? '-',
                $p->registered_at?->format('d/m/Y') ?? '-',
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
