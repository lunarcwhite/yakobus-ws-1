<?php

namespace Tests\Unit\Event;

use App\Models\AktorPanitiaFrekuensiPersiapan;
use App\Models\AktorSdmEventFrekuensiPersiapan;
use App\Models\DaftarMateriEventFrekuensiPersiapan;
use App\Models\DaftarSDMEventFrekuensiPersiapan;
use App\Models\Employee;
use App\Models\KategoriAktor;
use App\Models\PanitiaEventFrekuensiPersiapan;
use App\Models\PeranPanitia;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\RundownEventFrekuensiPersiapan;
use App\Models\RundownTanggalFrekuensiPersiapan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Event\PelaksanaanDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PelaksanaanDetailHelperTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('bukti_kehadiran')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('kategori_aktors');
        Schema::create('kategori_aktors', function (Blueprint $table) {
            $table->id();
            $table->string('kategori')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('rincian_peserta_event_frekuensis');
        Schema::create('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_kategori_aktor')->nullable();
            $table->string('nama_peserta')->nullable();
            $table->string('jenjang')->nullable();
            $table->string('unit')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });

        Schema::dropIfExists('peran_panitias');
        Schema::create('peran_panitias', function (Blueprint $table) {
            $table->id();
            $table->string('peran_panitia')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('panitia_event_frekuensi_persiapans');
        Schema::create('panitia_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_peran_panitia')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('employee');
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->string('nik')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('aktor_panitia_frekuensi_persiapans');
        Schema::create('aktor_panitia_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_frekuensi_persiapan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('sumber')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });

        Schema::dropIfExists('daftar_sdm_event_frekuensi_persiapans');
        Schema::create('daftar_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('peran')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('aktor_sdm_event_frekuensi_persiapans');
        Schema::create('aktor_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_daftar_sdm_frekuensi_persiapan')->nullable();
            $table->string('nama')->nullable();
            $table->string('sumber')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });

        Schema::dropIfExists('rundown_tanggal_frekuensi_persiapans');
        Schema::create('rundown_tanggal_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->date('tanggal')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('daftar_materi_event_frekuensi_persiapans');
        Schema::create('daftar_materi_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('materi')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('rundown_event_frekuensi_persiapans');
        Schema::create('rundown_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_rundown_persiapan')->nullable();
            $table->string('jam_mulai')->nullable();
            $table->string('jam_selesai')->nullable();
            $table->string('aktivitas')->nullable();
            $table->string('PIC')->nullable();
            $table->string('lokasi')->nullable();
            $table->unsignedBigInteger('id_daftar_materi_persiapan')->nullable();
            $table->string('aktual_tanggal')->nullable();
            $table->string('aktual_mulai')->nullable();
            $table->string('aktual_selesai')->nullable();
            $table->boolean('materi_tersampaikan')->default(false);
            $table->timestamps();
        });
    }

    public function test_get_detail_data_returns_accurate_peserta_panitia_sdm_and_rundown_breakdown(): void
    {
        // Setup parent event
        $freq = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => 1,
            'bukti_kehadiran' => 'bukti/absensi.pdf',
        ]);

        // 1. Peserta: 2 hadir, 1 tidak hadir
        $kategori = KategoriAktor::create(['kategori' => 'Siswa']);
        RincianPesertaEventFrekuensi::create([
            'id_tgl_frekuensi' => $freq->id,
            'id_kategori_aktor' => $kategori->id,
            'nama_peserta' => 'Budi Santoso',
            'jenjang' => 'SMP',
            'unit' => 'SMP Yakobus',
            'kehadiran' => 1,
        ]);
        RincianPesertaEventFrekuensi::create([
            'id_tgl_frekuensi' => $freq->id,
            'id_kategori_aktor' => $kategori->id,
            'nama_peserta' => 'Ani Wijaya',
            'jenjang' => 'SMP',
            'unit' => 'SMP Yakobus',
            'kehadiran' => 1,
        ]);
        RincianPesertaEventFrekuensi::create([
            'id_tgl_frekuensi' => $freq->id,
            'id_kategori_aktor' => $kategori->id,
            'nama_peserta' => 'Candra',
            'jenjang' => 'SMP',
            'unit' => 'SMP Yakobus',
            'kehadiran' => 0,
        ]);

        // 2. Panitia: 1 hadir, 1 tidak hadir
        $peran = PeranPanitia::create(['peran_panitia' => 'Ketua Pelaksana']);
        $panitiaParent = PanitiaEventFrekuensiPersiapan::create([
            'id_tgl_frekuensi' => $freq->id,
            'id_peran_panitia' => $peran->id,
            'tugas' => 'Mengkoordinir jalannya acara',
        ]);
        $emp1 = Employee::create(['nama' => 'John Doe', 'nik' => 'EMP001']);
        $emp2 = Employee::create(['nama' => 'Jane Doe', 'nik' => 'EMP002']);
        AktorPanitiaFrekuensiPersiapan::create([
            'id_panitia_frekuensi_persiapan' => $panitiaParent->id,
            'id_employee' => $emp1->id,
            'sumber' => 'Internal',
            'kehadiran' => 1,
        ]);
        AktorPanitiaFrekuensiPersiapan::create([
            'id_panitia_frekuensi_persiapan' => $panitiaParent->id,
            'id_employee' => $emp2->id,
            'sumber' => 'Internal',
            'kehadiran' => 0,
        ]);

        // 3. SDM Non-Panitia: 1 hadir
        $sdmParent = DaftarSDMEventFrekuensiPersiapan::create([
            'id_tgl_frekuensi' => $freq->id,
            'peran' => 'Narasumber',
            'tugas' => 'Membawakan materi kepemimpinan',
        ]);
        AktorSdmEventFrekuensiPersiapan::create([
            'id_daftar_sdm_frekuensi_persiapan' => $sdmParent->id,
            'nama' => 'Dr. Suwandi',
            'sumber' => 'Eksternal',
            'kehadiran' => 1,
        ]);

        // 4. Rundown: 2 kegiatan, 1 tersampaikan, 1 belum
        $tglRundown = RundownTanggalFrekuensiPersiapan::create([
            'id_tgl_frekuensi' => $freq->id,
            'tanggal' => '2026-10-15',
        ]);
        $materi = DaftarMateriEventFrekuensiPersiapan::create([
            'id_tgl_frekuensi' => $freq->id,
            'materi' => 'Pengantar Kepemimpinan',
        ]);
        RundownEventFrekuensiPersiapan::create([
            'id_tanggal_rundown_persiapan' => $tglRundown->id,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'aktivitas' => 'Sesi 1 Materi Inti',
            'PIC' => 'Budi',
            'lokasi' => 'Aula',
            'id_daftar_materi_persiapan' => $materi->id,
            'materi_tersampaikan' => 1,
        ]);
        RundownEventFrekuensiPersiapan::create([
            'id_tanggal_rundown_persiapan' => $tglRundown->id,
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'aktivitas' => 'Sesi Tanya Jawab',
            'PIC' => 'Budi',
            'lokasi' => 'Aula',
            'materi_tersampaikan' => 0,
        ]);

        // Execute Helper
        $data = PelaksanaanDetailHelper::getDetailData($freq);

        // Assert Peserta
        $this->assertEquals(3, $data['peserta']['total']);
        $this->assertEquals(2, $data['peserta']['hadir']);
        $this->assertEquals(1, $data['peserta']['tidak_hadir']);
        $this->assertEquals(66.7, $data['peserta']['persentase']);
        $this->assertEquals('bukti/absensi.pdf', $data['peserta']['bukti_kehadiran']);

        // Assert Panitia
        $this->assertEquals(2, $data['panitia']['total']);
        $this->assertEquals(1, $data['panitia']['hadir']);
        $this->assertEquals(1, $data['panitia']['tidak_hadir']);
        $this->assertEquals(50.0, $data['panitia']['persentase']);

        // Assert SDM
        $this->assertEquals(1, $data['sdm']['total']);
        $this->assertEquals(1, $data['sdm']['hadir']);
        $this->assertEquals(0, $data['sdm']['tidak_hadir']);
        $this->assertEquals(100.0, $data['sdm']['persentase']);

        // Assert Rundown
        $this->assertEquals(2, $data['rundown']['total']);
        $this->assertEquals(1, $data['rundown']['tersampaikan']);
        $this->assertEquals(1, $data['rundown']['belum_tersampaikan']);
        $this->assertEquals(50.0, $data['rundown']['persentase']);
        $this->assertSame('1/1 materi (100%)', PelaksanaanDetailHelper::getPenyampaianMateriLabel($freq));
        $this->assertSame('1/2 materi (50%)', PelaksanaanDetailHelper::formatPenyampaianMateri(1, 2));
    }

    public function test_get_detail_data_handles_empty_records_cleanly(): void
    {
        $freq = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => 2,
        ]);

        $data = PelaksanaanDetailHelper::getDetailData($freq);

        $this->assertEquals(0, $data['peserta']['total']);
        $this->assertEquals(0, $data['peserta']['hadir']);
        $this->assertEquals(0, $data['peserta']['persentase']);
        $this->assertNull($data['peserta']['bukti_kehadiran']);

        $this->assertEquals(0, $data['panitia']['total']);
        $this->assertEquals(0, $data['panitia']['persentase']);

        $this->assertEquals(0, $data['sdm']['total']);
        $this->assertEquals(0, $data['sdm']['persentase']);

        $this->assertEquals(0, $data['rundown']['total']);
        $this->assertEquals(0, $data['rundown']['persentase']);
        $this->assertSame('0/0 materi (0%)', PelaksanaanDetailHelper::getPenyampaianMateriLabel($freq));
    }
}
