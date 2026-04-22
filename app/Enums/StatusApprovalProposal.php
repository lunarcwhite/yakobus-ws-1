<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusApprovalProposal: int implements HasColor, HasLabel
{
    case DIAJUKAN = 0;
    case DIAPPROVE = 1;
    case DIREVIEW = 2;
    case DIREJECT = 3;


    public function getLabel(): ?string
    {
        return match ($this) {
            self::DIAJUKAN => 'Diajukan',
            self::DIAPPROVE => 'Approved',
            self::DIREVIEW => 'Direview',
            self::DIREJECT => 'Direject',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::DIAJUKAN => 'info',
            self::DIAPPROVE => 'success',
            self::DIREVIEW => 'primary',
            self::DIREJECT => 'danger',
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
