<?php

namespace App\Utils;

use App\Models\Kelas;
use App\Models\PenjadwalanEfektif;

class JpCalculator
{
    public function calcDurasi(?Kelas $kelas): array
    {
        if (! $kelas) {
            return [
                'sekolah' => null,
                'pembelajaran' => null,
                'istirahat_total' => 0,
                'sekolah_bersih' => null,
                'pembelajaran_bersih' => null,
                'istirahat_rows' => [],
            ];
        }

        $durasiSekolah = TimeMath::minutesDiff($kelas->jam_mulai_sekolah, $kelas->jam_selesai_sekolah);
        $durasiPembelajaran = TimeMath::minutesDiff($kelas->jam_efektif_mulai_pembelajaran, $kelas->jam_efektif_selesai_pembelajaran);

        $rows = [];
        $totalIstirahat = 0;

        foreach ($kelas->jamIstirahat ?? [] as $i => $ist) {
            $d = TimeMath::minutesDiff($ist->jam_mulai, $ist->jam_selesai);
            $totalIstirahat += $d;

            $rows[] = [
                'label' => 'Istirahat ' . ($i + 1),
                'mulai' => $ist->jam_mulai,
                'selesai' => $ist->jam_selesai,
                'durasi' => $d,
            ];
        }

        return [
            'sekolah' => $durasiSekolah,
            'pembelajaran' => $durasiPembelajaran,
            'istirahat_total' => $totalIstirahat,
            'sekolah_bersih' => max(0, $durasiSekolah - $totalIstirahat),
            'pembelajaran_bersih' => max(0, $durasiPembelajaran - $totalIstirahat),
            'istirahat_rows' => $rows,
        ];
    }

    public function calcHariEfektifSekolah(int $orgId): int
    {
        $hariEfektif = PenjadwalanEfektif::query()
            ->where('id_unit', $orgId)
            ->distinct('tanggal_mulai')
            ->count('tanggal_mulai');

        $calendar = app(AcademicCalendar::class);
        [$minDate, $maxDate] = $calendar->getYearRange($orgId);

        $holidayDays = $calendar->countHolidayDays($minDate, $maxDate);

        return max(0, $hariEfektif - $holidayDays);
    }

    public function calcJpTotals(int $hariEfektifSekolah, array $durasi, ?Kelas $kelas): array
    {
        $durasiPerJp = (int) ($kelas?->durasi_per_jp ?? 0);
        $durasiPerJp = $durasiPerJp > 0 ? $durasiPerJp : 1;

        $jpPerHariSekolah = ($durasi['sekolah_bersih'] ?? 0) / $durasiPerJp;
        $jpPerHariBelajar = ($durasi['pembelajaran_bersih'] ?? 0) / $durasiPerJp;

        $jpTotalSekolah = $hariEfektifSekolah * $jpPerHariSekolah;
        $jpTotalBelajar = $hariEfektifSekolah * $jpPerHariBelajar;

        return [
            'hari_efektif' => $hariEfektifSekolah,
            'jp_total_sekolah' => (float) $jpTotalSekolah,
            'jp_total_pembelajaran' => (float) $jpTotalBelajar,
            'sisa_jp' => (float) max(0, $jpTotalSekolah - $jpTotalBelajar),
        ];
    }

    public function calcAll(int $orgId, ?Kelas $kelas): array
    {
        $durasi = $this->calcDurasi($kelas);
        $hariEfektifSekolah = $this->calcHariEfektifSekolah($orgId);
        $kalkulasi = $this->calcJpTotals($hariEfektifSekolah, $durasi, $kelas);

        return [
            'durasi' => $durasi,
            'kalkulasi' => $kalkulasi,
        ];
    }
}
