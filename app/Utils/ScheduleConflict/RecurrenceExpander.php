<?php

namespace App\Utils\ScheduleConflict;

use App\Models\BiWeeklyDates;
use App\Models\PenjadwalanAktivitas;
use App\Models\TanggalPelaksanaanKegiatan;
use Carbon\Carbon;

class RecurrenceExpander
{
    /**
     * Ganti ini sesuai nama model config kamu.
     * Model harus punya kolom: id_tgl_event, hari1, hari2
     */
    public string $biWeeklyConfigModel = BiWeeklyDates::class;

    /**
     * Return list Slot untuk event (sourceType=event).
     */
    public function expandEventSlots(TanggalPelaksanaanKegiatan $event): array
    {
        $startDate = Carbon::parse($event->tanggal_mulai_kegiatan)->startOfDay();
        $endDate   = Carbon::parse($event->tanggal_selesai_kegiatan)->startOfDay();

        // FIX: Add null fallback values // "HH:MM" atau "HH:MM:SS"
        $startTime = $event->jam_mulai ?? '00:00:00';
        $endTime   = $event->jam_selesai ?? '23:59:59';

        $freq = (int) $event->frekuensi->value;
        $includeWeekend = (bool) $event->pelaksanaan_termasuk_hari_weekend;

        // Sekali (0) = KONTINU dari start_date+jam_mulai s/d end_date+jam_selesai
        if ($freq === 0) {
            $startAt = Carbon::parse($startDate->toDateString() . ' ' . $startTime);
            $endAt   = Carbon::parse($endDate->toDateString() . ' ' . $endTime);

            // kalau endAt < startAt (mis jam_selesai lebih kecil), anggap lanjut hari berikutnya
            if ($endAt->lte($startAt)) {
                $endAt->addDay();
            }

            return [
                new Slot(
                    startAt: $startAt,
                    endAt: $endAt,
                    sourceType: 'event',
                    sourceId: $event->id,
                    participantJenjangId: null,
                    meta: ['event_id' => $event->id],
                ),
            ];
        }

        // Non-sekali: generate occurrence dates
        $dates = match ($freq) {
            1 => $this->dailyDates($startDate, $endDate, $includeWeekend),
            2 => $this->weeklyDates($startDate, $endDate, $includeWeekend),
            3 => $this->monthlyDatesByDay($startDate, $endDate, $includeWeekend),
            4 => $this->biWeeklyDates($event, $startDate, $endDate, $includeWeekend),
            7 => $this->weeklyDates($startDate, $endDate, $includeWeekend, 2),
            5 => $this->monthlyDatesByDay($startDate, $endDate, $includeWeekend, 2),
            6 => $this->monthlyDatesByDay($startDate, $endDate, $includeWeekend, 3),
            default => $this->dailyDates($startDate, $endDate, $includeWeekend),
        };

        $slots = [];

        // OPTIMASI: Parse waktu sekali saja di luar loop untuk mempercepat SetTime
        // Format asumsikan "H:i:s" atau "H:i"
        $parsedStartTime = Carbon::parse($startTime);
        $parsedEndTime   = Carbon::parse($endTime);

        $isCrossDay = $parsedEndTime->lte($parsedStartTime);

        foreach ($dates as $d) {
            // OPTIMASI: Hindari Carbon::parse(string) di dalam looping!
            // Cukup copy() tanggalnya, dan set jam-nya secara absolut
            $startAt = $d->copy()->setTimeFromTimeString($startTime);
            $endAt   = $d->copy()->setTimeFromTimeString($endTime);

            // Jika jam selesai lebih kecil dari jam mulai, berarti lewat tengah malam
            if ($isCrossDay) {
                $endAt->addDay();
            }

            $slots[] = new Slot(
                startAt: $startAt,
                endAt: $endAt,
                sourceType: 'event',
                sourceId: $event->id ?? null, // Sesuaikan null jika dari Payload
                participantJenjangId: null,
                meta: ['event_id' => $event->id ?? null], // Sesuaikan meta
            );
        }

        return $slots;
    }

    private function dailyDates(Carbon $start, Carbon $end, bool $includeWeekend): array
    {
        $out = [];
        // Gunakan CarbonPeriod: lebih native, cepat, dan hemat memori
        $period = \Carbon\CarbonPeriod::create($start, '1 day', $end);

        foreach ($period as $date) {
            if ($includeWeekend || !DayNameMapper::isWeekend($date)) {
                $out[] = $date->copy();
            }
        }

        return $out;
    }

