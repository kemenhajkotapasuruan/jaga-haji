<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KbihuRecapExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(protected Collection $rows) {}

    public function title(): string
    {
        return 'Rekap KBIHU';
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama KBIHU',
            'Total Jamaah',
            'Berangkat',
            'Tunda',
            'Batal / Wafat',
            'Belum Konfirmasi',
            'Istithaah Memenuhi',
            'Istithaah Tidak Memenuhi',
            'Lunas BPIH',
            'Paspor & BioVisa Terima',
            'Visa Tolak / Diperbaiki',
            'Kasus Mitigasi Aktif',
        ];
    }

    public function collection(): Collection
    {
        $data = $this->rows->values()->map(fn (array $r, int $i) => [
            $i + 1,
            $r['label'],
            $r['total'],
            $r['berangkat'],
            $r['tunda'],
            $r['batal_wafat'],
            $r['belum_konfirmasi'],
            $r['istithaah_memenuhi'],
            $r['istithaah_tidak'],
            $r['lunas'],
            $r['visa_terima'],
            $r['visa_tolak_perbaiki'],
            $r['mitigasi_aktif'],
        ]);

        $data->push([
            '',
            'TOTAL KESELURUHAN',
            $this->rows->sum('total'),
            $this->rows->sum('berangkat'),
            $this->rows->sum('tunda'),
            $this->rows->sum('batal_wafat'),
            $this->rows->sum('belum_konfirmasi'),
            $this->rows->sum('istithaah_memenuhi'),
            $this->rows->sum('istithaah_tidak'),
            $this->rows->sum('lunas'),
            $this->rows->sum('visa_terima'),
            $this->rows->sum('visa_tolak_perbaiki'),
            $this->rows->sum('mitigasi_aktif'),
        ]);

        return $data;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $this->rows->count() + 2;

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '047857']],
            ],
            $lastRow => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
            ],
        ];
    }
}
