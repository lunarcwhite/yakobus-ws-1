<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Models\Organization; // Pastikan model ini di-import
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Widgets\ChartWidget;

class JpModalVsDemandWidget extends ChartWidget
{
    use HasPageShield;

    protected static ?string $chartId = 'JpModalVsDemandWidget';

    protected ?string $heading = 'Perbandingan JP Modal vs Demand';

    protected static ?int $sort = 1;

    public ?string $filter = '';
    protected string|int|array $columnSpan = 'full';

    public function getDescription(): ?string
    {
        return 'Perbandingan antara JP tersedia, pembelajaran, dan kebutuhan tiap kelas';
    }

    // 1. Tambahkan method getFilters persis seperti di widget anggaran

    protected function getFilters(): ?array
    {
        $user = auth()->user();

        if ($user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            return [
                '' => 'Semua unit/division',
            ] + Organization::query()
                ->pendidikan()
                ->orderBy('nama_organization')
                ->pluck('nama_organization', 'id')
                ->toArray();
        }

        $org = Organization::find($user->id_organization);
        return [
            (string) $user->id_organization => $org?->nama_organization ?? 'Unit/division Saya',
        ];
    }

    protected function getData(): array
    {
        $user = auth()->user();
        $jpService = app(JpCalculator::class);

        // 2. Sesuaikan penentuan Organisasi berdasarkan filter yang dipilih
        $orgId = $user->id_organization; // Default ke organisasi user sendiri

        if (filled($this->filter)) {
            // Jika user memilih dropdown organisasi tertentu
            $orgId = $this->filter;
        } elseif ($this->filter === '' && $user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            // Jika filter kosong ('') dan user adalah admin, berarti "Semua unit/division"
            $orgId = null;
        }

        // 3. Terapkan filter ke query Kelas
        $kelasQuery = Kelas::query();

        // Hanya filter berdasarkan id_organization jika $orgId tidak null
        if ($orgId !== null) {
            $kelasQuery->where('id_organization', $orgId);
        }

        $kelasList = $kelasQuery
            ->get(['id', 'nama_kelas']);

        $labels = [];
        $supplyData = [];
        $demandData = [];
        $jpPembelajaranData = [];

        foreach ($kelasList as $kelas) {
            $labels[] = $kelas->nama_kelas;

            $hasilJpPembelajaran = $jpService->hitungJpPembelajaranPerKelas($kelas->id);
            $jpPembelajaranData[] = $hasilJpPembelajaran['totalJp'];

            $supplyData[] = $jpService->hitungJpSupplyPerKelas($kelas->id);
            $demandData[] = $jpService->hitungJpDemandPerKelas($kelas->id);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Modal JP',
                    'data' => $supplyData,
                ],
                [
                    'label' => 'JP Pembelajaran',
                    'data' => $jpPembelajaranData,
                ],
                [
                    'label' => 'Demand JP',
                    'data' => $demandData,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
