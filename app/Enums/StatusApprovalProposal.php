<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusApprovalProposal: int implements HasColor, HasLabel
{
    case DIAJUKAN = 0;
    case DIAPPROVE_KEPALA_UNIT = 1;
    case DIAJUKAN_KE_FINANCE = 2;
    case DIAPPROVE_FINANCE = 3;
    case DIREVIEW_FINANCE = 5;
    case DIREJECT_KEPALA_UNIT = 6;
    case DIREJECT_FINANCE = 7;



    public function getLabel(): ?string
    {
        return match ($this) {
            self::DIAJUKAN => 'Diajukan',
            self::DIAPPROVE_KEPALA_UNIT => 'Diapprove kepela unit',
            self::DIAJUKAN_KE_FINANCE => 'Diajukan ke Finance',
            self::DIAPPROVE_FINANCE => 'Diapprove Finance',
            self::DIREVIEW_FINANCE => 'Direview Finance',
            self::DIREJECT_KEPALA_UNIT => 'Direject Kepala Unit',
            self::DIREJECT_FINANCE => 'Direject Finance'
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::DIAJUKAN, self::DIAJUKAN_KE_FINANCE => 'info',
            self::DIAPPROVE_FINANCE, self::DIAPPROVE_KEPALA_UNIT => 'success',
            self::DIREVIEW_FINANCE => 'primary',
            self::DIREJECT_FINANCE, self::DIREJECT_KEPALA_UNIT => 'danger',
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
