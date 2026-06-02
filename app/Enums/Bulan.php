<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Bulan: int implements HasLabel
{
    case Januari = 1;
    case Februari = 2;
    case Maret = 3;
    case April = 4;
    case Mei = 5;
    case Juni = 6;
    case Juli = 7;
    case Agustus = 8;
    case September = 9;
    case Oktober = 10;
    case November = 11;
    case Desember = 12;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Januari => 'Januari',
            self::Februari => 'Februari',
            self::Maret => 'Maret',
            self::April => 'April',
            self::Mei => 'Mei',
            self::Juni => 'Juni',
            self::Juli => 'Juli',
            self::Agustus => 'Agustus',
            self::September => 'September',
            self::Oktober => 'Oktober',
            self::November => 'November',
            self::Desember => 'Desember',
        };
    }

    /**
     * Mendapatkan opsi untuk select dropdown
     */
    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($bulan) => [
            $bulan->value => $bulan->getLabel()
        ])->toArray();
    }

    /**
     * Mendapatkan nama bulan dari integer
     */
    public static function fromInt(int $bulan): string
    {
        return self::tryFrom($bulan)?->getLabel() ?? '-';
    }
}
