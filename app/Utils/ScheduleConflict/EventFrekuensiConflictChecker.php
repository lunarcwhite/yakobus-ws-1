<?php

namespace App\Utils\ScheduleConflict;

use App\Enums\StatusFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\PenjadwalanAktivitas;
use App\Models\Jenjang;
use Carbon\Carbon;
use Illuminate\Support\HtmlString;
use App\Utils\Cache\CacheStd;
use Illuminate\Support\Facades\Cache;

/**
 * Cek konflik jadwal event berdasarkan tanggal frekuensi aktual (bukan occurrence rules).
 *
 * Strategi per frekuensi:
 * - Sekali/Harian/Mingguan  → query langsung tanggal_frekuensi_pelaksanaan_projects di DB
 * - BiWeekly                → generate dates via RecurrenceExpander (pakai biWeeklyDates model)
 * - Bulanan/Bulan2/Kuartal  → generate dates via RecurrenceExpander dari form state (new dates)
 */
class EventFrekuensiConflictChecker
{
    public static function clearCache(): void
    {
        Cache::forget('schedule_conflict_cache_bust');
    }

    protected static function getCacheBust(): string
    {
        return (string) Cache::rememberForever('schedule_conflict_cache_bust', fn() => time());
    }

    public function __construct(
        protected RecurrenceExpander $expander = new RecurrenceExpander(),
        protected HolidayProvider $holidayProvider = new HolidayProvider(),
        protected FoundationProvider $foundationProvider = new FoundationProvider(),
        protected SchoolHoursProvider $schoolHoursProvider = new SchoolHoursProvider(),
    ) {}

    /**
     * Cek konflik jadwal untuk event yang sudah tersimpan di DB.
     * Return null jika aman, atau HTML string daftar konflik jika ada.
     */
    public function check(TanggalPelaksanaanKegiatan $event): ?string
    {
        $key = CacheStd::key('tanggal_pelaksanaan_kegiatan', $event->id, 'schedule_conflict_html', static::getCacheBust());

        return CacheStd::remember($key, function () use ($event) {
            $event->loadMissing([
                'sasaranPeserta',
                'biWeeklyDates',
                'programKerja.kategoriOutcome.penjadwalanKategori'
            ]);
            $myJenjangIds = $this->getJenjangIds($event);

            // Buat slot dari event ini berdasarkan frekuensinya
            $mySlots = $this->buildSlotsForEvent($event);
            if (empty($mySlots)) {
                return null;
            }

            $priority = (int) ($event->programKerja?->kategoriOutcome?->penjadwalanKategori?->priority ?? 999999);

            $conflicts = $this->findConflicts($mySlots, $myJenjangIds, $event->id, $priority);

            $hasConflict = false;
            foreach ($conflicts as $cat => $items) {
                if (!empty($items)) {
                    $hasConflict = true;
                    break;
                }
            }

            if (!$hasConflict) {
                return null;
            }

            $jenjangMap = Jenjang::query()->pluck('jenjang', 'id')->toArray();

            return $this->buildHtmlMessage($conflicts, $jenjangMap);
        }, 15, ['tanggal_pelaksanaan_kegiatan']);
    }

    /**
     * Dapatkan data raw konflik untuk event yang sudah tersimpan di DB.
     */
    public function getRawConflicts(TanggalPelaksanaanKegiatan $event): array
    {
        $event->loadMissing([
            'sasaranPeserta',
            'biWeeklyDates',
            'programKerja.kategoriOutcome.penjadwalanKategori'
        ]);
        $myJenjangIds = $this->getJenjangIds($event);

        $mySlots = $this->buildSlotsForEvent($event);
        if (empty($mySlots)) {
            return [
                'event' => [],
                'activity' => [],
                'school_hours' => [],
                'holiday' => [],
                'foundation' => [],
            ];
        }

        $priority = (int) ($event->programKerja?->kategoriOutcome?->penjadwalanKategori?->priority ?? 999999);

        return $this->findConflicts($mySlots, $myJenjangIds, $event->id, $priority);
    }

    /**
     * Cek konflik dari data form (sebelum simpan ke DB).
     * Berguna saat user edit event dan tanggal belum tersimpan.
     * 
     * @param array $formState Data dari $form->getState() atau $form->getRawState()
     * @param TanggalPelaksanaanKegiatan $existingRecord Record asli untuk mendapatkan id & biWeeklyDates
     */
    public function checkFromFormState(array $formState, TanggalPelaksanaanKegiatan $existingRecord): ?string
    {
        $existingRecord->loadMissing([
            'sasaranPeserta',
            'biWeeklyDates',
            'programKerja.kategoriOutcome.penjadwalanKategori'
        ]);
        $myJenjangIds = $this->getJenjangIds($existingRecord);

        $freq = $formState['frekuensi'] ?? $existingRecord->frekuensi?->value ?? 0;
        if ($freq instanceof StatusFrekuensi) {
            $freq = $freq->value;
        }
        $freqEnum = StatusFrekuensi::tryFrom((int) $freq);

        $mySlots = $this->buildSlotsFromFormState($formState, $existingRecord, $freqEnum);
        if (empty($mySlots)) {
            return null;
        }

        $priority = (int) ($existingRecord->programKerja?->kategoriOutcome?->penjadwalanKategori?->priority ?? 999999);

        $conflicts = $this->findConflicts($mySlots, $myJenjangIds, $existingRecord->id, $priority);

        $hasConflict = false;
        foreach ($conflicts as $cat => $items) {
            if (!empty($items)) {
                $hasConflict = true;
                break;
            }
        }

        if (!$hasConflict) {
            return null;
        }

        $jenjangMap = Jenjang::query()->pluck('jenjang', 'id')->toArray();

        return $this->buildHtmlMessage($conflicts, $jenjangMap);
    }

