<?php

namespace App\Utils\Formater;

use Illuminate\Support\Collection;

class ScheduleConflictPairBuilder
{
    /**
     * Build pasangan konflik (proker1 vs proker2) dari kumpulan schedules.
     *
     * @param  Collection  $schedules  Collection<TanggalPelaksanaanKegiatan>
     * @param  array|null  $onlyProgramIds  Optional filter: hanya hitung konflik untuk program id tertentu
     * @return array<int, array{proker1:string, proker2:string}>
     */
    public static function execute(Collection $schedules, ?array $onlyProgramIds = null): array
    {
        if ($schedules->isEmpty()) {
            return [];
        }

        // pastikan programKerja ada
        $schedules->loadMissing('programKerja:id,nama_program_kerja');

        if (is_array($onlyProgramIds)) {
            $onlyProgramIds = array_values(array_unique(array_filter($onlyProgramIds)));
            $schedules = $schedules
                ->filter(fn($s) => in_array($s->programKerja?->id, $onlyProgramIds, true))
                ->values();
        } else {
            $schedules = $schedules->values();
        }

        $pairs = [];
        $seen = [];
        $count = $schedules->count();

        for ($i = 0; $i < $count; $i++) {
            $a = $schedules[$i];
            $aProkerId = $a->programKerja?->id;

            if (! $aProkerId) {
                continue;
            }

            for ($j = $i + 1; $j < $count; $j++) {
                $b = $schedules[$j];
                $bProkerId = $b->programKerja?->id;

                if (! $bProkerId) {
                    continue;
                }

                // overlap in-memory
                $overlap = $a->tanggal_mulai_kegiatan <= $b->tanggal_selesai_kegiatan
                    && $a->tanggal_selesai_kegiatan >= $b->tanggal_mulai_kegiatan;

                if (! $overlap) {
                    continue;
                }

                // unique pair by proker ids (orderless)
                $ids = [$aProkerId, $bProkerId];
                sort($ids);
                $key = implode('-', $ids);

                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $pairs[] = [
                    'proker1' => $a->programKerja->nama_program_kerja ?? '-',
                    'proker2' => $b->programKerja->nama_program_kerja ?? '-',
                ];
            }
        }

        return $pairs;
    }
}
