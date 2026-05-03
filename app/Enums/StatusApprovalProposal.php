<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusApprovalProposal: int implements HasColor, HasLabel
{
    case DIAJUKAN = 0;
    case DIAPPROVE_FINANCE = 1;
    case DIAJUKAN_KE_FINANCE = 2;
    case DIREJECT_KEPALA_UNIT = 3;
    case DIREJECT_FINANCE = 4;
    case DIAJUKAN_KE_FINANCE_OLEH_UNIT = 5;
    case DIAPPROVE_KEPALA_UNIT = 6;
    case DIAPPROVE_UNIT = 7;



    public function getLabel(): ?string
    {
        return match ($this) {
            self::DIAJUKAN => 'Diajukan',
            self::DIAJUKAN_KE_FINANCE => 'Diajukan ke Finance',
            self::DIAPPROVE_FINANCE => 'Diapprove Finance',
            self::DIAPPROVE_KEPALA_UNIT => 'Diapprove Kepala Unit',
            self::DIAPPROVE_UNIT => 'Diapprove Unit',
            self::DIREJECT_KEPALA_UNIT => 'Direject Kepala Unit',
            self::DIREJECT_FINANCE => 'Direject Finance',
            self::DIAJUKAN_KE_FINANCE_OLEH_UNIT => 'Diajukan oleh Unit'
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::DIAJUKAN, self::DIAJUKAN_KE_FINANCE, self::DIAJUKAN_KE_FINANCE_OLEH_UNIT => 'info',
            self::DIAPPROVE_FINANCE, self::DIAPPROVE_KEPALA_UNIT, self::DIAPPROVE_UNIT => 'success',
            self::DIREJECT_FINANCE, self::DIREJECT_KEPALA_UNIT => 'danger',
        };
    }

    public static function pendingFinance(): array
    {
        return [
            self::DIAJUKAN_KE_FINANCE,
            self::DIAJUKAN_KE_FINANCE_OLEH_UNIT,
        ];
    }

    public function isPendingFinance(): bool
    {
        return in_array($this, self::pendingFinance());
    }

    public static function rejected(): array
    {
        return [
            self::DIREJECT_KEPALA_UNIT,
            self::DIREJECT_FINANCE,
        ];
    }

    public function isRejected(): bool
    {
        return in_array($this, self::rejected());
    }

    public static function approvedOrAdvancedKU(): array
    {
        return [
            self::DIAPPROVE_KEPALA_UNIT,
            self::DIAPPROVE_UNIT,
            self::DIAPPROVE_FINANCE,
            self::DIAJUKAN_KE_FINANCE,
            self::DIAJUKAN_KE_FINANCE_OLEH_UNIT,
        ];
    }

    public function isApprovedOrAdvancedKU(): bool
    {
        return in_array($this, self::approvedOrAdvancedKU());
    }

    public static function readyForPersiapan(): array
    {
        return [
            self::DIAPPROVE_KEPALA_UNIT,
            self::DIAPPROVE_UNIT,
            self::DIAPPROVE_FINANCE,
        ];
    }

    public function isReadyForPersiapan(): bool
    {
        return in_array($this, self::readyForPersiapan());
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
