<?php

namespace App\Enums;

// use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusFrekuensi: int implements HasLabel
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
        if ($value instanceof self) {
            return $value->isMultiTanggal();
        }

        if (is_null($value)) {
            return false;
        }

        $enum = self::tryFrom((int) $value);
        return $enum ? $enum->isMultiTanggal() : false;
    }

    /**
     * Cek apakah value frekuensi (int/string/Enum) bertipe single tanggal.
     */
    public static function isSingleTanggalValue(mixed $value): bool
    {
        if ($value instanceof self) {
            return $value->isSingleTanggal();
        }

        if (is_null($value)) {
            return false;
        }

        $enum = self::tryFrom((int) $value);
        return $enum ? $enum->isSingleTanggal() : false;
    }
}
