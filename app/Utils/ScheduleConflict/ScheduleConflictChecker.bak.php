<?php

namespace App\Utils\ScheduleConflict;

use App\Enums\StatusApproval;
use App\Models\KategoriOutcome;
use App\Models\PenjadwalanAktivitas;
use App\Models\TanggalPelaksanaanKegiatan;
use Carbon\Carbon;

class ScheduleConflictCheckerBak
{
    public function __construct(
        protected RecurrenceExpander $expander = new RecurrenceExpander(),
        protected HolidayProvider $holidayProvider = new HolidayProvider(),
        protected FoundationProvider $foundationProvider = new FoundationProvider(),
        protected SchoolHoursProvider $schoolHoursProvider = new SchoolHoursProvider(),
    ) {}

    /**
     * Normalize StatusApproval scopes menjadi array<int>.
     *
     * @param  array<int, StatusApproval|int>|null  $allowedProgramStatuses
     * @return int[]
     */
    protected function normalizeStatuses(?array $allowedProgramStatuses): array
    {
        if (empty($allowedProgramStatuses)) {
            return [];
        }

        $out = [];
        foreach ($allowedProgramStatuses as $s) {
            if ($s instanceof StatusApproval) {
                $out[] = $s->value;
            } elseif (is_numeric($s)) {
                $out[] = (int) $s;
            }
        }

        return array_values(array_unique(array_filter($out, fn($x) => is_int($x))));
    }

