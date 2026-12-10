<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HajjSeasonResource\Pages;
use App\Models\HajjSeason;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HajjSeasonResource extends Resource
{
    protected static ?string $model = HajjSeason::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Musim Haji';

    protected static ?int $navigationSort = 1;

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
            Forms\Components\TextInput::make('hijri_year')->label('Tahun Hijriah')->numeric()->required(),
            Forms\Components\TextInput::make('gregorian_year')->label('Tahun Masehi')->numeric()->required(),
            Forms\Components\TextInput::make('name')->label('Nama Musim')->required(),
            Forms\Components\TextInput::make('default_bpih_amount')->label('Biaya BPIH Default (Rp)')->numeric()->default(58146279),
            Forms\Components\DatePicker::make('stage1_deadline')->label('Batas Tahap I (Pelunasan & Dokumen)')->helperText('Contoh: 10 Desember 2026'),
            Forms\Components\DatePicker::make('stage2_doc_deadline')->label('Batas Input Dokumen Tahap II')->helperText('Contoh: 20 Desember 2026'),
            Forms\Components\DatePicker::make('final_deadline')->label('Batas Akhir Mutlak (Tahap I & II)')->helperText('Contoh: 31 Desember 2026'),
            Forms\Components\DatePicker::make('mutation_deadline')->label('Batas Akhir Proses Mutasi')->helperText('Contoh: 10 Januari 2027'),
            Forms\Components\DatePicker::make('passport_deadline')->label('Batas Pengumpulan Paspor'),
            Forms\Components\Toggle::make('is_active')->label('Musim Aktif'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('hijri_year')->label('Hijriah')->sortable(),
                Tables\Columns\TextColumn::make('gregorian_year')->label('Masehi')->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Musim Haji')->weight('bold'),
                Tables\Columns\TextColumn::make('default_bpih_amount')->label('BPIH Default')->money('IDR'),
                Tables\Columns\TextColumn::make('stage1_deadline')->label('Batas Thp I')->date('d M Y'),
                Tables\Columns\TextColumn::make('stage2_doc_deadline')->label('Dok. Thp II')->date('d M Y'),
                Tables\Columns\TextColumn::make('final_deadline')->label('Batas Mutlak')->date('d M Y'),
                Tables\Columns\TextColumn::make('mutation_deadline')->label('Batas Mutasi')->date('d M Y'),
                Tables\Columns\IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageHajjSeasons::route('/')];
    }
}
