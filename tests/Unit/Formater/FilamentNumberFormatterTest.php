<?php

use App\Utils\Formater\FilamentNumberFormatter;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Tests\TestCase;

uses(TestCase::class);

function normalizeNbsp(string $value): string
{
    return str_replace("\u{00A0}", ' ', $value);
}

test('FilamentNumberFormatter formatDecimal omits decimals on whole numbers and keeps up to 5 decimals', function () {
    expect(FilamentNumberFormatter::formatDecimal(0, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('0')
        ->and(FilamentNumberFormatter::formatDecimal(1500000, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('1.500.000')
        ->and(FilamentNumberFormatter::formatDecimal('48750.00000', decimalSeparator: ',', thousandsSeparator: '.'))->toBe('48.750')
        ->and(FilamentNumberFormatter::formatDecimal('1250.50000', decimalSeparator: ',', thousandsSeparator: '.'))->toBe('1.250,5')
        ->and(FilamentNumberFormatter::formatDecimal(1250.12345, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('1.250,12345')
        ->and(FilamentNumberFormatter::formatDecimal(1250.123456, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('1.250,12346')
        ->and(FilamentNumberFormatter::formatDecimal(99.999999, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('100')
        ->and(FilamentNumberFormatter::formatDecimal(-0.000001, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('0')
        ->and(FilamentNumberFormatter::formatDecimal(-1000.25, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('-1.000,25')
        ->and(FilamentNumberFormatter::formatDecimal(1000, decimalPlaces: 2, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('1.000,00');
});

test('FilamentNumberFormatter formatLocaleNumber omits decimals on whole numbers and supports 5 decimals', function () {
    expect(FilamentNumberFormatter::formatLocaleNumber(0, 'id'))->toBe('0')
        ->and(FilamentNumberFormatter::formatLocaleNumber(1500000, 'id'))->toBe('1.500.000')
        ->and(FilamentNumberFormatter::formatLocaleNumber('48750.00000', 'id'))->toBe('48.750')
        ->and(FilamentNumberFormatter::formatLocaleNumber('1250.50000', 'id'))->toBe('1.250,5')
        ->and(FilamentNumberFormatter::formatLocaleNumber(1250.12345, 'id'))->toBe('1.250,12345')
        ->and(FilamentNumberFormatter::formatLocaleNumber(1250.12345, 'en'))->toBe('1,250.12345')
        ->and(FilamentNumberFormatter::formatLocaleNumber(-0.000001, 'id'))->toBe('0')
        ->and(FilamentNumberFormatter::formatLocaleNumber(1000, 'id', decimalPlaces: 2))->toBe('1.000,00');
});

test('FilamentNumberFormatter formatLocaleCurrency omits decimals on whole numbers and supports 5 decimals', function () {
    expect(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(0, 'IDR', 'id')))->toBe('Rp 0')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1500000, 'IDR', 'id')))->toBe('Rp 1.500.000')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency('48750.00000', 'IDR', 'id')))->toBe('Rp 48.750')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency('1250.50000', 'IDR', 'id')))->toBe('Rp 1.250,5')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1250.12345, 'IDR', 'id')))->toBe('Rp 1.250,12345')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1250.123456, 'IDR', 'id')))->toBe('Rp 1.250,12346')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(99.999999, 'IDR', 'id')))->toBe('Rp 100')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(-0.000001, 'IDR', 'id')))->toBe('Rp 0')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(-1000.123, 'IDR', 'id')))->toBe('-Rp 1.000,123')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1500, 'USD', 'en')))->toBe('$1,500')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1500.12345, 'USD', 'en')))->toBe('$1,500.12345')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1000, 'IDR', 'id', decimalPlaces: 2)))->toBe('Rp 1.000,00');
});

test('FormatAngkaJadiMataUang preserves default 2-decimal reconciliation while supporting maxPrecision 5', function () {
    expect(FormatAngkaJadiMataUang::rupiah(1250.12345))->toBe('Rp 1.250,12')
        ->and(FormatAngkaJadiMataUang::rupiah(1250.12345, maxPrecision: 5))->toBe('Rp 1.250,12345')
        ->and(FormatAngkaJadiMataUang::rupiah(1250.50000, maxPrecision: 5))->toBe('Rp 1.250,5')
        ->and(FormatAngkaJadiMataUang::rupiah(1250.00000, maxPrecision: 5))->toBe('Rp 1.250');
});
