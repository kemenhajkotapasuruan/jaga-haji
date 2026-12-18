<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ImportBatchResource\Pages;
use App\Filament\Resources\ImportBatchResource\RelationManagers\AnomaliesRelationManager;
use App\Models\ImportBatch;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ImportBatchResource extends Resource
{
    protected static ?string $model = ImportBatch::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-magnifying-glass';

    protected static ?string $navigationGroup = 'Monitoring & Mitigasi';

    protected static ?string $navigationLabel = 'Riwayat & Anomali Import';

    protected static ?string $modelLabel = 'Batch Import';

    protected static ?string $pluralModelLabel = 'Riwayat & Rekonsiliasi Import';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['super_admin', 'operator_phu'], true);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Ringkasan Batch Import')
                ->columns(4)
                ->schema([
                    Infolists\Components\TextEntry::make('source_type')->label('Jenis Sumber')->badge()->color('info'),
                    Infolists\Components\TextEntry::make('status')->label('Status')->badge()->color(fn (string $state) => match ($state) {
                        'COMPLETED' => 'success',
                        'PREVIEW' => 'warning',
                        'FAILED' => 'danger',
                        default => 'gray',
                    }),
                    Infolists\Components\TextEntry::make('file_name')->label('Nama File / Sheet'),
                    Infolists\Components\TextEntry::make('user.name')->label('Diunggah Oleh')->placeholder('Sistem'),
                    Infolists\Components\TextEntry::make('total_rows')->label('Total Baris'),
                    Infolists\Components\TextEntry::make('inserted_rows')->label('Baris Baru'),
                    Infolists\Components\TextEntry::make('updated_rows')->label('Baris Diperbarui'),
                    Infolists\Components\TextEntry::make('anomaly_rows')->label('Jumlah Anomali')->badge()->color(fn (int $state) => $state > 0 ? 'danger' : 'success'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Waktu')->dateTime('d/m/Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('source_type')->label('Sumber')->badge()->color('info'),
                Tables\Columns\TextColumn::make('file_name')->label('File / Sheet')->searchable()->wrap(),
                Tables\Columns\TextColumn::make('total_rows')->label('Total')->numeric(),
                Tables\Columns\TextColumn::make('inserted_rows')->label('Baru')->numeric()->color('success'),
                Tables\Columns\TextColumn::make('updated_rows')->label('Update')->numeric()->color('info'),
                Tables\Columns\TextColumn::make('anomaly_rows')
                    ->label('Anomali')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'COMPLETED' => 'success',
                        'PREVIEW' => 'warning',
                        'FAILED' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('source_type')
                    ->label('Sumber')
                    ->options([
                        'BERHAK_LUNAS' => 'Berhak Lunas (SISKOHAT)',
                        'REGULER' => 'Reguler',
                        'MONITORING' => 'Monitoring',
                        'PELUNASAN' => 'Pelunasan BPIH',
                        'DAM' => 'Pembayaran DAM',
                        'CADANGAN' => 'Cadangan',
                        'ISTITHAAH' => 'Istithaah',
                        'VERIFIKASI_VISA' => 'Verifikasi Visa',
                        'PENGGABUNGAN' => 'Penggabungan',
                        'MUTASI' => 'Mutasi',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options(['PREVIEW' => 'Simulasi', 'COMPLETED' => 'Selesai', 'FAILED' => 'Gagal']),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Detail & Anomali'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            AnomaliesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListImportBatches::route('/'),
            'view' => Pages\ViewImportBatch::route('/{record}'),
        ];
    }
}
