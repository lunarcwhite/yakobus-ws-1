<?php

namespace Tests\Unit\Phases\Persiapan;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager;
use App\Models\PengajuanAnggaranTambahan;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema as DbSchema;
use Tests\TestCase;

class TanggalPelaksanaanSortTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        DbSchema::dropIfExists('pengajuan_pencairan_anggarans');
        DbSchema::dropIfExists('pengajuan_anggaran_tambahans');
        DbSchema::dropIfExists('rincian_item_pencairan_anggarans');
        DbSchema::dropIfExists('realisasi_anggarans');
        DbSchema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
        DbSchema::dropIfExists('tanggal_pelaksanaan_kegiatan');

        DbSchema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->timestamps();
        });

        DbSchema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->decimal('jumlah_pengajuan_pencairan_anggaran', 15, 2)->default(0);
            $table->timestamps();
        });

        DbSchema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->timestamps();
        });

        DbSchema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->timestamps();
        });

        DbSchema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('jenis_pencairan_anggaran')->nullable();
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->text('keterangan_kebutuhan_anggaran')->nullable();
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamps();
        });

        DbSchema::create('pengajuan_anggaran_tambahans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('jenis_pencairan_anggaran')->nullable();
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->text('keterangan_kebutuhan')->nullable();
            $table->decimal('total_nominal', 15, 2)->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamps();
        });
    }

    public function test_pengajuan_pencairan_relation_manager_sorts_by_tanggal_pelaksanaan_without_sql_1054_error(): void
    {
        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'nama_kegiatan' => 'Event Alpha',
            'tanggal_mulai_kegiatan' => '2026-08-01',
        ]);

        $tfLate = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'tanggal_mulai' => '2026-10-20',
        ]);

        $tfEarly = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'tanggal_mulai' => '2026-09-05',
        ]);

        // Pencairan 1 with later frequency
        $p1 = PengajuanPencairanAnggaran::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_tgl_frekuensi' => $tfLate->id,
            'keterangan_kebutuhan_anggaran' => 'Pengajuan 1',
        ]);

        // Pencairan 2 with earlier frequency
        $p2 = PengajuanPencairanAnggaran::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_tgl_frekuensi' => $tfEarly->id,
            'keterangan_kebutuhan_anggaran' => 'Pengajuan 2',
        ]);

        $relationManager = new class extends PengajuanPencairanAnggaranRelationManager {
            public function isReadOnly(): bool
            {
                return false;
            }
        };
        $relationManager->ownerRecord = $kegiatan;

        $table = Table::make($relationManager);
        $configuredTable = $relationManager->table($table);

        $column = $configuredTable->getColumn('tanggal_pelaksanaan');
        $this->assertNotNull($column, 'Column tanggal_pelaksanaan harus terdaftar di table');
        $this->assertInstanceOf(TextColumn::class, $column);
        $this->assertTrue($column->isSortable(), 'Column tanggal_pelaksanaan harus sortable');

        // Apply ASC sort
        $queryAsc = PengajuanPencairanAnggaran::query()->where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id);
        $column->applySort($queryAsc, 'asc');
        $resultsAsc = $queryAsc->get();

        $this->assertCount(2, $resultsAsc);
        $this->assertEquals($p2->id, $resultsAsc->first()->id, 'Pencairan dengan tanggal frekuensi lebih awal harus muncul pertama pada sort ASC');
        $this->assertEquals($p1->id, $resultsAsc->last()->id);

        // Apply DESC sort
        $queryDesc = PengajuanPencairanAnggaran::query()->where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id);
        $column->applySort($queryDesc, 'desc');
        $resultsDesc = $queryDesc->get();

        $this->assertCount(2, $resultsDesc);
        $this->assertEquals($p1->id, $resultsDesc->first()->id, 'Pencairan dengan tanggal frekuensi lebih akhir harus muncul pertama pada sort DESC');
        $this->assertEquals($p2->id, $resultsDesc->last()->id);

        // Ensure SQL does NOT contain raw unknown column 'tanggal_pelaksanaan' in order clause
        $sql = $queryAsc->toSql();
        $this->assertStringNotContainsString('order by `tanggal_pelaksanaan`', $sql);
        $this->assertStringNotContainsString('order by "tanggal_pelaksanaan"', $sql);
    }

    public function test_pengajuan_anggaran_tambahan_relation_manager_sorts_by_tanggal_pelaksanaan_without_sql_1054_error(): void
    {
        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'nama_kegiatan' => 'Event Beta',
            'tanggal_mulai_kegiatan' => '2026-08-01',
        ]);

        $tfLate = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'tanggal_mulai' => '2026-11-15',
        ]);

        $tfEarly = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'tanggal_mulai' => '2026-09-10',
        ]);

        $t1 = PengajuanAnggaranTambahan::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_tgl_frekuensi' => $tfLate->id,
            'keterangan_kebutuhan' => 'Tambahan 1',
        ]);

        $t2 = PengajuanAnggaranTambahan::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_tgl_frekuensi' => $tfEarly->id,
            'keterangan_kebutuhan' => 'Tambahan 2',
        ]);

        $relationManager = new class extends PengajuanAnggaranTambahanRelationManager {
            public function isReadOnly(): bool
            {
                return false;
            }
        };
        $relationManager->ownerRecord = $kegiatan;

        $table = Table::make($relationManager);
        $configuredTable = $relationManager->table($table);

        $column = $configuredTable->getColumn('tanggal_pelaksanaan');
        $this->assertNotNull($column, 'Column tanggal_pelaksanaan harus terdaftar di table');
        $this->assertInstanceOf(TextColumn::class, $column);
        $this->assertTrue($column->isSortable(), 'Column tanggal_pelaksanaan harus sortable');

        // Apply ASC sort
        $queryAsc = PengajuanAnggaranTambahan::query()->where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id);
        $column->applySort($queryAsc, 'asc');
        $resultsAsc = $queryAsc->get();

        $this->assertCount(2, $resultsAsc);
        $this->assertEquals($t2->id, $resultsAsc->first()->id, 'Anggaran tambahan dengan tanggal lebih awal harus pertama pada ASC');

        // Apply DESC sort
        $queryDesc = PengajuanAnggaranTambahan::query()->where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id);
        $column->applySort($queryDesc, 'desc');
        $resultsDesc = $queryDesc->get();

        $this->assertCount(2, $resultsDesc);
        $this->assertEquals($t1->id, $resultsDesc->first()->id, 'Anggaran tambahan dengan tanggal lebih akhir harus pertama pada DESC');
    }
}