    private function weeklyDates(Carbon $start, Carbon $end, bool $includeWeekend, int $weeks = 1): array
    {
        $targetDow = $start->dayOfWeek;
        $out = [];
        $cur = $start->copy();

        // pastikan cur berada di targetDow (start pasti targetDow)
        while ($cur->lte($end)) {
            if ($cur->dayOfWeek === $targetDow) {
                if ($includeWeekend || !DayNameMapper::isWeekend($cur)) {
                    $out[] = $cur->copy();
                }
                $cur->addWeeks($weeks);
                continue;
            }
            $cur->addDay();
        }

        return $out;
    }

    private function monthlyDatesByDates(
        Carbon $start,
        Carbon $end,
        bool $includeWeekend,
        int $intervalMonth = 1
    ): array {

        $intervalMonth = max(1, $intervalMonth);

        $dayOfMonth = $start->day;
        $out = [];

        $cur = $start->copy()->startOfMonth();

        while ($cur->lte($end)) {

            $candidate = $cur->copy();

            if ($dayOfMonth <= $candidate->daysInMonth) {

                $candidate->day($dayOfMonth);

                if (
                    $candidate->betweenIncluded($start, $end) &&
                    ($includeWeekend || ! $candidate->isWeekend())
                ) {
                    $out[] = $candidate->copy();
                }
            }

            $cur->addMonthsNoOverflow($intervalMonth);
        }

        return $out;
    }

    private function monthlyDatesByDay(
        Carbon $start,
        Carbon $end,
        bool $includeWeekend,
        int $intervalMonth = 1
    ): array {

        $intervalMonth = max(1, $intervalMonth);

        $out = [];

        $occurrence = (int) ceil($start->day / 7);
        $dayOfWeek = $start->dayOfWeek;

        $current = $start->copy();

        while ($current->lte($end)) {

            $date = $this->getNthWeekdayOfMonth($current, $occurrence, $dayOfWeek);

            if (
                $date->betweenIncluded($start, $end) &&
                ($includeWeekend || ! $date->isWeekend())
            ) {
                $out[] = $date->copy();
            }

            $current->addMonths($intervalMonth);
        }

        return $out;
    }
    private function getNthWeekdayOfMonth(Carbon $date, int $occurrence, int $dayOfWeek): Carbon
    {
        $candidate = $date->copy()->nthOfMonth($occurrence, $dayOfWeek);

        if (! $candidate) {
            $candidate = $date->copy()->lastOfMonth($dayOfWeek);
        }

        return $candidate;
    }

    private function biWeeklyDates(TanggalPelaksanaanKegiatan $event, Carbon $start, Carbon $end, bool $includeWeekend): array
    {
        $days = $this->resolveBiWeeklyDays($event->id) ?: ['Senin', 'Rabu'];

        $targetDows = array_unique(array_map(
            fn($d) => DayNameMapper::carbonDowFromIndo($d),
            $days
        ));

        $out = [];
        $period = \Carbon\CarbonPeriod::create($start, '1 day', $end);

        foreach ($period as $date) {
            if (in_array($date->dayOfWeek, $targetDows, true)) {
                if ($includeWeekend || !DayNameMapper::isWeekend($date)) {
                    $out[] = $date->copy();
                }
            }
        }

        return $out;
    }

    private function resolveBiWeeklyDays(int $eventId): ?array
    {
        $modelClass = $this->biWeeklyConfigModel;
        if (!class_exists($modelClass)) {
            return null;
        }

        $row = $modelClass::query()
            ->where('id_tgl_event', $eventId)
            ->first();

        if (!$row) {
            return null;
        }

        $hari1 = $row->hari1 ?? null;
        $hari2 = $row->hari2 ?? null;

        $days = array_values(array_filter([$hari1, $hari2]));
        return count($days) ? $days : null;
    }

