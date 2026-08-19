<?php

namespace App\Filament\Widgets\AktivitasPengguna;

use App\Models\User;
use App\Utils\Cache\CacheStd;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Support\RawJs;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\DB;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class TrenSesiChartWidget extends ApexChartWidget
{
    use HasPageShield;
    use InteractsWithPageFilters;

    protected static bool $isLazy = true;

    protected static ?string $chartId = 'trenSesiChartWidget';

    protected static ?string $heading = 'Tren Sesi Pengguna';

    protected static ?string $subheading = 'Pengguna unik yang login per hari';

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
        $roleId = $this->filters['role_filter'] ?? null;

        $cacheKey = CacheStd::key('tren_sesi', auth()->id(), $orgId ?? 'all', $roleId ?? 'all');
        $data = CacheStd::remember($cacheKey, function () use ($orgId, $roleId) {
            $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->format('Y-m-d'));

            $query = DB::table('sessions')
                ->join('users', 'users.id', '=', 'sessions.user_id')
                ->whereNotNull('sessions.user_id')
                ->where('sessions.last_activity', '>=', now()->subDays(14)->timestamp)
                ->when($orgId, fn ($q) => $q->join('user_organization', 'user_organization.id_user', '=', 'users.id')->where('user_organization.id_organization', $orgId))
                ->when($roleId, function ($q) use ($roleId) {
                    $q->join('model_has_roles', function ($join) use ($roleId) {
                        $join->on('model_has_roles.model_id', '=', 'users.id')
                            ->where('model_has_roles.model_type', User::class)
                            ->where('model_has_roles.role_id', $roleId);
                    });
                });

            $raw = $query->selectRaw(
                "DATE(FROM_UNIXTIME(sessions.last_activity)) AS activity_date, COUNT(DISTINCT sessions.user_id) AS user_count"
            )->groupBy('activity_date')->orderBy('activity_date')->get();

            $lookup = collect($raw)->keyBy('activity_date');

            return $days->map(function ($day) use ($lookup) {
                $entry = $lookup->get($day);

                return [
                    'date' => Carbon::parse($day)->translatedFormat('d M'),
                    'count' => $entry ? (int) $entry->user_count : 0,
                ];
            });
        }, 10);

        $categories = $data->pluck('date')->values()->all();
        $series = $data->pluck('count')->map(fn ($v) => (int) $v)->values()->all();

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 300,
                'fontFamily' => 'inherit',
                'toolbar' => ['show' => false],
            ],
            'series' => [[
                'name' => 'Pengguna',
                'data' => $series,
            ]],
            'xaxis' => [
                'categories' => $categories,
                'labels' => ['style' => ['fontSize' => '11px', 'fontFamily' => 'inherit']],
            ],
            'yaxis' => [
                'labels' => ['style' => ['fontSize' => '11px', 'fontFamily' => 'inherit']],
            ],
            'colors' => ['#6366f1'],
            'plotOptions' => [
                'bar' => [
                    'borderRadius' => 4,
                    'columnWidth' => '60%',
                ],
            ],
            'grid' => [
                'borderColor' => '#e5e7eb',
                'strokeDashArray' => 4,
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
