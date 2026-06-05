<?php
 
namespace App\Utils\Event;
 
use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Models\TanggalFrekuensiPenjadwalanEvent;
use Carbon\Carbon;
 
class GenerateOccuranceDatesEvent
{
    public function execute($activity): void
    {
        $start = Carbon::parse($activity->tanggal_mulai);
        $end = Carbon::parse($activity->tanggal_selesai);
 
        // Handles the naming difference between Create and Edit scripts
        $includeWeekend = $activity->pelaksanaan_termasuk_hari_weekend ?? $activity->include_weekend ?? false;
 
        $dates = $this->generateDates($activity, $start, $end, $includeWeekend);
 
        $this->insertTanggalFrekuensi($activity, $dates);
    }
 
    private function generateDates($activity, Carbon $start, Carbon $end, bool $includeWeekend): array
    {
        return match ($activity->frekuensi) {
            StatusFrekuensi::Sekali => [$start->copy()],
            StatusFrekuensi::Harian => $this->generateByInterval($start, $end, 'addDay', $includeWeekend),
            StatusFrekuensi::Mingguan => $this->generateByInterval($start, $end, 'addWeeks', $includeWeekend),
            StatusFrekuensi::DuaMingguan => $this->generateByInterval($start, $end, 'addWeeks', $includeWeekend, 2),
            StatusFrekuensi::BiWeekly => $this->generateBiWeekly($activity, $start, $end, $includeWeekend),
            StatusFrekuensi::Bulanan => $this->generateMonthly($start, $end, $includeWeekend),
            StatusFrekuensi::Bulan2 => $this->generateMonthly($start, $end, $includeWeekend, 2),
            StatusFrekuensi::Kuartal => $this->generateMonthly($start, $end, $includeWeekend, 3),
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
 
    private function generateBiWeekly($activity, Carbon $start, Carbon $end, bool $includeWeekend): array
    {
        $dates = [];
        $config = $activity->biWeeklyDatesEvent;
 
        if (! $config) {
            return $dates;
        }
 
        $targetDays = [
            Hari::carbonDowFromIndo($config->hari1),
            Hari::carbonDowFromIndo($config->hari2),
        ];
 
        $current = $start->copy();
 
        while ($current->lte($end)) {
            if (
                (! $current->isWeekend() || $includeWeekend) &&
                in_array($current->dayOfWeek, $targetDays)
            ) {
                $dates[] = $current->copy();
            }
 
            $current->addDay();
        }
 
        return $dates;
    }
 
    private function generateMonthly(Carbon $start, Carbon $end, bool $includeWeekend,  int $intervalMonth = 1): array
    {
        $dates = [];
        $current = $start->copy();
 
        $occurrence = (int) ceil($start->day / 7);
        $dayOfWeek = $start->dayOfWeek;
 
        while ($current->lte($end)) {
            if (! $current->isWeekend() || $includeWeekend) {
                $dates[] = $current->copy();
            }
 
            $current->firstOfMonth()->addMonths($intervalMonth);
            $expectedMonth = $current->month;
 
            $current->nthOfMonth($occurrence, $dayOfWeek);
 
            if ($current->month !== $expectedMonth) {
                $current->subMonth()->nthOfMonth(4, $dayOfWeek);
            }
        }
 
        return $dates;
    }
 
    private function insertTanggalFrekuensi($activity, array $dates): void
    {
        if (empty($dates)) {
            return;
        }
 
        $now = now();
 
        $insertData = collect($dates)->map(fn($date) => [
            'id_penjadwalan_aktivitas' => $activity->id,
            'tanggal_mulai' => $date->format('Y-m-d'),
            'tanggal_selesai' => $date->format('Y-m-d'),
            'jam_mulai' => $activity->jam_mulai,
            'jam_selesai' => $activity->jam_selesai,
            'created_at' => $now,
            'updated_at' => $now,
        ])->toArray();
 
        TanggalFrekuensiPenjadwalanEvent::insert($insertData);
    }
}