    /**
     * Dapatkan data raw konflik dari form state tanpa di-format HTML.
     */
    public function getRawConflictsFromFormState(array $formState, TanggalPelaksanaanKegiatan $existingRecord): array
    {
        $existingRecord->loadMissing([
            'sasaranPeserta',
            'biWeeklyDates',
            'programKerja.kategoriOutcome.penjadwalanKategori'
        ]);
        $myJenjangIds = $this->getJenjangIds($existingRecord);

        $freq = $formState['frekuensi'] ?? $existingRecord->frekuensi?->value ?? 0;
        if ($freq instanceof StatusFrekuensi) {
            $freq = $freq->value;
        }
        $freqEnum = StatusFrekuensi::tryFrom((int) $freq);

        $mySlots = $this->buildSlotsFromFormState($formState, $existingRecord, $freqEnum);
        if (empty($mySlots)) {
            return [];
        }

        $priority = (int) ($existingRecord->programKerja?->kategoriOutcome?->penjadwalanKategori?->priority ?? 999999);

        return $this->findConflicts($mySlots, $myJenjangIds, $existingRecord->id, $priority);
    }

    /**
     * Membangun HTML message konflik yang terfilter berdasarkan kategori.
     */
    public function buildHtmlMessageFiltered(array $conflicts, string $category): string
    {
        $jenjangMap = Jenjang::query()->pluck('jenjang', 'id')->toArray();

        if ($category !== 'all') {
            $filtered = [
                'event' => [],
                'activity' => [],
                'school_hours' => [],
                'holiday' => [],
                'foundation' => [],
            ];
            $filtered[$category] = $conflicts[$category] ?? [];
            return $this->buildHtmlMessage($filtered, $jenjangMap);
        }

        return $this->buildHtmlMessage($conflicts, $jenjangMap);
    }

