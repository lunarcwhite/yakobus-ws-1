<?php

use App\Filament\Tables\Table as ApplicationTable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Livewire\Livewire;
use Tests\Fixtures\TableActionsComponent;

it('groups even explicitly left-positioned actions on the right and preserves their registration', function () {
    $component = new TableActionsComponent;
    $table = $component->table(Table::make($component));

    expect($table)->toBeInstanceOf(ApplicationTable::class)
        ->and($table->getRecordActionsPosition())->toBe(RecordActionsPosition::AfterCells)
        ->and($table->getRecordActionsAlignment())->toBe('end');

    $menu = $table->getRecordActions()[0];
    expect($menu)->toBeInstanceOf(ActionGroup::class)
        ->and($menu->getLabel())->toBe('Aksi')
        ->and($menu->getTriggerView())->toBe(ActionGroup::BUTTON_VIEW)
        ->and($menu->getDropdownPlacement())->toBe('bottom-end')
        ->and($menu->hasDropdownTeleport())->toBeTrue()
        ->and(array_keys($menu->getFlatActions()))->toBe(['inspect', 'approve', 'head'])
        ->and($table->getAction('inspect'))->toBe($menu->getFlatActions()['inspect'])
        ->and($menu->getFlatActions()['inspect']->getView())->toBe(Action::GROUPED_VIEW);

    $table->pushRecordActions([Action::make('extra')]);
    expect(array_keys($table->getRecordActions()[0]->getFlatActions()))
        ->toBe(['inspect', 'approve', 'head', 'extra']);

    $table->recordActions([]);
    expect($table->getRecordActions())->toBe([]);
});

it('evaluates record visibility and disabled closures inside the cloned menu', function (string $role) {
    $component = new TableActionsComponent;
    $component->role = $role;
    $table = $component->table(Table::make($component));

    $menu = $table->getRecordActions()[0]->getClone()->record(['name' => 'Alpha', 'status' => 'draft']);
    $actions = $menu->getFlatActions();
    expect($menu->isVisible())->toBeTrue()
        ->and($actions['approve']->isVisible())->toBe($role === 'ED')
        ->and($actions['head']->isVisible())->toBe($role === 'Head')
        ->and($actions['approve']->isDisabled())->toBe($role !== 'ED')
        ->and($actions['approve']->isConfirmationRequired())->toBeTrue();

    $approved = $table->getRecordActions()[0]->getClone()->record(['name' => 'Beta', 'status' => 'approved']);
    expect($approved->getFlatActions()['approve']->isDisabled())->toBeTrue();
})->with(['ED', 'PIC', 'Head']);

it('renders one menu per record and invokes the original action with the selected record', function () {
    $test = Livewire::test(TableActionsComponent::class)
        ->assertSee('Project Alpha')
        ->assertSee('Project Beta');

    $dom = new DOMDocument;
    @$dom->loadHTML($test->html());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//tbody/tr/td[last()]//button[normalize-space(.)="Aksi"]')->length)->toBe(2);

    $test
        ->callTableAction('inspect', 'beta')
        ->assertSet('selectedRecord', 'Project Beta')
        ->callTableAction('inspect', 'alpha')
        ->assertSet('selectedRecord', 'Project Alpha');
});

it('renders the only visible action directly while keeping the original handler', function () {
    $test = Livewire::test(TableActionsComponent::class, ['role' => 'PIC']);
    $dom = new DOMDocument;
    @$dom->loadHTML($test->html());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//tbody/tr/td[last()]//button[normalize-space(.)="Aksi"]')->length)->toBe(0)
        ->and($xpath->query('//tbody/tr/td[last()]//button[normalize-space(.)="Lihat"]')->length)->toBe(2);
    $test->callTableAction('inspect', 'beta')->assertSet('selectedRecord', 'Project Beta')
        ->set('role', 'ED');
    $dom = new DOMDocument;
    @$dom->loadHTML($test->html());
    expect((new DOMXPath($dom))->query('//tbody/tr/td[last()]//button[normalize-space(.)="Aksi"]')->length)->toBe(2);
});

