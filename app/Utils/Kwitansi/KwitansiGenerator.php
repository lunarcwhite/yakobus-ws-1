<?php

namespace App\Utils\Kwitansi;

use App\Models\PengajuanPencairanAnggaran;
use App\Models\PengajuanAnggaranDiterima;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\CashIn;
use App\Models\Defisit;
use Illuminate\Support\Carbon;

class KwitansiGenerator
{
    public static function toRoman($month)
    {
        $romans = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        return $romans[(int)$month] ?? 'I';
    }

    public static function formatTahunAjaran($tahunPelajaranStr)
    {
        if (preg_match('/^(\d{4})[\/\-](\d{4})$/', trim($tahunPelajaranStr), $matches)) {
            return substr($matches[1], 2, 2) . substr($matches[2], 2, 2);
        }
        if (preg_match('/^\d{4}$/', trim($tahunPelajaranStr))) {
            return trim($tahunPelajaranStr);
        }
        $digits = preg_replace('/\D/', '', $tahunPelajaranStr);
        if (strlen($digits) === 8) {
            return substr($digits, 2, 2) . substr($digits, 6, 2);
        }
        return $tahunPelajaranStr;
    }

    public static function generateForDiterima(PengajuanAnggaranDiterima $record)
    {
        $pencairan = $record->pengajuanPencairanAnggaran;
        if (!$pencairan) return null;

        $org = $pencairan->getOrganization();
        $unitCode = $org ? $org->nama_organization : 'UNIT';

        $tp = $pencairan->getTahunPelajaran();
        $schoolYear = $tp ? self::formatTahunAjaran($tp->tahun_pelajaran) : '2627';

        $dateStr = $record->tanggal_cek ?: now();
        $date = Carbon::parse($dateStr);
        $monthRoman = self::toRoman($date->format('n'));
        $year = $date->format('Y');

        $prefix = "%/" . $unitCode . "/" . $schoolYear . "/%";
        $existing = PengajuanAnggaranDiterima::where('no_kwitansi', 'like', $prefix)
            ->pluck('no_kwitansi')
            ->map(function ($no) {
                $parts = explode('/', $no);
                return is_numeric($parts[0]) ? (int)$parts[0] : 0;
            });

        $nextNum = $existing->max() + 1;
        $seqNum = str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        return "{$seqNum}/{$unitCode}/{$schoolYear}/{$monthRoman}/{$year}";
    }

    public static function generateForDiambil(PengajuanAnggaranDiambil $record)
    {
        $pencairan = $record->pengajuanPencairanAnggaran;
        if (!$pencairan) return null;

        $org = $pencairan->getOrganization();
        $unitCode = $org ? $org->nama_organization : 'UNIT';

        $tp = $pencairan->getTahunPelajaran();
        $schoolYear = $tp ? self::formatTahunAjaran($tp->tahun_pelajaran) : '2627';

        $dateStr = $record->tanggal_diambil ?: now();
        $date = Carbon::parse($dateStr);
        $monthRoman = self::toRoman($date->format('n'));
        $year = $date->format('Y');

        $prefix = "%/" . $unitCode . "/" . $schoolYear . "/%";
        $existing = PengajuanAnggaranDiambil::where('no_kwitansi', 'like', $prefix)
            ->pluck('no_kwitansi')
            ->map(function ($no) {
                $parts = explode('/', $no);
                return is_numeric($parts[0]) ? (int)$parts[0] : 0;
            });

        $nextNum = $existing->max() + 1;
        $seqNum = str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        return "{$seqNum}/{$unitCode}/{$schoolYear}/{$monthRoman}/{$year}";
    }

    public static function generateForCashIn(CashIn $record)
    {
        $programKerja = $record->tanggalFrekuensiPelaksanaanProject
            ?->tanggalPelaksanaanKegiatan
            ?->programKerja;

        $org = $programKerja?->organization;
        $unitCode = $org ? $org->nama_organization : 'UNIT';

        $tp = $programKerja?->tahunPelajaran;
        $schoolYear = $tp ? self::formatTahunAjaran($tp->tahun_pelajaran) : '2627';

        $dateStr = $record->tanggal_pengembalian ?: now();
        $date = Carbon::parse($dateStr);
        $monthRoman = self::toRoman($date->format('n'));
        $year = $date->format('Y');

        $lpjUnit = 'LPJ-' . $unitCode;
        $prefix = "%/" . $lpjUnit . "/" . $schoolYear . "/%";
        $existing = CashIn::where('no_lpj', 'like', $prefix)
            ->pluck('no_lpj')
            ->map(function ($no) {
                $parts = explode('/', $no);
                return is_numeric($parts[0]) ? (int)$parts[0] : 0;
            });

        $nextNum = $existing->max() + 1;
        $seqNum = str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        return "{$seqNum}/{$lpjUnit}/{$schoolYear}/{$monthRoman}/{$year}";
    }

    public static function generateForDefisit(Defisit $record)
    {
        $programKerja = $record->tanggalFrekuensiPelaksanaanProject
            ?->tanggalPelaksanaanKegiatan
            ?->programKerja;

        $org = $programKerja?->organization;
        $unitCode = $org ? $org->nama_organization : 'UNIT';

        $tp = $programKerja?->tahunPelajaran;
        $schoolYear = $tp ? self::formatTahunAjaran($tp->tahun_pelajaran) : '2627';

        $dateStr = $record->tanggal_pembayaran ?: now();
        $date = Carbon::parse($dateStr);
        $monthRoman = self::toRoman($date->format('n'));
        $year = $date->format('Y');

        $defUnit = 'DEF-' . $unitCode;
        $prefix = "%/" . $defUnit . "/" . $schoolYear . "/%";
        $existing = Defisit::where('no_lpj', 'like', $prefix)
            ->pluck('no_lpj')
            ->map(function ($no) {
                $parts = explode('/', $no);
                return is_numeric($parts[0]) ? (int)$parts[0] : 0;
            });

        $nextNum = $existing->max() + 1;
        $seqNum = str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        return "{$seqNum}/{$defUnit}/{$schoolYear}/{$monthRoman}/{$year}";
    }
}

