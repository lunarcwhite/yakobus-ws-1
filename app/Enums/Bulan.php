<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Bulan: int implements HasLabel
{
    case Januari = 1;
    case Februari = 2;
    case Maret = 3;
    case April = 4;
    case Mei = 5;
    case Juni = 6;
    case Juli = 7;
    case Agustus = 8;
    case September = 9;
    case Oktober = 10;
    case November = 11;
    case Desember = 12;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Januari => 'Januari',
            self::Februari => 'Februari',
            self::Maret => 'Maret',
            self::April => 'April',
            self::Mei => 'Mei',
            self::Juni => 'Juni',
            self::Juli => 'Juli',
            self::Agustus => 'Agustus',
            self::September => 'September',
            self::Oktober => 'Oktober',
            self::November => 'November',
            self::Desember => 'Desember',
        };
    }

    /**
     * Mendapatkan opsi untuk select dropdown
     */
    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($bulan) => [
            $bulan->value => $bulan->getLabel()
        ])->toArray();
    }

    /**
     * Mendapatkan nama bulan dari integer
     */
    public static function fromInt(int $bulan): string
    {
        return self::tryFrom($bulan)?->getLabel() ?? '-';
    }

    /**
     * Mendapatkan urutan bulan berdasarkan tahun ajaran (Juli = 1, Juni = 12)
     */
    public function getUrutanTahunAjaran(): int
    {
        return match ($this) {
            self::Juli => 1,
            self::Agustus => 2,
            self::September => 3,
            self::Oktober => 4,
            self::November => 5,
            self::Desember => 6,
            self::Januari => 7,
            self::Februari => 8,
            self::Maret => 9,
            self::April => 10,
            self::Mei => 11,
            self::Juni => 12,
        };
    }

    /**
     * Mendapatkan semua case Bulan diurutkan berdasarkan tahun ajaran (Juli sampai Juni)
     * 
     * @return array<self>
     */
    public static function casesTahunAjaran(): array
    {
        return [
            self::Juli,
            self::Agustus,
            self::September,
            self::Oktober,
            self::November,
            self::Desember,
            self::Januari,
            self::Februari,
            self::Maret,
            self::April,
            self::Mei,
            self::Juni,
        ];
    }

    /**
     * Mendapatkan opsi untuk select dropdown diurutkan berdasarkan tahun ajaran (Juli sampai Juni)
     */
    public static function getOptionsTahunAjaran(): array
    {
        return collect(self::casesTahunAjaran())->mapWithKeys(fn($bulan) => [
            $bulan->value => $bulan->getLabel()
        ])->toArray();
    }

    /**
     * Mendapatkan opsi untuk select dropdown diurutkan berdasarkan tahun ajaran dengan format 2 digit (07 sampai 06)
     */
    public static function getOptionsTahunAjaranTwoDigit(): array
    {
        return collect(self::casesTahunAjaran())->mapWithKeys(fn($bulan) => [
            str_pad((string) $bulan->value, 2, '0', STR_PAD_LEFT) => $bulan->getLabel()
        ])->toArray();
    }

    /**
     * Mendapatkan opsi untuk select dropdown diurutkan berdasarkan tahun ajaran dengan key nama bulan (Juli sampai Juni)
     */
    public static function getOptionsTahunAjaranByName(): array
    {
        return collect(self::casesTahunAjaran())->mapWithKeys(fn($bulan) => [
            $bulan->getLabel() => $bulan->getLabel()
        ])->toArray();
    }

    public static function getCutoffDayForMonthAndYear(int $month, int $year): int
    {
        $date = \Carbon\Carbon::create($year, $month, 13);
        
        // Sunday -> Friday 11th
        if ($date->isSunday()) {
            return 11;
        }
        // Saturday -> Friday 12th
        if ($date->isSaturday()) {
            return 12;
        }
        
        return 13;
    }

    public static function getActiveDateFor(\Carbon\Carbon $date): \Carbon\Carbon
    {
        $cutoff = self::getCutoffDayForMonthAndYear($date->month, $date->year);
        return $date->day <= $cutoff ? $date->copy()->subMonth() : $date;
    }

    public static function getDefaultDateRangeForMonth(int $month, int $year): array
    {
        // Start date: Day after the cutoff of the previous month
        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;
        
        $prevCutoffDay = self::getCutoffDayForMonthAndYear($prevMonth, $prevYear);
        $start = \Carbon\Carbon::create($prevYear, $prevMonth, $prevCutoffDay)->addDay()->startOfDay();
        
        // End date: Cutoff day of the target month (in the next month)
        $nextMonth = $month === 12 ? 1 : $month + 1;
        $nextYear = $month === 12 ? $year + 1 : $year;
        $cutoffDay = self::getCutoffDayForMonthAndYear($nextMonth, $nextYear);
        $end = \Carbon\Carbon::create($nextYear, $nextMonth, $cutoffDay)->endOfDay();
        
        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
        ];
    }

    public static function getTargetMonthForDate(\Carbon\Carbon $date): int
    {
        $cutoffDay = self::getCutoffDayForMonthAndYear($date->month, $date->year);
        if ($date->day <= $cutoffDay) {
            return $date->copy()->subMonth()->month;
        }
        return $date->month;
    }

    public static function getTargetYearForDate(\Carbon\Carbon $date): int
    {
        $cutoffDay = self::getCutoffDayForMonthAndYear($date->month, $date->year);
        if ($date->day <= $cutoffDay) {
            return $date->copy()->subMonth()->year;
        }
        return $date->year;
    }
}
