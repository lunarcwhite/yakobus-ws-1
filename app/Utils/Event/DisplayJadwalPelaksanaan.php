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
        $frekuensi = StatusFrekuensi::fromValue($record->frekuensi);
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

        if ($frekuensi && $frekuensi->isMultiTanggal()) {
            return $relasiDates->map(function ($item) use ($formatDate) {
                if ($item->tanggal_mulai && $item->tanggal_selesai && Carbon::parse($item->tanggal_mulai)->isSameDay(Carbon::parse($item->tanggal_selesai))) {
                    return $formatDate($item->tanggal_mulai);
                }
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

            if ($minDate && $maxDate && Carbon::parse($minDate)->isSameDay(Carbon::parse($maxDate))) {
                return [$formatDate($minDate) . $textHari];
            }

            return [$formatDate($minDate) . ' - ' . $formatDate($maxDate) . $textHari];
        }

        // Sekali, Harian, Mingguan, DuaMingguan
        $minDate = $relasiDates->min('tanggal_mulai');
        $maxDate = $relasiDates->max('tanggal_selesai');

        if ($minDate && $maxDate && Carbon::parse($minDate)->isSameDay(Carbon::parse($maxDate))) {
            return [$formatDate($minDate)];
        }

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
        ['start' => $start, 'end' => $end, 'days' => $days] = self::getDetailSchedule($record, includeDays: true);

        if ($start && $end && Carbon::parse($start)->isSameDay(Carbon::parse($end))) {
            return $formatDate($start) . $days;
        }

        return $formatDate($start) . ' - ' . $formatDate($end) . $days;
    }

    public static function getDetailSchedule(Model $record, bool $includeDays = false): array
    {
        $parent = $record->tanggalPelaksanaanKegiatan;
        $frekuensi = StatusFrekuensi::fromValue($parent?->frekuensi);
        if ($frekuensi && $frekuensi->isSingleTanggal()) {
            $siblingDates = $parent->tanggalFrekuensiPelaksanaanProject;
            if ($siblingDates && $siblingDates->isNotEmpty()) {
                $minDate = $siblingDates->min('tanggal_mulai');
                $maxDate = $siblingDates->max('tanggal_selesai');

                $textHari = '';
                if ($includeDays && $frekuensi === StatusFrekuensi::BiWeekly && $parent->biWeeklyDates) {
                    $textHari = " ({$parent->biWeeklyDates->hari1}, {$parent->biWeeklyDates->hari2})";
                }

                return ['start' => $minDate, 'end' => $maxDate, 'days' => $textHari];
            }
        }

        return ['start' => $record->tanggal_mulai, 'end' => $record->tanggal_selesai, 'days' => ''];
    }

    /**
     * Mendapatkan warna badge untuk satu baris jadwal (Child Model)
     */
    public static function getDetailColor(Model $record): string
    {
        $parent = $record->tanggalPelaksanaanKegiatan;
        $frekuensi = StatusFrekuensi::fromValue($parent?->frekuensi);
        if ($frekuensi && $frekuensi->isSingleTanggal()) {
            $siblingDates = $parent->tanggalFrekuensiPelaksanaanProject;
            if ($siblingDates && $siblingDates->isNotEmpty()) {
                $minDate = $siblingDates->min('tanggal_mulai');
                $maxDate = $siblingDates->max('tanggal_selesai');

                if ($minDate && $maxDate) {
                    $today = now()->startOfDay();
                    $start = Carbon::parse($minDate)->startOfDay();
                    $end = Carbon::parse($maxDate)->startOfDay();

                    if ($today->between($start, $end)) {
                        return 'success';
                    }
                    if ($today->lt($start)) {
                        $diff = $today->diffInDays($start, false);
                        if ($diff == 0) return 'danger';
                        if ($diff <= 7) return 'warning';
                        return 'success';
                    }
                    return 'gray';
                }
            }
        }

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
        $parent = $record->tanggalPelaksanaanKegiatan;
        $frekuensi = StatusFrekuensi::fromValue($parent?->frekuensi);
        if ($frekuensi && $frekuensi->isSingleTanggal()) {
            $siblingDates = $parent->tanggalFrekuensiPelaksanaanProject;
            if ($siblingDates && $siblingDates->isNotEmpty()) {
                $minDate = $siblingDates->min('tanggal_mulai');
                $maxDate = $siblingDates->max('tanggal_selesai');

                if ($minDate && $maxDate) {
                    $today = now()->startOfDay();
                    $start = Carbon::parse($minDate)->startOfDay();
                    $end = Carbon::parse($maxDate)->startOfDay();

                    if ($today->between($start, $end)) {
                        $endFormatted = $end->translatedFormat('d M Y');
                        return "Event sedang berlangsung (s/d {$endFormatted})";
                    }
                    if ($today->lt($start)) {
                        $diff = $today->diffInDays($start, false);
                        $startFormatted = $start->translatedFormat('d M Y');
                        if ($diff == 0) return "Perhatian: Jadwal mulai adalah Hari Ini ({$startFormatted})!";
                        if ($diff <= 7) return "Mendekati jadwal mulai: H-{$diff} ({$startFormatted})";
                        return "Jadwal mulai dalam {$diff} hari ({$startFormatted})";
                    }
                    return 'Jadwal pelaksanaan telah berakhir.';
                }
            }
        }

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

    /**
     * Mendapatkan opsi dropdown tanggal frekuensi untuk formulir pengajuan pencairan / event.
     * Menampilkan label deskriptif rentang tanggal lengkap (contoh: "Kuartal 1: 28 Aug 2026 - 30 Sep 2026").
     */
    public static function getDropdownOptionsForEvent(?int $idEvent): array
    {
        if (!$idEvent) {
            return [];
        }

        $relations = ['tanggalPelaksanaanKegiatan'];
        if (\Illuminate\Support\Facades\Schema::hasTable('approval_lpj')) {
            $relations[] = 'approvalLpj';
        }

        $allFrekuensi = \App\Models\TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
            ->with($relations)
            ->orderBy('tanggal_mulai', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($allFrekuensi->isEmpty()) {
            return [];
        }

        $frekuensiKegiatan = StatusFrekuensi::fromValue($allFrekuensi->first()?->tanggalPelaksanaanKegiatan?->frekuensi);

        return $allFrekuensi->values()->mapWithKeys(function ($item, $index) use ($frekuensiKegiatan, $allFrekuensi) {
            $formatDate = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '?';
            $dateRange = ($item->tanggal_mulai && $item->tanggal_selesai && Carbon::parse($item->tanggal_mulai)->isSameDay(Carbon::parse($item->tanggal_selesai)))
                ? $formatDate($item->tanggal_mulai)
                : ($formatDate($item->tanggal_mulai) . ' - ' . $formatDate($item->tanggal_selesai));

            $prefix = '';
            if (!empty($item->nama_sub_kegiatan)) {
                $prefix = $item->nama_sub_kegiatan . ': ';
            } elseif ($frekuensiKegiatan) {
                if ($frekuensiKegiatan === StatusFrekuensi::Kuartal) {
                    $prefix = 'Kuartal ' . ($index + 1) . ': ';
                } elseif ($frekuensiKegiatan === StatusFrekuensi::Bulanan) {
                    $bulanNama = Carbon::parse($item->tanggal_mulai)->translatedFormat('F Y');
                    $prefix = "Bulan " . ($index + 1) . " ({$bulanNama}): ";
                } elseif ($frekuensiKegiatan === StatusFrekuensi::Bulan2) {
                    $prefix = 'Periode 2-Bulanan ' . ($index + 1) . ': ';
                } elseif ($frekuensiKegiatan->isMultiTanggal()) {
                    $prefix = 'Periode ' . ($index + 1) . ': ';
                } elseif ($frekuensiKegiatan === StatusFrekuensi::Mingguan || $frekuensiKegiatan === StatusFrekuensi::BiWeekly || $frekuensiKegiatan === StatusFrekuensi::DuaMingguan) {
                    $prefix = 'Pertemuan ' . ($index + 1) . ': ';
                } elseif ($frekuensiKegiatan === StatusFrekuensi::Harian) {
                    $prefix = 'Hari ' . ($index + 1) . ': ';
                } elseif ($allFrekuensi->count() > 1) {
                    $prefix = 'Sesi ' . ($index + 1) . ': ';
                }
            }

            $suffix = $item->isLpjSubmittedOrApproved() ? ' (LPJ Telah Disubmit)' : '';
            $label = ($prefix ? ($prefix . $dateRange) : $dateRange) . $suffix;

            return [$item->id => $label];
        })->toArray();
    }
}
