<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReviewNoteStatus: string implements HasColor, HasLabel
{
    case OPEN = 'open';
    case RESOLVED = 'resolved';
    case ARCHIVED = 'archived';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::OPEN => 'Menunggu Respon',
            self::RESOLVED => 'Selesai / Disetujui',
            self::ARCHIVED => 'Arsip',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::OPEN => 'danger',
            self::RESOLVED => 'success',
            self::ARCHIVED => 'gray',
        };
    }

    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($status) => [
            $status->value => $status->getLabel(),
        ])->toArray();
    }
}
