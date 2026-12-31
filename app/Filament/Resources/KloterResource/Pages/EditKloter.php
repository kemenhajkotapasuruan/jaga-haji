<?php

namespace App\Filament\Resources\KloterResource\Pages;

use App\Filament\Resources\KloterResource;
use App\Filament\Resources\KloterResource\Widgets\KloterPramanifestSummaryWidget;
use App\Models\Kloter;
use App\Models\PilgrimEnrollment;
use App\Services\Kloter\PramanifestService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditKloter extends EditRecord
{
    protected static string $resource = KloterResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            KloterPramanifestSummaryWidget::class,
        ];
    }

    protected function afterSave(): void
    {
        $this->dispatch('pramanifest-updated');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('finalize_pramanifest')
                ->label('Finalisasi Request Visa (Kunci)')
                ->icon('heroicon-o-lock-closed')
                ->color('success')
                ->visible(fn () => ! $this->record->isPramanifestFinal() && (auth()->user()?->canManageOperations() ?? false))
                ->modalHeading('Finalisasi & Kunci Pramanifest Request Visa (SE-3/PL/2026 E.7.d)')
                ->modalDescription('Sesuai SE-3/PL/2026 Ketentuan E.7.d, Pramanifest yang diunggah ke SISKOHAT dan diproses Request Visa bersifat FINAL dan tidak dapat diubah selain melalui Mekanisme Batal-Ganti (jemaah sakit/meninggal dunia).')
                ->form([
                    Forms\Components\TextInput::make('spma_number')
                        ->label('Nomor SPMA (Opsional)')
                        ->default(fn () => $this->record->spma_number)
                        ->placeholder('Contoh: SPMA/SUB-01/2027'),
                ])
                ->action(function (array $data) {
                    try {
                        app(PramanifestService::class)->finalizeForVisaRequest(
                            $this->record,
                            auth()->id(),
                            $data['spma_number'] ?? null
                        );
                        $this->refreshFormData(['pramanifest_status', 'pramanifest_finalized_at', 'spma_number', 'spma_issued_at']);
                        Notification::make()
                            ->title('Pramanifest Resmi Difinalisasi & Dikunci (Request Visa)')
                            ->body('Status kloter kini FINAL sesuai SE-3/PL/2026 E.7.d. Perubahan selanjutnya hanya melalui tombol Batal-Ganti.')
                            ->success()
                            ->send();
                        $this->dispatch('pramanifest-updated');
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Finalisasi Ditolak — Belum Memenuhi SE-3/PL/2026')
                            ->body($e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),

            Actions\Action::make('batal_ganti')
                ->label('Batal-Ganti Jemaah (E.7.e)')
                ->icon('heroicon-o-arrows-right-left')
                ->color('warning')
                ->visible(fn () => $this->record->enrollments()->exists() && (auth()->user()?->canManageOperations() ?? false))
                ->modalHeading('Mekanisme Batal-Ganti Pramanifest (SE-3/PL/2026 E.7.e)')
                ->modalDescription('Khusus penggantian jemaah karena SAKIT atau MENINGGAL DUNIA. Jemaah pengganti otomatis menempati posisi Kafilah, Rombongan, Regu, dan nomor urut kursi yang sama.')
                ->form([
                    Forms\Components\Select::make('replaced_enrollment_id')
                        ->label('Jemaah yang Diganti (Sakit / Meninggal)')
                        ->searchable()
                        ->options(fn () => $this->record->enrollments()
                            ->with('pilgrim')
                            ->orderByRaw('CAST(COALESCE(rombongan, 999) AS UNSIGNED), CAST(COALESCE(regu, 999) AS UNSIGNED)')
                            ->get()
                            ->mapWithKeys(fn (PilgrimEnrollment $e) => [
                                $e->id => "Kaf.{$e->kafilah} R.{$e->rombongan}/G.{$e->regu} — {$e->pilgrim?->no_porsi} {$e->pilgrim?->full_name}",
                            ]))
                        ->required(),
                    Forms\Components\Select::make('reason')
                        ->label('Alasan Batal-Ganti (SE-3/PL/2026 E.7.e)')
                        ->options([
                            'SAKIT' => 'Sakit (Status jemaah lama -> TUNDA)',
                            'MENINGGAL_DUNIA' => 'Meninggal Dunia (Status jemaah lama -> WAFAT)',
                        ])
                        ->required(),
                    Forms\Components\Select::make('replacement_enrollment_id')
                        ->label('Jemaah Pengganti (Aktif Belum Berkloter)')
                        ->searchable()
                        ->options(fn () => PilgrimEnrollment::with(['pilgrim', 'payment'])
                            ->where('hajj_season_id', $this->record->hajj_season_id)
                            ->where('is_eligible_repayment', true)
                            ->whereNull('kloter_id')
                            ->notMutatedOut()
                            ->whereIn('departure_status', ['BERANGKAT', 'BELUM_KONFIRMASI'])
                            ->get()
                            ->mapWithKeys(fn (PilgrimEnrollment $e) => [
                                $e->id => "{$e->pilgrim?->no_porsi} — {$e->pilgrim?->full_name} [{$e->quota_category}"
                                    . ($e->payment?->payment_status === 'LUNAS' ? ' • LUNAS' : '') . ']',
                            ]))
                        ->required(),
                    Forms\Components\Textarea::make('reason_notes')
                        ->label('Keterangan / Nomor Surat Medis / Kematian')
                        ->placeholder('Contoh: Surat Keterangan Dokter RSUD dr. R. Soedarsono No. ...')
                        ->required(),
                ])
                ->action(function (array $data) {
                    try {
                        $log = app(PramanifestService::class)->processBatalGanti(
                            $this->record,
                            (int) $data['replaced_enrollment_id'],
                            (int) $data['replacement_enrollment_id'],
                            (string) $data['reason'],
                            $data['reason_notes'] ?? null,
                            auth()->id()
                        );
                        Notification::make()
                            ->title('Batal-Ganti Berhasil Diproses')
                            ->body("Posisi Kafilah {$log->kafilah} / Romb. {$log->rombongan} / Regu " . ($log->regu ?? 'Karom') . ' telah digantikan dan dicatat di Log Batal-Ganti.')
                            ->success()
                            ->send();
                        $this->dispatch('pramanifest-updated');
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal Memproses Batal-Ganti')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Actions\Action::make('unlock_pramanifest')
                ->label('Buka Kunci (Revisi)')
                ->icon('heroicon-o-lock-open')
                ->color('gray')
                ->visible(fn () => $this->record->isPramanifestFinal() && (auth()->user()?->isSuperAdmin() ?? false))
                ->requiresConfirmation()
                ->modalHeading('Buka Kunci Pramanifest?')
                ->modalDescription('Hanya gunakan jika pramanifest belum benar-benar diunggah ke SISKOHAT Kanwil untuk Request Visa. Status akan kembali ke REVIEW KANWIL.')
                ->action(function () {
                    $this->record->update(['pramanifest_status' => 'REVIEW_KANWIL']);
                    $this->refreshFormData(['pramanifest_status']);
                    Notification::make()->title('Kunci Pramanifest dibuka (status: Review Kanwil)')->warning()->send();
                    $this->dispatch('pramanifest-updated');
                }),

            Actions\Action::make('export_pramanifest_excel')
                ->label('Excel Pramanifest')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->url(fn () => route('reports.kloter.manifest', ['kloter' => $this->record->id, 'format' => 'excel'])),

            Actions\Action::make('export_pramanifest_pdf')
                ->label('PDF Pramanifest')
                ->icon('heroicon-o-document-text')
                ->color('danger')
                ->url(fn () => route('reports.kloter.manifest', ['kloter' => $this->record->id, 'format' => 'pdf'])),

            Actions\DeleteAction::make()
                ->visible(fn () => ! $this->record->isPramanifestFinal() && (auth()->user()?->isSuperAdmin() ?? false)),
        ];
    }
}
