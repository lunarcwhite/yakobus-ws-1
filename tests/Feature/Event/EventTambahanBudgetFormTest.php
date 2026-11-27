<?php

use App\Filament\Components\Schema\EventTambahanBudgetFormData;
use App\Filament\Resources\ProgramKerjas\Pages\AjukanEventTambahan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanSchema.php');

beforeEach(function () {
    $this->fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $this->fixture['user']->organizations()->sync([$this->fixture['org']->id]);
    $this->fixture['user']->givePermissionTo(Permission::findOrCreate('ViewAny:ProgramKerja', 'web'));
    $this->actingAs($this->fixture['user']);
});

test('empty categories explicitly mean no budget and incomplete categories are rejected', function () {
    $input = EventTambahanBudgetFormData::toInput(['budgetCategory' => [], 'anggaran' => [['forged' => true]], 'tanpa_anggaran' => false]);
    expect($input['tanpa_anggaran'])->toBeTrue()->and($input['anggaran'])->toBe([]);
    expect(fn () => EventTambahanBudgetFormData::toInput(['budgetCategory' => [['items' => []]]]))->toThrow(ValidationException::class);
});

test('existing lines round trip through categories items and lines without losing source or precision', function () {
    $line = $this->fixture['lines']['spp']->toArray();
    $line['harga_satuan'] = '123.12345';
    $line['keterangan'] = 'Baris pertama';
    $second = $line;
    $second['keterangan'] = 'Baris kedua';
    $form = EventTambahanBudgetFormData::fromInput(['tanpa_anggaran' => false, 'anggaran' => [$line, $second]]);
    expect($form['budgetCategory'])->toHaveCount(1)
        ->and($form['budgetCategory'][0]['items'][0]['budgetLine'])->toHaveCount(2);
    $input = EventTambahanBudgetFormData::toInput($form);
    expect($input['tanpa_anggaran'])->toBeFalse()->and($input['anggaran'])->toEqual([$line, $second]);
    $form['budgetCategory'][0]['id_kategori_item_anggaran'] = DB::table('kategori_item_anggaran')->insertGetId(['nama_kategori_item_anggaran' => 'Kategori lain']);
    expect(fn () => EventTambahanBudgetFormData::toInput($form))->toThrow(ValidationException::class);
});

test('shared budget form selects category item and fills master rate units with live totals', function () {
    foreach (['satuan_kuantitas' => 'satuan_kuantitas', 'satuan_frekuensis' => 'satuan_frekuensi', 'satuan_volumes' => 'satuan_volume'] as $table => $column) {
        DB::table($table)->insert(['id' => 1, $column => 'Satuan']);
    }
    $line = $this->fixture['lines']['spp'];
    $item = \App\Models\ItemAnggaran::findOrFail($line->id_item_anggaran);
    $item->update(['budget_item_anggaran' => 100, 'isEditable' => 1]);
    $item->kategoriItemAnggaran->update(['id_satuan_kuantitas' => 1, 'id_satuan_frekuensi' => 1, 'id_satuan_volume' => 1]);
    $page = Livewire::test(AjukanEventTambahan::class, ['record' => $this->fixture['pk']->id])
        ->assertSuccessful()->assertFormFieldDoesNotExist('tanpa_anggaran')
        ->assertSee('Tambah Category')->assertFormSet(['budgetCategory' => []]);
    $page->set('data.budgetCategory', ['category' => [
        'id_kategori_item_anggaran' => $item->kategori_item_anggaran_id,
        'items' => ['item' => ['id_item_anggaran' => null, 'id_sumber_dana' => $line->id_sumber_dana, 'budgetLine' => []]],
    ]]);
    $select = $page->instance()->form->getComponentByStatePath('budgetCategory.category.items.item.id_item_anggaran');
    expect($select->getOptions())->toHaveKey($item->id);
    $page->set('data.budgetCategory.category.items.item.id_item_anggaran', $item->id);
    $lines = $page->get('data')['budgetCategory']['category']['items']['item']['budgetLine'];
    $key = array_key_first($lines);
    expect($lines[$key])->toMatchArray(['harga_satuan' => 100, 'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1,
        'id_satuan_kuantitas' => 1, 'id_satuan_frekuensi' => 1, 'id_satuan_volume' => 1]);
    $path = "budgetCategory.category.items.item.budgetLine.{$key}";
    $page->set("data.{$path}.q1_kuantitas", 3)->assertSee('300');
    $page->set("data.{$path}.harga_satuan", '1,000')
        ->assertFormSet(["{$path}.harga_satuan" => 120]);
    $rate = $page->instance()->form->getComponentByStatePath("{$path}.harga_satuan");
    expect($rate->isDisabled())->toBeFalse()
        ->and($rate->getPrefixLabel())->toBe('Rp ')
        ->and((string) $rate->getMask())->toContain('$money');
    $item->update(['isEditable' => 0]);
    expect($rate->isDisabled())->toBeTrue();
    $unit = $page->instance()->form->getComponentByStatePath("{$path}.id_satuan_kuantitas");
    expect($unit->getOptions())->toHaveKey(1);
});

