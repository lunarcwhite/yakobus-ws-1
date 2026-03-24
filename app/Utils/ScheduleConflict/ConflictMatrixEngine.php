<?php

namespace App\Utils\ScheduleConflict;

use App\Enums\StatusApproval;
use App\Models\TanggalPelaksanaanKegiatan;

class ConflictMatrixEngine
{
    public function __construct(
        protected RecurrenceExpander $expander = new RecurrenceExpander(),
    ) {}

    public $eventQueryModifier = null;

    public function buildMatrix($units, ?array $allowedStatuses = null)
    {
        if ($allowedStatuses === null) {
            $allowedStatuses = StatusApproval::allStatus();
        }

        /**
         * 1️⃣ Ambil semua event
         */
        $query = TanggalPelaksanaanKegiatan::query();

        if ($this->eventQueryModifier) {
            ($this->eventQueryModifier)($query);
        }

        $events = $query
            ->whereHas('programKerja', function ($q) use ($allowedStatuses) {
                $q->whereIn(
                    'status_approval',
                    array_map(fn($s) => $s->value ?? $s, $allowedStatuses)
                );
            })
            ->whereHas('sasaranPeserta', function ($q) {
                $q->whereNotNull(
                    'id_jenjang'
                );
            })
            ->with([
                'programKerja.organization',
                'sasaranPeserta'
            ])
            ->whereNotNull('tanggal_mulai_kegiatan')
            ->get();

        /**
         * 2️⃣ Expand slot
         */
        $slots = [];

        foreach ($events as $event) {

            $program = $event->programKerja;
            $orgId = $program?->id_organization;

            if (!$orgId) {
                continue;
            }

            $jenjangIds = $event->sasaranPeserta
                ->pluck('id_jenjang')
                ->filter()
                ->unique()
                ->mapWithKeys(fn($id) => [$id => true])
                ->all();

            foreach ($this->expander->expandEventSlots($event) as $slot) {

                $slot->meta = [
                    'organization_id' => $orgId,
                    'jenjang_ids' => $jenjangIds
                ];

                $slots[] = $slot;
            }
        }

        /**
         * 3️⃣ Sort slot
         */
        usort($slots, fn($a, $b) => $a->startAt <=> $b->startAt);

        /**
         * 4️⃣ Init matrix
         */
        $matrix = [];

        foreach ($units as $unitA) {
            foreach ($units as $unitB) {

                if ($unitA->id === $unitB->id) {
                    $matrix[$unitA->id][$unitB->id] = 'diagonal';
                } else {
                    $matrix[$unitA->id][$unitB->id] = 0;
                }
            }
        }

        /**
         * 5️⃣ Sweep line
         */
        $activeSlots = [];

        foreach ($slots as $slot) {

            $start = $slot->startAt;

            while (!empty($activeSlots) && $activeSlots[0]->endAt <= $start) {
                array_shift($activeSlots);
            }

            $orgA = $slot->meta['organization_id'];
            $jenjangA = $slot->meta['jenjang_ids'];

            foreach ($activeSlots as $active) {

                $orgB = $active->meta['organization_id'];

                if ($orgA === $orgB) {
                    continue;
                }

                $jenjangB = $active->meta['jenjang_ids'];

                if (!empty($jenjangA) && !empty($jenjangB)) {

                    $match = false;

                    foreach ($jenjangA as $id => $_) {
                        if (isset($jenjangB[$id])) {
                            $match = true;
                            break;
                        }
                    }

                    if (!$match) {
                        continue;
                    }
                }

                if (!OverlapEngine::overlaps($slot, $active, 0)) {
                    continue;
                }

                $matrix[$orgA][$orgB]++;
                $matrix[$orgB][$orgA]++;
            }

            $activeSlots[] = $slot;
        }

        return $matrix;
    }