it('keeps rendered row action targets after a raw Livewire action request', function (string $role) {
    $test = Livewire::test(TableActionsComponent::class, ['role' => $role]);
    // Use the request emitted by the browser, without helpers that resolve the menu first.
    $test->call('mountAction', 'inspect', [], ['table' => true, 'recordKey' => 'alpha'])
        ->assertSet('selectedRecord', 'Project Alpha');
    $dom = new DOMDocument;
    @$dom->loadHTML($test->html());
    $xpath = new DOMXPath($dom);
    $beta = $xpath->query('//tbody/tr[contains(.,"Project Beta")]//button[normalize-space(.)="Lihat"]')->item(0);
    expect($beta)->not->toBeNull();
    $handler = $beta->getAttribute('wire:click') . $beta->getAttribute('x-on:click');
    expect($handler)->toContain('beta')->not->toContain('alpha');
    $test->call('mountAction', 'inspect', [], ['table' => true, 'recordKey' => 'beta'])
        ->assertSet('selectedRecord', 'Project Beta');
    @$dom->loadHTML($test->html());
    $alpha = (new DOMXPath($dom))->query('//tbody/tr[contains(.,"Project Alpha")]//button[normalize-space(.)="Lihat"]')->item(0);
    expect($alpha->getAttribute('wire:click') . $alpha->getAttribute('x-on:click'))
        ->toContain('alpha')->not->toContain('beta');
})->with(['ED', 'PIC']);

it('keeps row targets after opening and cancelling a nested confirmation action', function () {
    $test = Livewire::test(TableActionsComponent::class)
        ->call('mountAction', 'approve', [], ['table' => true, 'recordKey' => 'alpha'])
        ->call('unmountAction');
    $dom = new DOMDocument;
    @$dom->loadHTML($test->html());
    $beta = (new DOMXPath($dom))->query('//tbody/tr[contains(.,"Project Beta")]//button[normalize-space(.)="Lihat"]')->item(0);
    expect($beta->getAttribute('wire:click') . $beta->getAttribute('x-on:click'))
        ->toContain('beta')->not->toContain('alpha');
});

it('keeps destination and disabled confirmation semantics on direct action clones', function () {
    $component = new TableActionsComponent;
    $table = Table::make($component)->recordActions([
        Action::make('view')->label('Detail')->url(fn (array $record): string => '/example/'.$record['id'])->openUrlInNewTab(),
    ]);
    $html = $table->getRecordActions()[0]->getClone()->record(['id' => 42])->toHtml();
    expect($html)->toContain('href="/example/42"', 'target="_blank"', 'Detail')
        ->not->toContain('fi-dropdown-trigger');
    expect($table->getAction('view')->getView())->toBe(Action::GROUPED_VIEW);
});

it('hides the menu when every child is hidden and preserves header and bulk actions', function () {
    $component = new TableActionsComponent;
    $table = Table::make($component)
        ->headerActions([Action::make('create')])
        ->toolbarActions([\Filament\Actions\BulkAction::make('export')])
        ->recordActions([Action::make('hidden')->visible(false)]);

    $menu = $table->getRecordActions()[0]->getClone()->record(['name' => 'Alpha']);
    expect($menu->isHidden())->toBeTrue()
        ->and($table->getHeaderActions()[0]->getName())->toBe('create')
        ->and($table->getToolbarActions()[0]->getName())->toBe('export');
});

it('preserves action destinations and custom table menu links', function () {
    $component = new TableActionsComponent;
    $table = Table::make($component)->recordActions([
        Action::make('view')->url(fn (array $record): string => '/example/'.$record['id'])->openUrlInNewTab(),
    ]);
    $action = $table->getRecordActions()[0]->getClone()->record(['id' => 42])->getFlatActions()['view'];
    expect($action->getUrl())->toBe('/example/42')
        ->and($action->shouldOpenUrlInNewTab())->toBeTrue();

    $html = \Illuminate\Support\Facades\Blade::render(
        '<x-table-row-actions><a href="/example/42" target="_blank">Buka</a></x-table-row-actions>'
    );
    expect($html)->toContain('Aksi', 'href="/example/42"', 'target="_blank"', 'popover="auto"');
});

it('renders native popovers within the real drill-down modal focus scope', function () {
    $test = Livewire::test(\Tests\Fixtures\ModalTableActionsComponent::class);
    $test->assertSee('Event Modal 1')->assertSee('Event Modal 8');
    $dom = new DOMDocument;
    @$dom->loadHTML($test->html());
    $xpath = new DOMXPath($dom);
    $modal = '//div[@id="scorecard-actions-regression"]';
    expect($xpath->query($modal.'//td[contains(@class,"table-action-cell")]//*[@popover="auto"]')->length)->toBe(8)
        ->and($xpath->query($modal.'//*[@popover="auto"]//a[@href="#modal-event-3"]')->length)->toBe(1)
        ->and($test->html())->toContain('getBoundingClientRect()', 'hidePopover()', 'togglePopover()');
});
