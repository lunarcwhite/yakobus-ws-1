<?php
 
namespace App\Utils\Event;
 
use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
 
class GenerateOccuranceDatesProject
{
    public function execute(TanggalPelaksanaanKegiatan $kegiatan): void
    {
        @ini_set('max_execution_time', 180);
        @set_time_limit(180);

        if (! $kegiatan->tanggal_mulai_kegiatan || ! $kegiatan->tanggal_selesai_kegiatan) {
            return;
        }
 
        $start = Carbon::parse($kegiatan->tanggal_mulai_kegiatan);
        $end = Carbon::parse($kegiatan->tanggal_selesai_kegiatan);
        $includeWeekend = $kegiatan->pelaksanaan_termasuk_hari_weekend ?? false;
 
        $isWeekend = Hari::fromCarbon($start)->isWeekend();
 
        if ($isWeekend && !$includeWeekend) {
            $includeWeekend = true;
            $kegiatan->update([
                'pelaksanaan_termasuk_hari_weekend' => $includeWeekend
            ]);
        }
 
        $dates = $this->generateDates($kegiatan, $start, $end, $includeWeekend);
 
        $this->updateOrCreateFrequencies($kegiatan, $dates);
    }
 
    private function generateDates($kegiatan, Carbon $start, Carbon $end, bool $includeWeekend): array
    {
        return match ($kegiatan->frekuensi) {
            StatusFrekuensi::Sekali => [$start->copy()],
            StatusFrekuensi::Harian => $this->generateByInterval($start, $end, 'addDay', $includeWeekend),
            StatusFrekuensi::Mingguan => $this->generateByInterval($start, $end, 'addWeeks', $includeWeekend),
            StatusFrekuensi::DuaMingguan => $this->generateByInterval($start, $end, 'addWeeks', $includeWeekend, 2),
            StatusFrekuensi::BiWeekly => $this->generateBiWeekly($kegiatan, $start, $end, $includeWeekend),
            StatusFrekuensi::Bulanan => $this->generateMonthlyInterval($start, $end, $includeWeekend),
            StatusFrekuensi::Bulan2 => $this->generateMonthlyInterval($start, $end, $includeWeekend, 2),
            StatusFrekuensi::Kuartal => $this->generateMonthlyInterval($start, $end, $includeWeekend, 3),
            default => [],
        };
    }
 
    private function generateByInterval(Carbon $start, Carbon $end, string $incrementMethod, bool $includeWeekend, int $count = 1): array
    {
        $dates = [];
        $current = $start->copy();
 
        while ($current->lte($end)) {
            if (! $current->isWeekend() || $includeWeekend) {
                $dates[] = $current->copy();
            }
 
            $current->{$incrementMethod}($count);
        }
 
        return $dates;
    }
 
    private function generateBiWeekly($kegiatan, Carbon $start, Carbon $end, bool $includeWeekend): array
    {
        $dates = [];
        $config = $kegiatan->biWeeklyDates;
 
        if (! $config) {
            return $dates;
        }
 
        $targetDays = [];
 
        // Check if hari1 is not null/empty before adding
        if (!empty($config->hari1)) {
            $targetDays[] = Hari::carbonDowFromIndo($config->hari1);
        }
 
        // Check if hari2 is not null/empty before adding
        if (!empty($config->hari2)) {
            $targetDays[] = Hari::carbonDowFromIndo($config->hari2);
        }
 
        // If neither day was set in the database, prevent an infinite loop of doing nothing
        if (empty($targetDays)) {
            return $dates;
        }
 
        $current = $start->copy();
 
        while ($current->lte($end)) {
            if (
                (! $current->isWeekend() || $includeWeekend) &&
                in_array($current->dayOfWeek, $targetDays, true) // Added strict check (true) for safety
            ) {
                $dates[] = $current->copy();
            }
 
            $current->addDay();
        }
 
        return $dates;
    }
 
