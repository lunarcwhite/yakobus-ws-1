<?php

use App\Filament\Resources\ProgramKerjas\Pages\AjukanEventTambahan;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use Livewire\Livewire;

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanSchema.php');

test('foreign unit cannot open the additional event submission page', function () {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $fixture['user']->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('ViewAny:ProgramKerja', 'web'));
    $this->actingAs($fixture['user']);
    $this->get(ProgramKerjaResource::getUrl('ajukan-event-tambahan', ['record' => $fixture['pk']]))->assertNotFound();
});

test('submission page rechecks permission when saving', function () {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $fixture['user']->organizations()->sync([$fixture['org']->id]);
    $fixture['user']->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('ViewAny:ProgramKerja', 'web'));
    $this->actingAs($fixture['user']);
    $page = Livewire::test(AjukanEventTambahan::class, ['record' => $fixture['pk']->id])->assertSuccessful();
    $fixture['user']->organizations()->sync([]);
    $fixture['user']->unsetRelation('organizations');
    $page->call('save')->assertForbidden();
});

test('unapproved project cannot open the additional event submission page', function () {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $fixture['user']->organizations()->sync([$fixture['org']->id]);
    $fixture['pk']->update(['status_approval' => \App\Enums\StatusApproval::DIAJUKAN]);
    $fixture['user']->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('ViewAny:ProgramKerja', 'web'));
    $this->actingAs($fixture['user']);
    Livewire::test(AjukanEventTambahan::class, ['record' => $fixture['pk']->id])->assertForbidden();
});
