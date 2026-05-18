<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\ProgramKerja;
use App\Models\Organization; // Wajib di-import untuk filter
use App\Utils\Penjadwalan\JpCalculator;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Widgets\ChartWidget;

class TopDemandProjectWidget extends ChartWidget
{
    use HasPageShield;

    protected static ?string $chartId = 'TopDemandProjectWidget';

    public ?string $heading = 'Top 10 Project dengan Demand Tertinggi';
    protected static ?int $sort = 4;
    protected int | string | array $columnSpan = 'full';

    // 1. Tambahkan properti filter
    public ?string $filter = '';

    // 2. Tambahkan method getFilters untuk dropdown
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

        // 3. Tentukan $orgId berdasarkan filter yang dipilih
        $orgId = $user->id_organization; // Default

        if (filled($this->filter)) {
            $orgId = $this->filter;
        } elseif ($this->filter === '' && $user->hasAnyRole(['PLH', 'SUPER_ADMIN'])) {
            $orgId = null; // Tampilkan dari semua unit jika filter kosong
        }

        // 4. Bangun query dasar
        $query = ProgramKerja::query()
            ->with(['tanggalPelaksanaanKegiatan' => fn($q) => $q->with('biWeeklyDates')]);

        // 5. Terapkan kondisi WHERE hanya jika $orgId tidak null
        if ($orgId !== null) {
            $query->where('id_organization', $orgId);
        }

        $projects = $query->get();

        $projectData = [];

        // 6. Kalkulasi total waktu untuk setiap project
        foreach ($projects as $project) {
            // Pastikan kamu sudah menambahkan method ini di JpCalculator.php
            $totalMenit = $jpService->hitungTotalMenitProgramKerja($project);

            if ($totalMenit > 0) {
                // Ganti ->nama dengan nama kolom yang sesuai di tabel program_kerja kamu
                $namaProject = $project->nama_program_kerja ?? 'Project ID ' . $project->id;

                // Jika judul project sama dari unit berbeda (karena filter "Semua Unit"), 
                // kita tambahkan ID agar key array tidak tertimpa
                $keyProject = $orgId === null ? $namaProject . ' (#' . $project->id . ')' : $namaProject;

                $projectData[$keyProject] = $totalMenit;
            }
        }

        // 7. Urutkan dari yang terbesar dan ambil 10 teratas
        arsort($projectData);
        $topProjects = array_slice($projectData, 0, 10, true);

        $labels = [];
        $data = [];

        foreach ($topProjects as $name => $menit) {
            $labels[] = strlen($name) > 35 ? substr($name, 0, 35) . '...' : $name;
            $data[] = round($menit / 60, 1); // Konversi ke Jam
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Kebutuhan Waktu (Jam)',
                    'data' => $data,
                    'backgroundColor' => '#f59e0b', // Warna amber/orange
                    'borderRadius' => 4,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y', // Membuat bar chart menjadi horizontal
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
