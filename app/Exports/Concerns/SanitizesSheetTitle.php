<?php

namespace App\Exports\Concerns;

/**
 * Bersihkan judul sheet sesuai aturan PhpSpreadsheet:
 * - tidak boleh mengandung * : / \ ? [ ]
 * - maksimal 31 karakter
 */
trait SanitizesSheetTitle
{
    public static function sanitizeSheetTitle(string $title): string
    {
        $invalid = ['*', ':', '/', '\\', '?', '[', ']'];
        $clean = str_replace($invalid, ' ', $title);
        $clean = trim(preg_replace('/\s+/', ' ', $clean));

        if (mb_strlen($clean) > 31) {
            $clean = mb_substr($clean, 0, 31);
        }

        return $clean !== '' ? $clean : 'Sheet';
    }

    /**
     * Pastikan judul sheet unik — tambahkan suffix (2), (3), ... bila perlu.
     */
    protected function uniqueTitle(string $title, array $usedTitles): string
    {
        $base = self::sanitizeSheetTitle($title);
        $candidate = $base;
        $counter = 2;

        while (in_array($candidate, $usedTitles, true)) {
            $suffix = " ({$counter})";
            $candidate = self::sanitizeSheetTitle(mb_substr($title, 0, 31 - mb_strlen($suffix)) . $suffix);
            $counter++;
        }

        return $candidate;
    }
}
