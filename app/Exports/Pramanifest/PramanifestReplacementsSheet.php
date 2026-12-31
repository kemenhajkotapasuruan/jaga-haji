<?php

namespace App\Exports\Pramanifest;

use App\Models\KloterReplacement;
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

class PramanifestReplacementsSheet extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected Collection $replacements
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
        return 'Log Batal-Ganti';
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal Batal-Ganti',
            'Posisi (Kafilah/Romb/Regu)',
            'No. Porsi Diganti',
            'Nama Jemaah Diganti',
            'Alasan (SE-3/PL/2026 E.7.e)',
            'No. Porsi Pengganti',
            'Nama Jemaah Pengganti',
            'Keterangan / Surat Medis',
            'Petugas Pemroses',
        ];
    }

    public function collection(): Collection
    {
        return $this->replacements->values()->map(fn (KloterReplacement $r, int $i) => [
            $i + 1,
            $r->replaced_at?->format('d/m/Y H:i') ?? '-',
            "Kaf.{$r->kafilah} / R.{$r->rombongan} / " . ($r->regu ? "G.{$r->regu}" : 'Karom'),
            (string) ($r->replacedEnrollment?->pilgrim?->no_porsi ?? '-'),
            $r->replacedEnrollment?->pilgrim?->full_name ?? '-',
            $r->reason === 'MENINGGAL_DUNIA' ? 'Meninggal Dunia' : 'Sakit',
            (string) ($r->replacementEnrollment?->pilgrim?->no_porsi ?? '-'),
            $r->replacementEnrollment?->pilgrim?->full_name ?? '-',
            $r->reason_notes ?? '-',
            $r->processor?->name ?? 'Sistem',
        ]);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'B45309']],
            ],
        ];
    }
}
