<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ImportColumnPresetResource\Pages;
use App\Models\ImportColumnPreset;
use App\Services\Imports\ExcelImportRunnerService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ImportColumnPresetResource extends Resource
{
    protected static ?string $model = ImportColumnPreset::class;

    protected static ?string $navigationIcon = 'heroicon-o-view-columns';

    protected static ?string $navigationGroup = 'Administrasi Sistem';

    protected static ?string $navigationLabel = 'Preset Kolom Import';

    protected static ?string $modelLabel = 'Preset Mapping Kolom';

    protected static ?string $pluralModelLabel = 'Preset Pemetaan Kolom Excel';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->canManageOperations() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nama Preset')->required()->unique(ignoreRecord: true),
            Forms\Components\Select::make('source_type')
                ->label('Jenis Sumber Sheet')
                ->options(ExcelImportRunnerService::SOURCE_TYPES)
                ->required(),
            Forms\Components\Toggle::make('is_default')->label('Jadikan Preset Default'),
            Forms\Components\KeyValue::make('column_map')
                ->label('Pemetaan Kolom (Key Internal → Nama Header di Excel)')
                ->keyLabel('Field Sistem (misal: no_porsi, nama, no_ktp, no_hp)')
                ->valueLabel('Nama Header Excel (misal: NOMOR_PORSI, NAMA_LENGKAP)')
                ->required()
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama Preset')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('source_type')->label('Sumber')->badge()->color('info'),
                Tables\Columns\IconColumn::make('is_default')->label('Default')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->label('Diperbarui')->dateTime('d/m/Y H:i'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageImportColumnPresets::route('/')];
    }
}
