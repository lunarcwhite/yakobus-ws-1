<?php

namespace App\Utils\Formater;

use App\Enums\Bulan;

class BulanFormatter
{
    /**
     * Format nilai bulan (integer atau string) menjadi nama bulan.
     */
    public static function format($state): string
    {
        if ($state === null || $state === '') {
            return '';
        }
        if ($state instanceof Bulan) {
            return $state->getLabel();
        }
        return is_numeric($state) ? Bulan::fromInt((int)$state) : (string)$state;
    }

    /**
     * Mengubah daftar nilai bulan mentah dari database menjadi array options untuk SelectFilter.
     * Diurutkan berdasarkan tahun ajaran (Juli sampai Juni).
     */
    public static function getFilterOptions(array $values): array
    {
        $options = [];
        foreach ($values as $val) {
            if ($val === null || $val === '') {
                continue;
            }
            if (is_numeric($val)) {
                $intValue = (int)$val;
                $options[$intValue] = Bulan::fromInt($intValue);
            } else {
                $options[$val] = $val;
            }
        }

        uksort($options, function ($a, $b) {
            $orderA = self::getSchoolYearOrder($a);
            $orderB = self::getSchoolYearOrder($b);
            if ($orderA !== $orderB) {
                return $orderA <=> $orderB;
            }

            return strcasecmp((string)$a, (string)$b);
        });

        return $options;
    }

    /**
     * Mendapatkan urutan bulan berdasarkan tahun ajaran (Juli = 1 s/d Juni = 12).
     */
    public static function getSchoolYearOrder($val): int
    {
        if (is_numeric($val)) {
            $month = (int)$val;
        } else {
            $month = match (strtolower(trim((string)$val))) {
                'januari', 'jan', 'january' => 1,
                'februari', 'feb', 'february' => 2,
                'maret', 'mar', 'march' => 3,
                'april', 'apr' => 4,
                'mei', 'may' => 5,
                'juni', 'jun', 'june' => 6,
                'juli', 'jul', 'july' => 7,
                'agustus', 'ags', 'august', 'aug' => 8,
                'september', 'sep', 'sept' => 9,
                'oktober', 'okt', 'october', 'oct' => 10,
                'november', 'nov' => 11,
                'desember', 'des', 'december', 'dec' => 12,
                default => 99,
            };
        }

        if ($month >= 1 && $month <= 12) {
            return Bulan::from($month)->getUrutanTahunAjaran();
        }

        return 99;
    }
}
