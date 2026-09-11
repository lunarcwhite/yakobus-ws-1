<?php

namespace App\Utils\Event;

use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\LinimasaProgramKerja;
use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;
use App\Enums\StatusFrekuensi;
use Carbon\Carbon;

class EventProgressCalculator
{
    /**
     * Calculate Desain Phase Score (Max: 10)
     */
    public static function getDesainScore($programKerja): float
    {
        $desainScore = 0;
        if ($programKerja) {
            if ($programKerja->isManajemenProject()) {
                return 10;
            }

            if ($programKerja->status_approval === StatusApproval::DIAPPROVE_PLH) {
                $desainScore = 10;
            } elseif ($programKerja->status_approval === StatusApproval::DIAJUKAN_KE_PLH) {
                $desainScore = 8;
            } elseif ($programKerja->status_approval === StatusApproval::DIAPPROVE_KEPALA_UNIT) {
                $desainScore = 6;
            } elseif ($programKerja->status_approval === StatusApproval::DIAJUKAN) {
                $desainScore = 4;
            }
        }
        return $desainScore;
    }

    /**
     * Check if the event has completed its data synchronization.
     * This means AktivitasKunci records have been pulled into
     * LinimasaProgramKerja via the "Tarik data linimasa event" action.
     */
    public static function isDataSyncComplete(TanggalPelaksanaanKegiatan $event): bool
    {
        if ($event->programKerja?->isManajemenProject()) {
            return true;
        }

        return LinimasaProgramKerja::whereNotNull('id_aktivitas_kunci')
            ->where('id_tanggal_pelaksanaan_kegiatan', $event->id)
            ->exists();
    }

    /**
     * Calculate Perencanaan Phase Score (Max: 20)
     */
    public static function getPerencanaanScore(TanggalFrekuensiPelaksanaanProject $freq): float
    {
        $perencanaanScore = 0;
        if ($freq->status_perencanaan === StatusPerencanaan::APPROVED) {
            $perencanaanScore = 20;
        } elseif ($freq->status_perencanaan === StatusPerencanaan::SUBMITTED) {
            $perencanaanScore = 10;
        }
        return $perencanaanScore;
    }

    /**
     * Calculate Persiapan Phase Score (Max: 20)
     */
    public static function getPersiapanScore(TanggalFrekuensiPelaksanaanProject $freq): float
    {
        $persiapanScore = 0;
        if ($freq->status_persiapan !== null) {
            $persiapanScore = 20;
        } else {
            $linimasa = $freq->linimasaProgramKerja
                ->where('input_phase', 'Preparation');

            if ($linimasa->isNotEmpty()) {
                $totalTasks = $linimasa->count();
                $completedTasks = $linimasa->where('status', 1)->count();
                $persiapanScore = ($completedTasks / $totalTasks) * 20;
            }
        }
        return $persiapanScore;
    }

    /**
     * Calculate active phase for a single frequency
     */
    public static function getFaseBerjalan(TanggalFrekuensiPelaksanaanProject $freq): string
    {
        $desainScore = self::getDesainScore($freq->tanggalPelaksanaanKegiatan?->programKerja);
        $perencanaanScore = self::getPerencanaanScore($freq);
        $persiapanScore = self::getPersiapanScore($freq);

        if ($desainScore < 10) {
            return 'Desain';
        }

        // Guard: Even if desain score is complete, check data sync.
        // The event must have AktivitasKunci records synced into LinimasaProgramKerja
        // before progressing to Perencanaan.
        $event = $freq->tanggalPelaksanaanKegiatan;
        if ($event && !self::isDataSyncComplete($event)) {
            return 'Desain';
        }

        if ($perencanaanScore < 20) {
            return 'Perencanaan';
        } elseif ($persiapanScore < 20) {
            return 'Persiapan';
        } else {
            $endDate = $freq->tanggal_selesai;
            if ($endDate) {
                $endCarbon = Carbon::parse($endDate)->endOfDay();
                if (Carbon::now()->isAfter($endCarbon)) {
                    return 'Evaluasi';
                } else {
                    return 'Pelaksanaan';
                }
            } else {
                return 'Pelaksanaan';
            }
        }
    }

