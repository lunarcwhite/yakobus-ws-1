<?php

namespace App\Utils;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use App\Enums\StatusFrekuensi;

class DisplayJadwalPelaksanaan
{
    /**
     * Mendapatkan format teks jadwal berdasarkan frekuensi
     */
    public static function fetch(Model $record): array
    {
        $frekuensi = $record->frekuensi;
        $relasiDates = $record->tanggalFrekuensiPelaksanaanProject;

        if (! $record->tanggal_mulai_kegiatan) {
            return [
                'Tanggal pelaksanaan event belum diisi',
            ];
        }

        if (! $relasiDates || $relasiDates->isEmpty()) {
            return [
                'Belum ada data pelaksanaan.',
                'Silahkan klik tombol "Sinkronisasi Tanggal Pelaksanaan"',
                'Silahkan scroll ke kanan untuk menemukan tombol sinkronisasi'
            ];
        }

        $formatDate = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '?';

        if (in_array($frekuensi, [StatusFrekuensi::Sekali, StatusFrekuensi::Harian, StatusFrekuensi::Mingguan])) {
            $minDate = $relasiDates->min('tanggal_mulai');
            $maxDate = $relasiDates->max('tanggal_selesai');

            return [$formatDate($minDate) . ' - ' . $formatDate($maxDate)];
        }

        if ($frekuensi === StatusFrekuensi::BiWeekly) {
            $minDate = $relasiDates->min('tanggal_mulai');
            $maxDate = $relasiDates->max('tanggal_selesai');

            $textHari = '';
            if ($record->biWeeklyDates) {
                $textHari = " ({$record->biWeeklyDates->hari1}, {$record->biWeeklyDates->hari2})";
            }

            return [$formatDate($minDate) . ' - ' . $formatDate($maxDate) . $textHari];
        }

        if (in_array($frekuensi, [StatusFrekuensi::Bulanan, StatusFrekuensi::Bulan2, StatusFrekuensi::Kuartal])) {
            return $relasiDates->map(function ($item) use ($formatDate) {
                return $formatDate($item->tanggal_mulai) . ' - ' . $formatDate($item->tanggal_selesai);
            })->toArray();
        }

        return [];
    }

    /**
     * Mendapatkan warna badge/text berdasarkan jarak hari
     */
    public static function getColor(Model $record): string
    {
        $tanggalTerdekat = self::getTanggalTerdekat($record);

        if (! $tanggalTerdekat) {
            return 'gray';
        }

        $selisihHari = now()->startOfDay()->diffInDays(Carbon::parse($tanggalTerdekat->tanggal_mulai)->startOfDay(), false);

        if ($selisihHari == 0) return 'danger';
        if ($selisihHari <= 7) return 'warning';
        return 'success';
    }

    /**
     * Mendapatkan teks tooltip informatif
     */
    public static function getTooltip(Model $record): ?string
    {
        $relasiDates = $record->tanggalFrekuensiPelaksanaanProject;

        if (! $relasiDates || $relasiDates->isEmpty()) {
            return 'Jadwal belum diatur.';
        }

        $tanggalTerdekat = self::getTanggalTerdekat($record);

        if (! $tanggalTerdekat) {
            return 'Semua jadwal pelaksanaan telah terlewati.';
        }

        $selisihHari = now()->startOfDay()->diffInDays(Carbon::parse($tanggalTerdekat->tanggal_mulai)->startOfDay(), false);
        $tglFormat = Carbon::parse($tanggalTerdekat->tanggal_mulai)->translatedFormat('d M Y');

        if ($selisihHari == 0) {
            return "Perhatian: Jadwal terdekat adalah Hari Ini ({$tglFormat})!";
        }

        if ($selisihHari <= 7) {
            return "Mendekati jadwal: H-{$selisihHari} ({$tglFormat})";
        }

        return "Jadwal terdekat berikutnya dalam {$selisihHari} hari ({$tglFormat})";
    }

    /**
     * Helper internal untuk memangkas duplikasi query pencarian tanggal terdekat
     */
    private static function getTanggalTerdekat(Model $record)
    {
        $relasiDates = $record->tanggalFrekuensiPelaksanaanProject;

        if (! $relasiDates || $relasiDates->isEmpty()) {
            return null;
        }

        return $relasiDates
            ->where('tanggal_mulai', '>=', now()->startOfDay())
            ->sortBy('tanggal_mulai')
            ->first();
    }

    /**
     * Mendapatkan format teks untuk satu baris jadwal (Child Model)
     */
    public static function getDetailState(Model $record): string
    {
        $formatDate = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '?';
        return $formatDate($record->tanggal_mulai) . ' - ' . $formatDate($record->tanggal_selesai);
    }

    /**
     * Mendapatkan warna badge untuk satu baris jadwal (Child Model)
     */
    public static function getDetailColor(Model $record): string
    {
        if (! $record->tanggal_mulai) {
            return 'gray';
        }

        $selisihHari = now()->startOfDay()->diffInDays(Carbon::parse($record->tanggal_mulai)->startOfDay(), false);

        if ($selisihHari < 0) return 'gray'; // Sudah lewat
        if ($selisihHari == 0) return 'danger'; // Hari ini
        if ($selisihHari <= 7) return 'warning'; // Kurang dari 7 hari

        return 'success'; // Masih lama
    }

    /**
     * Mendapatkan teks tooltip untuk satu baris jadwal (Child Model)
     */
    public static function getDetailTooltip(Model $record): string
    {
        if (! $record->tanggal_mulai) {
            return 'Tanggal belum diatur.';
        }

        $selisihHari = now()->startOfDay()->diffInDays(Carbon::parse($record->tanggal_mulai)->startOfDay(), false);
        $tglFormat = Carbon::parse($record->tanggal_mulai)->translatedFormat('d M Y');

        if ($selisihHari < 0) return 'Jadwal telah terlewati.';
        if ($selisihHari == 0) return "Perhatian: Jadwal adalah Hari Ini ({$tglFormat})!";
        if ($selisihHari <= 7) return "Mendekati jadwal: H-{$selisihHari} ({$tglFormat})";

        return "Jadwal dalam {$selisihHari} hari ({$tglFormat})";
    }
}
