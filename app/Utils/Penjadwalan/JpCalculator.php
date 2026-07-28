<?php

namespace App\Utils\Penjadwalan;

use App\Enums\StatusFrekuensi;
use App\Enums\StatusApproval;
use App\Models\JamPelajaranEfektifKelas;
use App\Models\Kelas;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanEfektifKelas;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use App\Utils\Cache\CacheStd;

class JpCalculator
{
    protected $statusApproval = null;

    public function setStatusApproval($statusApproval)
    {
        $this->statusApproval = $statusApproval;
        return $this;
    }

    private function applyStatusApprovalFilter($query)
    {
        $status = $this->statusApproval ?? request('status_approval');

        if ($status !== null && $status !== '') {
            if (is_array($status)) {
                $query->whereIn('status_approval', $status);
            } elseif (is_string($status) && strpos($status, ',') !== false) {
                $statusList = array_map('intval', explode(',', $status));
                $query->whereIn('status_approval', $statusList);
            } else {
                $query->where('status_approval', (int) $status);
            }
        }

        return $query;
    }

    private function getStatusApprovalCacheKeyPart(): string
    {
        $status = $this->statusApproval ?? request('status_approval');
        if (is_array($status)) {
            return 'arr_' . md5(implode(',', $status));
        }
        return (string) ($status ?? 'null');
    }
    public function calcHariEfektifSekolah(int $idKelas): int
    {
        $kelas = Kelas::find($idKelas);
        $orgId = $kelas?->id_organization;
        $version = CacheStd::getCacheVersion($orgId);
        $key = CacheStd::key('calc_hari_efektif_sekolah', $idKelas, $version);

        return CacheStd::remember($key, function () use ($idKelas) {
            $hariEfektif = PenjadwalanEfektif::query()
                ->where('id_kelas', $idKelas)
                ->distinct('tanggal_mulai')
                ->count('tanggal_mulai');

            $calendar = app(AcademicCalendar::class);
            [$minDate, $maxDate] = $calendar->getYearRange($idKelas);

            // libur yang dihitung hanya yang jatuh pada tanggal efektif org tersebut
            $holidayDays = $calendar->countHolidayDays($idKelas, $minDate, $maxDate);

            return max(0, $hariEfektif - $holidayDays);
        });
    }

    private function isWeekend(Carbon $date): bool
    {
        return $date->isSaturday() || $date->isSunday();
    }

    /**
     * BiWeeklyDates hari1/hari2 disimpan sebagai nama hari: "Senin", "Selasa", dst.
     * Return ISO day-of-week (Senin=1 ... Minggu=7).
     */
    private function isoDowFromIndoDay(?string $dayName): ?int
    {
        if (!$dayName) return null;

        $d = mb_strtolower(trim($dayName));

        return match ($d) {
            'senin', 'Senin' => 1,
            'selasa', 'Selasa' => 2,
            'rabu', 'Rabu' => 3,
            'kamis', 'Kamis' => 4,
            'jumat', "jum'at", 'Jumat' => 5,
            'sabtu', 'Sabtu' => 6,
            'minggu', 'ahad', 'Minggu' => 7,
            default => null,
        };
    }

