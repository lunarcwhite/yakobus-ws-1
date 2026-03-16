<?php

namespace App\Utils\ScheduleConflict;

use App\Models\Jenjang;
use Carbon\Carbon;

class SchoolHoursProvider
{
    /**
     * Generate blocker slots jam sekolah untuk jenjang tertentu,
     * hanya pada tanggal-tanggal yang relevan (diambil dari eventSlots).
     *
     * @param int[] $jenjangIds
     * @param Slot[] $eventSlots
     */
    public function slotsForParticipants(array $jenjangIds, array $eventSlots): array
    {
        if (empty($jenjangIds) || empty($eventSlots)) {
            return [];
        }

        // Ambil semua tanggal relevan dari eventSlots (range per slot)
        $relevantDates = $this->collectRelevantDates($eventSlots);

        // Load jenjang + kelas + penjadwalanKelas
        $jenjangs = Jenjang::query()
            ->whereIn('id', $jenjangIds)
            ->with(['kelas.penjadwalanKelas'])
            ->get()
            ->keyBy('id');

        $slots = [];

        foreach ($jenjangIds as $jid) {
            $jenjang = $jenjangs->get($jid);
            $kelas = $jenjang?->kelas;
            $jadwalRows = $kelas?->penjadwalanKelas ?? collect();

            if (!$kelas || $jadwalRows->isEmpty()) {
                continue;
            }

            // Map per nama_hari
            $byDay = $jadwalRows->keyBy('nama_hari');

            foreach ($relevantDates as $date) {
                $dayName = DayNameMapper::indoFromCarbon($date);
                $row = $byDay->get($dayName);
                if (!$row) {
                    continue; // user mungkin tidak mengisi jadwal untuk hari itu
                }

                $startAt = Carbon::parse($date->toDateString() . ' ' . $row->jam_efektif_mulai_pembelajaran);
                $endAt   = Carbon::parse($date->toDateString() . ' ' . $row->jam_efektif_selesai_pembelajaran);

                if ($endAt->lte($startAt)) {
                    $endAt->addDay(); // jaga-jaga kalau ada input lintas malam
                }

                $slots[] = new Slot(
                    startAt: $startAt,
                    endAt: $endAt,
                    sourceType: 'school_hours',
                    sourceId: $row->id ?? null,
                    participantJenjangId: $jid,
                    meta: [
                        'jenjang' => $jenjang->jenjang ?? null,
                        'nama_hari' => $dayName,
                        'kelas_id' => $kelas->id ?? null,
                    ],
                );
            }
        }

        return $slots;
    }

    /**
     * Kumpulkan daftar tanggal unik yang tersentuh oleh eventSlots.
     * (Range slot yang lintas hari akan memasukkan beberapa tanggal).
     *
     * @param Slot[] $eventSlots
     * @return Carbon[]
     */
    private function collectRelevantDates(array $eventSlots): array
    {
        $set = [];

        foreach ($eventSlots as $s) {
            $cur = $s->startAt->copy()->startOfDay();
            $end = $s->endAt->copy()->startOfDay();

            while ($cur->lte($end)) {
                $set[$cur->toDateString()] = $cur->copy();
                $cur->addDay();
            }
        }

        ksort($set);
        return array_values($set);
    }
}
