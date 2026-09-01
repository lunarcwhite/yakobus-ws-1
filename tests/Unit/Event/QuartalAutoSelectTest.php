<?php

use App\Models\QuartalDate;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    \Illuminate\Database\Eloquent\Model::unguard();

    if (!Schema::hasTable('quartal_dates')) {
        Schema::create('quartal_dates', function (Blueprint $table) {
            $table->id();
            $table->string('nama_quartal')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('status_active')->default(0);
            $table->timestamps();
        });
    }

    QuartalDate::truncate();

    QuartalDate::create([
        'id' => 1,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
        'status_active' => 0,
    ]);
    QuartalDate::create([
        'id' => 2,
        'nama_quartal' => 'Q2',
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-12-31',
        'status_active' => 0,
    ]);
    QuartalDate::create([
        'id' => 3,
        'nama_quartal' => 'Q3',
        'tanggal_mulai' => '2027-01-01',
        'tanggal_selesai' => '2027-03-31',
        'status_active' => 0,
    ]);
    QuartalDate::create([
        'id' => 4,
        'nama_quartal' => 'Q4',
        'tanggal_mulai' => '2027-04-01',
        'tanggal_selesai' => '2027-06-30',
        'status_active' => 0,
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

test('auto select quartal selects Q1 before H-1 month of Q2', function () {
    // 31 Agustus 2026: Masih dalam Q1 dan belum masuk 1 September (H-1 bulan Q2)
    Carbon::setTestNow('2026-08-31');

    $selected = QuartalDate::getAutoSelectQuartal();
    expect($selected)->not->toBeNull()
        ->and($selected->id)->toBe(1)
        ->and($selected->nama_quartal)->toBe('Q1');

    expect(QuartalDate::getAutoSelectId())->toBe(1);
});

test('auto select quartal switches to Q2 on H-1 month of Q2 start date', function () {
    // 1 September 2026: Tepat H-1 bulan sebelum Q2 (mulai 1 Oktober 2026)
    Carbon::setTestNow('2026-09-01');

    $selected = QuartalDate::getAutoSelectQuartal();
    expect($selected)->not->toBeNull()
        ->and($selected->id)->toBe(2)
        ->and($selected->nama_quartal)->toBe('Q2');

    expect(QuartalDate::getAutoSelectId())->toBe(2);
});

test('auto select quartal remains Q2 throughout September, October, and November', function () {
    // Pertengahan September
    Carbon::setTestNow('2026-09-15');
    expect(QuartalDate::getAutoSelectId())->toBe(2);

    // Tanggal mulai pelaksanaan Q2
    Carbon::setTestNow('2026-10-01');
    expect(QuartalDate::getAutoSelectId())->toBe(2);

    // Akhir November (sebelum 1 Desember H-1 bulan Q3)
    Carbon::setTestNow('2026-11-30');
    expect(QuartalDate::getAutoSelectId())->toBe(2);
});

test('auto select quartal switches to Q3 on H-1 month of Q3 start date', function () {
    // 1 Desember 2026: Tepat H-1 bulan sebelum Q3 (mulai 1 Januari 2027)
    Carbon::setTestNow('2026-12-01');

    $selected = QuartalDate::getAutoSelectQuartal();
    expect($selected)->not->toBeNull()
        ->and($selected->id)->toBe(3)
        ->and($selected->nama_quartal)->toBe('Q3');

    // Berlanjut sampai akhir Februari 2027
    Carbon::setTestNow('2027-02-28');
    expect(QuartalDate::getAutoSelectId())->toBe(3);
});

test('auto select quartal switches to Q4 on H-1 month of Q4 start date', function () {
    // 1 Maret 2027: Tepat H-1 bulan sebelum Q4 (mulai 1 April 2027)
    Carbon::setTestNow('2027-03-01');

    $selected = QuartalDate::getAutoSelectQuartal();
    expect($selected)->not->toBeNull()
        ->and($selected->id)->toBe(4)
        ->and($selected->nama_quartal)->toBe('Q4');

    // Berlanjut sampai akhir Mei 2027
    Carbon::setTestNow('2027-05-31');
    expect(QuartalDate::getAutoSelectId())->toBe(4);
});

test('auto select quartal accepts explicit date parameter', function () {
    $dateQ2 = Carbon::parse('2026-09-10');
    expect(QuartalDate::getAutoSelectId($dateQ2))->toBe(2);

    $dateQ3 = Carbon::parse('2026-12-15');
    expect(QuartalDate::getAutoSelectId($dateQ3))->toBe(3);
});

test('auto select quartal handles empty table gracefully without error', function () {
    QuartalDate::truncate();

    expect(QuartalDate::getAutoSelectQuartal())->toBeNull();
    expect(QuartalDate::getAutoSelectId())->toBeNull();
});

test('QuartalDate getFilterOptions formats options with date ranges', function () {
    $options = QuartalDate::getFilterOptions();

    expect($options)->toBeArray()
        ->and($options)->toHaveKey(1)
        ->and($options[1])->toContain('Q1')
        ->and($options)->toHaveKey(2)
        ->and($options[2])->toContain('Q2');
});

test('QuartalSelectFilter initializes with proper defaults and custom relationship configuration', function () {
    Carbon::setTestNow('2026-09-01');

    $livewire = Mockery::mock(\Filament\Tables\Contracts\HasTable::class);
    $livewire->shouldReceive('getTableFilterState')->andReturn(['value' => null]);
    $table = new \Filament\Tables\Table($livewire);

    $filter = \App\Filament\Filters\QuartalSelectFilter::make()->table($table);

    expect($filter->getName())->toBe('quartal_filter');
    expect($filter->getLabel())->toBe('Filter Quartal');
    expect($filter->getDefaultState())->toBe(2);

    $filterWithoutDefault = \App\Filament\Filters\QuartalSelectFilter::make()
        ->table($table)
        ->withoutDefault();
    expect($filterWithoutDefault->getDefaultState())->toBeNull();

    $filterWithRel = \App\Filament\Filters\QuartalSelectFilter::make()
        ->forRelationship('tanggalFrekuensiPelaksanaanProject', 'tanggal_mulai');
    expect($filterWithRel)->toBeInstanceOf(\App\Filament\Filters\QuartalSelectFilter::class);
});

