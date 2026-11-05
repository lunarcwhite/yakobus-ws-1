<?php

namespace App\Filament\Widgets\Anggaran;

use App\Models\Organization;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Support\RawJs;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\Auth;

class AnggaranPerBulanChart extends BudgetChartWidget
{
    use HasPageShield;
    use InteractsWithPageFilters;

    protected ?string $pollingInterval = null;

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        return parent::__get($property);
    }

    protected static ?string $chartId = 'anggaranPerBulanChart';

    protected static ?string $heading = 'Budget Perbulan Overview';

    protected static ?int $sort = 3;

    protected string|int|array $columnSpan = 'full';

    // public static function canView(): bool
    // {
    //     return Auth::user()->hasAnyRole(['KEPALA_UNIT', 'UNIT', 'PLH', 'SUPER_ADMIN', 'PIC']);
    // }

    protected function getExclusions(): array
    {
        $currentFilter = $this->filters['budget_filter'] ?? 'exclude_all';

        return BudgetPhaseCalculator::determineExclusions($currentFilter);
    }

    protected function getHeading(): string
    {
        $orgId = BudgetPhaseCalculator::resolveOrganizationId($this->filters['organization_id'] ?? null);
        $onlyApprovedPlh = (bool) ($this->filters['only_approved_plh'] ?? true);
        $statusApproval = $onlyApprovedPlh ? \App\Enums\StatusApproval::DIAPPROVE_PLH->value : null;
        $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);
        $approvedPreparation = (bool) ($this->filters['approved_preparation'] ?? true);
        $approvedReporting = (bool) ($this->filters['approved_reporting'] ?? true);
        $exclusions = $this->getExclusions();

        $phases = $this->budgetPhases('month', [
            'organization_id' => $orgId,
            'tahun_pelajaran' => $this->filters['tahun_pelajaran'] ?? null,
            'status_approval' => $statusApproval,
            'strict_planning' => $strictPlanning,
            'approved_preparation' => $approvedPreparation,
            'approved_reporting' => $approvedReporting,
            'exclude_bos' => $exclusions['exclude_bos'],
            'exclude_investasi' => $exclusions['exclude_investasi'],
            'only_bos' => $exclusions['only_bos'] ?? false,
            'only_investasi' => $exclusions['only_investasi'] ?? false,
        ]);

        $total = $strictPlanning ? $phases->sum('desain') : $phases->sum('perencanaan');

        return 'Budget Overview : '.FormatAngkaJadiMataUang::rupiah($total);
    }

    protected function getSubheading(): ?string
    {
        $orgId = BudgetPhaseCalculator::resolveOrganizationId($this->filters['organization_id'] ?? null);

        if (blank($orgId)) {
            return 'Distribusi budget unit/division per bulan dan tahun. Berdasarkan bulan kegiatan; honor berdasarkan bulan pengajuan. Bukan arus kas bulanan. * Di luar periode tahun pelajaran.';
        }

        $org = Organization::find($orgId);

        return 'Unit/division: '.($org?->nama_organization ?? 'Seluruh unit').'. Berdasarkan bulan kegiatan; honor berdasarkan bulan pengajuan. Bukan arus kas bulanan. * Di luar periode tahun pelajaran.';
    }

    protected function buildBudgetOptions(): array
    {
        $orgId = BudgetPhaseCalculator::resolveOrganizationId($this->filters['organization_id'] ?? null);
        $onlyApprovedPlh = (bool) ($this->filters['only_approved_plh'] ?? true);
        $statusApproval = $onlyApprovedPlh ? \App\Enums\StatusApproval::DIAPPROVE_PLH->value : null;
        $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);
        $approvedPreparation = (bool) ($this->filters['approved_preparation'] ?? true);
        $approvedReporting = (bool) ($this->filters['approved_reporting'] ?? true);
        $exclusions = $this->getExclusions();

        $distribusiBulan = $this->budgetPhases('month', [
            'organization_id' => $orgId,
            'tahun_pelajaran' => $this->filters['tahun_pelajaran'] ?? null,
            'status_approval' => $statusApproval,
            'strict_planning' => $strictPlanning,
            'approved_preparation' => $approvedPreparation,
            'approved_reporting' => $approvedReporting,
            'exclude_bos' => $exclusions['exclude_bos'],
            'exclude_investasi' => $exclusions['exclude_investasi'],
            'only_bos' => $exclusions['only_bos'] ?? false,
            'only_investasi' => $exclusions['only_investasi'] ?? false,
        ]);

        $distribusiBulan = $distribusiBulan->map(function ($item) {
            if ($item['outside_academic_period']) {
                $item['name'] .= ' *';
            }

            return $item;
        });

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 450,
                'stacked' => true,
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
                    'name' => 'Fase Design',
                    'data' => $distribusiBulan->map(fn ($item) => ['x' => $item['name'], 'y' => $item['desain']])->toArray(),
                ],
                [
                    'name' => 'Fase Planning',
                    'data' => $distribusiBulan->map(fn ($item) => ['x' => $item['name'], 'y' => $item['perencanaan']])->toArray(),
                ],
                [
                    'name' => 'Fase Preparation',
                    'data' => $distribusiBulan->map(fn ($item) => ['x' => $item['name'], 'y' => $item['persiapan']])->toArray(),
                ],
                [
                    'name' => 'Fase Reporting',
                    'data' => $distribusiBulan->map(fn ($item) => ['x' => $item['name'], 'y' => $item['pelaporan']])->toArray(),
                ],
            ],
            'colors' => ['#6366f1', '#f59e0b', '#10b981', '#ec4899'], // Indigo, Amber, Emerald, Pink
            'xaxis' => [
                'categories' => $distribusiBulan->pluck('name')->toArray(),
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

    protected function budgetExtraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
        {
            yaxis: {
                labels: {
                    formatter: function (val) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(val);
                    }
                }
            },
            tooltip: {
                custom: function({ series, seriesIndex, dataPointIndex, w }) {
                    var monthName = w.globals.labels[dataPointIndex] || '';
                    var ds = w.globals.initialSeries[0].data[dataPointIndex] || 0;
                    var pr = w.globals.initialSeries[1].data[dataPointIndex] || 0;
                    var ps = w.globals.initialSeries[2].data[dataPointIndex] || 0;
                    var pl = w.globals.initialSeries[3].data[dataPointIndex] || 0;

                    if (typeof ds === 'object' && ds !== null) { ds = ds.y || 0; }
                    if (typeof pr === 'object' && pr !== null) { pr = pr.y || 0; }
                    if (typeof ps === 'object' && ps !== null) { ps = ps.y || 0; }
                    if (typeof pl === 'object' && pl !== null) { pl = pl.y || 0; }

                    var formatRupiah = function(num) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(num);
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
                            <span style='font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; opacity: 0.8; display: block;'>Budget Bulanan</span>
                            <div style='font-size: 14px; font-weight: 800; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 250px;' title='${monthName}'>${monthName}</div>
                        </div>
                        <div style='padding: 16px; display: flex; flex-direction: column; gap: 10px;'>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: #6366f1;'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Design</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${formatRupiah(ds)}</span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: #f59e0b;'></span>
                                     <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Planning</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${formatRupiah(pr)}</span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: #10b981;'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Preparation</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${formatRupiah(ps)}</span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: #ec4899;'></span>
                                     <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Reporting</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${formatRupiah(pl)}</span>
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
        return new \Illuminate\Support\HtmlString('
            <style>
                #anggaranPerBulanChart .apexcharts-tooltip {
                    background: transparent !important;
                    border: none !important;
                    box-shadow: none !important;
                }
            </style>
        ');
    }
}
