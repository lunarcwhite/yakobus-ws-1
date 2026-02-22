<?php

namespace App\Utils\Penjadwalan;

use App\Models\Jenjang;
use App\Models\PenjadwalanAktivitas;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Penjadwalan\AcademicCalendar;
use App\Utils\ScheduleConflict\RecurrenceExpander;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;

class JpMacroStatsCalculator
{
    public function __construct(
        protected AcademicCalendar $calendar,
        protected RecurrenceExpander $expander,
    ) {}

    public function execute(int $orgId): array
    {
        [$minDate, $maxDate] = $this->calendar->getYearRange($orgId);

        if (! $minDate || ! $maxDate) {
            return $this->emptyResult();
        }

        $holidaySet = $this->calendar->buildHolidaySet($minDate, $maxDate);

        // 1) Build schedule map: jenjang -> (nama_hari => [segments, jp_per_day])
        $scheduleMap = $this->buildJenjangScheduleMap();

        // 2) SupplySlot (baseline) dari PenjadwalanKelas (segmen aktif P1, minus istirahat)
        $supplySlot = $this->calcSupplySlotTotal(
            minDate: $minDate,
            maxDate: $maxDate,
            holidaySet: $holidaySet,
            scheduleMap: $scheduleMap
        );

        // 3) Event-driven: SupplyEventP1 + OverlapP2P4
        [$supplyEventP1, $overlapP2P4] = $this->calcEventSupplyAndOverlap(
            orgId: $orgId,
            minDate: $minDate,
            maxDate: $maxDate,
            holidaySet: $holidaySet,
            scheduleMap: $scheduleMap
        );

        $supply = $supplySlot + $supplyEventP1;
        $demand = $supply + $overlapP2P4;
        $diff   = $supply - $demand; // negatif jika ada overlap

        return [
            'range' => [$minDate, $maxDate],
            'supply_slot' => $supplySlot,
            'supply_event_p1' => $supplyEventP1,
            'supply' => $supply,
            'overlap' => $overlapP2P4,
            'demand' => $demand,
            'diff' => $diff,
        ];
    }

    private function emptyResult(): array
    {
        return [
            'range' => [null, null],
            'supply_slot' => 0,
            'supply_event_p1' => 0,
            'supply' => 0,
            'overlap' => 0,
            'demand' => 0,
            'diff' => 0,
        ];
    }

    /**
     * Build segmen aktif P1 per jenjang per nama_hari.
     *
     * Output:
     * [
     *   jenjangId => [
     *     'durasi_jp' => 40,
     *     'days' => [
     *        'Senin' => [
     *          'segments' => [['07:30','09:30'], ['10:00','12:00']],
     *          'jp_per_day' => 7.0,
     *        ],
     *        ...
     *     ]
     *   ]
     * ]
     */
    private function buildJenjangScheduleMap(): array
    {
        $map = [];

        $jenjangList = Jenjang::query()
            ->with([
                'kelas.penjadwalanKelas.jamIstirahat',
            ])
            ->get();

        foreach ($jenjangList as $jenjang) {
            $kelas = $jenjang->kelas;
            if (! $kelas) continue;

            $durasiJp = (int) ($kelas->durasi_per_jp ?? 0);
            if ($durasiJp <= 0) continue;

            $days = [];

            foreach ($kelas->penjadwalanKelas as $pk) {
                $namaHari = (string) ($pk->nama_hari ?? '');
                if ($namaHari === '') continue;

                $start = $pk->jam_efektif_mulai_pembelajaran;
                $end   = $pk->jam_efektif_selesai_pembelajaran;
                if (! $start || ! $end) continue;

                $base = [[(string) $start, (string) $end]];

                // Kurangi istirahat jika ada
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

                $jpPerDay = $minutes / $durasiJp;

                $days[$namaHari] = [
                    'segments' => $segments,
                    'jp_per_day' => $jpPerDay,
                ];
            }

            if (! empty($days)) {
                $map[$jenjang->id] = [
                    'durasi_jp' => $durasiJp,
                    'days' => $days,
                ];
            }
        }

        return $map;
    }

