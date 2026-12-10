<?php

namespace App\Filament\Resources\PilgrimResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;

class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Audit Log Perubahan Data';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Waktu')->dateTime('d/m/Y H:i:s'),
                Tables\Columns\TextColumn::make('event')->label('Aksi')->badge()->color(fn (?string $state) => match ($state) {
                    'created' => 'success',
                    'updated' => 'info',
                    'deleted' => 'danger',
                    default => 'gray',
                }),
                Tables\Columns\TextColumn::make('causer.name')->label('Pelaku')->placeholder('Sistem / Import'),
                Tables\Columns\TextColumn::make('properties')
                    ->label('Perubahan Field')
                    ->formatStateUsing(function (Activity $record) {
                        $attrs = $record->properties->get('attributes', []);
                        $old = $record->properties->get('old', []);
                        $parts = [];
                        foreach ($attrs as $k => $v) {
                            $prev = $old[$k] ?? '-';
                            $parts[] = "{$k}: {$prev} → {$v}";
                        }
                        return implode(' | ', array_slice($parts, 0, 5)) ?: $record->description;
                    })
                    ->wrap(),
            ]);
    }
}