    /**
     * @return array{has_conflict: bool, conflicts: array<int, array>}
     *
     * @param  array<int, StatusApproval|int>  $allowedProgramStatuses
     */
    public function check(
        TanggalPelaksanaanKegiatan $event,
        int $bufferMinutes = 0,
        array $allowedProgramStatuses = []
    ): array {
        $event->loadMissing([
            'programKerja.kategoriOutcome.penjadwalanKategori',
            'sasaranPeserta.jenjang',
        ]);

        $priority = (int) ($event->programKerja?->kategoriOutcome?->penjadwalanKategori?->priority ?? 999999);

        $participantJenjangIds = $event->sasaranPeserta
            ->pluck('id_jenjang')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $eventSlots = $this->expander->expandEventSlots($event);
        [$minDt, $maxDt] = $this->minMaxFromSlots($eventSlots);

        $statusScopes = $this->normalizeStatuses($allowedProgramStatuses);

        // Kandidat: event lain
        // $candidateEvents = $this->queryCandidateEvents(
        //     event: $event,
        //     priority: $priority,
        //     participantJenjangIds: $participantJenjangIds,
        //     allowedProgramStatuses: $statusScopes
        // );

        $candidateEvents = $this->queryCandidateEvents(
            event: $event,
            priority: $priority,
            participantJenjangIds: $participantJenjangIds,
            allowedProgramStatuses: $statusScopes,
            minDt: $minDt,
            maxDt: $maxDt
        );

        $candidateEvents->loadMissing([
            'programKerja.kategoriOutcome.penjadwalanKategori',
            'sasaranPeserta.jenjang',
        ]);

        $candidateSlots = [];
        foreach ($candidateEvents as $cand) {
            foreach ($this->expander->expandEventSlots($cand) as $slot) {
                $slot->meta['candidate_event'] = $cand;
                $candidateSlots[] = $slot;
            }
        }

        // Kandidat: aktivitas
        $candidateActivities = $this->queryCandidateActivities(
            excludeActivityId: null,
            priority: $priority,
            participantJenjangIds: $participantJenjangIds
        );

        $candidateActivities->loadMissing([
            'kategori_relation',
            'sasaranPesertaEvent.jenjang',
        ]);

        $activitySlots = [];
        foreach ($candidateActivities as $act) {
            foreach ($this->expander->expandActivitySlots($act) as $slot) {
                $slot->meta['candidate_activity'] = $act;
                $activitySlots[] = $slot;
            }
        }

        // Global blockers
        $holidaySlots = $this->holidayProvider->slotsBetween($minDt, $maxDt);
        $foundationSlots = $this->foundationProvider->slotsBetween($minDt, $maxDt);

        // School hours (per jenjang peserta)
        $schoolSlots = $this->schoolHoursProvider->slotsForParticipants($participantJenjangIds, $eventSlots);

        $conflicts = [];
        $mainLabel = $this->labelProgramAndEvent($event);

        // (1) event vs event
        foreach ($eventSlots as $es) {
            foreach ($candidateSlots as $cs) {
                /** @var TanggalPelaksanaanKegiatan $candEvent */
                $candEvent = $cs->meta['candidate_event'];

                $candJenjangIds = $candEvent->sasaranPeserta
                    ->pluck('id_jenjang')->filter()->unique()->values()->all();

                $intersect = array_values(array_intersect($participantJenjangIds, $candJenjangIds));
                if (empty($intersect)) {
                    continue;
                }

                if (!OverlapEngine::overlaps($es, $cs, $bufferMinutes)) {
                    continue;
                }

                foreach ($intersect as $jid) {
                    $conflicts[] = $this->makeEventConflictItem($event, $candEvent, $es, $cs, (int) $jid);
                }
            }
        }

        // (2) event vs aktivitas
        foreach ($eventSlots as $es) {
            foreach ($activitySlots as $as) {
                /** @var PenjadwalanAktivitas $candAct */
                $candAct = $as->meta['candidate_activity'];

                $candJenjangIds = $candAct->sasaranPesertaEvent
                    ->pluck('id_jenjang')->filter()->unique()->values()->all();

                $intersect = array_values(array_intersect($participantJenjangIds, $candJenjangIds));
                if (empty($intersect)) {
                    continue;
                }

                if (!OverlapEngine::overlaps($es, $as, $bufferMinutes)) {
                    continue;
                }

                foreach ($intersect as $jid) {
                    $conflicts[] = $this->makeActivityConflictItem($event, $candAct, $es, $as, (int) $jid);
                }
            }
        }

        // (3) event vs holiday/foundation (global) — tampilkan event mana yang bentrok
        foreach ($eventSlots as $es) {
            foreach ($holidaySlots as $hs) {
                if (OverlapEngine::overlaps($es, $hs, $bufferMinutes)) {
                    $conflicts[] = $this->makeGlobalBlockerItem('holiday', $hs, $es, $mainLabel);
                }
            }
            foreach ($foundationSlots as $fs) {
                if (OverlapEngine::overlaps($es, $fs, $bufferMinutes)) {
                    $conflicts[] = $this->makeGlobalBlockerItem('foundation', $fs, $es, $mainLabel);
                }
            }
        }

        // (4) event vs school hours — tampilkan event mana yang bentrok
        foreach ($eventSlots as $es) {
            foreach ($schoolSlots as $ss) {
                if (OverlapEngine::overlaps($es, $ss, $bufferMinutes)) {
                    $conflicts[] = $this->makeSchoolHoursItem($ss, $es, $mainLabel);
                }
            }
        }

        $conflicts = $this->dedup($conflicts);

        return [
            'has_conflict' => count($conflicts) > 0,
            'conflicts' => $conflicts,
        ];
    }