    /**
     * Sama seperti check(), tapi me-return array konflik terstruktur (untuk Tab infolist).
     * Return [] jika aman, atau array of konflik lengkap per event jika ada.
     */
    public function checkDetailed(\Illuminate\Database\Eloquent\Model $record): array
    {
        $event = $record instanceof TanggalFrekuensiPelaksanaanProject
            ? $record->tanggalPelaksanaanKegiatan
            : $record;

        $key = CacheStd::key(
            $record instanceof TanggalFrekuensiPelaksanaanProject ? 'tanggal_frekuensi_pelaksanaan_project' : 'tanggal_pelaksanaan_kegiatan',
            $record->id,
            'schedule_conflict_detailed',
            static::getCacheBust()
        );

        return CacheStd::remember($key, function () use ($record, $event) {
            $event->loadMissing([
                'sasaranPeserta',
                'biWeeklyDates',
                'programKerja.kategoriOutcome.penjadwalanKategori'
            ]);
            $myJenjangIds = $this->getJenjangIds($event);

            $mySlots = $record instanceof TanggalFrekuensiPelaksanaanProject
                ? [$this->buildSlotFromFrekRow($record)]
                : $this->buildSlotsForEvent($event);

            if (empty($mySlots)) {
                return [];
            }

            $priority = (int) ($event->programKerja?->kategoriOutcome?->penjadwalanKategori?->priority ?? 999999);

            // Cari semua konflik dengan findConflicts()
            $conflicts = $this->findConflicts($mySlots, $myJenjangIds, $event->id, $priority);

            $jenjangMap = Jenjang::query()->pluck('jenjang', 'id')->toArray();
            $flatConflicts = [];

            // 1. Event Conflicts
            foreach ($conflicts['event'] as $c) {
                $allDates = $c['dates'] ?? [];
                $totalDatesCount = count($allDates);
                $maxVisibleDates = 3;
                $visibleDates = array_slice($allDates, 0, $maxVisibleDates);
                $dateLines = implode("<br>", array_map(fn($d) => e($d), $visibleDates));
                if ($totalDatesCount > $maxVisibleDates) {
                    $remaining = $totalDatesCount - $maxVisibleDates;
                    $dateLines .= "<br><span style='color:#dc2626;font-weight:600;'>... dan {$remaining} tanggal lainnya</span>";
                }

                $uniqueJids = array_unique($c['jenjang_ids'] ?? []);
                $jenjangNames = array_map(fn($id) => $jenjangMap[$id] ?? null, $uniqueJids);
                $jenjangNames = array_values(array_filter($jenjangNames));
                $jenjangLine = implode(', ', $jenjangNames) ?: '-';

                $flatConflicts[] = [
                    'kategori' => 'event',
                    'event_name' => "[Event] " . ($c['event_name'] ?? 'Event'),
                    'project_name' => $c['project_name'] ?? '-',
                    'unit' => $c['unit'] ?? '-',
                    'pic' => $c['pic'] ?? '-',
                    'tanggal' => $dateLines,
                    'jam_mulai' => '[Multi-Jadwal]',
                    'jam_selesai' => '[Multi-Jadwal]',
                    'clash_count' => $totalDatesCount,
                    'peserta' => $jenjangLine,
                ];
            }

            // 2. Activity Conflicts
            foreach ($conflicts['activity'] as $c) {
                $allDates = $c['dates'] ?? [];
                $totalDatesCount = count($allDates);
                $maxVisibleDates = 3;
                $visibleDates = array_slice($allDates, 0, $maxVisibleDates);
                $dateLines = implode("<br>", array_map(fn($d) => e($d), $visibleDates));
                if ($totalDatesCount > $maxVisibleDates) {
                    $remaining = $totalDatesCount - $maxVisibleDates;
                    $dateLines .= "<br><span style='color:#dc2626;font-weight:600;'>... dan {$remaining} tanggal lainnya</span>";
                }

                $uniqueJids = array_unique($c['jenjang_ids'] ?? []);
                $jenjangNames = array_map(fn($id) => $jenjangMap[$id] ?? null, $uniqueJids);
                $jenjangNames = array_values(array_filter($jenjangNames));
                $jenjangLine = implode(', ', $jenjangNames) ?: '-';

                $flatConflicts[] = [
                    'kategori' => 'activity',
                    'event_name' => "[Aktivitas] " . ($c['activity_name'] ?? 'Aktivitas'),
                    'project_name' => '[Aktivitas]',
                    'unit' => $c['unit_name'] ?? '-',
                    'pic' => '-',
                    'tanggal' => $dateLines,
                    'jam_mulai' => '[Multi-Jadwal]',
                    'jam_selesai' => '[Multi-Jadwal]',
                    'clash_count' => $totalDatesCount,
                    'peserta' => $jenjangLine,
                ];
            }

            // 3. Holidays
            foreach ($conflicts['holiday'] as $c) {
                $flatConflicts[] = [
                    'kategori' => 'holiday',
                    'event_name' => $c['name'] ?? 'Hari Libur',
                    'project_name' => '[Hari Libur]',
                    'unit' => '-',
                    'pic' => '-',
                    'tanggal' => $c['date'] ?? '-',
                    'jam_mulai' => '-',
                    'jam_selesai' => '-',
                    'clash_count' => 1,
                    'peserta' => '-',
                ];
            }

            // 4. Foundation Days
            foreach ($conflicts['foundation'] as $c) {
                $flatConflicts[] = [
                    'kategori' => 'foundation',
                    'event_name' => $c['name'] ?? 'Agenda Yayasan',
                    'project_name' => '[Agenda Yayasan]',
                    'unit' => '-',
                    'pic' => '-',
                    'tanggal' => $c['date'] ?? '-',
                    'jam_mulai' => '-',
                    'jam_selesai' => '-',
                    'clash_count' => 1,
                    'peserta' => '-',
                ];
            }

            // 5. School Hours
            foreach ($conflicts['school_hours'] as $c) {
                $allTimes = $c['times'] ?? [];
                $totalCount = count($allTimes);
                $maxVisible = 3;
                $visibleTimes = array_slice($allTimes, 0, $maxVisible);
                $timeLines = implode("<br>", array_map(fn($t) => e($t), $visibleTimes));
                if ($totalCount > $maxVisible) {
                    $remaining = $totalCount - $maxVisible;
                    $timeLines .= "<br><span style='color:#dc2626;font-weight:600;'>... dan {$remaining} tanggal lainnya</span>";
                }

                $flatConflicts[] = [
                    'kategori' => 'school_hours',
                    'event_name' => "Jam Belajar Mengajar — " . ($c['jenjang_name'] ?? 'Jenjang'),
                    'project_name' => '[Jam Sekolah]',
                    'unit' => '-',
                    'pic' => '-',
                    'tanggal' => $timeLines,
                    'jam_mulai' => '[Multi-Jadwal]',
                    'jam_selesai' => '[Multi-Jadwal]',
                    'clash_count' => $totalCount,
                    'peserta' => $c['jenjang_name'] ?? '-',
                ];
            }

            return $flatConflicts;
        }, 15, ['tanggal_pelaksanaan_kegiatan']);
    }

