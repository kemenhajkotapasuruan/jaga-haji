<?php

namespace App\Filament\Resources;

use App\Exports\MahramMergerExport;
use App\Filament\Resources\MahramMergerResource\Pages;
use App\Models\HajjSeason;
use App\Models\MahramMerger;
use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Services\Notification\WhatsappGatewayService;
use App\Services\Workflow\MahramWorkflowService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Facades\Excel;

class MahramMergerResource extends Resource
{
    protected static ?string $model = MahramMerger::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Layanan Haji';

    protected static ?string $navigationLabel = 'Penggabungan Mahram';

    protected static ?string $modelLabel = 'Usulan Penggabungan';

    protected static ?string $pluralModelLabel = 'Penggabungan Mahram & Lansia';

    protected static ?int $navigationSort = 1;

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
        return parent::getEloquentQuery()->with(['hajjSeason', 'primaryPilgrim', 'mergedPilgrim']);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Data Porsi Awal (Berhak Berangkat)')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('hajj_season_id')
                        ->label('Musim Haji')
                        ->options(HajjSeason::orderByDesc('hijri_year')->pluck('name', 'id'))
                        ->default(fn () => HajjSeason::active()?->id)
                        ->required(),
                    Forms\Components\Select::make('merger_type')
                        ->label('Jenis Penggabungan')
                        ->options([
                            'MAHRAM_SUAMI_ISTRI' => 'Mahram Suami / Istri',
                            'MAHRAM_ORTU_ANAK' => 'Mahram Ortu / Anak Kandung',
                            'LANSIA_ANAK_KANDUNG' => 'Pendamping Lansia (Anak Kandung)',
                            'LAINNYA' => 'Lainnya',
                        ])
                        ->required(),
                    Forms\Components\TextInput::make('primary_no_porsi')
                        ->label('No. Porsi Awal')
                        ->required()
                        ->live(onBlur: true)
                        ->dehydrateStateUsing(fn (?string $state) => preg_replace('/\D+/', '', (string) $state))
                        ->helperText('Auto-isi Nama, Umur, Kota & Alamat jika No. Porsi sudah ada di database.')
                        ->rule(fn (Forms\Get $get) => function (string $attribute, $value, \Closure $fail) use ($get): void {
                            if (PilgrimEnrollment::isCadanganByPorsi((string) $value, $get('hajj_season_id') ? (int) $get('hajj_season_id') : null)) {
                                $fail('Jamaah Cadangan tidak memiliki kewenangan mengajukan penggabungan mahram atau pendampingan lansia.');
                            }
                        })
                        ->afterStateUpdated(function (?string $state, Forms\Set $set, Forms\Get $get): void {
                            $clean = preg_replace('/\D+/', '', (string) $state);
                            if (strlen($clean) < 8) {
                                return;
                            }
                            if (PilgrimEnrollment::isCadanganByPorsi($clean, $get('hajj_season_id') ? (int) $get('hajj_season_id') : null)) {
                                Notification::make()
                                    ->title('Tidak Diizinkan — Jamaah Cadangan')
                                    ->body("No. Porsi {$clean} berstatus Jamaah Cadangan sehingga tidak memiliki kewenangan mengajukan penggabungan atau pendampingan.")
                                    ->danger()
                                    ->send();
                            }
                            $pilgrim = Pilgrim::where('no_porsi', $clean)->first();
                            if (! $pilgrim) {
                                return;
                            }
                            $set('primary_name', $pilgrim->full_name);
                            if ($pilgrim->age !== null) {
                                $set('primary_age', $pilgrim->age);
                            }
                            if (filled($pilgrim->city_name)) {
                                $set('primary_city', $pilgrim->city_name);
                            }
                            if (filled($pilgrim->address)) {
                                $set('primary_address', $pilgrim->address);
                            }
                        }),
                    Forms\Components\TextInput::make('primary_name')->label('Nama Porsi Awal')->required(),
                    Forms\Components\TextInput::make('primary_age')->label('Umur')->numeric(),
                    Forms\Components\TextInput::make('primary_city')
                        ->label('Kab/Kota Porsi Awal')
                        ->default('KOTA PASURUAN')
                        ->live(onBlur: true),
                    Forms\Components\Textarea::make('primary_address')->label('Alamat Porsi Awal')->columnSpanFull(),
                    Forms\Components\Toggle::make('depart_from_home_city')
                        ->label('Berangkat dari Kota Pasuruan (Porsi Awal Luar Kota)')
                        ->helperText('Aktifkan jika Porsi Awal berasal dari luar Kota Pasuruan, namun jamaah tetap berangkat dari Kota Pasuruan (otomatis aktif jika Porsi Awal Mutasi Masuk atau Porsi Gabung masuk Berhak Lunas Tahap II Kota Pasuruan).')
                        ->visible(fn (Forms\Get $get): bool => (bool) $get('depart_from_home_city') || ! app(MahramWorkflowService::class)->isHomeCity($get('primary_city')))
                        ->columnSpanFull(),
                ]),
            Forms\Components\Section::make('Data Porsi Gabung (Pendamping / Mahram)')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('merged_no_porsi')
                        ->label('No. Porsi Gabung')
                        ->required()
                        ->live(onBlur: true)
                        ->dehydrateStateUsing(fn (?string $state) => preg_replace('/\D+/', '', (string) $state))
                        ->helperText('Auto-isi Nama, Kota, Alamat & Tgl Daftar jika No. Porsi sudah terdaftar. Jamaah Cadangan tidak berwenang mengajukan penggabungan/pendampingan.')
                        ->rule(fn (Forms\Get $get) => function (string $attribute, $value, \Closure $fail) use ($get): void {
                            if (PilgrimEnrollment::isCadanganByPorsi((string) $value, $get('hajj_season_id') ? (int) $get('hajj_season_id') : null)) {
                                $fail('Jamaah Cadangan tidak memiliki kewenangan untuk penggabungan mahram atau pendampingan lansia.');
                            }
                        })
                        ->afterStateUpdated(function (?string $state, Forms\Set $set, Forms\Get $get): void {
                            $clean = preg_replace('/\D+/', '', (string) $state);
                            if (strlen($clean) < 8) {
                                return;
                            }
                            if (PilgrimEnrollment::isCadanganByPorsi($clean, $get('hajj_season_id') ? (int) $get('hajj_season_id') : null)) {
                                Notification::make()
                                    ->title('Tidak Diizinkan — Jamaah Cadangan')
                                    ->body("No. Porsi {$clean} berstatus Jamaah Cadangan sehingga tidak dapat diajukan penggabungan atau pendampingan.")
                                    ->danger()
                                    ->send();
                            }
                            $pilgrim = Pilgrim::where('no_porsi', $clean)->first();
                            if (! $pilgrim) {
                                return;
                            }
                            $set('merged_name', $pilgrim->full_name);
                            if (filled($pilgrim->city_name)) {
                                $set('merged_city', $pilgrim->city_name);
                            }
                            if (filled($pilgrim->address)) {
                                $set('merged_address', $pilgrim->address);
                            }
                            if ($pilgrim->registered_at) {
                                $set('merged_registered_at', $pilgrim->registered_at->format('Y-m-d'));
                            }
                        }),
                    Forms\Components\TextInput::make('merged_name')->label('Nama Porsi Gabung')->required(),
                    Forms\Components\TextInput::make('merged_city')->label('Kab/Kota Porsi Gabung')->default('KOTA PASURUAN'),
                    Forms\Components\DatePicker::make('merged_registered_at')->label('Tanggal Daftar Porsi Gabung'),
                    Forms\Components\Textarea::make('merged_address')->label('Alamat Porsi Gabung')->columnSpanFull(),
                ]),
            Forms\Components\Section::make('Administrasi Surat & Status')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('letter_no')->label('No. Surat Usulan'),
                    Forms\Components\DatePicker::make('letter_date')->label('Tgl. Surat'),
                    Forms\Components\TextInput::make('entered_by')->label('Petugas Entry')->default(fn () => auth()->user()?->name),
                    Forms\Components\DatePicker::make('proposed_at')->label('Tgl. Diusulkan')->default(now()),
                    Forms\Components\Select::make('status')
                        ->label('Status Dokumen')
                        ->options([
                            'DIUSULKAN' => 'Diusulkan',
                            'DISETUJUI' => 'Disetujui',
                            'DITOLAK' => 'Ditolak',
                        ])
                        ->default('DIUSULKAN')
                        ->required(),
                    Forms\Components\Textarea::make('notes')->label('Keterangan')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('primary_no_porsi')
                    ->label('Porsi Awal')
                    ->searchable()
                    ->description(fn (MahramMerger $record) => "{$record->primary_name} ({$record->primary_city})"),
                Tables\Columns\TextColumn::make('merged_no_porsi')
                    ->label('Porsi Gabung')
                    ->searchable()
                    ->description(fn (MahramMerger $record) => "{$record->merged_name} ({$record->merged_city})"),
                Tables\Columns\TextColumn::make('merger_type')
                    ->label('Jenis & Arah')
                    ->badge()
                    ->description(function (MahramMerger $record) {
                        $svc = app(MahramWorkflowService::class);
                        if ($svc->isOutboundToOtherCity($record)) {
                            return 'Ke Luar Kota — Tidak masuk Monitoring & Data Jamaah';
                        }

                        if ($svc->isHomeDepartureOverride($record)) {
                            return $svc->getDirectionLabel($record) . ' — Masuk Monitoring & Data Jamaah';
                        }

                        return $svc->isCrossCity($record)
                            ? 'Dari Luar Kota — Masuk Monitoring & Data Jamaah'
                            : 'Dalam Kota Pasuruan — Masuk Monitoring & Data Jamaah';
                    })
                    ->color(fn (MahramMerger $record) => app(MahramWorkflowService::class)->isOutboundToOtherCity($record)
                        ? 'gray'
                        : ($record->merger_type === 'LANSIA_ANAK_KANDUNG' ? 'warning' : 'info')),
                Tables\Columns\TextColumn::make('letter_no')
                    ->label('No. Surat')
                    ->searchable()
                    ->description(fn (MahramMerger $record) => $record->letter_date?->format('d/m/Y')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'DISETUJUI' => 'success',
                        'DITOLAK' => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('passport_progress')
                    ->label('Paspor Penggabung')
                    ->badge()
                    ->getStateUsing(function (MahramMerger $record): string {
                        if (app(MahramWorkflowService::class)->isOutboundToOtherCity($record)) {
                            return 'Luar Kota';
                        }
                        $ctx = app(WhatsappGatewayService::class)->resolveMergerContext($record);

                        return $ctx['has_passport'] ? 'Sudah Terkumpul' : 'Belum Kumpul';
                    })
                    ->color(fn (string $state) => match ($state) {
                        'Sudah Terkumpul' => 'success',
                        'Belum Kumpul' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('direction_scope')
                    ->label('Arah Penggabungan')
                    ->options([
                        'MASUK_KOTA' => 'Ke Kota Pasuruan (Masuk Monitoring)',
                        'KELUAR_KOTA' => 'Ke Kab/Kota Lain (Tidak Masuk Monitoring)',
                    ])
                    ->query(function (Builder $query, array $data) {
                        return match ($data['value'] ?? null) {
                            'MASUK_KOTA' => $query->where(function (Builder $q) {
                                $q->where('depart_from_home_city', true)
                                    ->orWhereRaw("REPLACE(UPPER(COALESCE(primary_city, '')), ' ', '') LIKE '%KOTAPASURUAN%'");
                            }),
                            'KELUAR_KOTA' => $query->where(function (Builder $q) {
                                $q->where('depart_from_home_city', false)
                                    ->orWhereNull('depart_from_home_city');
                            })->whereRaw("REPLACE(UPPER(COALESCE(primary_city, '')), ' ', '') NOT LIKE '%KOTAPASURUAN%' AND COALESCE(primary_city, '') != ''"),
                            default => $query,
                        };
                    }),
                Tables\Filters\SelectFilter::make('status')
                    ->options(['DIUSULKAN' => 'Diusulkan', 'DISETUJUI' => 'Disetujui', 'DITOLAK' => 'Ditolak']),
                Tables\Filters\SelectFilter::make('merger_type')
                    ->options([
                        'MAHRAM_SUAMI_ISTRI' => 'Mahram Suami/Istri',
                        'MAHRAM_ORTU_ANAK' => 'Mahram Ortu/Anak',
                        'LANSIA_ANAK_KANDUNG' => 'Pendamping Lansia',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('view_primary')
                    ->label('Profil Awal')
                    ->icon('heroicon-m-identification')
                    ->color('gray')
                    ->visible(fn (MahramMerger $record) => filled($record->primary_pilgrim_id) && $record->primaryPilgrim !== null)
                    ->url(fn (MahramMerger $record) => PilgrimResource::getUrl('view', ['record' => $record->primary_pilgrim_id])),
                Tables\Actions\Action::make('approve')
                    ->label('Setujui (Tahap II)')
                    ->icon('heroicon-m-check-circle')
                    ->color('success')
                    ->visible(fn (MahramMerger $record) => $record->status === 'DIUSULKAN' && (auth()->user()?->canManageOperations() ?? false))
                    ->modalHeading('Setujui Usulan Penggabungan / Pendampingan')
                    ->modalDescription(function (MahramMerger $record) {
                        if (app(MahramWorkflowService::class)->isOutboundToOtherCity($record)) {
                            return 'Usulan penggabungan ke luar kota akan ditandai DISETUJUI sebagai arsip layanan dan TIDAK dimasukkan ke Data Monitoring maupun Data Jamaah Kota Pasuruan.';
                        }
                        $season = $record->hajjSeason ?? HajjSeason::active();
                        $siskoh = $season?->stage2_doc_deadline ? HajjSeason::formatDateShort($season->stage2_doc_deadline) : 'batas SE';
                        $stage2 = $season ? $season->stage2PeriodLabel() : 'jadwal Tahap II';
                        $ctx = app(WhatsappGatewayService::class)->resolveMergerContext($record);
                        $pasporNote = $ctx['has_passport']
                            ? 'Status paspor penggabung: SUDAH terkumpul.'
                            : 'Status paspor penggabung: BELUM terkumpul (pesan WA otomatis mengingatkan segera kumpul paspor).';

                        return "Porsi Gabung/Pendamping akan aktif pada Pelunasan Tahap II (entri SISKOHAT maks. {$siskoh}, pelunasan {$stage2}) & disatukan 1 Kloter. {$pasporNote}";
                    })
                    ->form(function (MahramMerger $record): array {
                        if (app(MahramWorkflowService::class)->isOutboundToOtherCity($record)) {
                            return [];
                        }
                        $ctx = app(WhatsappGatewayService::class)->resolveMergerContext($record);

                        return [
                            Forms\Components\Toggle::make('send_whatsapp')
                                ->label('Sekaligus kirim notifikasi WhatsApp ke Jamaah Penggabung (Antrean Anti-Ban)')
                                ->default(true)
                                ->live(),
                            Forms\Components\TextInput::make('override_phone')
                                ->label('No. HP / WhatsApp Jamaah Penggabung')
                                ->placeholder('Contoh: 081234567890')
                                ->default($ctx['phone'])
                                ->helperText('Jika kosong atau kurang tepat, silakan isi di sini — otomatis tersimpan ke Data Jamaah.')
                                ->visible(fn (Forms\Get $get) => (bool) $get('send_whatsapp')),
                        ];
                    })
                    ->action(function (MahramMerger $record, array $data) {
                        $record->update([
                            'status' => 'DISETUJUI',
                            'approved_at' => now(),
                            'approved_by' => auth()->user()?->name,
                        ]);
                        $fresh = $record->fresh();
                        $res = app(MahramWorkflowService::class)->syncMerger($fresh);
                        $messages = $res['actions'];

                        if (! ($res['is_outbound'] ?? false) && ! empty($data['send_whatsapp'])) {
                            $wa = app(WhatsappGatewayService::class)->enqueueMergerApprovalNotification(
                                $fresh,
                                $data['override_phone'] ?? null,
                                null,
                                auth()->id()
                            );
                            if ($wa['queued']) {
                                $pasporInfo = $wa['has_passport'] ? 'info persetujuan Tahap II' : 'info persetujuan + pengingat segera kumpul paspor';
                                $messages[] = "WA ({$pasporInfo}) masuk antrean Anti-Ban ke {$wa['phone']} (jadwal {$wa['scheduled_at']->format('d/m H:i')}).";
                            } elseif ($wa['error']) {
                                $messages[] = "WA belum terkirim: {$wa['error']}";
                            }
                        }

                        Notification::make()
                            ->title(($res['is_outbound'] ?? false) ? 'Usulan ke Luar Kota Disetujui (Arsip)' : 'Usulan Disetujui & Tahap II Aktif')
                            ->body(implode(' ', $messages))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('send_wa_approval')
                    ->label('Kirim WA')
                    ->icon('heroicon-m-chat-bubble-left-right')
                    ->color('info')
                    ->visible(fn (MahramMerger $record) => $record->status === 'DISETUJUI'
                        && ! app(MahramWorkflowService::class)->isOutboundToOtherCity($record)
                        && (auth()->user()?->canManageOperations() ?? false))
                    ->modalHeading('Kirim Notifikasi WA Persetujuan Penggabungan')
                    ->modalDescription(function (MahramMerger $record) {
                        $ctx = app(WhatsappGatewayService::class)->resolveMergerContext($record);

                        return $ctx['has_passport']
                            ? "Paspor {$record->merged_name} sudah tercatat terkumpul. Pesan berisi pemberitahuan persetujuan Pelunasan Tahap II."
                            : "PERHATIAN: Paspor {$record->merged_name} BELUM tercatat terkumpul. Pesan otomatis mengingatkan agar segera mengumpulkan paspor asli.";
                    })
                    ->form(function (MahramMerger $record): array {
                        $waSvc = app(WhatsappGatewayService::class);
                        $ctx = $waSvc->resolveMergerContext($record);
                        $defaultMsg = $waSvc->buildMergerApprovalMessage($record, $ctx['enrollment'], true);

                        return [
                            Forms\Components\TextInput::make('override_phone')
                                ->label('No. HP / WhatsApp Jamaah Penggabung')
                                ->placeholder('Contoh: 081234567890')
                                ->default($ctx['phone'])
                                ->required()
                                ->helperText('Jika nomor baru diisi, otomatis ikut disimpan ke profil Data Jamaah.'),
                            Forms\Components\Textarea::make('message')
                                ->label('Isi Pesan WhatsApp (Dapat Diedit)')
                                ->default($defaultMsg)
                                ->rows(8)
                                ->required(),
                        ];
                    })
                    ->modalSubmitActionLabel('Masukkan ke Antrean WA (Anti-Ban)')
                    ->action(function (MahramMerger $record, array $data) {
                        $wa = app(WhatsappGatewayService::class)->enqueueMergerApprovalNotification(
                            $record,
                            $data['override_phone'] ?? null,
                            $data['message'] ?? null,
                            auth()->id()
                        );

                        if ($wa['queued']) {
                            Notification::make()
                                ->title('Notifikasi WA Masuk Antrean Anti-Ban')
                                ->body("Pesan ke {$record->merged_name} ({$wa['phone']}) dijadwalkan pukul {$wa['scheduled_at']->format('d/m H:i:s')} WIB. Pantau status di menu WhatsApp & Pengingat.")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Gagal Menjadwalkan WA')
                                ->body($wa['error'] ?? 'Terjadi kendala saat menjadwalkan pesan.')
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('open_wa_web')
                    ->label('WA Web')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->color('gray')
                    ->visible(function (MahramMerger $record): bool {
                        if ($record->status !== 'DISETUJUI' || app(MahramWorkflowService::class)->isOutboundToOtherCity($record)) {
                            return false;
                        }
                        $ctx = app(WhatsappGatewayService::class)->resolveMergerContext($record);

                        return filled($ctx['phone']) && strlen(app(WhatsappGatewayService::class)->normalizePhone((string) $ctx['phone'])) >= 10;
                    })
                    ->url(function (MahramMerger $record): string {
                        $waSvc = app(WhatsappGatewayService::class);
                        $ctx = $waSvc->resolveMergerContext($record);
                        $msg = $waSvc->buildMergerApprovalMessage($record, $ctx['enrollment'], false);

                        return $waSvc->buildWaMeUrl((string) $ctx['phone'], $msg);
                    }, shouldOpenInNewTab: true),
                Tables\Actions\Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->visible(fn (MahramMerger $record) => $record->status === 'DIUSULKAN' && (auth()->user()?->canManageOperations() ?? false))
                    ->requiresConfirmation()
                    ->action(function (MahramMerger $record) {
                        $record->update([
                            'status' => 'DITOLAK',
                            'rejected_at' => now(),
                            'rejected_by' => auth()->user()?->name,
                        ]);
                        $res = app(MahramWorkflowService::class)->syncMerger($record->fresh());
                        Notification::make()
                            ->title('Usulan Penggabungan Ditolak')
                            ->body(implode(' ', $res['actions']))
                            ->warning()
                            ->send();
                    }),
                Tables\Actions\EditAction::make()
                    ->mutateFormDataUsing(function (array $data, MahramMerger $record): array {
                        $departHome = (bool) ($data['depart_from_home_city'] ?? false);
                        if ($departHome && ! $record->depart_from_home_city) {
                            $data['home_city_detection_source'] = 'MANUAL';
                        } elseif (! $departHome) {
                            $data['home_city_detection_source'] = null;
                        }

                        return $data;
                    })
                    ->after(function (MahramMerger $record) {
                        $res = app(MahramWorkflowService::class)->syncMerger($record->fresh());
                        if (! empty($res['actions'])) {
                            Notification::make()
                                ->title('Data Penggabungan Disinkronkan')
                                ->body(implode(' ', $res['actions']))
                                ->info()
                                ->send();
                        }
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export_excel')
                    ->label('Ekspor Excel (.xlsx)')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function ($livewire) {
                        $records = $livewire->getTableQueryForExport()
                            ->with(['hajjSeason', 'primaryPilgrim', 'mergedPilgrim'])
                            ->get();

                        $filename = 'penggabungan-pendampingan-' . now()->format('Ymd-His') . '.xlsx';

                        return Excel::download(new MahramMergerExport($records), $filename);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulk_export_excel')
                        ->label('Ekspor Excel Terpilih (.xlsx)')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function (Collection $records) {
                            $records->loadMissing(['hajjSeason', 'primaryPilgrim', 'mergedPilgrim']);
                            $filename = 'penggabungan-pendampingan-terpilih-' . now()->format('Ymd-His') . '.xlsx';

                            return Excel::download(new MahramMergerExport($records), $filename);
                        }),
                    Tables\Actions\BulkAction::make('bulk_send_wa_approved')
                        ->label('Kirim WA Persetujuan & Pengingat Paspor')
                        ->icon('heroicon-o-chat-bubble-left-right')
                        ->color('success')
                        ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                        ->requiresConfirmation()
                        ->modalHeading('Kirim WA Persetujuan Penggabungan (Massal Anti-Ban)')
                        ->modalDescription('Hanya usulan berstatus DISETUJUI (tujuan Kota Pasuruan) dengan nomor HP valid yang dimasukkan ke antrean Anti-Ban. Pesan otomatis menyertakan imbauan kumpul paspor bagi yang belum mengumpulkan paspor.')
                        ->action(function (Collection $records) {
                            $workflow = app(MahramWorkflowService::class);
                            $waSvc = app(WhatsappGatewayService::class);
                            $queued = 0;
                            $needPassport = 0;
                            $skippedStatus = 0;
                            $skippedNoPhone = 0;

                            foreach ($records as $record) {
                                if ($record->status !== 'DISETUJUI' || $workflow->isOutboundToOtherCity($record)) {
                                    $skippedStatus++;
                                    continue;
                                }
                                $res = $waSvc->enqueueMergerApprovalNotification($record, null, null, auth()->id());
                                if ($res['queued']) {
                                    $queued++;
                                    if (! $res['has_passport']) {
                                        $needPassport++;
                                    }
                                } else {
                                    $skippedNoPhone++;
                                }
                            }

                            Notification::make()
                                ->title("Antrean WA Persetujuan: {$queued} Pesan Dijadwalkan")
                                ->body("Termasuk pengingat segera kumpul paspor: {$needPassport} jamaah. Dilewati (belum disetujui/luar kota): {$skippedStatus} • Tanpa HP valid/kuota penuh: {$skippedNoPhone}.")
                                ->color($queued > 0 ? 'success' : 'warning')
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMahramMergers::route('/'),
        ];
    }
}