    /**
     * Check konflik untuk Aktivitas:
     * - aktivitas vs aktivitas
     * - aktivitas vs proker-event (TanggalPelaksanaanKegiatan)
     * - global blockers + school hours
     *
     * @return array{has_conflict: bool, conflicts: array<int, array>}
     *
     * @param  array<int, StatusApproval|int>  $allowedProgramStatuses
     */
    public function checkActivity(
        PenjadwalanAktivitas $activity,
        int $bufferMinutes = 0,
        array $allowedProgramStatuses = []
    ): array {
        $activity->loadMissing([
            'kategori_relation',
            'unit',
            'sasaranPesertaEvent.jenjang',
            'biWeeklyDatesEvent',
        ]);

        $priority = (int) ($activity->kategori_relation?->priority ?? 999999);

        $participantJenjangIds = $activity->sasaranPesertaEvent
            ->pluck('id_jenjang')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $mainSlots = $this->expander->expandActivitySlots($activity);
        [$minDt, $maxDt] = $this->minMaxFromSlots($mainSlots);

        $statusScopes = $this->normalizeStatuses($allowedProgramStatuses);

        // Kandidat proker-event
        $candidateEvents = TanggalPelaksanaanKegiatan::query()
            ->whereHas('sasaranPeserta', fn($q) => $q->whereIn('id_jenjang', $participantJenjangIds))
            ->whereHas('programKerja.kategoriOutcome.penjadwalanKategori', fn($q) => $q->where('priority', '<=', $priority))
            ->when(!empty($statusScopes), function ($q) use ($statusScopes) {
                $q->whereHas('programKerja', fn($qq) => $qq->whereIn('status_approval', $statusScopes));
            })
            ->get();

        $candidateEvents->loadMissing([
            'programKerja.kategoriOutcome.penjadwalanKategori',
            'sasaranPeserta.jenjang',
        ]);

        $candidateEventSlots = [];
        foreach ($candidateEvents as $cand) {
            foreach ($this->expander->expandEventSlots($cand) as $slot) {
                $slot->meta['candidate_event'] = $cand;
                $candidateEventSlots[] = $slot;
            }
        }

        // Kandidat aktivitas lain
        $candidateActivities = $this->queryCandidateActivities(
            excludeActivityId: $activity->id,
            priority: $priority,
            participantJenjangIds: $participantJenjangIds
        );

        $candidateActivitySlots = [];
        foreach ($candidateActivities as $candAct) {
            foreach ($this->expander->expandActivitySlots($candAct) as $slot) {
                $slot->meta['candidate_activity'] = $candAct;
                $candidateActivitySlots[] = $slot;
            }
        }

        // Global blockers
        $holidaySlots = $this->holidayProvider->slotsBetween($minDt, $maxDt);
        $foundationSlots = $this->foundationProvider->slotsBetween($minDt, $maxDt);

        // School hours
        $schoolSlots = $this->schoolHoursProvider->slotsForParticipants($participantJenjangIds, $mainSlots);

        $conflicts = [];
        $mainLabel = $this->labelActivity($activity);

        // (1) aktivitas vs proker-event
        foreach ($mainSlots as $ms) {
            foreach ($candidateEventSlots as $es) {
                /** @var TanggalPelaksanaanKegiatan $candEvent */
                $candEvent = $es->meta['candidate_event'];

                $candJenjangIds = $candEvent->sasaranPeserta
                    ->pluck('id_jenjang')->filter()->unique()->values()->all();

                $intersect = array_values(array_intersect($participantJenjangIds, $candJenjangIds));
                if (empty($intersect)) continue;

                if (!OverlapEngine::overlaps($ms, $es, $bufferMinutes)) continue;

                foreach ($intersect as $jid) {
                    $conflicts[] = $this->makeEventConflictItemFromActivity($activity, $candEvent, $es, (int) $jid);
                }
            }
        }

        // (2) aktivitas vs aktivitas
        foreach ($mainSlots as $ms) {
            foreach ($candidateActivitySlots as $as) {
                /** @var PenjadwalanAktivitas $candAct */
                $candAct = $as->meta['candidate_activity'];

                $candJenjangIds = $candAct->sasaranPesertaEvent
                    ->pluck('id_jenjang')->filter()->unique()->values()->all();

                $intersect = array_values(array_intersect($participantJenjangIds, $candJenjangIds));
                if (empty($intersect)) continue;

                if (!OverlapEngine::overlaps($ms, $as, $bufferMinutes)) continue;

                foreach ($intersect as $jid) {
                    $conflicts[] = $this->makeActivityConflictItemFromActivity($activity, $candAct, $as, (int) $jid);
                }
            }
        }

        // (3) aktivitas vs global blockers (tampilkan aktivitas mana)
        foreach ($mainSlots as $ms) {
            foreach ($holidaySlots as $hs) {
                if (OverlapEngine::overlaps($ms, $hs, $bufferMinutes)) {
                    $conflicts[] = $this->makeGlobalBlockerItem('holiday', $hs, $ms, $mainLabel);
                }
            }
            foreach ($foundationSlots as $fs) {
                if (OverlapEngine::overlaps($ms, $fs, $bufferMinutes)) {
                    $conflicts[] = $this->makeGlobalBlockerItem('foundation', $fs, $ms, $mainLabel);
                }
            }
        }

        // (4) aktivitas vs school hours (tampilkan aktivitas mana)
        foreach ($mainSlots as $ms) {
            foreach ($schoolSlots as $ss) {
                if (OverlapEngine::overlaps($ms, $ss, $bufferMinutes)) {
                    $conflicts[] = $this->makeSchoolHoursItem($ss, $ms, $mainLabel);
                }
            }
        }

        $conflicts = $this->dedup($conflicts);

        return [
            'has_conflict' => count($conflicts) > 0,
            'conflicts' => $conflicts,
        ];
    }

