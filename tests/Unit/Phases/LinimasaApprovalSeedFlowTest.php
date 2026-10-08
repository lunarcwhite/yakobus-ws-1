<?php

namespace Tests\Unit\Phases;

use App\Models\Employee;
use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\CreateUserForEmployee;
use App\Utils\Event\EventDataSyncHelper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class LinimasaApprovalSeedFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        \Illuminate\Database\Eloquent\Model::unguard();

        $mockCreateUser = Mockery::mock(CreateUserForEmployee::class);
        $mockCreateUser->shouldReceive('execute')->andReturnNull();
        app()->instance(CreateUserForEmployee::class, $mockCreateUser);

        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name')->default('web');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('model_has_roles')) {
            Schema::create('model_has_roles', function (Blueprint $table) {
                $table->unsignedBigInteger('role_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->index(['model_id', 'model_type']);
            });
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('email')->unique()->nullable();
                $table->string('password')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employee')) {
            Schema::create('employee', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('nama')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('bidang')) {
            Schema::create('bidang', function (Blueprint $table) {
                $table->id();
                $table->string('nama_bidang')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('program_kerja')) {
            Schema::create('program_kerja', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
                $table->string('nama_program_kerja')->nullable();
                $table->string('kode_program_kerja')->nullable();
                $table->string('status')->nullable();
                $table->integer('status_approval')->default(0);
                $table->integer('status_input_project')->default(1);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('outcome')) {
            Schema::create('outcome', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->text('outcome')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
            Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->string('nama_kegiatan')->nullable();
                $table->string('frekuensi')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->string('nama_sub_kegiatan')->nullable();
                $table->string('lokasi_kegiatan')->nullable();
                $table->integer('status_perencanaan')->nullable();
                $table->integer('status_persiapan')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->string('bukti_kehadiran')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('linimasa_program_kerjas')) {
            Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->string('kegiatan')->nullable();
                $table->text('output')->nullable();
                $table->date('rencana_mulai')->nullable();
                $table->date('rencana_selesai')->nullable();
                $table->date('aktual_selesai')->nullable();
                $table->string('url_file')->nullable();
                $table->integer('status')->default(0);
                $table->string('input_phase')->nullable();
                $table->string('slug')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('linimasa_event_frekuensis')) {
            Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->string('kegiatan')->nullable();
                $table->text('output')->nullable();
                $table->date('rencana_mulai')->nullable();
                $table->date('rencana_selesai')->nullable();
                $table->date('aktual_selesai')->nullable();
                $table->string('url_file')->nullable();
                $table->integer('status')->default(0);
                $table->string('input_phase')->nullable();
                $table->string('slug')->nullable();
                $table->timestamps();
            });
        }

        // Tables required for copyPlanningToPreparation and copyDataToFirstFrekuensi
        $simpleTables = [
            'daftar_materis',
            'panitia_program_kerjas',
            'panitia_events',
            'aktor_panitia_program_kerjas',
            'kebutuhan_events',
            'rincian_kebutuhan_events',
            'rundown_tanggals',
            'rundown_events',
            'daftar_sdm_bukan_panitias',
            'aktor_sdm_bukan_panitias',
            'sasaran_peserta_program_kerjas',
            'panitia_event_frekuensis',
            'panitia_event_frekuensi_persiapans',
            'daftar_materi_event_frekuensis',
            'daftar_materi_event_frekuensi_persiapans',
            'daftar_sdm_event_frekuensis',
            'daftar_sdm_event_frekuensi_persiapans',
            'kebutuhan_event_frekuensis',
            'kebutuhan_event_frekuensi_persiapans',
            'rundown_tanggal_frekuensis',
            'rundown_tanggal_frekuensi_persiapans',
            'rundown_event_frekuensis',
            'rundown_event_frekuensi_persiapans',
            'sasaran_peserta_event_frekuensis',
            'sasaran_peserta_kegiatans',
            'output_kunci_frekuensi_kegiatans',
            'tujuan_event_frekuensis',
        ];

        foreach ($simpleTables as $tbl) {
            if (!Schema::hasTable($tbl)) {
                Schema::create($tbl, function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                    $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                    $table->unsignedBigInteger('id_tgl_event')->nullable();
                    $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
                    $table->unsignedBigInteger('id_original')->nullable();
                    $table->timestamps();
                });
            }
        }
    }

    public function test_auto_seeds_preparation_and_implementation_tasks_on_proposal_approval(): void
    {
        $employee = Employee::create(['nama' => 'Budi PIC']);
        $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker HUT']);
        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_employee' => $employee->id,
            'nama_kegiatan' => 'HUT Sekolah',
        ]);

        $frekuensi1 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_employee' => $employee->id,
            'nama_sub_kegiatan' => 'HUT Sekolah Batch 1',
            'tanggal_mulai' => '2026-10-10',
            'tanggal_selesai' => '2026-10-12',
        ]);

        LinimasaProgramKerja::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_employee' => $employee->id,
            'kegiatan' => 'Rapat Koordinasi Persiapan',
            'output' => 'Notulen Rapat',
            'input_phase' => 'Preparation',
            'status' => 0,
        ]);

        // Simulasikan alur saat proposal diapprove
        EventDataSyncHelper::copyDataToFirstFrekuensi($kegiatan);

        // Verifikasi task Preparation ter-seed
        $prepTasks = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $frekuensi1->id)
            ->where('input_phase', 'Preparation')
            ->pluck('kegiatan')
            ->toArray();

        $this->assertContains('Membuat rincian daftar peserta', $prepTasks);
        $this->assertContains('Validasi daftar panitia', $prepTasks);
        $this->assertContains('Validasi daftar materi event', $prepTasks);
        $this->assertContains('Validasi daftar SDM non panitia', $prepTasks);
        $this->assertContains('Validasi daftar kebutuhan', $prepTasks);
        $this->assertContains('Validasi daftar rundown', $prepTasks);
        $this->assertContains('Rapat Koordinasi Persiapan', $prepTasks);

        // Verifikasi task Implementation and Monitoring JUGA ter-seed otomatis saat proposal diapprove
        $pelaksanaanTasks = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $frekuensi1->id)
            ->where('input_phase', 'Implementation and Monitoring')
            ->pluck('kegiatan')
            ->toArray();

        $this->assertContains('Update Output Kunci', $pelaksanaanTasks);
        $this->assertContains('Update Hasil Tujuan Event', $pelaksanaanTasks);
        $this->assertContains('Update realisasi rundown', $pelaksanaanTasks);
    }

    public function test_auto_seeds_preparation_and_implementation_tasks_on_recurring_planning_approval(): void
    {
        $employee = Employee::create(['nama' => 'Ani PIC']);
        $proker = ProgramKerja::create(['nama_program_kerja' => 'Rapat Rutin Bulanan']);
        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_employee' => $employee->id,
            'nama_kegiatan' => 'Rapat Bulanan',
        ]);

        $frekuensi2 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_employee' => $employee->id,
            'nama_sub_kegiatan' => 'Rapat Periode November',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-11-02',
        ]);

        // Panggil copyPlanningToPreparation seperti yang dieksekusi saat planning frekuensi berulang diapprove
        EventDataSyncHelper::copyPlanningToPreparation($frekuensi2);

        $prepTasks = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $frekuensi2->id)
            ->where('input_phase', 'Preparation')
            ->pluck('kegiatan')
            ->toArray();

        $this->assertContains('Membuat rincian daftar peserta', $prepTasks);
        $this->assertContains('Validasi daftar rundown', $prepTasks);

        $pelaksanaanTasks = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $frekuensi2->id)
            ->where('input_phase', 'Implementation and Monitoring')
            ->pluck('kegiatan')
            ->toArray();

        $this->assertContains('Update Output Kunci', $pelaksanaanTasks);
        $this->assertContains('Update Hasil Tujuan Event', $pelaksanaanTasks);
        $this->assertContains('Update realisasi rundown', $pelaksanaanTasks);
    }

    public function test_fallback_employee_works_when_frequency_record_has_null_employee(): void
    {
        $employee = Employee::create(['nama' => 'Joko PIC Parent']);
        $proker = ProgramKerja::create(['nama_program_kerja' => 'Workshop']);
        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_employee' => $employee->id,
            'nama_kegiatan' => 'Workshop Coding',
        ]);

        $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_employee' => null, // Explicitly null
            'nama_sub_kegiatan' => 'Workshop Batch 1',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
        ]);

        EventDataSyncHelper::copyPlanningToPreparation($frekuensi);

        // Record id_employee harus terisi via fallback
        $this->assertEquals($employee->id, $frekuensi->fresh()->id_employee);

        // Seluruh linimasa yang dibuat harus memiliki id_employee yang valid
        $tasksWithoutEmployee = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $frekuensi->id)
            ->whereNull('id_employee')
            ->count();

        $this->assertEquals(0, $tasksWithoutEmployee);
    }

    public function test_manual_sync_is_idempotent_and_does_not_duplicate_tasks(): void
    {
        $employee = Employee::create(['nama' => 'Bambang PIC']);
        $proker = ProgramKerja::create(['nama_program_kerja' => 'Webinar']);
        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_employee' => $employee->id,
            'nama_kegiatan' => 'Webinar AI',
        ]);

        $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_employee' => $employee->id,
            'nama_sub_kegiatan' => 'Webinar AI Sesi 1',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-10',
        ]);

        // First pass: auto-seed saat approval
        EventDataSyncHelper::copyPlanningToPreparation($frekuensi);
        $countFirstPass = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $frekuensi->id)->count();

        // Second pass: panggil ulang seedPelaksanaanTasks (simulasi user klik tombol manual sync)
        $createdSecondPass = EventDataSyncHelper::seedPelaksanaanTasks($frekuensi, $employee->id);
        $this->assertEquals(0, $createdSecondPass);

        $countSecondPass = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $frekuensi->id)->count();
        $this->assertEquals($countFirstPass, $countSecondPass);
    }
}
