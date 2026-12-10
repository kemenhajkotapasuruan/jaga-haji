<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OperationalTagResource\Pages;
use App\Models\OperationalTag;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class OperationalTagResource extends Resource
{
    protected static ?string $model = OperationalTag::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Tag Operasional';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return auth()->user()?->canViewMasterData() ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->canManageOperations() ?? false;
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->canManageOperations() ?? false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nama Label / Tag')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, Forms\Set $set) => $set('slug', Str::slug((string) $state))),
            Forms\Components\TextInput::make('slug')->label('Slug')->required()->unique(ignoreRecord: true),
            Forms\Components\Select::make('color')
                ->label('Warna Badge')
                ->options([
                    'primary' => 'Emerald (Hijau)',
                    'danger' => 'Merah (Kritis)',
                    'warning' => 'Kuning / Amber',
                    'info' => 'Biru Langit',
                    'success' => 'Hijau Cerah',
                    'gray' => 'Abu-abu',
                ])
                ->default('primary')
                ->required(),
            Forms\Components\TextInput::make('description')->label('Keterangan'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Tag')
                    ->badge()
                    ->color(fn (OperationalTag $r) => $r->color ?? 'primary')
                    ->searchable(),
                Tables\Columns\TextColumn::make('description')->label('Keterangan'),
                Tables\Columns\TextColumn::make('enrollments_count')->counts('enrollments')->label('Jumlah Jamaah')->badge()->color('gray'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageOperationalTags::route('/')];
    }
}
