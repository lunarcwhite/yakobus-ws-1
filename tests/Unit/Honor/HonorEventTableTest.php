<?php

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Pages\Honor\HonorEvent;
use App\Models\AnggaranProgramKerja;
use App\Models\HonorNonEkskur;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\ReadableTableComponent;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    // Subset kolom disalin dari tests/Unit/Budget/SisaBudgetBatchHelperTest.php
    // (skema efektif hasil migration produksi, tanpa kolom fiktif).
    if (! Schema::hasTable('kategori_item_anggaran')) {
        Schema::create('kategori_item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori_item_anggaran');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('item_anggaran')) {
        Schema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
            $table->string('nama_item_anggaran');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->string('jenis_pencairan_anggaran')->default('Cash');
            $table->integer('status_approval')->default(StatusApprovalPencairanAnggaran::PENDING->value);
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->text('keterangan_kebutuhan_anggaran')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->decimal('jumlah_pengajuan', 15, 2)->default(0);
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('rincian_honor')) {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->decimal('jumlah_honor', 15, 2)->default(0);
            $table->timestamps();
        });
    }
});

test('HonorEvent table state closures evaluate with instance context and exclude rejected pencairan', function () {
    // Kontrak Filament: Page + InteractsWithTable memakai instance method,
    // bukan static ala Resource. Static + $this di closure = Error 500.
    expect((new ReflectionMethod(HonorEvent::class, 'table'))->isStatic())->toBeFalse();

    // Observer sync/cache tidak relevan untuk test closure tabel ini.
    $fixtures = Model::withoutEvents(function () {
        $kategoriHonor = KategoriItemAnggaran::create([
            'nama_kategori_item_anggaran' => 'Honorarium Kegiatan',
        ]);
        $itemHonor = ItemAnggaran::create([
            'nama_item_anggaran' => 'Kegiatan dalam kota - menginap',
            'kategori_item_anggaran_id' => $kategoriHonor->id,
        ]);

        $event = TanggalPelaksanaanKegiatan::create([
            'nama_kegiatan' => 'Event Honor Closure Test',
        ]);

        $anggaranHonor = AnggaranProgramKerja::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_item_anggaran' => $itemHonor->id,
            'harga_satuan' => 9000000,
            'total_budget_line' => 9000000,
        ]);

        $approved = PengajuanPencairanAnggaran::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'jenis_pencairan_anggaran' => 'Transfer Langsung',
            'total_pencairan' => 1000000,
            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
        ]);
        RincianItemPencairanAnggaran::create([
            'id_pencairan_anggaran' => $approved->id,
            'id_anggaran' => $anggaranHonor->id,
            'jumlah_pengajuan' => 1000000,
        ]);

        $rejected = PengajuanPencairanAnggaran::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'jenis_pencairan_anggaran' => 'Transfer Langsung',
            'total_pencairan' => 9000000,
            'status_approval' => StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
        ]);
        RincianItemPencairanAnggaran::create([
            'id_pencairan_anggaran' => $rejected->id,
            'id_anggaran' => $anggaranHonor->id,
            'jumlah_pengajuan' => 9000000,
        ]);

        HonorNonEkskur::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_anggaran_program_kerja' => $anggaranHonor->id,
            'jumlah_honor' => 2000000,
        ]);

        return ['event' => $event, 'anggaranHonor' => $anggaranHonor];
    });

    $page = new HonorEvent();
    // Dengan bug static, eksekusi closure di bawah melempar
    // "Using $this when not in object context".
    $table = $page->table(Table::make(new ReadableTableComponent()));

    $terpakaiState = $table->getColumn('total_honor_terpakai')->getGetStateUsingCallback();
    $sisaState = $table->getColumn('sisa_budget_honor')->getGetStateUsingCallback();

    expect($terpakaiState)->toBeInstanceOf(Closure::class)
        ->and($sisaState)->toBeInstanceOf(Closure::class);

    $record = TanggalPelaksanaanKegiatan::findOrFail($fixtures['event']->id);
    // Simulasi alias withSum() dari query tabel nyata:
    // withSum('rincianHonor as total_honor_terpakai') dan
    // withSum('anggaranProgramKerja as total_honor').
    $record->setAttribute('total_honor_terpakai', (float) $record->rincianHonor()->sum('jumlah_honor'));
    $record->setAttribute('total_honor', (float) $fixtures['anggaranHonor']->total_budget_line);

    // Pencairan rejected 9jt wajib dikecualikan:
    // terpakai = 2jt (rincian honor) + 1jt (pencairan approved).
    expect((float) $terpakaiState($record))->toBe(3000000.0)
        ->and((float) $sisaState($record))->toBe(6000000.0);
});
