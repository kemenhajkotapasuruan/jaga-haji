<?php

namespace App\Filament\Resources;

use App\Exports\PilgrimDirectoryExport;
use App\Filament\Resources\PilgrimResource\Pages;
use App\Filament\Resources\PilgrimResource\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\PilgrimResource\RelationManagers\DelegationsRelationManager;
use App\Filament\Resources\PilgrimResource\RelationManagers\FilesRelationManager;
use App\Models\District;
use App\Models\FamilyGroup;
use App\Models\HajjSeason;
use App\Models\Kbihu;
use App\Models\Pilgrim;
use App\Models\Subdistrict;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;

class PilgrimResource extends Resource
{
    protected static ?string $model = Pilgrim::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Monitoring & Mitigasi';

    protected static ?string $navigationLabel = 'Data Jamaah';

    protected static ?string $modelLabel = 'Data Jamaah';

    protected static ?string $pluralModelLabel = 'Data Jamaah';

    protected static ?int $navigationSort = 0;

    public static function applySubmenuScope(Builder $query, string $scope, ?int $activeSeasonId = null): Builder
    {
        $seasonId = $activeSeasonId ?? HajjSeason::active()?->id;

        return match ($scope) {
            'urut_porsi_lansia' => $query->whereHas('enrollments', function (Builder $q) use ($seasonId) {
                $q->whereIn('quota_category', ['URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA'])
                    ->where(function (Builder $s) {
                        $s->whereNull('stage2_reason')
                            ->orWhereNotIn('stage2_reason', ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA']);
                    });
                if ($seasonId) {
                    $q->where('hajj_season_id', $seasonId);
                }
            }),

            'cadangan' => $query->whereHas('enrollments', function (Builder $q) use ($seasonId) {
                $q->where('quota_category', 'CADANGAN')
                    ->where(function (Builder $s) {
                        $s->whereNull('stage2_reason')
                            ->orWhereNotIn('stage2_reason', ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA']);
                    });
                if ($seasonId) {
                    $q->where('hajj_season_id', $seasonId);
                }
            }),

            'penggabungan_pendampingan' => $query->whereHas('enrollments', function (Builder $q) use ($seasonId) {
                $q->where(function (Builder $sub) {
                    $sub->whereIn('quota_category', ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'])
                        ->orWhereIn('stage2_reason', ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA']);
                });
                if ($seasonId) {
                    $q->where('hajj_season_id', $seasonId);
                }
            }),

            'mutasi_keluar' => $query->whereHas('enrollments', function (Builder $q) use ($seasonId) {
                $q->where(function (Builder $sub) {
                    $sub->where('departure_status', 'MUTASI_KELUAR')
                        ->orWhereIn('mutation_status', ['MUTASI_KELUAR_PROSES', 'MUTASI_KELUAR_SELESAI']);
                });
                if ($seasonId) {
                    $q->where('hajj_season_id', $seasonId);
                }
            }),

            'mutasi_masuk' => $query->whereHas('enrollments', function (Builder $q) use ($seasonId) {
                $q->whereIn('mutation_status', ['MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI']);
                if ($seasonId) {
                    $q->where('hajj_season_id', $seasonId);
                }
            }),

            default => $query,
        };
    }

    protected static array $submenuCountsCache = [];

    /**
     * Hitung seluruh badge submenu Data Jamaah dalam 1 query agregat (di-memoize per request).
     *
     * @return array{total: int, urut_porsi_lansia: int, cadangan: int, penggabungan_pendampingan: int, mutasi_keluar: int, mutasi_masuk: int}
     */
    public static function getSubmenuCounts(?int $activeSeasonId = null): array
    {
        $seasonId = $activeSeasonId ?? HajjSeason::active()?->id;
        $user = auth()->user();
        $cacheKey = ($user?->id ?? 0) . ':' . ($seasonId ?? 0);

        if (isset(static::$submenuCountsCache[$cacheKey])) {
            return static::$submenuCountsCache[$cacheKey];
        }

        $query = \Illuminate\Support\Facades\DB::table('pilgrims as p')
            ->leftJoin('pilgrim_enrollments as e', function ($join) use ($seasonId) {
                $join->on('e.pilgrim_id', '=', 'p.id');
                if ($seasonId) {
                    $join->where('e.hajj_season_id', '=', $seasonId);
                }
            })
            ->whereNull('p.deleted_at');

        if ($user?->isAdminKbihu() && $user->kbihu_id) {
            $query->where('e.kbihu_id', $user->kbihu_id);
        } elseif ($user?->isPetugasKua() && $user->district_id) {
            $query->where('p.district_id', $user->district_id);
        }

        $row = $query->selectRaw("
            COUNT(DISTINCT p.id) AS total,
            COUNT(DISTINCT CASE
                WHEN e.id IS NOT NULL
                 AND e.quota_category IN ('URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA')
                 AND (e.stage2_reason IS NULL OR e.stage2_reason NOT IN ('PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'))
                THEN p.id END) AS urut_porsi_lansia,
            COUNT(DISTINCT CASE
                WHEN e.id IS NOT NULL
                 AND e.quota_category = 'CADANGAN'
                 AND (e.stage2_reason IS NULL OR e.stage2_reason NOT IN ('PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'))
                THEN p.id END) AS cadangan,
            COUNT(DISTINCT CASE
                WHEN e.id IS NOT NULL
                 AND (e.quota_category IN ('PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA')
                      OR e.stage2_reason IN ('PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'))
                THEN p.id END) AS penggabungan_pendampingan,
            COUNT(DISTINCT CASE
                WHEN e.id IS NOT NULL
                 AND (e.departure_status = 'MUTASI_KELUAR'
                      OR e.mutation_status IN ('MUTASI_KELUAR_PROSES', 'MUTASI_KELUAR_SELESAI'))
                THEN p.id END) AS mutasi_keluar,
            COUNT(DISTINCT CASE
                WHEN e.id IS NOT NULL
                 AND e.mutation_status IN ('MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI')
                THEN p.id END) AS mutasi_masuk
        ")->first();

        return static::$submenuCountsCache[$cacheKey] = [
            'total' => (int) ($row->total ?? 0),
            'urut_porsi_lansia' => (int) ($row->urut_porsi_lansia ?? 0),
            'cadangan' => (int) ($row->cadangan ?? 0),
            'penggabungan_pendampingan' => (int) ($row->penggabungan_pendampingan ?? 0),
            'mutasi_keluar' => (int) ($row->mutasi_keluar ?? 0),
            'mutasi_masuk' => (int) ($row->mutasi_masuk ?? 0),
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
        $subTabs = [
            'urut_porsi_lansia',
            'cadangan',
            'penggabungan_pendampingan',
            'mutasi_keluar',
            'mutasi_masuk',
        ];

        return [
            NavigationItem::make(static::getNavigationLabel())
                ->group(static::getNavigationGroup())
                ->icon(static::getNavigationIcon())
                ->activeIcon(static::getActiveNavigationIcon())
                ->badge((string) $totalCount, color: 'gray')
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName() . '.*') && ! in_array(request()->query('activeTab'), $subTabs, true))
                ->sort(static::getNavigationSort())
                ->url(static::getNavigationUrl()),

            NavigationItem::make('Urut Porsi & P.Lansia')
                ->group(static::getNavigationGroup())
                ->parentItem(static::getNavigationLabel())
                ->icon('heroicon-o-users')
                ->badge((string) $countScope('urut_porsi_lansia'), color: 'primary')
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName() . '.index') && request()->query('activeTab') === 'urut_porsi_lansia')
                ->sort(1)
                ->url(static::getUrl('index', ['activeTab' => 'urut_porsi_lansia'])),

            NavigationItem::make('Cadangan')
                ->group(static::getNavigationGroup())
                ->parentItem(static::getNavigationLabel())
                ->icon('heroicon-o-clock')
                ->badge((string) $countScope('cadangan'), color: 'warning')
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName() . '.index') && request()->query('activeTab') === 'cadangan')
                ->sort(2)
                ->url(static::getUrl('index', ['activeTab' => 'cadangan'])),

            NavigationItem::make('Penggabungan / Pendampingan')
                ->group(static::getNavigationGroup())
                ->parentItem(static::getNavigationLabel())
                ->icon('heroicon-o-user-group')
                ->badge((string) $countScope('penggabungan_pendampingan'), color: 'info')
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName() . '.index') && request()->query('activeTab') === 'penggabungan_pendampingan')
                ->sort(3)
                ->url(static::getUrl('index', ['activeTab' => 'penggabungan_pendampingan'])),

