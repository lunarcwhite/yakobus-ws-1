<?php

namespace App\Filament\Widgets\Anggaran;

use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Budget\BudgetReconciliation;
use App\Utils\Budget\BudgetStat;
use Filament\Support\RawJs;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\DB;

class SumberDanaDonutChart extends BudgetChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $pollingInterval = null;

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        return parent::__get($property);
    }

    protected static ?string $chartId = 'sumberDanaDonutChart';

    protected static ?string $heading = 'Distribusi Sumber Dana';

    protected static ?string $subheading = 'Distribusi sumber dana Planning event aktif; mengikuti filter Approved Planning.';

    protected string|int|array $columnSpan = 'half';

    protected function buildBudgetOptions(): array
    {
        $filters = BudgetReconciliation::dashboardFilters($this->filters);
        $query = BudgetStat::getBudgetStats($filters)
            ->leftJoin('sumber_danas', 'anggaran_program_kerja.id_sumber_dana', '=', 'sumber_danas.id')
            ->whereIn('anggaran_program_kerja.id_tanggal_pelaksanaan_kegiatan', BudgetPhaseCalculator::activePlanningEventIds())
            ->groupBy('sumber_danas.id', 'sumber_danas.sumber_dana')
            ->select(DB::raw("COALESCE(sumber_danas.sumber_dana, 'Belum Ditentukan') as name"), DB::raw('SUM(anggaran_program_kerja.total_budget_line) as total'));

        if ($filters['strict_planning']) {
            $query->whereIn('anggaran_program_kerja.id_tanggal_pelaksanaan_kegiatan', BudgetPhaseCalculator::approvedPlanningEventIds());
        }

        $data = $query->get();

        $labels = $data->pluck('name')->toArray();
        $series = $data->pluck('total')->map(fn ($val) => (float) $val)->toArray();

        if (empty($series)) {
            $labels = ['Tidak Ada Data'];
            $series = [0];
        }

        return [
            'chart' => [
                'type' => 'donut',
                'height' => 380,
                'fontFamily' => 'inherit',
                'animations' => [
                    'enabled' => true,
                    'easing' => 'easeinout',
                    'speed' => 800,
                ],
            ],
            'labels' => $labels,
            'series' => $series,
            'colors' => ['#6366f1', '#10b981', '#f59e0b', '#ec4899', '#3b82f6', '#8b5cf6'],
            'legend' => [
                'position' => 'bottom',
                'horizontalAlign' => 'center',
            ],
            'plotOptions' => [
                'pie' => [
                    'donut' => [
                        'size' => '65%',
                        'labels' => [
                            'show' => true,
                            'name' => [
                                'show' => true,
                                'fontSize' => '14px',
                                'fontWeight' => 600,
                            ],
                            'value' => [
                                'show' => true,
                                'fontSize' => '16px',
                                'fontWeight' => 700,
                                'formatter' => 'function(val) { return "Rp " + new Intl.NumberFormat("id-ID", { maximumFractionDigits: 2 }).format(val); }',
                            ],
                            'total' => [
                                'show' => true,
                                'label' => 'Total',
                                'color' => '#64748b',
                                'fontSize' => '12px',
                                'fontWeight' => 600,
                                'formatter' => 'function(w) { return "Rp " + new Intl.NumberFormat("id-ID", { maximumFractionDigits: 2 }).format(w.globals.seriesTotals.reduce((a, b) => a + b, 0)); }',
                            ],
                        ],
                    ],
                ],
            ],
            'dataLabels' => [
                'enabled' => false,
            ],
            'tooltip' => [
                'enabled' => true,
            ],
        ];
    }

    protected function budgetExtraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
        {
            tooltip: {
                y: {
                    formatter: function (val) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(val);
                    }
                }
            },
            plotOptions: {
                pie: {
                    donut: {
                        labels: {
                            value: {
                                formatter: function(val) {
                                    return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(val);
                                }
                            },
                            total: {
                                formatter: function(w) {
                                    return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(w.globals.seriesTotals.reduce((a, b) => a + b, 0));
                                }
                            }
                        }
                    }
                }
            }
        }
        JS);
    }
}
