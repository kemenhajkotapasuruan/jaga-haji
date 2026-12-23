<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MitigationRuleResource\Pages;
use App\Models\MitigationRule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MitigationRuleResource extends Resource
{
    protected static ?string $model = MitigationRule::class;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationGroup = 'Administrasi Sistem';

    protected static ?string $navigationLabel = 'Aturan Mitigasi Dinamis';

    protected static ?string $modelLabel = 'Aturan Mitigasi';

    protected static ?string $pluralModelLabel = 'Konfigurasi Aturan Mitigasi';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('rule_code')
                ->label('Kode Aturan')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(30),
            Forms\Components\TextInput::make('name')
                ->label('Nama Aturan')
                ->required()
                ->maxLength(150),
            Forms\Components\Select::make('category')
                ->label('Kategori')
                ->options([
                    'KESEHATAN' => 'Kesehatan / Istithaah',
                    'DOKUMEN_VISA' => 'Dokumen & BioVisa',
                    'PELUNASAN' => 'Pelunasan BPIH & DAM',
                    'KUALITAS_DATA' => 'Kualitas Data',
                    'LANSIA_PENDAMPINGAN' => 'Lansia & Keluarga',
                ])
                ->required(),
            Forms\Components\Select::make('severity')
                ->label('Prioritas')
                ->options([
                    'CRITICAL' => 'Kritis',
                    'HIGH' => 'Tinggi',
                    'MEDIUM' => 'Sedang',
                    'LOW' => 'Rendah',
                ])
                ->required(),
            Forms\Components\TextInput::make('threshold_value')
                ->label('Nilai Ambang (Opsional)')
                ->numeric()
                ->helperText('Contoh: 65 (usia lansia pada MIT-LAN-01) atau 6 (bulan expired paspor pada MIT-DOK-03).'),
            Forms\Components\Toggle::make('is_active')
                ->label('Aktifkan Aturan')
                ->default(true)
                ->inline(false),
            Forms\Components\Textarea::make('description')
                ->label('Deskripsi & Rekomendasi')
                ->columnSpanFull(),
            Forms\Components\Textarea::make('wa_template')
                ->label('Template Pesan WhatsApp')
                ->helperText('Variabel: {nama}, {no_porsi}')
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('rule_code')->label('Kode')->badge()->color('gray')->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Nama Aturan')->searchable()->weight('bold')->wrap(),
                Tables\Columns\TextColumn::make('category')->label('Kategori')->badge()->color('info'),
                Tables\Columns\TextColumn::make('severity')
                    ->label('Prioritas')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'CRITICAL' => 'danger',
                        'HIGH' => 'warning',
                        'MEDIUM' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('threshold_value')->label('Ambang')->placeholder('-'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMitigationRules::route('/')];
    }
}
