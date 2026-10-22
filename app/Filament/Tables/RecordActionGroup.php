<?php

namespace App\Filament\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;

/** A nested empty group is not an available record action. */
class RecordActionGroup extends ActionGroup
{
    public function toEmbeddedHtml(): string
    {
        $visible = $this->visibleActions($this);

        if (count($visible) === 1) {
            return $visible[0]->getClone()
                ->record($visible[0]->getRecord())
                ->table($this->getTable())
                ->group(null)
                ->button()
                ->toHtml();
        }

        return parent::toEmbeddedHtml();
    }

    /** @return array<Action> */
    private function visibleActions(ActionGroup $group): array
    {
        $visible = [];
        foreach ($group->getActions() as $action) {
            if ($action->isHidden()) {
                continue;
            }

            if ($action instanceof ActionGroup) {
                array_push($visible, ...$this->visibleActions($action));
            } else {
                $visible[] = $action;
            }
        }

        return $visible;
    }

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
