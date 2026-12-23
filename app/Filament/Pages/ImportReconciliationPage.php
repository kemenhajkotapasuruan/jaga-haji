<?php

namespace App\Filament\Pages;

use App\Models\HajjSeason;
use App\Models\ImportBatch;
use App\Models\ImportColumnPreset;
use App\Services\Imports\ExcelImportRunnerService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ImportReconciliationPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?string $navigationGroup = 'Monitoring & Mitigasi';

    protected static ?string $navigationLabel = 'Import Excel Multi-Sheet';

    protected static ?string $title = 'Wizard Import & Rekonsiliasi Excel Multi-Sheet';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.import-reconciliation-page';

    public ?array $data = [];

    /** @var array<int, array<string, mixed>> */
    public array $lastResults = [];

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['super_admin', 'operator_phu'], true);
    }

    public function mount(): void
    {
        $this->form->fill([
            'hajj_season_id' => HajjSeason::active()?->id,
            'overwrite_identity' => false,
            'run_mitigation' => true,
            'sheet_mappings' => [],
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Wizard::make([
                    Forms\Components\Wizard\Step::make('1. Unggah File Excel / CSV')
                        ->description('Unggah file .xlsx, .xls, atau .csv (mendukung banyak sheet dalam 1 file)')
                        ->icon('heroicon-o-document-arrow-up')
                        ->schema([
                            Forms\Components\Select::make('hajj_season_id')
                                ->label('Target Musim Haji')
                                ->options(fn () => HajjSeason::orderByDesc('hijri_year')->pluck('name', 'id'))
                                ->required(),
                            Forms\Components\FileUpload::make('uploaded_file')
                                ->label('File Excel / CSV')
                                ->disk('local')
                                ->directory('imports/raw')
                                ->getUploadedFileNameForStorageUsing(
                                    fn (TemporaryUploadedFile $file): string => now()->format('Ymd_His') . '_' . $file->getClientOriginalName()
                                )
                                ->acceptedFileTypes([
                                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                    'application/vnd.ms-excel',
                                    'text/csv',
                                    'text/plain',
                                ])
                                ->maxSize(20480)
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, Forms\Set $set) {
                                    $this->detectSheets($state, $set);
                                }),
                        ]),

                    Forms\Components\Wizard\Step::make('2. Pemetaan Sheet & Opsi')
                        ->description('Tentukan sheet mana saja yang ingin diimpor beserta jenis sumber datanya')
                        ->icon('heroicon-o-table-cells')
                        ->schema([
                            Forms\Components\Repeater::make('sheet_mappings')
                                ->label('Daftar Sheet Terdeteksi')
                                ->addable(false)
                                ->deletable(false)
                                ->reorderable(false)
                                ->columns(4)
                                ->schema([
                                    Forms\Components\Toggle::make('enabled')
                                        ->label('Import Sheet Ini?')
                                        ->default(true),
                                    Forms\Components\TextInput::make('sheet_name')
                                        ->label('Nama Sheet')
                                        ->disabled()
                                        ->dehydrated(),
                                    Forms\Components\Select::make('source_type')
                                        ->label('Jenis Sumber Data')
                                        ->options(ExcelImportRunnerService::SOURCE_TYPES)
                                        ->placeholder('-- Pilih Jenis Data --')
                                        ->requiredIf('enabled', true)
                                        ->live(),
                                    Forms\Components\Select::make('preset_id')
                                        ->label('Preset Kolom (Opsional)')
                                        ->options(fn (Forms\Get $get) => ImportColumnPreset::when($get('source_type'), fn ($q, $t) => $q->where('source_type', $t))->pluck('name', 'id'))
                                        ->placeholder('Standar Bawaan'),
                                    Forms\Components\Hidden::make('sheet_index'),
                                ]),
                            Forms\Components\Section::make('Opsi Rekonsiliasi & Mitigasi')
                                ->columns(2)
                                ->compact()
                                ->schema([
                                    Forms\Components\Toggle::make('overwrite_identity')
                                        ->label('Timpa Nama/JK jika berbeda (Pelimpahan Porsi)')
                                        ->helperText('Jika dimatikan, perbedaan nama/JK tetap dicatat di log Anomali tanpa menimpa data lama.'),
                                    Forms\Components\Toggle::make('run_mitigation')
                                        ->label('Jalankan Radar Mitigasi Otomatis setelah import')
                                        ->default(true),
                                ]),
                        ]),

                    Forms\Components\Wizard\Step::make('3. Simulasi & Eksekusi')
                        ->description('Jalankan simulasi (Preview Anomali) atau simpan langsung ke database')
                        ->icon('heroicon-o-check-badge')
                        ->schema([
                            Forms\Components\Placeholder::make('summary_hint')
                                ->label('Siap Diproses')
                                ->content('Anda dapat menekan "Simulasi (Preview Anomali)" terlebih dahulu untuk mendeteksi duplikat No. Porsi, NIK rusak, atau konflik pelimpahan tanpa mengubah database utama, lalu menekan "Jalankan Import" untuk menyimpan.'),
                        ]),
                ])
                    ->skippable(false),
            ])
            ->statePath('data');
    }

    protected function detectSheets(mixed $state, Forms\Set $set): void
    {
        $path = $this->resolveUploadedFilePath($state);
        if (! $path || ! file_exists($path)) {
            $set('sheet_mappings', []);
            return;
        }

        try {
            $runner = app(ExcelImportRunnerService::class);
            $names = $runner->listSheetNames($path);
            $fileName = basename($path);
            $mappings = [];

            foreach ($names as $index => $sheetName) {
                $guessed = $runner->guessSourceType($sheetName, $fileName);
                $mappings[] = [
                    'enabled' => count($names) === 1 || $guessed !== null,
                    'sheet_index' => count($names) === 1 ? 0 : $sheetName,
                    'sheet_name' => $sheetName,
                    'source_type' => $guessed,
                ];
            }

            $set('sheet_mappings', $mappings);
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal membaca struktur sheet file')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function runPreview(): void
    {
        $this->executeImport(dryRun: true);
    }

    public function runCommit(): void
    {
        $this->executeImport(dryRun: false);
    }

    protected function executeImport(bool $dryRun): void
    {
        $state = $this->form->getState();
        $filePath = $this->resolveUploadedFilePath($state['uploaded_file'] ?? null);

        if (! $filePath || ! file_exists($filePath)) {
            Notification::make()->title('File belum terunggah atau tidak ditemukan')->danger()->send();
            return;
        }

        $selected = collect($state['sheet_mappings'] ?? [])
            ->filter(fn ($m) => ! empty($m['enabled']) && ! empty($m['source_type']))
            ->map(fn ($m) => [
                'sheet_index' => $m['sheet_index'],
                'source_type' => $m['source_type'],
                'preset_id' => $m['preset_id'] ?? null,
            ])
            ->values()
            ->all();

        if (empty($selected)) {
            Notification::make()
                ->title('Pilih minimal 1 sheet dan tentukan jenis sumber datanya')
                ->warning()
                ->send();
            return;
        }

        try {
            $runner = app(ExcelImportRunnerService::class);
            $batches = $runner->runWorkbook(
                absoluteFilePath: $filePath,
                originalFileName: basename($filePath),
                hajjSeasonId: (int) $state['hajj_season_id'],
                sheetMappings: $selected,
                userId: auth()->id(),
                overwriteIdentity: (bool) ($state['overwrite_identity'] ?? false),
                dryRun: $dryRun,
                runMitigationAfter: (bool) ($state['run_mitigation'] ?? true),
            );

            $this->lastResults = collect($batches)->map(fn (ImportBatch $b) => [
                'id' => $b->id,
                'source_type' => $b->source_type,
                'file_name' => $b->file_name,
                'total_rows' => $b->total_rows,
                'inserted_rows' => $b->inserted_rows,
                'updated_rows' => $b->updated_rows,
                'anomaly_rows' => $b->anomaly_rows,
                'status' => $b->status,
            ])->all();

            $modeLabel = $dryRun ? 'Simulasi (Preview)' : 'Import';
            $totalAnomalies = collect($batches)->sum('anomaly_rows');

            Notification::make()
                ->title("{$modeLabel} Selesai (" . count($batches) . ' sheet diproses)')
                ->body($totalAnomalies > 0
                    ? "Ditemukan {$totalAnomalies} anomali data. Periksa menu Riwayat Import untuk resolusi konflik."
                    : 'Seluruh baris bersih tanpa anomali.')
                ->color($totalAnomalies > 0 ? 'warning' : 'success')
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Terjadi kesalahan saat memproses file Excel')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    protected function resolveUploadedFilePath(mixed $state): ?string
    {
        if ($state instanceof TemporaryUploadedFile) {
            return $state->getRealPath();
        }

        if (is_array($state)) {
            $first = reset($state);
            if ($first instanceof TemporaryUploadedFile) {
                return $first->getRealPath();
            }
            if (is_string($first)) {
                return Storage::disk('local')->path($first);
            }
        }

        if (is_string($state) && $state !== '') {
            return Storage::disk('local')->path($state);
        }

        return null;
    }
}
