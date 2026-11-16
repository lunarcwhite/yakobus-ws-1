<?php

use App\Enums\StatusApproval;
use App\Filament\Resources\ProgramKerjas\Pages\ListProgramKerjas;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\Tables\ProgramKerjasTable;
use Filament\Tables\Table;

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanSchema.php');

test('project table action links to the matching submission page and respects availability', function () {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $fixture['user']->organizations()->sync([$fixture['org']->id]);
    $this->actingAs($fixture['user']);
    $table = ProgramKerjasTable::configure(Table::make(app(ListProgramKerjas::class)));
    $action = $table->getAction('ajukanEventTambahan')->record($fixture['pk']);

    expect($action->getLabel())->toBe('Ajukan Event Tambahan')
        ->and($action->isVisible())->toBeTrue()
        ->and($action->getUrl())->toBe(ProgramKerjaResource::getUrl('ajukan-event-tambahan', ['record' => $fixture['pk']]));

    $fixture['pk']->status_approval = StatusApproval::DIAJUKAN;
    expect($action->isVisible())->toBeFalse();
    $fixture['pk']->status_approval = StatusApproval::DIAPPROVE_PLH;
    $fixture['user']->organizations()->sync([]);
    $fixture['user']->unsetRelation('organizations');
    expect($action->isVisible())->toBeFalse();
});
