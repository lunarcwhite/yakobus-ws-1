<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\ProgramKerja;
use App\Models\Organization; // Pastikan untuk import model Organization
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class DistribusiPrioritasWidget extends ApexChartWidget
{
    use HasPageShield;

    protected static ?string $chartId = 'DistribusiPrioritasWidget';

    protected static ?string $heading = 'Distribusi Prioritas Project';

    protected string|int|array $columnSpan = 'full';

    protected static bool $isLazy = true;

    // 1. Tambahkan properti filter
    public ?string $filter = '';

    // 2. Tambahkan method getFilters() untuk opsi dropdown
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

    protected function getOptions(): array
    {
        $user = auth()->user();

        // 3. Logika untuk menentukan $orgId berdasarkan filter
        $orgId = $user->id_organization; // Default

        if (filled($this->filter)) {
            $orgId = $this->filter;
        } elseif ($this->filter === '' && $user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            $orgId = null; // Menampilkan semua data
        }

        // 4. Bangun query dasar
        $query = ProgramKerja::query()
            ->join('kategori_outcomes', 'program_kerja.id_kategori_outcome', '=', 'kategori_outcomes.id')
            ->join('pj_categories', 'kategori_outcomes.id_pj_categories', '=', 'pj_categories.id')
            ->selectRaw('pj_categories.priority, count(*) as total')
            ->groupBy('pj_categories.priority')
            ->orderBy('pj_categories.priority');

        // 5. Aplikasikan kondisi where hanya jika $orgId tidak null
        if ($orgId !== null) {
            $query->where('program_kerja.id_organization', $orgId);
        }

        $data = $query->pluck('total', 'pj_categories.priority')->toArray();

        // Biar apex tetap punya data (kalau kosong, pie chart bisa “blank”)
        if (empty($data)) {
            $data = [1 => 0];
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
            'series' => array_values($data),
            'labels' => array_map(fn($p) => "Prioritas {$p}", array_keys($data)),
            'legend' => [
                'position' => 'bottom',
            ],
        ];
    }
}
