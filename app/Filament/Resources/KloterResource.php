<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KloterResource\Pages;
use App\Filament\Resources\KloterResource\RelationManagers\EnrollmentsRelationManager;
use App\Filament\Resources\KloterResource\RelationManagers\ReplacementsRelationManager;
use App\Filament\Resources\KloterResource\Widgets\KloterPramanifestSummaryWidget;
use App\Models\HajjSeason;
use App\Models\Kloter;
use App\Services\Kloter\PramanifestService;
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

    protected static ?string $navigationLabel = 'Kloter & Pramanifest';

    protected static ?string $modelLabel = 'Kloter & Pramanifest';

    protected static ?string $pluralModelLabel = 'Pengkloteran & Pramanifest (SE-3/PL/2026)';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $seasonId = HajjSeason::active()?->id;
        $count = Kloter::when($seasonId, fn ($q) => $q->where('hajj_season_id', $seasonId))->count();

        return $count > 0 ? (string) $count : null;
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
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Informasi Kloter, Embarkasi & Kapasitas (SE-3/PL/2026 E.1–E.4)')
                ->description('Pilih Embarkasi sesuai SE-3/PL/2026 agar kapasitas kursi pesawat, jumlah rombongan (10/8), dan jumlah kafilah (5/4) terisi otomatis.')
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('hajj_season_id')
                        ->label('Musim Haji')
                        ->options(fn () => HajjSeason::orderByDesc('hijri_year')->pluck('name', 'id'))
                        ->default(fn () => HajjSeason::active()?->id)
                        ->required(),
                    Forms\Components\TextInput::make('code')
                        ->label('Kode Kloter')
                        ->placeholder('Contoh: SUB-01')
                        ->required(),
                    Forms\Components\Select::make('embarkation_code')
                        ->label('Embarkasi (SE-3/PL/2026 E.2)')
                        ->options(PramanifestService::embarkationOptions())
                        ->default('SUB')
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Forms\Set $set): void {
                            if ($state && isset(PramanifestService::EMBARKATION_PRESETS[$state])) {
                                $preset = PramanifestService::EMBARKATION_PRESETS[$state];
                                $set('embarkation_name', $preset['name']);
                                $set('airline', $preset['airline']);
                                $set('capacity', $preset['capacity']);
                                $set('total_rombongan', $preset['rombongan']);
                                $set('total_kafilah', $preset['kafilah']);
                            }
                        })
                        ->required(),
                    Forms\Components\TextInput::make('embarkation_name')
                        ->label('Nama Embarkasi')
                        ->default('Embarkasi Surabaya'),
                    Forms\Components\TextInput::make('airline')
                        ->label('Maskapai Penerbangan')
                        ->default('Saudia Airlines'),
                    Forms\Components\TextInput::make('flight_no')
                        ->label('No. Penerbangan (Flight)'),
                    Forms\Components\DateTimePicker::make('departure_at')
                        ->label('Jadwal Keberangkatan'),
                    Forms\Components\TextInput::make('capacity')
                        ->label('Total Kapasitas Kursi Pesawat')
                        ->numeric()
                        ->default(380)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($state, Forms\Set $set): void {
                            if (is_numeric($state) && (int) $state > 0) {
                                $struct = PramanifestService::structureForCapacity((int) $state);
                                $set('total_rombongan', $struct['rombongan']);
                                $set('total_kafilah', $struct['kafilah']);
                            }
                        })
                        ->helperText('Embarkasi Surabaya / Dhoho: 380 penumpang.')
                        ->required(),
                    Forms\Components\TextInput::make('officer_seat_count')
                        ->label('Seat Petugas Kloter (E.7.f)')
                        ->numeric()
                        ->default(4)
                        ->minValue(0)
                        ->maxValue(20)
                        ->live(onBlur: true)
                        ->helperText('Ketua Kloter, Pembimbing Ibadah, Dokter, Perawat.')
                        ->required(),
                    Forms\Components\TextInput::make('tphd_seat_count')
                        ->label('Seat TPHD / PHD (E.7.f)')
                        ->numeric()
                        ->default(2)
                        ->minValue(0)
                        ->maxValue(15)
                        ->live(onBlur: true)
                        ->helperText('Tim Pemandu Haji Daerah.')
                        ->required(),
                    Forms\Components\Placeholder::make('max_pilgrim_seats_preview')
                        ->label('Maks. Jemaah Pramanifest (E.7.f)')
                        ->content(function (Forms\Get $get): string {
                            $cap = (int) ($get('capacity') ?: 0);
                            $off = (int) ($get('officer_seat_count') ?: 0);
                            $tphd = (int) ($get('tphd_seat_count') ?: 0);
                            $max = max(0, $cap - $off - $tphd);

                            return "{$max} Jemaah ({$cap} seat − {$off} petugas − {$tphd} TPHD)";
                        }),
                    Forms\Components\Select::make('total_rombongan')
                        ->label('Jumlah Rombongan (E.4)')
                        ->options([
                            10 => '10 Rombongan / 5 Kafilah (Kapasitas 445, 393, 380)',
                            8 => '8 Rombongan / 4 Kafilah (Kapasitas 360, 344)',
                        ])
                        ->default(10)
                        ->live()
                        ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('total_kafilah', (int) $state === 8 ? 4 : 5))
                        ->required(),
                    Forms\Components\Hidden::make('total_kafilah')->default(5),
                    Forms\Components\Toggle::make('is_last_kloter')
                        ->label('Kloter Terakhir (E.1.b–E.1.c)')
                        ->helperText('Aktifkan jika ini kloter terakhir: kursi kosong memprioritaskan Jemaah Mutasi Masuk & Jemaah tertunda kloter sebelumnya.')
                        ->columnSpanFull(),
                ]),

            Forms\Components\Section::make('Distribusi Pemimpin Kafilah / Group (SE-3/PL/2026 E.8)')
                ->description('Penyebaran petugas secara merata pada setiap Kafilah/Group (1 Kafilah = maks. 2 Rombongan / 94 Jemaah).')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('lead_officer_name')
                        ->label('Kafilah 1 (Romb. 1–2) — Ketua Kloter (TPHI)')
                        ->placeholder('Nama Ketua Kloter'),
                    Forms\Components\TextInput::make('worship_guide_name')
                        ->label('Kafilah 2 (Romb. 3–4) — Pembimbing Ibadah Kloter (TPIHI)')
                        ->placeholder('Nama Pembimbing Ibadah Kloter'),
                    Forms\Components\TextInput::make('medical_officer_name')
                        ->label('Kafilah 3 (Romb. 5–6) — Tenaga Kesehatan Kloter (Dokter)')
                        ->placeholder('Nama Dokter Kloter'),
                    Forms\Components\TextInput::make('nurse_officer_name')
                        ->label('Kafilah 4 (Romb. 7–8) — Tenaga Kesehatan Kloter (Perawat)')
                        ->placeholder('Nama Perawat Kloter'),
                    Forms\Components\TextInput::make('phd_officer_name')
                        ->label('Kafilah 5 (Romb. 9–10) — Petugas Haji Daerah (PHD / TPHD)')
                        ->placeholder('Nama Petugas Haji Daerah')
                        ->visible(fn (Forms\Get $get) => (int) ($get('total_rombongan') ?: 10) >= 10)
                        ->columnSpanFull(),
                ]),

            Forms\Components\Section::make('Status Pramanifest, Request Visa & SPMA (SE-3/PL/2026 E.7)')
                ->columns(3)
                ->collapsed(fn (?Kloter $record) => $record === null)
                ->schema([
                    Forms\Components\Select::make('pramanifest_status')
                        ->label('Status Pramanifest')
                        ->options([
                            'DRAFT' => 'Draft Penyusunan',
                            'REVIEW_KANWIL' => 'Review / Siap Unggah Kanwil',
                            'REQUEST_VISA_FINAL' => 'Final Request Visa (Terkunci — E.7.d)',
                        ])
                        ->default('DRAFT')
                        ->disabled(fn (?Kloter $record) => $record?->isPramanifestFinal() ?? false)
                        ->helperText('Untuk memfinalisasi & mengunci Pramanifest secara tervalidasi, gunakan tombol "Finalisasi Request Visa" di bagian atas halaman.'),
                    Forms\Components\TextInput::make('spma_number')
                        ->label('No. SPMA (Dasar Pramanifest Request Visa — E.7.a)')
                        ->placeholder('Opsional, diisi saat SPMA terbit'),
                    Forms\Components\DatePicker::make('spma_issued_at')
                        ->label('Tanggal Terbit SPMA'),
                    Forms\Components\Textarea::make('notes')
                        ->label('Catatan Kloter & Pramanifest')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kloter')
                    ->badge()
                    ->color('primary')
                    ->description(fn (Kloter $r) => $r->is_last_kloter ? 'Kloter Terakhir (Prioritas Mutasi/Tunda)' : ($r->embarkation_name ?: $r->embarkation_code))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('hajjSeason.name')
                    ->label('Musim Haji')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('flight_no')
                    ->label('Penerbangan')
                    ->placeholder('-')
                    ->description(fn (Kloter $r) => ($r->airline ? $r->airline . ' • ' : '') . ($r->departure_at?->format('d/m/Y H:i') ?? 'Jadwal belum diisi')),
                Tables\Columns\TextColumn::make('enrollments_count')
                    ->counts('enrollments')
                    ->label('Seat Pramanifest (E.7.f)')
                    ->formatStateUsing(function (int $state, Kloter $r): string {
                        $max = $r->maxPilgrimSeats();

                        return "{$state} / {$max} Jemaah";
                    })
                    ->description(function (int $state, Kloter $r): string {
                        $occ = $state + (int) ($r->officer_seat_count ?? 4) + (int) ($r->tphd_seat_count ?? 2);
                        $lf = $r->capacity > 0 ? round(($occ / $r->capacity) * 100, 1) : 0;

                        return "Load Factor: {$lf}% ({$r->total_kafilah} Kafilah / {$r->total_rombongan} Romb)";
                    })
                    ->badge()
                    ->color(fn (int $state, Kloter $r) => $state > $r->maxPilgrimSeats() ? 'danger' : ($state > 0 ? 'success' : 'gray')),
                Tables\Columns\TextColumn::make('pramanifest_status')
                    ->label('Status Pramanifest')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'REQUEST_VISA_FINAL' => 'Final Request Visa (Terkunci)',
                        'REVIEW_KANWIL' => 'Review Kanwil',
                        default => 'Draft Penyusunan',
                    })
                    ->color(fn (?string $state) => match ($state) {
                        'REQUEST_VISA_FINAL' => 'success',
                        'REVIEW_KANWIL' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('lead_officer_name')
                    ->label('Ketua Kloter (Kafilah 1)')
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->actions([
                Tables\Actions\Action::make('manifest_excel')
                    ->label('Pramanifest Excel')
                    ->icon('heroicon-m-table-cells')
                    ->color('success')
                    ->url(fn (Kloter $r) => route('reports.kloter.manifest', ['kloter' => $r->id, 'format' => 'excel'])),
                Tables\Actions\Action::make('manifest_pdf')
                    ->label('Pramanifest PDF')
                    ->icon('heroicon-m-document-text')
                    ->color('danger')
                    ->url(fn (Kloter $r) => route('reports.kloter.manifest', ['kloter' => $r->id, 'format' => 'pdf'])),
                Tables\Actions\EditAction::make()->label('Kelola Pramanifest'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            EnrollmentsRelationManager::class,
            ReplacementsRelationManager::class,
        ];
    }

    public static function getWidgets(): array
    {
        return [
            KloterPramanifestSummaryWidget::class,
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
