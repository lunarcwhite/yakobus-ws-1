<?php

namespace Tests\Unit\Filter;

use App\Enums\Bulan;
use App\Filament\Filters\BulanSelectFilter;
use App\Utils\Formater\BulanFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('dummy_bulan_records');
    Schema::create('dummy_bulan_records', function (Blueprint $table) {
        $table->id();
        $table->string('title')->nullable();
        $table->integer('bulan')->nullable();
        $table->string('bulan_pelaporan')->nullable();
        $table->date('tanggal_dibutuhkan')->nullable();
        $table->timestamps();
    });
});

test('BulanSelectFilter initializes with school year options starting from July', function () {
    $filter = BulanSelectFilter::make('bulan');

    expect($filter->getLabel())->toBe('Bulan');

    $options = $filter->getOptions();
    $keys = array_keys($options);

    // Harus dimulai dari bulan Juli (7) dan diakhiri bulan Juni (6)
    expect($keys[0])->toBe(Bulan::Juli->value)
        ->and($options[Bulan::Juli->value])->toBe('Juli')
        ->and($keys[1])->toBe(Bulan::Agustus->value)
        ->and(end($keys))->toBe(Bulan::Juni->value)
        ->and($options[Bulan::Juni->value])->toBe('Juni')
        ->and(count($options))->toBe(12);
});

test('BulanSelectFilter supports matchByName with school year order', function () {
    $filter = BulanSelectFilter::make('bulan_pelaporan')
        ->matchByName();

    $options = $filter->getOptions();
    $keys = array_keys($options);

    expect($keys[0])->toBe('Juli')
        ->and($options['Juli'])->toBe('Juli')
        ->and($keys[1])->toBe('Agustus')
        ->and(end($keys))->toBe('Juni')
        ->and($options['Juni'])->toBe('Juni');
});

test('BulanSelectFilter supports twoDigit with school year order', function () {
    $filter = BulanSelectFilter::make('bulan')
        ->twoDigit();

    $options = $filter->getOptions();
    $keys = array_keys($options);

    expect($keys[0])->toBe('07')
        ->and($options['07'])->toBe('Juli')
        ->and(end($keys))->toBe('06')
        ->and($options['06'])->toBe('Juni');
});

test('BulanSelectFilter supports fromDatabaseValues ordered by school year', function () {
    // Input acak angka dan string bulan
    $rawValues = ['1', '8', '12', '7', '6', 'Februari', 'Desember'];

    $filter = BulanSelectFilter::make('bulan')
        ->fromDatabaseValues($rawValues);

    $options = $filter->getOptions();
    $keys = array_keys($options);

    // Juli (7) harus menjadi yang pertama
    expect($keys[0])->toBe(7)
        ->and($options[7])->toBe('Juli');
});

test('BulanSelectFilter queries dateColumn using whereMonth', function () {
    $filter = BulanSelectFilter::make('bulan')
        ->dateColumn('tanggal_dibutuhkan');

    $builder = new class extends Model {
        protected $table = 'dummy_bulan_records';
    };

    $query = $builder->newQuery();
    $filter->apply($query, ['value' => '8']);

    $sql = $query->toSql();
    expect($sql)->toContain('tanggal_dibutuhkan');
});

test('BulanSelectFilter queries forEventSchedule using whereHas and whereMonth', function () {
    $filter = BulanSelectFilter::make('bulan_pelaksanaan')
        ->forEventSchedule('tanggalFrekuensiPelaksanaanProject', 'tanggal_mulai');

    $builder = new class extends Model {
        protected $table = 'dummy_bulan_records';

        public function tanggalFrekuensiPelaksanaanProject()
        {
            return $this->hasMany(self::class, 'id');
        }
    };

    $query = $builder->newQuery();
    $filter->apply($query, ['value' => '7']);

    $sql = $query->toSql();
    expect($sql)->toContain('tanggal_mulai');
});

test('BulanFormatter getFilterOptions sorts by school year order', function () {
    $sorted = BulanFormatter::getFilterOptions([2, 8, 1, 7, 12]);
    $keys = array_keys($sorted);

    // Urutan: 7 (Juli), 8 (Agustus), 12 (Desember), 1 (Januari), 2 (Februari)
    expect($keys)->toBe([7, 8, 12, 1, 2]);
});
