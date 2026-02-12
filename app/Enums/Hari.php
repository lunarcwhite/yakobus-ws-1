<?php

namespace App\Enums;

// use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Hari: string implements HasLabel
{
    case Senin = "Senin";
    case Selasa = "Selasa";

    case Rabu = "Rabu";

    case Kamis = "Kamis";

    case Jumat = "Jumat";

    case Sabtu = "Sabtu";

    case Minggu = "Minggu";

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Senin => 'Senin',
            self::Selasa => 'Selasa',
            self::Rabu => 'Rabu',
            self::Kamis => 'Kamis',
            self::Jumat => 'Jumat',
            self::Sabtu => 'Sabtu',
            self::Minggu => 'Minggu',
        };
    }

    // public function getColor(): string|array|null
    // {
    //     return match ($this) {
    //         self::No => 'warning',
    //         self::Yes => 'success',
    //     };
    // }

    /**
     * Helper untuk mendapatkan opsi di Select Filter atau Form
     */
    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($status) => [
            $status->value => $status->getLabel()
        ])->toArray();
    }
}
