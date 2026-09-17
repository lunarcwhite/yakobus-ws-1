<?php

namespace App\Utils\Event;

use App\Models\PenjadwalanHariLibur;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Carbon\CarbonPeriod;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

class ApprovalDeadlineHelper
{
    /**
     * Get or cache the holiday dates.
     */
    public static function getHolidayDates(): array
    {
        return Cache::remember('holiday_dates_array', 3600, function () {
            if (!\Illuminate\Support\Facades\Schema::hasTable('pj_holidays')) {
                return [];
            }

            $holidays = PenjadwalanHariLibur::all();
            $dates = [];
            foreach ($holidays as $holiday) {
                $period = CarbonPeriod::create($holiday->start_date, $holiday->end_date);
                foreach ($period as $date) {
                    $dates[] = $date->format('Y-m-d');
                }
            }
            return array_unique($dates);
        });
    }

    /**
     * Calculate deadline based on workdays.
     */
    public static function calculateDeadline(string $state, int $daysLimit, array $holidayDates): Carbon
    {
        $deadline = Carbon::parse($state);
        $daysAdded = 0;

        while ($daysAdded < $daysLimit) {
            $deadline->addDay();
            $isHoliday = in_array($deadline->format('Y-m-d'), $holidayDates);
            if (!$deadline->isWeekend() && !$isHoliday) {
                $daysAdded++;
            }
        }
        return $deadline->endOfDay();
    }

    /**
     * Get the label text for the remaining days column.
     */
    public static function getRemainingDaysText(?string $state, Model $record, int $daysLimit, $rejectedStatus, callable $approvedCheck): string
    {
        if ($record->status_approved === $rejectedStatus) {
            return 'Rejected';
        }

        if ($approvedCheck($record)) {
            return 'Sudah diapprove';
        }

        if (empty($state)) {
            return '-';
        }

        $holidayDates = self::getHolidayDates();
        $now = now();
        $deadline = self::calculateDeadline($state, $daysLimit, $holidayDates);

        // If deadline is passed
        if ($now->isAfter($deadline)) {
            $terlewat = 0;
            $current = $deadline->copy()->startOfDay();
            $end = $now->copy()->startOfDay();

            while ($current->isBefore($end)) {
                $current->addDay();
                $isHoliday = in_array($current->format('Y-m-d'), $holidayDates);
                if (!$current->isWeekend() && !$isHoliday) {
                    $terlewat++;
                }
            }

            $isTodayHoliday = in_array($now->format('Y-m-d'), $holidayDates);
            if ($terlewat === 0 && ($now->isWeekend() || $isTodayHoliday)) {
                return 'Menunggu hari kerja (Batas waktu terlewat)';
            }

            return 'Terlewat ' . abs($terlewat) . ' hari kerja (Eskalasi Deputy Head)';
        }

        // Calculate remaining days
        $diff = 0;
        $current = $now->copy()->startOfDay();
        $end = $deadline->copy()->startOfDay();

        while ($current->isBefore($end)) {
            $current->addDay();
            $isHoliday = in_array($current->format('Y-m-d'), $holidayDates);
            if (!$current->isWeekend() && !$isHoliday) {
                $diff++;
            }
        }

        $isTodayHoliday = in_array($now->format('Y-m-d'), $holidayDates);
        if ($now->isWeekend() || $isTodayHoliday) {
            return 'Libur/Akhir Pekan (Sisa ' . $diff . ' hari kerja)';
        }

        if ($diff === 0) {
            return 'Hari terakhir approval!';
        }

        return $diff . ' Hari kerja tersisa';
    }

    /**
     * Get the color for the remaining days column.
     */
    public static function getRemainingDaysColor(?string $state, Model $record, int $daysLimit, $rejectedStatus, callable $approvedCheck): string
    {
        if ($record->status_approved === $rejectedStatus) {
            return 'danger';
        }

        if ($approvedCheck($record)) {
            return 'success';
        }

        if (empty($state)) {
            return 'gray';
        }

        $holidayDates = self::getHolidayDates();
        $now = now();
        $deadline = self::calculateDeadline($state, $daysLimit, $holidayDates);

        if ($now->isAfter($deadline)) {
            return 'danger';
        }

        $diffRaw = $now->diffInDays($deadline, false);
        if ($diffRaw <= 2) {
            return 'warning';
        }

        return 'info';
    }

    /**
     * Generate the SLA column definition.
     */
    public static function getSlaColumn(string $fieldName, int $daysLimit, $rejectedStatus, callable $approvedCheck): TextColumn
    {
        return TextColumn::make($fieldName)
            ->label('Sisa Hari Approval')
            ->badge()
            ->alignCenter()
            ->formatStateUsing(fn ($state, $record) => self::getRemainingDaysText($state, $record, $daysLimit, $rejectedStatus, $approvedCheck))
            ->color(fn ($state, $record) => self::getRemainingDaysColor($state, $record, $daysLimit, $rejectedStatus, $approvedCheck))
            ->sortable();
    }
}