    private function generateMonthlyInterval(
        Carbon $start,
        Carbon $end,
        bool $includeWeekend,
        int $intervalMonth = 1
    ): array {
        $dates = [];
 
        $occurrence = (int) ceil($start->day / 7);
        $dayOfWeek = $start->dayOfWeek;
 
        // Gunakan copy agar tidak merusak objek asli
        $current = $start->copy()->startOfMonth();
 
        while ($current->lte($end)) {
            // Cari hari ke-N di bulan tersebut
            $date = $this->getNthWeekdayOfMonth($current, $occurrence, $dayOfWeek);
 
            // Pastikan tanggal yang ditemukan tidak kurang dari tanggal mulai asli
            // dan tidak lebih dari tanggal selesai
            if ($date->greaterThanOrEqualTo($start) && $date->lessThanOrEqualTo($end)) {
                if (!$date->isWeekend() || $includeWeekend) {
                    $dates[] = $date->copy();
                }
            }
 
            $current->addMonths($intervalMonth);
        }
 
        return $dates;
    }
 
    private function getNthWeekdayOfMonth(Carbon $date, int $occurrence, int $dayOfWeek): Carbon
    {
        $candidate = $date->copy()->nthOfMonth($occurrence, $dayOfWeek);
 
        if (! $candidate) {
            $candidate = $date->copy()->lastOfMonth($dayOfWeek);
        }
 
        return $candidate;
    }
 
    private function updateOrCreateFrequencies(TanggalPelaksanaanKegiatan $kegiatan, array $dates): void
    {
        if (empty($dates)) {
            return;
        }

        $existing = $kegiatan->tanggalFrekuensiPelaksanaanProject()
            ->orderBy('id', 'asc')
            ->get();

        $validFrequencies = [];
        $newRecordsToInsert = [];

        // 1. Update existing in-place or collect new ones for bulk insert
        foreach ($dates as $index => $date) {
            $formattedDate = $date->format('Y-m-d');
            
            if (isset($existing[$index])) {
                $freq = $existing[$index];
                $needsUpdate = (
                    $freq->tanggal_mulai != $formattedDate ||
                    $freq->tanggal_selesai != $formattedDate ||
                    $freq->jam_mulai != $kegiatan->jam_mulai ||
                    $freq->jam_selesai != $kegiatan->jam_selesai
                );

                if ($needsUpdate) {
                    $freq->update([
                        'tanggal_mulai' => $formattedDate,
                        'tanggal_selesai' => $formattedDate,
                        'jam_mulai' => $kegiatan->jam_mulai,
                        'jam_selesai' => $kegiatan->jam_selesai,
                    ]);
                }
                $validFrequencies[] = $freq;
            } else {
                $newRecordsToInsert[] = [
                    'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
                    'tanggal_mulai' => $formattedDate,
                    'tanggal_selesai' => $formattedDate,
                    'jam_mulai' => $kegiatan->jam_mulai,
                    'jam_selesai' => $kegiatan->jam_selesai,
                    'id_employee' => $kegiatan->id_employee,
                    'lokasi_kegiatan' => $kegiatan->lokasi_kegiatan,
                ];
            }
        }

        if (!empty($newRecordsToInsert)) {
            $now = now();
            foreach ($newRecordsToInsert as &$row) {
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
            }
            unset($row);

            foreach (array_chunk($newRecordsToInsert, 200) as $chunk) {
                TanggalFrekuensiPelaksanaanProject::insert($chunk);
            }
        }

        // 2. Handle excess frequencies
        if ($existing->count() > count($dates)) {
            $firstValidId = $validFrequencies[0]->id ?? $existing->first()?->id;
            $excessSlice = $existing->slice(count($dates));
            $excessIds = $excessSlice->pluck('id')->filter()->all();

            if (!empty($excessIds)) {
                // Re-map any associated budget requests to the first valid frequency
                if ($firstValidId) {
                    \App\Models\PengajuanPencairanAnggaran::whereIn('id_tgl_frekuensi', $excessIds)
                        ->update(['id_tgl_frekuensi' => $firstValidId]);
                }

                // Batch delete all excess frequencies in one query
                TanggalFrekuensiPelaksanaanProject::whereIn('id', $excessIds)->delete();
            }
        }
    }
}
