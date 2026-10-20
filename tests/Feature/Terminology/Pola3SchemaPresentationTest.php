<?php

use App\Filament\Components\Tabs\ProgramKerjaTabs;
use App\Utils\Event\EventScheduleConflictHelper;
use Filament\Infolists\Components\TextEntry;

test('planning completeness uses information icons only when data is missing', function (string $pageClass, int $count) {
    $page = new $pageClass();
    $method = new ReflectionMethod($pageClass, 'getStatusUrlAndIcon');
    $state = $method->invoke($page, $count);
    expect($state['data'])->toBe($count > 0 ? 'Terdata' : 'Belum terdata')
        ->and($state['icon'])->toBe($count > 0 ? 'heroicon-s-check-badge' : 'heroicon-s-information-circle')
        ->and($state['is_found'])->toBe($count > 0);
})->with([
    'main missing' => [\App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan::class, 0],
    'main populated' => [\App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan::class, 2],
    'recurring missing' => [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject::class, 0],
    'recurring populated' => [\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject::class, 2],
]);

test('recurring planning evaluates all completeness tab and empty-state icon closures', function (bool $populated) {
    $record = Mockery::mock(\App\Models\TanggalFrekuensiPelaksanaanProject::class)->makePartial();
    $record->id = 17;
    foreach (['panitiaEvent', 'daftarMateri', 'daftarSdmNonPanitia', 'kebutuhanEvent', 'rundownEvent'] as $relationName) {
        $relation = Mockery::mock(\Illuminate\Database\Eloquent\Relations\Relation::class);
        $relation->shouldReceive('count')->andReturn($populated ? 1 : 0);
        $relation->shouldReceive('exists')->andReturn($populated);
        $record->shouldReceive($relationName)->andReturn($relation);
    }
    $page = new \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject();
    $page->record = $record;
    $schema = $page->infolist(\Filament\Schemas\Schema::make($page));
    $components = (new ReflectionProperty($schema, 'components'))->getValue($schema);
    $tabCount = 0;
    $emptyCount = 0;
    $walk = function (array $components) use (&$walk, $record, $populated, &$tabCount, &$emptyCount) {
        foreach ($components as $component) {
            $isTab = $component instanceof \Filament\Schemas\Components\Tabs\Tab
                && in_array($component->getLabel(), ['Daftar Panitia', 'Daftar Materi', 'Daftar SDM Non Panitia', 'Daftar Kebutuhan', 'Rundown event'], true);
            $isEmpty = $component instanceof \Filament\Schemas\Components\EmptyState;
            if ($isTab || $isEmpty) {
                $icon = (new ReflectionProperty($component, 'icon'))->getValue($component);
                $expected = $isTab
                    ? ($populated ? 'heroicon-m-check-circle' : 'heroicon-m-information-circle')
                    : ($populated ? 'heroicon-s-check-badge' : 'heroicon-s-information-circle');
                expect($component->evaluate($icon, ['record' => $record]))->toBe($expected);
                $isTab ? $tabCount++ : $emptyCount++;
            }
            if (property_exists($component, 'childComponents')) {
                foreach ((new ReflectionProperty($component, 'childComponents'))->getValue($component) as $children) {
                    if (is_array($children)) $walk($children);
                }
            }
        }
    };
    $walk($components);
    expect($tabCount)->toBe(5)->and($emptyCount)->toBe(5);
})->with(['missing' => false, 'populated' => true]);

test('overdue disbursement closure names Executive Director without changing the deadline', function () {
    // Use the actual migration for the eager Group Cek options in configure().
    (require database_path('migrations/2026_05_12_111218_create_group_ceks_table.php'))->up();
    \Illuminate\Support\Carbon::setTestNow('2026-10-20 08:00:00');
    \Illuminate\Support\Facades\Cache::put('holiday_dates_array', [], 3600);
    try {
        $livewire = Mockery::mock(\Filament\Tables\Contracts\HasTable::class);
        $table = \App\Filament\Resources\PengajuanPencairanAnggarans\Tables\PengajuanPencairanAnggaransTable::configure(\Filament\Tables\Table::make($livewire));
        $column = $table->getColumn('submitted_at');
        $record = new \App\Models\PengajuanPencairanAnggaran();
        $record->status_approval = \App\Enums\StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE;
        $column->record($record);
        expect($column->formatState('2026-10-01'))->toBe('Terlewat 6 hari kerja (Eskalasi ke Executive Director)');
    } finally {
        \Illuminate\Support\Carbon::setTestNow();
        \Illuminate\Support\Facades\Cache::forget('holiday_dates_array');
    }
});

test('event overlap schema formats actual counts using the approved wording', function () {
    $method = new ReflectionMethod(EventScheduleConflictHelper::class, 'getBentrokSchema');
    $components = $method->invoke(null, 'event');
    $findEntry = function (array $components, string $name) use (&$findEntry): ?TextEntry {
        foreach ($components as $component) {
            if ($component instanceof TextEntry && $component->getName() === $name) return $component;
            if (method_exists($component, 'getDefaultChildComponents')) {
                $found = $findEntry($component->getDefaultChildComponents(), $name);
                if ($found) return $found;
            }
        }
        return null;
    };
    $entry = $findEntry($components, 'clash_count');
    expect($entry)->not->toBeNull()
        ->and($entry->formatState(3))->toBe('3x beririsan pada frekuensi ini');
});

test('project overlap tabs retain the foundation key and format the affected participant', function () {
    $method = new ReflectionMethod(ProgramKerjaTabs::class, 'overlapDateTab');
    $tab = $method->invoke(null);
    $tabs = $tab->getDefaultChildComponents()[0];
    $property = new ReflectionProperty($tabs, 'childComponents');
    $callback = $property->getValue($tabs)['default'];
    $categories = $callback((object) ['overlapDate' => []]);
    $foundation = collect($categories)->first(fn ($category) => $category->getLabel() === 'Agenda Yayasan');
    expect($foundation)->not->toBeNull();
    $section = $foundation->getDefaultChildComponents()[0];
    $rows = $section->getDefaultChildComponents()[0];
    expect($rows->getName())->toBe('overlap_cat_rows_foundation');
    $items = collect($rows->getDefaultChildComponents())->first(fn ($component) => $component->getName() === 'items');
    $participant = collect($items->getDefaultChildComponents())->first(fn ($component) => $component->getName() === 'participant_jenjang_name');
    expect($participant->formatState('SMA'))->toBe('Jadwal beririsan untuk: SMA');
});
