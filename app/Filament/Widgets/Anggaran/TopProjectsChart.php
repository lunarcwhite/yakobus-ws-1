<?php

namespace App\Filament\Widgets\Anggaran;

use App\Utils\Budget\BudgetPhaseCalculator;
use Filament\Support\RawJs;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\DB;

class TopProjectsChart extends ApexChartWidget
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

    protected static ?string $chartId = 'topProjectsChart';

    protected static ?string $heading = 'Top 5 Project dengan Anggaran Terbesar';

    protected static ?string $subheading = 'Daftar project dengan alokasi anggaran terbesar';

    protected string|int|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return false;
    }

    protected function getOptions(): array
    {
        $currentFilter = $this->filters['budget_filter'] ?? 'exclude_all';
        $exclusions = BudgetPhaseCalculator::determineExclusions($currentFilter);
        $excludeBos = $exclusions['exclude_bos'];
        $excludeInvestasi = $exclusions['exclude_investasi'];
        $onlyBos = $exclusions['only_bos'] ?? false;
        $onlyInvestasi = $exclusions['only_investasi'] ?? false;
        $strictPlanning = (bool) ($this->filters['strict_planning'] ?? false);
        $orgId = $this->filters['organization_id'] ?? null;
        $onlyApprovedPlh = (bool) ($this->filters['only_approved_plh'] ?? true);
        $statusApproval = $onlyApprovedPlh ? \App\Enums\StatusApproval::DIAPPROVE_PLH->value : null;

        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

        $query = \App\Models\AnggaranProgramKerja::query()
            ->leftJoin('update_anggaran_program_kerja', 'anggaran_program_kerja.id', '=', 'update_anggaran_program_kerja.id_anggaran_program_kerja')
            ->join('tanggal_pelaksanaan_kegiatan', 'anggaran_program_kerja.id_tanggal_pelaksanaan_kegiatan', '=', 'tanggal_pelaksanaan_kegiatan.id')
            ->join('program_kerja', 'tanggal_pelaksanaan_kegiatan.id_program_kerja', '=', 'program_kerja.id')
            ->whereNull('program_kerja.deleted_at')
            ->groupBy('program_kerja.id', 'program_kerja.nama_program_kerja')
            ->orderByDesc('total')
            ->limit(5);

        if ($tahunPelajaran) {
            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaran);
        }

        if ($strictPlanning) {
            $query->select('program_kerja.nama_program_kerja as name', DB::raw('SUM(COALESCE(update_anggaran_program_kerja.total_budget_line, anggaran_program_kerja.total_budget_line)) as total'));
        } else {
            $query->select('program_kerja.nama_program_kerja as name', DB::raw('SUM(anggaran_program_kerja.total_budget_line) as total'));
        }

        if ($onlyBos) {
            $query->whereIn('anggaran_program_kerja.id_sumber_dana', function ($sq) {
                $sq->select('id')->from('sumber_danas')->where('slug', 'bos');
            });
        } elseif ($excludeBos) {
            $query->where(function ($w) {
                $w->whereNull('anggaran_program_kerja.id_sumber_dana')
                  ->orWhereNotIn('anggaran_program_kerja.id_sumber_dana', function ($sq) {
                      $sq->select('id')->from('sumber_danas')->where('slug', 'bos');
                  });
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

        $categories = $data->pluck('name')->toArray();
        $seriesData = $data->pluck('total')->map(fn($val) => (float) $val)->toArray();

        if (empty($seriesData)) {
            $categories = ['Tidak Ada Data'];
            $seriesData = [0];
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 380,
                'fontFamily' => 'inherit',
                'toolbar' => ['show' => false],
                'animations' => [
                    'enabled' => true,
                    'easing' => 'easeinout',
                    'speed' => 800,
                ],
            ],
            'plotOptions' => [
                'bar' => [
                    'horizontal' => true,
                    'borderRadius' => 4,
                    'barHeight' => '50%',
                ],
            ],
            'colors' => ['#6366f1'],
            'dataLabels' => [
                'enabled' => false,
            ],
            'series' => [
                [
                    'name' => 'Total Budget Rencana',
                    'data' => $seriesData,
                ],
            ],
            'xaxis' => [
                'categories' => $categories,
                'labels' => [
                    'style' => [
                        'fontSize' => '11px',
                        'fontWeight' => 500,
                    ],
                ],
            ],
            'yaxis' => [
                'labels' => [
                    'style' => [
                        'fontSize' => '11px',
                        'fontWeight' => 600,
                    ],
                ],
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
            xaxis: {
                labels: {
                    formatter: function (val) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
                    }
                }
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
                    }
                }
            }
        }
        JS);
    }
}
