<?php

namespace App\Filament\Resources\PilgrimResource\RelationManagers;

use App\Models\PilgrimFile;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\URL;

class FilesRelationManager extends RelationManager
{
    protected static string $relationship = 'files';

    protected static ?string $title = 'Brankas Dokumen Digital (Privat)';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('document_type')
                ->label('Jenis Dokumen')
                ->options([
                    'KTP' => 'Scan KTP',
                    'KK' => 'Kartu Keluarga (KK)',
                    'PASPOR_ID' => 'Halaman ID Paspor',
                    'ENDORSEMENT' => 'Halaman Endorsement Paspor',
                    'BUKTI_LUNAS' => 'Bukti Pelunasan BPIH',
                    'SUKET_KANWIL' => 'Surat Keterangan (Suket) Kanwil',
                    'FOTO_PASPOR' => 'Pas Foto Resmi',
                    'DOKUMEN_MAHRAM' => 'Dokumen Penggabungan Mahram',
                    'SURAT_MUTASI' => 'Surat Mutasi Domisili',
                    'LAINNYA' => 'Dokumen Lainnya',
                ])
                ->required(),
            Forms\Components\TextInput::make('title')->label('Judul Berkas')->required(),
            Forms\Components\FileUpload::make('file_path')
                ->label('File PDF / Gambar (Tersimpan Privat)')
                ->disk('local')
                ->directory('private/vault')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(10240)
                ->required()
                ->columnSpanFull(),
            Forms\Components\Toggle::make('is_verified')->label('Berkas Terverifikasi'),
            Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('document_type')->label('Jenis')->badge()->color('info'),
                Tables\Columns\TextColumn::make('title')->label('Judul Berkas')->weight('bold'),
                Tables\Columns\IconColumn::make('is_verified')->label('Terverifikasi')->boolean(),
                Tables\Columns\TextColumn::make('uploader.name')->label('Diunggah Oleh')->placeholder('-'),
                Tables\Columns\TextColumn::make('created_at')->label('Tanggal')->dateTime('d/m/Y H:i'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Unggah Dokumen')
                    ->visible(fn () => auth()->user()?->canFollowUpMitigation() ?? false)
                    ->mutateFormDataUsing(function (array $data) {
                        $data['uploaded_by'] = auth()->id();
                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('preview')
                    ->label('Buka / Unduh')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->color('primary')
                    ->url(fn (PilgrimFile $record) => URL::temporarySignedRoute('private.files.show', now()->addMinutes(30), ['file' => $record->id]))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make()->visible(fn () => auth()->user()?->canManageOperations() ?? false),
                Tables\Actions\DeleteAction::make()->visible(fn () => auth()->user()?->canManageOperations() ?? false),
            ]);
    }
}
