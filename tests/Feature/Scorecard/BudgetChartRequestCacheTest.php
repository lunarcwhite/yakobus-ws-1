<?php

use App\Filament\Widgets\Anggaran\BudgetChartWidget;
use Filament\Support\RawJs;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Livewire\Livewire;

class CountingBudgetChart extends BudgetChartWidget
{
    use InteractsWithPageFilters;

    protected static bool $isDiscovered = false;

    protected static ?string $chartId = 'budgetCacheProbe';

    public static int $builds = 0;

    public static int $amount = 10;

    protected function buildBudgetOptions(): array
    {
        self::$builds++;

        return ['chart' => ['type' => 'bar'], 'series' => [['name' => 'Budget', 'data' => [self::$amount]]]];
    }

    protected function budgetExtraJsOptions(): ?RawJs
    {
        return RawJs::make('{ tooltip: { enabled: true } }');
    }
}

beforeEach(function () {
    CountingBudgetChart::$builds = 0;
    CountingBudgetChart::$amount = 10;
});

it('builds options once across actual Livewire mount hooks and chart Blade then reads fresh data next request', function () {
    $chart = Livewire::test(CountingBudgetChart::class, ['pageFilters' => ['organization_id' => '1']]);
    $chart->assertSuccessful()->assertSee('budgetCacheProbe');
    expect(CountingBudgetChart::$builds)->toBe(1);

    CountingBudgetChart::$amount = 20;
    $chart->call('$refresh')->assertSet('options.series.0.data.0', 20)->assertDispatched('updateOptions');
    expect(CountingBudgetChart::$builds)->toBe(2);
});

it('invalidates request memoization for changed filters and role context without returning another context', function () {
    $chart = new CountingBudgetChart;
    $chart->pageFilters = ['organization_id' => '1'];
    $chart->mount();
    $getter = new ReflectionMethod($chart, 'getOptions');
    $getter->invoke($chart);
    $getter->invoke($chart);
    expect(CountingBudgetChart::$builds)->toBe(1);
    $chart->pageFilters = ['organization_id' => '2'];
    $getter->invoke($chart);
    session(['active_role' => 'KEPALA_UNIT', 'simulated_org_id' => 2]);
    $getter->invoke($chart);
    expect(CountingBudgetChart::$builds)->toBe(3);
});

it('preserves chart formatting and emits render completion events in extra options', function () {
    $options = (string) (new ReflectionMethod(CountingBudgetChart::class, 'extraJsOptions'))->invoke(new CountingBudgetChart);
    expect($options)->toContain('tooltip: { enabled: true }', 'budget-chart-ready', 'mounted:', 'updated:');
});
