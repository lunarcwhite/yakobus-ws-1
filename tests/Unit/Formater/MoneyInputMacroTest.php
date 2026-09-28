<?php

use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextInputColumn;
use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

uses(TestCase::class);

test('TextInput moneyInput macro sets correct prefix, step, and mask for 5 decimals', function () {
    $input = TextInput::make('harga_satuan')->moneyInput();

    expect($input->getPrefixLabel())->toBe('Rp ')
        ->and($input->getStep())->toBe('any');

    $mask = $input->getMask();
    expect($mask)->not->toBeNull()
        ->and((string) $mask)->toContain('$money($input, \'.\', \',\', 5)');
});

test('TextInput moneyInput macro dehydrates integers and decimals up to 5 digits accurately', function () {
    $input = TextInput::make('harga_satuan')->moneyInput();
    $dehydrateCallback = invade($input)->dehydrateStateUsing;

    // Whole number with commas
    $res1 = $input->evaluate($dehydrateCallback, ['state' => '1,500,000']);
    expect($res1)->toBe(1500000.0);

    // Decimal with 2 digits
    $res2 = $input->evaluate($dehydrateCallback, ['state' => '1,250.50']);
    expect($res2)->toBe(1250.5);

    // Decimal with 5 digits
    $res3 = $input->evaluate($dehydrateCallback, ['state' => '1,250.12345']);
    expect($res3)->toBe(1250.12345);

    // Decimal with more than 5 digits rounds to 5 digits
    $res4 = $input->evaluate($dehydrateCallback, ['state' => '100.123456']);
    expect($res4)->toBe(100.12346);

    // Blank and null handling
    expect($input->evaluate($dehydrateCallback, ['state' => '']))->toBeNull()
        ->and($input->evaluate($dehydrateCallback, ['state' => null]))->toBeNull();
});

test('TextInput moneyInput supports custom precision argument', function () {
    $inputTwo = TextInput::make('harga_satuan')->moneyInput(precision: 2);
    $maskTwo = $inputTwo->getMask();
    expect((string) $maskTwo)->toContain('$money($input, \'.\', \',\', 2)');

    $dehydrateTwo = invade($inputTwo)->dehydrateStateUsing;
    expect($inputTwo->evaluate($dehydrateTwo, ['state' => '100.12345']))->toBe(100.12);

    $inputZero = TextInput::make('harga_satuan')->moneyInput(precision: 0);
    $dehydrateZero = invade($inputZero)->dehydrateStateUsing;
    expect($inputZero->evaluate($dehydrateZero, ['state' => '100.75']))->toBe(101);
});

test('TextInputColumn moneyInput macro sets prefix, inputMode, and mask', function () {
    $column = TextInputColumn::make('harga_satuan')->moneyInput();

    expect($column->getPrefixLabel())->toBe('Rp ')
        ->and($column->getInputMode())->toBe('decimal');

    $mask = $column->getMask();
    expect($mask)->not->toBeNull()
        ->and((string) $mask)->toContain('$money($input, \'.\', \',\', 5)');
});

test('TextInputColumn moneyInput updates record with decimal values up to 5 digits', function () {
    $column = TextInputColumn::make('harga_satuan')->moneyInput();
    $updateCallback = invade($column)->updateStateUsing;

    $record = new class extends Model {
        protected $guarded = [];
        public array $updatedAttributes = [];

        public function update(array $attributes = [], array $options = []): bool
        {
            $this->updatedAttributes = $attributes;
            return true;
        }
    };

    // Update with 5 decimal places
    $ret1 = $column->evaluate($updateCallback, [
        'record' => $record,
        'state' => '1,250.54321',
    ]);

    expect($ret1)->toBe(1250.54321)
        ->and($record->updatedAttributes)->toBe(['harga_satuan' => 1250.54321]);

    // Update with blank
    $ret2 = $column->evaluate($updateCallback, [
        'record' => $record,
        'state' => '',
    ]);

    expect($ret2)->toBeNull()
        ->and($record->updatedAttributes)->toBe(['harga_satuan' => null]);
});

test('database monetary columns persist 5-digit decimal without truncation', function () {
    Model::unguard();

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->decimal('harga_satuan', 18, 5)->nullable();
            $table->decimal('total', 18, 5)->nullable();
            $table->timestamps();
        });
    }

    $id = \Illuminate\Support\Facades\DB::table('realisasi_anggarans')->insertGetId([
        'harga_satuan' => 1234.56789,
        'total' => 9876.54321,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $fresh = \Illuminate\Support\Facades\DB::table('realisasi_anggarans')->where('id', $id)->first();
    expect((float) $fresh->harga_satuan)->toBe(1234.56789)
        ->and((float) $fresh->total)->toBe(9876.54321);
});