    public function buildConflictsBetween($unitA, $unitB, ?array $allowedStatuses = null)
    {
        // 1️⃣ Samakan filter status dengan buildMatrix
        if ($allowedStatuses === null) {
            $allowedStatuses = StatusApproval::allStatus();
        }

        $query = TanggalPelaksanaanKegiatan::query();

        if ($this->eventQueryModifier) {
            ($this->eventQueryModifier)($query);
        }

        $events = $query
            ->whereHas('programKerja', function ($q) use ($allowedStatuses) {
                $q->whereIn(
                    'status_approval',
                    array_map(fn($s) => $s->value ?? $s, $allowedStatuses)
                );
            })
            ->whereHas('sasaranPeserta', function ($q) {
                $q->whereNotNull(
                    'id_jenjang'
                );
            })
            ->with([
                'programKerja',
                'programKerja.organization',
                'sasaranPeserta.jenjang'
            ])
            ->whereNotNull('tanggal_mulai_kegiatan')
            ->get();

        $slots = [];

        foreach ($events as $event) {

            $orgId = $event->programKerja?->id_organization;

            if (!$orgId) {
                continue;
            }

            // OPTIMASI: Abaikan event yang bukan milik Unit A atau Unit B
            if ($orgId != $unitA && $orgId != $unitB) {
                continue;
            }

            // Siapkan jenjang_ids untuk pengecekan irisan (sama seperti buildMatrix)
            $jenjangIds = $event->sasaranPeserta
                ->pluck('id_jenjang')
                ->filter()
                ->unique()
                ->mapWithKeys(fn($id) => [$id => true])
                ->all();

            // Siapkan string nama jenjang untuk ditampilkan di tabel/UI
            $jenjangNames = $event->sasaranPeserta
                ->pluck('jenjang.jenjang')
                ->filter()
                ->unique()
                ->implode(', ');

            foreach ($this->expander->expandEventSlots($event) as $slot) {

                $slot->meta = [
                    'org_id' => $orgId,
                    'id_program_kerja' => $event->programKerja->id,
                    'event_name' => $event->nama_kegiatan,
                    'unit_name' => $event->programKerja?->organization?->nama_organization,
                    'jenjang_ids' => $jenjangIds,      // Untuk logic backend
                    'jenjang_names' => $jenjangNames   // Untuk tampilan frontend
                ];

                $slots[] = $slot;
            }
        }

        usort($slots, fn($a, $b) => $a->startAt <=> $b->startAt);

        $active = [];
        $rows = [];

        foreach ($slots as $slot) {

            $start = $slot->startAt;

            while (!empty($active) && $active[0]->endAt <= $start) {
                array_shift($active);
            }

            $orgA = $slot->meta['org_id'];
            $jenjangA = $slot->meta['jenjang_ids'];

            foreach ($active as $a) {

                $orgB = $a->meta['org_id'];

                if (!(
                    ($orgA == $unitA && $orgB == $unitB) ||
                    ($orgA == $unitB && $orgB == $unitA)
                )) {
                    continue;
                }

                $jenjangB = $a->meta['jenjang_ids'];

                // 2️⃣ Cek irisan jenjang peserta persis seperti di buildMatrix
                if (!empty($jenjangA) && !empty($jenjangB)) {
                    $match = false;
                    foreach ($jenjangA as $id => $_) {
                        if (isset($jenjangB[$id])) {
                            $match = true;
                            break;
                        }
                    }
                    if (!$match) {
                        continue;
                    }
                }

                if (!OverlapEngine::overlaps($slot, $a, 0)) {
                    continue;
                }

                $rows[] = [
                    'tanggal' => $slot->startAt->format('D d M Y H:i') . ' - ' . $slot->endAt->format('H:i'),

                    'event_a' => $slot->meta['event_name'],
                    'unit_a' => $slot->meta['unit_name'],
                    'id_program_kerja_a' => $slot->meta['id_program_kerja'],

                    'event_b' => $a->meta['event_name'],
                    'unit_b' => $a->meta['unit_name'],
                    'id_program_kerja_b' => $a->meta['id_program_kerja'],

                    'peserta' => $slot->meta['jenjang_names']
                ];
            }

            $active[] = $slot;
        }

        return $rows;
    }
}
