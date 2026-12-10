<?php

namespace App\Filament\Resources\KloterResource\RelationManagers;

use App\Models\PilgrimEnrollment;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    protected static ?string $title = 'Daftar Jamaah Kloter, Rombongan/Regu & Checklist Logistik';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('rombongan')->label('Romb.')->badge()->color('info')->sortable(),
                Tables\Columns\TextColumn::make('regu')->label('Regu')->badge()->color('gray')->sortable(),
                Tables\Columns\TextColumn::make('pilgrim.no_porsi')->label('No. Porsi')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('pilgrim.full_name')->label('Nama Jamaah')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('quota_category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state === 'CADANGAN' ? 'Cadangan (Fleksibel)' : str_replace('_', ' ', (string) $state))
                    ->color(fn (?string $state) => $state === 'CADANGAN' ? 'warning' : 'primary'),
                Tables\Columns\TextColumn::make('kbihu.name')->label('KBIHU'),
                Tables\Columns\ToggleColumn::make('has_suitcase')->label('Koper')->disabled(fn () => ! (auth()->user()?->canManageOperations() ?? false)),
                Tables\Columns\ToggleColumn::make('has_uniform')->label('Seragam')->disabled(fn () => ! (auth()->user()?->canManageOperations() ?? false)),
                Tables\Columns\ToggleColumn::make('has_bracelet')->label('Gelang')->disabled(fn () => ! (auth()->user()?->canManageOperations() ?? false)),
                Tables\Columns\ToggleColumn::make('has_manasik_book')
                    ->label('Manasik')
                    ->disabled(fn (PilgrimEnrollment $record) => $record->isCadangan() || ! (auth()->user()?->canManageOperations() ?? false))
                    ->tooltip(fn (PilgrimEnrollment $record) => $record->isCadangan() ? 'Tidak berlaku bagi Jamaah Cadangan' : null),
            ])
            ->headerActions([
                Tables\Actions\Action::make('add_ready_pilgrims')
                    ->label('Masukkan Jamaah ke Kloter')
                    ->icon('heroicon-o-user-plus')
                    ->color('primary')
                    ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                    ->form([
                        Forms\Components\Select::make('enrollment_ids')
                            ->label('Pilih Jamaah (Konfirmasi Berangkat, Belum Berkloter)')
                            ->multiple()
                            ->searchable()
                            ->options(fn () => PilgrimEnrollment::with('pilgrim')
                                ->where('hajj_season_id', $this->getOwnerRecord()->hajj_season_id)
                                ->where('departure_status', 'BERANGKAT')
                                ->whereNull('kloter_id')
                                ->get()
                                ->mapWithKeys(fn ($e) => [
                                    $e->id => "{$e->pilgrim?->no_porsi} — {$e->pilgrim?->full_name}"
                                        . ($e->isCadangan() ? ' [CADANGAN • Siap Kloter Manapun]' : ''),
                                ]))
                            ->required(),
                        Forms\Components\TextInput::make('rombongan')->label('Nomor Rombongan')->default('1')->required(),
                        Forms\Components\TextInput::make('regu')->label('Nomor Regu')->default('1')->required(),
                    ])
                    ->action(function (array $data) {
                        $kloter = $this->getOwnerRecord();
                        PilgrimEnrollment::whereIn('id', $data['enrollment_ids'])->update([
                            'kloter_id' => $kloter->id,
                            'kloter' => $kloter->code,
                            'rombongan' => $data['rombongan'],
                            'regu' => $data['regu'],
                        ]);
                        Notification::make()->title('Jamaah berhasil ditambahkan ke kloter')->success()->send();
                    }),
                Tables\Actions\Action::make('auto_arrange')
                    ->label('Susun Otomatis Rombongan (40) & Regu (10)')
                    ->icon('heroicon-o-squares-2x2')
                    ->color('info')
                    ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                    ->requiresConfirmation()
                    ->action(function () {
                        $kloter = $this->getOwnerRecord();
                        // Urutkan reguler berdasarkan family_group_id & kbihu_id agar pasangan/keluarga tetap 1 regu/rombongan;
                        // Jamaah Cadangan ditempatkan fleksibel mengisi slot kursi kloter yang tersedia.
                        $enrollments = $kloter->enrollments()
                            ->with('pilgrim')
                            ->get()
                            ->sortBy(fn ($e) => sprintf(
                                '%d-%06d-%06d-%s',
                                $e->isCadangan() ? 1 : 0,
                                $e->kbihu_id ?? 999999,
                                $e->pilgrim?->family_group_id ?? 999999,
                                $e->pilgrim?->no_porsi
                            ))
                            ->values();

                        foreach ($enrollments as $idx => $enr) {
                            $enr->update([
                                'rombongan' => (string) (intdiv($idx, 40) + 1),
                                'regu' => (string) (intdiv($idx, 10) + 1),
                            ]);
                        }
                        Notification::make()->title('Susunan Rombongan & Regu diperbarui (pasangan/keluarga dikelompokkan berdekatan)')->success()->send();
                    }),
            ])
            ->bulkActions([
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
                    }),
            ]);
    }
}
