<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MitigationCaseResource\Pages;
use App\Models\MitigationCase;
use App\Models\MitigationLog;
use App\Models\MitigationRule;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MitigationCaseResource extends Resource
{
    protected static ?string $model = MitigationCase::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationGroup = 'Monitoring & Mitigasi';

    protected static ?string $navigationLabel = 'Kasus Mitigasi';

    protected static ?string $modelLabel = 'Kasus Mitigasi';

    protected static ?string $pluralModelLabel = 'Manajemen Kasus Mitigasi';

    protected static ?int $navigationSort = 2;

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

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()
            ->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH'])
            ->whereIn('severity', ['CRITICAL', 'HIGH'])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['enrollment.pilgrim.district', 'enrollment.kbihu', 'assignee'])
            ->whereHas('enrollment', fn (Builder $q) => $q->forUser(auth()->user()));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Detail Kasus Mitigasi')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('enrollment_id')
                        ->label('Jamaah')
                        ->relationship('enrollment', 'id')
                        ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->pilgrim?->no_porsi} — {$record->pilgrim?->full_name}")
                        ->searchable()
                        ->required(),
                    Forms\Components\TextInput::make('rule_code')
                        ->label('Kode Aturan')
                        ->default('MANUAL')
                        ->required(),
                    Forms\Components\Select::make('category')
                        ->label('Kategori Risiko')
                        ->options([
                            'KESEHATAN' => 'Kesehatan / Istithaah',
                            'DOKUMEN_VISA' => 'Dokumen & BioVisa',
                            'PELUNASAN' => 'Pelunasan BPIH & DAM',
                            'KUALITAS_DATA' => 'Kualitas Data (NIK/HP)',
                            'LANSIA_PENDAMPINGAN' => 'Pendamping Lansia',
                            'KELUARGA_MAHRAM' => 'Keluarga & Mahram',
                        ])
                        ->required(),
                    Forms\Components\Select::make('severity')
                        ->label('Tingkat Prioritas')
                        ->options([
                            'CRITICAL' => 'Kritis',
                            'HIGH' => 'Tinggi',
                            'MEDIUM' => 'Sedang',
                            'LOW' => 'Rendah',
                        ])
                        ->required(),
                    Forms\Components\TextInput::make('title')
                        ->label('Judul Masalah')
                        ->required()
                        ->columnSpanFull(),
                    Forms\Components\Textarea::make('description')
                        ->label('Deskripsi & Rekomendasi Aksi')
                        ->columnSpanFull(),
                    Forms\Components\Select::make('status')
                        ->label('Status Penanganan')
                        ->options([
                            'OPEN' => 'Open',
                            'IN_PROGRESS' => 'Sedang Ditangani',
                            'WAITING_JAMAAH' => 'Menunggu Respon Jamaah',
                            'RESOLVED' => 'Selesai (Resolved)',
                            'CLOSED' => 'Ditutup',
                        ])
                        ->required(),
                    Forms\Components\Select::make('assigned_to')
                        ->label('Petugas Penanggung Jawab')
                        ->options(User::where('is_active', true)->pluck('name', 'id'))
                        ->searchable(),
                    Forms\Components\DatePicker::make('due_date')
                        ->label('Target Penyelesaian'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('severity')
                    ->label('Prioritas')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'CRITICAL' => 'danger',
                        'HIGH' => 'warning',
                        'MEDIUM' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('enrollment.pilgrim.no_porsi')
                    ->label('No. Porsi')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('enrollment.pilgrim.full_name')
                    ->label('Nama Jamaah')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (MitigationCase $r) => $r->enrollment?->kbihu?->name ?? 'Tanpa KBIHU'),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('rule_code')
                    ->label('Kode Aturan')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Masalah Mitigasi')
                    ->wrap()
                    ->description(fn (MitigationCase $r) => $r->description),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'OPEN' => 'danger',
                        'IN_PROGRESS' => 'warning',
                        'WAITING_JAMAAH' => 'info',
                        'RESOLVED', 'CLOSED' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('assignee.name')
                    ->label('PIC')
                    ->placeholder('Belum ditugaskan'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('severity')
                    ->label('Prioritas')
                    ->options([
                        'CRITICAL' => 'Kritis',
                        'HIGH' => 'Tinggi',
                        'MEDIUM' => 'Sedang',
                        'LOW' => 'Rendah',
                    ]),
                Tables\Filters\SelectFilter::make('category')
                    ->label('Kategori')
                    ->options([
                        'KESEHATAN' => 'Kesehatan / Istithaah',
                        'DOKUMEN_VISA' => 'Dokumen & BioVisa',
                        'PELUNASAN' => 'Pelunasan BPIH & DAM',
                        'KUALITAS_DATA' => 'Kualitas Data',
                        'LANSIA_PENDAMPINGAN' => 'Pendamping Lansia',
                        'KELUARGA_MAHRAM' => 'Keluarga & Mahram',
                    ]),
                Tables\Filters\SelectFilter::make('rule_code')
                    ->label('Aturan Mitigasi')
                    ->options(fn () => MitigationRule::orderBy('rule_code')
                        ->get()
                        ->mapWithKeys(fn (MitigationRule $r) => [$r->rule_code => "{$r->rule_code} — {$r->name}"])
                        ->all())
                    ->searchable()
                    ->multiple(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'OPEN' => 'Open',
                        'IN_PROGRESS' => 'Sedang Ditangani',
                        'WAITING_JAMAAH' => 'Menunggu Jamaah',
                        'RESOLVED' => 'Selesai',
                        'CLOSED' => 'Ditutup',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('followup')
                    ->label('Tindak Lanjut')
                    ->icon('heroicon-m-pencil-square')
                    ->color('primary')
                    ->visible(fn () => auth()->user()?->canFollowUpMitigation() ?? false)
                    ->form([
                        Forms\Components\Select::make('action_type')
                            ->label('Jenis Aksi')
                            ->options([
                                'WHATSAPP' => 'Konfirmasi WhatsApp',
                                'CALL' => 'Telepon Jamaah',
                                'COORDINATION_KBIHU' => 'Koordinasi KBIHU',
                                'VISIT' => 'Kunjungan Lapangan / KUA',
                                'DOCUMENT_UPLOAD' => 'Perbaikan / Upload Dokumen',
                                'STATUS_CHANGE' => 'Pembaruan Status',
                            ])
                            ->default('WHATSAPP')
                            ->required(),
                        Forms\Components\Select::make('new_status')
                            ->label('Ubah Status Tiket')
                            ->options([
                                'IN_PROGRESS' => 'Sedang Ditangani',
                                'WAITING_JAMAAH' => 'Menunggu Respon Jamaah',
                                'RESOLVED' => 'Selesai (Resolved)',
                                'CLOSED' => 'Ditutup',
                            ])
                            ->default('IN_PROGRESS')
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan Hasil Tindak Lanjut')
                            ->required(),
                    ])
                    ->action(function (MitigationCase $record, array $data) {
                        MitigationLog::create([
                            'mitigation_case_id' => $record->id,
                            'user_id' => auth()->id(),
                            'action_type' => $data['action_type'],
                            'notes' => $data['notes'],
                        ]);

                        $updates = ['status' => $data['new_status'], 'assigned_to' => $record->assigned_to ?? auth()->id()];
                        if (in_array($data['new_status'], ['RESOLVED', 'CLOSED'], true)) {
                            $updates['resolved_at'] = now();
                            $updates['resolved_by'] = auth()->id();
                        }
                        $record->update($updates);

                        Notification::make()
                            ->title('Log tindak lanjut berhasil disimpan')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('whatsapp')
                    ->label('WA')
                    ->icon('heroicon-m-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->visible(fn (MitigationCase $r) => filled($r->enrollment?->pilgrim?->whatsapp_url))
                    ->url(fn (MitigationCase $r) => $r->enrollment->pilgrim->whatsapp_url . '?text=' . urlencode("Assalamu'alaikum Bapak/Ibu {$r->enrollment->pilgrim->full_name} (No. Porsi {$r->enrollment->pilgrim->no_porsi}), kami dari Kemenhaj Kota Pasuruan menginformasikan tindak lanjut: {$r->title}."))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMitigationCases::route('/'),
            'create' => Pages\CreateMitigationCase::route('/create'),
            'edit' => Pages\EditMitigationCase::route('/{record}/edit'),
        ];
    }
}