    /**
     * Expand slot dari payload draft (data form), bukan model DB.
     *
     * Payload minimal:
     * - tanggal_mulai_kegiatan, tanggal_selesai_kegiatan, jam_mulai, jam_selesai
     * - frekuensi, pelaksanaan_termasuk_hari_weekend
     * - biweekly_days (opsional) => ['Selasa','Jumat'] atau null
     */
    public function expandEventSlotsFromPayload(array $payload): array
    {
        $startDate = Carbon::parse($payload['tanggal_mulai_kegiatan'])->startOfDay();
        $endDate   = Carbon::parse($payload['tanggal_selesai_kegiatan'])->startOfDay();

        // Add null fallback values
        $startTime = $payload['jam_mulai'] ?? '00:00:00';
        $endTime   = $payload['jam_selesai'] ?? '23:59:59';

        $freq = (int) ($payload['frekuensi'] ?? 0);
        $includeWeekend = (bool) ($payload['pelaksanaan_termasuk_hari_weekend'] ?? false);

        // Sekali (0) = kontinu start_date+jam_mulai s/d end_date+jam_selesai
        if ($freq === 0) {
            $startAt = Carbon::parse($startDate->toDateString() . ' ' . $startTime);
            $endAt   = Carbon::parse($endDate->toDateString() . ' ' . $endTime);

            if ($endAt->lte($startAt)) {
                $endAt->addDay();
            }

            return [
                new Slot(
                    startAt: $startAt,
                    endAt: $endAt,
                    sourceType: 'event',
                    sourceId: null,
                    participantJenjangId: null,
                    meta: ['draft' => true, 'draft_key' => $payload['draft_key'] ?? null],
                ),
            ];
        }

        $dates = match ($freq) {
            1 => $this->dailyDates($startDate, $endDate, $includeWeekend),
            2 => $this->weeklyDates($startDate, $endDate, $includeWeekend),
            3 => $this->monthlyDatesByDay($startDate, $endDate, $includeWeekend),
            4 => $this->biWeeklyDatesFromPayload($payload, $startDate, $endDate, $includeWeekend),
            7 => $this->weeklyDates($startDate, $endDate, $includeWeekend, 2),
            5 => $this->monthlyDatesByDay($startDate, $endDate, $includeWeekend, 2),
            6 => $this->monthlyDatesByDay($startDate, $endDate, $includeWeekend, 3),
            default => $this->dailyDates($startDate, $endDate, $includeWeekend),
        };

        $slots = [];
        foreach ($dates as $d) {
            $startAt = Carbon::parse($d->toDateString() . ' ' . $startTime);
            $endAt   = Carbon::parse($d->toDateString() . ' ' . $endTime);

            if ($endAt->lte($startAt)) {
                $endAt->addDay();
            }

            $slots[] = new Slot(
                startAt: $startAt,
                endAt: $endAt,
                sourceType: 'event',
                sourceId: null,
                participantJenjangId: null,
                meta: ['draft' => true, 'draft_key' => $payload['draft_key'] ?? null],
            );
        }

        return $slots;
    }

    private function biWeeklyDatesFromPayload(array $payload, Carbon $start, Carbon $end, bool $includeWeekend): array
    {
        $days = $payload['biweekly_days'] ?? null;
        if (!$days || !is_array($days) || count($days) === 0) {
            $days = ['Senin', 'Rabu'];
        }

        $targetDows = array_unique(array_map(
            fn($d) => DayNameMapper::carbonDowFromIndo((string) $d),
            $days
        ));

        $out = [];
        $cur = $start->copy();
        while ($cur->lte($end)) {
            if (in_array($cur->dayOfWeek, $targetDows, true)) {
                if ($includeWeekend || !DayNameMapper::isWeekend($cur)) {
                    $out[] = $cur->copy();
                }
            }
            $cur->addDay();
        }

        return $out;
    }

    /**
     * Expand slot untuk PenjadwalanAktivitas.
     * Reuse engine payload expander agar konsisten dengan event TanggalPelaksanaanKegiatan.
     *
     * @return Slot[]
     */
    public function expandActivitySlots(PenjadwalanAktivitas $activity): array
    {
        // Normalisasi payload agar bisa reuse expandEventSlotsFromPayload()
        $payload = [
            // Untuk label di conflict item (opsional dipakai checker)
            'program_name' => $activity->unit?->nama_organization ?? 'Unit',
            'nama_kegiatan' => $activity->nama ?? 'Aktivitas',

            // Mapping field aktivitas -> field event payload
            'tanggal_mulai_kegiatan' => $activity->tanggal_mulai ?? null,
            'tanggal_selesai_kegiatan' => $activity->tanggal_selesai ?? null,
            'jam_mulai' => $activity->jam_mulai ?? null,
            'jam_selesai' => $activity->jam_selesai ?? null,

            // frekuensi (enum/int)
            'frekuensi' => (int) ($activity->frekuensi?->value ?? $activity->frekuensi ?? 0),

            // default weekend: ikut aturan event (kalau aktivitas belum punya field weekend)
            'pelaksanaan_termasuk_hari_weekend' => (bool) $activity->pelaksanaan_termasuk_hari_weekend,
        ];

        // BiWeekly (kalau ada)
        $hari1 = $activity->biWeeklyDatesEvent?->hari1 ?? null;
        $hari2 = $activity->biWeeklyDatesEvent?->hari2 ?? null;
        $biweeklyDays = array_values(array_filter([$hari1, $hari2]));
        if (!empty($biweeklyDays)) {
            $payload['biweekly_days'] = $biweeklyDays;
        }

        // return $this->expandEventSlotsFromPayload($payload);

        // reuse logic payload expander yang sudah ada
        $slots = $this->expandEventSlotsFromPayload($payload);

        // tempel meta penting
        foreach ($slots as $s) {
            $s->sourceType = 'activity';
            $s->sourceId = $activity->id;
        }

        return $slots;
    }
}
