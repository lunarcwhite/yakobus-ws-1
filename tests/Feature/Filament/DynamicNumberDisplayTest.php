<?php

use App\Filament\Actions\EventTambahanAction;
use App\Filament\Infolists\Components\TextEntry as AppTextEntry;
use App\Filament\Tables\Columns\Summarizers\Average as AppAverage;
use App\Filament\Tables\Columns\Summarizers\Count as AppCount;
use App\Filament\Tables\Columns\Summarizers\Range as AppRange;
use App\Filament\Tables\Columns\Summarizers\Sum as AppSum;
use App\Filament\Tables\Columns\Summarizers\Summarizer as AppSummarizer;
use App\Filament\Tables\Columns\TextColumn as AppTextColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Range;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

function normalizeSpaces(mixed $value): mixed
{
    return is_string($value) ? str_replace("\u{00A0}", ' ', $value) : $value;
}

function makeTestTable(): Table
{
    $livewire = Mockery::mock(HasTable::class);

    return Table::make($livewire)
        ->defaultCurrency('IDR')
        ->defaultNumberLocale('id');
}

function makeTestSchema(): Schema
{
    $livewire = new class extends \Livewire\Component implements HasSchemas
    {
        use \Filament\Schemas\Concerns\InteractsWithSchemas;

        public function render()
        {
            return '<div></div>';
        }
    };

    return Schema::make($livewire)
        ->defaultCurrency('IDR')
        ->defaultNumberLocale('id');
}

test('Filament TextColumn, TextEntry, and Summarizers resolve to dynamic number subclasses', function () {
    expect(TextColumn::make('amount'))->toBeInstanceOf(AppTextColumn::class)
        ->and(TextEntry::make('amount'))->toBeInstanceOf(AppTextEntry::class)
        ->and(Summarizer::make('amount'))->toBeInstanceOf(AppSummarizer::class)
        ->and(Sum::make())->toBeInstanceOf(AppSum::class)
        ->and(Average::make())->toBeInstanceOf(AppAverage::class)
        ->and(Range::make())->toBeInstanceOf(AppRange::class)
        ->and(Count::make())->toBeInstanceOf(AppCount::class);
});

test('Filament TextColumn money() hides decimals for whole or sub-cent numbers and shows up to 2 decimals dynamically', function () {
    $table = makeTestTable();
    $column = TextColumn::make('harga_satuan')->table($table)->money('IDR', locale: 'id');

    expect(normalizeSpaces($column->formatState(4500000)))->toBe('Rp 4.500.000')
        ->and(normalizeSpaces($column->formatState('48750.00000')))->toBe('Rp 48.750')
        ->and(normalizeSpaces($column->formatState('2236366.00022')))->toBe('Rp 2.236.366')
        ->and(normalizeSpaces($column->formatState('4063430.00025')))->toBe('Rp 4.063.430')
        ->and(normalizeSpaces($column->formatState('949855.00022')))->toBe('Rp 949.855')
        ->and(normalizeSpaces($column->formatState(0)))->toBe('Rp 0')
        ->and(normalizeSpaces($column->formatState('1250.50000')))->toBe('Rp 1.250,5')
        ->and(normalizeSpaces($column->formatState(1250.12345)))->toBe('Rp 1.250,12')
        ->and(normalizeSpaces($column->formatState(1250.12999)))->toBe('Rp 1.250,13')
        ->and($column->formatState(null))->toBeNull();

    // Respects table defaults when currency and locale are omitted
    $defaultColumn = TextColumn::make('harga_satuan')->table($table)->money();
    expect(normalizeSpaces($defaultColumn->formatState(250000)))->toBe('Rp 250.000')
        ->and(normalizeSpaces($defaultColumn->formatState(2500.54321)))->toBe('Rp 2.500,54');
});

