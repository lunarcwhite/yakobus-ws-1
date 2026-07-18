<?php

namespace App\Exports\Sheets;

use App\Exports\JadwalKelasExport;
use App\Models\Kelas;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class MasterKelasSheet implements FromView, WithTitle, ShouldAutoSize
{
    public function __construct(
        protected Kelas $kelas,
    ) {}

    public function view(): View
    {
        // Urutkan hari master: Senin → Sabtu
        $hariUrut = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        $penjadwalanKelas = $this->kelas->penjadwalanKelas->sortBy(function ($item) use ($hariUrut) {
            $idx = array_search($item->nama_hari, $hariUrut, true);
            return $idx === false ? 99 : $idx;
        })->values();

        return view('excel.jadwal-kelas-master', [
            'kelas' => $this->kelas,
            'penjadwalanKelas' => $penjadwalanKelas,
        ]);
    }

    public function title(): string
    {
        return JadwalKelasExport::sanitizeSheetTitle('MASTER - ' . $this->kelas->nama_kelas);
    }
}
