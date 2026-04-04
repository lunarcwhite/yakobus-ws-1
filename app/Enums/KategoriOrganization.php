<?php

namespace App\Enums;

enum KategoriOrganization: string
{
    case Pendidikan = 'pendidikan';
    case NonPendidikan = 'non_pendidikan';
    case Keuangan = 'keuangan';

    public function label(): string
    {
        return match ($this) {
            self::Pendidikan    => 'Pendidikan',
            self::NonPendidikan => 'Non Pendidikan',
            self::Keuangan => 'Keuangan',
        };
    }

    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($status) => [
            $status->value => $status->label(),
        ])->toArray();
    }
}
