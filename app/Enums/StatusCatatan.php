<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusCatatan: int implements HasLabel, HasColor
{
    case AKTIF = 1;
    case TIDAK_AKTIF = 0;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::AKTIF => 'Aktiv',
            self::TIDAK_AKTIF => 'Tidak aktiv',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::AKTIF => 'info',
            self::TIDAK_AKTIF => 'gray',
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
