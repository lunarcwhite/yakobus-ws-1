<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EditableItemAnggaran: int implements HasLabel, HasColor
{
    case No = 0;
    case Yes = 1;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::No => 'No',
            self::Yes => 'Editable',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::No => 'warning',
            self::Yes => 'success',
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
