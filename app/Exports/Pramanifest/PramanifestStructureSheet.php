<?php

namespace App\Exports\Pramanifest;

use App\Models\Kloter;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PramanifestStructureSheet implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected Kloter $kloter,
        protected array $report
    ) {}

    public function title(): string
    {
        return 'Struktur Kafilah & Romb';
    }

    public function headings(): array
    {
        return [
            'Kafilah / Group',
            'Pemimpin Kafilah (SE-3/PL/2026 E.8)',
            'Nama Petugas',
            'Total Jemaah Kafilah (Maks. 94)',
            'Rombongan',
            'Jemaah Rombongan (Maks. 45)',
            'Ketua Rombongan (Karom)',
            'Jumlah Regu',
            'Rincian Regu (Maks. 11/Regu)',
            'Status Kepatuhan SE-3/PL/2026',
        ];
    }

    public function collection(): Collection
    {
        $rows = [];
        foreach ($this->report['kafilah_summary'] ?? [] as $kaf) {
            foreach ($kaf['rombongans'] ?? [] as $romb) {
                $reguParts = [];
                foreach ($romb['regus'] ?? [] as $rg) {
                    $reguParts[] = "Regu {$rg['regu']}: {$rg['count']}/11" . ($rg['karu_name'] ? " (Karu: {$rg['karu_name']})" : '');
                }

                $rows[] = [
                    $kaf['label'],
                    $kaf['role_title'],
                    $kaf['officer_name'] ?: '-',
                    "{$kaf['count']} / 94",
                    "Rombongan {$romb['rombongan']}",
                    "{$romb['count']} / 45",
                    $romb['karom_name'] ?: '-',
                    $romb['regu_count'],
                    implode('; ', $reguParts) ?: '-',
                    ($kaf['is_valid'] && $romb['is_valid']) ? 'MEMENUHI' : 'PERLU PERBAIKAN',
                ];
            }
        }

        return collect($rows);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '9E7C16']],
            ],
        ];
    }
}
