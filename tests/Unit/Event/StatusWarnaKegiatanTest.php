<?php

namespace Tests\Unit\Event;

use App\Models\StatusWarnaKegiatan;
use Database\Seeders\StatusWarnaKegiatanSeeder;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StatusWarnaKegiatanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('status_warna_kegiatans');

        $migration = require database_path('migrations/2026_10_13_140000_create_status_warna_kegiatans_table.php');
        $migration->up();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('status_warna_kegiatans');
        parent::tearDown();
    }

    public function test_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('status_warna_kegiatans'));
        $this->assertTrue(Schema::hasColumns('status_warna_kegiatans', [
            'id',
            'status',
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
            'makna' => 'Libur Nasional / Cuti Bersama',
            'masuk_grid' => 'Ya',
            'dihitung_sebagai_hari_terdampak' => 'Tidak',
            'contoh' => 'Hari Raya Idul Fitri, Hari Kemerdekaan',
            'cara_baca' => 'Tidak ada aktivitas belajar mengajar pada hari ini',
        ]);

        $found = StatusWarnaKegiatan::find($statusWarna->id);
        $this->assertEquals('Merah', $found->status);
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
            'makna' => 'Kegiatan benar-benar memblokir atau menggantikan JP kelas/jenjang.',
            'masuk_grid' => 'Ya',
            'dihitung_sebagai_hari_terdampak' => 'Ya',
            'contoh' => 'Field trip satu kelas, event full-class/full-grade.',
            'cara_baca' => 'alarm utama. Ini yang dipakai untuk membaca hari belajar yang benar-benar terdampak.',
        ]);

        $this->assertDatabaseHas('status_warna_kegiatans', [
            'status' => 'BIRU - Routine / Embedded / Academic Replacement',
            'makna' => 'Kegiatan memang terjadi di jam belajar, tetapi merupakan agenda rutin atau pengganti pembelajaran yang sah.',
            'masuk_grid' => 'Ya',
            'dihitung_sebagai_hari_terdampak' => 'Tidak sebagai alarm merah',
            'contoh' => 'Refleksi, upacara, PH/asesmen yang memang terjadwal.',
            'cara_baca' => 'tetap terlihat karena memang terjadi, tetapi jangan dibaca sebagai masalah.',
        ]);

        $this->assertDatabaseHas('status_warna_kegiatans', [
            'status' => 'KUNING - Perlu Detail',
            'makna' => 'Ada potensi benturan, tetapi peserta/kelas/sesi aktual belum cukup spesifik.',
            'masuk_grid' => 'Ya, sebagai warning',
            'dihitung_sebagai_hari_terdampak' => 'Belum',
            'contoh' => 'Bimbingan klasikal tanpa target kelas, program dengan beberapa sesi tetapi tanggal sesi belum rinci.',
            'cara_baca' => 'perlu dikonfirmasi sebelum masuk perhitungan dampak.',
        ]);

        $this->assertDatabaseHas('status_warna_kegiatans', [
            'status' => 'ABU-ABU - False Conflict',
            'makna' => 'Secara data overlap, tetapi tidak memblokir seluruh kelas.',
            'masuk_grid' => 'Tidak di grid utama',
            'dihitung_sebagai_hari_terdampak' => 'Tidak',
            'contoh' => 'Pendampingan individual, kegiatan staf, program window yang tidak berarti kegiatan berlangsung setiap hari.',
            'cara_baca' => 'tidak mengotori kalender utama; tetap disimpan di tabel audit untuk transparansi.',
        ]);
    }

    public function test_migration_down_drops_table(): void
    {
        $migration = require database_path('migrations/2026_10_13_140000_create_status_warna_kegiatans_table.php');
        $migration->down();

        $this->assertFalse(Schema::hasTable('status_warna_kegiatans'));
    }
}
