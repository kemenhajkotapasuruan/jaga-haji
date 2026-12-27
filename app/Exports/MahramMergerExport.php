<?php

namespace App\Exports;

use App\Models\MahramMerger;
use App\Services\Notification\WhatsappGatewayService;
use App\Services\Workflow\MahramWorkflowService;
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

class MahramMergerExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected Collection $mergers,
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
        return 'Penggabungan & Pendampingan';
    }

    public function headings(): array
    {
        return [
            'No',
            'Musim Haji',
            'No. Porsi Awal',
            'Nama Porsi Awal',
            'Usia Porsi Awal',
            'Kab/Kota Porsi Awal',
            'Alamat Porsi Awal',
            'No. Porsi Gabung / Pendamping',
            'Nama Porsi Gabung / Pendamping',
            'No. HP / WA Penggabung',
            'Kab/Kota Penggabung',
            'Alamat Penggabung',
            'Tgl. Daftar Penggabung',
            'Jenis Usulan',
            'Arah Penggabungan',
            'Status Usulan',
            'Istithaah Penggabung',
            'Pelunasan Penggabung',
            'Paspor Penggabung',
            'Verifikasi Paspor/Visa',
            'No. Surat',
            'Tgl. Surat',
            'Tgl. Usul',
            'Petugas Entri',
            'Tgl. Disetujui',
            'Disetujui Oleh',
            'Keterangan',
        ];
    }

    public function collection(): Collection
    {
        $workflow = app(MahramWorkflowService::class);
        $waSvc = app(WhatsappGatewayService::class);

        return $this->mergers->values()->map(function (MahramMerger $m, int $i) use ($workflow, $waSvc) {
            $isOutbound = $workflow->isOutboundToOtherCity($m);
            $arah = $isOutbound
                ? 'Ke Luar Kota (Arsip)'
                : ($workflow->isHomeDepartureOverride($m)
                    ? $workflow->getDirectionLabel($m)
                    : ($workflow->isCrossCity($m) ? 'Dari Luar Kota ke Kota Pasuruan' : 'Dalam Kota Pasuruan'));

            $jenis = match ($m->merger_type) {
                'MAHRAM_SUAMI_ISTRI' => 'Penggabungan Mahram (Suami/Istri)',
                'MAHRAM_ORTU_ANAK' => 'Penggabungan Mahram (Ortu/Anak)',
                'LANSIA_ANAK_KANDUNG' => 'Pendamping Lansia',
                default => $m->merger_type ?: '-',
            };

            $ctx = $isOutbound ? null : $waSvc->resolveMergerContext($m);
            $enr = $ctx['enrollment'] ?? null;

            $istithaah = $isOutbound ? '-' : match ($enr?->healthRecord?->istithaah_status) {
                'MEMENUHI' => 'Memenuhi',
                'MEMENUHI_DENGAN_PENDAMPINGAN' => 'Dengan Pendampingan',
                'TIDAK_MEMENUHI' => 'Tidak Memenuhi',
                default => 'Belum Periksa',
            };

            $pelunasan = $isOutbound ? '-' : ($enr?->payment?->payment_status === 'LUNAS' ? 'Lunas' : 'Belum Lunas');
            $paspor = $isOutbound ? 'Luar Kota' : (($ctx['has_passport'] ?? false) ? 'Sudah Terkumpul' : 'Belum Kumpul');
            $verif = $isOutbound ? '-' : ($enr?->document?->verification_status ?? 'BELUM_PASPOR');

            return [
                $i + 1,
                $m->hajjSeason?->name ?? '-',
                (string) ($m->primary_no_porsi ?? '-'),
                $m->primary_name ?? '-',
                $m->primary_age ?? '-',
                $m->primary_city ?? '-',
                $m->primary_address ?? '-',
                (string) ($m->merged_no_porsi ?? '-'),
                $m->merged_name ?? '-',
                (string) ($ctx['phone'] ?? $m->mergedPilgrim?->phone_mobile ?? '-'),
                $m->merged_city ?? '-',
                $m->merged_address ?? '-',
                $m->merged_registered_at?->format('d/m/Y') ?? '-',
                $jenis,
                $arah,
                $m->status ?? '-',
                $istithaah,
                $pelunasan,
                $paspor,
                $verif,
                $m->letter_no ?? '-',
                $m->letter_date?->format('d/m/Y') ?? '-',
                $m->proposed_at?->format('d/m/Y') ?? '-',
                $m->entered_by ?? '-',
                $m->approved_at?->format('d/m/Y') ?? '-',
                $m->approved_by ?? '-',
                $m->notes ?? '-',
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
