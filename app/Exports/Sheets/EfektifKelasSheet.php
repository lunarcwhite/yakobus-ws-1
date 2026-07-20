<?php

namespace App\Exports\Sheets;

use App\Exports\JadwalKelasExport;
use App\Models\Kelas;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class EfektifKelasSheet implements FromView, WithTitle, ShouldAutoSize
{
    public function __construct(
        protected Kelas $kelas,
    ) {}

    public function view(): View
    {
        // Kumpulkan semua PenjadwalanEfektifKelas dari seluruh periode efektif kelas,
        // lalu urutkan berdasarkan tanggal mulai periode efektifnya.
        $efektifKelas = collect();

        foreach ($this->kelas->penjadwalanEfektif as $efektif) {
            foreach ($efektif->penjadwalanEfektifKelas as $item) {
                $efektifKelas->push($item);
            }
        }

        $efektifKelas = $efektifKelas
            ->sortBy(fn($item) => $item->penjadwalanEfektif?->tanggal_mulai)
            ->values();

        return view('excel.jadwal-kelas-efektif', [
            'kelas' => $this->kelas,
            'efektifKelas' => $efektifKelas,
        ]);
    }

    public function title(): string
    {
        return JadwalKelasExport::sanitizeSheetTitle('EFEKTIF - ' . $this->kelas->nama_kelas);
    }
}
