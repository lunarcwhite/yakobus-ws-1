<?php

namespace App\Utils\Event;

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
            ];
        }

        $formatDate = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '?';

        if (StatusFrekuensi::isMultiTanggalValue($frekuensi)) {
            return $relasiDates->map(function ($item) use ($formatDate) {
                return $formatDate($item->tanggal_mulai) . ' - ' . $formatDate($item->tanggal_selesai);
            })->toArray();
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

        // Sekali, Harian, Mingguan, DuaMingguan
        $minDate = $relasiDates->min('tanggal_mulai');
        $maxDate = $relasiDates->max('tanggal_selesai');

        return [$formatDate($minDate) . ' - ' . $formatDate($maxDate)];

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
        if ($record->offsetExists('_memoizedTanggalTerdekat')) {
            $record->offsetUnset('_memoizedTanggalTerdekat');
        }

        if (isset($record->_memoizedTanggalTerdekat)) {
            return $record->_memoizedTanggalTerdekat === false ? null : $record->_memoizedTanggalTerdekat;
        }

        $relasiDates = $record->relationLoaded('tanggalFrekuensiPelaksanaanProject')
            ? $record->tanggalFrekuensiPelaksanaanProject
            : $record->tanggalFrekuensiPelaksanaanProject;

        if (! $relasiDates || $relasiDates->isEmpty()) {
            if ($record instanceof TanggalPelaksanaanKegiatan || property_exists($record, '_memoizedTanggalTerdekat')) {
                $record->_memoizedTanggalTerdekat = false;
            }
            return null;
        }

        $todayStr = now()->startOfDay()->format('Y-m-d');

        $found = $relasiDates
            ->where('tanggal_mulai', '>=', $todayStr)
            ->sortBy('tanggal_mulai')
            ->first();

        if ($record instanceof TanggalPelaksanaanKegiatan || property_exists($record, '_memoizedTanggalTerdekat')) {
            $record->_memoizedTanggalTerdekat = $found ?? false;
        }

        return $found;
    }

    /**
     * Mendapatkan format teks untuk satu baris jadwal (Child Model)
     */
    public static function getDetailState(Model $record): string
    {
        $formatDate = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '?';

        $parent = $record->tanggalPelaksanaanKegiatan;
        if ($parent && StatusFrekuensi::isSingleTanggalValue($parent->frekuensi)) {
            $siblingDates = $parent->tanggalFrekuensiPelaksanaanProject;
            if ($siblingDates && $siblingDates->isNotEmpty()) {
                $minDate = $siblingDates->min('tanggal_mulai');
                $maxDate = $siblingDates->max('tanggal_selesai');

                $textHari = '';
                $frekuensi = $parent->frekuensi instanceof StatusFrekuensi
                    ? $parent->frekuensi
                    : StatusFrekuensi::tryFrom((int)$parent->frekuensi);

                if ($frekuensi === StatusFrekuensi::BiWeekly && $parent->biWeeklyDates) {
                    $textHari = " ({$parent->biWeeklyDates->hari1}, {$parent->biWeeklyDates->hari2})";
                }

                if ($minDate && $maxDate && Carbon::parse($minDate)->isSameDay(Carbon::parse($maxDate))) {
                    return $formatDate($minDate) . $textHari;
                }
                return $formatDate($minDate) . ' - ' . $formatDate($maxDate) . $textHari;
            }
        }

        if ($record->tanggal_mulai && $record->tanggal_selesai && Carbon::parse($record->tanggal_mulai)->isSameDay(Carbon::parse($record->tanggal_selesai))) {
            return $formatDate($record->tanggal_mulai);
        }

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