    /**
     * Menjalankan pengecekan terhadap semua provider.
     */
    protected function findConflicts(array $mySlots, array $myJenjangIds, int $excludeEventId, int $priority): array
    {
        [$minDt, $maxDt] = $this->minMax($mySlots);

        $conflicts = [
            'event' => [],
            'activity' => [],
            'holiday' => [],
            'foundation' => [],
            'school_hours' => [],
        ];

        // 1. Cek Event lain (melalui TanggalFrekuensiPelaksanaanProject)
        // Optimasi: jika event ini tidak memiliki peserta jenjang, tidak mungkin bentrok peserta.
        // Jika memiliki peserta, filter langsung di SQL agar tidak me-load belasan ribu baris database.
        if (empty($myJenjangIds)) {
            $conflictingFrekuensiRows = collect();
        } else {
            $conflictingFrekuensiRows = TanggalFrekuensiPelaksanaanProject::query()
                ->where('id_tanggal_pelaksanaan_kegiatan', '!=', $excludeEventId)
                ->where(function ($q) use ($minDt, $maxDt) {
                    $q->whereBetween('tanggal_mulai', [$minDt->toDateString(), $maxDt->toDateString()])
                        ->orWhereBetween('tanggal_selesai', [$minDt->toDateString(), $maxDt->toDateString()])
                        ->orWhere(function ($q2) use ($minDt, $maxDt) {
                            $q2->where('tanggal_mulai', '<=', $minDt->toDateString())
                                ->where('tanggal_selesai', '>=', $maxDt->toDateString());
                        });
                })
                ->whereHas('tanggalPelaksanaanKegiatan.sasaranPeserta', function ($spq) use ($myJenjangIds) {
                    $spq->whereIn('id_jenjang', $myJenjangIds);
                })
                ->with([
                    'tanggalPelaksanaanKegiatan.sasaranPeserta',
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalPelaksanaanKegiatan.employee',
                    'tanggalPelaksanaanKegiatan.programKerja.kategoriOutcome.penjadwalanKategori'
                ])
                ->get();
        }

        $groupedMySlots = $this->groupSlotsByDate($mySlots);

        foreach ($conflictingFrekuensiRows as $frekRow) {
            $otherEvent = $frekRow->tanggalPelaksanaanKegiatan;
            if (!$otherEvent) {
                continue;
            }

            $candPriority = (int) ($otherEvent->programKerja?->kategoriOutcome?->penjadwalanKategori?->priority ?? 999999);
            if ($candPriority > $priority) {
                continue;
            }

            $otherJenjangIds = $this->getJenjangIds($otherEvent);
            $intersect = array_intersect($myJenjangIds, $otherJenjangIds);
            if (empty($intersect)) {
                continue;
            }

            $candidateSlots = $this->getCandidateSlotsForRange($groupedMySlots, $frekRow->tanggal_mulai, $frekRow->tanggal_selesai);
            if (empty($candidateSlots)) {
                continue;
            }

            $otherSlot = $this->buildSlotFromFrekRow($frekRow);

            foreach ($candidateSlots as $mySlot) {
                if (OverlapEngine::overlaps($mySlot, $otherSlot, 0)) {
                    $eventKey = $frekRow->id_tanggal_pelaksanaan_kegiatan;
                    if (!isset($conflicts['event'][$eventKey])) {
                        $conflicts['event'][$eventKey] = [
                            'event_name' => $otherEvent->nama_kegiatan ?? 'Event',
                            'project_name' => $otherEvent->programKerja?->nama_program_kerja ?? 'Project',
                            'unit' => $otherEvent->programKerja?->organization?->nama_organization ?? '-',
                            'pic' => $otherEvent->employee?->nama ?? '-',
                            'dates' => [],
                            'jenjang_ids' => [],
                        ];
                    }
                    $conflicts['event'][$eventKey]['dates'][] = Carbon::parse($frekRow->tanggal_mulai)->translatedFormat('d F Y')
                        . ($frekRow->tanggal_selesai !== $frekRow->tanggal_mulai
                            ? ' s/d ' . Carbon::parse($frekRow->tanggal_selesai)->translatedFormat('d F Y')
                            : '');
                    foreach ($intersect as $jid) {
                        $conflicts['event'][$eventKey]['jenjang_ids'][] = $jid;
                    }
                    break;
                }
            }
        }

        // 2. Cek Aktivitas lain (Aktivitas vs Event-frekuensi)
        $candidateActivities = $this->queryCandidateActivities($priority, $myJenjangIds, $minDt, $maxDt);

        foreach ($candidateActivities as $act) {
            $actSlots = $this->expander->expandActivitySlots($act);
            $candJenjangIds = $act->sasaranPesertaEvent->pluck('id_jenjang')->filter()->unique()->values()->all();
            $intersect = array_intersect($myJenjangIds, $candJenjangIds);
            if (empty($intersect)) {
                continue;
            }

            foreach ($actSlots as $as) {
                $candSlots = $this->getCandidateSlotsForRange($groupedMySlots, $as->startAt->toDateString(), $as->endAt->toDateString());
                if (empty($candSlots)) {
                    continue;
                }

                foreach ($candSlots as $mySlot) {
                    if (OverlapEngine::overlaps($mySlot, $as, 0)) {
                        $actKey = $act->id;
                        if (!isset($conflicts['activity'][$actKey])) {
                            $conflicts['activity'][$actKey] = [
                                'activity_name' => $act->nama ?? 'Aktivitas',
                                'unit_name' => $act->unit?->nama_organization ?? null,
                                'dates' => [],
                                'jenjang_ids' => [],
                            ];
                        }
                        $conflicts['activity'][$actKey]['dates'][] = $as->startAt->translatedFormat('d F Y')
                            . ($as->endAt->toDateString() !== $as->startAt->toDateString()
                                ? ' s/d ' . $as->endAt->translatedFormat('d F Y')
                                : '');
                        foreach ($intersect as $jid) {
                            $conflicts['activity'][$actKey]['jenjang_ids'][] = $jid;
                        }
                        break;
                    }
                }
            }
        }

        // 3. Global Blockers & School Hours
        $holidaySlots = $this->holidayProvider->slotsBetween($minDt, $maxDt);
        $foundationSlots = $this->foundationProvider->slotsBetween($minDt, $maxDt);
        $sampleSchoolSlots = $this->limitSlotsToOneWeek($mySlots);
        $schoolSlots = $this->schoolHoursProvider->slotsForParticipants($myJenjangIds, $sampleSchoolSlots);

        $groupedHolidaySlots    = $this->groupSlotsByDate($holidaySlots);
        $groupedFoundationSlots = $this->groupSlotsByDate($foundationSlots);
        $groupedSchoolSlots     = $this->groupSlotsByDate($schoolSlots);

        foreach ($mySlots as $ms) {
            $dateKey = $ms->startAt->toDateString();

            if (isset($groupedHolidaySlots[$dateKey])) {
                foreach ($groupedHolidaySlots[$dateKey] as $hs) {
                    if (OverlapEngine::overlaps($ms, $hs, 0)) {
                        $name = $hs->meta['name'] ?? '-';
                        $key = $hs->sourceId . '_' . $dateKey;
                        $conflicts['holiday'][$key] = [
                            'name' => $name,
                            'date' => $hs->startAt->translatedFormat('d F Y')
                                . ($hs->endAt->toDateString() !== $hs->startAt->toDateString()
                                    ? ' s/d ' . $hs->endAt->translatedFormat('d F Y')
                                    : ''),
                        ];
                    }
                }
            }

            if (isset($groupedFoundationSlots[$dateKey])) {
                foreach ($groupedFoundationSlots[$dateKey] as $fs) {
                    if (OverlapEngine::overlaps($ms, $fs, 0)) {
                        $name = $fs->meta['name'] ?? '-';
                        $key = $fs->sourceId . '_' . $dateKey;
                        $conflicts['foundation'][$key] = [
                            'name' => $name,
                            'date' => $fs->startAt->translatedFormat('d F Y')
                                . ($fs->endAt->toDateString() !== $fs->startAt->toDateString()
                                    ? ' s/d ' . $fs->endAt->translatedFormat('d F Y')
                                    : ''),
                        ];
                    }
                }
            }

            if (isset($groupedSchoolSlots[$dateKey])) {
                foreach ($groupedSchoolSlots[$dateKey] as $ss) {
                    if (OverlapEngine::overlaps($ms, $ss, 0)) {
                        $jenjangName = $ss->meta['jenjang'] ?? ('Jenjang #' . $ss->participantJenjangId);
                        $jid = $ss->participantJenjangId;
                        if (!isset($conflicts['school_hours'][$jid])) {
                            $conflicts['school_hours'][$jid] = [
                                'jenjang_name' => $jenjangName,
                                'times' => [],
                                'jenjang_id' => $jid,
                            ];
                        }
                        $conflicts['school_hours'][$jid]['times'][] = $ms->startAt->translatedFormat('d F Y') . ' (' . $ss->startAt->format('H:i') . ' - ' . $ss->endAt->format('H:i') . ')';
                    }
                }
            }
        }

        return $conflicts;
    }

