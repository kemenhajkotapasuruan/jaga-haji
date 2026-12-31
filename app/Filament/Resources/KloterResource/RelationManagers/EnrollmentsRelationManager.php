<?php

namespace App\Filament\Resources\KloterResource\RelationManagers;

use App\Models\PilgrimEnrollment;
use App\Services\Kloter\PramanifestService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    protected static ?string $title = 'Daftar Jemaah Pramanifest (Kafilah / Rombongan / Regu / Kelas Bisnis / Kartu Nusuk OSS)';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['pilgrim.district', 'pilgrim.subdistrict', 'pilgrim.familyGroup', 'kbihu', 'healthRecord', 'payment', 'document', 'businessClassCompanionFor.pilgrim'])
                ->orderByRaw('COALESCE(kafilah, 99), CAST(COALESCE(rombongan, 999) AS UNSIGNED), CASE WHEN kloter_role = "KAROM" THEN 0 ELSE 1 END, CAST(COALESCE(regu, 999) AS UNSIGNED), CASE WHEN kloter_role = "KARU" THEN 0 ELSE 1 END, COALESCE(seat_order, 9999)'))
            ->columns([
                Tables\Columns\TextColumn::make('seat_order')
                    ->label('#')
                    ->placeholder('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('kafilah')
                    ->label('Kafilah')
                    ->formatStateUsing(fn ($state) => $state ? "Kaf. {$state}" : '-')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                Tables\Columns\TextColumn::make('rombongan')
                    ->label('Romb.')
                    ->formatStateUsing(fn ($state) => $state ? "R.{$state}" : '-')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('regu')
                    ->label('Regu')
                    ->formatStateUsing(fn ($state, PilgrimEnrollment $r) => $r->kloter_role === 'KAROM' ? 'KAROM' : ($state ? "G.{$state}" : '-'))
                    ->badge()
                    ->color(fn (PilgrimEnrollment $r) => $r->kloter_role === 'KAROM' ? 'success' : 'gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('kloter_role')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'KAROM' => 'Ketua Rombongan',
                        'KARU' => 'Ketua Regu',
                        default => 'Jemaah',
                    })
                    ->color(fn (?string $state) => match ($state) {
                        'KAROM' => 'success',
                        'KARU' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('pilgrim.no_porsi')
                    ->label('No. Porsi')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('pilgrim.full_name')
                    ->label('Nama Jemaah')
                    ->searchable()
                    ->weight('bold')
                    ->description(function (PilgrimEnrollment $r): string {
                        $parts = [];
                        if ($r->pilgrim?->district?->name) {
                            $parts[] = $r->pilgrim->district->name . ($r->pilgrim?->subdistrict?->name ? ' / ' . $r->pilgrim->subdistrict->name : '');
                        }
                        if ($r->pilgrim?->familyGroup?->group_code) {
                            $parts[] = 'Kel: ' . $r->pilgrim->familyGroup->group_code;
                        }

                        return implode(' • ', $parts) ?: '-';
                    }),
                Tables\Columns\TextColumn::make('quota_category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state === 'CADANGAN' ? 'Cadangan' : str_replace('_', ' ', (string) $state))
                    ->color(fn (?string $state) => $state === 'CADANGAN' ? 'warning' : 'primary'),
                Tables\Columns\TextColumn::make('business_class_priority')
                    ->label('Kelas Bisnis (E.6)')
                    ->badge()
                    ->placeholder('-')
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'LANSIA' => 'Lansia',
                        'DISABILITAS' => 'Disabilitas',
                        'RESTI' => 'Resti',
                        'PENDAMPING' => 'Pendamping (1 org)',
                        default => null,
                    })
                    ->description(fn (PilgrimEnrollment $r) => $r->business_class_priority === 'PENDAMPING' && $r->businessClassCompanionFor?->pilgrim
                        ? 'Dampingi: ' . $r->businessClassCompanionFor->pilgrim->full_name
                        : null)
                    ->color(fn (?string $state) => match ($state) {
                        'DISABILITAS' => 'danger',
                        'RESTI' => 'warning',
                        'LANSIA' => 'info',
                        'PENDAMPING' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('nusuk_card_status')
                    ->label('Kartu Nusuk (OSS)')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'DIDISTRIBUSIKAN_OSS' => 'Diterima (OSS)',
                        'TERBIT' => 'Terbit',
                        default => 'Belum',
                    })
                    ->color(fn (?string $state) => match ($state) {
                        'DIDISTRIBUSIKAN_OSS' => 'success',
                        'TERBIT' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('kbihu.name')
                    ->label('KBIHU')
                    ->toggleable(),
                Tables\Columns\ToggleColumn::make('has_suitcase')
                    ->label('Koper')
                    ->disabled(fn () => ! (auth()->user()?->canManageOperations() ?? false))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\ToggleColumn::make('has_uniform')
                    ->label('Seragam')
                    ->disabled(fn () => ! (auth()->user()?->canManageOperations() ?? false))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\ToggleColumn::make('has_bracelet')
                    ->label('Gelang')
                    ->disabled(fn () => ! (auth()->user()?->canManageOperations() ?? false))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\ToggleColumn::make('has_manasik_book')
                    ->label('Manasik')
                    ->disabled(fn (PilgrimEnrollment $record) => $record->isCadangan() || ! (auth()->user()?->canManageOperations() ?? false))
                    ->tooltip(fn (PilgrimEnrollment $record) => $record->isCadangan() ? 'Tidak berlaku bagi Jemaah Cadangan' : null)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('kafilah')
                    ->label('Kafilah / Group')
                    ->options([1 => 'Kafilah 1', 2 => 'Kafilah 2', 3 => 'Kafilah 3', 4 => 'Kafilah 4', 5 => 'Kafilah 5']),
                Tables\Filters\SelectFilter::make('rombongan')
                    ->label('Rombongan')
                    ->options(collect(range(1, 10))->mapWithKeys(fn ($n) => [(string) $n => "Rombongan {$n}"])->all()),
                Tables\Filters\SelectFilter::make('kloter_role')
                    ->label('Peran Kloter')
                    ->options([
                        'KAROM' => 'Ketua Rombongan (Karom)',
                        'KARU' => 'Ketua Regu (Karu)',
                        'JEMAAH' => 'Jemaah',
                    ]),
                Tables\Filters\SelectFilter::make('business_class_priority')
                    ->label('Prioritas Kelas Bisnis (E.6)')
                    ->options([
                        'LANSIA' => 'Lansia',
                        'DISABILITAS' => 'Disabilitas',
                        'RESTI' => 'Resiko Tinggi (Resti)',
                        'PENDAMPING' => 'Pendamping (1 orang)',
                    ]),
                Tables\Filters\SelectFilter::make('nusuk_card_status')
                    ->label('Kartu Nusuk Masar (OSS)')
                    ->options([
                        'BELUM' => 'Belum Terbit',
                        'TERBIT' => 'Sudah Terbit',
                        'DIDISTRIBUSIKAN_OSS' => 'Didistribusikan di OSS',
                    ]),
            ])
            ->headerActions([
                Tables\Actions\Action::make('auto_fill_pilgrims')
                    ->label('Isi Jemaah Siap Berangkat')
                    ->icon('heroicon-o-user-group')
                    ->color('primary')
                    ->visible(fn () => ! $this->getOwnerRecord()->isPramanifestFinal() && (auth()->user()?->canManageOperations() ?? false))
                    ->modalHeading('Masukkan Otomatis Jemaah ke Kloter (Batas Seat SE-3/PL/2026 E.7.f)')
                    ->modalDescription(function (): string {
                        $kloter = $this->getOwnerRecord();
                        $max = $kloter->maxPilgrimSeats();
                        $cur = $kloter->enrollments()->count();
                        $rem = max(0, $max - $cur);

                        return "Kapasitas maksimal jemaah kloter ini adalah {$max} orang (sisa kursi: {$rem})."
                            . ($kloter->is_last_kloter ? ' Karena ini Kloter Terakhir, Jemaah Mutasi Masuk & Tertunda kloter sebelumnya akan diprioritaskan (E.1.c).' : '');
                    })
                    ->form([
                        Forms\Components\Toggle::make('only_lunas')
                            ->label('Hanya jemaah yang sudah LUNAS BPIH')
                            ->default(true),
                        Forms\Components\Toggle::make('include_cadangan')
                            ->label('Sertakan Jemaah Cadangan (jika sudah siap berangkat)')
                            ->default(false),
                        Forms\Components\TextInput::make('max_add')
                            ->label('Batasi Jumlah Tambahan (Opsional)')
                            ->numeric()
                            ->placeholder('Kosongkan untuk isi hingga sisa kursi maksimal'),
                    ])
                    ->action(function (array $data) {
                        $res = app(PramanifestService::class)->autoAssignEligiblePilgrims($this->getOwnerRecord(), [
                            'only_lunas' => (bool) ($data['only_lunas'] ?? true),
                            'include_cadangan' => (bool) ($data['include_cadangan'] ?? false),
                            'max_add' => $data['max_add'] ?? null,
                        ]);

                        Notification::make()
                            ->title("{$res['added']} Jemaah Dimasukkan ke Kloter")
                            ->body("Total terisi sekarang: {$res['current_count']} / {$res['max_seats']} seat jemaah." . ($res['skipped_capacity'] > 0 ? " {$res['skipped_capacity']} kandidat lain tidak dimasukkan karena kapasitas penuh." : ''))
                            ->success()
                            ->send();

                        $this->dispatch('pramanifest-updated');
                    }),

                Tables\Actions\Action::make('add_ready_pilgrims')
                    ->label('Tambah Manual')
                    ->icon('heroicon-o-user-plus')
                    ->color('gray')
                    ->visible(fn () => ! $this->getOwnerRecord()->isPramanifestFinal() && (auth()->user()?->canManageOperations() ?? false))
                    ->form([
                        Forms\Components\Select::make('enrollment_ids')
                            ->label('Pilih Jemaah (Berhak Lunas, Belum Berkloter)')
                            ->multiple()
                            ->searchable()
                            ->options(fn () => PilgrimEnrollment::with(['pilgrim', 'payment'])
                                ->where('hajj_season_id', $this->getOwnerRecord()->hajj_season_id)
                                ->where('is_eligible_repayment', true)
                                ->notMutatedOut()
                                ->whereIn('departure_status', ['BERANGKAT', 'BELUM_KONFIRMASI'])
                                ->whereNull('kloter_id')
                                ->get()
                                ->mapWithKeys(fn ($e) => [
                                    $e->id => "{$e->pilgrim?->no_porsi} — {$e->pilgrim?->full_name}"
                                        . ($e->isCadangan() ? ' [CADANGAN]' : '')
                                        . ($e->payment?->payment_status === 'LUNAS' ? ' [LUNAS]' : ''),
                                ]))
                            ->required(),
                        Forms\Components\Select::make('rombongan')
                            ->label('Nomor Rombongan')
                            ->options(fn () => collect(range(1, (int) ($this->getOwnerRecord()->total_rombongan ?: 10)))->mapWithKeys(fn ($n) => [(string) $n => "Rombongan {$n} (Kafilah " . PramanifestService::kafilahForRombongan($n) . ')'])->all())
                            ->default('1')
                            ->required(),
                        Forms\Components\Select::make('regu')
                            ->label('Nomor Regu (Maks. 11 orang)')
                            ->options(['1' => 'Regu 1', '2' => 'Regu 2', '3' => 'Regu 3', '4' => 'Regu 4'])
                            ->default('1')
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $kloter = $this->getOwnerRecord();
                        $max = $kloter->maxPilgrimSeats();
                        $cur = $kloter->enrollments()->count();
                        $adding = count($data['enrollment_ids']);

                        if (($cur + $adding) > $max) {
                            Notification::make()
                                ->title('Melebihi Batas Seat Pramanifest (E.7.f)')
                                ->body("Sisa kursi jemaah hanya " . max(0, $max - $cur) . " dari maksimal {$max} seat.")
                                ->danger()
                                ->send();

                            return;
                        }

                        $romb = (int) $data['rombongan'];
                        PilgrimEnrollment::whereIn('id', $data['enrollment_ids'])->update([
                            'kloter_id' => $kloter->id,
                            'kloter' => $kloter->code,
                            'kafilah' => PramanifestService::kafilahForRombongan($romb),
                            'rombongan' => (string) $romb,
                            'regu' => (string) $data['regu'],
                            'kloter_role' => 'JEMAAH',
                        ]);

                        Notification::make()->title("{$adding} jemaah berhasil ditambahkan ke kloter")->success()->send();
                        $this->dispatch('pramanifest-updated');
                    }),

                Tables\Actions\Action::make('auto_arrange')
                    ->label('Susun Otomatis Pramanifest (SE-3/2026)')
                    ->icon('heroicon-o-squares-2x2')
                    ->color('info')
                    ->visible(fn () => ! $this->getOwnerRecord()->isPramanifestFinal() && (auth()->user()?->canManageOperations() ?? false))
                    ->modalHeading('Susun Otomatis Pramanifest Sesuai SE-3/PL/2026')
                    ->modalDescription('Menyusun Kafilah (maks 94), Rombongan (maks 45 termasuk 1 Karom), dan Regu (maks 11 termasuk 1 Karu) dengan memprioritaskan: (a) Suami-Istri, (b) Anak-Orang Tua Kandung, (c) Saudara Kandung, (d) Wilayah (Kecamatan/Kelurahan), dan (e) KBIHU.')
                    ->form([
                        Forms\Components\Select::make('start_rombongan')
                            ->label('Mulai dari Nomor Rombongan')
                            ->options(fn () => collect(range(1, (int) ($this->getOwnerRecord()->total_rombongan ?: 10)))->mapWithKeys(fn ($n) => [$n => "Rombongan {$n} (Kafilah " . PramanifestService::kafilahForRombongan($n) . ')'])->all())
                            ->default(1)
                            ->helperText('Jika kloter gabungan Kab/Kota dan Kota Pasuruan mendapat jatah mulai Rombongan tertentu, pilih di sini.')
                            ->required(),
                        Forms\Components\Radio::make('spread_mode')
                            ->label('Pola Distribusi Rombongan')
                            ->options([
                                'compact' => 'Isi Berurutan Maksimal (≤45/Romb) — cocok untuk alokasi Kota Pasuruan (219 jemaah = 5 Rombongan)',
                                'spread' => 'Bagi Rata ke Seluruh Rombongan Tersedia — cocok untuk 1 Kloter penuh',
                            ])
                            ->default('compact')
                            ->required(),
                        Forms\Components\Toggle::make('auto_assign_leaders')
                            ->label('Tunjuk Otomatis 1 Karom/Rombongan & 1 Karu/Regu (non-lansia/non-resti)')
                            ->default(true),
                        Forms\Components\Toggle::make('auto_flag_business_class')
                            ->label('Deteksi Otomatis Prioritas Kursi Kelas Bisnis (E.6: Lansia, Disabilitas, Resti + 1 Pendamping)')
                            ->default(true),
                    ])
                    ->action(function (array $data) {
                        $res = app(PramanifestService::class)->autoArrangePramanifest(
                            kloter: $this->getOwnerRecord(),
                            startRombongan: (int) ($data['start_rombongan'] ?? 1),
                            spreadAcrossAllRombongan: ($data['spread_mode'] ?? 'compact') === 'spread',
                            autoAssignLeaders: (bool) ($data['auto_assign_leaders'] ?? true),
                            autoFlagBusinessClass: (bool) ($data['auto_flag_business_class'] ?? true),
                        );

                        Notification::make()
                            ->title('Pramanifest Berhasil Disusun Sesuai SE-3/PL/2026')
                            ->body("{$res['total_arranged']} jemaah ditempatkan ke {$res['kafilah_used']} Kafilah / {$res['rombongan_used']} Rombongan • Karom: {$res['karom_assigned']} • Karu: {$res['karu_assigned']} • Prioritas Kelas Bisnis: {$res['business_class_count']}.")
                            ->success()
                            ->send();

                        $this->dispatch('pramanifest-updated');
                    }),

                Tables\Actions\Action::make('detect_business_class')
                    ->label('Deteksi Kelas Bisnis (E.6)')
                    ->icon('heroicon-o-sparkles')
                    ->color('warning')
                    ->visible(fn () => (auth()->user()?->canManageOperations() ?? false))
                    ->requiresConfirmation()
                    ->modalHeading('Deteksi Otomatis Prioritas Kursi Kelas Bisnis (E.6)')
                    ->modalDescription('Mendeteksi jemaah Lansia (≥65 thn / P.Lansia), Disabilitas, Resiko Tinggi (Resti), serta maksimal 1 orang pendamping per kategori sesuai SE-3/PL/2026 E.6.')
                    ->action(function () {
                        $count = app(PramanifestService::class)->autoDetectBusinessClassPriorities($this->getOwnerRecord());
                        Notification::make()
                            ->title("Prioritas Kelas Bisnis Diperbarui ({$count} Jemaah)")
                            ->success()
                            ->send();
                        $this->dispatch('pramanifest-updated');
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('edit_assignment')
                    ->label('Atur')
                    ->icon('heroicon-m-adjustments-horizontal')
                    ->color('info')
                    ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                    ->form(function (PilgrimEnrollment $record): array {
                        $isFinal = $this->getOwnerRecord()->isPramanifestFinal();
                        $totalRomb = (int) ($this->getOwnerRecord()->total_rombongan ?: 10);

                        return [
                            Forms\Components\Grid::make(3)->schema([
                                Forms\Components\Select::make('rombongan')
                                    ->label('Rombongan')
                                    ->options(collect(range(1, $totalRomb))->mapWithKeys(fn ($n) => [(string) $n => "Romb. {$n} (Kaf. " . PramanifestService::kafilahForRombongan($n) . ')'])->all())
                                    ->default($record->rombongan)
                                    ->disabled($isFinal)
                                    ->required(),
                                Forms\Components\Select::make('regu')
                                    ->label('Regu (Kosong jika Karom)')
                                    ->options(['1' => 'Regu 1', '2' => 'Regu 2', '3' => 'Regu 3', '4' => 'Regu 4'])
                                    ->default($record->regu)
                                    ->placeholder('Kosong (khusus Karom)')
                                    ->disabled($isFinal),
                                Forms\Components\Select::make('kloter_role')
                                    ->label('Peran Organisasi')
                                    ->options([
                                        'JEMAAH' => 'Jemaah',
                                        'KARU' => 'Ketua Regu (Karu)',
                                        'KAROM' => 'Ketua Rombongan (Karom)',
                                    ])
                                    ->default($record->kloter_role ?: 'JEMAAH')
                                    ->disabled($isFinal)
                                    ->required(),
                            ]),
                            Forms\Components\Grid::make(2)->schema([
                                Forms\Components\Select::make('business_class_priority')
                                    ->label('Prioritas Kelas Bisnis (E.6)')
                                    ->options([
                                        'LANSIA' => 'a. Jemaah Haji Lansia',
                                        'DISABILITAS' => 'b. Jemaah dengan Disabilitas',
                                        'RESTI' => 'c. Jemaah Resiko Tinggi (Resti)',
                                        'PENDAMPING' => 'd. Pendamping (Maks. 1 orang)',
                                    ])
                                    ->placeholder('Tidak Prioritas')
                                    ->default($record->business_class_priority),
                                Forms\Components\Select::make('nusuk_card_status')
                                    ->label('Kartu Nusuk Masar — OSS (E.7.c)')
                                    ->options([
                                        'BELUM' => 'Belum Terbit',
                                        'TERBIT' => 'Sudah Terbit',
                                        'DIDISTRIBUSIKAN_OSS' => 'Didistribusikan di Asrama Haji (OSS)',
                                    ])
                                    ->default($record->nusuk_card_status ?: 'BELUM')
                                    ->required(),
                            ]),
                            Forms\Components\Grid::make(3)->schema([
                                Forms\Components\Toggle::make('is_disability')
                                    ->label('Disabilitas (E.6.b)')
                                    ->default((bool) $record->is_disability),
                                Forms\Components\Toggle::make('is_resti')
                                    ->label('Resiko Tinggi / Resti (E.6.c)')
                                    ->default((bool) $record->is_resti),
                                Forms\Components\Toggle::make('is_delayed_prev_kloter')
                                    ->label('Tertunda Kloter Sebelumnya (E.1.c)')
                                    ->default((bool) $record->is_delayed_prev_kloter),
                            ]),
                        ];
                    })
                    ->action(function (PilgrimEnrollment $record, array $data) {
                        $isFinal = $this->getOwnerRecord()->isPramanifestFinal();
                        $updates = [
                            'business_class_priority' => $data['business_class_priority'] ?: null,
                            'nusuk_card_status' => $data['nusuk_card_status'] ?? 'BELUM',
                            'nusuk_distributed_at' => ($data['nusuk_card_status'] ?? null) === 'DIDISTRIBUSIKAN_OSS'
                                ? ($record->nusuk_distributed_at ?? now())
                                : null,
                            'is_disability' => (bool) ($data['is_disability'] ?? false),
                            'is_resti' => (bool) ($data['is_resti'] ?? false),
                            'is_delayed_prev_kloter' => (bool) ($data['is_delayed_prev_kloter'] ?? false),
                        ];

                        if (! $isFinal) {
                            $romb = (int) $data['rombongan'];
                            $role = (string) ($data['kloter_role'] ?? 'JEMAAH');
                            $updates['kafilah'] = PramanifestService::kafilahForRombongan($romb);
                            $updates['rombongan'] = (string) $romb;
                            $updates['kloter_role'] = $role;
                            $updates['regu'] = $role === 'KAROM' ? null : ($data['regu'] ?: '1');
                        }

                        $record->update($updates);
                        Notification::make()->title('Data pramanifest jemaah diperbarui')->success()->send();
                        $this->dispatch('pramanifest-updated');
                    }),

                Tables\Actions\Action::make('remove_from_kloter')
                    ->label('Keluarkan')
                    ->icon('heroicon-m-x-mark')
                    ->color('danger')
                    ->visible(fn () => ! $this->getOwnerRecord()->isPramanifestFinal() && (auth()->user()?->canManageOperations() ?? false))
                    ->requiresConfirmation()
                    ->action(function (PilgrimEnrollment $record) {
                        $record->update([
                            'kloter_id' => null,
                            'kloter' => null,
                            'kafilah' => null,
                            'rombongan' => null,
                            'regu' => null,
                            'kloter_role' => 'JEMAAH',
                            'seat_order' => null,
                            'business_class_priority' => null,
                            'business_class_companion_for_id' => null,
                        ]);
                        Notification::make()->title('Jemaah dikeluarkan dari kloter')->warning()->send();
                        $this->dispatch('pramanifest-updated');
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('mark_nusuk_oss')
                        ->label('Kartu Nusuk: Didistribusikan OSS (E.7.c)')
                        ->icon('heroicon-m-identification')
                        ->color('success')
                        ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                        ->action(function (Collection $records) {
                            $records->each->update([
                                'nusuk_card_status' => 'DIDISTRIBUSIKAN_OSS',
                                'nusuk_distributed_at' => now(),
                            ]);
                            Notification::make()->title($records->count() . ' Kartu Nusuk Masar ditandai didistribusikan di OSS')->success()->send();
                            $this->dispatch('pramanifest-updated');
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('mark_nusuk_issued')
                        ->label('Kartu Nusuk: Sudah Terbit')
                        ->icon('heroicon-m-check-circle')
                        ->color('info')
                        ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                        ->action(function (Collection $records) {
                            $records->each->update(['nusuk_card_status' => 'TERBIT']);
                            Notification::make()->title($records->count() . ' Kartu Nusuk Masar ditandai Terbit')->info()->send();
                            $this->dispatch('pramanifest-updated');
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('mark_logistics_complete')
                        ->label('Tandai Semua Logistik Lengkap')
                        ->icon('heroicon-m-check-badge')
                        ->color('success')
                        ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                        ->action(function (Collection $records) {
                            $records->each(function (PilgrimEnrollment $record): void {
                                $record->update([
                                    'has_suitcase' => true,
                                    'has_uniform' => true,
                                    'has_bracelet' => true,
                                    'has_manasik_book' => ! $record->isCadangan(),
                                    'suitcase_status' => 'Lengkap',
                                ]);
                            });
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('bulk_remove_from_kloter')
                        ->label('Keluarkan Terpilih dari Kloter')
                        ->icon('heroicon-m-trash')
                        ->color('danger')
                        ->visible(fn () => ! $this->getOwnerRecord()->isPramanifestFinal() && (auth()->user()?->canManageOperations() ?? false))
                        ->requiresConfirmation()
                        ->action(function (Collection $records) {
                            $records->each->update([
                                'kloter_id' => null,
                                'kloter' => null,
                                'kafilah' => null,
                                'rombongan' => null,
                                'regu' => null,
                                'kloter_role' => 'JEMAAH',
                                'seat_order' => null,
                                'business_class_priority' => null,
                                'business_class_companion_for_id' => null,
                            ]);
                            Notification::make()->title($records->count() . ' jemaah dikeluarkan dari kloter')->warning()->send();
                            $this->dispatch('pramanifest-updated');
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}
