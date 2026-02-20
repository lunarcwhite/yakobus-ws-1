<?php

namespace App\Utils\ScheduleConflict;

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
     * @return array{has_conflict: bool, conflicts: array<int, array>}
     */
    public function check(TanggalPelaksanaanKegiatan $event, int $bufferMinutes = 0, ?array $allowedProgramStatuses = null): array
    {
        // Load relasi yang dibutuhkan untuk label & priority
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

        // 1) Expand slot event yang dicek
        $eventSlots = $this->expander->expandEventSlots($event);

        // Hitung min/max tanggal untuk ambil blockers (tetap sederhana tapi tidak ambil semuanya)
        [$minDt, $maxDt] = $this->minMaxFromSlots($eventSlots);

        // 2) Kandidat event lain: priority <= currentPriority + share peserta + exclude pk
        $candidateEvents = $this->queryCandidateEvents($event, $priority, $participantJenjangIds, $allowedProgramStatuses);

        // Eager load untuk label & expander BiWeekly (kalau perlu relasi lain nanti)
        $candidateEvents->loadMissing([
            'programKerja.kategoriOutcome.penjadwalanKategori',
            'sasaranPeserta.jenjang',
        ]);

        $candidateSlots = [];
        foreach ($candidateEvents as $cand) {
            foreach ($this->expander->expandEventSlots($cand) as $slot) {
                // slot event lain bersifat participant-agnostic di Slot, tapi untuk hasil konflik kita perlu tahu
                // irisan peserta (nanti di compare)
                $slot->meta['candidate_event'] = $cand;
                $candidateSlots[] = $slot;
            }
        }

        // 3) Global blockers
        $holidaySlots = $this->holidayProvider->slotsBetween($minDt, $maxDt);
        $foundationSlots = $this->foundationProvider->slotsBetween($minDt, $maxDt);

        // 4) School hours blockers (per jenjang peserta)
        $schoolSlots = $this->schoolHoursProvider->slotsForParticipants($participantJenjangIds, $eventSlots);

        // 5) Compare
        $conflicts = [];

        // 5a) event vs event (cek irisan peserta dulu)
        foreach ($eventSlots as $es) {
            foreach ($candidateSlots as $cs) {
                /** @var \App\Models\TanggalPelaksanaanKegiatan $candEvent */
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

                // Laporkan per jenjang yang irisan (biar jelas peserta mana konflik)
                foreach ($intersect as $jid) {
                    $conflicts[] = $this->makeEventConflictItem($event, $candEvent, $es, $cs, $jid);
                }
            }
        }

        // 5b) event vs holiday/foundation (global)
        foreach ($eventSlots as $es) {
            foreach ($holidaySlots as $hs) {
                if (OverlapEngine::overlaps($es, $hs, $bufferMinutes)) {
                    $conflicts[] = $this->makeGlobalBlockerItem('holiday', $hs, $es, $event);
                }
            }
            foreach ($foundationSlots as $fs) {
                if (OverlapEngine::overlaps($es, $fs, $bufferMinutes)) {
                    $conflicts[] = $this->makeGlobalBlockerItem('foundation', $fs, $es, $event);
                }
            }
        }

        // 5c) event vs school hours (per jenjang)
        foreach ($eventSlots as $es) {
            foreach ($schoolSlots as $ss) {
                if (OverlapEngine::overlaps($es, $ss, $bufferMinutes)) {
                    $conflicts[] = $this->makeSchoolHoursItem($ss, $es, $event);
                }
            }
        }


        // Optional: dedup sederhana (kalau slot expand banyak bisa dobel persis)
        $conflicts = $this->dedup($conflicts);

        return [
            'has_conflict' => count($conflicts) > 0,
            'conflicts' => $conflicts,
        ];
    }

    protected function queryCandidateEvents(
        TanggalPelaksanaanKegiatan $event,
        int $priority,
        array $participantJenjangIds,
        ?array $allowedProgramStatuses = null
    ) {
        // NOTE: Ini versi simple (tanpa filter tanggal). Nanti bisa dioptimasi.
        $statusValues = $this->normalizeStatusValues($allowedProgramStatuses);

        return TanggalPelaksanaanKegiatan::query()
            ->whereKeyNot($event->id)
            ->whereHas('sasaranPeserta', function ($q) use ($participantJenjangIds) {
                $q->whereIn('id_jenjang', $participantJenjangIds);
            })
            ->whereHas('programKerja.kategoriOutcome.penjadwalanKategori', function ($q) use ($priority) {
                $q->where('priority', '<=', $priority);
            })
            ->when($statusValues !== null, function ($q) use ($statusValues) {
                // kalau empty array => abaikan semua event lain
                if (empty($statusValues)) {
                    $q->whereRaw('1=0');
                    return;
                }

                $q->whereHas('programKerja', fn($pq) => $pq->whereIn('status_approval', $statusValues));
            })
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

    protected function makeGlobalBlockerItem(
        string $type,
        Slot $blockerSlot,
        Slot $eventSlot,
        ?TanggalPelaksanaanKegiatan $event = null,
        ?array $payload = null,
    ): array {
        $name = $blockerSlot->meta['name'] ?? '-';
        $labelPrefix = $type === 'holiday' ? '[Hari Libur]' : '[Hari Pondasi]';

        $eventLabel = $event
            ? $this->labelProgramAndEvent($event)
            : (($payload['program_name'] ?? 'Program Kerja') . ' — ' . ($payload['nama_kegiatan'] ?? 'Kegiatan'));

        return [
            'source_type' => $type,
            'source_id' => $blockerSlot->sourceId,
            'participant_jenjang_id' => null,
            'label' => $labelPrefix . ' ' . $name,
            'color' => $type === 'holiday' ? '#dc2626' : '#ea580c',
            'text' => "{$eventLabel} bertabrakan dengan {$labelPrefix} {$name} (" .
                OverlapEngine::fmt($blockerSlot->startAt) . " s/d " . OverlapEngine::fmt($blockerSlot->endAt) .
                ").",
        ];
    }


    protected function makeSchoolHoursItem(
        Slot $schoolSlot,
        Slot $eventSlot,
        ?TanggalPelaksanaanKegiatan $event = null,
        ?array $payload = null,
    ): array {
        $jenjangName = $schoolSlot->meta['jenjang'] ?? ('Jenjang #' . $schoolSlot->participantJenjangId);
        $hari = $schoolSlot->meta['nama_hari'] ?? '-';

        $eventLabel = $event
            ? $this->labelProgramAndEvent($event)
            : (($payload['program_name'] ?? 'Program Kerja') . ' — ' . ($payload['nama_kegiatan'] ?? 'Kegiatan'));

        return [
            'source_type' => 'school_hours',
            'source_id' => $schoolSlot->sourceId,
            'participant_jenjang_id' => $schoolSlot->participantJenjangId,
            'label' => "[Jam Sekolah] {$jenjangName}",
            'color' => '#7c3aed',
            'text' => "{$eventLabel} jatuh di jam sekolah ({$hari}) " .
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

    public function checkDraft(array $payload, ?int $excludeEventId = null, int $bufferMinutes = 0, ?array $allowedProgramStatuses = null): array
    {
        $statusValues = $this->normalizeStatusValues($allowedProgramStatuses);

        $priority = (int) ($payload['priority'] ?? 999999);

        $participantJenjangIds = array_values(array_unique(array_filter(
            $payload['participant_jenjang_ids'] ?? []
        )));

        $eventSlots = $this->expander->expandEventSlotsFromPayload($payload);
        [$minDt, $maxDt] = $this->minMaxFromSlots($eventSlots);

        $candidateEvents = TanggalPelaksanaanKegiatan::query()
            ->when($excludeEventId, fn($q) => $q->whereKeyNot($excludeEventId))
            ->whereHas('sasaranPeserta', fn($q) => $q->whereIn('id_jenjang', $participantJenjangIds))
            ->whereHas('programKerja.kategoriOutcome.penjadwalanKategori', fn($q) => $q->where('priority', '<=', $priority))
            ->when($statusValues !== null, function ($q) use ($statusValues) {
                if (empty($statusValues)) {
                    $q->whereRaw('1=0');
                    return;
                }
                $q->whereHas('programKerja', fn($pq) => $pq->whereIn('status_approval', $statusValues));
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

        $holidaySlots = $this->holidayProvider->slotsBetween($minDt, $maxDt);
        $foundationSlots = $this->foundationProvider->slotsBetween($minDt, $maxDt);
        $schoolSlots = $this->schoolHoursProvider->slotsForParticipants($participantJenjangIds, $eventSlots);

        $conflicts = [];

        // event vs event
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

        // event vs global blockers + school hours
        foreach ($eventSlots as $es) {
            foreach ($holidaySlots as $hs) {
                if (OverlapEngine::overlaps($es, $hs, $bufferMinutes)) {
                    $conflicts[] = $this->makeGlobalBlockerItem('holiday', $hs, $es, null, $payload);
                }
            }
            foreach ($foundationSlots as $fs) {
                if (OverlapEngine::overlaps($es, $fs, $bufferMinutes)) {
                    $conflicts[] = $this->makeGlobalBlockerItem('foundation', $fs, $es, null, $payload);
                }
            }
            foreach ($schoolSlots as $ss) {
                if (OverlapEngine::overlaps($es, $ss, $bufferMinutes)) {
                    $conflicts[] = $this->makeSchoolHoursItem($ss, $es, null, $payload);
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

        $draftKey = $payload['draft_key'] ?? null;
        $draftPrefix = $draftKey ? "[Draft Event] " : "[Draft Event] ";

        return [
            'source_type' => 'event',
            'source_id' => $other->id,
            'participant_jenjang_id' => $participantJenjangId,
            'label' => $draftPrefix . $otherLabel,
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

    protected function normalizeStatusValues(?array $allowedProgramStatuses): ?array
    {
        if ($allowedProgramStatuses === null) {
            return null;
        }

        $values = [];
        foreach ($allowedProgramStatuses as $s) {
            if (is_object($s) && property_exists($s, 'value')) {
                $values[] = (int) $s->value; // enum backed value
            } else {
                $values[] = (int) $s;
            }
        }

        $values = array_values(array_unique(array_filter($values, fn($v) => $v !== null)));
        return $values ?: []; // kalau kosong, berarti "tidak ada blocker status"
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
                'unit', // created_by → organization
                'biWeeklyDatesEvent',
            ])
            ->get();
    }

    protected function makeActivityConflictItem(
        TanggalPelaksanaanKegiatan $mainEvent,
        PenjadwalanAktivitas $otherActivity,
        Slot $mainSlot,
        Slot $otherSlot,
        int $participantJenjangId
    ): array {
        $mainLabel = $this->labelProgramAndEvent($mainEvent);

        $actName = $otherActivity->nama ?? 'Aktivitas';
        $unitName = $otherActivity->unit?->nama_organization ?? null;
        $otherLabel = $unitName ? "{$actName} [{$unitName}]" : $actName;

        return [
            'source_type' => 'activity',
            'source_id' => $otherActivity->id,
            'participant_jenjang_id' => $participantJenjangId,
            'label' => '[Konflik Aktivitas] ' . $otherLabel,
            'color' => '#0f766e', // bebas, atau kamu samakan dengan mapper
            'text' => "Slot {$mainLabel} bertabrakan dengan aktivitas {$otherLabel} (" .
                OverlapEngine::fmt($otherSlot->startAt) . " s/d " . OverlapEngine::fmt($otherSlot->endAt) .
                ").",
        ];
    }
}
