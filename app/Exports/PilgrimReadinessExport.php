<?php

namespace App\Exports;

use App\Models\PilgrimEnrollment;
use App\Models\PilgrimPayment;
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

class PilgrimReadinessExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles, WithTitle
{
    public function __construct(protected Collection $enrollments) {}

    public function bindValue(Cell $cell, $value): bool
    {
        // Jaga No. Porsi & No. HP tetap sebagai teks agar tidak berubah menjadi notasi ilmiah di Excel
        if (is_string($value) && preg_match('/^\d{8,}$/', $value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function title(): string
    {
        return 'Monitoring Jamaah';
    }

    public function headings(): array
    {
        return [
            'No',
            'No. Porsi',
            'Nama Jamaah',
            'Nama Ayah',
            'JK',
            'Usia',
            'Kecamatan',
            'Kelurahan',
            'No. HP / WA',
            'Kategori Kuota',
            'Tahap Pelunasan',
            'KBIHU',
            'Status Berangkat',
            'Status Mutasi',
            'Alasan Tunda',
            'Istithaah',
            'Pelunasan BPIH',
            'Tgl. Lunas',
            'Status DAM',
            'Kategori DAM',
            'Tipe DAM',
            'Tgl. Setor DAM',
            'Kode Konfirm DAM',
            'Status Paspor',
            'No. Paspor',
            'BioVisa',
            'Verifikasi Dokumen',
            'Catatan Verifikator',
            'Kloter',
            'Rombongan',
            'Regu',
            'Kasus Mitigasi Aktif',
        ];
    }

    public function collection(): Collection
    {
        return $this->enrollments->values()->map(fn (PilgrimEnrollment $e, int $i) => [
            $i + 1,
            (string) ($e->pilgrim?->no_porsi ?? '-'),
            $e->pilgrim?->full_name ?? '-',
            $e->pilgrim?->father_name ?? '-',
            $e->pilgrim?->gender ?? '-',
            $e->pilgrim?->age ?? '-',
            $e->pilgrim?->district?->name ?? '-',
            $e->pilgrim?->subdistrict?->name ?? $e->pilgrim?->raw_subdistrict ?? '-',
            (string) ($e->pilgrim?->phone_mobile ?? '-'),
            $e->quota_category ?? '-',
            $e->repayment_stage === 'TAHAP_2' ? 'Tahap II' : 'Tahap I',
            $e->kbihu?->name ?? '-',
            $e->departure_status ?? '-',
            ($e->mutation_status && $e->mutation_status !== 'NONE') ? $e->mutation_status : '-',
            $e->delay_reason_note ?? $e->delayReason?->name ?? '-',
            $e->healthRecord?->istithaah_status ?? 'BELUM_PERIKSA',
            $e->payment?->payment_status ?? 'BELUM_LUNAS',
            $e->payment?->paid_at?->format('d/m/Y') ?? '-',
            $e->payment?->dam_status === 'SUDAH' ? 'SUDAH' : 'BELUM',
            $e->payment?->dam_status === 'SUDAH' ? PilgrimPayment::damCategoryLabel($e->payment?->dam_type) : '-',
            $e->payment?->dam_type ?? '-',
            $e->payment?->dam_paid_at?->format('d/m/Y') ?? '-',
            (string) ($e->payment?->dam_confirm_code ?? '-'),
            $e->document?->passport_status ?? 'BELUM',
            $e->document?->passport_no ?? '-',
            $e->document?->biovisa_status ?? 'BELUM',
            $e->document?->verification_status ?? 'BELUM_PASPOR',
            $e->document?->verification_note ?? '-',
            $e->kloter ?? '-',
            $e->rombongan ?? '-',
            $e->regu ?? '-',
            $e->open_mitigation_cases_count ?? 0,
        ]);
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