    /**
     * Calculate comprehensive scores for a single frequency
     */
    public static function calculateFrequencyScores(TanggalFrekuensiPelaksanaanProject $freq): array
    {
        $desainScore = self::getDesainScore($freq->tanggalPelaksanaanKegiatan?->programKerja);
        $perencanaanScore = self::getPerencanaanScore($freq);
        $persiapanScore = self::getPersiapanScore($freq);

        // Future phases placeholders (from original widget logic)
        $pelaksanaanScore = 0;
        $evaluasiScore = 0;
        $submitLaporanScore = 0;

        $totalProgress = $desainScore + $perencanaanScore + $persiapanScore + $pelaksanaanScore + $evaluasiScore + $submitLaporanScore;

        return [
            'desain' => round($desainScore, 1),
            'perencanaan' => round($perencanaanScore, 1),
            'persiapan' => round($persiapanScore, 1),
            'pelaksanaan' => round($pelaksanaanScore, 1),
            'evaluasi' => round($evaluasiScore, 1),
            'laporan' => round($submitLaporanScore, 1),
            'total' => round($totalProgress, 1),
        ];
    }

    /**
     * Calculate aggregated scores and the active phase for a TanggalPelaksanaanKegiatan (Event)
     */
    public static function calculateEventScores(TanggalPelaksanaanKegiatan $event): array
    {
        $desainScore = self::getDesainScore($event->programKerja);
        $perencanaanScore = 0;
        $persiapanScore = 0;

        $frekuensi = $event->frekuensi;
        $isRepresentativeOnly = StatusFrekuensi::isSingleTanggalValue($frekuensi);

        if ($isRepresentativeOnly) {
            // Get the first frequency schedule as a representative
            $freq = $event->tanggalFrekuensiPelaksanaanProject()
                ->orderBy('tanggal_mulai', 'asc')
                ->first();

            if ($freq) {
                $perencanaanScore = self::getPerencanaanScore($freq);
                $persiapanScore = self::getPersiapanScore($freq);
            }
        } else {
            // Periodic frequency (Bulanan, Bulan2, Kuartal) - average from all frequencies
            $frequencies = $event->tanggalFrekuensiPelaksanaanProject;
            if ($frequencies->isNotEmpty()) {
                $totalFrequencies = $frequencies->count();
                $totalPerencanaan = 0;
                $totalPersiapan = 0;

                foreach ($frequencies as $freq) {
                    $totalPerencanaan += self::getPerencanaanScore($freq);
                    $totalPersiapan += self::getPersiapanScore($freq);
                }

                $perencanaanScore = $totalPerencanaan / $totalFrequencies;
                $persiapanScore = $totalPersiapan / $totalFrequencies;
            }
        }

        // Determine current phase
        if ($desainScore < 10) {
            $currentPhase = 'Desain';
        } elseif (!self::isDataSyncComplete($event)) {
            // Guard: Even if desain score is complete, check data sync.
            // The event must have AktivitasKunci records synced into LinimasaProgramKerja
            // before progressing to Perencanaan.
            $currentPhase = 'Desain';
        } elseif ($perencanaanScore < 20) {
            $currentPhase = 'Perencanaan';
        } elseif ($persiapanScore < 20) {
            $currentPhase = 'Persiapan';
        } else {
            // Preparation complete -> Pelaksanaan or Evaluasi
            $maxEndDate = null;
            if ($isRepresentativeOnly) {
                $maxEndDate = $event->tanggal_selesai_kegiatan;
            } else {
                $maxEndDate = $event->tanggalFrekuensiPelaksanaanProject()
                    ->max('tanggal_selesai');
            }

            if ($maxEndDate) {
                $maxEndCarbon = Carbon::parse($maxEndDate)->endOfDay();
                if (Carbon::now()->isAfter($maxEndCarbon)) {
                    $currentPhase = 'Evaluasi';
                } else {
                    $currentPhase = 'Pelaksanaan';
                }
            } else {
                $currentPhase = 'Pelaksanaan';
            }
        }

        return [
            'desain' => $desainScore,
            'perencanaan' => $perencanaanScore,
            'persiapan' => $persiapanScore,
            'fase_berjalan' => $currentPhase,
        ];
    }

    public static function getFaseBerjalanForEvent(TanggalPelaksanaanKegiatan $event): string
    {
        return self::calculateEventScores($event)['fase_berjalan'];
    }

    public static function getFaseColor(string $state): string
    {
        return match ($state) {
            'Desain' => 'gray',
            'Perencanaan' => 'warning',
            'Persiapan' => 'info',
            'Pelaksanaan' => 'success',
            'Evaluasi' => 'primary',
            default => 'gray',
        };
    }
}
