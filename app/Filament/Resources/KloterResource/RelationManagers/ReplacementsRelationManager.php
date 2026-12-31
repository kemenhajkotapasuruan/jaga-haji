<?php

namespace App\Filament\Resources\KloterResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ReplacementsRelationManager extends RelationManager
{
    protected static string $relationship = 'replacements';

    protected static ?string $title = 'Riwayat Mekanisme Batal-Ganti (SE-3/PL/2026 E.7.e)';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('replaced_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('replaced_at')
                    ->label('Tanggal')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('kafilah')
                    ->label('Posisi Kursi')
                    ->formatStateUsing(fn ($record) => "Kaf.{$record->kafilah} / R.{$record->rombongan} / " . ($record->regu ? "G.{$record->regu}" : 'Karom'))
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('replacedEnrollment.pilgrim.no_porsi')
                    ->label('Jemaah Diganti')
                    ->description(fn ($record) => $record->replacedEnrollment?->pilgrim?->full_name ?? '-'),
                Tables\Columns\TextColumn::make('reason')
                    ->label('Alasan (E.7.e)')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'MENINGGAL_DUNIA' ? 'Meninggal Dunia' : 'Sakit')
                    ->color(fn (string $state) => $state === 'MENINGGAL_DUNIA' ? 'danger' : 'warning'),
                Tables\Columns\TextColumn::make('replacementEnrollment.pilgrim.no_porsi')
                    ->label('Jemaah Pengganti')
                    ->description(fn ($record) => $record->replacementEnrollment?->pilgrim?->full_name ?? '-'),
                Tables\Columns\TextColumn::make('reason_notes')
                    ->label('Keterangan')
                    ->wrap(),
                Tables\Columns\TextColumn::make('processor.name')
                    ->label('Diproses Oleh')
                    ->placeholder('Sistem'),
            ])
            ->emptyStateHeading('Belum ada riwayat Batal-Ganti')
            ->emptyStateDescription('Sesuai SE-3/PL/2026 E.7.e, penggantian jemaah setelah pramanifest final karena sakit atau meninggal dunia akan otomatis tercatat di sini.');
    }
}
