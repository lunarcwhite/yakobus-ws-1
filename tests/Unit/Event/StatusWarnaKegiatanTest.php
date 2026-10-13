<?php

namespace Tests\Unit\Event;

use App\Models\StatusWarnaKegiatan;
use App\Models\TanggalPelaksanaanKegiatan;
use Database\Seeders\StatusWarnaKegiatanSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StatusWarnaKegiatanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
        Schema::dropIfExists('status_warna_kegiatans');

        $migrationStatus = require database_path('migrations/2026_10_13_140000_create_status_warna_kegiatans_table.php');
        $migrationStatus->up();

        $migrationHex = require database_path('migrations/2026_10_13_160000_add_kode_hex_to_status_warna_kegiatans_table.php');
        $migrationHex->up();

        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan')->nullable();
            $table->timestamps();
        });

        $migrationFk = require database_path('migrations/2026_10_13_150000_add_id_status_warna_kegiatan_to_tanggal_pelaksanaan_kegiatan_table.php');
        $migrationFk->up();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
        Schema::dropIfExists('status_warna_kegiatans');
        parent::tearDown();
    }

    public function test_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('status_warna_kegiatans'));
        $this->assertTrue(Schema::hasColumns('status_warna_kegiatans', [
            'id',
            'status',
            'kode_hex',
            'makna',
            'masuk_grid',
            'dihitung_sebagai_hari_terdampak',
            'contoh',
            'cara_baca',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_status_warna_kegiatan_can_be_created_and_retrieved(): void
    {
        $data = [
            'status' => 'Merah',
            'kode_hex' => '#F4CCCC',
            'makna' => 'Libur Nasional / Cuti Bersama',
            'masuk_grid' => 'Ya',
            'dihitung_sebagai_hari_terdampak' => 'Tidak',
            'contoh' => 'Hari Raya Idul Fitri, Hari Kemerdekaan',
            'cara_baca' => 'Tidak ada aktivitas belajar mengajar pada hari ini',
        ];

        $statusWarna = StatusWarnaKegiatan::create($data);

        $this->assertInstanceOf(StatusWarnaKegiatan::class, $statusWarna);
        $this->assertDatabaseHas('status_warna_kegiatans', [
            'id' => $statusWarna->id,
            'status' => 'Merah',
            'kode_hex' => '#F4CCCC',
            'makna' => 'Libur Nasional / Cuti Bersama',
            'masuk_grid' => 'Ya',
            'dihitung_sebagai_hari_terdampak' => 'Tidak',
            'contoh' => 'Hari Raya Idul Fitri, Hari Kemerdekaan',
            'cara_baca' => 'Tidak ada aktivitas belajar mengajar pada hari ini',
        ]);

        $found = StatusWarnaKegiatan::find($statusWarna->id);
        $this->assertEquals('Merah', $found->status);
        $this->assertEquals('#F4CCCC', $found->kode_hex);
        $this->assertEquals('Libur Nasional / Cuti Bersama', $found->makna);
        $this->assertEquals('Ya', $found->masuk_grid);
        $this->assertEquals('Tidak', $found->dihitung_sebagai_hari_terdampak);
        $this->assertEquals('Hari Raya Idul Fitri, Hari Kemerdekaan', $found->contoh);
        $this->assertEquals('Tidak ada aktivitas belajar mengajar pada hari ini', $found->cara_baca);
    }

    public function test_status_warna_kegiatan_fillable_attributes(): void
    {
        $model = new StatusWarnaKegiatan();
        $expectedFillable = [
            'status',
            'kode_hex',
            'makna',
            'masuk_grid',
            'dihitung_sebagai_hari_terdampak',
            'contoh',
            'cara_baca',
        ];

        $this->assertEquals($expectedFillable, $model->getFillable());
        $this->assertEquals('status_warna_kegiatans', $model->getTable());
    }

    public function test_status_warna_kegiatan_seeder_seeds_all_four_statuses(): void
    {
        $this->seed(StatusWarnaKegiatanSeeder::class);

        $this->assertDatabaseCount('status_warna_kegiatans', 4);

        $this->assertDatabaseHas('status_warna_kegiatans', [
            'status' => 'MERAH - Blocking',
            'kode_hex' => '#F4CCCC',
            'makna' => 'Kegiatan benar-benar memblokir atau menggantikan JP kelas/jenjang.',
            'masuk_grid' => 'Ya',
            'dihitung_sebagai_hari_terdampak' => 'Ya',
            'contoh' => 'Field trip satu kelas, event full-class/full-grade.',
            'cara_baca' => 'alarm utama. Ini yang dipakai untuk membaca hari belajar yang benar-benar terdampak.',
        ]);

        $this->assertDatabaseHas('status_warna_kegiatans', [
            'status' => 'BIRU - Routine / Embedded / Academic Replacement',
            'kode_hex' => '#D9EAF7',
            'makna' => 'Kegiatan memang terjadi di jam belajar, tetapi merupakan agenda rutin atau pengganti pembelajaran yang sah.',
            'masuk_grid' => 'Ya',
            'dihitung_sebagai_hari_terdampak' => 'Tidak sebagai alarm merah',
            'contoh' => 'Refleksi, upacara, PH/asesmen yang memang terjadwal.',
            'cara_baca' => 'tetap terlihat karena memang terjadi, tetapi jangan dibaca sebagai masalah.',
        ]);

        $this->assertDatabaseHas('status_warna_kegiatans', [
            'status' => 'KUNING - Perlu Detail',
            'kode_hex' => '#FFF2CC',
            'makna' => 'Ada potensi benturan, tetapi peserta/kelas/sesi aktual belum cukup spesifik.',
            'masuk_grid' => 'Ya, sebagai warning',
            'dihitung_sebagai_hari_terdampak' => 'Belum',
            'contoh' => 'Bimbingan klasikal tanpa target kelas, program dengan beberapa sesi tetapi tanggal sesi belum rinci.',
            'cara_baca' => 'perlu dikonfirmasi sebelum masuk perhitungan dampak.',
        ]);

        $this->assertDatabaseHas('status_warna_kegiatans', [
            'status' => 'ABU-ABU - False Conflict',
            'kode_hex' => '#E7E6E6',
            'makna' => 'Secara data overlap, tetapi tidak memblokir seluruh kelas.',
            'masuk_grid' => 'Tidak di grid utama',
            'dihitung_sebagai_hari_terdampak' => 'Tidak',
            'contoh' => 'Pendampingan individual, kegiatan staf, program window yang tidak berarti kegiatan berlangsung setiap hari.',
            'cara_baca' => 'tidak mengotori kalender utama; tetap disimpan di tabel audit untuk transparansi.',
        ]);
    }

    public function test_tanggal_pelaksanaan_kegiatan_foreign_key_and_relation(): void
    {
        $this->assertTrue(Schema::hasColumn('tanggal_pelaksanaan_kegiatan', 'id_status_warna_kegiatan'));

        $tglModel = new TanggalPelaksanaanKegiatan();
        $this->assertContains('id_status_warna_kegiatan', $tglModel->getFillable());

        $statusWarna = StatusWarnaKegiatan::create([
            'status' => 'MERAH - Blocking',
            'kode_hex' => '#F4CCCC',
            'makna' => 'Kegiatan benar-benar memblokir atau menggantikan JP kelas/jenjang.',
            'masuk_grid' => 'Ya',
            'dihitung_sebagai_hari_terdampak' => 'Ya',
        ]);

        $kegiatan = TanggalPelaksanaanKegiatan::withoutGlobalScopes()->create([
            'nama_kegiatan' => 'Field Trip Siswa',
            'id_status_warna_kegiatan' => $statusWarna->id,
        ]);

        $this->assertNotNull($kegiatan->statusWarnaKegiatan);
        $this->assertEquals($statusWarna->id, $kegiatan->statusWarnaKegiatan->id);
        $this->assertEquals('MERAH - Blocking', $kegiatan->statusWarnaKegiatan->status);
        $this->assertEquals('#F4CCCC', $kegiatan->statusWarnaKegiatan->kode_hex);

        $this->assertTrue($statusWarna->tanggalPelaksanaanKegiatan->contains($kegiatan));
    }

    public function test_migration_down_drops_foreign_and_table(): void
    {
        $migrationFk = require database_path('migrations/2026_10_13_150000_add_id_status_warna_kegiatan_to_tanggal_pelaksanaan_kegiatan_table.php');
        $migrationFk->down();

        $this->assertFalse(Schema::hasColumn('tanggal_pelaksanaan_kegiatan', 'id_status_warna_kegiatan'));

        $migrationHex = require database_path('migrations/2026_10_13_160000_add_kode_hex_to_status_warna_kegiatans_table.php');
        $migrationHex->down();

        $this->assertFalse(Schema::hasColumn('status_warna_kegiatans', 'kode_hex'));

        $migrationStatus = require database_path('migrations/2026_10_13_140000_create_status_warna_kegiatans_table.php');
        $migrationStatus->down();

        $this->assertFalse(Schema::hasTable('status_warna_kegiatans'));
    }
}
