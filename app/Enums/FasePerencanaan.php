<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FasePerencanaan: int implements HasLabel
{
    case EVENT = 0;
    case PESERTA_EVENT = 1;
    case TUJUAN_EVENT = 2;
    case DAFTAR_PANITIA = 3;
    case DAFTAR_MATERI = 4;
    case DAFTAR_SDM = 5;
    case DAFTAR_KEBUTUHAN = 6;
    case DAFTAR_RUNDOWN = 7;


    public function getLabel(): ?string
    {
        return match ($this) {
            self::EVENT => 'Event project',
            self::PESERTA_EVENT => 'Peserta event',
            self::TUJUAN_EVENT => 'Tujuan event',
            self::DAFTAR_PANITIA => 'Panitia event',
            self::DAFTAR_MATERI => 'Materi event',
            self::DAFTAR_SDM => 'SDM Event',
            self::DAFTAR_KEBUTUHAN => 'Kebutuhan event',
            self::DAFTAR_RUNDOWN => 'Rundown event'
        };
    }


    /**
     * Helper untuk mendapatkan opsi di Select Filter atau Form
     */
    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($status) => [
            $status->value => $status->getLabel(),
        ])->toArray();
    }

    public static function values(array $cases): array
    {
        return array_map(fn($case) => $case->value, $cases);

        //penggunaan di query
        //->whereIn('status_approval', StatusApproval::values(StatusApproval::conflictBlockers()))
    }
}
