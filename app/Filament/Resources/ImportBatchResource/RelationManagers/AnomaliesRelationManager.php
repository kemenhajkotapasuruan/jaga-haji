<?php

namespace App\Filament\Resources\ImportBatchResource\RelationManagers;

use App\Models\ImportAnomaly;
use App\Models\Kbihu;
use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Services\Imports\DataSanitizerService;
use App\Services\Mitigation\MitigationEngineService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class AnomaliesRelationManager extends RelationManager
{
    protected static string $relationship = 'anomalies';

    protected static ?string $title = 'Daftar Anomali & Konflik Data';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('row_number')->label('Baris')->sortable(),
                Tables\Columns\TextColumn::make('no_porsi')->label('No. Porsi')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('anomaly_type')
                    ->label('Jenis Anomali')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'DUPLICATE_PORSI', 'NAME_MISMATCH_PELIMPAHAN' => 'danger',
                        'INVALID_NIK', 'GENDER_MISMATCH' => 'warning',
                        default => 'info',
                    }),
                Tables\Columns\TextColumn::make('field_name')->label('Kolom'),
                Tables\Columns\TextColumn::make('existing_value')->label('Nilai Lama')->placeholder('-')->wrap(),
                Tables\Columns\TextColumn::make('incoming_value')->label('Nilai Excel Baru')->placeholder('-')->wrap(),
                Tables\Columns\TextColumn::make('resolution_status')
                    ->label('Resolusi')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'OVERWRITTEN' => 'Diperbaiki',
                        'KEPT_EXISTING' => 'Pertahankan Lama',
                        'IGNORED' => 'Diabaikan',
                        default => 'Pending',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'PENDING' => 'warning',
                        'OVERWRITTEN', 'KEPT_EXISTING' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('anomaly_type')
                    ->label('Jenis Anomali')
                    ->options([
                        'DUPLICATE_PORSI' => 'Duplikat No. Porsi',
                        'NAME_MISMATCH_PELIMPAHAN' => 'Beda Nama (Pelimpahan)',
                        'GENDER_MISMATCH' => 'Beda Jenis Kelamin',
                        'INVALID_NIK' => 'NIK Tidak Valid',
                        'INVALID_PHONE' => 'No. HP Tidak Valid',
                        'UNKNOWN_KBIHU' => 'KBIHU Tidak Dikenal',
                    ]),
                Tables\Filters\SelectFilter::make('resolution_status')
                    ->label('Status Resolusi')
                    ->options([
                        'PENDING' => 'Pending',
                        'OVERWRITTEN' => 'Diperbaiki',
                        'KEPT_EXISTING' => 'Pertahankan Lama',
                        'IGNORED' => 'Diabaikan',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('fix_data')
                    ->label('Perbaiki Data')
                    ->icon('heroicon-m-wrench-screwdriver')
                    ->color('primary')
                    ->visible(fn (ImportAnomaly $r) => $r->resolution_status === 'PENDING'
                        && filled($r->no_porsi)
                        && in_array($r->field_name, ['nik', 'phone_mobile', 'phone', 'kbihu', 'full_name', 'gender'], true)
                        && (auth()->user()?->canManageOperations() ?? false))
                    ->modalHeading(fn (ImportAnomaly $record) => "Perbaiki {$record->field_name} — No. Porsi {$record->no_porsi}")
                    ->modalDescription(fn (ImportAnomaly $record) => "Nilai Excel: " . ($record->incoming_value ?: '-') . " | Nilai Lama: " . ($record->existing_value ?: '-'))
                    ->form(function (ImportAnomaly $record): array {
                        $pilgrim = Pilgrim::where('no_porsi', $record->no_porsi)->first();

                        return match ($record->field_name) {
                            'nik' => [
                                Forms\Components\TextInput::make('nik')
                                    ->label('NIK Valid (16 Digit Angka)')
                                    ->default($pilgrim?->nik_is_valid ? $pilgrim->nik : preg_replace('/\D+/', '', (string) $record->incoming_value))
                                    ->required()
                                    ->regex('/^\d{16}$/')
                                    ->validationMessages([
                                        'regex' => 'NIK wajib terdiri dari tepat 16 digit angka.',
                                    ]),
                            ],
                            'phone_mobile', 'phone' => [
                                Forms\Components\TextInput::make('phone_mobile')
                                    ->label('Nomor HP / WhatsApp Aktif')
                                    ->placeholder('Contoh: 081234567890 atau 6281234567890')
                                    ->default($pilgrim?->phone_mobile)
                                    ->required()
                                    ->minLength(9)
                                    ->maxLength(16),
                            ],
                            'kbihu' => [
                                Forms\Components\Select::make('kbihu_id')
                                    ->label('Pilih KBIHU yang Benar')
                                    ->options(Kbihu::orderBy('name')->pluck('name', 'id'))
                                    ->searchable()
                                    ->required(),
                            ],
                            'full_name' => [
                                Forms\Components\TextInput::make('full_name')
                                    ->label('Nama Lengkap Sesuai KTP / Paspor')
                                    ->default($record->incoming_value ?: $pilgrim?->full_name)
                                    ->required()
                                    ->maxLength(150),
                            ],
                            'gender' => [
                                Forms\Components\Select::make('gender')
                                    ->label('Jenis Kelamin')
                                    ->options(['L' => 'Laki-laki (L)', 'P' => 'Perempuan (P)'])
                                    ->default($record->incoming_value ?: $pilgrim?->gender)
                                    ->required(),
                            ],
                            default => [],
                        };
                    })
                    ->action(function (ImportAnomaly $record, array $data): void {
                        $pilgrim = Pilgrim::where('no_porsi', $record->no_porsi)->first();
                        if (! $pilgrim) {
                            Notification::make()
                                ->title('Data jamaah belum tersimpan di database')
                                ->body("No. Porsi {$record->no_porsi} tidak ditemukan. Pastikan batch ini sudah di-Commit (bukan Dry-Run Preview).")
                                ->warning()
                                ->send();
                            return;
                        }

                        $batch = $this->getOwnerRecord();
                        $enrollment = PilgrimEnrollment::where('pilgrim_id', $pilgrim->id)
                            ->when($batch?->hajj_season_id, fn ($q) => $q->where('hajj_season_id', $batch->hajj_season_id))
                            ->latest('id')
                            ->first();

                        $sanitizer = app(DataSanitizerService::class);

                        if ($record->field_name === 'nik') {
                            $pilgrim->update([
                                'nik' => $data['nik'],
                                'nik_is_valid' => true,
                            ]);
                        } elseif (in_array($record->field_name, ['phone_mobile', 'phone'], true)) {
                            $clean = $sanitizer->cleanPhone($data['phone_mobile']);
                            $pilgrim->update([
                                'phone_mobile' => $clean['phone'] ?? $data['phone_mobile'],
                                'phone_is_valid' => $clean['is_valid'],
                            ]);
                        } elseif ($record->field_name === 'kbihu' && $enrollment) {
                            $enrollment->update(['kbihu_id' => $data['kbihu_id']]);
                        } elseif ($record->field_name === 'full_name') {
                            $pilgrim->update(['full_name' => trim($data['full_name'])]);
                        } elseif ($record->field_name === 'gender') {
                            $pilgrim->update(['gender' => $data['gender']]);
                        }

                        if ($enrollment) {
                            app(MitigationEngineService::class)->evaluateEnrollment($enrollment->fresh());
                        }

                        $record->update([
                            'resolution_status' => 'OVERWRITTEN',
                            'resolved_by' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Data berhasil diperbaiki & Radar Mitigasi diperbarui')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('keep_existing')
                    ->label('Pertahankan Lama')
                    ->icon('heroicon-m-shield-check')
                    ->color('success')
                    ->tooltip('Tetap pakai data lama di database dan tolak nilai baru dari Excel')
                    ->visible(fn (ImportAnomaly $r) => $r->resolution_status === 'PENDING' && filled($r->existing_value))
                    ->action(function (ImportAnomaly $record) {
                        $record->update([
                            'resolution_status' => 'KEPT_EXISTING',
                            'resolved_by' => auth()->id(),
                        ]);
                    }),
                Tables\Actions\Action::make('ignore')
                    ->label('Abaikan')
                    ->tooltip('Tandai anomali ini sudah diketahui / tidak perlu perubahan data')
                    ->color('gray')
                    ->visible(fn (ImportAnomaly $r) => $r->resolution_status === 'PENDING')
                    ->action(function (ImportAnomaly $record) {
                        $record->update([
                            'resolution_status' => 'IGNORED',
                            'resolved_by' => auth()->id(),
                        ]);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('bulk_ignore')
                    ->label('Abaikan Terpilih')
                    ->icon('heroicon-m-eye-slash')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->action(function (Collection $records) {
                        $records->each(fn (ImportAnomaly $r) => $r->update([
                            'resolution_status' => 'IGNORED',
                            'resolved_by' => auth()->id(),
                        ]));
                        Notification::make()
                            ->title($records->count() . ' anomali ditandai diabaikan')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
