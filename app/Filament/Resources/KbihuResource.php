<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KbihuResource\Pages;
use App\Models\Kbihu;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class KbihuResource extends Resource
{
    protected static ?string $model = Kbihu::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Master KBIHU';

    protected static ?int $navigationSort = 2;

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
            Forms\Components\TextInput::make('code')->label('Kode')->required(),
            Forms\Components\TextInput::make('name')->label('Nama KBIHU')->required(),
            Forms\Components\TagsInput::make('aliases')->label('Alias Import Excel'),
            Forms\Components\TextInput::make('pic_name')->label('Nama PIC'),
            Forms\Components\TextInput::make('pic_phone')->label('No. WhatsApp PIC'),
            Forms\Components\Toggle::make('is_non_kbihu')->label('Non-KBIHU / Mandiri'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('name')->label('Nama KBIHU')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('enrollments_count')->counts('enrollments')->label('Total Jamaah')->badge()->color('primary'),
                Tables\Columns\TextColumn::make('pic_name')->label('PIC')->placeholder('-'),
                Tables\Columns\TextColumn::make('pic_phone')->label('No. WA PIC')->placeholder('-'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageKbihus::route('/')];
    }
}
