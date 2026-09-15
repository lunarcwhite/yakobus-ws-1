<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusFrekuensi: int implements HasColor, HasLabel
{
    case Sekali = 0;
    case Harian = 1;
    case Mingguan = 2;
    case BiWeekly = 4;
    case DuaMingguan = 7;

    case Bulanan = 3;

        //Bulan 2 = 2 bulan sekali
    case Bulan2 = 5;

        //Kuartal = 3 bulan sekali
    case Kuartal = 6;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Sekali => 'Sekali Secara Kontinu',
            self::Harian => 'Harian',
            self::BiWeekly => '2 kali seminggu',
            self::Mingguan => 'Mingguan',
            self::Bulanan => 'Bulanan',
            self::Bulan2 => '2 bulan sekali',
            self::DuaMingguan => '2 minggu sekali',
            self::Kuartal => '3 bulan sekali (Kuartal)',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Sekali => 'gray',
            self::Harian => 'info',
            self::Mingguan => 'primary',
            self::BiWeekly, self::DuaMingguan => 'warning',
            self::Bulanan, self::Bulan2, self::Kuartal => 'success',
        };
    }

    public static function showInForm(): array
    {
        return [
            StatusFrekuensi::Harian,
            StatusFrekuensi::BiWeekly,
            StatusFrekuensi::Mingguan,
            StatusFrekuensi::DuaMingguan,
            StatusFrekuensi::Bulanan,
            StatusFrekuensi::Bulan2,
            StatusFrekuensi::Kuartal,
        ];
    }

    /**
     * Helper untuk mendapatkan opsi di Select Filter atau Form
     */
    public static function getOptions(): array
    {
        return collect(self::showInForm())->mapWithKeys(fn($status) => [
            $status->value => $status->getLabel()
        ])->toArray();
    }

    /**
     * Safely resolve mixed value (int/string/Enum) to StatusFrekuensi enum instance.
     */
    public static function fromValue(mixed $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return self::tryFrom((int) $value);
    }

    /**
     * Daftar cases yang bertipe Multi-Tanggal (Bulanan, Bulan2, Kuartal).
     * @return array<self>
     */
    public static function multiTanggalCases(): array
    {
        return [
            self::Bulanan,
            self::Bulan2,
            self::Kuartal,
        ];
    }

    /**
     * Daftar cases yang bertipe Single-Tanggal (Sekali, Harian, Mingguan, BiWeekly, DuaMingguan).
     * @return array<self>
     */
    public static function singleTanggalCases(): array
    {
        return [
            self::Sekali,
            self::Harian,
            self::Mingguan,
            self::BiWeekly,
            self::DuaMingguan,
        ];
    }

    /**
     * Mendapatkan array nilai integer dari kumpulan cases.
     */
    public static function values(array $cases): array
    {
        return array_map(fn($case) => $case instanceof self ? $case->value : (int) $case, $cases);
    }

    /**
     * Nilai integer untuk seluruh multi-tanggal.
     */
    public static function multiTanggalValues(): array
    {
        return self::values(self::multiTanggalCases());
    }

    /**
     * Nilai integer untuk seluruh single-tanggal.
     */
    public static function singleTanggalValues(): array
    {
        return self::values(self::singleTanggalCases());
    }

    /**
     * Menentukan apakah frekuensi ini menggunakan multi-tanggal (Bulanan, 2 Bulanan, Kuartal)
     */
    public function isMultiTanggal(): bool
    {
        return match ($this) {
            self::Bulanan,
            self::Bulan2,
            self::Kuartal => true,
            default => false,
        };
    }

    /**
     * Menentukan apakah frekuensi ini menggunakan single-tanggal (Sekali, Harian, Mingguan, BiWeekly, DuaMingguan)
     */
    public function isSingleTanggal(): bool
    {
        return !$this->isMultiTanggal();
    }

    /**
     * Cek apakah value frekuensi (int/string/Enum) bertipe multi tanggal.
     */
    public static function isMultiTanggalValue(mixed $value): bool
    {
        $enum = self::fromValue($value);
        return $enum ? $enum->isMultiTanggal() : false;
    }

    /**
     * Cek apakah value frekuensi (int/string/Enum) bertipe single tanggal.
     */
    public static function isSingleTanggalValue(mixed $value): bool
    {
        $enum = self::fromValue($value);
        return $enum ? $enum->isSingleTanggal() : true;
    }
}