    // protected function queryCandidateEvents(
    //     TanggalPelaksanaanKegiatan $event,
    //     int $priority,
    //     array $participantJenjangIds,
    //     array $allowedProgramStatuses = []
    // ) {
    //     return TanggalPelaksanaanKegiatan::query()
    //         ->whereKeyNot($event->id)
    //         ->whereHas('sasaranPeserta', function ($q) use ($participantJenjangIds) {
    //             $q->whereIn('id_jenjang', $participantJenjangIds);
    //         })
    //         ->whereHas('programKerja.kategoriOutcome.penjadwalanKategori', function ($q) use ($priority) {
    //             $q->where('priority', '<=', $priority);
    //         })
    //         ->when(!empty($allowedProgramStatuses), function ($q) use ($allowedProgramStatuses) {
    //             $q->whereHas('programKerja', fn($qq) => $qq->whereIn('status_approval', $allowedProgramStatuses));
    //         })
    //         ->get();
    // }

    // protected function queryCandidateEvents(
    //     TanggalPelaksanaanKegiatan $event,
    //     int $priority,
    //     array $participantJenjangIds,
    //     array $allowedProgramStatuses = []
    // ) {
    //     $program = $event->programKerja;
    //     $isHR = str_contains(strtolower($program?->organization?->nama_organization ?? ''), 'hr');

    //     return TanggalPelaksanaanKegiatan::query()
    //         ->whereKeyNot($event->id)

    //         ->whereHas('sasaranPeserta', function ($q) use ($participantJenjangIds) {
    //             $q->whereIn('id_jenjang', $participantJenjangIds);
    //         })

    //         ->whereHas('programKerja.kategoriOutcome.penjadwalanKategori', function ($q) use ($priority) {
    //             $q->where('priority', '<=', $priority);
    //         })

    //         ->when(!empty($allowedProgramStatuses), function ($q) use ($allowedProgramStatuses) {
    //             $q->whereHas('programKerja', fn($qq) => $qq->whereIn('status_approval', $allowedProgramStatuses));
    //         })

    //         // 🔹 FILTER KHUSUS HR
    //         ->when($isHR, function ($q) use ($program) {
    //             $q->whereHas('programKerja', function ($qq) use ($program) {
    //                 $qq->where('id_organization', $program->id_organization)
    //                     ->whereHas('prokerPengembanganPembinaanHR');
    //             });
    //         })

    //         ->get();
    // }

