<?php

namespace App\Exports;

use App\Exports\Concerns\SanitizesSheetTitle;
use App\Exports\Sheets\EfektifKelasSheet;
use App\Exports\Sheets\MasterKelasSheet;
use App\Models\Kelas;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class JadwalKelasExport implements WithMultipleSheets, ShouldAutoSize
{
    use SanitizesSheetTitle;

    protected Collection $kelasList;

    public function __construct(Collection $kelasList)
    {
        $this->kelasList = $kelasList;
    }

    public function sheets(): array
    {
        $sheets = [];
        $usedTitles = [];

        /** @var Kelas $kelas */
        foreach ($this->kelasList as $kelas) {
            // Sheet jadwal mingguan (master blueprint per hari)
            $masterTitle = $this->uniqueTitle('MASTER - ' . $kelas->nama_kelas, $usedTitles);
            $sheets[] = new MasterKelasSheet($kelas);

            // Sheet jadwal efektif (per tanggal pelaksanaan)
            $efektifTitle = $this->uniqueTitle('EFEKTIF - ' . $kelas->nama_kelas, $usedTitles);
            $sheets[] = new EfektifKelasSheet($kelas);

            // Tandai title yang sudah dipakai (anti duplikat)
            $usedTitles[] = $masterTitle;
            $usedTitles[] = $efektifTitle;
        }

        return $sheets;
    }
}
