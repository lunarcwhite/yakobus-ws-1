<?php

use Filament\Actions\Action;
use Livewire\Livewire;

it('omits the entire action column only when no displayed record has a visible action', function (string $mode, int $buttons, int $cells) {
    $test = Livewire::test(\Tests\Fixtures\OptionalTableActionsComponent::class, ['mode' => $mode])
        ->assertSee('Project Alpha')->assertSee('Project Beta')->assertSee('Tambah');
    $dom = new DOMDocument;
    @$dom->loadHTML($test->html());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//thead/tr/th[normalize-space(.)="Aksi"]')->length)->toBe($cells ? 1 : 0)
        ->and($xpath->query('//tbody/tr/td[last()]//button[normalize-space(.)="Aksi"]')->length)->toBe(0)
        ->and($xpath->query('//tbody/tr/td[last()]//button[normalize-space(.)="Opsional"]')->length)->toBe($buttons)
        ->and($xpath->query('//tbody/tr/td')->length)->toBe($cells ? 6 : 4);
    if ($mode === 'disabled') {
        expect($xpath->query('//tbody/tr/td[last()]//button[@disabled]')->length)->toBe(2);
    }
})->with([
    'no registered actions' => ['none', 0, 0],
    'all nested actions hidden' => ['hidden', 0, 0],
    'only second row visible' => ['mixed', 1, 2],
    'disabled still visible' => ['disabled', 2, 2],
]);

it('reevaluates the column after role changes and retains action registration and handler', function () {
    $test = Livewire::test(\Tests\Fixtures\OptionalTableActionsComponent::class, ['mode' => 'mixed'])
        ->assertSee('Aksi')
        ->set('role', 'PIC')->assertDontSee('Aksi')
        ->set('role', 'ED')->assertSee('Aksi')
        ->callTableAction('optional', 'beta')->assertSet('selectedRecord', 'Project Beta');
    expect($test->instance()->getTable()->getAction('optional'))->toBeInstanceOf(Action::class);
});

it('checks only the displayed page and reevaluates after paging and searching', function () {
    Livewire::test(\Tests\Fixtures\OptionalTableActionsComponent::class, ['mode' => 'mixed', 'paginate' => true])
        ->assertSee('Project Alpha')->assertDontSee('Project Beta')->assertDontSee('Aksi')
        ->call('nextPage')->assertSee('Project Beta')->assertSee('Aksi')
        ->call('previousPage')->assertSee('Project Alpha')->assertDontSee('Aksi');

    Livewire::test(\Tests\Fixtures\OptionalTableActionsComponent::class, ['mode' => 'mixed'])
        ->searchTable('Alpha')->assertDontSee('Aksi')
        ->searchTable('Beta')->assertSee('Aksi')
        ->searchTable('missing')->assertDontSee('Aksi');
});

it('does not load deferred records until requested', function () {
    Livewire::test(\Tests\Fixtures\OptionalTableActionsComponent::class, ['mode' => 'mixed', 'defer' => true])
        ->assertDontSee('Project Alpha')->assertDontSee('Aksi')
        ->call('loadTable')->assertSee('Project Beta')->assertSee('Aksi');
});
