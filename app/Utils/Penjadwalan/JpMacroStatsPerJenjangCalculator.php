<?php

namespace App\Utils\Penjadwalan;

use App\Models\Kelas;
use App\Models\PenjadwalanAktivitas;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Penjadwalan\AcademicCalendar;
use App\Utils\ScheduleConflict\RecurrenceExpander;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;

class JpMacroStatsPerJenjangCalculator
{
    public function __construct(
        protected AcademicCalendar $calendar,
        protected RecurrenceExpander $expander,
    ) {}

    /**
     * Output:
     * [
     *   'range' => [minDate, maxDate],
     *   'items' => [
     *      [
     *        'jenjang_id' => 10,
     *        'jenjang' => 'SD kelas 1',
     *        'modal' => 1234.5,
     *        'supply_p1' => 120.0,
     *        'overlap' => 34.0,
     *        'demand' => 154.0,
     *        'diff' => 1080.5, // modal - demand
     *      ],
     *      ...
     *   ],
     * ]
     */
    public function execute(int $orgId): array
    {
        [$minDate, $maxDate] = $this->calendar->getYearRange($orgId);

        if (! $minDate || ! $maxDate) {
            return ['range' => [null, null], 'items' => []];
        }

        $holidaySet = $this->calendar->buildHolidaySet($minDate, $maxDate);

        // Ambil semua kelas konfigurasi milik org, exclude "Seluruh unit"
        $kelasList = Kelas::query()
            ->where('id_organization', $orgId)
            ->whereHas('jenjang', fn(Builder $q) => $q->where('jenjang', '!=', 'Seluruh unit'))
            ->with(['jenjang', 'penjadwalanKelas.jamIstirahat'])
            ->get();

        if ($kelasList->isEmpty()) {
            return ['range' => [$minDate, $maxDate], 'items' => []];
        }

        // Map per jenjangId => config jadwal+durasi+nama
        $scheduleMap = $this->buildScheduleMapFromKelas($kelasList);

        // 1) Modal (slot P1 baseline) per jenjang
        $modalPerJenjang = $this->calcModalSlotPerJenjang($minDate, $maxDate, $holidaySet, $scheduleMap);

        // init container
        $items = [];
        foreach ($scheduleMap as $jenjangId => $cfg) {
            $modal = (float) ($modalPerJenjang[$jenjangId] ?? 0);
            $items[$jenjangId] = [
                'jenjang_id' => $jenjangId,
                'jenjang' => $cfg['jenjang_name'],
                'modal' => $modal,
                'supply_p1' => 0.0,
                'overlap' => 0.0,
                'demand' => 0.0,
                'diff' => 0.0,
            ];
        }

        // 2) Event-driven per jenjang: Supply P1 event + Overlap P2–P4
        $this->accumulateEventsForOrg(
            orgId: $orgId,
            minDate: $minDate,
            maxDate: $maxDate,
            holidaySet: $holidaySet,
            scheduleMap: $scheduleMap,
            items: $items
        );

        // finalize demand & diff
        foreach ($items as $jenjangId => &$row) {
            $row['demand'] = (float) $row['supply_p1'] + (float) $row['overlap'];
            $row['diff']   = (float) $row['modal'] - (float) $row['demand'];
        }
        unset($row);

        // urut sesuai jenjang_name / atau id
        $items = array_values($items);
        usort($items, fn($a, $b) => strcmp($a['jenjang'], $b['jenjang']));

        return [
            'range' => [$minDate, $maxDate],
            'items' => $items,
        ];
    }