    private function calcSupplySlotTotal(string $minDate, string $maxDate, array $holidaySet, array $scheduleMap): float
    {
        $total = 0.0;

        $period = CarbonPeriod::create(
            Carbon::parse($minDate)->startOfDay(),
            Carbon::parse($maxDate)->startOfDay()
        );

        foreach ($period as $d) {
            $dateStr = $d->toDateString();
            if (isset($holidaySet[$dateStr])) {
                continue;
            }

            $hari = $this->indoDayName($d); // "Senin", dst

            foreach ($scheduleMap as $jenjangId => $cfg) {
                $dayCfg = $cfg['days'][$hari] ?? null;
                if (! $dayCfg) continue;

                $total += (float) $dayCfg['jp_per_day'];
            }
        }

        return $total;
    }

    private function calcEventSupplyAndOverlap(
        int $orgId,
        string $minDate,
        string $maxDate,
        array $holidaySet,
        array $scheduleMap
    ): array {
        $supplyP1 = 0.0;
        $overlap  = 0.0;

        // ====== Source 1: pj_activities ======
        $activities = $this->queryFinalActivities($orgId, $minDate, $maxDate)
            ->with(['kategori', 'sasaranPesertaEvent'])
            ->get();

        foreach ($activities as $act) {
            $priority = (int) ($act->kategori?->priority ?? 0);
            if ($priority <= 0) continue;

            $slots = $this->expander->expandActivitySlots($act);

            $jenjangIds = $act->sasaranPesertaEvent->pluck('id_jenjang')->filter()->unique()->values()->all();
            if (empty($jenjangIds)) continue;

            foreach ($slots as $slot) {
                foreach ($jenjangIds as $jenjangId) {
                    [$sP1, $sOverlap] = $this->accumulateSlotContribution(
                        jenjangId: (int) $jenjangId,
                        slotStart: $slot->startAt,
                        slotEnd: $slot->endAt,
                        priority: $priority,
                        holidaySet: $holidaySet,
                        scheduleMap: $scheduleMap
                    );

                    $supplyP1 += $sP1;
                    $overlap  += $sOverlap;
                }
            }
        }

        // ====== Source 2: tanggal_pelaksanaan_kegiatan (proker) ======
        $events = $this->queryFinalProkerEvents($orgId, $minDate, $maxDate)
            ->with([
                'sasaranPeserta',
                'programKerja.kategoriOutcome.penjadwalanKategori',
                'biWeeklyDates',
            ])
            ->get();

        foreach ($events as $ev) {
            $priority = (int) ($ev->programKerja?->kategoriOutcome?->penjadwalanKategori?->priority ?? 0);
            if ($priority <= 0) continue;

            $slots = $this->expander->expandEventSlots($ev);

            $jenjangIds = $ev->sasaranPeserta->pluck('id_jenjang')->filter()->unique()->values()->all();
            if (empty($jenjangIds)) continue;

            foreach ($slots as $slot) {
                foreach ($jenjangIds as $jenjangId) {
                    [$sP1, $sOverlap] = $this->accumulateSlotContribution(
                        jenjangId: (int) $jenjangId,
                        slotStart: $slot->startAt,
                        slotEnd: $slot->endAt,
                        priority: $priority,
                        holidaySet: $holidaySet,
                        scheduleMap: $scheduleMap
                    );

                    $supplyP1 += $sP1;
                    $overlap  += $sOverlap;
                }
            }
        }

        return [$supplyP1, $overlap];
    }

