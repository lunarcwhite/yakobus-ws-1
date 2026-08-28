<?php

namespace Tests\Unit;

use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Tests\TestCase;

class FilamentDeleteActionNullSafetyTest extends TestCase
{
    /**
     * Di Filament v4, DeleteAction, RestoreAction, dan ForceDeleteAction
     * dikonfigurasi secara global di AppServiceProvider agar closure hidden/visible
     * dapat dievaluasi secara aman (null-safe) tanpa melempar:
     * TypeError: Argument #1 ($record) must be of type Illuminate\Database\Eloquent\Model, null given
     */
    public function test_delete_action_evaluates_hidden_safely_when_record_is_null(): void
    {
        $deleteAction = DeleteAction::make();
        $this->assertFalse($deleteAction->isHidden(), 'DeleteAction should evaluate isHidden without TypeError when record is null');
    }

    public function test_restore_action_evaluates_visible_safely_when_record_is_null(): void
    {
        $restoreAction = RestoreAction::make();
        $this->assertFalse($restoreAction->isVisible(), 'RestoreAction should evaluate isVisible without TypeError when record is null');
    }

    public function test_force_delete_action_evaluates_visible_safely_when_record_is_null(): void
    {
        $forceDeleteAction = ForceDeleteAction::make();
        $this->assertFalse($forceDeleteAction->isVisible(), 'ForceDeleteAction should evaluate isVisible without TypeError when record is null');
    }
}
