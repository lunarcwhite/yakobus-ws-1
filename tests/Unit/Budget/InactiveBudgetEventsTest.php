<?php

use App\Filament\Pages\Anggaran\DashboardAnggaran;
use App\Filament\Widgets\Anggaran\InactiveBudgetEvents;
use Tests\TestCase;

uses(TestCase::class);

it('places the inactive history widget after every existing budget widget', function () {
    $widgets = (new ReflectionMethod(DashboardAnggaran::class, 'getFooterWidgets'))->invoke(new DashboardAnggaran);
    expect(end($widgets))->toBe(InactiveBudgetEvents::class);
});

it('keeps history columns readable and registers the original source action on the right', function () {
    $widget = new class extends InactiveBudgetEvents
    {
        public function history(): array
        {
            return ['total' => 8500.5, 'filters' => [], 'rows' => [
                'event:123' => ['key' => 'event:123', 'event_id' => 123, 'name' => 'Event Contoh Nonaktif', 'project' => 'Project Contoh', 'unit' => 'SD', 'amount' => 8500.5, 'budget_line_ids' => [7, 8], 'status' => 'Non Active'],
            ]];
        }
    };
    $widget->mountInteractsWithTable();
    $widget->bootedInteractsWithTable();
    $table = $widget->getTable();
    $record = $widget->getTableRecords()->first();
    expect($table->getColumn('name')->record($record)->getState())->toBe('Event Contoh Nonaktif')
        ->and($table->getColumn('amount')->formatState(8500.5))->toBe('Rp 8.500,5')
        ->and($table->getColumn('name')->canWrap())->toBeTrue()
        ->and($table->getColumn('project')->canWrap())->toBeTrue()
        ->and($table->getColumn('status')->isToggleable())->toBeTrue()
        ->and($table->getAction('inactive_sources')->getLabel())->toBe('Rincian Anggaran')
        ->and($table->getRecordActionsPosition())->toBe(\Filament\Tables\Enums\RecordActionsPosition::AfterCells)
        ->and($table->getDescription())->toContain('1 event')->toContain('Rp 8.500,5');
});
