<?php

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Tables\Table;
use Livewire\Livewire;
use Tests\Fixtures\HeaderActionsComponent;

it('preserves header registration, confirmation, destinations and primary buttons', function () {
    $component = new HeaderActionsComponent;
    $table = $component->table(Table::make($component));
    [$create, $menu, $export] = $table->getHeaderActions();

    expect($create->getName())->toBe('create')
        ->and($menu)->toBeInstanceOf(ActionGroup::class)
        ->and($menu->getLabel())->toBe('Pemeliharaan')
        ->and($menu->getTriggerView())->toBe(ActionGroup::BUTTON_VIEW)
        ->and($menu->getDropdownPlacement())->toBe('bottom-end')
        ->and($menu->hasDropdownTeleport())->toBeTrue()
        ->and($table->getAction('sync'))->toBe($menu->getFlatActions()['sync'])
        ->and($table->getAction('sync')->getView())->toBe(Action::GROUPED_VIEW)
        ->and($table->getAction('sync')->isConfirmationRequired())->toBeTrue()
        ->and($table->getAction('sync')->getColor())->toBe('warning')
        ->and($export->getUrl())->toBe('/header-export?unit=42')
        ->and($export->shouldOpenUrlInNewTab())->toBeTrue();

    $component->allowMaintenance = false;
    expect($menu->isHidden())->toBeTrue();
    $component->allowMaintenance = true;
    $component->syncCount = 1;
    expect($menu->isVisible())->toBeTrue()
        ->and($table->getAction('sync')->isDisabled())->toBeTrue();
});

it('renders the header menu and calls its original handler through Livewire', function () {
    Livewire::test(HeaderActionsComponent::class)
        ->assertSee('Pemeliharaan')
        ->assertSee('Tambah')
        ->assertSee('Export PDF')
        ->callTableAction('sync')
        ->assertSet('syncCount', 1)
        ->assertTableActionDisabled('sync');

    Livewire::test(HeaderActionsComponent::class, ['allowMaintenance' => false])
        ->assertDontSee('Pemeliharaan')
        ->assertSee('Export PDF')
        ->assertTableActionHidden('sync');
});

it('groups the real project maintenance actions while retaining the PDF destination', function () {
    // Only reference lists are queried while constructing the table. Use their
    // original migrations on an isolated SQLite connection, with no fake columns.
    config(['database.connections.header_actions' => [
        'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
    ], 'database.default' => 'header_actions']);
    foreach ([
        '2025_11_04_062103_create_organizations_table.php',
        '2025_11_05_085843_create_employees_table.php',
        '2025_11_06_041803_create_perans_table.php',
        '2025_11_06_041903_create_darcis_table.php',
    ] as $migration) {
        (require database_path('migrations/'.$migration))->up();
    }
    $user = Mockery::mock(\App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturn(true);
    \Illuminate\Support\Facades\Auth::shouldReceive('user')->andReturn($user);
    $component = new HeaderActionsComponent;
    $table = \App\Filament\Resources\ProgramKerjas\Tables\ProgramKerjasTable::configure(Table::make($component));
    $menu = collect($table->getHeaderActions())->first(fn ($action) => $action instanceof ActionGroup);

    expect($menu->getLabel())->toBe('Pemeliharaan')
        ->and(array_keys($menu->getFlatActions()))->toBe([
            'fixBrokenOccurrences', 'syncStatusInputProject', 'syncAnggaranOrganization',
        ]);
    foreach ($menu->getFlatActions() as $name => $action) {
        expect($action->isVisible())->toBeTrue()
            ->and($action->isConfirmationRequired())->toBeTrue()
            ->and($table->getAction($name))->toBe($action);
    }
    expect($table->getAction('export_all_pdf')->getUrl())->toBe(route('export.program-kerja.all'))
        ->and($table->getAction('export_all_pdf')->shouldOpenUrlInNewTab())->toBeTrue();
});

it('groups both real development exports and keeps project creation separate', function () {
    $page = new \App\Filament\Pages\ProgramKerja\PengembanganProject;
    $table = $page->table(Table::make($page));
    [$create, $menu] = $table->getHeaderActions();

    expect($create->getName())->toBe('create')
        ->and($menu->getLabel())->toBe('Ekspor / Cetak')
        ->and(array_keys($menu->getFlatActions()))->toBe(['export_excel', 'cetak_pdf'])
        ->and($table->getAction('cetak_pdf')->getUrl())->toBe(route('program-kerja.cetak-pengembangan-project'))
        ->and($table->getAction('cetak_pdf')->shouldOpenUrlInNewTab())->toBeTrue()
        ->and($table->getAction('export_excel'))->toBeInstanceOf(\pxlrbt\FilamentExcel\Actions\ExportAction::class);
});

it('keeps timeline header controls directly available instead of grouping them', function (string $managerClass, array $names) {
    $manager = new $managerClass;
    $table = $manager->table(Table::make($manager));
    $actions = $table->getHeaderActions();

    expect($actions)->toHaveCount(count($names));
    foreach ($actions as $index => $action) {
        expect($action)->toBeInstanceOf(Action::class)
            ->and($action->getName())->toBe($names[$index])
            ->and($table->getAction($names[$index]))->toBe($action)
            ->and($action->getView())->not->toBe(Action::GROUPED_VIEW);
    }
})->with([
    'planning timeline' => [
        \App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\LinimasaProgramKerjaRelationManager::class,
        ['restore_additional_tasks', 'sync', 'create'],
    ],
    'frequency timeline' => [
        \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\LinimasaEventFrekuensiRelationManager::class,
        ['generate_pelaksanaan_tasks', 'restore_planning_tasks', 'restore_additional_tasks', 'sync', 'sync_status_from_blueprint', 'create'],
    ],
]);
