<?php

namespace App\Exports\Pramanifest;

use App\Models\PilgrimEnrollment;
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

class PramanifestBusinessClassSheet extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected Collection $enrollments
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
        return 'Prioritas Kelas Bisnis';
    }

    public function headings(): array
    {
        return [
            'No',
            'Kategori Prioritas (SE-3/PL/2026 E.6)',
            'No. Porsi',
            'Nama Jemaah',
            'JK',
            'Usia',
            'Kafilah / Romb / Regu',
            'Mendampingi (Khusus E.6.d)',
            'Keterangan Medis / Catatan',
        ];
    }

    public function collection(): Collection
    {
        $priorityOrder = ['DISABILITAS' => 1, 'RESTI' => 2, 'LANSIA' => 3, 'PENDAMPING' => 4];

        return $this->enrollments
            ->filter(fn (PilgrimEnrollment $e) => filled($e->business_class_priority))
            ->sortBy(fn (PilgrimEnrollment $e) => [$priorityOrder[$e->business_class_priority] ?? 9, (string) $e->pilgrim?->no_porsi])
            ->values()
            ->map(function (PilgrimEnrollment $e, int $i) {
                $label = match ($e->business_class_priority) {
                    'LANSIA' => 'a. Jemaah Haji Lansia',
                    'DISABILITAS' => 'b. Jemaah dengan Disabilitas',
                    'RESTI' => 'c. Jemaah Resiko Tinggi (Resti)',
                    'PENDAMPING' => 'd. Pendamping (Maks. 1 orang)',
                    default => $e->business_class_priority,
                };

                $companionTarget = $e->businessClassCompanionFor?->pilgrim
                    ? "{$e->businessClassCompanionFor->pilgrim->no_porsi} — {$e->businessClassCompanionFor->pilgrim->full_name}"
                    : '-';

                return [
                    $i + 1,
                    $label,
                    (string) ($e->pilgrim?->no_porsi ?? '-'),
                    $e->pilgrim?->full_name ?? '-',
                    $e->pilgrim?->gender ?? '-',
                    $e->pilgrim?->age ?? '-',
                    "Kaf.{$e->kafilah} / R.{$e->rombongan} / " . ($e->kloter_role === 'KAROM' ? 'KAROM' : "G.{$e->regu}"),
                    $companionTarget,
                    $e->healthRecord?->medical_notes ?? ($e->healthRecord?->raw_istithaah_text ?? '-'),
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
