<?php

namespace App\Filament\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Tables\Enums\RecordActionsPosition;

/** Consistent presentation of record actions, without replacing their handlers. */
class Table extends \Filament\Tables\Table
{
    protected ?ActionGroup $recordActionsMenu = null;

    public function getExtraViewData(): array
    {
        return [
            ...parent::getExtraViewData(),
            // Limit presentation to the loaded page; keep the action registry intact.
            'getRecordActions' => fn (): array => $this->getVisiblePageRecordActions(),
        ];
    }

    private function getVisiblePageRecordActions(): array
    {
        $actions = $this->getRecordActions();

        if ($actions === [] || ! $this->isLoaded()) {
            return [];
        }

        foreach ($this->getRecords() as $record) {
            foreach ($actions as $action) {
                if ($action->getClone()->record($record)->isVisible()) {
                    return $actions;
                }
            }
        }

        return [];
    }

    public function pushRecordActions(array|ActionGroup $actions): static
    {
        $this->recordActionsMenu = null;

        parent::pushRecordActions($actions);

        // Group before Filament resolves a mounted action, so its record is bound
        // to the group rather than retained directly on a reusable child action.
        $this->getRecordActions();

        return $this;
    }

    public function getRecordActions(): array
    {
        $actions = parent::getRecordActions();

        if ($actions === []) {
            return [];
        }

        if ($this->recordActionsMenu === null) {
            $this->useDropdownItems($actions);
        }

        $this->recordActionsMenu ??= RecordActionGroup::make($actions)
            ->label('Aksi')
            ->button()
            ->color('gray')
            ->icon('heroicon-m-chevron-down')
            ->iconPosition('after')
            ->dropdownPlacement('bottom-end')
            ->dropdownTeleport()
            ->table($this);

        return [$this->recordActionsMenu];
    }

    /** @param array<Action|ActionGroup> $actions */
    private function useDropdownItems(array $actions): void
    {
        foreach ($actions as $action) {
            $action->grouped();

            if ($action instanceof ActionGroup) {
                $this->useDropdownItems($action->getActions());
            }
        }
    }

    public function getRecordActionsPosition(): RecordActionsPosition
    {
        return ($this->getContentGrid() || $this->hasColumnsLayout())
            ? RecordActionsPosition::AfterContent
            : RecordActionsPosition::AfterCells;
    }

    public function getRecordActionsAlignment(): ?string
    {
        return 'end';
    }

    public function getRecordActionsColumnLabel(): string
    {
        return 'Aksi';
    }
}
