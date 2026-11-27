<?php

namespace App\Enums;

enum StatusPengajuanEventTambahan: string
{
    case DRAF = 'draf';
    case MENUNGGU_KEPALA_UNIT = 'menunggu_kepala_unit';
    case MENUNGGU_ED = 'menunggu_ed';
    case DITOLAK_KEPALA_UNIT = 'ditolak_kepala_unit';
    case DITOLAK_ED = 'ditolak_ed';
    case DISETUJUI = 'disetujui';
    case DIBATALKAN = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::DRAF => 'Draf',
            self::MENUNGGU_KEPALA_UNIT => 'Menunggu Kepala Unit',
            self::MENUNGGU_ED => 'Menunggu Executive Director',
            self::DITOLAK_KEPALA_UNIT => 'Ditolak Kepala Unit',
            self::DITOLAK_ED => 'Ditolak Executive Director',
            self::DISETUJUI => 'Disetujui Executive Director',
            self::DIBATALKAN => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAF, self::DIBATALKAN => 'gray',
            self::MENUNGGU_KEPALA_UNIT, self::MENUNGGU_ED => 'warning',
            self::DITOLAK_KEPALA_UNIT, self::DITOLAK_ED => 'danger',
            self::DISETUJUI => 'success',
        };
    }

    public function canTransitionTo(self $next): bool
    {
        // Cancellation is reserved to the service's explicit SUPER_ADMIN operation.
        if ($next === self::DIBATALKAN) {
            return $this !== self::DIBATALKAN;
        }

        return match ($this) {
            self::DRAF, self::DITOLAK_KEPALA_UNIT, self::DITOLAK_ED => $next === self::MENUNGGU_KEPALA_UNIT,
            self::MENUNGGU_KEPALA_UNIT => in_array($next, [self::MENUNGGU_ED, self::DITOLAK_KEPALA_UNIT, self::DIBATALKAN], true),
            self::MENUNGGU_ED => in_array($next, [self::DISETUJUI, self::DITOLAK_ED, self::DIBATALKAN], true),
            self::DISETUJUI, self::DIBATALKAN => false,
        };
    }
}
