<?php

namespace App\Exports;

use App\Models\PilgrimMutation;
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

class PilgrimMutationExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected Collection $mutations,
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
        return 'Mutasi Jamaah';
    }

    public function headings(): array
    {
        return [
            'No',
            'Musim Haji',
            'No. Porsi',
            'Nama Jamaah',
            'No. HP / WA',
            'Arah Mutasi',
            'Lingkup Mutasi',
            'Kab/Kota Asal',
            'Provinsi Asal',
            'Embarkasi Asal',
            'Kab/Kota Tujuan',
            'Provinsi Tujuan',
            'Embarkasi Tujuan',
            'Bank BPS',
            'Cabang Bank',
            'Alasan Mutasi',
            'Tgl. Input',
            'No. Surat',
            'Tgl. Surat',
            'Status Mutasi',
            'Melewati Batas',
        ];
    }

    public function collection(): Collection
    {
        return $this->mutations->values()->map(function (PilgrimMutation $m, int $i) {
            $origProv = strtoupper(trim((string) $m->origin_province));
            $destProv = strtoupper(trim((string) $m->destination_province));
            $isCrossProvince = $origProv !== '' && $destProv !== '' && $origProv !== '-' && $destProv !== '-' && $origProv !== $destProv;

            return [
                $i + 1,
                $m->hajjSeason?->name ?? '-',
                (string) ($m->no_porsi ?? '-'),
                $m->pilgrim_name ?? $m->pilgrim?->full_name ?? '-',
                (string) ($m->pilgrim?->phone_mobile ?? '-'),
                $m->direction === 'MASUK' ? 'Mutasi Masuk' : 'Mutasi Keluar',
                $isCrossProvince ? 'Antar Provinsi' : 'Antar Kab/Kota',
                $m->origin_city ?? '-',
                $m->origin_province ?? '-',
                $m->origin_embarkation ?? '-',
                $m->destination_city ?? '-',
                $m->destination_province ?? '-',
                $m->destination_embarkation ?? '-',
                $m->bank_name ?? '-',
                $m->bank_branch_name ?? '-',
                $m->reason ?? '-',
                $m->input_date?->format('d/m/Y') ?? '-',
                $m->letter_no ?? '-',
                $m->letter_date?->format('d/m/Y') ?? '-',
                $m->status ?? '-',
                $m->is_past_deadline ? 'Ya' : 'Tidak',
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