    /**
     * Return [supplyP1Contribution, overlapContribution] in JP.
     *
     * - priority=1 => masuk supplyP1
     * - priority=2..4 => masuk overlap (yang overlap segmen aktif P1)
     */
    private function accumulateSlotContribution(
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

        // pecah slot per hari
        $supply = 0.0;
        $over   = 0.0;

        $cur = $slotStart->copy();
        $end = $slotEnd->copy();

        while ($cur->lt($end)) {
            $date = $cur->toDateString();
            if (isset($holidaySet[$date])) {
                $cur = $cur->copy()->endOfDay()->addSecond();
                continue;
            }

            $hari = $this->indoDayName($cur);
            $dayCfg = $cfg['days'][$hari] ?? null;
            if (! $dayCfg) {
                // tidak ada slot P1 hari ini => tidak ada kontribusi
                $cur = $cur->copy()->endOfDay()->addSecond();
                continue;
            }

            $dayEnd = $cur->copy()->endOfDay()->addSecond();
            $chunkEnd = $end->lt($dayEnd) ? $end : $dayEnd;

            // hitung overlap menit chunk [cur..chunkEnd] terhadap segmen aktif P1
            $overlapMinutes = 0;
            foreach ($dayCfg['segments'] as [$segStart, $segEnd]) {
                $segStartAt = Carbon::parse($date . ' ' . $segStart);
                $segEndAt   = Carbon::parse($date . ' ' . $segEnd);

                $overlapMinutes += $this->overlapMinutes($cur, $chunkEnd, $segStartAt, $segEndAt);
            }

            $jp = $overlapMinutes / $durasiJp;

            if ($priority === 1) {
                $supply += $jp;
            } elseif ($priority >= 2 && $priority <= 4) {
                $over += $jp;
            }

            $cur = $chunkEnd->copy();
        }

        return [$supply, $over];
    }

    /**
     * FINAL ONLY - Activities.
     *
     * Catatan: kamu belum kirim struktur approval finalnya,
     * jadi ini disiapkan sebagai hook. Silakan sesuaikan bagian whereHas('approvals', ...).
     */
    private function queryFinalActivities(int $orgId, string $minDate, string $maxDate): Builder
    {
        $q = PenjadwalanAktivitas::query()
            // range overlap
            ->whereDate('tanggal_mulai', '<=', $maxDate)
            ->whereDate('tanggal_selesai', '>=', $minDate)
            // filter org (pilih salah satu rule kamu)
            ->where(function (Builder $qq) use ($orgId) {
                $qq->where('created_by', $orgId)
                    ->orWhereHas('organisasi', fn(Builder $b) => $b->where('id_organization', $orgId));
            });

        // ====== FINAL ONLY HOOK (sesuaikan dengan tabel approvals kamu) ======
        // Contoh (misal approval punya kolom: status='approved'):
        // $q->whereHas('approvals', fn (Builder $b) => $b->where('status', 'approved'));
        // Untuk sementara, default: anggap semua sudah final.
        return $q;
    }

    /**
     * FINAL ONLY - Proker events.
     *
     * Karena kamu punya stamps_diapprove_kepala_unit,
     * ini bisa dipakai sebagai indikator final.
     */
    private function queryFinalProkerEvents(int $orgId, string $minDate, string $maxDate): Builder
    {
        return TanggalPelaksanaanKegiatan::query()
            ->whereHas('programKerja', function (Builder $q) use ($orgId) {
                $q->where('id_organization', $orgId)
                    ->whereNotNull('stamps_diapprove_kepala_unit'); // indikator final
            })
            // range overlap
            ->whereDate('tanggal_mulai_kegiatan', '<=', $maxDate)
            ->whereDate('tanggal_selesai_kegiatan', '>=', $minDate);
    }

    // =========================
    // Helpers (time + segments)
    // =========================

    private function indoDayName(Carbon $d): string
    {
        // Carbon dayOfWeek: 0=Sunday ... 6=Saturday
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

    /**
     * Subtract breaks from base segments.
     * segments: array of [startHms, endHms]
     * breaks: array of [startHms, endHms]
     */
    private function subtractBreaks(array $segments, array $breaks): array
    {
        if (empty($breaks)) return $segments;

        // Normalisasi breaks: urutkan
        usort($breaks, fn($a, $b) => strcmp($a[0], $b[0]));

        $result = $segments;

        foreach ($breaks as $br) {
            [$bs, $be] = $br;

            $new = [];
            foreach ($result as $seg) {
                [$ss, $se] = $seg;

                // tidak overlap
                if ($be <= $ss || $bs >= $se) {
                    $new[] = [$ss, $se];
                    continue;
                }

                // overlap: potong kiri
                if ($bs > $ss) {
                    $new[] = [$ss, $bs];
                }

                // potong kanan
                if ($be < $se) {
                    $new[] = [$be, $se];
                }
            }

            $result = $new;
        }

        // hapus segmen kosong
        return array_values(array_filter($result, fn($seg) => $seg[0] < $seg[1]));
    }
}
