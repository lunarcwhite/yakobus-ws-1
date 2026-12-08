<?php

use App\Utils\Formater\FilamentNumberFormatter;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Tests\TestCase;

uses(TestCase::class);

function normalizeNbsp(string $value): string
{
    return str_replace("\u{00A0}", ' ', $value);
}

test('FilamentNumberFormatter formatDecimal omits decimals on whole numbers and keeps up to 2 decimals', function () {
    expect(FilamentNumberFormatter::formatDecimal(0, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('0')
        ->and(FilamentNumberFormatter::formatDecimal(1500000, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('1.500.000')
        ->and(FilamentNumberFormatter::formatDecimal('48750.00000', decimalSeparator: ',', thousandsSeparator: '.'))->toBe('48.750')
        ->and(FilamentNumberFormatter::formatDecimal('2236366.00022', decimalSeparator: ',', thousandsSeparator: '.'))->toBe('2.236.366')
        ->and(FilamentNumberFormatter::formatDecimal('4063430.00025', decimalSeparator: ',', thousandsSeparator: '.'))->toBe('4.063.430')
        ->and(FilamentNumberFormatter::formatDecimal('1250.50000', decimalSeparator: ',', thousandsSeparator: '.'))->toBe('1.250,5')
        ->and(FilamentNumberFormatter::formatDecimal(1250.12345, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('1.250,12')
        ->and(FilamentNumberFormatter::formatDecimal(1250.12999, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('1.250,13')
        ->and(FilamentNumberFormatter::formatDecimal(99.999, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('100')
        ->and(FilamentNumberFormatter::formatDecimal(-0.001, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('0')
        ->and(FilamentNumberFormatter::formatDecimal(-1000.25, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('-1.000,25')
        ->and(FilamentNumberFormatter::formatDecimal(1000, decimalPlaces: 2, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('1.000,00')
        ->and(FilamentNumberFormatter::formatDecimal(1250.12345, maxDecimalPlaces: 5, decimalSeparator: ',', thousandsSeparator: '.'))->toBe('1.250,12345');
});

test('FilamentNumberFormatter formatLocaleNumber omits decimals on whole numbers and supports up to 2 decimals', function () {
    expect(FilamentNumberFormatter::formatLocaleNumber(0, 'id'))->toBe('0')
        ->and(FilamentNumberFormatter::formatLocaleNumber(1500000, 'id'))->toBe('1.500.000')
        ->and(FilamentNumberFormatter::formatLocaleNumber('48750.00000', 'id'))->toBe('48.750')
        ->and(FilamentNumberFormatter::formatLocaleNumber('949855.00022', 'id'))->toBe('949.855')
        ->and(FilamentNumberFormatter::formatLocaleNumber('1250.50000', 'id'))->toBe('1.250,5')
        ->and(FilamentNumberFormatter::formatLocaleNumber(1250.12345, 'id'))->toBe('1.250,12')
        ->and(FilamentNumberFormatter::formatLocaleNumber(1250.12999, 'en'))->toBe('1,250.13')
        ->and(FilamentNumberFormatter::formatLocaleNumber(-0.001, 'id'))->toBe('0')
        ->and(FilamentNumberFormatter::formatLocaleNumber(1000, 'id', decimalPlaces: 2))->toBe('1.000,00')
        ->and(FilamentNumberFormatter::formatLocaleNumber(1250.12345, 'id', maxDecimalPlaces: 5))->toBe('1.250,12345');
});

test('FilamentNumberFormatter formatLocaleCurrency omits decimals on whole numbers and supports up to 2 decimals', function () {
    expect(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(0, 'IDR', 'id')))->toBe('Rp 0')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1500000, 'IDR', 'id')))->toBe('Rp 1.500.000')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency('48750.00000', 'IDR', 'id')))->toBe('Rp 48.750')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency('2236366.00022', 'IDR', 'id')))->toBe('Rp 2.236.366')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency('4063430.00025', 'IDR', 'id')))->toBe('Rp 4.063.430')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency('949855.00022', 'IDR', 'id')))->toBe('Rp 949.855')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency('1250.50000', 'IDR', 'id')))->toBe('Rp 1.250,5')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1250.12345, 'IDR', 'id')))->toBe('Rp 1.250,12')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1250.12999, 'IDR', 'id')))->toBe('Rp 1.250,13')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(99.999, 'IDR', 'id')))->toBe('Rp 100')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(-0.001, 'IDR', 'id')))->toBe('Rp 0')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(-1000.12, 'IDR', 'id')))->toBe('-Rp 1.000,12')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1500, 'USD', 'en')))->toBe('$1,500')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1500.129, 'USD', 'en')))->toBe('$1,500.13')
        ->and(normalizeNbsp(FilamentNumberFormatter::formatLocaleCurrency(1000, 'IDR', 'id', decimalPlaces: 2)))->toBe('Rp 1.000,00');
});

test('FormatAngkaJadiMataUang formats dynamically with default 2-decimal reconciliation', function () {
    expect(FormatAngkaJadiMataUang::rupiah(1250.12345))->toBe('Rp 1.250,12')
        ->and(FormatAngkaJadiMataUang::rupiah(1250.50000))->toBe('Rp 1.250,5')
        ->and(FormatAngkaJadiMataUang::rupiah(1250.00000))->toBe('Rp 1.250')
        ->and(FormatAngkaJadiMataUang::rupiah(1250.12345, maxPrecision: 5))->toBe('Rp 1.250,12345');
});
