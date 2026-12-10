<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\District;
use App\Models\Kbihu;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $navigationGroup = 'Administrasi Sistem';

    protected static ?string $navigationLabel = 'Manajemen User';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Manajemen User & Role';

    protected static ?int $navigationSort = 1;

    public const ROLE_LABELS = [
        'super_admin' => 'Super Admin (Operator Kemenhaj)',
        'operator_phu' => 'Petugas / Verifikator PHU',
        'petugas_kua' => 'Petugas Lapangan / KUA Kecamatan',
        'admin_kbihu' => 'Admin KBIHU',
        'pimpinan' => 'Pimpinan (Read-Only)',
    ];

    public static function canAccess(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Identitas & Hak Akses Pengguna')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('email')
                        ->label('Email Login')
                        ->email()
                        ->unique(ignoreRecord: true)
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('password')
                        ->label('Password')
                        ->password()
                        ->revealable()
                        ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                        ->dehydrated(fn ($state) => filled($state))
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->helperText('Kosongkan saat edit jika tidak ingin mengganti password.'),
                    Forms\Components\TextInput::make('phone')
                        ->label('No. WhatsApp / HP')
                        ->maxLength(30),
                    Forms\Components\Select::make('role')
                        ->label('Role / Hak Akses')
                        ->options(self::ROLE_LABELS)
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Forms\Set $set) {
                            if ($state !== 'admin_kbihu') {
                                $set('kbihu_id', null);
                            }
                            if ($state !== 'petugas_kua') {
                                $set('district_id', null);
                            }
                        }),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Akun Aktif')
                        ->default(true)
                        ->inline(false),
                    Forms\Components\Select::make('kbihu_id')
                        ->label('Unit KBIHU (Khusus Admin KBIHU)')
                        ->options(fn () => Kbihu::orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->visible(fn (Forms\Get $get) => $get('role') === 'admin_kbihu')
                        ->required(fn (Forms\Get $get) => $get('role') === 'admin_kbihu'),
                    Forms\Components\Select::make('district_id')
                        ->label('Wilayah Kecamatan (Khusus Petugas KUA)')
                        ->options(fn () => District::orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->visible(fn (Forms\Get $get) => $get('role') === 'petugas_kua')
                        ->required(fn (Forms\Get $get) => $get('role') === 'petugas_kua'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('role')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => self::ROLE_LABELS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'super_admin' => 'danger',
                        'operator_phu' => 'primary',
                        'petugas_kua' => 'info',
                        'admin_kbihu' => 'warning',
                        'pimpinan' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('scope')
                    ->label('Cakupan Unit')
                    ->state(fn (User $record) => $record->kbihu?->name ?? ($record->district ? "Kec. {$record->district->name}" : 'Semua Kota Pasuruan')),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->label('Role')
                    ->options(self::ROLE_LABELS),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->after(function (User $record) {
                        $record->syncRoles([$record->role]);
                    }),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (User $record) => $record->id !== auth()->id()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageUsers::route('/'),
        ];
    }
}