    /**
     * Expand event menjadi daftar occurrence (start/end) dalam range.
     *
     * Aturan:
     * - Sekali: event kontinu dari tanggal_mulai+jam_mulai sampai tanggal_selesai+jam_selesai
     * - Selain Sekali: occurrence pertama hanya pada tanggal_mulai_kegiatan, dan tanggal_selesai_kegiatan menjadi batas akhir pengulangan (repeat-until)
     * - Durasi occurrence repeat: jam_mulai -> jam_selesai (di hari occurrence)
     *
     * Return: array<array{0: Carbon, 1: Carbon}>
     */
    private function expandOccurrences(TanggalPelaksanaanKegiatan $event, Carbon $rangeStart, Carbon $rangeEnd): array
    {
        $clamp = function (Carbon $s, Carbon $e) use ($rangeStart, $rangeEnd) {
            $ss = $s->copy()->max($rangeStart);
            $ee = $e->copy()->min($rangeEnd);
            if ($ee->lessThanOrEqualTo($ss)) return null;
            return [$ss, $ee];
        };

        $frekRows = $event->relationLoaded('tanggalFrekuensiPelaksanaanProject')
            ? $event->tanggalFrekuensiPelaksanaanProject
            : $event->tanggalFrekuensiPelaksanaanProject()->where('is_active', 1)->get();

        if ($frekRows->isNotEmpty()) {
            $occ = [];
            foreach ($frekRows as $row) {
                if (!$row->is_active) {
                    continue;
                }
                $startAt = Carbon::parse($row->tanggal_mulai . ' ' . ($row->jam_mulai ?? '00:00:00'));
                $endAt   = Carbon::parse($row->tanggal_selesai . ' ' . ($row->jam_selesai ?? '23:59:59'));

                if ($endAt->lte($startAt)) {
                    $endAt->addDay();
                }

                $c = $clamp($startAt, $endAt);
                if ($c) {
                    $occ[] = $c;
                }
            }
            return $occ;
        }

        $freq = $event->frekuensi ?? StatusFrekuensi::Sekali;
        $includeWeekend = (bool) ($event->pelaksanaan_termasuk_hari_weekend ?? false);

        $startDate = Carbon::parse($event->tanggal_mulai_kegiatan)->startOfDay();
        $repeatUntilDate = Carbon::parse($event->tanggal_selesai_kegiatan)->endOfDay();

        // ===== SEKALI (kontinu) =====
        if ($freq === StatusFrekuensi::Sekali) {
            $baseStart = Carbon::parse($event->tanggal_mulai_kegiatan . ' ' . $event->jam_mulai);
            $baseEnd   = Carbon::parse($event->tanggal_selesai_kegiatan . ' ' . $event->jam_selesai);

            if ($baseEnd->lessThanOrEqualTo($baseStart)) {
                return [];
            }

            $c = $clamp($baseStart, $baseEnd);
            return $c ? [$c] : [];
        }

        // ===== Untuk repeat: durasi occurrence per hari (jam_mulai -> jam_selesai) =====
        $timeStart = Carbon::parse($event->jam_mulai);
        $timeEnd = Carbon::parse($event->jam_selesai);
        $durationMinutes = (int) round($timeStart->diffInMinutes($timeEnd, false));

        // Jika jam_selesai <= jam_mulai pada mode repeat, saat ini dianggap invalid (tidak dihitung)
        // Kalau kamu butuh dukungan cross-day pada repeat, nanti kita extend.
        if ($durationMinutes <= 0) {
            return [];
        }

        // ===== range generate untuk occurrence repeat =====
        $genStart = $rangeStart->copy()->startOfDay()->max($startDate);
        $genEnd   = $rangeEnd->copy()->endOfDay()->min($repeatUntilDate);

        if ($genEnd->lt($genStart)) return [];

        $makeOccurrence = function (Carbon $day) use ($event, $durationMinutes, $clamp) {
            $s = $day->copy()->setTimeFrom(Carbon::parse($event->jam_mulai));
            $e = $s->copy()->addMinutes($durationMinutes);
            return $clamp($s, $e);
        };

        $occ = [];

        // ===== HARIAN =====
        if ($freq === StatusFrekuensi::Harian) {
            $period = CarbonPeriod::create($genStart->copy(), '1 day', $genEnd->copy());

            foreach ($period as $day) {
                if (!$includeWeekend && $this->isWeekend($day)) continue;

                $c = $makeOccurrence($day);
                if ($c) $occ[] = $c;
            }

            return $occ;
        }

        // ===== MINGGUAN (hari sama dengan tanggal_mulai_kegiatan) =====
        if ($freq === StatusFrekuensi::Mingguan) {
            $targetDow = $startDate->dayOfWeekIso; // 1..7

            $cursor = $genStart->copy()->startOfWeek(Carbon::MONDAY)->addDays($targetDow - 1);
            while ($cursor->lt($genStart)) $cursor->addWeek();

            while ($cursor->lte($genEnd)) {
                if ($includeWeekend || !$this->isWeekend($cursor)) {
                    $c = $makeOccurrence($cursor);
                    if ($c) $occ[] = $c;
                }
                $cursor->addWeek();
            }

            return $occ;
        }

        // ===== BULANAN (tanggal sama dengan tanggal_mulai_kegiatan; clamp jika bulan tidak punya tanggal tsb) =====
        if ($freq === StatusFrekuensi::Bulanan) {
            $targetDay = $startDate->day;

            $cursor = $genStart->copy()->startOfMonth();

            while ($cursor->lte($genEnd)) {
                $maxDay = $cursor->daysInMonth;
                $useDay = min($targetDay, $maxDay);

                $day = $cursor->copy()->setDay($useDay);

                if ($day->betweenIncluded($genStart, $genEnd)) {
                    if ($includeWeekend || !$this->isWeekend($day)) {
                        $c = $makeOccurrence($day);
                        if ($c) $occ[] = $c;
                    }
                }

                $cursor->addMonth();
            }

            return $occ;
        }

        // ===== BIWEEKLY (2x seminggu) pakai nama hari dari BiWeeklyDates =====
        if ($freq === StatusFrekuensi::BiWeekly) {
            $hari1Name = optional($event->biWeeklyDates)->hari1;
            $hari2Name = optional($event->biWeeklyDates)->hari2;

            // fallback default: Senin & Rabu
            $hari1 = $this->isoDowFromIndoDay($hari1Name) ?? 1;
            $hari2 = $this->isoDowFromIndoDay($hari2Name) ?? 3;

            $days = array_values(array_unique([$hari1, $hari2]));
            sort($days);

            $weekCursor = $genStart->copy()->startOfWeek(Carbon::MONDAY);

            while ($weekCursor->lte($genEnd)) {
                foreach ($days as $isoDow) {
                    $day = $weekCursor->copy()->addDays($isoDow - 1);

                    if ($day->lt($genStart) || $day->gt($genEnd)) continue;
                    if (!$includeWeekend && $this->isWeekend($day)) continue;

                    $c = $makeOccurrence($day);
                    if ($c) $occ[] = $c;
                }

                $weekCursor->addWeek();
            }

            return $occ;
        }

        return [];
    }

