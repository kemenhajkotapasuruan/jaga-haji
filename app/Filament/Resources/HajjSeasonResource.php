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
            Forms\Components\Section::make('Identitas Musim & Dasar Hukum (SE / Kepmen)')
                ->description('Aturan dan tanggal di bawah ini berlaku khusus untuk tahun keberangkatan musim ini.')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('hijri_year')->label('Tahun Hijriah')->numeric()->required(),
                    Forms\Components\TextInput::make('gregorian_year')->label('Tahun Masehi')->numeric()->required(),
                    Forms\Components\TextInput::make('name')->label('Nama Musim')->required(),
                    Forms\Components\TextInput::make('allocated_quota')
                        ->label('Alokasi Kuota Kota Pasuruan')
                        ->numeric()
                        ->minValue(0)
                        ->default(219)
                        ->helperText('Alokasi kuota resmi Kota Pasuruan untuk musim ini (misal: 219). Digunakan menghitung serapan & sisa kuota di Dashboard dan Landing Page.'),
                    Forms\Components\TextInput::make('default_bpih_amount')
                        ->label('Bipih Embarkasi Surabaya (Rp)')
                        ->numeric()
                        ->default(58146279)
                        ->helperText('Kepmen No. 97 Tahun 2026: Rp58.146.279 (Kota Pasuruan / Embarkasi Surabaya).'),
                    Forms\Components\TextInput::make('regulation_ref')
                        ->label('Dasar SE / Kepmen Pelunasan')
                        ->placeholder('Contoh: SE Dirjen Pelayanan Haji No. S-102/PL/2026 (Kepmen No. 95, 97 & 103 Tahun 2026)')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('repayment_hours')
                        ->label('Jam Layanan Pelunasan BPS Bipih')
                        ->placeholder('08.00 – 15.00 WIB (Hari Kerja)'),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Jadikan Musim Aktif')
                        ->inline(false),
                ]),

            Forms\Components\Section::make('1. Batas Waktu Pelunasan Tahap I & Tahap II (Sesuai SE)')
                ->description('Berlaku untuk Lunas Tunda, Urut Porsi, Prioritas Lansia (Tahap I), serta Gagal Pelunasan, Pendamping Lansia/Disabilitas, Penggabungan Mahram, Cadangan & Pembimbing KBIHU (Tahap II).')
                ->columns(2)
                ->schema([
                    Forms\Components\DatePicker::make('stage1_start_date')
                        ->label('Mulai Pelunasan Tahap I')
                        ->helperText('SE S-102/PL/2026: 10 November 2026'),
                    Forms\Components\DatePicker::make('stage1_deadline')
                        ->label('Batas Akhir Pelunasan Tahap I')
                        ->helperText('SE S-102/PL/2026: 10 Desember 2026'),
                    Forms\Components\DatePicker::make('stage2_start_date')
                        ->label('Mulai Pelunasan Tahap II')
                        ->helperText('SE S-102/PL/2026: 16 Desember 2026'),
                    Forms\Components\DatePicker::make('final_deadline')
                        ->label('Batas Akhir Pelunasan Tahap II')
                        ->helperText('SE S-102/PL/2026: 31 Desember 2026'),
                ]),

            Forms\Components\Section::make('2. Pengumpulan Dokumen Paspor & 3. Penggabungan / Pendampingan / Mutasi')
                ->description('Batas entri penggabungan/pendampingan mengacu SE Pelunasan; batas paspor & mutasi dapat disesuaikan dengan SE/jadwal Kanwil musim berjalan.')
                ->columns(2)
                ->schema([
                    Forms\Components\DatePicker::make('stage2_doc_deadline')
                        ->label('Batas Entri Usulan Tahap II — Penggabungan, Pendampingan & Gagal Sistem (SISKOHAT)')
                        ->helperText('SE S-102/PL/2026: paling lambat 14 Desember 2026. Setelah melewati tanggal ini, fitur usulan Gagal Sistem → Tahap II otomatis dinonaktifkan.')
                        ->columnSpanFull(),
                    Forms\Components\DatePicker::make('passport_deadline')
                        ->label('Batas Waktu Pengumpulan Dokumen Paspor')
                        ->helperText('Tidak diatur tanggal khusus di SE S-102/PL/2026 — isi sesuai SE/jadwal Kanwil musim berjalan.'),
                    Forms\Components\TextInput::make('passport_regulation_ref')
                        ->label('Dasar SE / Jadwal Paspor')
                        ->placeholder('Contoh: SE Kanwil / Jadwal Pengumpulan Paspor'),
                    Forms\Components\DatePicker::make('mutation_deadline')
                        ->label('Batas Waktu Proses Mutasi')
                        ->helperText('Kepmen 103/2026 mengatur mutasi lintas embarkasi pendamping pasca lunas; isi batas tanggal sesuai SE Mutasi musim berjalan.'),
                    Forms\Components\TextInput::make('mutation_regulation_ref')
                        ->label('Dasar SE / Jadwal Mutasi')
                        ->placeholder('Contoh: Kepmen No. 103/2026 & SE Mutasi'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Musim Haji')
                    ->weight('bold')
                    ->description(fn (HajjSeason $r) => $r->regulation_ref ?: 'Dasar SE belum diisi'),
                Tables\Columns\TextColumn::make('allocated_quota')
                    ->label('Alokasi Kuota')
                    ->badge()
                    ->color('success')
                    ->formatStateUsing(fn ($state) => $state ? number_format((int) $state) . ' Jamaah' : 'Belum diatur'),
                Tables\Columns\TextColumn::make('default_bpih_amount')->label('Bipih (Rp)')->money('IDR'),
                Tables\Columns\TextColumn::make('stage1_period')
                    ->label('Pelunasan Thp I')
                    ->getStateUsing(fn (HajjSeason $r) => $r->stage1PeriodLabel()),
                Tables\Columns\TextColumn::make('stage2_doc_deadline')
                    ->label('Entri Gabung/Damping')
                    ->date('d M Y')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('stage2_period')
                    ->label('Pelunasan Thp II')
                    ->getStateUsing(fn (HajjSeason $r) => $r->stage2PeriodLabel()),
                Tables\Columns\TextColumn::make('passport_deadline')->label('Batas Paspor')->date('d M Y')->placeholder('-'),
                Tables\Columns\TextColumn::make('mutation_deadline')->label('Batas Mutasi')->date('d M Y')->placeholder('-'),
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
