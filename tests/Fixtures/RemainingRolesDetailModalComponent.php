<?php

namespace Tests\Fixtures;

/** Actual Filament modal with the production evaluation view and long fixture labels. */
class RemainingRolesDetailModalComponent extends ModalTableActionsComponent
{
    public function drilldownData(): array
    {
        return RemainingRoleDetailData::evaluation();
    }
}