    protected function queryCandidateEvents(
        TanggalPelaksanaanKegiatan $event,
        int $priority,
        array $participantJenjangIds,
        array $allowedProgramStatuses = [],
        ?Carbon $minDt = null,
        ?Carbon $maxDt = null
    ) {
        $program = $event->programKerja;
        $isHR = str_contains(strtolower($program?->organization?->nama_organization ?? ''), 'hr');

        return TanggalPelaksanaanKegiatan::query()
            ->whereKeyNot($event->id)

            ->whereHas('sasaranPeserta', function ($q) use ($participantJenjangIds) {
                $q->whereIn('id_jenjang', $participantJenjangIds);
            })

            ->whereHas('programKerja.kategoriOutcome.penjadwalanKategori', function ($q) use ($priority) {
                $q->where('priority', '<=', $priority);
            })

            ->when(!empty($allowedProgramStatuses), function ($q) use ($allowedProgramStatuses) {
                $q->whereHas(
                    'programKerja',
                    fn($qq) =>
                    $qq->whereIn('status_approval', $allowedProgramStatuses)
                );
            })

            // 🔹 Filter waktu (OPTIMASI BESAR)
            ->when($minDt && $maxDt, function ($q) use ($minDt, $maxDt) {
                $q->where(function ($qq) use ($minDt, $maxDt) {
                    $qq->whereBetween('tanggal_mulai_kegiatan', [$minDt, $maxDt])
                        ->orWhereBetween('tanggal_selesai_kegiatan', [$minDt, $maxDt])
                        ->orWhere(function ($q2) use ($minDt, $maxDt) {
                            $q2->where('tanggal_mulai_kegiatan', '<=', $minDt)
                                ->where('tanggal_selesai_kegiatan', '>=', $maxDt);
                        });
                });
            })

            // 🔹 Filter HR khusus
            ->when($isHR, function ($q) use ($program) {
                $q->whereHas('programKerja', function ($qq) use ($program) {
                    $qq->where('id_organization', $program->id_organization)
                        ->whereHas('prokerPengembanganPembinaanHR');
                });
            })

            ->with([
                'programKerja.kategoriOutcome.penjadwalanKategori',
                'sasaranPeserta.jenjang',
            ])
            ->get();
    }

    protected function queryCandidateActivities(
        ?int $excludeActivityId,
        int $priority,
        array $participantJenjangIds
    ) {
        return PenjadwalanAktivitas::query()
            ->when($excludeActivityId, fn($q) => $q->whereKeyNot($excludeActivityId))
            ->whereHas('sasaranPesertaEvent', fn($q) => $q->whereIn('id_jenjang', $participantJenjangIds))
            ->whereHas('kategori_relation', fn($q) => $q->where('priority', '<=', $priority))
            ->with([
                'kategori_relation',
                'sasaranPesertaEvent.jenjang',
                'unit',
                'biWeeklyDatesEvent',
            ])
            ->get();
    }

    protected function makeEventConflictItem(
        TanggalPelaksanaanKegiatan $main,
        TanggalPelaksanaanKegiatan $other,
        Slot $mainSlot,
        Slot $otherSlot,
        int $participantJenjangId
    ): array {
        $mainLabel = $this->labelProgramAndEvent($main);
        $otherLabel = $this->labelProgramAndEvent($other);

        return [
            'source_type' => 'event',
            'source_id' => $other->id,
            'participant_jenjang_id' => $participantJenjangId,
            'label' => '[Konflik Event] ' . $otherLabel,
            'color' => '#1d4ed8',
            'text' => "Slot {$mainLabel} bertabrakan dengan {$otherLabel} (" .
                OverlapEngine::fmt($otherSlot->startAt) . " s/d " . OverlapEngine::fmt($otherSlot->endAt) .
                ").",
        ];
    }

    protected function makeActivityConflictItem(
        TanggalPelaksanaanKegiatan $mainEvent,
        PenjadwalanAktivitas $otherActivity,
        Slot $mainSlot,
        Slot $otherSlot,
        int $participantJenjangId
    ): array {
        $mainLabel = $this->labelProgramAndEvent($mainEvent);
        $otherLabel = $this->labelActivity($otherActivity);

        return [
            'source_type' => 'activity',
            'source_id' => $otherActivity->id,
            'participant_jenjang_id' => $participantJenjangId,
            'label' => '[Konflik Aktivitas] ' . $otherLabel,
            'color' => '#0f766e',
            'text' => "Slot {$mainLabel} bertabrakan dengan aktivitas {$otherLabel} (" .
                OverlapEngine::fmt($otherSlot->startAt) . " s/d " . OverlapEngine::fmt($otherSlot->endAt) .
                ").",
        ];
    }

