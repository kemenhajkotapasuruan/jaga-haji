<?php

namespace App\Filament\Resources;

use App\Exports\PilgrimMutationExport;
use App\Filament\Resources\PilgrimMutationResource\Pages;
use App\Models\HajjSeason;
use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimMutation;
use App\Services\Workflow\MutationWorkflowService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Facades\Excel;

class PilgrimMutationResource extends Resource
{
    protected static ?string $model = PilgrimMutation::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?string $navigationGroup = 'Layanan Haji';

    protected static ?string $navigationLabel = 'Mutasi';

    protected static ?string $modelLabel = 'Mutasi';

    protected static ?string $pluralModelLabel = 'Mutasi';

    protected static ?int $navigationSort = 2;

    public const HOME_PROVINCE_COMPACT = 'JAWATIMUR';

    public static function applySubmenuScope(Builder $query, string $scope): Builder
    {
        $home = self::HOME_PROVINCE_COMPACT;

        return match ($scope) {
            'keluar_kabkota' => $query
                ->where('direction', 'KELUAR')
                ->whereRaw("(COALESCE(TRIM(destination_province), '') = '' OR REPLACE(UPPER(destination_province), ' ', '') = ?)", [$home]),

            'masuk_kabkota' => $query
                ->where('direction', 'MASUK')
                ->whereRaw("(COALESCE(TRIM(origin_province), '') = '' OR REPLACE(UPPER(origin_province), ' ', '') = ?)", [$home]),

            'keluar_provinsi' => $query
                ->where('direction', 'KELUAR')
                ->whereRaw("COALESCE(TRIM(destination_province), '') != '' AND REPLACE(UPPER(destination_province), ' ', '') != ?", [$home]),

            'masuk_provinsi' => $query
                ->where('direction', 'MASUK')
                ->whereRaw("COALESCE(TRIM(origin_province), '') != '' AND REPLACE(UPPER(origin_province), ' ', '') != ?", [$home]),

            default => $query,
        };
    }

    public static function isCrossProvince(PilgrimMutation $record): bool
    {
        $province = $record->direction === 'MASUK'
            ? $record->origin_province
            : $record->destination_province;

        $compact = str_replace(' ', '', strtoupper(trim((string) $province)));

        return $compact !== '' && $compact !== self::HOME_PROVINCE_COMPACT;
    }

    protected static ?array $submenuCountsCache = null;

