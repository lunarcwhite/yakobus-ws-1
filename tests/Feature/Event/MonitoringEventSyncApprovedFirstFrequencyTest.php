<?php

namespace Tests\Feature\Event;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Filament\Pages\Event\MonitoringEvent;
use App\Models\ApprovalProposal;
use App\Models\DaftarMateri;
use App\Models\DaftarMateriEventFrekuensi;
use App\Models\DaftarMateriEventFrekuensiPersiapan;
use App\Models\Employee;
use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\CreateUserForEmployee;
use App\Utils\Event\EventDataSyncHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Mockery;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MonitoringEventSyncApprovedFirstFrequencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        $mockCreateUser = Mockery::mock(CreateUserForEmployee::class);
        $mockCreateUser->shouldReceive('execute')->andReturnNull();
        app()->instance(CreateUserForEmployee::class, $mockCreateUser);

        $this->createSchema();
    }

    private function createSchema(): void
    {
        if (! Schema::hasTable('organization')) {
            Schema::create('organization', function (Blueprint $table) {
                $table->id();
                $table->string('nama_organization')->nullable();
                $table->string('nama_organization_full')->nullable();
                $table->string('kategori')->nullable();
                $table->decimal('anggaran_organization', 15, 2)->default(0);
                $table->integer('jumlah_siswa')->default(0);
                $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
                $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tahun_pelajaran')) {
            Schema::create('tahun_pelajaran', function (Blueprint $table) {
                $table->id();
                $table->string('tahun_pelajaran');
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->boolean('is_active')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('user_organization')) {
            Schema::create('user_organization', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_user');
                $table->unsignedBigInteger('id_organization');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('employee')) {
            Schema::create('employee', function (Blueprint $table) {
                $table->id();
                $table->string('nama')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('email')->nullable();
                $table->string('unit')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('employee_organization')) {
            Schema::create('employee_organization', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_employee');
                $table->unsignedBigInteger('id_organization');
                $table->timestamps();
            });
        }

        foreach (['roles', 'permissions'] as $tbl) {
            if (! Schema::hasTable($tbl)) {
                Schema::create($tbl, function (Blueprint $table) {
                    $table->id();
                    $table->string('name');
                    $table->string('guard_name')->default('web');
                    $table->timestamps();
                });
            }
        }

        if (! Schema::hasTable('model_has_permissions')) {
            Schema::create('model_has_permissions', function (Blueprint $table) {
                $table->unsignedBigInteger('permission_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
            });
        }

        if (! Schema::hasTable('role_has_permissions')) {
            Schema::create('role_has_permissions', function (Blueprint $table) {
                $table->unsignedBigInteger('permission_id');
                $table->unsignedBigInteger('role_id');
            });
        }

        if (! Schema::hasTable('model_has_roles')) {
            Schema::create('model_has_roles', function (Blueprint $table) {
                $table->unsignedBigInteger('role_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
            });
        }

        if (! Schema::hasTable('program_kerja')) {
            Schema::create('program_kerja', function (Blueprint $table) {
                $table->id();
                $table->string('nama_program_kerja')->nullable();
                $table->string('kode_program_kerja')->nullable();
                $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->integer('status_input_project')->default(1);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('status_warna_kegiatans')) {
            Schema::create('status_warna_kegiatans', function (Blueprint $table) {
                $table->id();
                $table->string('status')->nullable();
                $table->string('kode_hex')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
            Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->unsignedBigInteger('id_status_warna_kegiatan')->nullable();
                $table->string('nama_kegiatan')->nullable();
                $table->string('nama_sub_kegiatan')->nullable();
                $table->date('tanggal_mulai_kegiatan')->nullable();
                $table->date('tanggal_selesai_kegiatan')->nullable();
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->unsignedTinyInteger('frekuensi')->default(1);
                $table->unsignedTinyInteger('is_active')->default(1);
                $table->string('lokasi_kegiatan')->nullable();
                $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->string('nama_sub_kegiatan')->nullable();
                $table->string('lokasi_kegiatan')->nullable();
                $table->integer('status_perencanaan')->nullable();
                $table->integer('status_persiapan')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('pelaksanaan_submitted_at')->nullable();
                $table->timestamp('lpj_submitted_at')->nullable();
                $table->string('bukti_kehadiran')->nullable();
                $table->unsignedTinyInteger('is_active')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('approval_proposal')) {
            Schema::create('approval_proposal', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                $table->integer('status_under_review')->default(0);
                $table->timestamp('stamp_waktu_under_review')->nullable();
                $table->integer('status_approved')->nullable();
                $table->timestamp('stamp_waktu_approved')->nullable();
                $table->timestamp('stamp_diajukan_ke_kepala_unit')->nullable();
                $table->timestamp('stamp_diapprove_kepala_unit')->nullable();
                $table->timestamps();
            });
        }

        foreach (['linimasa_program_kerjas', 'linimasa_event_frekuensis'] as $tbl) {
            if (! Schema::hasTable($tbl)) {
                Schema::create($tbl, function (Blueprint $table) use ($tbl) {
                    $table->id();
                    if ($tbl === 'linimasa_program_kerjas') {
                        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                    } else {
                        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                    }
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
        }

        foreach ([
            'daftar_materis',
            'daftar_materi_event_frekuensis',
            'daftar_materi_event_frekuensi_persiapans',
        ] as $tbl) {
            if (! Schema::hasTable($tbl)) {
                Schema::create($tbl, function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('id_program_kerja')->nullable();
                    $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                    $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                    $table->unsignedBigInteger('id_original')->nullable();
                    $table->string('materi')->nullable();
                    $table->text('deskripsi')->nullable();
                    $table->timestamps();
                });
            }
        }

        $simpleTables = [
            'panitia_program_kerjas',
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
            'daftar_sdm_event_frekuensis',
            'daftar_sdm_event_frekuensi_persiapans',
            'kebutuhan_event_frekuensis',
            'kebutuhan_event_frekuensi_persiapans',
            'rundown_tanggal_frekuensis',
            'rundown_tanggal_frekuensi_persiapans',
            'rundown_event_frekuensis',
            'rundown_event_frekuensi_persiapans',
            'sasaran_peserta_event_frekuensis',
            'output_kunci_frekuensi_kegiatans',
            'tujuan_event_frekuensis',
            'bi_weekly_dates',
            'outcome',
            'anggaran_program_kerja',
            'bidang',
            'siswas',
            'kelas',
            'sasaran_peserta_program_kerja',
            'activity_log',
        ];

        foreach ($simpleTables as $tbl) {
            if (! Schema::hasTable($tbl)) {
                Schema::create($tbl, function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('id_program_kerja')->nullable();
                    $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                    $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                    $table->unsignedBigInteger('id_tgl_event')->nullable();
                    $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
                    $table->unsignedBigInteger('id_original')->nullable();
                    $table->unsignedBigInteger('id_organization')->nullable();
                    $table->string('nama_bidang')->nullable();
                    $table->decimal('total_budget_line', 15, 2)->default(0);
                    $table->timestamps();
                });
            }
        }

        Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
        $kuRole = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
        $viewPerm = Permission::firstOrCreate(['name' => 'View:MonitoringEvent', 'guard_name' => 'web']);
        $kuRole->givePermissionTo($viewPerm);
    }

    public function test_sync_all_approved_first_frequencies_handles_empty_partial_and_submitted_cases_safely(): void
    {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'SMP']);
        $emp = Employee::create(['nama' => 'Martinus Zebua', 'email' => 'mz@mail.com']);
        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Proker Test',
            'id_tahun_pelajaran' => $tp->id,
            'id_organization' => $org->id,
        ]);

        // Case 1: Approved, no linimasa on first freq (like Freq 37518)
        $ev1 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_employee' => $emp->id,
            'nama_kegiatan' => 'Event Kosong',
            'frekuensi' => 1,
            'lokasi_kegiatan' => 'Aula',
        ]);
        $f1 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev1->id,
            'tanggal_mulai' => '2026-08-10',
            'tanggal_selesai' => '2026-08-10',
            'status_perencanaan' => null,
        ]);
        ApprovalProposal::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $ev1->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        ]);
        DaftarMateri::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $ev1->id,
            'materi' => 'Materi 1',
            'deskripsi' => 'Desc 1',
        ]);
        LinimasaProgramKerja::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev1->id,
            'id_employee' => $emp->id,
            'kegiatan' => 'Melengkapi data event (lokasi, output kunci, dll)',
            'input_phase' => 'Planning',
            'status' => 1,
            'aktual_selesai' => '2026-08-01',
        ]);

        // Case 2: Approved, partial linimasa with completed tasks, pelaksanaan_submitted_at = null (like Freq 37528)
        $ev2 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_employee' => $emp->id,
            'nama_kegiatan' => 'Event Partial',
            'frekuensi' => 1,
        ]);
        $f2 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev2->id,
            'id_employee' => $emp->id,
            'tanggal_mulai' => '2026-08-15',
            'tanggal_selesai' => '2026-08-15',
            'status_perencanaan' => null,
        ]);
        ApprovalProposal::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $ev2->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        ]);
        LinimasaProgramKerja::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev2->id,
            'id_employee' => $emp->id,
            'kegiatan' => 'Planning Task Blueprint',
            'input_phase' => 'Planning',
            'status' => 1,
            'aktual_selesai' => '2026-08-02',
        ]);
        LinimasaEventFrekuensi::create([
            'id_tgl_frekuensi' => $f2->id,
            'id_employee' => $emp->id,
            'kegiatan' => 'Update kehadiran peserta',
            'input_phase' => 'Implementation and Monitoring',
            'status' => 1,
            'aktual_selesai' => '2026-08-16',
        ]);

        // Case 3: Approved, pelaksanaan already submitted, 13 completed linimasa tasks (like Freq 22103)
        $ev3 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_employee' => $emp->id,
            'nama_kegiatan' => 'Petualangan Yakobian',
            'frekuensi' => 1,
        ]);
        $submittedAt = '2026-11-26 14:39:03';
        $f3 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev3->id,
            'id_employee' => $emp->id,
            'tanggal_mulai' => '2026-08-26',
            'tanggal_selesai' => '2026-08-26',
            'status_perencanaan' => null,
            'pelaksanaan_submitted_at' => $submittedAt,
        ]);
        ApprovalProposal::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $ev3->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        ]);
        DaftarMateri::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $ev3->id,
            'materi' => 'Materi Yakobian',
            'deskripsi' => 'Desc Yakobian',
        ]);
        LinimasaProgramKerja::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev3->id,
            'id_employee' => $emp->id,
            'kegiatan' => 'Sosialisasi proyek',
            'input_phase' => 'Preparation',
            'status' => 0,
        ]);
        LinimasaEventFrekuensi::create([
            'id_tgl_frekuensi' => $f3->id,
            'id_employee' => $emp->id,
            'kegiatan' => 'Update Output Kunci',
            'input_phase' => 'Implementation and Monitoring',
            'status' => 1,
            'aktual_selesai' => '2026-11-26',
        ]);

        // Case 4: Multi-date event whose 1st frequency is already APPROVED and 2nd is NULL (must NOT touch 2nd)
        $ev4 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_employee' => $emp->id,
            'nama_kegiatan' => 'Event Multi Tanggal',
            'frekuensi' => 2,
        ]);
        $f4a = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev4->id,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2026-09-01',
            'status_perencanaan' => StatusPerencanaan::APPROVED,
        ]);
        $f4b = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev4->id,
            'tanggal_mulai' => '2026-09-08',
            'tanggal_selesai' => '2026-09-08',
            'status_perencanaan' => null,
        ]);
        ApprovalProposal::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $ev4->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        ]);

        // Case 5: Pending proposal (not DIAPPROVE_FINANCE) must remain NULL
        $ev5 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_employee' => $emp->id,
            'nama_kegiatan' => 'Event Belum Approve',
            'frekuensi' => 1,
        ]);
        $f5 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev5->id,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-01',
            'status_perencanaan' => null,
        ]);
        ApprovalProposal::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $ev5->id,
            'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE,
        ]);

        $syncedCount = EventDataSyncHelper::syncAllApprovedFirstFrequencies();
        $this->assertSame(3, $syncedCount);

        // Verify Case 1
        $f1->refresh();
        $this->assertSame(StatusPerencanaan::APPROVED, $f1->status_perencanaan);
        $this->assertSame('Aula', $f1->lokasi_kegiatan);
        $this->assertSame(1, DaftarMateriEventFrekuensi::where('id_tgl_frekuensi', $f1->id)->count());
        $this->assertSame(1, DaftarMateriEventFrekuensiPersiapan::where('id_tgl_frekuensi', $f1->id)->count());
        $this->assertGreaterThan(0, $f1->linimasaProgramKerja()->count());

        // Verify Case 2: completed existing task preserved, missing blueprint task added
        $f2->refresh();
        $this->assertSame(StatusPerencanaan::APPROVED, $f2->status_perencanaan);
        $existingTask = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $f2->id)
            ->where('kegiatan', 'Update kehadiran peserta')
            ->first();
        $this->assertNotNull($existingTask);
        $this->assertSame(1, (int) $existingTask->status);
        $this->assertTrue(
            LinimasaEventFrekuensi::where('id_tgl_frekuensi', $f2->id)
                ->where('kegiatan', 'Planning Task Blueprint')
                ->exists()
        );

        // Verify Case 3: status_perencanaan updated, material copied, linimasa NOT injected with status=0, submitted_at preserved
        $f3->refresh();
        $this->assertSame(StatusPerencanaan::APPROVED, $f3->status_perencanaan);
        $this->assertSame($submittedAt, (string) $f3->getRawOriginal('pelaksanaan_submitted_at'));
        $this->assertSame(1, DaftarMateriEventFrekuensi::where('id_tgl_frekuensi', $f3->id)->count());
        $this->assertSame(1, DaftarMateriEventFrekuensiPersiapan::where('id_tgl_frekuensi', $f3->id)->count());
        $this->assertSame(1, $f3->linimasaProgramKerja()->count());
        $this->assertFalse(
            LinimasaEventFrekuensi::where('id_tgl_frekuensi', $f3->id)
                ->where('kegiatan', 'Sosialisasi proyek')
                ->exists()
        );

        // Verify Case 4 & 5 untouched
        $f4a->refresh();
        $f4b->refresh();
        $f5->refresh();
        $this->assertSame(StatusPerencanaan::APPROVED, $f4a->status_perencanaan);
        $this->assertNull($f4b->status_perencanaan);
        $this->assertNull($f5->status_perencanaan);

        // Idempotent second run
        $this->assertSame(0, EventDataSyncHelper::syncAllApprovedFirstFrequencies());
    }

    public function test_migration_backfills_approved_first_frequency_records(): void
    {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'SMP']);
        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Proker Migration',
            'id_tahun_pelajaran' => $tp->id,
            'id_organization' => $org->id,
        ]);
        $ev = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Event Migration',
            'frekuensi' => 1,
        ]);
        $freq = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev->id,
            'tanggal_mulai' => '2026-08-26',
            'tanggal_selesai' => '2026-08-26',
            'status_perencanaan' => null,
        ]);
        ApprovalProposal::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $ev->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        ]);

        $migration = require database_path('migrations/2026_11_26_161500_sync_approved_first_frequency_status_perencanaan.php');
        $migration->up();

        $freq->refresh();
        $this->assertSame(StatusPerencanaan::APPROVED, $freq->status_perencanaan);
    }

    public function test_monitoring_event_super_admin_action_syncs_and_is_hidden_for_non_super_admin(): void
    {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'SMP']);
        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Proker UI Test',
            'id_tahun_pelajaran' => $tp->id,
            'id_organization' => $org->id,
        ]);
        $ev = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Event UI Sync',
            'frekuensi' => 1,
        ]);
        $freq = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev->id,
            'tanggal_mulai' => '2026-08-20',
            'tanggal_selesai' => '2026-08-20',
            'status_perencanaan' => null,
        ]);
        ApprovalProposal::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $ev->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        ]);

        $ku = User::create([
            'name' => 'Kepala Unit',
            'email' => 'ku_sync@mail.com',
            'password' => bcrypt('password'),
        ]);
        $ku->assignRole('KEPALA_UNIT');
        $ku->organizations()->attach($org->id);

        $this->actingAs($ku);
        Livewire::test(MonitoringEvent::class)
            ->assertActionHidden('sinkronisasi_frekuensi_pertama_approved');

        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'sa_sync@mail.com',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('SUPER_ADMIN');

        $this->actingAs($admin);
        Livewire::test(MonitoringEvent::class)
            ->assertActionVisible('sinkronisasi_frekuensi_pertama_approved')
            ->callAction('sinkronisasi_frekuensi_pertama_approved')
            ->assertNotified('Sinkronisasi Selesai');

        $freq->refresh();
        $this->assertSame(StatusPerencanaan::APPROVED, $freq->status_perencanaan);

        // Second call notifies already synced
        Livewire::test(MonitoringEvent::class)
            ->callAction('sinkronisasi_frekuensi_pertama_approved')
            ->assertNotified('Sudah Sinkron');
    }
}
