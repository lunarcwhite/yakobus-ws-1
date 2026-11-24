<?php

namespace Tests\Unit\Event;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\Schemas\TanggalPelaksanaanKegiatanForm;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema as DbSchema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    if (! DbSchema::hasTable('program_kerjas')) {
        DbSchema::create('program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        DbSchema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('approval_proposal')) {
        DbSchema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('kegiatan_output_kuncis')) {
        DbSchema::create('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->string('target')->nullable();
            $table->text('output_kunci')->nullable();
            $table->timestamps();
        });
    }
});

class SasaranPesertaTestLivewireComponent extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas
{
    use \Filament\Schemas\Concerns\InteractsWithSchemas;

    public function render()
    {
        return '<div></div>';
    }
}

function getSasaranPesertaSectionAndRepeater(): array
{
    $livewire = new SasaranPesertaTestLivewireComponent();
    $schema = Schema::make($livewire);
    $schema->model(TanggalPelaksanaanKegiatan::class);
    $configured = TanggalPelaksanaanKegiatanForm::configure($schema);

    $findComponents = function ($components) use (&$findComponents) {
        $sectionFound = null;
        $repeaterFound = null;

        foreach ($components as $component) {
            if ($component instanceof Section) {
                foreach ($component->getChildComponents() as $child) {
                    if ($child instanceof Repeater && $child->getName() === 'sasaran_Peserta') {
                        $sectionFound = $component;
                        $repeaterFound = $child;
                        return [$sectionFound, $repeaterFound];
                    }
                }
            }

            if (method_exists($component, 'getChildComponents')) {
                [$s, $r] = $findComponents($component->getChildComponents());
                if ($s && $r) {
                    return [$s, $r];
                }
            }
        }

        return [$sectionFound, $repeaterFound];
    };

    return $findComponents($configured->getComponents());
}

test('Section heading handles empty strings, nulls, and non-numeric values without TypeError', function () {
    [$section] = getSasaranPesertaSectionAndRepeater();

    expect($section)->not->toBeNull();
    expect($section->getKey())->toBe('section_target_peserta');

    // Skenario state sasaran_Peserta yang memicu TypeError int + string di PHP 8.x
    $testCases = [
        // 1. Array berisi string kosong "" (hasil backspace/clear input) dan null
        [
            'items' => [
                ['id_jenjang' => 1, 'jumlah_peserta' => ''],
                ['id_jenjang' => 2, 'jumlah_peserta' => null],
                ['id_jenjang' => 3, 'jumlah_peserta' => '30'],
                ['id_jenjang' => 4, 'jumlah_peserta' => 20],
            ],
            'expectedHeading' => 'Total peserta: 50 Peserta',
        ],
        // 2. Array berisi baris baru tanpa jumlah_peserta
        [
            'items' => [
                ['id_jenjang' => 1],
                ['id_jenjang' => 2, 'jumlah_peserta' => ''],
            ],
            'expectedHeading' => 'Total peserta: 0 Peserta',
        ],
        // 3. Array berisi string non-numerik acak
        [
            'items' => [
                ['jumlah_peserta' => 'abc'],
                ['jumlah_peserta' => '   '],
                ['jumlah_peserta' => '100'],
            ],
            'expectedHeading' => 'Total peserta: 100 Peserta',
        ],
        // 4. Null state (belum ada repeater items)
        [
            'items' => null,
            'expectedHeading' => 'Total peserta: 0 Peserta',
        ],
        // 5. Empty array
        [
            'items' => [],
            'expectedHeading' => 'Total peserta: 0 Peserta',
        ],
        // 6. Object items (jika model Eloquent langsung dipass)
        [
            'items' => [
                (object) ['jumlah_peserta' => '45'],
                (object) ['jumlah_peserta' => ''],
                (object) ['jumlah_peserta' => 15],
            ],
            'expectedHeading' => 'Total peserta: 60 Peserta',
        ],
    ];

    foreach ($testCases as $index => $case) {
        $mockGet = new class($section, $case['items']) extends \Filament\Schemas\Components\Utilities\Get {
            public function __construct(
                \Filament\Schemas\Components\Component $component,
                private mixed $items,
            ) {
                parent::__construct($component);
            }

            public function __invoke(string|\Filament\Schemas\Components\Component $path = '', bool $isAbsolute = false): mixed
            {
                if ($path === 'sasaran_Peserta') {
                    return $this->items;
                }
                return null;
            }
        };

        // Evaluasi closure heading Section
        $getClosure = \Closure::bind(function () {
            return $this->heading;
        }, $section, Section::class);

        $headingClosure = $getClosure();

        expect($headingClosure)->toBeCallable();
        $result = $headingClosure($mockGet);

        expect($result)->toBe($case['expectedHeading'], "Gagal pada skenario index {$index}");
    }
});

test('Repeater itemLabel renders safely for various state formats without undefined key notices', function () {
    [, $repeater] = getSasaranPesertaSectionAndRepeater();

    expect($repeater)->not->toBeNull();

    $getItemLabelClosure = \Closure::bind(function () {
        return $this->itemLabel;
    }, $repeater, Repeater::class);

    $labelClosure = $getItemLabelClosure();
    expect($labelClosure)->toBeCallable();

    // 1. Kosong total
    expect($labelClosure([]))->toBe('Peserta nomor - ');

    // 2. String kosong
    expect($labelClosure(['jumlah_peserta' => '']))->toBe('Peserta nomor - ');

    // 3. Null
    expect($labelClosure(['jumlah_peserta' => null]))->toBe('Peserta nomor - ');

    // 4. Angka numerik
    expect($labelClosure(['jumlah_peserta' => 75]))->toBe('75 Peserta - Peserta nomor - ');

    // 5. String numerik
    expect($labelClosure(['jumlah_peserta' => '150']))->toBe('150 Peserta - Peserta nomor - ');
});
