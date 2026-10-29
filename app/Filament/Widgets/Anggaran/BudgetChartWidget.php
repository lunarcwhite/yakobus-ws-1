<?php

namespace App\Filament\Widgets\Anggaran;

use App\Utils\Budget\BudgetStat;
use Filament\Support\RawJs;
use Illuminate\Support\Collection;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

/** Results are protected PHP properties, never hydrated from the browser. */
abstract class BudgetChartWidget extends ApexChartWidget
{
    private array $budgetOptions = [];

    private array $budgetPhases = [];

    private bool $memoizeBudgetRender = false;

    public function mount(): void
    {
        $this->memoizeBudgetRender = true;
        parent::mount();
    }

    public function hydrate(): void
    {
        $this->memoizeBudgetRender = true;
        $this->budgetOptions = [];
        $this->budgetPhases = [];
    }

    private function budgetContext(): string
    {
        return serialize([$this->pageFilters, auth()->id(), session('active_role'),
            session('simulated_role'), session('simulated_org_id'), session('tahun_pelajaran_aktif')]);
    }

    final protected function getOptions(): array
    {
        if (! $this->memoizeBudgetRender) {
            return $this->buildBudgetOptions();
        }
        $key = $this->budgetContext();

        return $this->budgetOptions[$key] ??= $this->buildBudgetOptions();
    }

    abstract protected function buildBudgetOptions(): array;

    protected function budgetPhases(string $group, array $filters): Collection
    {
        $key = serialize([$this->budgetContext(), $group, $filters]);

        $calculate = fn () => match ($group) {
            'month' => BudgetStat::getBudgetPhasesPerMonth($filters),
            'category' => BudgetStat::getBudgetPhasesPerCategory($filters),
            default => throw new \InvalidArgumentException('Unknown budget grouping.'),
        };

        return $this->memoizeBudgetRender
            ? ($this->budgetPhases[$key] ??= $calculate())
            : $calculate();
    }

    public function rendering(): void
    {
        $this->updateOptions();
    }

    public function updatedPageFilters(): void
    {
        $this->updateOptions();
    }

    public function updateOptions(): void
    {
        $options = $this->getOptions();
        if ($this->options !== $options) {
            $this->options = $options;
            if (! $this->dropdownOpen) {
                $this->dispatch('updateOptions', options: $options)->self();
            }
        }
    }

    final protected function extraJsOptions(): ?RawJs
    {
        $options = $this->budgetExtraJsOptions();

        return RawJs::make(<<<JS
        Object.assign({}, {$options}, { chart: { events: {
            mounted: function (chart) { window.dispatchEvent(new CustomEvent('budget-chart-ready', { detail: { element: chart.el } })); },
            updated: function (chart) { window.dispatchEvent(new CustomEvent('budget-chart-ready', { detail: { element: chart.el } })); }
        } } })
        JS);
    }

    abstract protected function budgetExtraJsOptions(): ?RawJs;
}
