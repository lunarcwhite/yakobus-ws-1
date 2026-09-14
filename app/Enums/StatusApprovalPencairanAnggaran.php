<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusApprovalPencairanAnggaran: int implements HasColor, HasLabel
{
    case PENDING = 0;
    case DIAJUKAN_KE_FINANCE = 1;
    case DIAPPROVE_FINANCE = 2;
    case DIREJECT_FINANCE = 3;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::PENDING => 'Draft',
            self::DIAJUKAN_KE_FINANCE => 'Submitted to Finance',
            self::DIAPPROVE_FINANCE => 'Approved by Finance',
            self::DIREJECT_FINANCE => 'Rejected by Finance',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::PENDING => 'gray',
            self::DIAJUKAN_KE_FINANCE => 'info',
            self::DIAPPROVE_FINANCE => 'success',
            self::DIREJECT_FINANCE => 'danger',
        };
    }

    public static function canEdit(): array
    {
        return [
            self::PENDING,
            self::DIREJECT_FINANCE,
        ];
    }

    public function isCanEdit(): bool
    {
        return in_array($this, self::canEdit());
    }

    public static function approvedCases(): array
    {
        return [
            self::DIAPPROVE_FINANCE,
        ];
    }

    public static function approvedValues(): array
    {
        return self::values(self::approvedCases());
    }

    public function isApproved(): bool
    {
        return in_array($this, self::approvedCases(), true);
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

    /**
     * Safely resolve mixed value (int/string/Enum) to StatusApprovalPencairanAnggaran instance.
     */
    public static function fromValue(mixed $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return self::tryFrom((int) $value);
    }

    public static function values(array $cases): array
    {
        return array_map(fn($case) => $case instanceof self ? $case->value : (int) $case, $cases);

        //penggunaan di query
        //->whereIn('status_approval', StatusApproval::values(StatusApproval::conflictBlockers()))
    }

    public static function getBatasWaktuSubmit(?string $jenisPencairan): int
    {
        return match ($jenisPencairan) {
            'Transfer Langsung', 'Transfer PIC' => 1,
            default => 3, // Cash
        };
    }
}