    /**
     * Hitung seluruh badge submenu Mutasi dalam 1 query agregat (di-memoize per request).
     *
     * @return array{total: int, keluar_kabkota: int, masuk_kabkota: int, keluar_provinsi: int, masuk_provinsi: int}
     */
    public static function getSubmenuCounts(): array
    {
        if (static::$submenuCountsCache !== null) {
            return static::$submenuCountsCache;
        }

        $home = self::HOME_PROVINCE_COMPACT;
        $row = PilgrimMutation::query()->selectRaw("
            COUNT(*) AS total,
            SUM(CASE WHEN direction = 'KELUAR' AND (COALESCE(TRIM(destination_province), '') = '' OR REPLACE(UPPER(destination_province), ' ', '') = ?) THEN 1 ELSE 0 END) AS keluar_kabkota,
            SUM(CASE WHEN direction = 'MASUK' AND (COALESCE(TRIM(origin_province), '') = '' OR REPLACE(UPPER(origin_province), ' ', '') = ?) THEN 1 ELSE 0 END) AS masuk_kabkota,
            SUM(CASE WHEN direction = 'KELUAR' AND COALESCE(TRIM(destination_province), '') != '' AND REPLACE(UPPER(destination_province), ' ', '') != ? THEN 1 ELSE 0 END) AS keluar_provinsi,
            SUM(CASE WHEN direction = 'MASUK' AND COALESCE(TRIM(origin_province), '') != '' AND REPLACE(UPPER(origin_province), ' ', '') != ? THEN 1 ELSE 0 END) AS masuk_provinsi
        ", [$home, $home, $home, $home])->first();

        return static::$submenuCountsCache = [
            'total' => (int) ($row->total ?? 0),
            'keluar_kabkota' => (int) ($row->keluar_kabkota ?? 0),
            'masuk_kabkota' => (int) ($row->masuk_kabkota ?? 0),
            'keluar_provinsi' => (int) ($row->keluar_provinsi ?? 0),
            'masuk_provinsi' => (int) ($row->masuk_provinsi ?? 0),
        ];
    }

    public static function getNavigationItems(): array
    {
        if (! static::shouldRegisterNavigation()) {
            return [];
        }

        $counts = static::getSubmenuCounts();
        $totalCount = $counts['total'];
        $countScope = fn (string $scope): int => $counts[$scope] ?? 0;

        $subTabs = ['keluar_kabkota', 'masuk_kabkota', 'keluar_provinsi', 'masuk_provinsi'];

        return [
            NavigationItem::make(static::getNavigationLabel())
                ->group(static::getNavigationGroup())
                ->icon(static::getNavigationIcon())
                ->activeIcon(static::getActiveNavigationIcon())
                ->badge((string) $totalCount, color: 'gray')
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName() . '.*') && ! in_array(request()->query('activeTab'), $subTabs, true))
                ->sort(static::getNavigationSort())
                ->url(static::getNavigationUrl()),

            NavigationItem::make('Mutasi Keluar Kab/Kota')
                ->group(static::getNavigationGroup())
                ->parentItem(static::getNavigationLabel())
                ->icon('heroicon-o-arrow-up-right')
                ->badge((string) $countScope('keluar_kabkota'), color: 'warning')
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName() . '.index') && request()->query('activeTab') === 'keluar_kabkota')
                ->sort(1)
                ->url(static::getUrl('index', ['activeTab' => 'keluar_kabkota'])),

            NavigationItem::make('Mutasi Masuk Kab/Kota')
                ->group(static::getNavigationGroup())
                ->parentItem(static::getNavigationLabel())
                ->icon('heroicon-o-arrow-down-left')
                ->badge((string) $countScope('masuk_kabkota'), color: 'success')
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName() . '.index') && request()->query('activeTab') === 'masuk_kabkota')
                ->sort(2)
                ->url(static::getUrl('index', ['activeTab' => 'masuk_kabkota'])),

            NavigationItem::make('Mutasi Keluar Antar Provinsi')
                ->group(static::getNavigationGroup())
                ->parentItem(static::getNavigationLabel())
                ->icon('heroicon-o-globe-asia-australia')
                ->badge((string) $countScope('keluar_provinsi'), color: 'danger')
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName() . '.index') && request()->query('activeTab') === 'keluar_provinsi')
                ->sort(3)
                ->url(static::getUrl('index', ['activeTab' => 'keluar_provinsi'])),

            NavigationItem::make('Mutasi Masuk Antar Provinsi')
                ->group(static::getNavigationGroup())
                ->parentItem(static::getNavigationLabel())
                ->icon('heroicon-o-globe-asia-australia')
                ->badge((string) $countScope('masuk_provinsi'), color: 'info')
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName() . '.index') && request()->query('activeTab') === 'masuk_provinsi')
                ->sort(4)
                ->url(static::getUrl('index', ['activeTab' => 'masuk_provinsi'])),
        ];
    }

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
        return auth()->user()?->canManageOperations() ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['pilgrim', 'hajjSeason']);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('hajj_season_id')
                ->label('Musim Haji')
                ->options(HajjSeason::orderByDesc('hijri_year')->pluck('name', 'id'))
                ->default(fn () => HajjSeason::active()?->id)
                ->required(),
            Forms\Components\TextInput::make('no_porsi')
                ->label('No. Porsi')
                ->required()
                ->live(onBlur: true)
                ->dehydrateStateUsing(fn (?string $state) => preg_replace('/\D+/', '', (string) $state))
                ->helperText('Ketik No. Porsi lalu tekan Tab/klik luar untuk auto-isi data dari Monitoring. Jamaah Cadangan tidak berwenang mengajukan mutasi.')
                ->rule(fn (Forms\Get $get) => function (string $attribute, $value, \Closure $fail) use ($get): void {
                    if (PilgrimEnrollment::isCadanganByPorsi((string) $value, $get('hajj_season_id') ? (int) $get('hajj_season_id') : null)) {
                        $fail('Jamaah Cadangan tidak memiliki kewenangan untuk mengajukan Mutasi.');
                    }
                })
                ->afterStateUpdated(function (?string $state, Forms\Set $set, Forms\Get $get): void {
                    $clean = preg_replace('/\D+/', '', (string) $state);
                    if (strlen($clean) < 8) {
                        return;
                    }
                    $set('no_porsi', $clean);
                    if (PilgrimEnrollment::isCadanganByPorsi($clean, $get('hajj_season_id') ? (int) $get('hajj_season_id') : null)) {
                        Notification::make()
                            ->title('Tidak Diizinkan — Jamaah Cadangan')
                            ->body("No. Porsi {$clean} berstatus Jamaah Cadangan sehingga tidak memiliki kewenangan mengajukan mutasi.")
                            ->danger()
                            ->send();
                    }
                    $pilgrim = Pilgrim::with(['enrollments' => fn ($q) => $q->with('bankBranch.bank')->latest('id')])
                        ->where('no_porsi', $clean)
                        ->first();
                    if (! $pilgrim) {
                        return;
                    }
                    $enrollment = $pilgrim->enrollments->first();
                    $set('pilgrim_name', $pilgrim->full_name);
                    if ($get('direction') !== 'MASUK' && filled($pilgrim->city_name)) {
                        $set('origin_city', $pilgrim->city_name);
                    }
                    if ($enrollment?->embarkation_code) {
                        $set('origin_embarkation', $enrollment->embarkation_code);
                    }
                    if ($enrollment?->bankBranch) {
                        $set('bank_name', $enrollment->bankBranch->bank?->name);
                        $set('bank_branch_name', $enrollment->bankBranch->branch_name);
                    }
                }),
            Forms\Components\TextInput::make('pilgrim_name')->label('Nama Jamaah')->required(),
            Forms\Components\Select::make('direction')
                ->label('Arah Mutasi')
                ->options([
                    'KELUAR' => 'Mutasi Keluar (Dari Kota Pasuruan)',
                    'MASUK' => 'Mutasi Masuk (Ke Kota Pasuruan)',
                ])
                ->default('KELUAR')
                ->live()
                ->afterStateUpdated(function (?string $state, Forms\Set $set, Forms\Get $get): void {
                    if ($state === 'MASUK') {
                        if (str_contains(strtoupper((string) $get('origin_city')), 'KOTA PASURUAN')) {
                            $set('origin_city', '');
                        }
                        $set('destination_city', 'KOTA PASURUAN');
                        $set('destination_province', 'JAWA TIMUR');
                    } elseif ($state === 'KELUAR') {
                        $set('origin_city', 'KOTA PASURUAN');
                        $set('origin_province', 'JAWA TIMUR');
                        if (str_contains(strtoupper((string) $get('destination_city')), 'KOTA PASURUAN')) {
                            $set('destination_city', '');
                        }
                    }
                })
                ->helperText('Kota Asal & Kota Tujuan otomatis menyesuaikan arah mutasi.')
                ->required(),
            Forms\Components\TextInput::make('reason')->label('Alasan Mutasi')->default('PINDAH DOMISILI')->required(),
            Forms\Components\TextInput::make('origin_city')->label('Kab/Kota Asal')->default('KOTA PASURUAN')->required(),
            Forms\Components\TextInput::make('origin_province')->label('Provinsi Asal')->default('JAWA TIMUR'),
            Forms\Components\TextInput::make('destination_city')->label('Kab/Kota Tujuan')->required(),
            Forms\Components\TextInput::make('destination_province')->label('Provinsi Tujuan')->default('JAWA TIMUR'),
            Forms\Components\TextInput::make('origin_embarkation')->label('Embarkasi Asal')->default('SUB'),
            Forms\Components\TextInput::make('destination_embarkation')->label('Embarkasi Tujuan')->default('SUB'),
            Forms\Components\TextInput::make('bank_name')->label('Bank'),
            Forms\Components\TextInput::make('bank_branch_name')->label('Cabang Bank'),
            Forms\Components\TextInput::make('letter_no')->label('No. Surat'),
            Forms\Components\DatePicker::make('letter_date')->label('Tgl. Surat'),
            Forms\Components\DatePicker::make('input_date')->label('Tgl. Input')->default(now()),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options([
                    'DIAJUKAN' => 'Diajukan',
                    'DIPROSES' => 'Diproses',
                    'SELESAI' => 'Selesai',
                    'DITOLAK' => 'Ditolak',
                ])
                ->default('DIAJUKAN')
                ->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('direction')
                    ->label('Arah & Lingkup')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state === 'MASUK' ? 'Masuk' : 'Keluar')
                    ->description(fn (PilgrimMutation $record) => static::isCrossProvince($record) ? 'Antar Provinsi' : 'Antar Kab/Kota')
                    ->color(fn (?string $state) => $state === 'MASUK' ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('no_porsi')
                    ->label('No. Porsi')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('pilgrim_name')
                    ->label('Nama Jamaah')
                    ->searchable()
                    ->weight('bold')
                    ->wrap()
                    ->description(fn (PilgrimMutation $record) => $record->reason),
                Tables\Columns\TextColumn::make('destination_city')
                    ->label('Rute Mutasi')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (PilgrimMutation $record) => $record->destination_city . ($record->destination_province ? " ({$record->destination_province})" : ''))
                    ->description(fn (PilgrimMutation $record) => 'Dari: ' . $record->origin_city . ($record->origin_province ? " ({$record->origin_province})" : '')),
                Tables\Columns\TextColumn::make('origin_city')
                    ->label('Kab/Kota Asal')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('reason')
                    ->label('Alasan')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('bank_name')
                    ->label('Bank BPS')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('letter_no')
                    ->label('No. Surat')
                    ->searchable()
                    ->placeholder('-')
                    ->description(fn (PilgrimMutation $record) => $record->letter_date?->format('d/m/Y')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->description(fn (PilgrimMutation $record) => $record->is_past_deadline ? 'MELEWATI 10 Jan 2027' : null)
                    ->color(fn (string $state) => match ($state) {
                        'SELESAI' => 'success',
                        'DITOLAK' => 'danger',
                        'DIPROSES' => 'info',
                        default => 'warning',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('direction')
                    ->label('Arah Mutasi')
                    ->options(['KELUAR' => 'Mutasi Keluar', 'MASUK' => 'Mutasi Masuk']),
                Tables\Filters\SelectFilter::make('status')
                    ->options(['DIAJUKAN' => 'Diajukan', 'DIPROSES' => 'Diproses', 'SELESAI' => 'Selesai', 'DITOLAK' => 'Ditolak']),
            ])
            ->actions([
                Tables\Actions\Action::make('complete_mutation')
                    ->label('Selesaikan')
                    ->icon('heroicon-m-check-badge')
                    ->color('success')
                    ->visible(fn (PilgrimMutation $record) => in_array($record->status, ['DIAJUKAN', 'DIPROSES'], true) && (auth()->user()?->canManageOperations() ?? false))
                    ->requiresConfirmation()
                    ->modalDescription(fn (PilgrimMutation $record) => $record->direction === 'MASUK'
                        ? 'Jamaah akan resmi masuk ke kuota aktif Kota Pasuruan dan dievaluasi kesiapannya.'
                        : 'Jamaah akan dikeluarkan dari kuota aktif & Kloter Kota Pasuruan serta tiket mitigasi lokalnya ditutup.')
                    ->action(function (PilgrimMutation $record) {
                        $record->update(['status' => 'SELESAI']);
                        $result = app(MutationWorkflowService::class)->syncMutation($record->fresh());
                        Notification::make()
                            ->title('Mutasi Diselesaikan')
                            ->body(implode(' ', $result['actions']))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('view_profile')
                        ->label('Profil 360°')
                        ->icon('heroicon-m-identification')
                        ->visible(fn (PilgrimMutation $record) => $record->pilgrim !== null)
                        ->url(fn (PilgrimMutation $record) => PilgrimResource::getUrl('view', ['record' => $record->pilgrim_id])),
                    Tables\Actions\EditAction::make()
                        ->after(function (PilgrimMutation $record) {
                            $result = app(MutationWorkflowService::class)->syncMutation($record->fresh());
                            if (! empty($result['actions'])) {
                                Notification::make()
                                    ->title('Data Mutasi Disinkronkan')
                                    ->body(implode(' ', $result['actions']))
                                    ->info()
                                    ->send();
                            }
                        }),
                    Tables\Actions\DeleteAction::make()
                        ->after(function (PilgrimMutation $record) {
                            $actions = app(MutationWorkflowService::class)->revertMutation($record);
                            if (! empty($actions)) {
                                Notification::make()
                                    ->title('Mutasi Dihapus & Status Dikembalikan')
                                    ->body(implode(' ', $actions))
                                    ->warning()
                                    ->send();
                            }
                        }),
                ]),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export_excel')
                    ->label('Ekspor Excel (.xlsx)')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function ($livewire) {
                        $records = $livewire->getTableQueryForExport()
                            ->with(['hajjSeason', 'pilgrim'])
                            ->get();

                        $suffix = match ($livewire->activeTab ?? null) {
                            'keluar_kab_kota' => 'keluar-kab-kota',
                            'masuk_kab_kota' => 'masuk-kab-kota',
                            'keluar_antar_provinsi' => 'keluar-antar-provinsi',
                            'masuk_antar_provinsi' => 'masuk-antar-provinsi',
                            default => 'semua',
                        };

                        $filename = "mutasi-jamaah-{$suffix}-" . now()->format('Ymd-His') . '.xlsx';

                        return Excel::download(new PilgrimMutationExport($records), $filename);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulk_export_excel')
                        ->label('Ekspor Excel Terpilih (.xlsx)')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function (Collection $records) {
                            $records->loadMissing(['hajjSeason', 'pilgrim']);
                            $filename = 'mutasi-jamaah-terpilih-' . now()->format('Ymd-His') . '.xlsx';

                            return Excel::download(new PilgrimMutationExport($records), $filename);
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePilgrimMutations::route('/'),
        ];
    }
}