test('formatted rate is used for live line totals and dehydrates to the original numeric amount', function () {
    $line = $this->fixture['lines']['spp']->toArray();
    $line['harga_satuan'] = '1250.12345';
    $line['q1_kuantitas'] = 2;
    $line['q2_frekuensi'] = 1;
    $line['q3_volume'] = 1;
    $page = Livewire::test(AjukanEventTambahan::class, ['record' => $this->fixture['pk']->id])
        ->fillForm(EventTambahanBudgetFormData::fromInput(['anggaran' => [$line], 'tanpa_anggaran' => false]));
    $data = $page->get('data');
    $categoryKey = array_key_first($data['budgetCategory']);
    $items = $data['budgetCategory'][$categoryKey]['items'];
    $itemKey = array_key_first($items);
    $lineKey = array_key_first($items[$itemKey]['budgetLine']);
    $path = "budgetCategory.{$categoryKey}.items.{$itemKey}.budgetLine.{$lineKey}";
    $page->set("data.{$path}.harga_satuan", '1,250.12345');
    $form = $page->instance()->form;
    $rate = $form->getComponentByStatePath("{$path}.harga_satuan");
    $callback = invade($rate)->dehydrateStateUsing;
    expect($rate->evaluate($callback, ['state' => '1,250.12345']))->toBe(1250.12345);
    $total = $form->getComponentByStatePath("{$path}.total_line");
    expect($total->getState())->toEqualWithDelta(2500.2469, 0.00001);
    expect($total->formatState(250000))->toBe('Rp 250.000')
        ->and($total->formatState(2500.25))->toBe('Rp 2.500,25');
    $page->assertSee('Rp 2.500,25');
});

test('Program Kerja budget retains relational units on the shared component', function () {
    foreach (['satuan_kuantitas' => 'satuan_kuantitas', 'satuan_frekuensis' => 'satuan_frekuensi', 'satuan_volumes' => 'satuan_volume'] as $table => $column) {
        DB::table($table)->insert(['id' => 1, $column => 'Satuan']);
    }
    $line = $this->fixture['lines']['spp']->toArray();
    $page = Livewire::test(\Tests\Fixtures\ProjectBudgetFieldsPage::class)->assertSuccessful()
        ->fillForm(EventTambahanBudgetFormData::fromInput(['tanpa_anggaran' => false, 'anggaran' => [$line]]))
        ->assertSee('Tambah budget line')->assertSee('Total budget');
    $data = $page->get('data');
    $categoryKey = array_key_first($data['budgetCategory']);
    $items = $data['budgetCategory'][$categoryKey]['items'];
    $itemKey = array_key_first($items);
    $lineKey = array_key_first($items[$itemKey]['budgetLine']);
    $unit = $page->instance()->form->getComponentByStatePath("budgetCategory.{$categoryKey}.items.{$itemKey}.budgetLine.{$lineKey}.id_satuan_kuantitas");
    expect($unit->getOptions())->toHaveKey(1);
});