    private function buildScheduleMapFromKelas($kelasList): array
    {
        $map = [];

        foreach ($kelasList as $kelas) {
            $jenjang = $kelas->jenjang;
            if (! $jenjang) continue;

            $jenjangId = (int) $jenjang->id;

            $durasiJp = (int) ($kelas->durasi_per_jp ?? $kelas->durasi_jp ?? 0);
            if ($durasiJp <= 0) continue;

            $days = [];

            foreach ($kelas->penjadwalanKelas as $pk) {
                $namaHari = (string) ($pk->nama_hari ?? '');
                if ($namaHari === '') continue;

                $start = $pk->jam_efektif_mulai_pembelajaran;
                $end   = $pk->jam_efektif_selesai_pembelajaran;
                if (! $start || ! $end) continue;

                $base = [[(string) $start, (string) $end]];

                $breaks = [];
                foreach ($pk->jamIstirahat as $br) {
                    if (! $br->jam_mulai || ! $br->jam_selesai) continue;
                    $breaks[] = [(string) $br->jam_mulai, (string) $br->jam_selesai];
                }

                $segments = $this->subtractBreaks($base, $breaks);

                $minutes = 0;
                foreach ($segments as [$s, $e]) {
                    $minutes += $this->diffMinutes($s, $e);
                }

                $days[$namaHari] = [
                    'segments' => $segments,
                    'jp_per_day' => $minutes / $durasiJp,
                ];
            }

            if (! empty($days)) {
                $map[$jenjangId] = [
                    'jenjang_name' => (string) ($jenjang->jenjang ?? ('Jenjang #' . $jenjangId)),
                    'durasi_jp' => $durasiJp,
                    'days' => $days,
                ];
            }
        }

        return $map;
    }

    private function calcModalSlotPerJenjang(string $minDate, string $maxDate, array $holidaySet, array $scheduleMap): array
    {
        $out = [];

        $period = CarbonPeriod::create(
            Carbon::parse($minDate)->startOfDay(),
            Carbon::parse($maxDate)->startOfDay()
        );

        foreach ($period as $d) {
            $dateStr = $d->toDateString();
            if (isset($holidaySet[$dateStr])) continue;

            $hari = $this->indoDayName($d);

            foreach ($scheduleMap as $jenjangId => $cfg) {
                $dayCfg = $cfg['days'][$hari] ?? null;
                if (! $dayCfg) continue;

                $out[$jenjangId] = ($out[$jenjangId] ?? 0) + (float) $dayCfg['jp_per_day'];
            }
        }

        return $out;
    }

    private function accumulateEventsForOrg(
        int $orgId,
        string $minDate,
        string $maxDate,
        array $holidaySet,
        array $scheduleMap,
        array &$items
    ): void {
        $allowedJenjangIds = array_keys($scheduleMap);

        // ===== pj_activities =====
        $activities = PenjadwalanAktivitas::query()
            ->whereDate('tanggal_mulai', '<=', $maxDate)
            ->whereDate('tanggal_selesai', '>=', $minDate)
            ->where(function (Builder $qq) use ($orgId) {
                $qq->where('created_by', $orgId)
                    ->orWhereHas('organisasi', fn(Builder $b) => $b->where('id_organization', $orgId));
            })
            ->with(['kategori', 'sasaranPesertaEvent', 'biWeeklyDatesEvent'])
            ->get();

        foreach ($activities as $act) {
            $priority = (int) ($act->kategori?->priority ?? 0);
            if ($priority <= 0) continue;

            $targetJenjang = $act->sasaranPesertaEvent
                ->pluck('id_jenjang')
                ->map(fn($v) => (int) $v)
                ->filter(fn($v) => in_array($v, $allowedJenjangIds, true))
                ->unique()
                ->values()
                ->all();

            if (empty($targetJenjang)) continue;

            $slots = $this->expander->expandActivitySlots($act);

            foreach ($slots as $slot) {
                foreach ($targetJenjang as $jenjangId) {
                    [$p1, $ov] = $this->slotToJpContribution(
                        jenjangId: $jenjangId,
                        slotStart: $slot->startAt,
                        slotEnd: $slot->endAt,
                        priority: $priority,
                        holidaySet: $holidaySet,
                        scheduleMap: $scheduleMap
                    );

                    $items[$jenjangId]['supply_p1'] += $p1;
                    $items[$jenjangId]['overlap']   += $ov;
                }
            }
        }

        // ===== tanggal_pelaksanaan_kegiatan (proker) =====
        $events = TanggalPelaksanaanKegiatan::query()
            ->whereHas('programKerja', fn(Builder $q) => $q->where('id_organization', $orgId))
            ->whereDate('tanggal_mulai_kegiatan', '<=', $maxDate)
            ->whereDate('tanggal_selesai_kegiatan', '>=', $minDate)
            ->with([
                'sasaranPeserta',
                'programKerja.kategoriOutcome.penjadwalanKategori',
                'biWeeklyDates',
            ])
            ->get();

        foreach ($events as $ev) {
            $priority = (int) ($ev->programKerja?->kategoriOutcome?->penjadwalanKategori?->priority ?? 0);
            if ($priority <= 0) continue;

            $targetJenjang = $ev->sasaranPeserta
                ->pluck('id_jenjang')
                ->map(fn($v) => (int) $v)
                ->filter(fn($v) => in_array($v, $allowedJenjangIds, true))
                ->unique()
                ->values()
                ->all();

            if (empty($targetJenjang)) continue;

            $slots = $this->expander->expandEventSlots($ev);

            foreach ($slots as $slot) {
                foreach ($targetJenjang as $jenjangId) {
                    [$p1, $ov] = $this->slotToJpContribution(
                        jenjangId: $jenjangId,
                        slotStart: $slot->startAt,
                        slotEnd: $slot->endAt,
                        priority: $priority,
                        holidaySet: $holidaySet,
                        scheduleMap: $scheduleMap
                    );

                    $items[$jenjangId]['supply_p1'] += $p1;
                    $items[$jenjangId]['overlap']   += $ov;
                }
            }
        }
    }

