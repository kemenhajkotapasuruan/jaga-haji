<?php

namespace App\Filament\Resources;

use App\Exports\PilgrimReadinessExport;
use App\Filament\Resources\PilgrimEnrollmentResource\Pages;
use App\Models\BankBranch;
use App\Models\DelayReason;
use App\Models\District;
use App\Models\HajjSeason;
use App\Models\Kbihu;
use App\Models\OperationalTag;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimPayment;
use App\Services\Mitigation\MitigationEngineService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Maatwebsite\Excel\Facades\Excel;

class PilgrimEnrollmentResource extends Resource
{
    protected static ?string $model = PilgrimEnrollment::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Monitoring & Mitigasi';

    protected static ?string $navigationLabel = 'Monitoring Jamaah';

    protected static ?string $modelLabel = 'Jamaah Haji';

    protected static ?string $pluralModelLabel = 'Monitoring Jamaah Haji';

    protected static ?int $navigationSort = 1;

    public static function applySubmenuScope(Builder $query, string $scope, ?int $activeSeasonId = null): Builder
    {
        $seasonId = $activeSeasonId ?? HajjSeason::active()?->id;

        if ($seasonId && in_array($scope, ['urut_porsi_lansia', 'cadangan', 'penggabungan_pendampingan', 'mutasi_keluar', 'mutasi_masuk'], true)) {
            $query->where('hajj_season_id', $seasonId);
        }

        return match ($scope) {
            'urut_porsi_lansia' => $query
                ->whereIn('quota_category', ['URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA'])
                ->where(function (Builder $s) {
                    $s->whereNull('stage2_reason')
                        ->orWhereNotIn('stage2_reason', ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA']);
                })
                ->notMutatedOut(),

            'cadangan' => $query
                ->where('quota_category', 'CADANGAN')
                ->where(function (Builder $s) {
                    $s->whereNull('stage2_reason')
                        ->orWhereNotIn('stage2_reason', ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA']);
                })
                ->notMutatedOut(),

            'penggabungan_pendampingan' => $query
                ->where(function (Builder $sub) {
                    $sub->whereIn('quota_category', ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'])
                        ->orWhereIn('stage2_reason', ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA']);
                })
                ->notMutatedOut(),

            'mutasi_keluar' => $query->where(function (Builder $sub) {
                $sub->where('departure_status', 'MUTASI_KELUAR')
                    ->orWhereIn('mutation_status', ['MUTASI_KELUAR_PROSES', 'MUTASI_KELUAR_SELESAI']);
            }),

            'mutasi_masuk' => $query->whereIn('mutation_status', ['MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI']),

            default => $query,
        };
    }

    protected static array $submenuCountsCache = [];

    /**
     * Hitung seluruh badge submenu Monitoring Jamaah dalam 1 query agregat (di-memoize per request).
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

        $query = PilgrimEnrollment::query()
            ->forUser($user)
            ->where('is_eligible_repayment', true);

        $seasonCond = $seasonId ? 'hajj_season_id = ' . (int) $seasonId . ' AND ' : '';
        $notMutatedOut = "((mutation_status IS NULL OR mutation_status != 'MUTASI_KELUAR_SELESAI') AND (departure_status != 'MUTASI_KELUAR' OR mutation_status = 'MUTASI_KELUAR_PROSES'))";
        $row = $query->selectRaw("
            COUNT(*) AS total,
            SUM(CASE
                WHEN {$seasonCond}quota_category IN ('URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA')
                 AND (stage2_reason IS NULL OR stage2_reason NOT IN ('PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'))
                 AND {$notMutatedOut}
                THEN 1 ELSE 0 END) AS urut_porsi_lansia,
            SUM(CASE
                WHEN {$seasonCond}quota_category = 'CADANGAN'
                 AND (stage2_reason IS NULL OR stage2_reason NOT IN ('PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'))
                 AND {$notMutatedOut}
                THEN 1 ELSE 0 END) AS cadangan,
            SUM(CASE
                WHEN {$seasonCond}(quota_category IN ('PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA')
                      OR stage2_reason IN ('PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'))
                 AND {$notMutatedOut}
                THEN 1 ELSE 0 END) AS penggabungan_pendampingan,
            SUM(CASE
                WHEN {$seasonCond}(departure_status = 'MUTASI_KELUAR'
                      OR mutation_status IN ('MUTASI_KELUAR_PROSES', 'MUTASI_KELUAR_SELESAI'))
                THEN 1 ELSE 0 END) AS mutasi_keluar,
            SUM(CASE
                WHEN {$seasonCond}mutation_status IN ('MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI')
                THEN 1 ELSE 0 END) AS mutasi_masuk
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
        return auth()->user()?->canEditEnrollments() ?? false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->canManageOperations() ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['hajjSeason', 'pilgrim.district', 'pilgrim.subdistrict', 'kbihu', 'healthRecord', 'payment', 'document'])
            ->withCount('openMitigationCases')
            ->forUser(auth()->user());
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Tahapan Kesiapan Jamaah')
                ->columnSpanFull()
                ->tabs([
                    Forms\Components\Tabs\Tab::make('1. Kepesertaan & Konfirmasi')
                        ->icon('heroicon-o-clipboard-document-check')
                        ->columns(2)
                        ->schema([
                            Forms\Components\Select::make('hajj_season_id')
                                ->label('Musim Haji')
                                ->options(HajjSeason::orderByDesc('hijri_year')->pluck('name', 'id'))
                                ->default(fn () => HajjSeason::active()?->id)
                                ->required(),
                            Forms\Components\Select::make('pilgrim_id')
                                ->label('Jamaah (No. Porsi - Nama)')
                                ->relationship('pilgrim', 'full_name')
                                ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->no_porsi} — {$record->full_name}")
                                ->searchable(['no_porsi', 'full_name', 'nik'])
                                ->required(),
                            Forms\Components\Select::make('quota_category')
                                ->label('Kategori Kuota')
                                ->options([
                                    'URUT_PORSI' => 'Urut Porsi (Reguler — Tahap I)',
                                    'LANSIA' => 'Prioritas Lansia (Tahap I)',
                                    'LUNAS_TUNDA' => 'Lunas Tunda (Tahap I)',
                                    'CADANGAN' => 'Cadangan (Tahap II)',
                                    'PENGGABUNGAN_MAHRAM' => 'Penggabungan Mahram (Tahap II)',
                                    'PENDAMPING_LANSIA' => 'Pendamping Lansia (Tahap II)',
                                ])
                                ->live()
                                ->afterStateUpdated(function (?string $state, Forms\Set $set): void {
                                    if ($state === 'CADANGAN') {
                                        $set('has_manasik_book', false);
                                    }
                                })
                                ->helperText(fn (Forms\Get $get) => $get('quota_category') === 'CADANGAN'
                                    ? 'Ketentuan Cadangan: Tidak berwenang mengajukan penggabungan, pendampingan, mutasi, maupun manasik reguler; siap ditempatkan di kloter manapun.'
                                    : null)
                                ->required(),
                            Forms\Components\Select::make('repayment_stage')
                                ->label('Tahap Pelunasan')
                                ->options(function () {
                                    $season = HajjSeason::active();

                                    return [
                                        'TAHAP_1' => 'Tahap I (' . ($season ? $season->stage1PeriodLabel() : 'Sesuai SE Musim') . ')',
                                        'TAHAP_2' => 'Tahap II (' . ($season ? $season->stage2PeriodLabel() : 'Sesuai SE Musim') . ')',
                                    ];
                                })
                                ->default('TAHAP_1')
                                ->required()
                                ->live(),
                            Forms\Components\Select::make('stage2_reason')
                                ->label('Alasan Kesempatan Tahap II')
                                ->options([
                                    'CADANGAN' => 'Jamaah Cadangan',
                                    'PENGGABUNGAN_MAHRAM' => 'Penggabungan Mahram',
                                    'PENDAMPING_LANSIA' => 'Pendamping Lansia',
                                    'GAGAL_SISTEM' => 'Gagal Sistem (Tahap I)',
                                    'PROSES_MCU' => 'Proses MCU / Istithaah (Tahap I)',
                                ])
                                ->visible(fn (Forms\Get $get) => $get('repayment_stage') === 'TAHAP_2'),
                            Forms\Components\Toggle::make('is_eligible_repayment')
                                ->label('Masuk Daftar Berhak Lunas (SISKOHAT)')
                                ->default(true)
                                ->helperText('Nonaktifkan jika jamaah tidak masuk daftar Berhak Lunas pada musim ini (data tetap tersimpan di Data Jamaah).'),
                            Forms\Components\Toggle::make('is_system_failure')
                                ->label('Gagal Sistem Tahap I (Diberi Kesempatan Tahap II)')
                                ->disabled(fn (?PilgrimEnrollment $record) => ! (($record?->hajjSeason ?? HajjSeason::active())?->isSystemFailureProposalOpen() ?? true))
                                ->helperText(function (?PilgrimEnrollment $record): ?string {
                                    $season = $record?->hajjSeason ?? HajjSeason::active();
                                    if ($season && ! $season->isSystemFailureProposalOpen()) {
                                        $limit = HajjSeason::formatDateShort($season->systemFailureDeadline());

                                        return "Fitur usulan Gagal Sistem dinonaktifkan karena sudah melewati jadwal batas entri ({$limit}).";
                                    }

                                    return null;
                                })
                                ->live(),
                            Forms\Components\TextInput::make('system_failure_note')
                                ->label('Keterangan Gagal Sistem')
                                ->disabled(fn (?PilgrimEnrollment $record) => ! (($record?->hajjSeason ?? HajjSeason::active())?->isSystemFailureProposalOpen() ?? true))
                                ->visible(fn (Forms\Get $get) => (bool) $get('is_system_failure')),
                            Forms\Components\Select::make('kbihu_id')
                                ->label('KBIHU')
                                ->options(Kbihu::orderBy('name')->pluck('name', 'id'))
                                ->searchable(),
                            Forms\Components\Select::make('departure_status')
                                ->label('Status Keberangkatan')
                                ->options([
                                    'BELUM_KONFIRMASI' => 'Belum Konfirmasi',
                                    'BERANGKAT' => 'Berangkat',
                                    'TUNDA' => 'Tunda',
                                    'BATAL' => 'Batal',
                                    'WAFAT' => 'Wafat',
                                    'MUTASI_KELUAR' => 'Mutasi Keluar',
                                ])
                                ->required()
                                ->live(),
                            Forms\Components\Select::make('delay_reason_id')
                                ->label('Kategori Alasan Tunda')
                                ->options(DelayReason::pluck('name', 'id'))
                                ->visible(fn (Forms\Get $get) => in_array($get('departure_status'), ['TUNDA', 'BATAL', 'WAFAT'], true)),
                            Forms\Components\Textarea::make('delay_reason_note')
                                ->label('Catatan Alasan Tunda / Lapangan')
                                ->columnSpanFull()
                                ->visible(fn (Forms\Get $get) => in_array($get('departure_status'), ['TUNDA', 'BATAL', 'WAFAT'], true)),
                            Forms\Components\Select::make('bank_branch_id')
                                ->label('Cabang BPS-BPIH')
                                ->options(fn () => BankBranch::with('bank')->get()->mapWithKeys(fn ($b) => [$b->id => "{$b->bank?->name} - {$b->branch_name} ({$b->user_code})"]))
                                ->searchable(),
                            Forms\Components\TextInput::make('bank_account_no')
                                ->label('No. Rekening BPS'),
                            Forms\Components\TextInput::make('kloter')
                                ->label('Kloter')
                                ->helperText(fn (Forms\Get $get) => $get('quota_category') === 'CADANGAN'
                                    ? 'Jamaah Cadangan siap ditempatkan di kloter manapun sesuai ketersediaan kursi.'
                                    : null),
                            Forms\Components\TextInput::make('rombongan')->label('Rombongan'),
                            Forms\Components\TextInput::make('regu')->label('Regu'),
                            Forms\Components\TextInput::make('suitcase_status')->label('Status Koper'),
                            Forms\Components\Select::make('operationalTags')
                                ->label('Tag Operasional')
                                ->relationship('operationalTags', 'name')
                                ->multiple()
                                ->preload()
                                ->columnSpanFull(),
                            Forms\Components\Toggle::make('has_suitcase')->label('Koper Diterima'),
                            Forms\Components\Toggle::make('has_uniform')->label('Seragam Diterima'),
                            Forms\Components\Toggle::make('has_bracelet')->label('Gelang Identitas'),
                            Forms\Components\Toggle::make('has_manasik_book')
                                ->label('Buku Manasik')
                                ->disabled(fn (Forms\Get $get) => $get('quota_category') === 'CADANGAN')
                                ->dehydrateStateUsing(fn ($state, Forms\Get $get) => $get('quota_category') === 'CADANGAN' ? false : (bool) $state)
                                ->helperText(fn (Forms\Get $get) => $get('quota_category') === 'CADANGAN' ? 'Tidak berlaku bagi Jamaah Cadangan.' : null),
                        ]),

                    Forms\Components\Tabs\Tab::make('2. Istithaah Kesehatan')
                        ->icon('heroicon-o-heart')
                        ->schema([
                            Forms\Components\Group::make()
                                ->relationship('healthRecord')
                                ->columns(2)
                                ->schema([
                                    Forms\Components\Select::make('istithaah_status')
                                        ->label('Status Istithaah (Siskohatkes)')
                                        ->options([
                                            'BELUM_PERIKSA' => 'Belum Pemeriksaan',
                                            'MEMENUHI' => 'Memenuhi Syarat Istithaah',
                                            'MEMENUHI_DENGAN_PENDAMPINGAN' => 'Memenuhi Syarat Dengan Pendampingan',
                                            'TIDAK_MEMENUHI' => 'Tidak Memenuhi Syarat Istithaah',
                                        ])
                                        ->default('BELUM_PERIKSA')
                                        ->required(),
                                    Forms\Components\Toggle::make('needs_companion')
                                        ->label('Membutuhkan Pendamping / Kursi Roda'),
                                    Forms\Components\Textarea::make('medical_notes')
                                        ->label('Catatan Kesehatan / Pendampingan')
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Forms\Components\Tabs\Tab::make('3. Pelunasan BPIH & DAM')
                        ->icon('heroicon-o-banknotes')
                        ->schema([
                            Forms\Components\Group::make()
                                ->relationship('payment')
                                ->columns(2)
                                ->schema([
                                    Forms\Components\Select::make('payment_status')
                                        ->label('Status Pelunasan')
                                        ->options([
                                            'BELUM_LUNAS' => 'Belum Lunas',
                                            'LUNAS' => 'Lunas',
                                        ])
                                        ->default('BELUM_LUNAS')
                                        ->required(),
                                    Forms\Components\DatePicker::make('paid_at')
                                        ->label('Tanggal Lunas'),
                                    Forms\Components\TextInput::make('initial_deposit')
                                        ->label('Setoran Awal (Rp)')
                                        ->numeric()
                                        ->default(25000000),
                                    Forms\Components\TextInput::make('bpih_cost')
                                        ->label('Biaya BPIH (Rp)')
                                        ->numeric(),
                                    Forms\Components\TextInput::make('repayment_amount')
                                        ->label('Jumlah Pelunasan (Rp)')
                                        ->numeric(),
                                    Forms\Components\TextInput::make('benefit_value')
                                        ->label('Nilai Manfaat (Rp)')
                                        ->numeric(),
                                    Forms\Components\TextInput::make('delayed_paid_year')
                                        ->label('Keterangan Lunas Tunda (Tahun Hijriah)'),
                                    Forms\Components\Fieldset::make('Pembayaran DAM (SISKOHAT)')
                                        ->columns(2)
                                        ->columnSpanFull()
                                        ->schema([
                                            Forms\Components\Select::make('dam_status')
                                                ->label('Status Konfirmasi / Pembayaran DAM')
                                                ->options([
                                                    'BELUM' => 'Belum Tercatat DAM',
                                                    'SUDAH' => 'Sudah Bayar / Konfirmasi DAM',
                                                ])
                                                ->default('BELUM'),
                                            Forms\Components\DatePicker::make('dam_paid_at')
                                                ->label('Tanggal Setor / Konfirmasi DAM'),
                                            Forms\Components\TextInput::make('dam_type')
                                                ->label('Tipe / Pilihan / Lembaga DAM')
                                                ->datalist(PilgrimPayment::damTypeSuggestions())
                                                ->placeholder('Misal: LUAR NEGERI / BAZNAS / LAZISMU / PUASA / HAJI IFRAD')
                                                ->helperText('Pilihan SISKOHAT mencakup Luar Negeri, Dalam Negeri (BAZNAS/LAZ), PUASA, dan HAJI IFRAD.'),
                                            Forms\Components\TextInput::make('dam_confirm_code')
                                                ->label('Kode Konfirmasi DAM'),
                                            Forms\Components\TextInput::make('dam_bank_name')
                                                ->label('Bank Setoran DAM'),
                                            Forms\Components\TextInput::make('dam_depositor_name')
                                                ->label('Nama Penyetor DAM'),
                                            Forms\Components\DatePicker::make('dam_handed_to_laz_at')
                                                ->label('Tgl. Serah DAM ke LAZ'),
                                            Forms\Components\DatePicker::make('dam_distributed_by_laz_at')
                                                ->label('Tgl. Penyaluran oleh LAZ'),
                                            Forms\Components\TextInput::make('dam_receipt_no')
                                                ->label('No. Tanda Terima DAM'),
                                            Forms\Components\TextInput::make('dam_reference_note')
                                                ->label('Keterangan / Ref. Bank DAM'),
                                        ]),
                                ]),
                        ]),

                    Forms\Components\Tabs\Tab::make('4. Paspor, BioVisa & Verifikasi')
                        ->icon('heroicon-o-identification')
                        ->schema([
                            Forms\Components\Group::make()
                                ->relationship('document')
                                ->columns(2)
                                ->schema([
                                    Forms\Components\Select::make('passport_status')
                                        ->label('Status Paspor')
                                        ->options(['BELUM' => 'Belum', 'SUDAH' => 'Sudah'])
                                        ->default('BELUM'),
                                    Forms\Components\TextInput::make('passport_no')
                                        ->label('Nomor Paspor'),
                                    Forms\Components\DatePicker::make('passport_expired_at')
                                        ->label('Tanggal Paspor Expired'),
                                    Forms\Components\DatePicker::make('passport_collected_at')
                                        ->label('Tanggal Pengumpulan Paspor'),
                                    Forms\Components\Select::make('biovisa_status')
                                        ->label('Status BioVisa')
                                        ->options(['BELUM' => 'Belum', 'SUDAH' => 'Sudah'])
                                        ->default('BELUM'),
                                    Forms\Components\TextInput::make('biovisa_no')
                                        ->label('Nomor BioVisa'),
                                    Forms\Components\Select::make('verification_status')
                                        ->label('Status Verifikasi Dokumen')
                                        ->options([
                                            'BELUM_PASPOR' => 'Belum Paspor',
                                            'MENUNGGU' => 'Menunggu Verifikasi',
                                            'TERIMA' => 'Terima',
                                            'DIPERBAIKI' => 'Diperbaiki',
                                            'TOLAK' => 'Tolak',
                                        ])
                                        ->default('BELUM_PASPOR'),
                                    Forms\Components\DatePicker::make('verified_at')
                                        ->label('Tanggal Verifikasi'),
                                    Forms\Components\TextInput::make('verified_by_name')
                                        ->label('Petugas Verifikasi'),
                                    Forms\Components\TextInput::make('doc_upload_note')
                                        ->label('Catatan Anomali Dokumen (misal: BEDA TGL LAHIR)'),
                                    Forms\Components\Textarea::make('verification_note')
                                        ->label('Keterangan Verifikator (Alasan Tolak / Perbaikan)')
                                        ->columnSpanFull(),
                                    Forms\Components\Toggle::make('has_endorsement')->label('Endorsement'),
                                    Forms\Components\Toggle::make('has_photo')->label('Foto Sesuai'),
                                    Forms\Components\Toggle::make('has_vaccine_meningitis')->label('Vaksin Meningitis'),
                                    Forms\Components\Toggle::make('has_supporting_doc')->label('Dokumen Pendukung / Suket'),
                                ]),
                        ]),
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
                Tables\Columns\TextColumn::make('pilgrim.no_porsi')
                    ->label('No. Porsi')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('pilgrim.full_name')
                    ->label('Nama Jamaah')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (PilgrimEnrollment $r) => ($r->pilgrim?->district?->name ?? '-') . ' • ' . ($r->pilgrim?->subdistrict?->name ?? '-')),
                Tables\Columns\TextColumn::make('quota_category')
                    ->label('Kategori & Tahap')
                    ->badge()
                    ->description(fn (PilgrimEnrollment $r) => ($r->repayment_stage === 'TAHAP_2' ? 'Tahap II' : 'Tahap I')
                        . ($r->is_system_failure ? ' • Gagal Sistem' : ($r->stage2_reason === 'PROSES_MCU' ? ' • Proses MCU' : '')))
                    ->color(fn (string $state) => match ($state) {
                        'LANSIA' => 'warning',
                        'LUNAS_TUNDA' => 'info',
                        'CADANGAN' => 'gray',
                        'PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA' => 'info',
                        default => 'primary',
                    }),
                Tables\Columns\TextColumn::make('kbihu.name')
                    ->label('KBIHU')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('departure_status')
                    ->label('Konfirmasi')
                    ->badge()
                    ->description(fn (PilgrimEnrollment $r) => $r->mutation_status !== 'NONE' ? str_replace('_', ' ', $r->mutation_status) : null)
                    ->color(fn (string $state) => match ($state) {
                        'BERANGKAT' => 'success',
                        'TUNDA' => 'warning',
                        'BATAL', 'WAFAT' => 'danger',
                        'MUTASI_KELUAR' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('healthRecord.istithaah_status')
                    ->label('Istithaah')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'MEMENUHI' => 'Memenuhi',
                        'MEMENUHI_DENGAN_PENDAMPINGAN' => 'Pendampingan',
                        'TIDAK_MEMENUHI' => 'Tidak Memenuhi',
                        default => 'Belum Periksa',
                    })
                    ->color(fn (?string $state) => match ($state) {
                        'MEMENUHI' => 'success',
                        'MEMENUHI_DENGAN_PENDAMPINGAN' => 'info',
                        'TIDAK_MEMENUHI' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('payment.payment_status')
                    ->label('Pelunasan')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state === 'LUNAS' ? 'Lunas' : 'Belum Lunas')
                    ->color(fn (?string $state) => $state === 'LUNAS' ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('payment.dam_status')
                    ->label('DAM')
                    ->badge()
                    ->default('BELUM')
                    ->formatStateUsing(function (?string $state, PilgrimEnrollment $record): string {
                        if ($state !== 'SUDAH') {
                            return 'Belum';
                        }

                        return match (PilgrimPayment::classifyDamType($record->payment?->dam_type)) {
                            PilgrimPayment::DAM_CATEGORY_PUASA => 'Puasa',
                            PilgrimPayment::DAM_CATEGORY_HAJI_IFRAD => 'Haji Ifrad',
                            default => 'Sudah DAM',
                        };
                    })
                    ->color(function (?string $state, PilgrimEnrollment $record): string {
                        if ($state !== 'SUDAH') {
                            return 'gray';
                        }

                        return match (PilgrimPayment::classifyDamType($record->payment?->dam_type)) {
                            PilgrimPayment::DAM_CATEGORY_PUASA => 'info',
                            PilgrimPayment::DAM_CATEGORY_HAJI_IFRAD => 'primary',
                            default => 'success',
                        };
                    })
                    ->description(function (PilgrimEnrollment $r): ?string {
                        if ($r->payment?->dam_status !== 'SUDAH') {
                            return null;
                        }
                        $category = PilgrimPayment::classifyDamType($r->payment?->dam_type);
                        if (in_array($category, [PilgrimPayment::DAM_CATEGORY_PUASA, PilgrimPayment::DAM_CATEGORY_HAJI_IFRAD], true)) {
                            return $r->payment?->dam_paid_at?->format('d/m/Y')
                                ?? ($category === PilgrimPayment::DAM_CATEGORY_PUASA ? 'Pengganti DAM' : 'Bebas DAM');
                        }
                        $short = PilgrimPayment::shortDamType($r->payment?->dam_type);

                        return $short !== '' ? $short : $r->payment?->dam_paid_at?->format('d/m/Y');
                    })
                    ->toggleable(),
                Tables\Columns\TextColumn::make('document.verification_status')
                    ->label('Paspor & Visa')
                    ->badge()
                    ->color(fn (?string $state) => match ($state) {
                        'TERIMA' => 'success',
                        'DIPERBAIKI' => 'warning',
                        'TOLAK' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('operationalTags.name')
                    ->label('Tag')
                    ->badge()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('open_mitigation_cases_count')
                    ->label('Risiko')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'danger' : 'success')
                    ->formatStateUsing(fn (int $state) => $state > 0 ? "{$state} Kasus" : 'Aman'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('hajj_season_id')
                    ->label('Musim Haji')
                    ->options(fn () => HajjSeason::orderByDesc('hijri_year')->pluck('name', 'id'))
                    ->default(fn () => HajjSeason::active()?->id),
                Tables\Filters\SelectFilter::make('is_eligible_repayment')
                    ->label('Status Berhak Lunas')
                    ->options([
                        '1' => 'Berhak Lunas Saja',
                        '0' => 'Tidak Masuk Berhak Lunas',
                    ])
                    ->default('1')
                    ->placeholder('Semua (Berhak & Tidak Berhak)')
                    ->query(function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;
                        if ($val === '1') {
                            return $query->where('pilgrim_enrollments.is_eligible_repayment', true);
                        }
                        if ($val === '0') {
                            return $query->where('pilgrim_enrollments.is_eligible_repayment', false);
                        }

                        return $query;
                    }),
                Tables\Filters\SelectFilter::make('district')
                    ->label('Kecamatan')
                    ->options(fn () => District::orderBy('name')->pluck('name', 'id'))
                    ->multiple()
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $values = array_values(array_filter($data['values'] ?? [], fn ($v) => filled($v)));

                        return $values !== []
                            ? $query->whereHas('pilgrim', fn (Builder $p) => $p->whereIn('district_id', $values))
                            : $query;
                    }),
                Tables\Filters\SelectFilter::make('kbihu_id')
                    ->label('KBIHU')
                    ->options(fn () => Kbihu::orderBy('name')->pluck('name', 'id'))
                    ->multiple()
                    ->searchable(),
                Tables\Filters\SelectFilter::make('quota_category')
                    ->label('Kategori Kuota')
                    ->options([
                        'URUT_PORSI' => 'Urut Porsi',
                        'LANSIA' => 'Prioritas Lansia',
                        'LUNAS_TUNDA' => 'Lunas Tunda',
                        'CADANGAN' => 'Cadangan',
                        'PENGGABUNGAN_MAHRAM' => 'Penggabungan Mahram',
                        'PENDAMPING_LANSIA' => 'Pendamping Lansia',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('repayment_stage')
                    ->label('Tahap Pelunasan')
                    ->options(function () {
                        $season = HajjSeason::active();

                        return [
                            'TAHAP_1' => 'Tahap I (' . ($season ? $season->stage1PeriodLabel() : 'Sesuai SE') . ')',
                            'TAHAP_2' => 'Tahap II (' . ($season ? $season->stage2PeriodLabel() : 'Cadangan/Gabung/Gagal Sistem') . ')',
                        ];
                    }),
                Tables\Filters\SelectFilter::make('stage2_reason')
                    ->label('Kategori Tahap II')
                    ->options([
                        'CADANGAN' => 'Cadangan',
                        'PENGGABUNGAN_MAHRAM' => 'Penggabungan Mahram',
                        'PENDAMPING_LANSIA' => 'Pendamping Lansia',
                        'GAGAL_SISTEM' => 'Gagal Sistem',
                        'PROSES_MCU' => 'Proses MCU (Tahap I)',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('mutation_status')
                    ->label('Status Mutasi')
                    ->options([
                        'MUTASI_KELUAR_PROSES' => 'Mutasi Keluar (Proses)',
                        'MUTASI_KELUAR_SELESAI' => 'Mutasi Keluar (Selesai)',
                        'MUTASI_MASUK_PROSES' => 'Mutasi Masuk (Proses)',
                        'MUTASI_MASUK_SELESAI' => 'Mutasi Masuk (Selesai)',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('departure_status')
                    ->label('Status Keberangkatan')
                    ->options([
                        'BERANGKAT' => 'Berangkat',
                        'TUNDA' => 'Tunda',
                        'BATAL' => 'Batal',
                        'WAFAT' => 'Wafat',
                        'MUTASI_KELUAR' => 'Mutasi Keluar',
                        'BELUM_KONFIRMASI' => 'Belum Konfirmasi',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('Status Pelunasan')
                    ->options([
                        'LUNAS' => 'Lunas',
                        'BELUM_LUNAS' => 'Belum Lunas',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if (blank($value)) {
                            return $query;
                        }
                        if ($value === 'BELUM_LUNAS') {
                            return $query->where(fn (Builder $sub) => $sub
                                ->whereDoesntHave('payment')
                                ->orWhereHas('payment', fn (Builder $p) => $p->where('payment_status', '!=', 'LUNAS'))
                            );
                        }

                        return $query->whereHas('payment', fn (Builder $p) => $p->where('payment_status', 'LUNAS'));
                    }),
                Tables\Filters\SelectFilter::make('dam_status')
                    ->label('Status DAM')
                    ->options([
                        'SUDAH' => 'Sudah Bayar / Konfirmasi DAM',
                        'BELUM' => 'Belum Tercatat DAM',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if (blank($value)) {
                            return $query;
                        }
                        if ($value === 'BELUM') {
                            return $query->where(fn (Builder $sub) => $sub
                                ->whereDoesntHave('payment')
                                ->orWhereHas('payment', fn (Builder $p) => $p->where('dam_status', '!=', 'SUDAH'))
                            );
                        }

                        return $query->whereHas('payment', fn (Builder $p) => $p->where('dam_status', 'SUDAH'));
                    }),
                Tables\Filters\SelectFilter::make('dam_category')
                    ->label('Kategori Pilihan DAM')
                    ->options(PilgrimPayment::damCategoryOptions())
                    ->multiple()
                    ->query(function (Builder $query, array $data): Builder {
                        $values = array_values(array_filter($data['values'] ?? [], fn ($v) => filled($v)));

                        return $values !== []
                            ? $query->whereHas('payment', fn (Builder $p) => PilgrimPayment::applyDamCategoriesFilter($p, $values))
                            : $query;
                    }),
                Tables\Filters\SelectFilter::make('dam_type')
                    ->label('Tipe / Lembaga DAM (Detail)')
                    ->options(fn () => PilgrimPayment::query()
                        ->whereNotNull('dam_type')
                        ->where('dam_type', '!=', '')
                        ->distinct()
                        ->orderBy('dam_type')
                        ->pluck('dam_type', 'dam_type')
                        ->all())
                    ->multiple()
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $values = array_values(array_filter($data['values'] ?? [], fn ($v) => filled($v)));

                        return $values !== []
                            ? $query->whereHas('payment', fn (Builder $p) => $p->whereIn('dam_type', $values))
                            : $query;
                    }),
                Tables\Filters\SelectFilter::make('istithaah')
                    ->label('Istithaah Kesehatan')
                    ->options([
                        'MEMENUHI' => 'Memenuhi Syarat',
                        'MEMENUHI_DENGAN_PENDAMPINGAN' => 'Dengan Pendampingan',
                        'TIDAK_MEMENUHI' => 'Tidak Memenuhi Syarat',
                        'BELUM_PERIKSA' => 'Belum Periksa',
                    ])
                    ->multiple()
                    ->query(function (Builder $query, array $data): Builder {
                        $values = array_values(array_filter($data['values'] ?? [], fn ($v) => filled($v)));
                        if ($values === []) {
                            return $query;
                        }
                        $includesBelum = in_array('BELUM_PERIKSA', $values, true);

                        return $query->where(function (Builder $sub) use ($values, $includesBelum) {
                            $sub->whereHas('healthRecord', fn (Builder $h) => $h->whereIn('istithaah_status', $values));
                            if ($includesBelum) {
                                $sub->orWhereDoesntHave('healthRecord');
                            }
                        });
                    }),
                Tables\Filters\SelectFilter::make('operationalTags')
                    ->label('Tag Operasional')
                    ->relationship('operationalTags', 'name')
                    ->multiple()
                    ->preload(),
                Tables\Filters\SelectFilter::make('verification')
                    ->label('Verifikasi Paspor/Visa')
                    ->options([
                        'TERIMA' => 'Terima',
                        'DIPERBAIKI' => 'Diperbaiki',
                        'TOLAK' => 'Tolak',
                        'BELUM_PASPOR' => 'Belum Paspor',
                    ])
                    ->multiple()
                    ->query(function (Builder $query, array $data): Builder {
                        $values = array_values(array_filter($data['values'] ?? [], fn ($v) => filled($v)));
                        if ($values === []) {
                            return $query;
                        }
                        $includesBelum = in_array('BELUM_PASPOR', $values, true);

                        return $query->where(function (Builder $sub) use ($values, $includesBelum) {
                            $sub->whereHas('document', fn (Builder $d) => $d->whereIn('verification_status', $values));
                            if ($includesBelum) {
                                $sub->orWhereDoesntHave('document');
                            }
                        });
                    }),
                Tables\Filters\SelectFilter::make('passport_collected')
                    ->label('Pengumpulan Paspor')
                    ->options([
                        'SUDAH' => 'Paspor Sudah Terkumpul',
                        'BELUM' => 'Paspor Belum Terkumpul',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if ($value === 'SUDAH') {
                            return $query->whereHas('document', fn (Builder $d) => $d
                                ->where('passport_status', 'SUDAH')
                                ->orWhereNotNull('passport_collected_at')
                            );
                        }
                        if ($value === 'BELUM') {
                            return $query->where(fn (Builder $sub) => $sub
                                ->whereDoesntHave('document')
                                ->orWhereHas('document', fn (Builder $d) => $d
                                    ->where('passport_status', '!=', 'SUDAH')
                                    ->whereNull('passport_collected_at')
                                )
                            );
                        }

                        return $query;
                    }),
                Tables\Filters\Filter::make('visa_complete')
                    ->label('Paspor & BioVisa Terima')
                    ->query(fn (Builder $query): Builder => $query->whereHas('document', fn (Builder $d) => $d
                        ->where('verification_status', 'TERIMA')
                        ->where('biovisa_status', 'SUDAH')
                    )),
                Tables\Filters\Filter::make('critical_mitigation')
                    ->label('Mitigasi Kritis & Tinggi Aktif')
                    ->query(fn (Builder $query): Builder => $query->whereHas('mitigationCases', fn (Builder $m) => $m
                        ->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH'])
                        ->whereIn('severity', ['CRITICAL', 'HIGH'])
                    )),
                Tables\Filters\Filter::make('exclude_mutasi_keluar')
                    ->label('Jamaah Aktif (Tanpa Mutasi Keluar)')
                    ->query(fn (Builder $query): Builder => $query->notMutatedOut()),
            ])
            ->actions([
                Tables\Actions\Action::make('view_360')
                    ->label('Profil 360°')
                    ->icon('heroicon-m-identification')
                    ->color('gray')
                    ->visible(fn (PilgrimEnrollment $r) => filled($r->pilgrim_id))
                    ->url(fn (PilgrimEnrollment $r) => PilgrimResource::getUrl('view', ['record' => $r->pilgrim_id])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('mark_system_failure')
                    ->label('Gagal Sistem → Thp II')
                    ->icon('heroicon-m-arrow-uturn-right')
                    ->color('info')
                    ->visible(fn (PilgrimEnrollment $r) => ($r->hajjSeason?->isSystemFailureProposalOpen() ?? true)
                        && $r->repayment_stage === 'TAHAP_1'
                        && ! $r->is_system_failure
                        && ! $r->isCadangan()
                        && $r->payment?->payment_status !== 'LUNAS'
                        && $r->mutation_status !== 'MUTASI_KELUAR_SELESAI'
                        && ($r->departure_status !== 'MUTASI_KELUAR' || $r->mutation_status === 'MUTASI_KELUAR_PROSES')
                        && (auth()->user()?->canManageOperations() ?? false))
                    ->form([
                        Forms\Components\Textarea::make('system_failure_note')
                            ->label('Keterangan Gagal Sistem (BPS / Siskohat)')
                            ->placeholder('Contoh: Gangguan koneksi BPS / gagal debit pada Tahap I')
                            ->required(),
                    ])
                    ->action(function (PilgrimEnrollment $record, array $data) {
                        $season = $record->hajjSeason ?? HajjSeason::active();
                        if ($season && ! $season->isSystemFailureProposalOpen()) {
                            $limit = HajjSeason::formatDateShort($season->systemFailureDeadline());
                            Notification::make()
                                ->title('Usulan Gagal Sistem Sudah Ditutup')
                                ->body("Fitur usulan Gagal Sistem dinonaktifkan karena sudah melewati batas jadwal ({$limit}).")
                                ->warning()
                                ->send();

                            return;
                        }

                        $record->update([
                            'repayment_stage' => 'TAHAP_2',
                            'stage2_reason' => 'GAGAL_SISTEM',
                            'is_system_failure' => true,
                            'system_failure_note' => $data['system_failure_note'],
                        ]);
                        app(MitigationEngineService::class)->evaluateEnrollment($record->fresh());
                        $stage2Range = $record->hajjSeason?->stage2PeriodLabel() ?? 'jadwal Pelunasan Tahap II';
                        Notification::make()
                            ->title('Dipindahkan ke Kesempatan Pelunasan Tahap II')
                            ->body("{$record->pilgrim->full_name} kini masuk daftar Pelunasan Tahap II (Gagal Sistem — jadwal {$stage2Range}).")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('evaluate_mitigation')
                    ->label('Cek Mitigasi')
                    ->icon('heroicon-m-shield-exclamation')
                    ->color('warning')
                    ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                    ->action(function (PilgrimEnrollment $record) {
                        $count = app(MitigationEngineService::class)->evaluateEnrollment($record);
                        Notification::make()
                            ->title('Evaluasi Mitigasi Selesai')
                            ->body("Terdeteksi {$count} kondisi risiko aktif untuk {$record->pilgrim->full_name}.")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulk_mark_eligible')
                        ->label('Tandai Berhak Lunas')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                        ->requiresConfirmation()
                        ->action(function (EloquentCollection $records) {
                            PilgrimEnrollment::whereIn('id', $records->pluck('id'))->update([
                                'is_eligible_repayment' => true,
                                'eligible_verified_at' => now(),
                            ]);
                            Notification::make()->title($records->count() . ' jamaah ditandai Berhak Lunas')->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('bulk_unmark_eligible')
                        ->label('Keluarkan dari Berhak Lunas')
                        ->icon('heroicon-o-minus-circle')
                        ->color('warning')
                        ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                        ->requiresConfirmation()
                        ->action(function (EloquentCollection $records) {
                            PilgrimEnrollment::whereIn('id', $records->pluck('id'))->update([
                                'is_eligible_repayment' => false,
                            ]);
                            Notification::make()->title($records->count() . ' jamaah dikeluarkan dari daftar Berhak Lunas (tetap tersimpan di Data Jamaah)')->warning()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('bulk_mark_system_failure')
                        ->label('Gagal Sistem → Tahap II (Kolektif)')
                        ->icon('heroicon-m-arrow-uturn-right')
                        ->color('info')
                        ->visible(fn () => (HajjSeason::active()?->isSystemFailureProposalOpen() ?? true)
                            && (auth()->user()?->canManageOperations() ?? false))
                        ->form([
                            Forms\Components\Textarea::make('system_failure_note')
                                ->label('Keterangan Gagal Sistem Kolektif (BPS / Siskohat)')
                                ->placeholder('Contoh: Gangguan koneksi BPS / gagal debit pada penutupan Tahap I')
                                ->required()
                                ->rows(3),
                            Forms\Components\Toggle::make('skip_paid')
                                ->label('Lewati jamaah yang sudah Lunas BPIH')
                                ->default(true),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records, array $data): void {
                            $engine = app(MitigationEngineService::class);
                            $skipPaid = (bool) ($data['skip_paid'] ?? true);
                            $moved = 0;
                            $skipped = 0;
                            $closedCount = 0;

                            $records->loadMissing(['payment', 'pilgrim', 'hajjSeason']);

                            foreach ($records as $record) {
                                if ($record->hajjSeason && ! $record->hajjSeason->isSystemFailureProposalOpen()) {
                                    $closedCount++;
                                    continue;
                                }

                                $isAlreadyStage2 = $record->repayment_stage === 'TAHAP_2' && $record->is_system_failure;
                                $isMutatedOut = $record->mutation_status === 'MUTASI_KELUAR_SELESAI'
                                    || ($record->departure_status === 'MUTASI_KELUAR' && $record->mutation_status !== 'MUTASI_KELUAR_PROSES');
                                $isPaid = $record->payment?->payment_status === 'LUNAS';

                                if ($isAlreadyStage2 || $record->isCadangan() || $isMutatedOut || ($skipPaid && $isPaid)) {
                                    $skipped++;
                                    continue;
                                }

                                $record->update([
                                    'repayment_stage' => 'TAHAP_2',
                                    'stage2_reason' => 'GAGAL_SISTEM',
                                    'is_system_failure' => true,
                                    'system_failure_note' => $data['system_failure_note'],
                                    'last_monitored_at' => now(),
                                ]);
                                $engine->evaluateEnrollment($record->fresh());
                                $moved++;
                            }

                            if ($closedCount > 0 && $moved === 0) {
                                Notification::make()
                                    ->title('Usulan Gagal Sistem Sudah Ditutup')
                                    ->body('Fitur usulan Gagal Sistem dinonaktifkan karena sudah melewati jadwal batas entri musim yang dipilih.')
                                    ->warning()
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->title("Pengajuan Kolektif Selesai ({$moved} Jamaah Dipindahkan)")
                                ->body($skipped > 0
                                    ? "{$moved} jamaah masuk Tahap II (Gagal Sistem), {$skipped} dilewati (sudah Lunas / Cadangan / Mutasi Keluar / sudah Tahap II)."
                                    : "Seluruh {$moved} jamaah terpilih masuk daftar Pelunasan Tahap II (Gagal Sistem).")
                                ->color($moved > 0 ? 'success' : 'warning')
                                ->send();
                        }),

                    Tables\Actions\BulkAction::make('bulk_revert_system_failure')
                        ->label('Batalkan Gagal Sistem → Kembali Tahap I')
                        ->icon('heroicon-m-arrow-uturn-left')
                        ->color('gray')
                        ->visible(fn () => (HajjSeason::active()?->isSystemFailureProposalOpen() ?? true)
                            && (auth()->user()?->canManageOperations() ?? false))
                        ->requiresConfirmation()
                        ->modalDescription('Hanya jamaah berstatus Gagal Sistem (Tahap II) yang akan dikembalikan ke Tahap I.')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records): void {
                            $engine = app(MitigationEngineService::class);
                            $reverted = 0;

                            foreach ($records as $record) {
                                if (! $record->is_system_failure) {
                                    continue;
                                }

                                $record->update([
                                    'repayment_stage' => 'TAHAP_1',
                                    'stage2_reason' => null,
                                    'is_system_failure' => false,
                                    'system_failure_note' => null,
                                    'last_monitored_at' => now(),
                                ]);
                                $engine->evaluateEnrollment($record->fresh());
                                $reverted++;
                            }

                            Notification::make()
                                ->title("{$reverted} Jamaah Dikembalikan ke Tahap I")
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->headerActions([
                Tables\Actions\Action::make('collective_porsi_system_failure')
                    ->label('Kolektif Gagal Sistem → Thp II')
                    ->icon('heroicon-o-document-plus')
                    ->color('info')
                    ->visible(fn () => (HajjSeason::active()?->isSystemFailureProposalOpen() ?? true)
                        && (auth()->user()?->canManageOperations() ?? false))
                    ->modalHeading('Pengajuan Kolektif Gagal Sistem → Pelunasan Tahap II')
                    ->modalDescription('Tempel daftar Nomor Porsi (1 nomor per baris, atau dipisahkan koma/spasi) untuk memindahkan banyak jamaah Tahap I ke Tahap II sekaligus.')
                    ->form([
                        Forms\Components\Select::make('hajj_season_id')
                            ->label('Musim Haji')
                            ->options(fn () => HajjSeason::orderByDesc('hijri_year')->pluck('name', 'id'))
                            ->default(fn () => HajjSeason::active()?->id)
                            ->required(),
                        Forms\Components\Textarea::make('porsi_list')
                            ->label('Daftar Nomor Porsi (Tempel dari Excel / WA)')
                            ->placeholder("1300192420\n1300279993\n1300302098")
                            ->rows(6)
                            ->required(),
                        Forms\Components\Textarea::make('system_failure_note')
                            ->label('Keterangan Gagal Sistem (BPS / Siskohat)')
                            ->placeholder('Contoh: Gangguan koneksi BPS / gagal debit pada Tahap I')
                            ->rows(2)
                            ->required(),
                        Forms\Components\Toggle::make('skip_paid')
                            ->label('Lewati jamaah yang sudah Lunas BPIH')
                            ->default(true),
                    ])
                    ->action(function (array $data): void {
                        $seasonId = (int) $data['hajj_season_id'];
                        $selectedSeason = HajjSeason::find($seasonId);
                        if ($selectedSeason && ! $selectedSeason->isSystemFailureProposalOpen()) {
                            $limit = HajjSeason::formatDateShort($selectedSeason->systemFailureDeadline());
                            Notification::make()
                                ->title('Usulan Gagal Sistem Sudah Ditutup')
                                ->body("Fitur usulan Gagal Sistem untuk {$selectedSeason->name} dinonaktifkan karena sudah melewati jadwal batas entri ({$limit}).")
                                ->warning()
                                ->send();

                            return;
                        }

                        preg_match_all('/\d{8,15}/', (string) ($data['porsi_list'] ?? ''), $matches);
                        $porsis = array_values(array_unique($matches[0] ?? []));

                        if (empty($porsis)) {
                            Notification::make()
                                ->title('Tidak ada Nomor Porsi valid terdeteksi')
                                ->body('Pastikan daftar berisi nomor porsi angka (10 digit).')
                                ->danger()
                                ->send();
                            return;
                        }

                        $skipPaid = (bool) ($data['skip_paid'] ?? true);
                        $engine = app(MitigationEngineService::class);

                        $enrollments = PilgrimEnrollment::with(['pilgrim', 'payment'])
                            ->forUser(auth()->user())
                            ->where('hajj_season_id', $seasonId)
                            ->whereHas('pilgrim', fn (Builder $q) => $q->whereIn('no_porsi', $porsis))
                            ->get()
                            ->keyBy(fn (PilgrimEnrollment $e) => (string) $e->pilgrim?->no_porsi);

                        $moved = 0;
                        $skipped = 0;
                        $notFound = [];

                        foreach ($porsis as $porsi) {
                            $enr = $enrollments->get($porsi);
                            if (! $enr) {
                                $notFound[] = $porsi;
                                continue;
                            }

                            $isAlreadyStage2 = $enr->repayment_stage === 'TAHAP_2' && $enr->is_system_failure;
                            $isMutatedOut = $enr->mutation_status === 'MUTASI_KELUAR_SELESAI'
                                || ($enr->departure_status === 'MUTASI_KELUAR' && $enr->mutation_status !== 'MUTASI_KELUAR_PROSES');
                            $isPaid = $enr->payment?->payment_status === 'LUNAS';

                            if ($isAlreadyStage2 || $enr->isCadangan() || $isMutatedOut || ($skipPaid && $isPaid)) {
                                $skipped++;
                                continue;
                            }

                            $enr->update([
                                'repayment_stage' => 'TAHAP_2',
                                'stage2_reason' => 'GAGAL_SISTEM',
                                'is_system_failure' => true,
                                'system_failure_note' => $data['system_failure_note'],
                                'last_monitored_at' => now(),
                            ]);
                            $engine->evaluateEnrollment($enr->fresh());
                            $moved++;
                        }

                        $parts = ["{$moved} jamaah dipindahkan ke Tahap II (Gagal Sistem)."];
                        if ($skipped > 0) {
                            $parts[] = "{$skipped} dilewati (Lunas / Cadangan / Mutasi Keluar / sudah Tahap II).";
                        }
                        if (! empty($notFound)) {
                            $sample = implode(', ', array_slice($notFound, 0, 5));
                            $more = count($notFound) > 5 ? ' (+' . (count($notFound) - 5) . ' lainnya)' : '';
                            $parts[] = count($notFound) . " tidak ditemukan: {$sample}{$more}.";
                        }

                        Notification::make()
                            ->title("Pengajuan Kolektif Gagal Sistem: {$moved} Berhasil")
                            ->body(implode(' ', $parts))
                            ->color($moved > 0 ? 'success' : 'warning')
                            ->send();
                    }),
                Tables\Actions\Action::make('export_filtered_xlsx')
                    ->label('Ekspor Excel (.xlsx)')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function ($livewire) {
                        $records = $livewire->getTableQueryForExport()
                            ->with([
                                'pilgrim.district',
                                'pilgrim.subdistrict',
                                'kbihu',
                                'delayReason',
                                'healthRecord',
                                'payment',
                                'document',
                            ])
                            ->withCount('openMitigationCases')
                            ->get();

                        $tabSuffix = match ($livewire->activeTab ?? null) {
                            'urut_porsi_lansia' => '-urut-porsi-lansia',
                            'cadangan' => '-cadangan',
                            'penggabungan_pendampingan' => '-penggabungan-pendampingan',
                            'mutasi_keluar' => '-mutasi-keluar',
                            'mutasi_masuk' => '-mutasi-masuk',
                            default => '',
                        };

                        $filename = 'monitoring-jamaah' . $tabSuffix . '-' . now()->format('Ymd-His') . '.xlsx';

                        return Excel::download(new PilgrimReadinessExport($records), $filename);
                    }),
                Tables\Actions\Action::make('run_all_mitigation')
                    ->label('Jalankan Radar Mitigasi')
                    ->icon('heroicon-o-arrow-path')
                    ->color('danger')
                    ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                    ->requiresConfirmation()
                    ->action(function () {
                        $season = HajjSeason::active();
                        if ($season) {
                            $count = app(MitigationEngineService::class)->evaluateSeason($season->id);
                            Notification::make()
                                ->title('Radar Mitigasi Selesai Dijalankan')
                                ->body("Total {$count} indikator risiko aktif diperbarui untuk {$season->name}.")
                                ->success()
                                ->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPilgrimEnrollments::route('/'),
            'create' => Pages\CreatePilgrimEnrollment::route('/create'),
            'edit' => Pages\EditPilgrimEnrollment::route('/{record}/edit'),
        ];
    }
}
