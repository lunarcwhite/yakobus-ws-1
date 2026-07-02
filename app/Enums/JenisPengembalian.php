<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum JenisPengembalian: int implements HasColor, HasLabel
{
    case CASH = 1;
    case TRANSFER = 2;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::CASH => 'Cash',
            self::TRANSFER => 'Transfer',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::CASH => 'success',
            self::TRANSFER => 'info',
        };
    }

    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($status) => [
            $status->value => $status->getLabel(),
        ])->toArray();
    }
}
