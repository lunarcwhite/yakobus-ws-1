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
     * Mendukung data lama bertipe string maupun data baru bertipe integer.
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
            if (is_numeric($a) && is_numeric($b)) {
                return (int)$a <=> (int)$b;
            }
            if (is_numeric($a)) return -1;
            if (is_numeric($b)) return 1;
            return strcasecmp((string)$a, (string)$b);
        });

        return $options;
    }
}
