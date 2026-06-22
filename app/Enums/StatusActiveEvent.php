<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusActiveEvent: int implements HasColor, HasLabel
{
    case ACTIVE = 1;
    case NEED_APPROVAL = 2;
    case NON_ACTIVE = 0;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::ACTIVE => 'Aktif',
            self::NEED_APPROVAL => 'Diajukan Nonaktif',
            self::NON_ACTIVE => 'Nonaktif',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::ACTIVE => 'success',
            self::NEED_APPROVAL => 'warning',
            self::NON_ACTIVE => 'danger',
        };
    }
}
