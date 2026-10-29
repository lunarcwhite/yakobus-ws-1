<?php

namespace App\Utils\Formater;

class FormatAngkaJadiMataUang
{
    /**
     * Format angka menjadi Rupiah (default pakai prefix "Rp ").
     * Otomatis menampilkan angka bulat tanpa desimal jika tidak ada pecahan,
     * dan maksimal dua desimal tanpa trailing zeros. Presisi eksplisit tetap didukung.
     */
    public static function rupiah(int|float|null $amount, bool $withPrefix = true, ?int $precision = null): string
    {
        $amount ??= 0;
        $val = (float) $amount;

        if ($precision !== null) {
            $formatted = number_format($val, $precision, ',', '.');
        } else {
            if (floor($val) == $val) {
                $formatted = number_format($val, 0, ',', '.');
            } else {
                $formatted = number_format($val, 2, ',', '.');
                $formatted = rtrim(rtrim($formatted, '0'), ',');
                if ($formatted === '-0') {
                    $formatted = '0';
                }
            }
        }

        return $withPrefix ? "Rp {$formatted}" : $formatted;
    }

    /**
     * Format untuk HTML snippet (opsional) - universal.
     * Kamu bisa pakai ini untuk berbagai kebutuhan UI.
     */
    public static function rupiahHtml(
        int|float|null $amount,
        string $label = 'Total',
        string $valueClass = 'text-sky-600',
        string $wrapperClass = 'text-sm text-gray-500',
        bool $withPrefix = true,
    ): string {
        $rupiah = self::rupiah($amount, $withPrefix);

        return "<span class='{$wrapperClass}'>{$label}: <strong class='{$valueClass}'>{$rupiah}</strong></span>";
    }

    /**
     * Kalau kamu ingin "dua data" kadang-kadang, ini helper universal juga.
     * (Tidak wajib dipakai, tapi enak buat API/Chart + UI)
     */
    public static function asArray(int|float|null $amount, bool $withPrefix = true): array
    {
        $amount ??= 0;

        return [
            'raw' => (float) $amount,
            'idr' => self::rupiah($amount, $withPrefix),
        ];
    }
}
