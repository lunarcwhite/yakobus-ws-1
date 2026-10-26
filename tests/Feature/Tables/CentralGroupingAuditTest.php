<?php

use Livewire\Livewire;
use Tests\Fixtures\CentralGroupingAuditComponent;

it('keeps grouped header arguments and form state separate across openings', function () {
    $test = Livewire::test(CentralGroupingAuditComponent::class)
        ->call('mountAction', 'probeHeader', ['label' => 'First', 'memo' => 'first memo'], ['table' => true]);
    expect($test->instance()->getMountedAction()->getModalHeading())->toBe('Header First');
    $test->assertSet('mountedActions.0.data.memo', 'first memo')
        ->call('unmountAction')
        ->set('unit', 99)
        ->call('mountAction', 'probeHeader', ['label' => 'Second', 'memo' => 'second memo'], ['table' => true])
        ->assertSet('mountedActions.0.data.memo', 'second memo');
    expect($test->instance()->getMountedAction()->getModalHeading())->toBe('Header Second')
        ->and(implode('', $test->effects['partials'] ?? []))->toContain('Header Second')->not->toContain('Header First');
    $test->call('callMountedAction')
        ->assertSet('capturedHeader', ['unit' => 99, 'label' => 'Second', 'memo' => 'second memo'])
        ->assertSee('/audit/export?unit=99', false);
});

it('does not let a record action contaminate a header action or its export parameters', function () {
    $test = Livewire::test(CentralGroupingAuditComponent::class)
        ->call('mountAction', 'inspect', [], ['table' => true, 'recordKey' => 'alpha'])
        ->set('unit', 77)
        ->call('mountAction', 'probeHeader', ['label' => 'After Record', 'memo' => 'header memo'], ['table' => true]);
    expect($test->instance()->getMountedAction()->getRecord())->toBeNull();
    $test->call('callMountedAction')->assertSet('capturedHeader.unit', 77);
    expect($test->instance()->getTable()->getAction('probeExport')->getUrl())->toBe('/audit/export?unit=77')
        ->and($test->instance()->getTable()->getAction('probeExport')->shouldOpenUrlInNewTab())->toBeTrue();
});

it('isolates nested record modal context after cancelling and submitting different rows', function () {
    $test = Livewire::test(CentralGroupingAuditComponent::class)
        ->call('mountAction', 'probeRecord', [], ['table' => true, 'recordKey' => 'alpha'])
        ->call('unmountAction')
        ->call('mountAction', 'probeRecord', [], ['table' => true, 'recordKey' => 'beta']);
    expect($test->instance()->getMountedAction()->getModalHeading())->toBe('Project Beta');
    $test->call('callMountedAction')->assertSet('selectedRecord', 'Project Beta');
    $dom = new DOMDocument;
    @$dom->loadHTML($test->html());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//tbody/tr[contains(.,"Project Alpha")]//a[@href="/audit/record/Project%20Alpha"]')->length)->toBe(1)
        ->and($xpath->query('//tbody/tr[contains(.,"Project Beta")]//a[@href="/audit/record/Project%20Beta"]')->length)->toBe(1);
});

it('resolves each grouped bulk submission from the current selection only', function () {
    $test = Livewire::test(CentralGroupingAuditComponent::class)
        ->call('mountAction', 'inspect', [], ['table' => true, 'recordKey' => 'alpha'])
        ->set('selectedTableRecords', ['alpha'])
        ->call('mountAction', 'probeBulk', [], ['table' => true, 'bulk' => true])
        ->call('callMountedAction')
        ->assertSet('capturedBulk', ['Project Alpha'])
        ->set('selectedTableRecords', ['beta'])
        ->call('mountAction', 'probeBulk', [], ['table' => true, 'bulk' => true])
        ->call('callMountedAction')
        ->assertSet('capturedBulk', ['Project Beta'])
        ->set('selectedTableRecords', ['alpha', 'beta'])
        ->call('mountAction', 'probeBulk', [], ['table' => true, 'bulk' => true])
        ->call('callMountedAction')
        ->assertSet('capturedBulk', ['Project Alpha', 'Project Beta']);
});

it('reevaluates grouped visibility when the active role or availability changes', function () {
    $test = Livewire::test(CentralGroupingAuditComponent::class)->set('role', 'PIC');
    expect($test->instance()->getTable()->getAction('probeHeader')->isVisible())->toBeFalse()
        ->and($test->instance()->getTable()->getAction('probeRecord')->isVisible())->toBeFalse();
    $test->set('role', 'ED')->set('allowHeader', false);
    expect($test->instance()->getTable()->getAction('probeHeader')->isVisible())->toBeFalse()
        ->and($test->instance()->getTable()->getAction('probeRecord')->isVisible())->toBeTrue();
});

it('does not execute a grouped action through a raw mount when its group is hidden', function () {
    Livewire::test(CentralGroupingAuditComponent::class, ['role' => 'PIC'])
        ->call('mountAction', 'probeRecord', [], ['table' => true, 'recordKey' => 'beta'])
        ->assertSet('mountedActions', [])
        ->assertSet('selectedRecord', null)
        ->call('mountAction', 'probeHeader', ['label' => 'Hidden', 'memo' => 'hidden'], ['table' => true])
        ->assertSet('mountedActions', [])
        ->assertSet('capturedHeader', []);
});

it('does not submit an already open grouped header modal after the active role changes', function () {
    Livewire::test(CentralGroupingAuditComponent::class)
        ->call('mountAction', 'probeHeader', ['label' => 'Allowed', 'memo' => 'allowed'], ['table' => true])
        ->set('role', 'PIC')
        ->call('callMountedAction')
        ->assertSet('capturedHeader', []);
});

it('does not execute a disabled header action again through a raw request', function () {
    Livewire::test(\Tests\Fixtures\HeaderActionsComponent::class)
        ->call('mountAction', 'sync', [], ['table' => true])
        ->call('callMountedAction')
        ->assertSet('syncCount', 1)
        ->call('mountAction', 'sync', [], ['table' => true])
        ->assertSet('mountedActions', [])
        ->assertSet('syncCount', 1);
});

it('preserves independent Blade row handlers and link parameters within the centralized menu', function () {
    $html = \Illuminate\Support\Facades\Blade::render(<<<'BLADE'
        <table><tbody>
        @foreach ([11, 22] as $recordId)
            <tr data-record="{{ $recordId }}"><td class="table-action-cell"><x-table-row-actions>
                <a href="/audit/pdf/{{ $recordId }}?unit=42" target="_blank">PDF</a>
                <button type="button" data-record="{{ $recordId }}" onclick="inspectRecord({{ $recordId }})" disabled>Inspect</button>
            </x-table-row-actions></td></tr>
        @endforeach
        </tbody></table>
        BLADE);
    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);
    foreach ([11, 22] as $id) {
        $row = '//tr[@data-record="'.$id.'"]';
        expect($xpath->query($row.'//a[@href="/audit/pdf/'.$id.'?unit=42"][@target="_blank"]')->length)->toBe(1)
            ->and($xpath->query($row.'//button[@onclick="inspectRecord('.$id.')"][@disabled]')->length)->toBe(1);
    }
});
