<?php

use App\Utils\Formater\MultiLineFormatter;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Tests\TestCase;

uses(TestCase::class);

test('MultiLineFormatter parses user semicolon-separated sample data into 35 items', function () {
    $sample = "Banner; Peralatan lomba; Bola pingpong 100 pcs; Kapur tulis10 pcs; Plastisin besar 5 pcs; Bola plastik 50 pcs; Jumping set; Bola plastik 50 pcs; Bendera merah putih + gagang (semua siswa); Balon latex 100 pcs; Bendera merah putih (lomba); Kertas HVS 100 lembar; Peluit 6 pcs; Set kerucut cone ring throwing; Tali rafia, karet, gelas plastik; Bola plastik 100 pcs; Plastik nametag & tali; Chitato; Yupi; Good time; Buku tulis custom (30); Buku tulis custom (150); Ongkir; Tas spunbond custom sablon warna merah; Tas spunbond custom sablon warna hitam; Pouch souvenir 17 Agustusan motif 3; Pouch souvenir 17 Agustusan motif 5; Pouch souvenier 17 Agustusan motif 2; Mini case souvenir hari kemerdekaan Indonesia tempat pensil 12 MC Tarik Tambang; Mini case souvenir hari kemerdekaan Indonesia tempat pensil 10 MC Balap Karung; Mini case souvenir hari kemerdekaan Indonesia tempat pensil 23 MC Bangunan Hj; Mini case souvenir hari kemerdekaan Indonesia tempat pensil 15 MC Indo Merah; Mini case souvenir hari kemerdekaan Indonesia tempat pensil 11 MC Couple Merah; Mini case souvenir hari kemerdekaan Indonesia tempat pensil 9 MC 2 Couple Merah; Biaya admin";

    $items = MultiLineFormatter::parse($sample);

    expect($items)->toBeArray()
        ->and(count($items))->toBe(35)
        ->and($items[0])->toBe('Banner')
        ->and($items[1])->toBe('Peralatan lomba')
        ->and($items[2])->toBe('Bola pingpong 100 pcs')
        ->and($items[14])->toBe('Tali rafia, karet, gelas plastik') // internal comma preserved
        ->and($items[20])->toBe('Buku tulis custom (30)')
        ->and(end($items))->toBe('Biaya admin');
});

test('MultiLineFormatter parses newline separated text', function () {
    $text = "Baris pertama\r\nBaris kedua\nBaris ketiga";
    $items = MultiLineFormatter::parse($text);

    expect($items)->toBe(['Baris pertama', 'Baris kedua', 'Baris ketiga']);
});

test('MultiLineFormatter parses numbered lists on single line and multiple lines', function () {
    // Single line with dot
    $singleLineDot = "1. Banner 2. Peralatan lomba 3. Bola pingpong";
    expect(MultiLineFormatter::parse($singleLineDot))->toBe([
        '1. Banner',
        '2. Peralatan lomba',
        '3. Bola pingpong',
    ]);

    // Single line with parenthesis
    $singleLineParen = "1) Banner 2) Peralatan lomba 3) Bola pingpong";
    expect(MultiLineFormatter::parse($singleLineParen))->toBe([
        '1) Banner',
        '2) Peralatan lomba',
        '3) Bola pingpong',
    ]);

    // Multiple lines numbered
    $multiLine = "1. Persiapan alat\n2. Pelaksanaan lomba\n3. Pembagian hadiah";
    expect(MultiLineFormatter::parse($multiLine))->toBe([
        '1. Persiapan alat',
        '2. Pelaksanaan lomba',
        '3. Pembagian hadiah',
    ]);
});

test('MultiLineFormatter parses lettered lists', function () {
    // Single line
    $singleLine = "a. Tahap awal b. Tahap tengah c. Tahap akhir";
    expect(MultiLineFormatter::parse($singleLine))->toBe([
        'a. Tahap awal',
        'b. Tahap tengah',
        'c. Tahap akhir',
    ]);

    // Single line with parenthesis
    $singleLineParen = "a) Persiapan b) Evaluasi";
    expect(MultiLineFormatter::parse($singleLineParen))->toBe([
        'a) Persiapan',
        'b) Evaluasi',
    ]);

    // Multi-line
    $multiLine = "a. Item A\nb. Item B\nc. Item C";
    expect(MultiLineFormatter::parse($multiLine))->toBe([
        'a. Item A',
        'b. Item B',
        'c. Item C',
    ]);
});

test('MultiLineFormatter parses bullet points', function () {
    $singleLineBullets = "• Item satu • Item dua • Item tiga";
    expect(MultiLineFormatter::parse($singleLineBullets))->toBe([
        '• Item satu',
        '• Item dua',
        '• Item tiga',
    ]);

    $singleLineDashes = "- Item satu - Item dua - Item tiga";
    expect(MultiLineFormatter::parse($singleLineDashes))->toBe([
        '- Item satu',
        '- Item dua',
        '- Item tiga',
    ]);
});

test('MultiLineFormatter preserves normal sentence without breaking numbers or abbreviations', function () {
    $sentence = "Harga Rp 1.500.000 untuk 10 pcs barang di Jl. Pegangsaan Timur No. 56.";
    $items = MultiLineFormatter::parse($sentence);

    expect($items)->toHaveCount(1)
        ->and($items[0])->toBe($sentence);
});


test('Filament TextColumn and TextEntry multiLineFormat macro uses native Filament v4 list API', function () {
    $column = TextColumn::make('keterangan')->multiLineFormat();
    expect($column)->toBeInstanceOf(TextColumn::class)
        ->and($column->isListWithLineBreaks())->toBeTrue()
        ->and($column->getListLimit())->toBe(3)
        ->and($column->isLimitedListExpandable())->toBeTrue();

    // Attach mock table to column for Filament record lifecycle
    $livewire = Mockery::mock(\Filament\Tables\Contracts\HasTable::class);
    $livewire->shouldReceive('getTableRecordKey')->andReturn('1');
    $table = \Filament\Tables\Table::make($livewire);
    $column->table($table);

    // Mock record with semicolon items
    $record = new class extends \Illuminate\Database\Eloquent\Model {
        protected $guarded = [];
    };
    $record->keterangan = "Item 1; Item 2; Item 3; Item 4";

    $column->record($record);
    $state = $column->getState();

    expect($state)->toBeArray()
        ->and($state)->toBe(['Item 1', 'Item 2', 'Item 3', 'Item 4']);

    // TextEntry with limit 2
    $entry = TextEntry::make('deskripsi')->multiLineFormat(limit: 2);
    expect($entry)->toBeInstanceOf(TextEntry::class)
        ->and($entry->isListWithLineBreaks())->toBeTrue()
        ->and($entry->getListLimit())->toBe(2)
        ->and($entry->isLimitedListExpandable())->toBeTrue();
});
