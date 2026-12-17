<?php

namespace App\Filament\Pages;

use App\Models\District;
use App\Models\HajjSeason;
use App\Models\Kbihu;
use App\Models\MahramMerger;
use App\Models\PilgrimMutation;
use App\Services\Reports\ReportDataService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class ReportCenterPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-arrow-down';

    protected static ?string $navigationGroup = 'Monitoring & Mitigasi';

    protected static ?string $navigationLabel = 'Laporan & Ekspor';

    protected static ?string $title = 'Pusat Laporan & Ekspor (Excel / PDF)';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.report-center-page';

    public ?array $filters = [];

    public function mount(): void
    {
        $this->form->fill([
            'hajj_season_id' => HajjSeason::active()?->id,
            'mitigation_status' => 'ACTIVE_ONLY',
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Filter Laporan')
                    ->columns(3)
                    ->compact()
                    ->schema([
                        Forms\Components\Select::make('hajj_season_id')
                            ->label('Musim Haji')
                            ->options(fn () => HajjSeason::orderByDesc('hijri_year')->pluck('name', 'id'))
                            ->live(),
                        Forms\Components\Select::make('district_id')
                            ->label('Kecamatan')
                            ->options(fn () => District::orderBy('name')->pluck('name', 'id'))
                            ->placeholder('Semua Kecamatan')
                            ->visible(fn () => ! auth()->user()?->isPetugasKua())
                            ->live(),
                        Forms\Components\Select::make('kbihu_id')
                            ->label('KBIHU')
                            ->options(fn () => Kbihu::orderBy('name')->pluck('name', 'id'))
                            ->placeholder('Semua KBIHU')
                            ->visible(fn () => ! auth()->user()?->isAdminKbihu())
                            ->live(),
                        Forms\Components\Select::make('quota_category')
                            ->label('Kategori Kuota')
                            ->options([
                                'URUT_PORSI' => 'Urut Porsi (Reguler)',
                                'LANSIA' => 'Prioritas Lansia',
                                'LUNAS_TUNDA' => 'Lunas Tunda',
                                'CADANGAN' => 'Cadangan',
                            ])
                            ->placeholder('Semua Kategori')
                            ->live(),
                        Forms\Components\Select::make('severity')
                            ->label('Prioritas Mitigasi (Khusus Laporan Mitigasi)')
                            ->options([
                                'CRITICAL' => 'Kritis',
                                'HIGH' => 'Tinggi',
                                'MEDIUM' => 'Sedang',
                                'LOW' => 'Rendah',
                            ])
                            ->placeholder('Semua Prioritas')
                            ->live(),
                        Forms\Components\Select::make('mitigation_status')
                            ->label('Status Mitigasi')
                            ->options([
                                'ACTIVE_ONLY' => 'Semua Aktif (Open / In Progress / Waiting)',
                                'OPEN' => 'Open Saja',
                                'RESOLVED' => 'Selesai (Resolved)',
                            ])
                            ->default('ACTIVE_ONLY')
                            ->live(),
                    ]),
            ])
            ->statePath('filters');
    }

    public function exportUrl(string $type, string $format): string
    {
        $query = array_filter($this->filters ?? [], fn ($v) => $v !== null && $v !== '');

        return route('reports.export', array_merge(['type' => $type, 'format' => $format], $query));
    }

    public function getSummaryMetrics(): array
    {
        $service = app(ReportDataService::class);
        $filters = $this->filters ?? [];

        $kbihuRows = $service->getKbihuRecap($filters);
        $regionRows = $service->getRegionRecap($filters);
        $mitigationCases = $service->getMitigationList($filters);

        $seasonId = $filters['hajj_season_id'] ?? HajjSeason::active()?->id;
        $mergerQuery = MahramMerger::query()->when($seasonId, fn ($q, $sid) => $q->where('hajj_season_id', $sid));
        $mutationQuery = PilgrimMutation::query()->when($seasonId, fn ($q, $sid) => $q->where('hajj_season_id', $sid));

        return [
            'kbihu_rows' => $kbihuRows,
            'region_count' => $regionRows->count(),
            'total_jamaah' => $kbihuRows->sum('total'),
            'total_lunas' => $kbihuRows->sum('lunas'),
            'total_mitigation' => $mitigationCases->count(),
            'critical_mitigation' => $mitigationCases->where('severity', 'CRITICAL')->count(),
            'total_mergers' => (clone $mergerQuery)->count(),
            'approved_mergers' => (clone $mergerQuery)->where('status', 'DISETUJUI')->count(),
            'total_mutations_out' => (clone $mutationQuery)->where('direction', 'KELUAR')->count(),
            'total_mutations_in' => (clone $mutationQuery)->where('direction', 'MASUK')->count(),
        ];
    }
}
