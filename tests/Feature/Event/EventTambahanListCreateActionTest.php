<?php

use App\Filament\Resources\PengajuanEventTambahans\Pages\ListPengajuanEventTambahans;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanSchema.php');

test('list entry opens the project picker and redirects to the selected project form', function () {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $fixture['user']->organizations()->sync([$fixture['org']->id]);
    $fixture['user']->givePermissionTo(Permission::findOrCreate('ViewAny:ProgramKerja', 'web'));
    $this->actingAs($fixture['user']);
    Livewire::test(ListPengajuanEventTambahans::class)
        ->assertActionVisible('buatEventTambahan')
        ->mountAction('buatEventTambahan')->assertActionMounted('buatEventTambahan')
        ->setActionData(['id_program_kerja' => $fixture['pk']->id])->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertRedirect(ProgramKerjaResource::getUrl('ajukan-event-tambahan', ['record' => $fixture['pk']]));
    expect(\App\Models\PengajuanEventTambahan::count())->toBe(0);
});

test('project picker rejects a forged foreign project selection', function () {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $fixture['user']->givePermissionTo(Permission::findOrCreate('ViewAny:ProgramKerja', 'web'));
    $this->actingAs($fixture['user']);
    Livewire::test(ListPengajuanEventTambahans::class)
        ->callAction('buatEventTambahan', data: ['id_program_kerja' => $fixture['pk']->id])
        ->assertHasActionErrors(['id_program_kerja']);
});

test('reviewers do not see the create submission entry', function () {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('PLH');
    $this->actingAs($fixture['user']);
    $page = Livewire::test(ListPengajuanEventTambahans::class)->assertActionHidden('buatEventTambahan')
        ->assertSee('Budget');
    $column = $page->instance()->getTable()->getColumn('anggaran_sum_total_budget_line');
    expect($column->formatState(325000))->toBe('Rp 325.000')
        ->and($column->formatState(325000.25))->toBe('Rp 325.000,25');
});