    /**
     * Buat slot dari event berdasarkan frekuensinya.
     */
    private function buildSlotsForEvent(TanggalPelaksanaanKegiatan $event): array
    {
        return $this->buildSlotsFromFrekuensiDB($event);
    }

    /**
     * Build slots untuk pengecekan saat edit form.
     */
    private function buildSlotsFromFormState(array $formState, TanggalPelaksanaanKegiatan $existingRecord, ?StatusFrekuensi $freqEnum): array
    {
        if (StatusFrekuensi::isMultiTanggalValue($freqEnum)) {
            $repeaterItems = $formState['tanggalFrekuensiPelaksanaanProject'] ?? [];
            $slots = [];
            foreach ($repeaterItems as $row) {
                $tglMulaiVal = $row['tanggal_mulai'] ?? null;
                $tglSelesaiVal = $row['tanggal_selesai'] ?? null;
                if (!$tglMulaiVal || !$tglSelesaiVal) {
                    continue;
                }

                $tglMulai = Carbon::parse($tglMulaiVal)->toDateString();
                $tglSelesai = Carbon::parse($tglSelesaiVal)->toDateString();

                $jamMulai = Carbon::parse($row['jam_mulai'] ?? '00:00:00')->toTimeString();
                $jamSelesai = Carbon::parse($row['jam_selesai'] ?? '23:59:59')->toTimeString();

                $startAt = Carbon::parse($tglMulai . ' ' . $jamMulai);
                $endAt   = Carbon::parse($tglSelesai . ' ' . $jamSelesai);

                if ($endAt->lte($startAt)) {
                    $endAt->addDay();
                }

                $slots[] = new Slot(
                    startAt: $startAt,
                    endAt: $endAt,
                    sourceType: 'event',
                    sourceId: $existingRecord->id,
                );
            }
            return $slots;
        }

        if ($freqEnum === StatusFrekuensi::BiWeekly) {
            $tempEvent = $existingRecord->replicate();
            $tempEvent->tanggal_mulai_kegiatan = $formState['tanggal_mulai_kegiatan'] ?? $existingRecord->tanggal_mulai_kegiatan;
            $tempEvent->tanggal_selesai_kegiatan = $formState['tanggal_selesai_kegiatan'] ?? $existingRecord->tanggal_selesai_kegiatan;
            $tempEvent->jam_mulai = $formState['jam_mulai'] ?? $existingRecord->jam_mulai;
            $tempEvent->jam_selesai = $formState['jam_selesai'] ?? $existingRecord->jam_selesai;
            $tempEvent->frekuensi = $freqEnum;
            $tempEvent->pelaksanaan_termasuk_hari_weekend = $formState['pelaksanaan_termasuk_hari_weekend'] ?? $existingRecord->pelaksanaan_termasuk_hari_weekend;
            $tempEvent->id = $existingRecord->id;
            return $this->expander->expandEventSlots($tempEvent);
        }

        if (StatusFrekuensi::isSingleTanggalValue($freqEnum) && $freqEnum !== StatusFrekuensi::BiWeekly) {
            $payload = [
                'tanggal_mulai_kegiatan' => $formState['tanggal_mulai_kegiatan'] ?? $existingRecord->tanggal_mulai_kegiatan,
                'tanggal_selesai_kegiatan' => $formState['tanggal_selesai_kegiatan'] ?? $existingRecord->tanggal_selesai_kegiatan,
                'jam_mulai' => $formState['jam_mulai'] ?? $existingRecord->jam_mulai ?? '00:00:00',
                'jam_selesai' => $formState['jam_selesai'] ?? $existingRecord->jam_selesai ?? '23:59:59',
                'frekuensi' => $freqEnum?->value ?? 0,
                'pelaksanaan_termasuk_hari_weekend' => $formState['pelaksanaan_termasuk_hari_weekend'] ?? $existingRecord->pelaksanaan_termasuk_hari_weekend ?? false,
            ];
            return $this->expander->expandEventSlotsFromPayload($payload);
        }

        return $this->buildSlotsFromFrekuensiDB($existingRecord);
    }

