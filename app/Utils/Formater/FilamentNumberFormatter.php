<?php

namespace App\Utils\Formater;

use Illuminate\Support\Number;
use NumberFormatter;

class FilamentNumberFormatter
{
    public const DEFAULT_MAX_DECIMAL_PLACES = 2;

    /**
     * Round a numeric value to the given max decimal places and normalize -0.0 to 0.0.
     */
    public static function normalizeFloat(int|float|string $value, int $maxDecimalPlaces = self::DEFAULT_MAX_DECIMAL_PLACES): float
    {
        $rounded = round((float) $value, max(0, $maxDecimalPlaces));

        return $rounded == 0.0 ? 0.0 : $rounded;
    }

    /**
     * Format a number using explicit separators.
     * Omits decimals for whole numbers unless $decimalPlaces is explicitly specified.
     */
    public static function formatDecimal(
        int|float|string $value,
        ?int $decimalPlaces = null,
        int $maxDecimalPlaces = self::DEFAULT_MAX_DECIMAL_PLACES,
        string $decimalSeparator = '.',
        string $thousandsSeparator = ',',
    ): string {
        if ($decimalPlaces !== null) {
            return number_format((float) $value, $decimalPlaces, $decimalSeparator, $thousandsSeparator);
        }

        $max = max(0, $maxDecimalPlaces);
        $normalized = self::normalizeFloat($value, $max);

        if ($max === 0 || floor($normalized) == $normalized) {
            return number_format($normalized, 0, $decimalSeparator, $thousandsSeparator);
        }

        $formatted = number_format($normalized, $max, $decimalSeparator, $thousandsSeparator);
        $formatted = rtrim($formatted, '0');

        if ($decimalSeparator !== '') {
            $formatted = rtrim($formatted, $decimalSeparator);
        }

        return $formatted === '-0' ? '0' : $formatted;
    }

    /**
     * Format a number according to locale without trailing zeros when no fixed precision is specified.
     */
    public static function formatLocaleNumber(
        int|float|string $value,
        ?string $locale = null,
        ?int $decimalPlaces = null,
        ?int $maxDecimalPlaces = null,
    ): string {
        $resolvedLocale = $locale ?? Number::defaultLocale();
        $formatter = new NumberFormatter($resolvedLocale, NumberFormatter::DECIMAL);

        if ($decimalPlaces !== null) {
            $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $decimalPlaces);

            return (string) $formatter->format((float) $value);
        }

        $max = max(0, $maxDecimalPlaces ?? self::DEFAULT_MAX_DECIMAL_PLACES);
        $normalized = self::normalizeFloat($value, $max);

        $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 0);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $max);

        return (string) $formatter->format($normalized);
    }

    /**
     * Format a currency value according to locale without trailing zeros when no fixed precision is specified.
     */
    public static function formatLocaleCurrency(
        int|float|string $value,
        string $currency = '',
        ?string $locale = null,
        ?int $decimalPlaces = null,
        int $maxDecimalPlaces = self::DEFAULT_MAX_DECIMAL_PLACES,
    ): string {
        $resolvedLocale = $locale ?? Number::defaultLocale();
        $resolvedCurrency = $currency !== '' ? $currency : Number::defaultCurrency();
        $formatter = new NumberFormatter($resolvedLocale, NumberFormatter::CURRENCY);

        if ($decimalPlaces !== null) {
            $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $decimalPlaces);

            return (string) $formatter->formatCurrency((float) $value, $resolvedCurrency);
        }

        $max = max(0, $maxDecimalPlaces);
        $normalized = self::normalizeFloat($value, $max);

        $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 0);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $max);

        return (string) $formatter->formatCurrency($normalized, $resolvedCurrency);
    }
}