            NavigationItem::make('Mutasi Keluar')
                ->group(static::getNavigationGroup())
                ->parentItem(static::getNavigationLabel())
                ->icon('heroicon-o-arrow-up-right')
                ->badge((string) $countScope('mutasi_keluar'), color: 'danger')
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName() . '.index') && request()->query('activeTab') === 'mutasi_keluar')
                ->sort(4)
                ->url(static::getUrl('index', ['activeTab' => 'mutasi_keluar'])),

            NavigationItem::make('Mutasi Masuk')
                ->group(static::getNavigationGroup())
                ->parentItem(static::getNavigationLabel())
                ->icon('heroicon-o-arrow-down-left')
                ->badge((string) $countScope('mutasi_masuk'), color: 'success')
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName() . '.index') && request()->query('activeTab') === 'mutasi_masuk')
                ->sort(5)
                ->url(static::getUrl('index', ['activeTab' => 'mutasi_masuk'])),
        ];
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

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'district',
            'subdistrict',
            'familyGroup',
            'enrollments' => fn ($q) => $q->latest('id'),
        ]);
        $user = auth()->user();

        if ($user?->isAdminKbihu() && $user->kbihu_id) {
            $query->whereHas('enrollments', fn (Builder $q) => $q->where('kbihu_id', $user->kbihu_id));
        } elseif ($user?->isPetugasKua() && $user->district_id) {
            $query->where('district_id', $user->district_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Identitas Utama')
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('no_porsi')->label('No. Porsi')->required()->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('no_spph')->label('No. SPPH'),
                    Forms\Components\TextInput::make('nik')->label('NIK (16 Digit)'),
                    Forms\Components\TextInput::make('full_name')->label('Nama Lengkap')->required(),
                    Forms\Components\TextInput::make('father_name')->label('Nama Ayah'),
                    Forms\Components\TextInput::make('passport_name')->label('Nama pada Paspor'),
                    Forms\Components\Select::make('gender')->label('Jenis Kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                    Forms\Components\TextInput::make('birth_place')->label('Tempat Lahir'),
                    Forms\Components\DatePicker::make('birth_date')->label('Tanggal Lahir'),
                    Forms\Components\Select::make('blood_type')->label('Golongan Darah')->options(['A' => 'A', 'B' => 'B', 'AB' => 'AB', 'O' => 'O', 'X' => 'Belum Diketahui']),
                    Forms\Components\TextInput::make('occupation')->label('Pekerjaan'),
                    Forms\Components\TextInput::make('education')->label('Pendidikan'),
                ]),
            Forms\Components\Section::make('Domisili, Kontak & Kelompok Keluarga')
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('district_id')
                        ->label('Kecamatan')
                        ->options(fn () => District::orderBy('name')->pluck('name', 'id'))
                        ->live(),
                    Forms\Components\Select::make('subdistrict_id')
                        ->label('Kelurahan')
                        ->options(fn (Forms\Get $get) => Subdistrict::when($get('district_id'), fn ($q, $d) => $q->where('district_id', $d))->orderBy('name')->pluck('name', 'id'))
                        ->searchable(),
                    Forms\Components\TextInput::make('postal_code')->label('Kode Pos'),
                    Forms\Components\Textarea::make('address')->label('Alamat Lengkap')->columnSpanFull(),
                    Forms\Components\TextInput::make('phone_mobile')->label('No. HP / WhatsApp'),
                    Forms\Components\Toggle::make('phone_is_valid')->label('No. HP Valid'),
                    Forms\Components\Toggle::make('nik_is_valid')->label('NIK Valid 16 Digit'),
                    Forms\Components\Select::make('family_group_id')
                        ->label('Kelompok Keluarga / Pasangan')
                        ->options(fn () => FamilyGroup::orderBy('name')->pluck('name', 'id'))
                        ->searchable(),
                    Forms\Components\Select::make('family_role')
                        ->label('Peran Keluarga')
                        ->options([
                            'KEPALA_KELUARGA' => 'Kepala Keluarga',
                            'PASANGAN' => 'Suami / Istri',
                            'ANAK' => 'Anak',
                            'ORANGTUA' => 'Orangtua / Lansia',
                            'LAINNYA' => 'Lainnya',
                        ]),
                    Forms\Components\DatePicker::make('registered_at')->label('Tanggal Daftar'),
                ]),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Data Jamaah (Profil 360°)')
                ->columns(4)
                ->schema([
                    Infolists\Components\TextEntry::make('no_porsi')->label('No. Porsi')->badge()->color('primary')->copyable(),
                    Infolists\Components\TextEntry::make('full_name')->label('Nama Lengkap')->weight('bold'),
                    Infolists\Components\TextEntry::make('father_name')->label('Nama Ayah')->placeholder('-'),
                    Infolists\Components\TextEntry::make('nik')
                        ->label('NIK')
                        ->formatStateUsing(fn (Pilgrim $r) => auth()->user()?->canManageOperations() ? ($r->nik ?? '-') : ($r->masked_nik ?? '-')),
                    Infolists\Components\TextEntry::make('gender')->label('JK')->badge(),
                    Infolists\Components\TextEntry::make('birth_date')->label('Tgl. Lahir')->date('d/m/Y'),
                    Infolists\Components\TextEntry::make('age')->label('Usia')->suffix(' Tahun'),
                    Infolists\Components\TextEntry::make('phone_mobile')->label('No. HP / WA')->placeholder('-'),
                    Infolists\Components\TextEntry::make('district.name')->label('Kecamatan')->placeholder('-'),
                    Infolists\Components\TextEntry::make('subdistrict.name')->label('Kelurahan')->placeholder('-'),
                    Infolists\Components\TextEntry::make('familyGroup.name')->label('Kelompok Keluarga')->badge()->color('info')->placeholder('Mandiri'),
                    Infolists\Components\TextEntry::make('registered_at')->label('Tgl. Daftar')->date('d/m/Y'),
                    Infolists\Components\TextEntry::make('address')->label('Alamat')->columnSpanFull(),
                ]),

            Infolists\Components\Section::make('Timeline Kesiapan Lintas Musim')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('enrollments')
                        ->label('')
                        ->columns(7)
                        ->schema([
                            Infolists\Components\TextEntry::make('hajjSeason.name')->label('Musim')->weight('bold'),
                            Infolists\Components\TextEntry::make('repayment_stage')
                                ->label('Tahap')
                                ->badge()
                                ->formatStateUsing(fn (?string $state) => $state === 'TAHAP_2' ? 'Tahap II' : 'Tahap I'),
                            Infolists\Components\TextEntry::make('departure_status')->label('Konfirmasi')->badge(),
                            Infolists\Components\TextEntry::make('healthRecord.istithaah_status')->label('Istithaah')->badge()->placeholder('BELUM_PERIKSA'),
                            Infolists\Components\TextEntry::make('payment.payment_status')->label('Pelunasan')->badge()->placeholder('BELUM_LUNAS'),
                            Infolists\Components\TextEntry::make('document.verification_status')->label('Paspor/Visa')->badge()->placeholder('BELUM_PASPOR'),
                            Infolists\Components\TextEntry::make('kloter')->label('Kloter')->placeholder('Belum'),
                        ]),
                ]),

            Infolists\Components\Section::make('Riwayat Layanan Haji — Penggabungan Mahram & Pendampingan')
                ->collapsible()
                ->schema([
                    Infolists\Components\RepeatableEntry::make('mahramMergersAsPrimary')
                        ->label('Sebagai Porsi Awal (Yang Didampingi / Digabungi)')
                        ->columns(5)
                        ->schema([
                            Infolists\Components\TextEntry::make('merged_no_porsi')->label('No. Porsi Gabung')->copyable(),
                            Infolists\Components\TextEntry::make('merged_name')->label('Nama Porsi Gabung')->weight('bold'),
                            Infolists\Components\TextEntry::make('merger_type')->label('Jenis')->badge()->color('info'),
                            Infolists\Components\TextEntry::make('letter_no')->label('No. Surat')->placeholder('-'),
                            Infolists\Components\TextEntry::make('status')->label('Status')->badge(),
                        ])
                        ->placeholder('Tidak ada usulan sebagai Porsi Awal.'),
                    Infolists\Components\RepeatableEntry::make('mahramMergersAsMerged')
                        ->label('Sebagai Porsi Gabung / Pendamping (Tahap II)')
                        ->columns(5)
                        ->schema([
                            Infolists\Components\TextEntry::make('primary_no_porsi')->label('No. Porsi Awal')->copyable(),
                            Infolists\Components\TextEntry::make('primary_name')->label('Nama Porsi Awal')->weight('bold'),
                            Infolists\Components\TextEntry::make('merger_type')->label('Jenis')->badge()->color('warning'),
                            Infolists\Components\TextEntry::make('letter_no')->label('No. Surat')->placeholder('-'),
                            Infolists\Components\TextEntry::make('status')->label('Status')->badge(),
                        ])
                        ->placeholder('Tidak ada usulan sebagai Porsi Gabung/Pendamping.'),
                ]),

            Infolists\Components\Section::make('Riwayat Layanan Haji — Mutasi & Pindah Domisili')
                ->collapsible()
                ->schema([
                    Infolists\Components\RepeatableEntry::make('mutations')
                        ->label('')
                        ->columns(6)
                        ->schema([
                            Infolists\Components\TextEntry::make('direction')
                                ->label('Arah')
                                ->badge()
                                ->formatStateUsing(fn (?string $state) => $state === 'MASUK' ? 'Mutasi Masuk' : 'Mutasi Keluar')
                                ->color(fn (?string $state) => $state === 'MASUK' ? 'success' : 'warning'),
                            Infolists\Components\TextEntry::make('origin_city')->label('Kota Asal'),
                            Infolists\Components\TextEntry::make('destination_city')->label('Kota Tujuan'),
                            Infolists\Components\TextEntry::make('reason')->label('Alasan'),
                            Infolists\Components\TextEntry::make('letter_no')->label('No. Surat')->placeholder('-'),
                            Infolists\Components\TextEntry::make('status')->label('Status')->badge(),
                        ])
                        ->placeholder('Tidak ada riwayat mutasi.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->columns([
                Tables\Columns\TextColumn::make('no_porsi')->label('No. Porsi')->searchable()->sortable()->copyable(),
                Tables\Columns\TextColumn::make('full_name')->label('Nama Jamaah')->searchable()->sortable()->weight('bold')
                    ->description(fn (Pilgrim $record) => $record->father_name ? "Bin/Binti {$record->father_name}" : null),
                Tables\Columns\TextColumn::make('latest_quota_category')
                    ->label('Kategori Kuota')
                    ->badge()
                    ->getStateUsing(fn (Pilgrim $record) => $record->enrollments->first()?->quota_category)
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'URUT_PORSI' => 'Urut Porsi',
                        'LANSIA' => 'P. Lansia',
                        'LUNAS_TUNDA' => 'Lunas Tunda',
                        'CADANGAN' => 'Cadangan',
                        'PENGGABUNGAN_MAHRAM' => 'Gabung Mahram',
                        'PENDAMPING_LANSIA' => 'Pendamping Lansia',
                        default => $state ?: '-',
                    })
                    ->color(fn (?string $state) => match ($state) {
                        'URUT_PORSI' => 'primary',
                        'LANSIA' => 'warning',
                        'LUNAS_TUNDA' => 'info',
                        'CADANGAN' => 'gray',
                        'PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('district.name')->label('Kecamatan')->sortable(),
                Tables\Columns\TextColumn::make('subdistrict.name')->label('Kelurahan')->searchable(),
                Tables\Columns\TextColumn::make('familyGroup.name')->label('Keluarga')->badge()->color('info')->placeholder('-'),
                Tables\Columns\TextColumn::make('files_count')->counts('files')->label('Berkas')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('delegations_count')->counts('delegations')->label('Pelimpahan')->badge()->color('warning'),
                Tables\Columns\IconColumn::make('nik_is_valid')->label('NIK')->boolean(),
                Tables\Columns\IconColumn::make('phone_is_valid')->label('WA')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('quota_category')
                    ->label('Kategori Kuota')
                    ->options([
                        'URUT_PORSI' => 'Urut Porsi',
                        'LANSIA' => 'Prioritas Lansia (P.Lansia)',
                        'LUNAS_TUNDA' => 'Lunas Tunda',
                        'CADANGAN' => 'Cadangan',
                        'PENGGABUNGAN_MAHRAM' => 'Penggabungan Mahram',
                        'PENDAMPING_LANSIA' => 'Pendamping Lansia',
                    ])
                    ->multiple()
                    ->query(function (Builder $query, array $data): Builder {
                        $values = array_values(array_filter($data['values'] ?? [], fn ($v) => filled($v)));

                        return $values !== []
                            ? $query->whereHas('enrollments', fn (Builder $q) => $q->whereIn('quota_category', $values))
                            : $query;
                    }),
                Tables\Filters\SelectFilter::make('district_id')
                    ->label('Kecamatan')
                    ->options(fn () => District::orderBy('name')->pluck('name', 'id'))
                    ->multiple()
                    ->searchable(),
                Tables\Filters\SelectFilter::make('kbihu')
                    ->label('KBIHU')
                    ->options(fn () => Kbihu::orderBy('name')->pluck('name', 'id'))
                    ->multiple()
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $values = array_values(array_filter($data['values'] ?? [], fn ($v) => filled($v)));

                        return $values !== []
                            ? $query->whereHas('enrollments', fn (Builder $q) => $q->whereIn('kbihu_id', $values))
                            : $query;
                    }),
                Tables\Filters\SelectFilter::make('is_eligible_repayment')
                    ->label('Status Berhak Lunas')
                    ->options([
                        '1' => 'Berhak Lunas',
                        '0' => 'Tidak Masuk Berhak Lunas',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;
                        if ($val === '1') {
                            return $query->whereHas('enrollments', fn (Builder $q) => $q->where('is_eligible_repayment', true));
                        }
                        if ($val === '0') {
                            return $query->whereHas('enrollments', fn (Builder $q) => $q->where('is_eligible_repayment', false));
                        }

                        return $query;
                    }),
                Tables\Filters\TernaryFilter::make('nik_is_valid')->label('Validitas NIK'),
                Tables\Filters\TernaryFilter::make('phone_is_valid')->label('Validitas HP/WA'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Profil 360°'),
                Tables\Actions\EditAction::make(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export_filtered_xlsx')
                    ->label('Ekspor Excel (.xlsx)')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function ($livewire) {
                        $records = $livewire->getTableQueryForExport()
                            ->with([
                                'district',
                                'subdistrict',
                                'familyGroup',
                                'enrollments' => fn ($q) => $q->with('kbihu')->latest('id'),
                            ])
                            ->get();

                        $suffix = match ($livewire->activeTab ?? null) {
                            'urut_porsi_lansia' => 'urut-porsi-plansia',
                            'cadangan' => 'cadangan',
                            'penggabungan_pendampingan' => 'penggabungan-pendampingan',
                            'mutasi_keluar' => 'mutasi-keluar',
                            'mutasi_masuk' => 'mutasi-masuk',
                            default => 'semua',
                        };

                        $filename = "data-jamaah-{$suffix}-" . now()->format('Ymd-His') . '.xlsx';

                        return Excel::download(
                            new PilgrimDirectoryExport($records, auth()->user()?->canManageOperations() ?? false),
                            $filename
                        );
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            FilesRelationManager::class,
            DelegationsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPilgrims::route('/'),
            'create' => Pages\CreatePilgrim::route('/create'),
            'view' => Pages\ViewPilgrim::route('/{record}'),
            'edit' => Pages\EditPilgrim::route('/{record}/edit'),
        ];
    }
}