    /**
     * Return [jp_p1_supply, jp_overlap_p2p4] untuk 1 slot pada 1 jenjang.
     */
    private function slotToJpContribution(
        int $jenjangId,
        Carbon $slotStart,
        Carbon $slotEnd,
        int $priority,
        array $holidaySet,
        array $scheduleMap
    ): array {
        $cfg = $scheduleMap[$jenjangId] ?? null;
        if (! $cfg) return [0.0, 0.0];

        $durasiJp = (int) $cfg['durasi_jp'];
        if ($durasiJp <= 0) return [0.0, 0.0];

        $p1 = 0.0;
        $ov = 0.0;

        $cur = $slotStart->copy();
        $end = $slotEnd->copy();

        while ($cur->lt($end)) {
            $date = $cur->toDateString();
            $dayEnd = $cur->copy()->endOfDay()->addSecond();
            $chunkEnd = $end->lt($dayEnd) ? $end : $dayEnd;

            if (isset($holidaySet[$date])) {
                $cur = $chunkEnd->copy();
                continue;
            }

            $hari = $this->indoDayName($cur);
            $dayCfg = $cfg['days'][$hari] ?? null;
            if (! $dayCfg) {
                $cur = $chunkEnd->copy();
                continue;
            }

            $overlapMinutes = 0;
            foreach ($dayCfg['segments'] as [$segStart, $segEnd]) {
                $segStartAt = Carbon::parse($date . ' ' . $segStart);
                $segEndAt   = Carbon::parse($date . ' ' . $segEnd);
                $overlapMinutes += $this->overlapMinutes($cur, $chunkEnd, $segStartAt, $segEndAt);
            }

            $jp = $overlapMinutes / $durasiJp;

            if ($priority === 1) {
                $p1 += $jp;
            } elseif ($priority >= 2 && $priority <= 4) {
                $ov += $jp;
            }

            $cur = $chunkEnd->copy();
        }

        return [$p1, $ov];
    }

    // ===== helpers =====

    private function indoDayName(Carbon $d): string
    {
        return match ($d->dayOfWeek) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            default => 'Minggu',
        };
    }

    private function diffMinutes(string $startHms, string $endHms): int
    {
        $s = Carbon::parse('2000-01-01 ' . $startHms);
        $e = Carbon::parse('2000-01-01 ' . $endHms);
        if ($e->lte($s)) $e->addDay();
        return (int) $s->diffInMinutes($e);
    }

    private function overlapMinutes(Carbon $aStart, Carbon $aEnd, Carbon $bStart, Carbon $bEnd): int
    {
        $start = $aStart->gt($bStart) ? $aStart : $bStart;
        $end   = $aEnd->lt($bEnd) ? $aEnd : $bEnd;
        if ($end->lte($start)) return 0;
        return (int) $start->diffInMinutes($end);
    }

    private function subtractBreaks(array $segments, array $breaks): array
    {
        if (empty($breaks)) return $segments;

        usort($breaks, fn($a, $b) => strcmp($a[0], $b[0]));
        $result = $segments;

        foreach ($breaks as [$bs, $be]) {
            $new = [];
            foreach ($result as [$ss, $se]) {
                if ($be <= $ss || $bs >= $se) {
                    $new[] = [$ss, $se];
                    continue;
                }
                if ($bs > $ss) $new[] = [$ss, $bs];
                if ($be < $se) $new[] = [$be, $se];
            }
            $result = $new;
        }

        return array_values(array_filter($result, fn($seg) => $seg[0] < $seg[1]));
    }
}
