<?php

namespace App\Utils;

use App\Models\PenjadwalanAktivitas;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class DemandJpFromActivities
{
    public function calculate(
        int $organizationId,
        string $jamMulaiP1,
        string $jamSelesaiP1,
        int $durasiPerJpMenit,
        ?int $jenjangId = null,
    ): array {
        $durasiPerJpMenit = max(1, (int) $durasiPerJpMenit);

        $calendar = app(AcademicCalendar::class);
        [$minDate, $maxDate] = $calendar->getYearRange($organizationId);

        if (! $minDate || ! $maxDate) {
            return [
                'total_overlap_jp' => 0.0,
                'by_priority' => [2 => 0.0, 3 => 0.0, 4 => 0.0],
                'monthly' => [],
            ];
        }

        $holidaySet = $calendar->buildHolidaySet($minDate, $maxDate);

        $p1Start = TimeMath::parseTimeToMinutes($jamMulaiP1);
        $p1End   = TimeMath::parseTimeToMinutes($jamSelesaiP1);

        if ($p1End <= $p1Start) {
            return [
                'total_overlap_jp' => 0.0,
                'by_priority' => [2 => 0.0, 3 => 0.0, 4 => 0.0],
                'monthly' => [],
            ];
        }

        $totalOverlapMinutes = 0;
        $byPriorityMinutes = [2 => 0, 3 => 0, 4 => 0];
        $monthlyMinutes = [];

        /**
         * Perubahan utama berdasarkan relasi PenjadwalanAktivitas yang kamu kirim:
         * - Organization pembuat aktivitas: unit() => created_by
         * - Sasaran jenjang: sasaranPesertaEvent() => id_activities, id_jenjang
         * - Tidak pakai programKerja() dan tanggalPelaksanaanKegiatan()
         */
        $activities = PenjadwalanAktivitas::query()
            ->with([
                'kategori:id,priority',
                // hanya perlu kalau jenjangId dipakai; tapi aman untuk eager load ringan
                'sasaranPesertaEvent:id,id_activities,id_jenjang',
            ])
            ->where('created_by', $organizationId) // <-- pakai relasi unit (created_by)
            ->when($jenjangId, function ($q) use ($jenjangId) {
                $q->whereHas('sasaranPesertaEvent', fn($qq) => $qq->where('id_jenjang', $jenjangId));
            })
            ->whereDate('tanggal_mulai', '<=', $maxDate)
            ->whereDate('tanggal_selesai', '>=', $minDate)
            ->get();

        $rangeStart = Carbon::parse($minDate)->startOfDay();
        $rangeEnd   = Carbon::parse($maxDate)->startOfDay();

        foreach ($activities as $act) {
            $priority = (int) ($act->kategori?->priority ?? 0);
            if (! in_array($priority, [2, 3, 4], true)) {
                continue;
            }

            if (! $act->tanggal_mulai || ! $act->tanggal_selesai || ! $act->jam_mulai || ! $act->jam_selesai) {
                continue;
            }

            $actStartDate = Carbon::parse($act->tanggal_mulai)->startOfDay();
            $actEndDate   = Carbon::parse($act->tanggal_selesai)->startOfDay();

            if ($actEndDate->lt($rangeStart) || $actStartDate->gt($rangeEnd)) {
                continue;
            }

            if ($actStartDate->lt($rangeStart)) {
                $actStartDate = $rangeStart->copy();
            }
            if ($actEndDate->gt($rangeEnd)) {
                $actEndDate = $rangeEnd->copy();
            }

            $aStart = TimeMath::parseTimeToMinutes($act->jam_mulai);
            $aEnd   = TimeMath::parseTimeToMinutes($act->jam_selesai);

            if ($aEnd <= $aStart) {
                continue;
            }

            foreach (CarbonPeriod::create($actStartDate, $actEndDate) as $d) {
                $dateStr = $d->toDateString();

                // Skip hari libur akademik
                if (isset($holidaySet[$dateStr])) {
                    continue;
                }

                // Weekend handling (mengikuti flag di PenjadwalanAktivitas)
                if (! $act->pelaksanaan_termasuk_hari_weekend) {
                    // Carbon: 6=Saturday, 7=Sunday
                    if ($d->isWeekend()) {
                        continue;
                    }
                }

                $overlap = TimeMath::overlapMinutes($p1Start, $p1End, $aStart, $aEnd);
                if ($overlap <= 0) {
                    continue;
                }

                $totalOverlapMinutes += $overlap;
                $byPriorityMinutes[$priority] += $overlap;

                $monthKey = $d->format('Y-m');
                $monthlyMinutes[$monthKey] = ($monthlyMinutes[$monthKey] ?? 0) + $overlap;
            }
        }

        $totalOverlapJp = $totalOverlapMinutes / $durasiPerJpMenit;

        $byPriorityJp = [
            2 => $byPriorityMinutes[2] / $durasiPerJpMenit,
            3 => $byPriorityMinutes[3] / $durasiPerJpMenit,
            4 => $byPriorityMinutes[4] / $durasiPerJpMenit,
        ];

        $monthlyJp = [];
        foreach ($monthlyMinutes as $k => $m) {
            $monthlyJp[$k] = $m / $durasiPerJpMenit;
        }
        ksort($monthlyJp);

        return [
            'total_overlap_jp' => $totalOverlapJp,
            'by_priority' => $byPriorityJp,
            'monthly' => $monthlyJp,
        ];
    }
}
