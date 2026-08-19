<?php

namespace App\Filament\Widgets\AktivitasPengguna;

use App\Models\User;
use App\Utils\Cache\CacheStd;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Support\RawJs;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\DB;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class DistribusiRoleChartWidget extends ApexChartWidget
{
    use HasPageShield;
    use InteractsWithPageFilters;

    protected static bool $isLazy = true;

    protected static ?string $chartId = 'distribusiRoleChartWidget';

    protected static ?string $heading = 'Distribusi Pengguna per Role';

    protected static ?string $subheading = 'Jumlah pengguna berdasarkan role';

    protected string|int|array $columnSpan = 'half';

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        return parent::__get($property);
    }

    public function rendering(): void
    {
        $this->updateOptions();
    }

    public function updatedPageFilters(): void
    {
        $this->updateOptions();
    }

    protected function getOptions(): array
    {
        $orgId = $this->filters['organization_id'] ?? null;
        $cacheKey = CacheStd::key('distribusi_role', auth()->id(), $orgId ?? 'all');
        $data = CacheStd::remember($cacheKey, function () use ($orgId) {
            return DB::table('roles')
                ->join('model_has_roles', function ($join) {
                    $join->on('roles.id', '=', 'model_has_roles.role_id')
                        ->where('model_has_roles.model_type', User::class);
                })
                ->join('users', 'users.id', '=', 'model_has_roles.model_id')
                ->when($orgId, fn ($query) => $query->join('user_organization', 'user_organization.id_user', '=', 'users.id')->where('user_organization.id_organization', $orgId))
                ->groupBy('roles.id', 'roles.name')
                ->orderByDesc('total')
                ->select('roles.name', DB::raw('COUNT(DISTINCT users.id) AS total'))
                ->get();
        });

        $labels = $data->pluck('name')->values()->all();
        $series = $data->pluck('total')->map(fn ($value) => (int) $value)->values()->all();

        if ($series === []) {
            $labels = ['Tidak Ada Data'];
            $series = [0];
        }

        return [
            'chart' => [
                'type' => 'donut',
                'height' => 350,
                'fontFamily' => 'inherit',
                'toolbar' => ['show' => false],
            ],
            'labels' => $labels,
            'series' => $series,
            'colors' => ['#6366f1', '#10b981', '#f59e0b', '#ec4899', '#3b82f6', '#8b5cf6', '#14b8a6', '#f97316'],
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
                            'total' => [
                                'show' => true,
                                'label' => 'Total Pengguna',
                            ],
                        ],
                    ],
                ],
            ],
            'dataLabels' => ['enabled' => false],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
        {
            tooltip: {
                y: {
                    formatter: function (val) {
                        return val + ' pengguna';
                    }
                }
            }
        }
        JS);
    }
}
