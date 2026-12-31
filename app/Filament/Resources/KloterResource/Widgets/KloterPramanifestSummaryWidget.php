<?php

namespace App\Filament\Resources\KloterResource\Widgets;

use App\Models\Kloter;
use App\Services\Kloter\PramanifestService;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

class KloterPramanifestSummaryWidget extends Widget
{
    protected static string $view = 'filament.widgets.kloter-pramanifest-summary';

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    public ?Model $record = null;

    #[On('pramanifest-updated')]
    public function refreshSummary(): void
    {
        // Memicu render ulang widget ringkasan saat susunan pramanifest/kloter diperbarui.
    }

    public function getReportData(): array
    {
        if (! $this->record instanceof Kloter) {
            return [];
        }

        $kloter = $this->record->fresh();
        if (! $kloter) {
            return [];
        }

        return [
            'kloter' => $kloter,
            'report' => app(PramanifestService::class)->buildComplianceReport($kloter),
        ];
    }
}
