<?php
 
namespace App\Filament\Widgets\Penjadwalan;
 
use App\Models\Kelas;
use App\Models\Organization;
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
 
use Filament\Widgets\Concerns\InteractsWithPageFilters;
 
class JpModalVsDemandWidget extends ApexChartWidget
{
    use HasPageShield;
    use InteractsWithPageFilters;
 
    protected static ?string $chartId = 'JpModalVsDemandWidget';
 
    protected static ?string $heading = 'Perbandingan JP Modal vs Demand';
 
    protected static ?int $sort = 1;
 
    protected string|int|array $columnSpan = 'full';
 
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
        $jpService = app(JpCalculator::class);
 
        // Tentukan Organisasi berdasarkan filter halaman
        $orgId = $this->filters['organization_id'] ?? $this->filters['id_organization'] ?? null;
 
        if ($orgId === '') {
            $orgId = null;
        } elseif ($orgId === null && !$user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            $orgId = $user->organizationId();
        }
 
        // 3. Terapkan filter ke query Kelas
        $kelasQuery = Kelas::query();
 
        if ($orgId !== null) {
            $kelasQuery->where('id_organization', $orgId);
        }
 
        $kelasList = $kelasQuery->get(['id', 'nama_kelas']);
 
        $labels = [];
        $supplyData = [];
        $demandData = [];
        $jpPembelajaranData = [];
 
        foreach ($kelasList as $kelas) {
            $labels[] = $kelas->nama_kelas;
 
            $hasilJpPembelajaran = $jpService->hitungJpPembelajaranPerKelas($kelas->id);
            $jpPembelajaranData[] = (float) $hasilJpPembelajaran['totalJp'];
 
            $supplyData[] = (float) $jpService->hitungJpSupplyPerKelas($kelas->id);
            $demandData[] = (float) $jpService->hitungJpDemandPerKelas($kelas->id);
        }
 
        return [
            'chart' => [
                'type' => 'bar',
                'height' => 380,
            ],
            'series' => [
                [
                    'name' => 'Modal JP (Supply)',
                    'data' => $supplyData,
                ],
                [
                    'name' => 'JP Pembelajaran (KBM)',
                    'data' => $jpPembelajaranData,
                ],
                [
                    'name' => 'Demand JP (Dibutuhkan)',
                    'data' => $demandData,
                ],
            ],
            'xaxis' => [
                'categories' => $labels,
                'labels' => [
                    'style' => [
                        'fontWeight' => 600,
                    ],
                ],
            ],
            // Memberikan warna yang berbeda untuk setiap jenis bar (Supply, Pembelajaran, Demand)
            'colors' => ['#10b981', '#3b82f6', '#ef4444'], // Hijau (Supply), Biru (KBM), Merah (Demand)
            'plotOptions' => [
                'bar' => [
                    'horizontal' => false,
                    'columnWidth' => '55%',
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
            'legend' => [
                'position' => 'bottom',
            ],
        ];
    }
}
