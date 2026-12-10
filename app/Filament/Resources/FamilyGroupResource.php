<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FamilyGroupResource\Pages;
use App\Models\FamilyGroup;
use App\Models\HajjSeason;
use App\Services\Family\FamilyGroupingService;
use App\Services\Mitigation\MitigationEngineService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FamilyGroupResource extends Resource
{
    protected static ?string $model = FamilyGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Layanan Haji';

    protected static ?string $navigationLabel = 'Kelompok Keluarga / Pasangan';

    protected static ?string $modelLabel = 'Kelompok Keluarga';

    protected static ?string $pluralModelLabel = 'Kelompok Keluarga & Pasangan';

    protected static ?int $navigationSort = 0;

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
            Forms\Components\TextInput::make('group_code')->label('Kode Kelompok')->required()->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('name')->label('Nama Kelompok Keluarga')->required(),
            Forms\Components\TextInput::make('phone_reference')->label('No. HP Referensi'),
            Forms\Components\Textarea::make('address_reference')->label('Alamat Referensi')->columnSpanFull(),
            Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('group_code')->label('Kode')->badge()->color('info'),
                Tables\Columns\TextColumn::make('name')->label('Nama Keluarga')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('pilgrims_count')->counts('pilgrims')->label('Jumlah Anggota')->badge()->color('primary'),
                Tables\Columns\TextColumn::make('pilgrims.full_name')->label('Anggota')->listWithLineBreaks()->limitList(4),
                Tables\Columns\TextColumn::make('phone_reference')->label('No. HP')->placeholder('-'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('auto_detect')
                    ->label('Deteksi Otomatis Pasangan / Keluarga')
                    ->icon('heroicon-o-sparkles')
                    ->color('primary')
                    ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                    ->requiresConfirmation()
                    ->action(function () {
                        $count = app(FamilyGroupingService::class)->autoDetectGroups();
                        $season = HajjSeason::active();
                        if ($season) {
                            app(MitigationEngineService::class)->evaluateSeason($season->id);
                        }
                        Notification::make()
                            ->title('Deteksi Kelompok Keluarga Selesai')
                            ->body("Terbentuk/diperbarui {$count} grup keluarga & aturan risiko pasangan (MIT-KEL-01) telah dievaluasi.")
                            ->success()
                            ->send();
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageFamilyGroups::route('/')];
    }
}
