<?php

namespace App\Filament\Concerns;

use App\Utils\Formater\FilamentNumberFormatter;
use BackedEnum;
use Closure;
use Filament\Support\Enums\ArgumentValue;

/**
 * Overrides Filament's money() and numeric() formatters so whole numbers display
 * without decimals and fractional values display up to 5 decimals without trailing zeros.
 */
trait FormatsDynamicNumbers
{
    abstract protected function resolveDefaultCurrency(): string;

    abstract protected function resolveDefaultNumberLocale(): ?string;

    public function money(
        string|BackedEnum|Closure|null $currency = null,
        int|Closure $divideBy = 0,
        string|BackedEnum|Closure|null $locale = null,
        int|Closure|null $decimalPlaces = null,
    ): static {
        if (property_exists($this, 'isMoney')) {
            $this->isMoney = true;
        }

        $this->formatStateUsing(static function (self $component, $state) use ($currency, $divideBy, $locale, $decimalPlaces): ?string {
            if (blank($state)) {
                return null;
            }

            if (! is_numeric($state)) {
                return $state;
            }

            $resolvedCurrency = $component->evaluate($currency) ?? $component->resolveDefaultCurrency();
            $resolvedLocale = $component->evaluate($locale) ?? $component->resolveDefaultNumberLocale() ?? config('app.locale');
            $resolvedDecimalPlaces = $component->evaluate($decimalPlaces);

            if ($divisor = $component->evaluate($divideBy)) {
                $state /= $divisor;
            }

            if ($resolvedCurrency instanceof BackedEnum) {
                $resolvedCurrency = (string) $resolvedCurrency->value;
            }

            if ($resolvedLocale instanceof BackedEnum) {
                $resolvedLocale = (string) $resolvedLocale->value;
            }

            return FilamentNumberFormatter::formatLocaleCurrency(
                value: $state,
                currency: (string) $resolvedCurrency,
                locale: $resolvedLocale,
                decimalPlaces: $resolvedDecimalPlaces,
            );
        });

        return $this;
    }

    public function numeric(
        int|Closure|null $decimalPlaces = null,
        string|Closure|null|ArgumentValue $decimalSeparator = ArgumentValue::Default,
        string|Closure|null|ArgumentValue $thousandsSeparator = ArgumentValue::Default,
        int|Closure|null $maxDecimalPlaces = null,
        string|Closure|null $locale = null,
    ): static {
        if (property_exists($this, 'isNumeric')) {
            $this->isNumeric = true;
        }

        $this->formatStateUsing(static function (self $component, $state) use ($decimalPlaces, $decimalSeparator, $locale, $maxDecimalPlaces, $thousandsSeparator): ?string {
            if (blank($state)) {
                return null;
            }

            if (! is_numeric($state)) {
                return $state;
            }

            $resolvedDecimalPlaces = $component->evaluate($decimalPlaces);
            $resolvedMaxDecimalPlaces = $component->evaluate($maxDecimalPlaces);
            $resolvedDecimalSeparator = $component->evaluate($decimalSeparator);
            $resolvedThousandsSeparator = $component->evaluate($thousandsSeparator);

            if (
                ($resolvedDecimalSeparator !== ArgumentValue::Default) ||
                ($resolvedThousandsSeparator !== ArgumentValue::Default)
            ) {
                return FilamentNumberFormatter::formatDecimal(
                    value: $state,
                    decimalPlaces: $resolvedDecimalPlaces,
                    maxDecimalPlaces: $resolvedMaxDecimalPlaces ?? FilamentNumberFormatter::DEFAULT_MAX_DECIMAL_PLACES,
                    decimalSeparator: $resolvedDecimalSeparator === ArgumentValue::Default ? '.' : (string) $resolvedDecimalSeparator,
                    thousandsSeparator: $resolvedThousandsSeparator === ArgumentValue::Default ? ',' : (string) $resolvedThousandsSeparator,
                );
            }

            $resolvedLocale = $component->evaluate($locale) ?? $component->resolveDefaultNumberLocale() ?? config('app.locale');

            return FilamentNumberFormatter::formatLocaleNumber(
                value: $state,
                locale: $resolvedLocale,
                decimalPlaces: $resolvedDecimalPlaces,
                maxDecimalPlaces: $resolvedMaxDecimalPlaces,
            );
        });

        return $this;
    }
}
