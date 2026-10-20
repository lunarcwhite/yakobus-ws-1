<?php

namespace App\Filament\Widgets\Anggaran;

use App\Utils\Budget\BudgetPhaseCalculator;
use Filament\Support\RawJs;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\DB;

class SumberDanaDonutChart extends ApexChartWidget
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

    public function rendering(): void
    {
        $this->updateOptions();
    }

    public function updatedPageFilters(): void
    {
        $this->updateOptions();
    }

    protected static ?string $chartId = 'sumberDanaDonutChart';

    protected static ?string $heading = 'Distribusi Sumber Dana';

    protected static ?string $subheading = 'Persentase alokasi budget berdasarkan sumber pendanaan';

    protected string|int|array $columnSpan = 'half';

    protected function getOptions(): array
    {
        $currentFilter = $this->filters['budget_filter'] ?? 'exclude_all';
        $exclusions = BudgetPhaseCalculator::determineExclusions($currentFilter);
        $excludeBos = $exclusions['exclude_bos'];
        $excludeInvestasi = $exclusions['exclude_investasi'];
        $onlyBos = $exclusions['only_bos'] ?? false;
        $onlyInvestasi = $exclusions['only_investasi'] ?? false;
        $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);
        $orgId = BudgetPhaseCalculator::resolveOrganizationId($this->filters['organization_id'] ?? null);
        $onlyApprovedPlh = (bool) ($this->filters['only_approved_plh'] ?? true);
        $statusApproval = $onlyApprovedPlh ? \App\Enums\StatusApproval::DIAPPROVE_PLH->value : null;

        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

        $query = \App\Models\AnggaranProgramKerja::query()
            ->leftJoin('update_anggaran_program_kerja', 'anggaran_program_kerja.id', '=', 'update_anggaran_program_kerja.id_anggaran_program_kerja')
            ->leftJoin('sumber_danas', 'anggaran_program_kerja.id_sumber_dana', '=', 'sumber_danas.id')
            ->join('tanggal_pelaksanaan_kegiatan', 'anggaran_program_kerja.id_tanggal_pelaksanaan_kegiatan', '=', 'tanggal_pelaksanaan_kegiatan.id')
            ->join('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
            ->whereNull('program_kerja.deleted_at')
            ->groupBy('sumber_danas.id', 'sumber_danas.sumber_dana');

        if ($tahunPelajaran) {
            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaran);
        }

        if ($strictPlanning) {
            $query->select(DB::raw("COALESCE(sumber_danas.sumber_dana, 'Belum Ditentukan') as name"), DB::raw('SUM(COALESCE(update_anggaran_program_kerja.total_budget_line, anggaran_program_kerja.total_budget_line)) as total'));
        } else {
            $query->select(DB::raw("COALESCE(sumber_danas.sumber_dana, 'Belum Ditentukan') as name"), DB::raw('SUM(anggaran_program_kerja.total_budget_line) as total'));
        }

        if ($onlyBos) {
            $query->where('sumber_danas.slug', '=', 'bos');
        } elseif ($excludeBos) {
            $query->where(function ($q) {
                $q->where('sumber_danas.slug', '!=', 'bos')
                  ->orWhereNull('anggaran_program_kerja.id_sumber_dana');
            });
        }
        if ($onlyInvestasi) {
            $query->whereHas('programKerja', function ($q) {
                $q->has('programKerjaInvestasi');
            });
        } elseif ($excludeInvestasi) {
            $query->whereHas('programKerja', function ($q) {
                $q->doesntHave('programKerjaInvestasi');
            });
        }
        if ($orgId) {
            $query->where('program_kerja.id_organization', $orgId);
        }
        if (filled($statusApproval)) {
            $query->where('program_kerja.status_approval', $statusApproval);
        }

        \App\Utils\Database\QueryUtils::applyAccessControl($query, 'programKerja');

        $data = $query->get();

        $labels = $data->pluck('name')->toArray();
        $series = $data->pluck('total')->map(fn($val) => (float) $val)->toArray();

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

    protected function extraJsOptions(): ?RawJs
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