    protected function makeEventConflictItemFromActivity(
        PenjadwalanAktivitas $mainActivity,
        TanggalPelaksanaanKegiatan $otherEvent,
        Slot $otherSlot,
        int $participantJenjangId
    ): array {
        $mainLabel = $this->labelActivity($mainActivity);
        $otherLabel = $this->labelProgramAndEvent($otherEvent);

        return [
            'source_type' => 'event',
            'source_id' => $otherEvent->id,
            'participant_jenjang_id' => $participantJenjangId,
            'label' => '[Konflik Event] ' . $otherLabel,
            'color' => '#1d4ed8',
            'text' => "{$mainLabel} bertabrakan dengan {$otherLabel} (" .
                OverlapEngine::fmt($otherSlot->startAt) . " s/d " . OverlapEngine::fmt($otherSlot->endAt) .
                ").",
        ];
    }

    protected function makeActivityConflictItemFromActivity(
        PenjadwalanAktivitas $mainActivity,
        PenjadwalanAktivitas $otherActivity,
        Slot $otherSlot,
        int $participantJenjangId
    ): array {
        $mainLabel = $this->labelActivity($mainActivity);
        $otherLabel = $this->labelActivity($otherActivity);

        return [
            'source_type' => 'activity',
            'source_id' => $otherActivity->id,
            'participant_jenjang_id' => $participantJenjangId,
            'label' => '[Konflik Aktivitas] ' . $otherLabel,
            'color' => '#0f766e',
            'text' => "{$mainLabel} bertabrakan dengan aktivitas {$otherLabel} (" .
                OverlapEngine::fmt($otherSlot->startAt) . " s/d " . OverlapEngine::fmt($otherSlot->endAt) .
                ").",
        ];
    }

    /**
     * Global blocker item (holiday/foundation) — sekarang menampilkan main label (event/aktivitas).
     */
    protected function makeGlobalBlockerItem(string $type, Slot $blockerSlot, Slot $eventSlot, ?string $mainLabel = null): array
    {
        $name = $blockerSlot->meta['name'] ?? '-';
        $labelPrefix = $type === 'holiday' ? '[Hari Libur]' : '[Hari Pondasi]';

        $who = $mainLabel ? "{$mainLabel} " : 'Event ';

        return [
            'source_type' => $type,
            'source_id' => $blockerSlot->sourceId,
            'participant_jenjang_id' => null,
            'label' => $labelPrefix . ' ' . $name,
            'color' => $type === 'holiday' ? '#dc2626' : '#ea580c',
            'text' => "{$who}bertabrakan dengan {$labelPrefix} {$name} (" .
                OverlapEngine::fmt($blockerSlot->startAt) . " s/d " . OverlapEngine::fmt($blockerSlot->endAt) .
                ").",
        ];
    }

    /**
     * School hours item — sekarang menampilkan main label (event/aktivitas).
     */
    protected function makeSchoolHoursItem(Slot $schoolSlot, Slot $eventSlot, ?string $mainLabel = null): array
    {
        $jenjangName = $schoolSlot->meta['jenjang'] ?? ('Jenjang #' . $schoolSlot->participantJenjangId);
        $hari = $schoolSlot->meta['nama_hari'] ?? '-';

        $who = $mainLabel ? "{$mainLabel} " : 'Event ';

        return [
            'source_type' => 'school_hours',
            'source_id' => $schoolSlot->sourceId,
            'participant_jenjang_id' => $schoolSlot->participantJenjangId,
            'label' => "[Jam Sekolah] {$jenjangName}",
            'color' => '#7c3aed',
            'text' => "{$who}jatuh di jam sekolah ({$hari}) " .
                OverlapEngine::fmt($schoolSlot->startAt) . " s/d " . OverlapEngine::fmt($schoolSlot->endAt) .
                ".",
        ];
    }

    protected function labelProgramAndEvent(TanggalPelaksanaanKegiatan $event): string
    {
        $programName = $event->programKerja?->nama_program_kerja
            ?? $event->programKerja?->nama
            ?? 'Program Kerja';

        $namaKegiatan = $event->nama_kegiatan ?? 'Kegiatan';

        return "{$programName} — {$namaKegiatan}";
    }

    protected function labelActivity(PenjadwalanAktivitas $activity): string
    {
        $actName = $activity->nama ?? 'Aktivitas';
        $unitName = $activity->unit?->nama_organization ?? null;

        return $unitName ? "{$actName} [{$unitName}]" : $actName;
    }

