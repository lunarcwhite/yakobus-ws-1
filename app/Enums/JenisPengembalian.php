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

    public function isCash(): bool
    {
        return $this === self::CASH;
    }

    public function isTransfer(): bool
    {
        return $this === self::TRANSFER;
    }


    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($status) => [
            $status->value => $status->getLabel(),
        ])->toArray();
    }

    /**
     * Safely resolve mixed value (int/string/Enum) to JenisPengembalian instance.
     */
    public static function fromValue(mixed $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return self::tryFrom((int) $value);
    }

    public static function values(array $cases): array
    {
        return array_map(fn($case) => $case instanceof self ? $case->value : (int) $case, $cases);
    }
}
