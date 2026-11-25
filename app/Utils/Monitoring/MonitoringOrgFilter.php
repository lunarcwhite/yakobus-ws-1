<?php

namespace App\Utils\Monitoring;

/**
 * Normalisasi filter Unit/Divisi Dashboard Monitoring.
 *
 * Mendukung nilai lama (scalar: '', null, '1') dan nilai baru
 * multi-select (array: [], ['1','2'], [1,2]).
 *
 * Kontrak:
 * - null  = tanpa filter (semua unit dalam cakupan hak akses).
 * - array = filter whereIn (termasuk [] = fail-closed, nol hasil).
 */
class MonitoringOrgFilter
{
    /**
     * Normalisasi input mentah menjadi null (semua) atau array ID terurut.
     *
     * @param mixed $raw Nilai dari $filters['id_organization'] atau query string.
     * @return int[]|null Null berarti tanpa filter; array (bisa kosong) berarti filter aktif.
     */
    public static function normalize(mixed $raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        if ($raw === 'all') {
            return null;
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '' || strtolower($trimmed) === 'all') {
                return null;
            }
        }

        if (is_array($raw) && $raw === []) {
            return null;
        }

        $items = is_array($raw) ? array_values($raw) : [$raw];

        $flat = [];
        foreach ($items as $item) {
            if ($item === null) {
                continue;
            }
            if (is_int($item) || is_float($item)) {
                $flat[] = $item;
                continue;
            }
            if (is_string($item)) {
                $trimmed = trim($item);
                if ($trimmed === '' || strtolower($trimmed) === 'all') {
                    continue;
                }
                if (str_contains($trimmed, ',')) {
                    foreach (explode(',', $trimmed) as $part) {
                        $flat[] = trim((string) $part);
                    }
                    continue;
                }
                $flat[] = $trimmed;
                continue;
            }
        }

        if ($flat === []) {
            $hadToken = false;
            foreach ($items as $item) {
                if ($item === null) {
                    continue;
                }
                if (is_string($item)) {
                    $trimmed = trim($item);
                    if ($trimmed === '' || strtolower($trimmed) === 'all') {
                        continue;
                    }
                    if (str_contains($trimmed, ',')) {
                        foreach (explode(',', $trimmed) as $part) {
                            $partTrimmed = trim((string) $part);
                            if ($partTrimmed !== '' && strtolower($partTrimmed) !== 'all') {
                                $hadToken = true;
                                break 2;
                            }
                        }
                        continue;
                    }
                }
                $hadToken = true;
                break;
            }

            return $hadToken ? [] : null;
        }

        $ids = [];
        $hasInvalid = false;
        foreach ($flat as $value) {
            if (is_int($value)) {
                if ($value > 0) {
                    $ids[] = $value;
                } else {
                    $hasInvalid = true;
                }
                continue;
            }
            if (is_float($value)) {
                $asInt = (int) $value;
                if ((float) $asInt === (float) $value && $asInt > 0) {
                    $ids[] = $asInt;
                } else {
                    $hasInvalid = true;
                }
                continue;
            }
            if (is_string($value)) {
                $trimmed = trim($value);
                if ($trimmed === '' || strtolower($trimmed) === 'all') {
                    continue;
                }
                if (ctype_digit($trimmed)) {
                    $asInt = (int) $trimmed;
                    if ($asInt > 0) {
                        $ids[] = $asInt;
                    } else {
                        $hasInvalid = true;
                    }
                    continue;
                }
                $hasInvalid = true;
                continue;
            }
            $hasInvalid = true;
        }

        $ids = array_values(array_unique($ids));
        sort($ids);

        if ($ids === []) {
            return $hasInvalid ? [] : null;
        }

        return $ids;
    }

    /**
     * Suffix stabil untuk kunci cache (mendukung scalar/array).
     */
    public static function cacheSuffix(mixed $raw): string
    {
        $ids = self::normalize($raw);

        if ($ids === null) {
            return 'all';
        }

        if ($ids === []) {
            return 'none';
        }

        return implode('-', $ids);
    }

    /**
     * Terapkan filter langsung pada kolom milik model (contoh: program_kerja.id_organization).
     */
    public static function applyDirect($query, mixed $raw, string $column = 'id_organization')
    {
        $ids = self::normalize($raw);

        if ($ids === null) {
            return $query;
        }

        return $query->whereIn($column, $ids);
    }

    /**
     * Terapkan filter via relasi program kerja (contoh: programKerja atau path nested).
     */
    public static function applyWhereHas($query, mixed $raw, string $relation = 'programKerja', string $column = 'id_organization')
    {
        $ids = self::normalize($raw);

        if ($ids === null) {
            return $query;
        }

        return $query->whereHas($relation, fn ($q) => $q->whereIn($column, $ids));
    }
}