    /**
     * Query frekuensi di DB dan buat Slot per baris.
     */
    private function buildSlotsFromFrekuensiDB(TanggalPelaksanaanKegiatan $event): array
    {
        $frekRows = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $event->id)->get();
        $slots = [];
        foreach ($frekRows as $row) {
            $slots[] = $this->buildSlotFromFrekRow($row);
        }
        return $slots;
    }

    /**
     * Buat satu Slot dari baris TanggalFrekuensiPelaksanaanProject.
     */
    private function buildSlotFromFrekRow(TanggalFrekuensiPelaksanaanProject $row): Slot
    {
        $startAt = Carbon::parse($row->tanggal_mulai . ' ' . ($row->jam_mulai ?? '00:00:00'));
        $endAt   = Carbon::parse($row->tanggal_selesai . ' ' . ($row->jam_selesai ?? '23:59:59'));

        if ($endAt->lte($startAt)) {
            $endAt->addDay();
        }

        return new Slot(
            startAt: $startAt,
            endAt: $endAt,
            sourceType: 'event',
            sourceId: $row->id_tanggal_pelaksanaan_kegiatan,
        );
    }

    /**
     * Ambil jenjang IDs dari sasaranPeserta event.
     */
    private function getJenjangIds(TanggalPelaksanaanKegiatan $event): array
    {
        return $event->sasaranPeserta
            ->pluck('id_jenjang')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Query Candidate Activities.
     */
    protected function queryCandidateActivities(
        int $priority,
        array $participantJenjangIds,
        Carbon $minDt,
        Carbon $maxDt
    ) {
        if (empty($participantJenjangIds)) {
            return collect();
        }

        return PenjadwalanAktivitas::query()
            ->whereHas('sasaranPesertaEvent', fn($q) => $q->whereIn('id_jenjang', $participantJenjangIds))
            ->whereHas('kategori_relation', fn($q) => $q->where('priority', '<=', $priority))
            ->where(function ($qq) use ($minDt, $maxDt) {
                $qq->whereBetween('tanggal_mulai', [$minDt->toDateString() . ' 00:00:00', $maxDt->toDateString() . ' 23:59:59'])
                    ->orWhereBetween('tanggal_selesai', [$minDt->toDateString() . ' 00:00:00', $maxDt->toDateString() . ' 23:59:59'])
                    ->orWhere(function ($q2) use ($minDt, $maxDt) {
                        $q2->where('tanggal_mulai', '<=', $minDt->toDateString() . ' 00:00:00')
                            ->where('tanggal_selesai', '>=', $maxDt->toDateString() . ' 23:59:59');
                    });
            })
            ->with([
                'kategori_relation',
                'sasaranPesertaEvent.jenjang',
                'unit',
                'biWeeklyDatesEvent',
            ])
            ->get();
    }

    /**
     * Mengelompokkan slot berdasarkan tanggal.
     */
    protected function groupSlotsByDate(array $slots): array
    {
        $grouped = [];
        foreach ($slots as $slot) {
            $startDate = $slot->startAt->toDateString();
            $endDate = $slot->endAt->toDateString();

            if ($startDate === $endDate) {
                $grouped[$startDate][] = $slot;
            } else {
                $cur = $slot->startAt->copy()->startOfDay();
                $end = $slot->endAt->copy()->startOfDay();
                while ($cur->lte($end)) {
                    $grouped[$cur->toDateString()][] = $slot;
                    $cur->addDay();
                }
            }
        }
        return $grouped;
    }

    /**
     * Mengambil slot kandidat yang beririsan dengan rentang tanggal tertentu.
     */
    protected function getCandidateSlotsForRange(array $groupedSlots, string $startDate, string $endDate): array
    {
        if ($startDate === $endDate) {
            return $groupedSlots[$startDate] ?? [];
        }

        $candidates = [];
        $cur = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        while ($cur->lte($end)) {
            $ds = $cur->toDateString();
            if (isset($groupedSlots[$ds])) {
                foreach ($groupedSlots[$ds] as $s) {
                    $candidates[] = $s;
                }
            }
            $cur->addDay();
        }

        return $candidates;
    }

    /**
     * Batasi slot ke satu minggu saja.
     */
    protected function limitSlotsToOneWeek(array $slots): array
    {
        $representedDays = [];
        $limited = [];
        foreach ($slots as $slot) {
            $dayOfWeek = $slot->startAt->dayOfWeek;
            if (!isset($representedDays[$dayOfWeek])) {
                $representedDays[$dayOfWeek] = true;
                $limited[] = $slot;
            }
            if (count($representedDays) === 7) {
                break;
            }
        }
        return $limited;
    }

    /**
     * Cari min/max Carbon dari array Slot.
     */
    private function minMax(array $slots): array
    {
        $min = null;
        $max = null;
        foreach ($slots as $s) {
            $min = $min ? ($s->startAt->lt($min) ? $s->startAt->copy() : $min) : $s->startAt->copy();
            $max = $max ? ($s->endAt->gt($max) ? $s->endAt->copy() : $max) : $s->endAt->copy();
        }
        return [$min ?? now(), $max ?? now()];
    }

    /**
     * Format HTML message dari daftar konflik (premium inline vanilla CSS design).
     */
    private function buildHtmlMessage(array $conflicts, array $jenjangMap): string
    {
        $wrapStyle = 'font-family:Arial,sans-serif;font-size:13px;line-height:1.4;';
        $cardStyle = 'border:1px solid #e5e7eb;border-radius:10px;padding:12px;margin-bottom:14px;';
        $badgeStyle = 'display:inline-block;border:1px solid #e5e7eb;border-radius:999px;padding:4px 8px;font-size:12px;font-weight:700;';

        $categoryMeta = [
            'event' => ['label' => 'Event', 'accent' => '#1d4ed8'],
            'activity' => ['label' => 'Aktivitas', 'accent' => '#0f766e'],
            'school_hours' => ['label' => 'Jam Sekolah', 'accent' => '#7c3aed'],
            'holiday' => ['label' => 'Hari Libur', 'accent' => '#dc2626'],
            'foundation' => ['label' => 'Agenda Yayasan', 'accent' => '#ea580c'],
        ];

        // Hitung total item konflik
        $totalConflictsCount = 0;
        foreach ($conflicts as $cat => $items) {
            $totalConflictsCount += count($items);
        }

        $html = "<div style=\"{$wrapStyle}\">";
        $html .= "<div style=\"{$cardStyle}\">";

        $html .= "<div style=\"display:flex;justify-content:space-between;gap:12px;align-items:center;margin-bottom:12px;\">";
        $html .= "<div style=\"font-size:14px;font-weight:700;color:#dc2626;\">⚠ Konflik Jadwal Terdeteksi</div>";
        $html .= "<div style=\"{$badgeStyle}\">{$totalConflictsCount} konflik</div>";
        $html .= "</div>";

        $orderedKeys = ['event', 'activity', 'school_hours', 'holiday', 'foundation'];

        foreach ($orderedKeys as $key) {
            $items = $conflicts[$key] ?? [];
            if (empty($items)) {
                continue;
            }

            $catLabel = $categoryMeta[$key]['label'];
            $accent = $categoryMeta[$key]['accent'];

            $sectionStyle = 'border-top:1px dashed #e5e7eb;padding-top:10px;margin-top:10px;';
            $chipStyle = "display:inline-block;background:{$accent};color:#fff;border-radius:999px;padding:3px 8px;font-size:12px;font-weight:700;";
            $countStyle = 'margin-left:8px;font-size:12px;color:#6b7280;font-weight:600;';

            $html .= "<div style=\"{$sectionStyle}\">";
            $html .= "<div style=\"display:flex;align-items:center;gap:8px;margin-bottom:8px;\">";
            $html .= "<span style=\"{$chipStyle}\">{$catLabel}</span>";
            $html .= "<span style=\"{$countStyle}\">" . count($items) . " item</span>";
            $html .= "</div>";

            foreach ($items as $itemKey => $c) {
                $itemStyle = 'margin-top:8px;border:1px solid #eef2f7;border-radius:10px;padding:10px;background:#f9fafb;';
                $labelStyle = 'font-size:13px;font-weight:700;margin:0;color:#1f2937;';
                $textStyle = 'margin-top:4px;font-size:12px;color:#6b7280;';
                $dateListStyle = 'margin:6px 0 0 0;padding-left:18px;font-size:12px;color:#4b5563;list-style-type:disc;';

                $html .= "<div style=\"{$itemStyle}\">";

                if ($key === 'event') {
                    $eventName = e($c['event_name']);
                    $projectName = e($c['project_name']);
                    $allDates = $c['dates'] ?? [];
                    $totalDatesCount = count($allDates);

                    $maxVisibleDates = 3;
                    $visibleDates = array_slice($allDates, 0, $maxVisibleDates);

                    // Map clashing jenjang names
                    $uniqueJids = array_unique($c['jenjang_ids'] ?? []);
                    $jenjangNames = array_map(fn($id) => $jenjangMap[$id] ?? null, $uniqueJids);
                    $jenjangNames = array_values(array_filter($jenjangNames));
                    $jenjangLine = implode(', ', $jenjangNames) ?: '-';

                    $html .= "<div style=\"{$labelStyle}\">{$eventName}</div>";
                    $html .= "<div style=\"{$textStyle}\"><b>Program Kerja:</b> {$projectName}</div>";
                    $html .= "<div style=\"{$textStyle}\"><b>Jadwal beririsan untuk peserta:</b> <span style=\"color:#dc2626;font-weight:600;\">{$jenjangLine}</span></div>";

                    $html .= "<ul style=\"{$dateListStyle}\">";
                    foreach ($visibleDates as $date) {
                        $html .= "<li style=\"margin-top:2px;\">" . e($date) . "</li>";
                    }
                    if ($totalDatesCount > $maxVisibleDates) {
                        $remaining = $totalDatesCount - $maxVisibleDates;
                        $html .= "<li style=\"margin-top:2px;list-style-type:none;font-weight:600;color:#dc2626;\">... dan {$remaining} tanggal lainnya</li>";
                    }
                    $html .= "</ul>";

                } elseif ($key === 'activity') {
                    $actName = e($c['activity_name']);
                    $unitName = e($c['unit_name'] ?? '-');
                    $allDates = $c['dates'] ?? [];
                    $totalDatesCount = count($allDates);

                    $maxVisibleDates = 3;
                    $visibleDates = array_slice($allDates, 0, $maxVisibleDates);

                    $uniqueJids = array_unique($c['jenjang_ids'] ?? []);
                    $jenjangNames = array_map(fn($id) => $jenjangMap[$id] ?? null, $uniqueJids);
                    $jenjangNames = array_values(array_filter($jenjangNames));
                    $jenjangLine = implode(', ', $jenjangNames) ?: '-';

                    $html .= "<div style=\"{$labelStyle}\">{$actName}</div>";
                    $html .= "<div style=\"{$textStyle}\"><b>Unit:</b> {$unitName}</div>";
                    $html .= "<div style=\"{$textStyle}\"><b>Jadwal beririsan untuk peserta:</b> <span style=\"color:#dc2626;font-weight:600;\">{$jenjangLine}</span></div>";

                    $html .= "<ul style=\"{$dateListStyle}\">";
                    foreach ($visibleDates as $date) {
                        $html .= "<li style=\"margin-top:2px;\">" . e($date) . "</li>";
                    }
                    if ($totalDatesCount > $maxVisibleDates) {
                        $remaining = $totalDatesCount - $maxVisibleDates;
                        $html .= "<li style=\"margin-top:2px;list-style-type:none;font-weight:600;color:#dc2626;\">... dan {$remaining} tanggal lainnya</li>";
                    }
                    $html .= "</ul>";

                } elseif ($key === 'holiday') {
                    $html .= "<div style=\"{$labelStyle}\">" . e($c['name']) . "</div>";
                    $html .= "<div style=\"{$textStyle}\"><b>Tanggal:</b> " . e($c['date']) . "</div>";

                } elseif ($key === 'foundation') {
                    $html .= "<div style=\"{$labelStyle}\">" . e($c['name']) . "</div>";
                    $html .= "<div style=\"{$textStyle}\"><b>Tanggal:</b> " . e($c['date']) . "</div>";

                } elseif ($key === 'school_hours') {
                    $jenjangName = e($c['jenjang_name']);
                    $allTimes = $c['times'] ?? [];
                    $totalTimesCount = count($allTimes);

                    $maxVisibleTimes = 3;
                    $visibleTimes = array_slice($allTimes, 0, $maxVisibleTimes);

                    $html .= "<div style=\"{$labelStyle}\">Jam Belajar Mengajar — {$jenjangName}</div>";
                    $html .= "<div style=\"{$textStyle}\"><b>Waktu Beririsan:</b></div>";

                    $html .= "<ul style=\"{$dateListStyle}\">";
                    foreach ($visibleTimes as $time) {
                        $html .= "<li style=\"margin-top:2px;\">" . e($time) . "</li>";
                    }
                    if ($totalTimesCount > $maxVisibleTimes) {
                        $remaining = $totalTimesCount - $maxVisibleTimes;
                        $html .= "<li style=\"margin-top:2px;list-style-type:none;font-weight:600;color:#dc2626;\">... dan {$remaining} tanggal lainnya</li>";
                    }
                    $html .= "</ul>";
                }

                $html .= "</div>";
            }

            $html .= "</div>";
        }

        $html .= "</div>"; // end card
        $html .= "</div>"; // end wrap

        return $html;
    }
}