    private function sumMinutesFromEvents(iterable $events, Carbon $rangeStart, Carbon $rangeEnd): int
    {
        $total = 0;

        foreach ($events as $event) {
            foreach ($this->expandOccurrences($event, $rangeStart, $rangeEnd) as [$s, $e]) {
                $total += $s->diffInMinutes($e);
            }
        }

        return $total;
    }

    private function overlapMinutes(Carbon $aStart, Carbon $aEnd, Carbon $bStart, Carbon $bEnd): int
    {
        $start = $aStart->copy()->max($bStart);
        $end   = $aEnd->copy()->min($bEnd);

        if ($end->lessThanOrEqualTo($start)) return 0;

        return $start->diffInMinutes($end);
    }

    /**
     * Hitung JP Supply berdasarkan kelas tertentu
     */
    public function hitungJpSupplyPerKelas(int $idKelas): float
    {
        $kelas = Kelas::with('jenjang')->findOrFail($idKelas);
        $orgId = $kelas->id_organization;
        $version = CacheStd::getCacheVersion($orgId);
        $statusPart = $this->getStatusApprovalCacheKeyPart();
        $key = CacheStd::key('hitung_jp_supply_kelas', $idKelas, $version, $statusPart);

        return CacheStd::remember($key, function () use ($kelas, $idKelas) {
            $durasiPerJp = (float) $kelas->durasi_per_jp;
            $idJenjang = $kelas->jenjang->id;

            $totalJpPembelajaran = $this->hitungJpPembelajaranPerKelas($idKelas);

            $calendar = app(AcademicCalendar::class);
            [$minDate, $maxDate] = $calendar->getYearRange($idKelas);
            $rangeStart = Carbon::parse($minDate)->startOfDay();
            $rangeEnd   = Carbon::parse($maxDate)->endOfDay();

            $query = ProgramKerja::query()
                ->whereHas('kategoriOutcome.penjadwalanKategori', fn($q) => $q->where('priority', 1))
                ->whereHas('tanggalPelaksanaanKegiatan', fn($q) => $q->where('is_active', 1)->doesntHave('excludeFromCalculateJp')->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang)))
                ->with(['tanggalPelaksanaanKegiatan' => function ($q) use ($idJenjang) {
                    $q->where('is_active', 1)
                        ->doesntHave('excludeFromCalculateJp')
                        ->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang))
                        ->with(['biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject']);
                }]);

            $programKerja = $this->applyStatusApprovalFilter($query)->get();

            $events = $programKerja->flatMap->tanggalPelaksanaanKegiatan;

            $totalMenit = $this->sumMinutesFromEvents($events, $rangeStart, $rangeEnd);

            $standardJp = ($durasiPerJp > 0 ? $totalMenit / $durasiPerJp : 0);

            // Tambahkan custom JP jika ada
            $queryCustom = ProgramKerja::query()
                ->whereHas('kategoriOutcome.penjadwalanKategori', fn($q) => $q->where('priority', 1))
                ->whereHas('tanggalPelaksanaanKegiatan', fn($q) => $q->where('is_active', 1)->has('excludeFromCalculateJp')->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang)))
                ->with(['tanggalPelaksanaanKegiatan' => function ($q) use ($idJenjang) {
                    $q->where('is_active', 1)
                        ->has('excludeFromCalculateJp')
                        ->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang))
                        ->with(['excludeFromCalculateJp']);
                }]);

            $programKerjaCustom = $this->applyStatusApprovalFilter($queryCustom)->get();
            $eventsCustom = $programKerjaCustom->flatMap->tanggalPelaksanaanKegiatan;
            $customJpTotal = 0;
            foreach ($eventsCustom as $ev) {
                $occurrences = $this->expandOccurrences($ev, $rangeStart, $rangeEnd);
                if (!empty($occurrences)) {
                    $customJpTotal += (float) ($ev->excludeFromCalculateJp?->custom_jp ?? 1);
                }
            }

            return round($standardJp + $customJpTotal + $totalJpPembelajaran['totalJp'], 2);
        });
    }

    /**
     * Hitung JP Supply untuk seluruh kelas dalam satu organization
     */
    public function hitungJpSupplyPerOrganization(int $idOrganization): float
    {
        $kelasList = Kelas::where('id_organization', $idOrganization)->get();

        $total = 0;

        foreach ($kelasList as $kelas) {
            $total += $this->hitungJpSupplyPerKelas($kelas->id);
        }

        return round($total, 2);
    }

    public function hitungJpDemandPerKelas(int $idKelas): float
    {
        $kelas = Kelas::with('jenjang')->findOrFail($idKelas);
        $orgId = $kelas->id_organization;
        $version = CacheStd::getCacheVersion($orgId);
        $statusPart = $this->getStatusApprovalCacheKeyPart();
        $key = CacheStd::key('hitung_jp_demand_kelas', $idKelas, $version, $statusPart);

        return CacheStd::remember($key, function () use ($kelas, $idKelas) {
            $durasiPerJp = (float) $kelas->durasi_per_jp;
            $idJenjang = $kelas->jenjang->id;

            $calendar = app(AcademicCalendar::class);
            [$minDate, $maxDate] = $calendar->getYearRange($idKelas);
            $rangeStart = Carbon::parse($minDate)->startOfDay();
            $rangeEnd   = Carbon::parse($maxDate)->endOfDay();

            // 1. Ambil event P1 (inti)
            $queryP1 = ProgramKerja::query()
                ->whereHas('kategoriOutcome.penjadwalanKategori', fn($q) => $q->where('priority', 1))
                ->whereHas('tanggalPelaksanaanKegiatan', fn($q) => $q->where('is_active', 1)->doesntHave('excludeFromCalculateJp')->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang)))
                ->with(['tanggalPelaksanaanKegiatan' => fn($q) => $q->where('is_active', 1)->doesntHave('excludeFromCalculateJp')->with(['biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject'])]);
            $eventsP1 = $this->applyStatusApprovalFilter($queryP1)
                ->get()
                ->flatMap->tanggalPelaksanaanKegiatan;

            // 2. Ambil event P2–P4
            $queryP234 = ProgramKerja::query()
                ->whereHas('kategoriOutcome.penjadwalanKategori', fn($q) => $q->whereIn('priority', [2, 3, 4]))
                ->whereHas('tanggalPelaksanaanKegiatan', fn($q) => $q->where('is_active', 1)->doesntHave('excludeFromCalculateJp')->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang)))
                ->with(['tanggalPelaksanaanKegiatan' => fn($q) => $q->where('is_active', 1)->doesntHave('excludeFromCalculateJp')->with(['biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject'])]);
            $eventsP234 = $this->applyStatusApprovalFilter($queryP234)
                ->get()
                ->flatMap->tanggalPelaksanaanKegiatan;

            // Expand occurrences untuk overlap
            $occP1 = [];
            foreach ($eventsP1 as $e) {
                foreach ($this->expandOccurrences($e, $rangeStart, $rangeEnd) as [$s, $en]) {
                    $occP1[] = [$s, $en];
                }
            }

            $occP234 = [];
            foreach ($eventsP234 as $e) {
                foreach ($this->expandOccurrences($e, $rangeStart, $rangeEnd) as [$s, $en]) {
                    $occP234[] = [$s, $en];
                }
            }

            $totalMenitBentrok = 0;
            foreach ($occP1 as [$s1, $e1]) {
                foreach ($occP234 as [$s2, $e2]) {
                    $totalMenitBentrok += $this->overlapMinutes($s1, $e1, $s2, $e2);
                }
            }

            // 4. JP Supply
            $jpSupply = $this->hitungJpSupplyPerKelas($idKelas);

            // 5. JP Bentrok
            $jpBentrok = $durasiPerJp > 0 ? $totalMenitBentrok / $durasiPerJp : 0;

            // 6. Hasil akhir
            return round($jpSupply + $jpBentrok, 2);
        });
    }

    public function hitungJpDemandPerOrganization(int $idOrganization): float
    {
        $kelasList = Kelas::where('id_organization', $idOrganization)->get();

        $total = 0;

        foreach ($kelasList as $kelas) {
            $total += $this->hitungJpDemandPerKelas($kelas->id);
        }

        return round($total, 2);
    }

    public function hitungJpSupplyPerKelasPerMinggu(int $idKelas, $weekStart, $weekEnd): float
    {
        $kelas = Kelas::with('jenjang')->findOrFail($idKelas);
        $orgId = $kelas->id_organization;
        $version = CacheStd::getCacheVersion($orgId);
        $statusPart = $this->getStatusApprovalCacheKeyPart();
        
        $startStr = Carbon::parse($weekStart)->toDateString();
        $endStr = Carbon::parse($weekEnd)->toDateString();
        
        $key = CacheStd::key('hitung_jp_supply_kelas_minggu', $idKelas, $startStr, $endStr, $version, $statusPart);

        return CacheStd::remember($key, function () use ($kelas, $idKelas, $weekStart, $weekEnd) {
            $durasiPerJp = (float) $kelas->durasi_per_jp;
            $idJenjang = $kelas->jenjang->id;

            $weekStart = Carbon::parse($weekStart)->startOfDay();
            $weekEnd   = Carbon::parse($weekEnd)->endOfDay();

            // preload JP sekali saja
            $jpPerTanggal = $this->getJpPerTanggal($idKelas);

            // hitung JP minggu ini dari memory
            $jpKelasPerMinggu = $this->hitungJpPerMingguDariCache(
                $jpPerTanggal,
                $weekStart,
                $weekEnd,
                $idKelas
            );

            $queryP1 = ProgramKerja::query()
                ->whereHas('kategoriOutcome.penjadwalanKategori', fn($q) => $q->where('priority', 1))
                ->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($weekStart, $weekEnd, $idJenjang) {
                    $q->where('is_active', 1)
                        ->doesntHave('excludeFromCalculateJp')
                        ->whereDate('tanggal_mulai_kegiatan', '<=', $weekEnd->copy()->addWeeks(1))
                        ->whereDate('tanggal_selesai_kegiatan', '>=', $weekStart->copy()->subWeeks(1))
                        ->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang));
                })
                ->with(['tanggalPelaksanaanKegiatan' => function ($q) use ($weekStart, $weekEnd, $idJenjang) {
                    $q->where('is_active', 1)
                        ->doesntHave('excludeFromCalculateJp')
                        ->whereDate('tanggal_mulai_kegiatan', '<=', $weekEnd->copy()->addWeeks(1))
                        ->whereDate('tanggal_selesai_kegiatan', '>=', $weekStart->copy()->subWeeks(1))
                        ->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang))
                        ->with(['biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject']);
                }]);

            $eventsP1 = $this->applyStatusApprovalFilter($queryP1)
                ->get()
                ->flatMap->tanggalPelaksanaanKegiatan;

            $totalMenit = $this->sumMinutesFromEvents($eventsP1, $weekStart, $weekEnd);

            // Tambahkan custom JP jika ada
            $queryCustom = ProgramKerja::query()
                ->whereHas('kategoriOutcome.penjadwalanKategori', fn($q) => $q->where('priority', 1))
                ->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($weekStart, $weekEnd, $idJenjang) {
                    $q->where('is_active', 1)
                        ->has('excludeFromCalculateJp')
                        ->whereDate('tanggal_mulai_kegiatan', '<=', $weekEnd->copy()->addWeeks(1))
                        ->whereDate('tanggal_selesai_kegiatan', '>=', $weekStart->copy()->subWeeks(1))
                        ->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang));
                })
                ->with(['tanggalPelaksanaanKegiatan' => function ($q) use ($weekStart, $weekEnd, $idJenjang) {
                    $q->where('is_active', 1)
                        ->has('excludeFromCalculateJp')
                        ->whereDate('tanggal_mulai_kegiatan', '<=', $weekEnd->copy()->addWeeks(1))
                        ->whereDate('tanggal_selesai_kegiatan', '>=', $weekStart->copy()->subWeeks(1))
                        ->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang))
                        ->with(['excludeFromCalculateJp', 'biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject']);
                }]);

            $eventsCustom = $this->applyStatusApprovalFilter($queryCustom)
                ->get()
                ->flatMap->tanggalPelaksanaanKegiatan;

            $customJpTotal = 0;
            foreach ($eventsCustom as $ev) {
                $occurrences = $this->expandOccurrences($ev, $weekStart, $weekEnd);
                if (!empty($occurrences)) {
                    $customJpTotal += (float) ($ev->excludeFromCalculateJp?->custom_jp ?? 1);
                }
            }

            return round(($durasiPerJp > 0 ? $totalMenit / $durasiPerJp : 0) + $customJpTotal + $jpKelasPerMinggu, 2);
        });
    }

    public function hitungJpDemandPerKelasPerMinggu(int $idKelas, $weekStart, $weekEnd): float
    {
        $kelas = Kelas::with('jenjang')->findOrFail($idKelas);
        $orgId = $kelas->id_organization;
        $version = CacheStd::getCacheVersion($orgId);
        $statusPart = $this->getStatusApprovalCacheKeyPart();
        
        $startStr = Carbon::parse($weekStart)->toDateString();
        $endStr = Carbon::parse($weekEnd)->toDateString();
        
        $key = CacheStd::key('hitung_jp_demand_kelas_minggu', $idKelas, $startStr, $endStr, $version, $statusPart);

        return CacheStd::remember($key, function () use ($kelas, $idKelas, $weekStart, $weekEnd) {
            $durasiPerJp = (float) $kelas->durasi_per_jp;
            $idJenjang = $kelas->jenjang->id;

            $weekStart = Carbon::parse($weekStart)->startOfDay();
            $weekEnd   = Carbon::parse($weekEnd)->endOfDay();

            // P1 minggu ini
            $queryP1 = ProgramKerja::query()
                ->whereHas('kategoriOutcome.penjadwalanKategori', fn($q) => $q->where('priority', 1))
                ->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($weekStart, $weekEnd, $idJenjang) {
                    $q->where('is_active', 1)
                        ->doesntHave('excludeFromCalculateJp')
                        ->whereDate('tanggal_mulai_kegiatan', '<=', $weekEnd->copy()->addWeeks(1))
                        ->whereDate('tanggal_selesai_kegiatan', '>=', $weekStart->copy()->subWeeks(1))
                        ->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang));
                })
                ->with(['tanggalPelaksanaanKegiatan' => function ($q) use ($weekStart, $weekEnd, $idJenjang) {
                    $q->where('is_active', 1)
                        ->doesntHave('excludeFromCalculateJp')
                        ->whereDate('tanggal_mulai_kegiatan', '<=', $weekEnd->copy()->addWeeks(1))
                        ->whereDate('tanggal_selesai_kegiatan', '>=', $weekStart->copy()->subWeeks(1))
                        ->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang))
                        ->with(['biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject']);
                }]);
            $eventsP1 = $this->applyStatusApprovalFilter($queryP1)
                ->get()
                ->flatMap->tanggalPelaksanaanKegiatan;

            // P2–P4 minggu ini
            $queryP234 = ProgramKerja::query()
                ->whereHas('kategoriOutcome.penjadwalanKategori', fn($q) => $q->whereIn('priority', [2, 3, 4]))
                ->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($weekStart, $weekEnd, $idJenjang) {
                    $q->where('is_active', 1)
                        ->doesntHave('excludeFromCalculateJp')
                        ->whereDate('tanggal_mulai_kegiatan', '<=', $weekEnd->copy()->addWeeks(1))
                        ->whereDate('tanggal_selesai_kegiatan', '>=', $weekStart->copy()->subWeeks(1))
                        ->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang));
                })
                ->with(['tanggalPelaksanaanKegiatan' => function ($q) use ($weekStart, $weekEnd, $idJenjang) {
                    $q->where('is_active', 1)
                        ->doesntHave('excludeFromCalculateJp')
                        ->whereDate('tanggal_mulai_kegiatan', '<=', $weekEnd->copy()->addWeeks(1))
                        ->whereDate('tanggal_selesai_kegiatan', '>=', $weekStart->copy()->subWeeks(1))
                        ->whereHas('sasaranPeserta', fn($sp) => $sp->where('id_jenjang', $idJenjang))
                        ->with(['biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject']);
                }]);
            $eventsP234 = $this->applyStatusApprovalFilter($queryP234)
                ->get()
                ->flatMap->tanggalPelaksanaanKegiatan;

            // occurrences minggu ini
            $occP1 = [];
            foreach ($eventsP1 as $e) {
                foreach ($this->expandOccurrences($e, $weekStart, $weekEnd) as [$s, $en]) {
                    $occP1[] = [$s, $en];
                }
            }

            $occP234 = [];
            foreach ($eventsP234 as $e) {
                foreach ($this->expandOccurrences($e, $weekStart, $weekEnd) as [$s, $en]) {
                    $occP234[] = [$s, $en];
                }
            }

            $totalMenitBentrok = 0;
            foreach ($occP1 as [$s1, $e1]) {
                foreach ($occP234 as [$s2, $e2]) {
                    $totalMenitBentrok += $this->overlapMinutes($s1, $e1, $s2, $e2);
                }
            }

            // Supply minggu ini
            $supply = $this->hitungJpSupplyPerKelasPerMinggu($idKelas, $weekStart, $weekEnd);

            // Demand = supply + bentrok
            return round($supply + ($durasiPerJp > 0 ? $totalMenitBentrok / $durasiPerJp : 0), 2);
        });
    }

    /**
     * Hitung JP Pembelajaran berdasarkan kelas tertentu
     */
    public function hitungJpPembelajaranPerKelas(int $idKelas): array
    {
        $kelas = Kelas::find($idKelas);
        $orgId = $kelas?->id_organization;
        $version = CacheStd::getCacheVersion($orgId);
        $key = CacheStd::key('hitung_jp_pembelajaran_kelas', $idKelas, $version);

        return CacheStd::remember($key, function () use ($idKelas) {
            $totalJpPembelajaran = JamPelajaranEfektifKelas::query()
                ->join(
                    'penjadwalan_efektif_kelas',
                    'jam_pelajaran_efektif_kelas.id_penjadwalan_efektif_kelas',
                    '=',
                    'penjadwalan_efektif_kelas.id'
                )
                ->join(
                    'penjadwalan_kelas',
                    'penjadwalan_efektif_kelas.id_penjadwalan_kelas',
                    '=',
                    'penjadwalan_kelas.id'
                )
                ->where('penjadwalan_kelas.id_kelas', $idKelas)
                ->where('penjadwalan_efektif_kelas.status', 1)
                ->count();

            $hariEfektif = $this->calcHariEfektifSekolah($idKelas);

            return [
                'hariEfektif' => $hariEfektif,
                'totalJp' => $totalJpPembelajaran,
            ];
        });
    }

    public function hitungHariEfektifDanJpBulananPerKelas(int $idKelas): array
    {
        $kelas = Kelas::find($idKelas);
        $orgId = $kelas?->id_organization;
        $version = CacheStd::getCacheVersion($orgId);
        $key = CacheStd::key('hitung_hari_efektif_dan_jp_bulanan_kelas', $idKelas, $version);

        return CacheStd::remember($key, function () use ($idKelas) {
            $calendar = app(AcademicCalendar::class);
            [$minDate, $maxDate] = $calendar->getYearRange($idKelas);

            if (!$minDate || !$maxDate) {
                return [];
            }

            $efektifSet = $calendar->buildEfektifDateSet($idKelas, $minDate, $maxDate);
            $holidaySet = $calendar->buildHolidaySet($idKelas, $minDate, $maxDate);
            $jpPerTanggal = $this->getJpPerTanggal($idKelas);

            $monthlyData = [];

            foreach ($efektifSet as $date => $val) {
                if (isset($holidaySet[$date])) {
                    continue;
                }

                $monthKey = Carbon::parse($date)->format('Y-m');

                if (!isset($monthlyData[$monthKey])) {
                    $monthlyData[$monthKey] = [
                        'hari_efektif' => 0,
                        'total_jp' => 0,
                    ];
                }

                $monthlyData[$monthKey]['hari_efektif'] += 1;
                $monthlyData[$monthKey]['total_jp'] += ($jpPerTanggal[$date] ?? 0);
            }

            ksort($monthlyData);

            return $monthlyData;
        });
    }

    public function hitungHariEfektifDanJpBulananPerOrganization(?int $idOrganization, ?int $idKelas = null): array
    {
        if ($idKelas) {
            return $this->hitungHariEfektifDanJpBulananPerKelas($idKelas);
        }

        $query = Kelas::query();
        if ($idOrganization !== null) {
            $query->where('id_organization', $idOrganization);
        }

        $kelasList = $query->get(['id']);
        if ($kelasList->isEmpty()) {
            return [];
        }

        $monthlyAggregated = [];
        foreach ($kelasList as $k) {
            $classData = $this->hitungHariEfektifDanJpBulananPerKelas($k->id);
            foreach ($classData as $monthKey => $vals) {
                if (!isset($monthlyAggregated[$monthKey])) {
                    $monthlyAggregated[$monthKey] = [
                        'sum_hari_efektif' => 0,
                        'sum_total_jp' => 0,
                        'class_count' => 0,
                    ];
                }
                $monthlyAggregated[$monthKey]['sum_hari_efektif'] += $vals['hari_efektif'];
                $monthlyAggregated[$monthKey]['sum_total_jp'] += $vals['total_jp'];
                $monthlyAggregated[$monthKey]['class_count'] += 1;
            }
        }

        $result = [];
        foreach ($monthlyAggregated as $monthKey => $agg) {
            $cCount = max(1, $agg['class_count']);
            $result[$monthKey] = [
                'hari_efektif' => (int) round($agg['sum_hari_efektif'] / $cCount),
                'total_jp' => (float) round($agg['sum_total_jp'] / $cCount, 1),
            ];
        }

        ksort($result);

        return $result;
    }

    private function getJpPerTanggal(int $idKelas): array
    {
        return JamPelajaranEfektifKelas::query()
            ->join(
                'penjadwalan_efektif_kelas',
                'jam_pelajaran_efektif_kelas.id_penjadwalan_efektif_kelas',
                '=',
                'penjadwalan_efektif_kelas.id'
            )
            ->join(
                'penjadwalan_kelas',
                'penjadwalan_efektif_kelas.id_penjadwalan_kelas',
                '=',
                'penjadwalan_kelas.id'
            )
            ->join(
                'penjadwalan_efektif',
                'penjadwalan_efektif_kelas.id_penjadwalan_efektif',
                '=',
                'penjadwalan_efektif.id'
            )
            ->where('penjadwalan_kelas.id_kelas', $idKelas)
            ->where('penjadwalan_efektif_kelas.status', 1)
            ->selectRaw('penjadwalan_efektif.tanggal_mulai as tanggal, COUNT(*) as total')
            ->groupBy('penjadwalan_efektif.tanggal_mulai')
            ->pluck('total', 'tanggal')
            ->toArray();
    }

    private function hitungJpPerMingguDariCache(array $jpPerTanggal, Carbon $weekStart, Carbon $weekEnd, int $idKelas): int
    {
        $total = 0;

        $holidaySet = app(AcademicCalendar::class)
            ->buildHolidaySet($idKelas, $weekStart, $weekEnd);

        foreach (CarbonPeriod::create($weekStart, $weekEnd) as $date) {
            $key = $date->format('Y-m-d');

            if (isset($holidaySet[$key])) continue; // ❗ skip libur

            if (isset($jpPerTanggal[$key])) {
                $total += $jpPerTanggal[$key];
            }
        }

        return $total;
    }

    private function adaGangguanKePembelajaran(
        int $idKelas,
        array $occP234
    ): bool {
        foreach ($occP234 as [$s2, $e2]) {

            $jamEfektif = $this->getJamEfektifPembelajaran($idKelas, $s2);

            if (!$jamEfektif) continue;

            [$jpStart, $jpEnd] = $jamEfektif;

            // cek apakah event P2–P4 masuk ke jam pembelajaran
            if ($this->overlapMinutes($s2, $e2, $jpStart, $jpEnd) > 0) {
                return true;
            }
        }

        return false;
    }

    public function adaGangguanPembelajaranPerMinggu(int $idKelas, $weekStart, $weekEnd): bool
    {
        $kelas = Kelas::with('jenjang')->findOrFail($idKelas);
        $orgId = $kelas->id_organization;
        $version = CacheStd::getCacheVersion($orgId);
        $statusPart = $this->getStatusApprovalCacheKeyPart();
        
        $startStr = Carbon::parse($weekStart)->toDateString();
        $endStr = Carbon::parse($weekEnd)->toDateString();
        
        $key = CacheStd::key('ada_gangguan_kelas_minggu', $idKelas, $startStr, $endStr, $version, $statusPart);

        return CacheStd::remember($key, function () use ($kelas, $idKelas, $weekStart, $weekEnd) {
            $idJenjang = $kelas->jenjang->id;

            $weekStart = Carbon::parse($weekStart)->startOfDay();
            $weekEnd   = Carbon::parse($weekEnd)->endOfDay();

            $queryP234 = ProgramKerja::query()
                ->whereHas('kategoriOutcome.penjadwalanKategori', fn($q) => $q->whereIn('priority', [2, 3, 4]))
                ->whereHas('tanggalPelaksanaanKegiatan', fn($q) => $q->where('is_active', 1)->doesntHave('excludeFromCalculateJp')->whereHas('sasaranPeserta', fn($q2) => $q2->where('id_jenjang', $idJenjang)))
                ->with(['tanggalPelaksanaanKegiatan' => fn($q) => $q->where('is_active', 1)->doesntHave('excludeFromCalculateJp')->with(['biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject'])]);
            $eventsP234 = $this->applyStatusApprovalFilter($queryP234)
                ->get()
                ->flatMap->tanggalPelaksanaanKegiatan;

            $occP234 = [];
            foreach ($eventsP234 as $e) {
                foreach ($this->expandOccurrences($e, $weekStart, $weekEnd) as [$s, $en]) {
                    $occP234[] = [$s, $en];
                }
            }

            return $this->adaGangguanKePembelajaran($idKelas, $occP234);
        });
    }

    public function getGangguanPembelajaranPerMinggu(int $idKelas, $weekStart, $weekEnd): array
    {
        $kelas = Kelas::with('jenjang')->findOrFail($idKelas);
        $orgId = $kelas->id_organization;
        $version = CacheStd::getCacheVersion($orgId);
        $statusPart = $this->getStatusApprovalCacheKeyPart();
        
        $startStr = Carbon::parse($weekStart)->toDateString();
        $endStr = Carbon::parse($weekEnd)->toDateString();
        
        $key = CacheStd::key('get_gangguan_kelas_minggu_details', $idKelas, $startStr, $endStr, $version, $statusPart);

        return CacheStd::remember($key, function () use ($kelas, $idKelas, $weekStart, $weekEnd) {
            $idJenjang = $kelas->jenjang->id;

            $weekStart = Carbon::parse($weekStart)->startOfDay();
            $weekEnd   = Carbon::parse($weekEnd)->endOfDay();

            $queryP234 = ProgramKerja::query()
                ->whereHas('kategoriOutcome.penjadwalanKategori', fn($q) => $q->whereIn('priority', [2, 3, 4]))
                ->whereHas('tanggalPelaksanaanKegiatan', fn($q) => $q->where('is_active', 1)->doesntHave('excludeFromCalculateJp')->whereHas('sasaranPeserta', fn($q2) => $q2->where('id_jenjang', $idJenjang)))
                ->with(['tanggalPelaksanaanKegiatan' => fn($q) => $q->where('is_active', 1)->doesntHave('excludeFromCalculateJp')->with(['biWeeklyDates', 'tanggalFrekuensiPelaksanaanProject'])]);
            
            $programsP234 = $this->applyStatusApprovalFilter($queryP234)->get();

            $conflicts = [];
            foreach ($programsP234 as $p) {
                $hasConflict = false;
                foreach ($p->tanggalPelaksanaanKegiatan as $e) {
                    $occurrences = $this->expandOccurrences($e, $weekStart, $weekEnd);
                    if ($this->adaGangguanKePembelajaran($idKelas, $occurrences)) {
                        $hasConflict = true;
                        break;
                    }
                }
                if ($hasConflict) {
                    $conflicts[] = $p->nama_kegiatan;
                }
            }

            return $conflicts;
        });
    }

    private function getJamEfektifPembelajaran(int $idKelas, Carbon $date): ?array
    {
        $data = PenjadwalanEfektifKelas::query()
            ->whereHas('penjadwalanKelas', fn($q) => $q->where('id_kelas', $idKelas))
            ->whereHas('penjadwalanEfektif', fn($q) => $q->whereDate('tanggal_mulai', $date))
            ->where('status', 1)
            ->first();

        if (!$data) return null;

        return [
            Carbon::parse($date->toDateString() . ' ' . $data->jam_efektif_mulai_pembelajaran),
            Carbon::parse($date->toDateString() . ' ' . $data->jam_efektif_selesai_pembelajaran),
        ];
    }

    /**
     * Menghitung total waktu (dalam menit) yang dibutuhkan oleh sebuah Event (TanggalPelaksanaanKegiatan)
     */
    public function hitungTotalMenitEvent(TanggalPelaksanaanKegiatan $event): int
    {
        $minDate = Carbon::parse($event->tanggal_mulai_kegiatan)->startOfDay();
        $maxDate = Carbon::parse($event->tanggal_selesai_kegiatan)->endOfDay();

        return $this->sumMinutesFromEvents([$event], $minDate, $maxDate);
    }

    /**
     * Menghitung total waktu (dalam menit) yang dibutuhkan oleh sebuah Program Kerja
     */
    public function hitungTotalMenitProgramKerja(ProgramKerja $programKerja): int
    {
        // Ambil list id_jenjang yang terdaftar di kelas (peserta didik spesifik per kelas)
        $studentJenjangIds = Kelas::pluck('id_jenjang')->filter()->unique()->toArray();

        $events = $programKerja->tanggalPelaksanaanKegiatan()
            ->where('is_active', 1)
            ->doesntHave('excludeFromCalculateJp')
            ->whereHas('sasaranPeserta', function ($sp) use ($studentJenjangIds) {
                $sp->whereIn('id_jenjang', $studentJenjangIds);
            })
            ->with('tanggalFrekuensiPelaksanaanProject')
            ->get();

        if ($events->isEmpty()) {
            return 0;
        }

        // Ambil range dari tanggal mulai paling awal hingga tanggal selesai paling akhir dari project ini
        $minDate = Carbon::parse($events->min('tanggal_mulai_kegiatan'))->startOfDay();
        $maxDate = Carbon::parse($events->max('tanggal_selesai_kegiatan'))->endOfDay();

        return $this->sumMinutesFromEvents($events, $minDate, $maxDate);
    }
}
