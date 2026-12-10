<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KloterResource\Pages;
use App\Filament\Resources\KloterResource\RelationManagers\EnrollmentsRelationManager;
use App\Models\HajjSeason;
use App\Models\Kloter;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class KloterResource extends Resource
{
    protected static ?string $model = Kloter::class;

    protected static ?string $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $navigationGroup = 'Layanan Haji';

    protected static ?string $navigationLabel = 'Kloterisasi & Logistik';

    protected static ?string $modelLabel = 'Kloter';

    protected static ?string $pluralModelLabel = 'Manajemen Kloter & Logistik';

    protected static ?int $navigationSort = 3;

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
            Forms\Components\Section::make('Informasi Kloter & Penerbangan')
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('hajj_season_id')
                        ->label('Musim Haji')
                        ->options(fn () => HajjSeason::orderByDesc('hijri_year')->pluck('name', 'id'))
                        ->default(fn () => HajjSeason::active()?->id)
                        ->required(),
                    Forms\Components\TextInput::make('code')->label('Kode Kloter (misal: SUB-12)')->required(),
                    Forms\Components\TextInput::make('embarkation_code')->label('Embarkasi')->default('SUB')->required(),
                    Forms\Components\TextInput::make('flight_no')->label('No. Penerbangan'),
                    Forms\Components\DateTimePicker::make('departure_at')->label('Jadwal Keberangkatan'),
                    Forms\Components\TextInput::make('capacity')->label('Kapasitas Kursi')->numeric()->default(371)->required(),
                    Forms\Components\TextInput::make('lead_officer_name')->label('Ketua Kloter (TPHI)'),
                    Forms\Components\TextInput::make('medical_officer_name')->label('Tim Kesehatan (TKHI)'),
                    Forms\Components\Textarea::make('notes')->label('Catatan Kloter')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kloter')->badge()->color('primary')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('hajjSeason.name')->label('Musim Haji'),
                Tables\Columns\TextColumn::make('flight_no')->label('Flight')->placeholder('-'),
                Tables\Columns\TextColumn::make('departure_at')->label('Jadwal Terbang')->dateTime('d/m/Y H:i')->placeholder('-'),
                Tables\Columns\TextColumn::make('enrollments_count')
                    ->counts('enrollments')
                    ->label('Terisi')
                    ->formatStateUsing(fn (int $state, Kloter $r) => "{$state} / {$r->capacity}")
                    ->badge()
                    ->color('success'),
                Tables\Columns\TextColumn::make('lead_officer_name')->label('TPHI')->placeholder('-'),
            ])
            ->actions([
                Tables\Actions\Action::make('manifest_excel')
                    ->label('Manifest Excel')
                    ->icon('heroicon-m-table-cells')
                    ->color('success')
                    ->url(fn (Kloter $r) => route('reports.kloter.manifest', ['kloter' => $r->id, 'format' => 'excel'])),
                Tables\Actions\Action::make('manifest_pdf')
                    ->label('Manifest PDF')
                    ->icon('heroicon-m-document-text')
                    ->color('danger')
                    ->url(fn (Kloter $r) => route('reports.kloter.manifest', ['kloter' => $r->id, 'format' => 'pdf'])),
                Tables\Actions\EditAction::make()->label('Kelola Jamaah & Logistik'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            EnrollmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKloters::route('/'),
            'create' => Pages\CreateKloter::route('/create'),
            'edit' => Pages\EditKloter::route('/{record}/edit'),
        ];
    }
}
