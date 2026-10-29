<?php

namespace App\Filament\Actions;

use App\Filament\Tables\HeaderActionGroup;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;

/** Page callers explicitly choose supporting actions; primary actions stay outside. */
final class PageHeaderActionGroup
{
    /** @param array<Action|ActionGroup> $actions */
    public static function make(string $label, array $actions): ActionGroup
    {
        return HeaderActionGroup::make($label, $actions);
    }
}