    /**
     * @param Slot[] $slots
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function minMaxFromSlots(array $slots): array
    {
        $min = null;
        $max = null;

        foreach ($slots as $s) {
            $min = $min ? ($s->startAt->lt($min) ? $s->startAt : $min) : $s->startAt->copy();
            $max = $max ? ($s->endAt->gt($max) ? $s->endAt : $max) : $s->endAt->copy();
        }

        return [$min ?? now(), $max ?? now()];
    }

    protected function dedup(array $conflicts): array
    {
        $seen = [];
        $out = [];

        foreach ($conflicts as $c) {
            $key = implode('|', [
                $c['source_type'] ?? '',
                $c['source_id'] ?? '',
                $c['participant_jenjang_id'] ?? '',
                $c['label'] ?? '',
                $c['text'] ?? '',
            ]);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $out[] = $c;
        }

        return $out;
    }

    /**
     * Draft checker (tetap ada) — aku tambahkan status scopes + kandidat aktivitas biar create proker juga lengkap.
     *
     * @param  array<int, StatusApproval|int>  $allowedProgramStatuses
     */
    public function checkDraft(
        array $payload,
        ?int $excludeEventId = null,
        int $bufferMinutes = 0,
        array $allowedProgramStatuses = [],
        ?int $excludeActivityId = null,
    ): array {
        $priority = (int) ($payload['priority'] ?? 999999);

        $participantJenjangIds = array_values(array_unique(array_filter(
            $payload['participant_jenjang_ids'] ?? []
        )));

        $eventSlots = $this->expander->expandEventSlotsFromPayload($payload);
        [$minDt, $maxDt] = $this->minMaxFromSlots($eventSlots);

        $statusScopes = $this->normalizeStatuses($allowedProgramStatuses);

        $candidateEvents = TanggalPelaksanaanKegiatan::query()
            ->when($excludeEventId, fn($q) => $q->whereKeyNot($excludeEventId))
            ->whereHas('sasaranPeserta', fn($q) => $q->whereIn('id_jenjang', $participantJenjangIds))
            ->whereHas('programKerja.kategoriOutcome.penjadwalanKategori', fn($q) => $q->where('priority', '<=', $priority))
            ->when(!empty($statusScopes), function ($q) use ($statusScopes) {
                $q->whereHas('programKerja', fn($qq) => $qq->whereIn('status_approval', $statusScopes));
            })
            ->get();

        $candidateEvents->loadMissing([
            'programKerja.kategoriOutcome.penjadwalanKategori',
            'sasaranPeserta.jenjang',
        ]);

        $candidateSlots = [];
        foreach ($candidateEvents as $cand) {
            foreach ($this->expander->expandEventSlots($cand) as $slot) {
                $slot->meta['candidate_event'] = $cand;
                $candidateSlots[] = $slot;
            }
        }

        // ✅ kandidat aktivitas (draft proker juga cek aktivitas)
        $candidateActivities = $this->queryCandidateActivities(
            excludeActivityId: $excludeActivityId,
            priority: $priority,
            participantJenjangIds: $participantJenjangIds
        );

        $activitySlots = [];
        foreach ($candidateActivities as $act) {
            foreach ($this->expander->expandActivitySlots($act) as $slot) {
                $slot->meta['candidate_activity'] = $act;
                $activitySlots[] = $slot;
            }
        }

        $holidaySlots = $this->holidayProvider->slotsBetween($minDt, $maxDt);
        $foundationSlots = $this->foundationProvider->slotsBetween($minDt, $maxDt);
        $schoolSlots = $this->schoolHoursProvider->slotsForParticipants($participantJenjangIds, $eventSlots);

        $conflicts = [];
        $mainLabel = ($payload['program_name'] ?? 'Program Kerja') . ' — ' . ($payload['nama_kegiatan'] ?? 'Kegiatan');

        // draft vs event
        foreach ($eventSlots as $es) {
            foreach ($candidateSlots as $cs) {
                /** @var TanggalPelaksanaanKegiatan $candEvent */
                $candEvent = $cs->meta['candidate_event'];

                $candJenjangIds = $candEvent->sasaranPeserta
                    ->pluck('id_jenjang')->filter()->unique()->values()->all();

                $intersect = array_values(array_intersect($participantJenjangIds, $candJenjangIds));
                if (empty($intersect)) continue;

                if (!OverlapEngine::overlaps($es, $cs, $bufferMinutes)) continue;

                foreach ($intersect as $jid) {
                    $conflicts[] = $this->makeEventConflictItemFromDraft($payload, $candEvent, $cs, (int) $jid);
                }
            }
        }

        // draft vs aktivitas
        foreach ($eventSlots as $es) {
            foreach ($activitySlots as $as) {
                /** @var PenjadwalanAktivitas $candAct */
                $candAct = $as->meta['candidate_activity'];

                $candJenjangIds = $candAct->sasaranPesertaEvent
                    ->pluck('id_jenjang')->filter()->unique()->values()->all();

                $intersect = array_values(array_intersect($participantJenjangIds, $candJenjangIds));
                if (empty($intersect)) continue;

                if (!OverlapEngine::overlaps($es, $as, $bufferMinutes)) continue;

                foreach ($intersect as $jid) {
                    // reuse item yg jelas menyebut mainLabel
                    $conflicts[] = [
                        'source_type' => 'activity',
                        'source_id' => $candAct->id,
                        'participant_jenjang_id' => (int) $jid,
                        'label' => '[Konflik Aktivitas] ' . $this->labelActivity($candAct),
                        'color' => '#0f766e',
                        'text' => "{$mainLabel} bertabrakan dengan aktivitas " . $this->labelActivity($candAct) . " (" .
                            OverlapEngine::fmt($as->startAt) . " s/d " . OverlapEngine::fmt($as->endAt) . ").",
                    ];
                }
            }
        }

        // blockers + school hours (tampilkan mainLabel)
        foreach ($eventSlots as $es) {
            foreach ($holidaySlots as $hs) {
                if (OverlapEngine::overlaps($es, $hs, $bufferMinutes)) {
                    $conflicts[] = $this->makeGlobalBlockerItem('holiday', $hs, $es, $mainLabel);
                }
            }
            foreach ($foundationSlots as $fs) {
                if (OverlapEngine::overlaps($es, $fs, $bufferMinutes)) {
                    $conflicts[] = $this->makeGlobalBlockerItem('foundation', $fs, $es, $mainLabel);
                }
            }
            foreach ($schoolSlots as $ss) {
                if (OverlapEngine::overlaps($es, $ss, $bufferMinutes)) {
                    $conflicts[] = $this->makeSchoolHoursItem($ss, $es, $mainLabel);
                }
            }
        }

        $conflicts = $this->dedup($conflicts);

        return [
            'has_conflict' => count($conflicts) > 0,
            'conflicts' => $conflicts,
        ];
    }

