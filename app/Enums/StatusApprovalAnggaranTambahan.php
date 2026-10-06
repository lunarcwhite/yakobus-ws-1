<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusApprovalAnggaranTambahan: int implements HasColor, HasLabel
{
    case PENDING = 0;
    case DIAJUKAN_KE_KEPALA_UNIT = 1;
    case DIAJUKAN_KE_EXECUTIVE_DIRECTOR = 2;
    case DIAPPROVE_EXECUTIVE_DIRECTOR = 3;
    case DIREJECT_KEPALA_UNIT = 4;
    case DIREJECT_EXECUTIVE_DIRECTOR = 5;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::PENDING => 'Draft',
            self::DIAJUKAN_KE_KEPALA_UNIT => 'Menunggu Review Kepala Unit',
            self::DIAJUKAN_KE_EXECUTIVE_DIRECTOR => 'Menunggu Approval ED',
            self::DIAPPROVE_EXECUTIVE_DIRECTOR => 'Disetujui ED',
            self::DIREJECT_KEPALA_UNIT => 'Ditolak Kepala Unit',
            self::DIREJECT_EXECUTIVE_DIRECTOR => 'Ditolak ED',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::PENDING => 'gray',
            self::DIAJUKAN_KE_KEPALA_UNIT, self::DIAJUKAN_KE_EXECUTIVE_DIRECTOR => 'warning',
            self::DIAPPROVE_EXECUTIVE_DIRECTOR => 'success',
            self::DIREJECT_KEPALA_UNIT, self::DIREJECT_EXECUTIVE_DIRECTOR => 'danger',
        };
    }

    public static function canEdit(): array
    {
        return [
            self::PENDING,
            self::DIREJECT_KEPALA_UNIT,
            self::DIREJECT_EXECUTIVE_DIRECTOR,
        ];
    }

    public function isCanEdit(): bool
    {
        return in_array($this, self::canEdit(), true);
    }

    public function isApproved(): bool
    {
        return $this === self::DIAPPROVE_EXECUTIVE_DIRECTOR;
    }

    public function isRejected(): bool
    {
        return in_array($this, [self::DIREJECT_KEPALA_UNIT, self::DIREJECT_EXECUTIVE_DIRECTOR], true);
    }
}
