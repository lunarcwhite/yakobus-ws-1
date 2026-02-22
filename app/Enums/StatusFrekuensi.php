<?php

namespace App\Enums;

// use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusFrekuensi: int implements HasLabel
{
    case Sekali = 0;
    case Harian = 1;

    case BiWeekly = 4;
    case Mingguan = 2;

    case Bulanan = 3;



    public function getLabel(): ?string
    {
        return match ($this) {
            self::Sekali => 'Sekali Secara Kontinu',
            self::Harian => 'Harian',
            self::BiWeekly => '2 kali seminggu',
            self::Mingguan => 'Mingguan',
            self::Bulanan => 'Bulanan',
        };
    }

    public static function showInForm(): array
    {
        return [
            StatusFrekuensi::Harian,
            StatusFrekuensi::BiWeekly,
            StatusFrekuensi::Mingguan,
            StatusFrekuensi::Bulanan,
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
}
