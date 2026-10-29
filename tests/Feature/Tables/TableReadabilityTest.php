<?php

use App\Filament\Tables\TableReadability;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Livewire;
use Tests\Fixtures\ReadableTableComponent;

it('keeps supporting data available through the column chooser and preserves record and header actions', function () {
    $test = Livewire::test(ReadableTableComponent::class)
        ->assertSee('Project Alpha')
        ->assertSee('table-readable-text', escape: false)
        ->assertDontSee('draft')
        ->assertSee('Pemeliharaan')
        ->assertSee('Export PDF');

    $state = $test->get('tableColumns');
    foreach ($state as &$column) {
        if ($column['name'] === 'status') {
            $column['isToggled'] = true;
        }
    }
    unset($column);

    $test->call('applyTableColumnManager', $state)
        ->assertSee('draft')
        ->callTableAction('inspect', 'beta')
        ->assertSet('selectedRecord', 'Project Beta')
        ->callTableAction('sync')
        ->assertSet('syncCount', 1);
});

it('preserves existing visibility authorization, formatting, links and CSS attributes', function () {
    $component = new ReadableTableComponent;
    $column = TextColumn::make('reference')->hidden()->searchable()->sortable()
        ->formatStateUsing(fn ($state) => "Invoice {$state}")
        ->url('/invoice/42')->extraAttributes(['data-original' => 'retained']);
    $table = Table::make($component)->columns([$column]);

    TableReadability::apply($table, ['reference'], ['reference']);

    expect($column->isHidden())->toBeTrue()
        ->and($column->isToggleable())->toBeFalse()
        ->and($column->isSearchable())->toBeTrue()
        ->and($column->isSortable())->toBeTrue()
        ->and($column->formatState('42'))->toBe('Invoice 42')
        ->and($column->getUrl())->toBe('/invoice/42')
        ->and($column->getExtraAttributes())->toMatchArray(['data-original' => 'retained']);
});

it('rejects misspelled column profiles instead of silently ignoring them', function () {
    $component = new ReadableTableComponent;
    TableReadability::apply($component->table(Table::make($component)), ['missing']);
})->throws(InvalidArgumentException::class, 'Unknown readability column: missing');

it('does not change tables that have not opted into the presentation', function () {
    $component = new \Tests\Fixtures\HeaderActionsComponent;
    $table = $component->table(Table::make($component));
    expect($table->getColumn('status')->isToggleable())->toBeFalse()
        ->and($table->getColumn('name')->getExtraAttributes())->toBe([]);
});


it('constructs each opted-in finance table using its real columns', function (string $class, string $method) {
    // Constructors read reference lists; use the original migrations, with no invented columns.
    foreach ([
        '2025_11_04_062103_create_organizations_table.php',
        '2025_11_05_085843_create_employees_table.php',
        '2025_11_06_041803_create_perans_table.php',
        '2025_11_06_041903_create_darcis_table.php',
        '2026_05_12_111218_create_group_ceks_table.php',
    ] as $migration) {
        (require database_path('migrations/'.$migration))->up();
    }
    $user = Mockery::mock(\App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => count(array_intersect((array) $roles, ['KEUANGAN'])) > 0);
    $user->shouldReceive('hasAnyRole')->andReturnUsing(fn ($roles) => count(array_intersect((array) $roles, ['KEUANGAN'])) > 0);
    $user->shouldReceive('organizationId')->andReturn(null);
    $user->shouldReceive('organizationIds')->andReturn([]);
    $this->actingAs($user);

    $component = new ReadableTableComponent;
    $table = Table::make($component);
    $table = (new ReflectionMethod($class, $method))->isStatic()
        ? $class::$method($table)
        : (new $class)->$method($table);

    expect($table->getColumns())->not->toBeEmpty();
})->with([
    [\App\Filament\Pages\Anggaran\PengambilanDana::class, 'table'],
    [\App\Filament\Pages\Anggaran\TransferPengajuan::class, 'table'],
    [\App\Filament\Pages\Event\ApprovalEvent::class, 'table'],
    [\App\Filament\Pages\Event\ApprovalLpj::class, 'table'],
    [\App\Filament\Pages\Honor\ApprovalHonorKeuangan::class, 'table'],
    [\App\Filament\Pages\Honor\RekapHonorPerUnit::class, 'table'],
    [\App\Filament\Pages\Penerimaan\TransferCashIn::class, 'table'],
    [\App\Filament\Pages\Penerimaan\TransferDefisit::class, 'table'],
    [\App\Filament\Resources\AnggaranProgramKerjas\Tables\AnggaranProgramKerjasTable::class, 'configure'],
    [\App\Filament\Resources\BuktiPenerimaans\Tables\BuktiPenerimaansTable::class, 'configure'],
    [\App\Filament\Resources\BuktiPengeluarans\Tables\BuktiPengeluaransTable::class, 'configure'],
    [\App\Filament\Resources\CashIns\Tables\CashInsTable::class, 'configure'],
    [\App\Filament\Resources\Defisits\Tables\DefisitsTable::class, 'configure'],
    [\App\Filament\Resources\Ekstrakurikulers\Tables\EkstrakurikulersTable::class, 'configure'],
    [\App\Filament\Resources\FeeTransports\FeeTransportResource::class, 'table'],
    [\App\Filament\Resources\GroupCeks\Tables\GroupCeksTable::class, 'configure'],
    [\App\Filament\Resources\HonorEkskurs\Tables\HonorEkskursTable::class, 'configure'],
    [\App\Filament\Resources\HonorNonEkskurs\Tables\HonorNonEkskursTable::class, 'configure'],
    [\App\Filament\Resources\MasterFeeBinaPrestasiAkademiks\MasterFeeBinaPrestasiAkademikResource::class, 'table'],
    [\App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\MasterFeeBinaPrestasiNonAkademikResource::class, 'table'],
    [\App\Filament\Resources\MasterFeePendalamanMateris\MasterFeePendalamanMateriResource::class, 'table'],
    [\App\Filament\Resources\MessageTemplates\Tables\MessageTemplatesTable::class, 'configure'],
    [\App\Filament\Resources\PengajuanPencairanAnggarans\Tables\PengajuanPencairanAnggaransTable::class, 'configure'],
    [\App\Filament\Resources\ProgramKerjaInvestasis\ProgramKerjaInvestasiResource::class, 'table'],
    [\App\Filament\Resources\ProgramKerjas\Tables\ProgramKerjasTable::class, 'configure'],
    [\App\Filament\Resources\RekapHonorPerOrangs\Tables\RekapHonorPerOrangsTable::class, 'configure'],
    [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Tables\TanggalFrekuensiPelaksanaanProjectsTable::class, 'configure'],
    [\App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable::class, 'configure'],
    [\App\Filament\Widgets\Keuangan\FinanceBudgetedEventsWidget::class, 'table'],
    [\App\Filament\Widgets\Keuangan\FinanceLpjApprovalWidget::class, 'table'],
]);
