<?php

namespace App\Filament\Widgets\Concerns;

use Filament\Widgets\Concerns\InteractsWithPageFilters;

trait SyncsDashboardFilters
{
    use InteractsWithPageFilters;

    public function updatedFilters(): void
    {
        $this->updateOptions();
    }
}
