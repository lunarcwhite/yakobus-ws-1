<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\ProgramKerja;
use App\Models\Organization; // Pastikan untuk import model Organization
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
 
class DistribusiPrioritasWidget extends ApexChartWidget
{
    use HasPageShield;
    use InteractsWithPageFilters;
 
    protected static ?string $chartId = 'DistribusiPrioritasWidget';
 
    protected static ?string $heading = 'Distribusi Prioritas Project';
 
    protected string|int|array $columnSpan = 'full';
 
    protected static bool $isLazy = true;
 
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
        $user = auth()->user();
 
        // Logika untuk menentukan $orgId berdasarkan filter halaman
        $orgId = $this->filters['organization_id'] ?? $this->filters['id_organization'] ?? null;
 
        if ($orgId === '') {
            $orgId = null;
        } elseif ($orgId === null && !$user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            $orgId = $user->organizationId();
        }

        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;

        // 4. Bangun query dasar
        $query = ProgramKerja::query()
            ->join('kategori_outcomes', 'program_kerja.id_kategori_outcome', '=', 'kategori_outcomes.id')
            ->join('pj_categories', 'kategori_outcomes.id_pj_categories', '=', 'pj_categories.id')
            ->selectRaw('pj_categories.priority, pj_categories.name, count(*) as total')
            ->groupBy('pj_categories.priority', 'pj_categories.name')
            ->orderBy('pj_categories.priority');

        if ($tahunPelajaran) {
            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                  ->where('program_kerja.id_tahun_pelajaran', $tahunPelajaran);
        }
 
        // 5. Aplikasikan kondisi where hanya jika $orgId tidak null
        if ($orgId !== null) {
            $query->where('program_kerja.id_organization', $orgId);
        }
 
        $results = $query->get();
 
        $series = [];
        $labels = [];
 
        foreach ($results as $row) {
            $series[] = $row->total;
            $labels[] = "Prioritas {$row->priority} - {$row->name}";
        }
 
        // Biar apex tetap punya data (kalau kosong, pie chart bisa “blank”)
        if (empty($series)) {
            $series = [0];
            $labels = ['Tidak Ada Data'];
        }
 
        return [
            'chart' => [
                'type' => 'donut',
                'height' => 320,
            ],
            'plotOptions' => [
                'pie' => [
                    'donut' => [
                        'labels' => [
                            'show' => true,
                            'total' => [
                                'show' => true,
                                'label' => 'Total',
                            ],
                        ],
                    ],
                ],
            ],
            'series' => $series,
            'labels' => $labels,
            'legend' => [
                'position' => 'bottom',
            ],
        ];
    }
}