test('Filament TextColumn numeric() supports whole numbers and up to 2 decimals with locale or custom separators', function () {
    $table = makeTestTable();

    $localeColumn = TextColumn::make('qty')->table($table)->numeric();
    expect($localeColumn->formatState(1000))->toBe('1.000')
        ->and($localeColumn->formatState('1000.00000'))->toBe('1.000')
        ->and($localeColumn->formatState('1000.00022'))->toBe('1.000')
        ->and($localeColumn->formatState(12.5))->toBe('12,5')
        ->and($localeColumn->formatState(3.33333))->toBe('3,33');

    $customColumn = TextColumn::make('planning')->table($table)->numeric(decimalSeparator: ',', thousandsSeparator: '.');
    expect($customColumn->formatState(1000))->toBe('1.000')
        ->and($customColumn->formatState(3.33333))->toBe('3,33')
        ->and($customColumn->formatState('6.66667'))->toBe('6,67');
});

test('Filament TextEntry money() and numeric() hide decimals on whole numbers and keep up to 2 decimals', function () {
    $schema = makeTestSchema();

    $moneyEntry = TextEntry::make('total_nominal')->container($schema)->money('IDR', locale: 'id');
    expect(normalizeSpaces($moneyEntry->formatState(500000)))->toBe('Rp 500.000')
        ->and(normalizeSpaces($moneyEntry->formatState('500000.00000')))->toBe('Rp 500.000')
        ->and(normalizeSpaces($moneyEntry->formatState('500000.00022')))->toBe('Rp 500.000')
        ->and(normalizeSpaces($moneyEntry->formatState(1250.12345)))->toBe('Rp 1.250,12');

    $defaultMoneyEntry = TextEntry::make('total_nominal')->container($schema)->money();
    expect(normalizeSpaces($defaultMoneyEntry->formatState(75000)))->toBe('Rp 75.000')
        ->and(normalizeSpaces($defaultMoneyEntry->formatState(75.5)))->toBe('Rp 75,5');

    $numericEntry = TextEntry::make('qty')->container($schema)->numeric();
    expect($numericEntry->formatState(1500))->toBe('1.500')
        ->and($numericEntry->formatState(1500.54321))->toBe('1.500,54');
});

test('Filament Summarizers (Sum, Average, Summarizer) format numbers dynamically up to 2 decimals', function () {
    $table = makeTestTable();
    $column = TextColumn::make('total')->table($table);

    $sumMoney = Sum::make()->column($column)->money('IDR', locale: 'id');
    expect(normalizeSpaces($sumMoney->formatState(1500000)))->toBe('Rp 1.500.000')
        ->and(normalizeSpaces($sumMoney->formatState('1500.50000')))->toBe('Rp 1.500,5')
        ->and(normalizeSpaces($sumMoney->formatState(1500.12345)))->toBe('Rp 1.500,12');

    $sumNumeric = Sum::make()->column($column);
    expect($sumNumeric->formatState(2000))->toBe('2.000')
        ->and($sumNumeric->formatState(2000.12345))->toBe('2.000,12');

    $avgNumeric = Average::make()->column($column);
    expect($avgNumeric->formatState(100))->toBe('100')
        ->and($avgNumeric->formatState(3.33333))->toBe('3,33');

    $customSummarizer = Summarizer::make('custom')->column($column)->money('IDR', locale: 'id');
    expect(normalizeSpaces($customSummarizer->formatState(9000)))->toBe('Rp 9.000')
        ->and(normalizeSpaces($customSummarizer->formatState(9000.75)))->toBe('Rp 9.000,75');
});

test('EventTambahanAction previewTotal hides decimals when whole and shows up to 2 decimals when present', function () {
    expect(EventTambahanAction::previewTotal([
        ['q1_kuantitas' => 2, 'q2_frekuensi' => 1, 'q3_volume' => 1, 'harga_satuan' => 50000],
    ]))->toBe('100.000');

    expect(EventTambahanAction::previewTotal([
        ['q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1, 'harga_satuan' => '1250.50000'],
    ]))->toBe('1.250,5');

    expect(EventTambahanAction::previewTotal([
        ['q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1, 'harga_satuan' => '1250.12345'],
    ]))->toBe('1.250,12');
});