    protected function makeEventConflictItemFromDraft(array $payload, TanggalPelaksanaanKegiatan $other, Slot $otherSlot, int $participantJenjangId): array
    {
        $mainLabel = ($payload['program_name'] ?? 'Program Kerja') . ' — ' . ($payload['nama_kegiatan'] ?? 'Kegiatan');
        $otherLabel = $this->labelProgramAndEvent($other);

        return [
            'source_type' => 'event',
            'source_id' => $other->id,
            'participant_jenjang_id' => $participantJenjangId,
            'label' => '[Konflik Event] ' . $otherLabel,
            'color' => '#1d4ed8',
            'text' => "{$mainLabel} bertabrakan dengan {$otherLabel} (" .
                OverlapEngine::fmt($otherSlot->startAt) . " s/d " . OverlapEngine::fmt($otherSlot->endAt) .
                ").",
        ];
    }

    /**
     * Helper untuk ambil priority dari id_kategori_outcome (draft ProgramKerja).
     */
    public function resolvePriorityFromKategoriOutcomeId(int $kategoriOutcomeId): int
    {
        if ($kategoriOutcomeId <= 0) return 999999;

        $ko = KategoriOutcome::query()
            ->with('penjadwalanKategori')
            ->find($kategoriOutcomeId);

        return (int) ($ko?->penjadwalanKategori?->priority ?? 999999);
    }
}
