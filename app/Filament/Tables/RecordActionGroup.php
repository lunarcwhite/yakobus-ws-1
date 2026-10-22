<?php

namespace App\Filament\Tables;

use Filament\Actions\ActionGroup;

/** A nested empty group is not an available record action. */
class RecordActionGroup extends ActionGroup
{
    public function isHidden(): bool
    {
        return parent::isHidden() || ! $this->hasVisibleChild($this);
    }

    private function hasVisibleChild(ActionGroup $group): bool
    {
        foreach ($group->getActions() as $action) {
            if ($action->isHidden()) {
                continue;
            }

            if (! $action instanceof ActionGroup || $this->hasVisibleChild($action)) {
                return true;
            }
        }

        return false;
    }
}
