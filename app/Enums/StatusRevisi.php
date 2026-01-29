<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusRevisi: int implements HasLabel, HasColor
{
    case Nonaktif = 0;
    case Aktif = 1;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Nonaktif => 'Nonaktif',
            self::Aktif => 'Aktiv',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Nonaktif => 'info',
            self::Aktif => 'danger',
        };
    }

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
