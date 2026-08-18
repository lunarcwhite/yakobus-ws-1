<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class TrenJpBulananWidget extends ApexChartWidget
{
    use HasPageShield;
    use HasFiltersSchema;
    use InteractsWithPageFilters;

    protected static ?string $chartId = 'TrenJpBulananWidget';

    protected static ?string $heading = 'Tren Hari Efektif & Total JP Bulanan';

    protected string|int|array $columnSpan = 'full';

    protected static ?int $sort = 3;

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            $page = $this->pageFilters ?? [];
            $widget = $this->filterForms['filtersForm']?->getState() ?? [];
            return array_merge($page, $widget);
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

    public function updatedInteractsWithSchemas(string $statePath): void
    {
        $this->updateOptions();
    }

    public function filtersSchema(Schema $schema): Schema
    {
        $user = auth()->user();
        $orgId = $this->filters['organization_id'] ?? $this->filters['id_organization'] ?? null;

        if ($orgId === '') {
            $orgId = null;
        } elseif ($orgId === null && !$user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            $orgId = $user->organizationId();
        }

        $query = Kelas::query()->orderBy('nama_kelas');
        if ($orgId !== null) {
            $query->where('id_organization', $orgId);
        }

        $kelasOptions = $query->pluck('nama_kelas', 'id')->toArray();

        return $schema->components([
            Select::make('id_kelas')
                ->label('Pilih Kelas')
                ->options(['' => 'Semua Kelas (Rata-rata)'] + $kelasOptions)
                ->default('')
                ->searchable()
                ->native(false),
        ]);
    }

    protected function getOptions(): array
    {
        $user = auth()->user();
        $jpService = app(JpCalculator::class);

        $orgId = $this->filters['organization_id'] ?? $this->filters['id_organization'] ?? null;

        if ($orgId === '') {
            $orgId = null;
        } elseif ($orgId === null && !$user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            $orgId = $user->organizationId();
        }

        $idKelas = !empty($this->filters['id_kelas']) ? (int) $this->filters['id_kelas'] : null;

        $monthlyData = $jpService->hitungHariEfektifDanJpBulananPerOrganization($orgId, $idKelas);

        $categories = [];
        $hariEfektifData = [];
        $jpData = [];

        foreach ($monthlyData as $ym => $val) {
            $categories[] = Carbon::createFromFormat('Y-m', $ym)->locale('id')->translatedFormat('M Y');
            $hariEfektifData[] = $val['hari_efektif'];
            $jpData[] = $val['total_jp'];
        }

        return [
            'chart' => [
                'type' => 'line',
                'height' => 380,
                'toolbar' => ['show' => false],
                'zoom' => ['enabled' => false],
            ],
            'series' => [
                [
                    'name' => 'Total Hari Efektif',
                    'type' => 'column',
                    'data' => $hariEfektifData,
                ],
                [
                    'name' => 'Jumlah JP',
                    'type' => 'line',
                    'data' => $jpData,
                ],
            ],
            'colors' => ['#3b82f6', '#f59e0b'],
            'stroke' => [
                'width' => [0, 3],
                'curve' => 'smooth',
            ],
            'plotOptions' => [
                'bar' => [
                    'columnWidth' => '45%',
                    'borderRadius' => 4,
                ],
            ],
            'xaxis' => [
                'categories' => $categories,
                'labels' => [
                    'style' => [
                        'fontWeight' => 600,
                    ],
                ],
            ],
            'yaxis' => [
                [
                    'title' => [
                        'text' => 'Hari Efektif (Hari)',
                        'style' => ['color' => '#3b82f6', 'fontWeight' => 600],
                    ],
                    'labels' => [
                        'style' => ['colors' => '#3b82f6'],
                    ],
                ],
                [
                    'opposite' => true,
                    'title' => [
                        'text' => 'Jumlah JP',
                        'style' => ['color' => '#f59e0b', 'fontWeight' => 600],
                    ],
                    'labels' => [
                        'style' => ['colors' => '#f59e0b'],
                    ],
                ],
            ],
            'dataLabels' => [
                'enabled' => false,
            ],
            'legend' => [
                'position' => 'bottom',
            ],
            'grid' => [
                'borderColor' => '#e5e7eb',
                'strokeDashArray' => 4,
            ],
        ];
    }
}
