<?php

namespace App\Filament\Widgets\Anggaran;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetPhaseCalculator;
use App\Enums\StatusApprovalPencairanAnggaran;
use Filament\Support\RawJs;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class BudgetPhaseChartWidget extends ApexChartWidget
{
    use InteractsWithPageFilters;

    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }

        return parent::__get($property);
    }

    protected static ?string $chartId = 'budgetPhaseChartWidget';

    protected static ?string $heading = 'Perbandingan Budget per Fase';

    protected static ?string $subheading = 'Visualisasi alokasi budget pada fase Desain, Perencanaan, dan Persiapan per Unit/Divisi';

    protected string|int|array $columnSpan = 'full';

    protected function getOptions(): array
    {
        $currentFilter = $this->filters['budget_filter'] ?? 'exclude_all';
        $exclusions = BudgetPhaseCalculator::determineExclusions($currentFilter);
        $excludeBos = $exclusions['exclude_bos'];
        $excludeInvestasi = $exclusions['exclude_investasi'];
        $onlyBos = $exclusions['only_bos'] ?? false;
        $onlyInvestasi = $exclusions['only_investasi'] ?? false;
        $orgId = $this->filters['organization_id'] ?? null;

        $query = TanggalPelaksanaanKegiatan::query()
            ->join('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
            ->join('organization', 'program_kerja.id_organization', '=', 'organization.id')
            ->whereNull('program_kerja.deleted_at')
            ->select([
                'tanggal_pelaksanaan_kegiatan.id',
                'program_kerja.id_organization',
                'organization.nama_organization',
            ]);

        if ($orgId) {
            $query->where('program_kerja.id_organization', $orgId);
        }

        \App\Utils\Database\QueryUtils::applyAccessControl($query, 'programKerja');
        $onlyBudgeted = (bool) ($this->filters['only_budgeted'] ?? true);
        BudgetPhaseCalculator::applyFilters($query, $excludeBos, $excludeInvestasi, $onlyBudgeted, $onlyBos, $onlyInvestasi);

        $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);

        $events = $query
            ->addSelect([
                'budget_desain' => BudgetPhaseCalculator::getDesignBudgetSubquery($excludeBos, $onlyBos),
                'budget_perencanaan' => BudgetPhaseCalculator::getPlanningBudgetSubquery($excludeBos, $strictPlanning, $onlyBos),
                'budget_pelaksanaan' => BudgetPhaseCalculator::getExecutionBudgetSubquery($excludeBos, $onlyBos),
                'budget_realisasi' => BudgetPhaseCalculator::getRealisasiBudgetSubquery($excludeBos, $onlyBos),
                'budget_honor' => BudgetPhaseCalculator::getHonorBudgetSubquery($excludeBos, $onlyBos),
            ])
            ->withSum([
                'pengajuanPencairanAnggaran as budget_persiapan' => function ($query) use ($excludeBos, $onlyBos) {
                    $query->where(
                        'status_approval',
                        StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE
                    );
                    if ($onlyBos) {
                        $query->whereHas('rincianItemPencairanAnggaran.anggaranProgramKerja', function ($q) {
                            $q->whereHas('sumberDana', function ($sq) {
                                $sq->where('slug', 'bos');
                            });
                        });
                    } elseif ($excludeBos) {
                        $query->whereHas('rincianItemPencairanAnggaran.anggaranProgramKerja', function ($q) {
                            $q->whereDoesntHave('sumberDana', function ($sq) {
                                $sq->where('slug', 'bos');
                            });
                        });
                    }
                }
            ], 'total_pencairan')
            ->get();

        $grouped = $events->groupBy('nama_organization');

        $categories = [];
        $desainData = [];
        $perencanaanData = [];
        $persiapanData = [];
        $pelaksanaanData = [];
        $pelaporanData = [];

        foreach ($grouped as $orgName => $orgEvents) {
            $desainVal = (float) $orgEvents->sum('budget_desain');
            $perencanaanVal = (float) $orgEvents->sum('budget_perencanaan');
            $persiapanVal = (float) $orgEvents->sum('budget_persiapan') + (float) $orgEvents->sum('budget_honor');
            $pelaksanaanVal = (float) $orgEvents->sum('budget_pelaksanaan');
            $pelaporanVal = (float) $orgEvents->sum('budget_honor') + (float) $orgEvents->sum('budget_realisasi');


            // Skip organizations with no budget to keep the chart clean
            if ($desainVal == 0 && $perencanaanVal == 0 && $persiapanVal == 0 && $pelaksanaanVal == 0 && $pelaporanVal == 0) {
                continue;
            }

            $categories[] = $orgName;
            $desainData[] = [
                'x' => $orgName,
                'y' => $desainVal,
            ];
            $perencanaanData[] = [
                'x' => $orgName,
                'y' => $perencanaanVal,
            ];
            $persiapanData[] = [
                'x' => $orgName,
                'y' => $persiapanVal,
            ];
            $pelaksanaanData[] = [
                'x' => $orgName,
                'y' => $pelaksanaanVal,
            ];
            $pelaporanData[] = [
                'x' => $orgName,
                'y' => $pelaporanVal,
            ];
        }

        // If all are filtered out, keep a dummy structure to prevent JS errors
        if (empty($desainData)) {
            $categories[] = 'Tidak Ada Budget';
            $desainData[] = 0;
            $perencanaanData[] = 0;
            $persiapanData[] = 0;
            $pelaksanaanData[] = 0;
            $pelaporanData[] = 0;
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 380,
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
                    'name' => 'Fase Desain',
                    'data' => $desainData,
                ],
                [
                    'name' => 'Fase Perencanaan',
                    'data' => $perencanaanData,
                ],
                [
                    'name' => 'Fase Persiapan',
                    'data' => $persiapanData,
                ],
                [
                    'name' => 'Fase Pelaksanaan',
                    'data' => $pelaksanaanData,
                ],
                [
                    'name' => 'Fase Pelaporan',
                    'data' => $pelaporanData,
                ],
            ],
            'colors' => ['#6366f1', '#f59e0b', '#10b981', '#0ea5e9', '#ec4899'], // Indigo, Amber, Emerald, Sky, Pink
            'xaxis' => [
                'categories' => $categories,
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
                    var orgName = w.globals.labels[dataPointIndex] || '';
                    var ds = w.globals.initialSeries[0].data[dataPointIndex] || 0;
                    var pr = w.globals.initialSeries[1].data[dataPointIndex] || 0;
                    var ps = w.globals.initialSeries[2].data[dataPointIndex] || 0;
                    var pk = w.globals.initialSeries[3].data[dataPointIndex] || 0;
                    var pl = w.globals.initialSeries[4].data[dataPointIndex] || 0;

                    if (typeof ds === 'object' && ds !== null) { ds = ds.y || 0; }
                    if (typeof pr === 'object' && pr !== null) { pr = pr.y || 0; }
                    if (typeof ps === 'object' && ps !== null) { ps = ps.y || 0; }
                    if (typeof pk === 'object' && pk !== null) { pk = pk.y || 0; }
                    if (typeof pl === 'object' && pl !== null) { pl = pl.y || 0; }

                    var formatRupiah = function(num) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
                    };

                    var isDark = document.querySelector('html').classList.contains('dark');
                    var bgColor = isDark ? '#1e293b' : '#ffffff';
                    var textColor = isDark ? '#f1f5f9' : '#1e293b';
                    var labelColor = isDark ? '#cbd5e1' : '#475569';
                    var valueColor = isDark ? '#f8fafc' : '#0f172a';
                    var borderColor = isDark ? '#334155' : '#f1f5f9';
                    var headerBg = isDark ? 'linear-gradient(135deg, #1e1b4b, #312e81)' : 'linear-gradient(135deg, #e0e7ff, #c7d2fe)';
                    var headerTextColor = isDark ? '#ffffff' : '#3730a3';

                    return `
                    <div style='background-color: ${bgColor}; color: ${textColor}; border-radius: 12px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid ${borderColor}; overflow: hidden; min-width: 280px; font-family: system-ui, -apple-system, sans-serif;'>
                        <div style='background: ${headerBg}; padding: 12px 16px; color: ${headerTextColor}; border-bottom: 1px solid ${borderColor};'>
                            <span style='font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; opacity: 0.8; display: block;'>Rincian Budget Unit</span>
                            <div style='font-size: 14px; font-weight: 800; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 250px;' title='${orgName}'>${orgName}</div>
                        </div>
                        <div style='padding: 16px; display: flex; flex-direction: column; gap: 10px;'>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: #6366f1;'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Desain</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${formatRupiah(ds)}</span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: #f59e0b;'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Perencanaan</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${formatRupiah(pr)}</span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: #10b981;'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Persiapan</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${formatRupiah(ps)}</span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: #0ea5e9;'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Pelaksanaan</span>
                                </div>
                                <span style='font-size: 12px; font-family: monospace; font-weight: 700; color: ${valueColor};'>${formatRupiah(pk)}</span>
                            </div>
                            <div style='display: flex; align-items: center; justify-content: space-between;'>
                                <div style='display: flex; align-items: center; gap: 8px;'>
                                    <span style='width: 8px; height: 8px; border-radius: 50%; display: inline-block; background-color: #ec4899;'></span>
                                    <span style='font-size: 12px; font-weight: 600; color: ${labelColor};'>Pelaporan</span>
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
        return new \Illuminate\Support\HtmlString("
            <style>
                #budgetPhaseChartWidget .apexcharts-tooltip {
                    background: transparent !important;
                    border: none !important;
                    box-shadow: none !important;
                }
            </style>
        ");
    }
}
