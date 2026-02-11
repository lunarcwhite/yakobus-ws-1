<?php

namespace App\Traits;

trait UpdatesChartOnFilterChange
{
    /**
     * Untuk widget chart yang pakai HasFiltersSchema (Filament v4 + ApexChartWidget).
     * Saat filter berubah, chart akan refresh.
     */
    public function updatedFilters(): void
    {
        $this->updateOptions();
    }
}
