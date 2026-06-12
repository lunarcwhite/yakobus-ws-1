<?php

namespace App\Utils\Formater;

use Carbon\Carbon;

class RangeTanggalFilter
{
    /**
     * Parses a date string or date range string (e.g. "11 Jun 2026" or "09 Jun 2026 - 11 Jun 2026")
     * into an array of Carbon objects: [startDate, endDate].
     * Standardizes Indonesian and English month abbreviations.
     *
     * @param string|null $tanggalStr
     * @return array|null
     */
    public static function parse(?string $tanggalStr): ?array
    {
        if (empty($tanggalStr)) {
            return null;
        }

        // Standardize month abbreviations to English for Carbon parsing
        $tanggalStr = str_ireplace(
            ['Jan', 'Peb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Okt', 'Nop', 'Des'],
            ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Oct', 'Nov', 'Dec'],
            $tanggalStr
        );

        if (str_contains($tanggalStr, '-')) {
            $parts = explode('-', $tanggalStr);
            $startStr = trim($parts[0]);
            $endStr = trim($parts[1]);
            try {
                $start = Carbon::createFromFormat('d M Y', $startStr);
                $end = Carbon::createFromFormat('d M Y', $endStr);
                return [$start, $end];
            } catch (\Exception $e) {
                try {
                    $start = Carbon::parse($startStr);
                    $end = Carbon::parse($endStr);
                    return [$start, $end];
                } catch (\Exception $ex) {
                    return null;
                }
            }
        } else {
            try {
                $date = Carbon::createFromFormat('d M Y', trim($tanggalStr));
                return [$date, $date];
            } catch (\Exception $e) {
                try {
                    $date = Carbon::parse(trim($tanggalStr));
                    return [$date, $date];
                } catch (\Exception $ex) {
                    return null;
                }
            }
        }
    }

    /**
     * Checks if a Carbon date falls within the monthly boundary:
     * from the 11th of the selected month to the 10th of the following month.
     *
     * @param Carbon $date
     * @param int|string $selectedMonth
     * @return bool
     */
    public static function isDateInMonthRange(Carbon $date, $selectedMonth): bool
    {
        $m = (int)$date->month;
        $d = (int)$date->day;

        $selectedMonth = (int)$selectedMonth;
        $nextMonth = $selectedMonth === 12 ? 1 : $selectedMonth + 1;

        if ($m === $selectedMonth && $d >= 11) {
            return true;
        }
        if ($m === $nextMonth && $d <= 10) {
            return true;
        }

        return false;
    }
}
