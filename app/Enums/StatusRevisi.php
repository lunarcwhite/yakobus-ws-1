<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusRevisi: int implements HasColor, HasLabel
{
    case Nonaktif = 0;
    case Aktif = 1;

    case CatatanExecutiveDirector = 2;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Nonaktif => 'Inactive',
            self::Aktif => 'Active',
            self::CatatanExecutiveDirector => 'Notes from Executive Director (ED)',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Nonaktif => 'info',
            self::Aktif => 'danger',
            self::CatatanExecutiveDirector => 'warning',
        };
    }

    /**
     * Helper untuk mendapatkan opsi di Select Filter atau Form
     */
    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($status) => [
            $status->value => $status->getLabel(),
        ])->toArray();
    }
}
