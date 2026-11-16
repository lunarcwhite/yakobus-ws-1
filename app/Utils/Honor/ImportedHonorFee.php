<?php

namespace App\Utils\Honor;

use RuntimeException;

class ImportedHonorFee
{
    public static function alternateFlag(array $row, string $context, bool $guru = false): ?bool
    {
        $person = $guru && is_array($row['guru'] ?? null) ? $row['guru'] : ($row['pelatih'] ?? []);
        if ($guru && is_array($person) && array_is_list($person)) {
            $person = $person[0] ?? [];
        }
        if (! is_array($person)) {
            throw new RuntimeException("Data pelatih/guru tidak valid untuk {$context}.");
        }

        if (! array_key_exists('is_alternate', $person)) {
            return null;
        }
        $alternate = $person['is_alternate'];
        if (! is_bool($alternate)) {
            throw new RuntimeException("is_alternate harus berupa boolean untuk {$context}.");
        }

        return $alternate;
    }

    public static function select(array $row, mixed $primaryFee, mixed $alternateFee, string $context, bool $guru = false, bool $allowZeroPrimary = false): float
    {
        // Missing flags use the primary rate, but remain unknown for display.
        $alternate = self::alternateFlag($row, $context, $guru) === true;
        $value = $alternate ? $alternateFee : $primaryFee;
        if (! is_numeric($value) || (float) $value < 0 || (! $alternate && ! $allowZeroPrimary && (float) $value <= 0)) {
            $label = $alternate ? 'Fee alternate' : 'Fee pertemuan';
            throw new RuntimeException("{$label} belum tersedia atau tidak valid untuk {$context}.");
        }

        return (float) $value;
    }
}
