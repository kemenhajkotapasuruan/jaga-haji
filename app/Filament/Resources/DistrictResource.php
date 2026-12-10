<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DistrictResource\Pages;
use App\Models\District;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DistrictResource extends Resource
{
    protected static ?string $model = District::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Wilayah (Kecamatan)';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->canViewMasterData() ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nama Kecamatan')->required(),
            Forms\Components\TextInput::make('city_name')->label('Kota/Kabupaten')->default('KOTA PASURUAN'),
            Forms\Components\TextInput::make('province_name')->label('Provinsi')->default('JAWA TIMUR'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Kecamatan')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('subdistricts_count')->counts('subdistricts')->label('Jumlah Kelurahan')->badge()->color('info'),
                Tables\Columns\TextColumn::make('pilgrims_count')->counts('pilgrims')->label('Total Jamaah')->badge()->color('primary'),
                Tables\Columns\TextColumn::make('city_name')->label('Kota/Kabupaten'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageDistricts::route('/')];
    }
}
