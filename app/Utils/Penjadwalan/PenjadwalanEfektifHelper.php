<?php

namespace App\Utils\Penjadwalan;

use App\Models\Kelas;
use App\Models\PenjadwalanEfektifKelas;
use Carbon\Carbon;

class PenjadwalanEfektifHelper
{
    /**
     * @var array date => [kelas_id => PenjadwalanEfektifKelas]
     */
    protected $schedules = [];

    /**
     * @var int|null
     */
    protected $kelasId = null;

    /**
     * @var array kelas_id => id_jenjang
     */
    protected $kelasToJenjangMap = [];

    /**
     * @var array id_jenjang => [kelas_id]
     */
    protected $jenjangToKelasMap = [];

    /**
     * Constructor loads mapping and pre-loads schedules.
     *
     * @param array|string[]|Carbon[]|string|null $datesOrStart
     * @param string|null $endDate
     * @param int|null $kelasId
     */
    public function __construct($datesOrStart = null, $endDate = null, $kelasId = null)
    {
        $this->kelasId = $kelasId;

        // 1. Load all classes to construct jenjang mappings
        $classes = Kelas::all();
        foreach ($classes as $k) {
            $this->kelasToJenjangMap[$k->id] = $k->id_jenjang;
            $this->jenjangToKelasMap[$k->id_jenjang][] = $k->id;
        }

        // 2. Query active PenjadwalanEfektifKelas
        $query = PenjadwalanEfektifKelas::query()
            ->where('status', 1)
            ->with('penjadwalanEfektif');

        if ($kelasId) {
            $query->whereHas('penjadwalanEfektif', function ($q) use ($kelasId) {
                $q->where('id_kelas', $kelasId);
            });
        }

        if (is_array($datesOrStart)) {
            $dates = collect($datesOrStart)
                ->map(fn($d) => Carbon::parse($d)->toDateString())
                ->unique()
                ->toArray();

            if (empty($dates)) {
                return;
            }

            $query->whereHas('penjadwalanEfektif', function ($q) use ($dates) {
                $q->whereIn('tanggal_mulai', $dates);
            });
        } elseif (is_string($datesOrStart) && $endDate) {
            $query->whereHas('penjadwalanEfektif', function ($q) use ($datesOrStart, $endDate) {
                $q->whereBetween('tanggal_mulai', [$datesOrStart, $endDate]);
            });
        }

        $efektifRecords = $query->get();

        // 3. Group by date and class_id
        foreach ($efektifRecords as $record) {
            if ($record->penjadwalanEfektif) {
                $d = Carbon::parse($record->penjadwalanEfektif->tanggal_mulai)->toDateString();
                $kId = $record->penjadwalanEfektif->id_kelas;
                $this->schedules[$d][$kId] = $record;
            }
        }
    }

    /**
     * Check if the event overlaps with the effective class learning hours.
     *
     * @param string|Carbon $eventDate
     * @param string|null $eventJamMulai
     * @param string|null $eventJamSelesai
     * @param array $jenjangIds
     * @return bool
     */
    public function isInsideEffective($eventDate, $eventJamMulai, $eventJamSelesai, array $jenjangIds = []): bool
    {
        if (!$eventJamMulai || !$eventJamSelesai) {
            return false;
        }

        $dStr = Carbon::parse($eventDate)->toDateString();

        // Determine which class IDs to check
        $kelasIdsToCheck = [];
        if ($this->kelasId) {
            $kelasIdsToCheck = [$this->kelasId];
        } else {
            foreach ($jenjangIds as $jId) {
                if (isset($this->jenjangToKelasMap[$jId])) {
                    $kelasIdsToCheck = array_merge($kelasIdsToCheck, $this->jenjangToKelasMap[$jId]);
                }
            }
            $kelasIdsToCheck = array_unique($kelasIdsToCheck);
        }

        if (empty($kelasIdsToCheck)) {
            return false;
        }

        // Check if schedules exist on this date
        if (!isset($this->schedules[$dStr])) {
            return false;
        }

        $eventStart = Carbon::parse($dStr . ' ' . $eventJamMulai);
        $eventEnd = Carbon::parse($dStr . ' ' . $eventJamSelesai);
        if ($eventEnd->lte($eventStart)) {
            $eventEnd->addDay();
        }

        foreach ($kelasIdsToCheck as $kId) {
            if (isset($this->schedules[$dStr][$kId])) {
                $record = $this->schedules[$dStr][$kId];

                if (!$record->jam_efektif_mulai_pembelajaran || !$record->jam_efektif_selesai_pembelajaran) {
                    continue;
                }

                $effStart = Carbon::parse($dStr . ' ' . $record->jam_efektif_mulai_pembelajaran);
                $effEnd = Carbon::parse($dStr . ' ' . $record->jam_efektif_selesai_pembelajaran);
                if ($effEnd->lte($effStart)) {
                    $effEnd->addDay();
                }

                // Overlap check
                if ($eventStart->lt($effEnd) && $eventEnd->gt($effStart)) {
                    return true;
                }
            }
        }

        return false;
    }
}
