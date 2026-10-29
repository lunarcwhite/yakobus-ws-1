<?php

namespace App\Filament\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;

/** Shared presentation; callers explicitly choose related header actions. */
final class HeaderActionGroup
{
    /** @param array<Action|ActionGroup> $actions */
    public static function make(string $label, array $actions): ActionGroup
    {
        foreach ($actions as $action) {
            $action->grouped();
        }

        return ActionGroup::make($actions)
            ->label($label)
            ->button()
            ->color('gray')
            ->icon('heroicon-m-chevron-down')
            ->iconPosition('after')
            ->dropdownPlacement('bottom-end')
            ->dropdownTeleport();
    }
}
