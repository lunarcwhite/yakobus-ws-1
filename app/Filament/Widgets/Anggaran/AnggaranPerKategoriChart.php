<?php

namespace App\Filament\Widgets\Anggaran;


use App\Models\Organization;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Budget\BudgetStat;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Support\RawJs;

class AnggaranPerKategoriChart extends ApexChartWidget
{
    use HasPageShield;

    protected static ?string $chartId = 'anggaranPerKategoriChart';
    protected static ?string $heading = 'Budget Kategori Overview';
    protected static ?int $sort = 3;

    public ?string $filter = '';
    protected string|int|array $columnSpan = 'full';

    // public static function canView(): bool
    // {
    //     return Auth::user()->hasAnyRole(['KEPALA_UNIT', 'UNIT', 'PLH', 'SUPER_ADMIN', 'PIC']);
    // }

    protected function getFilters(): ?array
    {
        $user = auth()->user();

        if ($user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            return [
                '' => 'Semua unit/division',
            ] + Organization::yangDitampilkan()
                ->orderBy('nama_organization')
                ->pluck('nama_organization', 'id')
                ->toArray();
        }

        $org = Organization::find($user->id_organization);
        return [
            (string) $user->id_organization => $org?->nama_organization ?? 'Unit/division Saya',
        ];
    }

    protected function getHeading(): string
    {
        // Menggunakan GrandTotal dari QueryUtils untuk heading dinamis
        $total = BudgetStat::getBudgetPerCategory([
            'organization_id' => $this->filter
        ])->sum('total');

        return "Budget Overview : " . FormatAngkaJadiMataUang::rupiah($total);
    }

    protected function getSubheading(): ?string
    {
        $user = auth()->user();
        $orgId = filled($this->filter) ? $this->filter : $user->id_organization;

        if (blank($orgId)) {
            return "Distribusi budget category seluruh unit/division";
        }

        $org = Organization::find($orgId);
        return "Unit/division: " . ($org?->nama_organization ?? 'Internal');
    }

    protected function getOptions(): array
    {
        $distribusiKategori = BudgetStat::getBudgetPerCategory([
            'organization_id' => $this->filter
        ]);

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 400,
                'toolbar' => ['show' => false],
                'fontFamily' => 'inherit',
                'animations' => [
                    'enabled' => true,
                    'easing' => 'easeinout',
                    'speed' => 800,
                ],
            ],
            'plotOptions' => [
                'bar' => [
                    'horizontal' => false,
                    'columnWidth' => '45%',
                    'borderRadius' => 4,
                ],
            ],
            'dataLabels' => [
                'enabled' => false,
            ],
            'stroke' => [
                'show' => true,
                'width' => 2,
                'colors' => ['transparent'],
            ],
            'series' => [
                [
                    'name' => 'Total Budget',
                    'data' => $distribusiKategori->pluck('total')->toArray(),
                ],
            ],
            'colors' => ['#0ea5e9'], // Warna biru modern (tailwind sky-500)
            'xaxis' => [
                'categories' => $distribusiKategori->pluck('name')->toArray(),
                'labels' => [
                    'style' => [
                        'fontSize' => '11px',
                        'fontWeight' => 600,
                    ],
                ],
            ],
            'yaxis' => [
                'labels' => [
                    'style' => [
                        'fontSize' => '11px',
                        'fontWeight' => 500,
                    ],
                ],
            ],
            'fill' => [
                'opacity' => 1,
            ],
            'grid' => [
                'borderColor' => '#e5e7eb',
                'strokeDashArray' => 4,
            ],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
        {
            yaxis: {
                labels: {
                    formatter: function (val) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
                    }
                }
            },
            tooltip: {
                custom: function({ series, seriesIndex, dataPointIndex, w }) {
                    var categoryName = w.globals.labels[dataPointIndex] || '';
                    var val = w.globals.initialSeries[0].data[dataPointIndex] || 0;
                    if (typeof val === 'object' && val !== null) { val = val.y || 0; }

                    var formatRupiah = function(num) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
                    };

                    var isDark = document.querySelector('html').classList.contains('dark');
                    var bgColor = isDark ? '#1e293b' : '#ffffff';
                    var textColor = isDark ? '#f1f5f9' : '#1e293b';
                    var labelColor = isDark ? '#cbd5e1' : '#475569';
                    var valueColor = isDark ? '#f8fafc' : '#0f172a';
                    var borderColor = isDark ? '#334155' : '#f1f5f9';
                    var headerBg = isDark ? 'linear-gradient(135deg, #0f172a, #1e293b)' : 'linear-gradient(135deg, #e0f2fe, #bae6fd)';
                    var headerTextColor = isDark ? '#ffffff' : '#0369a1';

                    return `
                    <div style='background-color: ${bgColor}; color: ${textColor}; border-radius: 12px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid ${borderColor}; overflow: hidden; min-width: 280px; font-family: system-ui, -apple-system, sans-serif;'>
                        <div style='background: ${headerBg}; padding: 12px 16px; color: ${headerTextColor}; border-bottom: 1px solid ${borderColor};'>
                            <span style='font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; opacity: 0.8; display: block;'>Kategori Anggaran</span>
                            <div style='font-size: 14px; font-weight: 800; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 250px;' title='${categoryName}'>${categoryName}</div>
                        </div>
                        <div style='padding: 16px; display: flex; flex-direction: column; gap: 10px;'>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: #0ea5e9;'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Total Budget</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${formatRupiah(val)}</span>
                            </div>
                        </div>
                    </div>`;
                }
            }
        }
        JS);
    }

    protected function getFooter(): \Illuminate\Support\HtmlString
    {
        return new \Illuminate\Support\HtmlString("
            <style>
                #anggaranPerKategoriChart .apexcharts-tooltip {
                    background: transparent !important;
                    border: none !important;
                    box-shadow: none !important;
                }
            </style>
        ");
    }
}
