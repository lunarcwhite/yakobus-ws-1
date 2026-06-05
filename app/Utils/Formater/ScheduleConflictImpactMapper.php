<?php

namespace App\Utils\Formater;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ScheduleConflictImpactMapper
{
    /**
     * Mapping:
     * - Each foundation/holiday item => list program yang overlap.
     *
     * @param Collection $foundations Collection<PenjadwalanHariPondasi>
     * @param Collection $holidays    Collection<PenjadwalanHariLibur>
     * @param Collection $programs    Collection<ProgramKerja> (disarankan sudah load tanggalPelaksanaanKegiatan)
     *
     * @return array{
     *   foundations: array<int, array{name:string,start:string,end:string,programs:array<int, array{id:int,name:string}>}>,
     *   holidays:    array<int, array{name:string,start:string,end:string,programs:array<int, array{id:int,name:string}>}>,
     * }
     */
    public static function execute(Collection $foundations, Collection $holidays, Collection $programs): array
    {
        $programs = $programs->loadMissing('tanggalPelaksanaanKegiatan');

        $foundationItems = [];
        foreach ($foundations as $f) {
            $fStart = Carbon::parse($f->start_date)->startOfDay();
            $fEnd   = Carbon::parse($f->end_date)->endOfDay();

            $affected = self::programsOverlapping($programs, $fStart, $fEnd);

            $foundationItems[] = [
                'name' => (string) $f->name,
                'start' => (string) $f->start_date,
                'end' => (string) $f->end_date,
                'programs' => $affected,
            ];
        }

        $holidayItems = [];
        foreach ($holidays as $h) {
            $hStart = Carbon::parse($h->start_date)->startOfDay();
            $hEnd   = Carbon::parse($h->end_date)->endOfDay();

            $affected = self::programsOverlapping($programs, $hStart, $hEnd);

            $holidayItems[] = [
                'name' => (string) $h->name,
                'start' => (string) $h->start_date,
                'end' => (string) $h->end_date,
                'programs' => $affected,
            ];
        }

        // Buang item yang tidak punya program terdampak (opsional, tapi biasanya lebih bersih)
        $foundationItems = array_values(array_filter($foundationItems, fn($x) => !empty($x['programs'])));
        $holidayItems    = array_values(array_filter($holidayItems, fn($x) => !empty($x['programs'])));

        return [
            'foundations' => $foundationItems,
            'holidays' => $holidayItems,
        ];
    }

    /**
     * @return array<int, array{id:int,name:string}>
     */
    private static function programsOverlapping(Collection $programs, Carbon $rangeStart, Carbon $rangeEnd): array
    {
        $out = [];
        $seen = [];

        foreach ($programs as $p) {
            $pid = (int) $p->id;
            $pName = (string) ($p->nama_program_kerja ?? '-');

            foreach ($p->tanggalPelaksanaanKegiatan as $sch) {
                $s = Carbon::parse($sch->tanggal_mulai_kegiatan);
                $e = Carbon::parse($sch->tanggal_selesai_kegiatan);

                if ($s->lte($rangeEnd) && $e->gte($rangeStart)) {
                    if (!isset($seen[$pid])) {
                        $seen[$pid] = true;
                        $out[] = ['id' => $pid, 'name' => $pName];
                    }
                    break;
                }
            }
        }

        return $out;
    }
}
