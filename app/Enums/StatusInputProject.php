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
            self::Utama => 'Primary',
            self::Tambahan => 'Additional',
            self::DiInputExecutiveDirector => 'Inputted by Executive Director (ED)',
        };
    }

    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($status) => [
            $status->value => $status->getLabel()
        ])->toArray();
    }
}
