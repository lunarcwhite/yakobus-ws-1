<?php

namespace App\Utils\ScheduleConflict;

use App\Models\TanggalPelaksanaanKegiatan;

class ConflictMatrixEngine
{
    public function __construct(
        protected RecurrenceExpander $expander = new RecurrenceExpander(),
    ) {}

    public function buildMatrix($units)
    {
        /**
         * 1️⃣ Ambil semua event sekali saja
         */
        $events = TanggalPelaksanaanKegiatan::query()
            ->whereHas('programKerja.organization')
            ->with([
                'programKerja.organization',
                'sasaranPeserta.jenjang'
            ])
            ->get();

        /**
         * 2️⃣ Expand semua slot
         */
        $slots = [];

        foreach ($events as $event) {

            $orgId = $event->programKerja?->id_organization;

            if (!$orgId) {
                continue;
            }

            foreach ($this->expander->expandEventSlots($event) as $slot) {

                $slot->meta['organization_id'] = $orgId;
                $slot->meta['event_id'] = $event->id;

                $slots[] = $slot;
            }
        }

        /**
         * 3️⃣ Inisialisasi matrix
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
         * 4️⃣ Bandingkan slot
         */
        $count = count($slots);

        for ($i = 0; $i < $count; $i++) {

            $slotA = $slots[$i];
            $orgA = $slotA->meta['organization_id'] ?? null;

            for ($j = $i + 1; $j < $count; $j++) {

                $slotB = $slots[$j];
                $orgB = $slotB->meta['organization_id'];

                if ($orgA === $orgB) {
                    continue;
                }

                if (!OverlapEngine::overlaps($slotA, $slotB, 0)) {
                    continue;
                }

                /**
                 * Tambah konflik dua arah
                 */
                $matrix[$orgA][$orgB]++;
                $matrix[$orgB][$orgA]++;
            }
        }

        return $matrix;
    }
}
