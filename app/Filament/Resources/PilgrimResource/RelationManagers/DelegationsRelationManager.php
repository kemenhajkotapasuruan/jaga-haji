<?php

namespace App\Filament\Resources\PilgrimResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class DelegationsRelationManager extends RelationManager
{
    protected static string $relationship = 'delegations';

    protected static ?string $title = 'Riwayat Pelimpahan Porsi';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('previous_holder_name')->label('Nama Pemilik Porsi Awal')->required(),
            Forms\Components\TextInput::make('new_holder_name')->label('Nama Penerima Pelimpahan')->required(),
            Forms\Components\Select::make('reason')
                ->label('Alasan Pelimpahan')
                ->options(['WAFAT' => 'Wafat', 'SAKIT_PERMANEN' => 'Sakit Permanen', 'LAINNYA' => 'Lainnya'])
                ->required(),
            Forms\Components\TextInput::make('relationship')->label('Hubungan Keluarga (misal: Anak Kandung / Suami / Istri)'),
            Forms\Components\DatePicker::make('delegated_at')->label('Tanggal Pelimpahan'),
            Forms\Components\TextInput::make('letter_no')->label('Nomor Surat Pelimpahan'),
            Forms\Components\Textarea::make('notes')->label('Keterangan')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('previous_holder_name')->label('Pemilik Awal'),
                Tables\Columns\TextColumn::make('new_holder_name')->label('Penerima')->weight('bold'),
                Tables\Columns\TextColumn::make('reason')->label('Alasan')->badge()->color('warning'),
                Tables\Columns\TextColumn::make('relationship')->label('Hubungan'),
                Tables\Columns\TextColumn::make('delegated_at')->label('Tanggal')->date('d/m/Y'),
                Tables\Columns\TextColumn::make('letter_no')->label('No. Surat'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->visible(fn () => auth()->user()?->canManageOperations() ?? false),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->visible(fn () => auth()->user()?->canManageOperations() ?? false),
                Tables\Actions\DeleteAction::make()->visible(fn () => auth()->user()?->isSuperAdmin() ?? false),
            ]);
    }
}
