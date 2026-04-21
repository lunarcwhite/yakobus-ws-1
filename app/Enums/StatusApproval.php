<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusApproval: int implements HasColor, HasLabel
{
    case PENDING = 0;
    case DIAPPROVE_KEPALA_UNIT = 1;
    case DIREJECT_KEPALA_UNIT = 2;
    case DIAJUKAN = 3;
    case DIAJUKAN_KE_PLH = 4;
    case DIREJECT_PLH = 5;
    case DIAPPROVE_PLH = 6;
    case DIAJUKAN_KE_FINANCE = 7;
    case DIAPPROVE_FINANCE = 8;
    case DIREJECT_FINANCE = 9;


    public function getLabel(): ?string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::DIAPPROVE_KEPALA_UNIT => 'Approved oleh Kepala Unit',
            self::DIREJECT_KEPALA_UNIT => 'Direject oleh Kepala Unit',
            self::DIAJUKAN => 'Diajukan',
            self::DIAJUKAN_KE_PLH => 'Diajukan ke Executive Director',
            self::DIREJECT_PLH => 'Direject oleh Executive Director',
            self::DIAPPROVE_PLH => 'Approved oleh Executive Director',
            self::DIAJUKAN_KE_FINANCE => 'Diajukan ke Finance and Operation',
            self::DIAPPROVE_FINANCE => 'Approved oleh Finance and Operation',
            self::DIREJECT_FINANCE => 'Direject oleh Finance and Operation',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::PENDING => 'gray',
            self::DIAPPROVE_KEPALA_UNIT, self::DIAPPROVE_PLH, self::DIAPPROVE_FINANCE => 'success',
            self::DIREJECT_KEPALA_UNIT, self::DIREJECT_PLH, self::DIREJECT_FINANCE => 'danger',
            self::DIAJUKAN, self::DIAJUKAN_KE_PLH, self::DIAJUKAN_KE_FINANCE => 'info',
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

    public static function hiddenForEditable(): array
    {
        return [
            StatusApproval::DIAJUKAN,
            StatusApproval::DIAPPROVE_KEPALA_UNIT,
            StatusApproval::DIAJUKAN_KE_PLH,
            StatusApproval::DIAPPROVE_PLH,
        ];
    }

    public static function showForEditable(): array
    {
        return [
            StatusApproval::PENDING,
            StatusApproval::DIREJECT_KEPALA_UNIT,
            StatusApproval::DIREJECT_PLH,
        ];
    }

    public static function showInApprovalKepalaUnit(): array
    {
        return [
            // StatusApproval::DIREJECT_KEPALA_UNIT,
            // StatusApproval::DIREJECT_PLH,
            StatusApproval::DIAPPROVE_KEPALA_UNIT,
            StatusApproval::DIAJUKAN,
        ];
    }

    public static function showInRejectedNotification()
    {
        return [
            StatusApproval::DIREJECT_KEPALA_UNIT,
            StatusApproval::DIREJECT_PLH,
        ];
    }

    public static function showInDashboardRejectedWarning()
    {
        return [
            StatusApproval::DIREJECT_PLH,
        ];
    }

    public static function showInApprovalPLH(): array
    {
        return [
            StatusApproval::DIREJECT_KEPALA_UNIT,
            StatusApproval::DIREJECT_PLH,
            StatusApproval::DIAPPROVE_KEPALA_UNIT,
            StatusApproval::DIAJUKAN,
        ];
    }

    public static function canCalculateAnggaran(): array
    {
        return [
            StatusApproval::DIAJUKAN_KE_PLH,
            StatusApproval::DIAPPROVE_PLH,
            StatusApproval::DIAPPROVE_KEPALA_UNIT,
            StatusApproval::DIAJUKAN,
        ];
    }

    public static function allStatus(): array
    {
        return [
            StatusApproval::DIAJUKAN_KE_PLH,
            StatusApproval::DIAPPROVE_PLH,
            StatusApproval::DIAPPROVE_KEPALA_UNIT,
            StatusApproval::DIAJUKAN,
            StatusApproval::DIREJECT_KEPALA_UNIT,
            StatusApproval::DIREJECT_PLH,
            StatusApproval::PENDING,
        ];
    }

    public static function conflictBlockers(): array
    {
        return [
            StatusApproval::DIAJUKAN_KE_PLH,
            StatusApproval::DIAPPROVE_PLH,
            StatusApproval::DIAPPROVE_KEPALA_UNIT,
            StatusApproval::DIAJUKAN,
        ];
    }

    public static function values(array $cases): array
    {
        return array_map(fn($case) => $case->value, $cases);

        //penggunaan di query
        //->whereIn('status_approval', StatusApproval::values(StatusApproval::conflictBlockers()))
    }
}
