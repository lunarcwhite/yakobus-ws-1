<?php

use App\Models\AnggaranProgramKerja;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\ItemAnggaran;
use App\Models\SumberDana;
use App\Models\TahunPelajaran;
use App\Models\Organization;
use App\Enums\StatusActiveEvent;
use App\Utils\Budget\BudgetStat;
use App\Filament\Resources\AnggaranProgramKerjas\Pages\CreateAnggaranProgramKerja;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('anggaran_program_kerja');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('sumber_danas');
    Schema::dropIfExists('item_anggaran');
    Schema::dropIfExists('kategori_item_anggaran');
    Schema::dropIfExists('update_anggaran_program_kerja');
    Schema::dropIfExists('activity_log');

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->string('nama_organisasi')->nullable();
        $table->string('nama_organization')->nullable();
        $table->decimal('anggaran_organization', 18, 5)->default(100000000);
        $table->decimal('anggaran_event_peserta_didik', 18, 5)->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('nama_tahun_pelajaran')->nullable();
        $table->boolean('is_active')->default(1);
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->string('nama_program_kerja')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->integer('status_approval')->default(0);
        $table->integer('status_input_project')->default(1);
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->decimal('max_anggaran', 18, 5)->default(0);
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('indikator_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('output_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja_investasis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->string('nama_lengkap')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->boolean('status_approved')->default(0);
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->tinyInteger('is_active')->default(1);
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('kategori_item_anggaran', function (Blueprint $table) {
        $table->id();
        $table->string('nama_kategori_item_anggaran')->nullable();
        $table->timestamps();
    });

    Schema::create('item_anggaran', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
        $table->string('nama_item_anggaran')->nullable();
        $table->timestamps();
    });

    Schema::create('sumber_danas', function (Blueprint $table) {
        $table->id();
        $table->string('sumber_dana')->nullable();
        $table->string('slug')->nullable();
        $table->timestamps();
    });

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->unsignedBigInteger('id_sumber_dana')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->string('keterangan')->nullable();
        $table->float('q1_kuantitas')->default(1);
        $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
        $table->float('q2_frekuensi')->default(1);
        $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
        $table->float('q3_volume')->default(1);
        $table->unsignedBigInteger('id_satuan_volume')->nullable();
        $table->decimal('harga_satuan', 18, 5)->default(0);
        $table->decimal('total_budget_line', 18, 5)->nullable();
        $table->string('input_phase')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->unsignedBigInteger('id_sumber_dana')->nullable();
        $table->decimal('total_budget_line', 18, 5)->default(0);
        $table->timestamps();
    });

    Schema::create('activity_log', function (Blueprint $table) {
        $table->id();
        $table->string('log_name')->nullable();
        $table->text('description')->nullable();
        $table->nullableMorphs('subject', 'subject');
        $table->nullableMorphs('causer', 'causer');
        $table->json('properties')->nullable();
        $table->uuid('batch_uuid')->nullable();
        $table->string('event')->nullable();
        $table->timestamps();
    });

    DB::table('tahun_pelajaran')->insert([
        'id' => 1,
        'nama_tahun_pelajaran' => '2026/2027',
        'is_active' => 1,
    ]);

    DB::table('organization')->insert([
        'id' => 1,
        'nama_organization' => 'Unit SD',
        'is_active' => 1,
    ]);
});

it('calculates total_budget_line automatically on saving AnggaranProgramKerja', function () {
    $item = AnggaranProgramKerja::withoutGlobalScopes()->create([
        'id_program_kerja' => 1,
        'q1_kuantitas' => 10,
        'q2_frekuensi' => 2,
        'q3_volume' => 3,
        'harga_satuan' => 50000,
    ]);

    expect((float) $item->total_budget_line)->toBe(3000000.0);
});

it('dynamically computes total_budget_line via accessor when database value is null', function () {
    DB::table('anggaran_program_kerja')->insert([
        'id' => 100,
        'id_program_kerja' => 1,
        'q1_kuantitas' => 5,
        'q2_frekuensi' => 2,
        'q3_volume' => 1,
        'harga_satuan' => 20000,
        'total_budget_line' => null,
    ]);

    $item = AnggaranProgramKerja::withoutGlobalScopes()->find(100);
    expect($item->getAttributes()['total_budget_line'])->toBeNull()
        ->and((float) $item->total_budget_line)->toBe(200000.0);
});

it('ensures CreateAnggaranProgramKerja creates budget lines with total_budget_line and input_phase', function () {
    $proker = ProgramKerja::withoutGlobalScopes()->create([
        'id' => 10,
        'nama_program_kerja' => 'Raker Project',
        'id_organization' => 1,
        'id_tahun_pelajaran' => 1,
    ]);

    $event = TanggalPelaksanaanKegiatan::withoutGlobalScopes()->create([
        'id' => 50,
        'id_program_kerja' => 10,
        'nama_kegiatan' => 'Event Raker',
        'is_active' => StatusActiveEvent::ACTIVE->value,
    ]);

    $sumber = SumberDana::create([
        'id' => 1,
        'sumber_dana' => 'SPP',
        'slug' => 'spp',
    ]);

    $itemAnggaran = ItemAnggaran::create([
        'id' => 1,
        'nama_item_anggaran' => 'Konsumsi',
    ]);

    $data = [
        'id_program_kerja' => 10,
        'tanggalPelaksanaanKegiatan' => [
            [
                'id_tanggal_pelaksanaan_kegiatan' => 50,
                'budgetCategory' => [
                    [
                        'items' => [
                            [
                                'id_item_anggaran' => 1,
                                'id_sumber_dana' => 1,
                                'budgetLine' => [
                                    [
                                        'keterangan' => 'Makan siang',
                                        'q1_kuantitas' => 20,
                                        'q2_frekuensi' => 1,
                                        'q3_volume' => 1,
                                        'harga_satuan' => '35000',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $page = new class extends CreateAnggaranProgramKerja {
        public function callCreation(array $data) {
            return $this->handleRecordCreation($data);
        }
    };

    $page->callCreation($data);

    $inserted = AnggaranProgramKerja::withoutGlobalScopes()->where('id_program_kerja', 10)->first();
    expect($inserted)->not->toBeNull()
        ->and((float) $inserted->total_budget_line)->toBe(700000.0)
        ->and($inserted->input_phase)->toBe('Planning');

    $phases = BudgetStat::getAllocationPhases(['program_kerja_ids' => [10]]);
    expect($phases)->not->toBeEmpty()
        ->and($phases->first()['perencanaan'])->toBe(700000.0);
});
