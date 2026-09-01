<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReviewNoteType: string implements HasColor, HasLabel
{
    case REVISION_REJECT = 'revision_reject';
    case SUPERVISORY_NOTE = 'supervisory_note';
    case ITEM_CRITIQUE = 'item_critique';
    case DEACTIVATION_REASON = 'deactivation_reason';
    case GENERAL_NOTE = 'general_note';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::REVISION_REJECT => 'Revisi Wajib',
            self::SUPERVISORY_NOTE => 'Catatan Supervisi',
            self::ITEM_CRITIQUE => 'Catatan Rincian Item',
            self::DEACTIVATION_REASON => 'Alasan Nonaktif',
            self::GENERAL_NOTE => 'Catatan Umum',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::REVISION_REJECT => 'danger',
            self::SUPERVISORY_NOTE => 'warning',
            self::ITEM_CRITIQUE => 'info',
            self::DEACTIVATION_REASON => 'gray',
            self::GENERAL_NOTE => 'gray',
        };
    }

    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($type) => [
            $type->value => $type->getLabel(),
        ])->toArray();
    }
}
