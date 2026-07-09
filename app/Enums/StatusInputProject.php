<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StatusInputProject: int implements HasLabel
{
    case Utama = 1;
    case Tambahan = 2;
    case DiInputExecutiveDirector = 3;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Utama => 'Utama',
            self::Tambahan => 'Tambahan',
            self::DiInputExecutiveDirector => 'Di input Pelaksana Harian (ED)',
        };
    }

    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($status) => [
            $status->value => $status->getLabel()
        ])->toArray();
    }
}
