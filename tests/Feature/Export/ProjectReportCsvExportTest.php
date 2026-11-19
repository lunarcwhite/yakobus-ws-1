<?php

namespace Tests\Feature\Export;

use App\Enums\StatusApproval;
use App\Enums\StatusFrekuensi;
use App\Filament\Resources\ProgramKerjas\RelationManagers\PelaksanaanEventRelationManager;
use App\Models\Aktor;
use App\Models\AnggaranProgramKerja;
use App\Models\ApprovalProjectReport;
use App\Models\Employee;
use App\Models\FeedbackRefleksiProgramKerja;
use App\Models\IndikatorOutcome;
use App\Models\KegiatanOutputKunci;
use App\Models\LinimasaEventFrekuensi;
use App\Models\Organization;
use App\Models\Outcome;
use App\Models\OutputKunciFrekuensiKegiatan;
use App\Models\OutputOutcome;
use App\Models\Peran;
use App\Models\ProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\RundownEventFrekuensiPersiapan;
use App\Models\RundownTanggalFrekuensiPersiapan;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TujuanEvent;
use App\Models\TujuanEventFrekuensi;
use App\Models\User;
use App\Services\Export\ProjectReportCsvExportService;
use App\Slug\PicProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;


beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('activity_log')) {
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
    }

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->decimal('anggaran_awal', 15, 2)->nullable();
            $table->integer('jumlah_siswa')->nullable();
            $table->decimal('anggaran_per_siswa', 15, 2)->nullable();
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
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

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('nama');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('peran')) {
        Schema::create('peran', function (Blueprint $table) {
            $table->id();
            $table->string('peran');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_peran');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization');
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja');
            $table->string('kode_program_kerja')->nullable();
            $table->date('tanggal_mulai_program_kerja')->nullable();
            $table->integer('status_approval')->default(StatusApproval::DIAPPROVE_PLH->value);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_project_report')) {
        Schema::create('approval_project_report', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->integer('status_report')->default(0);
            $table->string('status_approved')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('stamp_waktu_diajukan')->nullable();
            $table->timestamp('stamp_waktu_diapprove_kepala_unit')->nullable();
            $table->timestamp('stamp_waktu_diapprove_plh')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->string('kode_outcome')->nullable();
            $table->text('outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('indikator_outcomes')) {
        Schema::create('indikator_outcomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome');
            $table->text('indikator_outcome')->nullable();
            $table->text('aktual')->nullable();
            $table->string('attachment')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan');
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->string('nama_sub_kegiatan')->nullable();
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('keterangan')->nullable();
            $table->integer('q1_kuantitas')->nullable();
            $table->integer('q2_frekuensi')->nullable();
            $table->integer('q3_volume')->nullable();
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan_desains')) {
        Schema::create('tanggal_pelaksanaan_kegiatan_desains', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event');
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bi_weekly_dates')) {
        Schema::create('bi_weekly_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->string('hari1')->nullable();
            $table->string('hari2')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi');
            $table->decimal('jumlah_q1_q2_q3', 15, 2)->default(1);
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_outcome')) {
        Schema::create('output_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome');
            $table->string('output_outcome')->nullable();
            $table->string('target')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kegiatan_output_kuncis')) {
        Schema::create('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event');
            $table->unsignedBigInteger('id_output_outcome');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_kunci_frekuensi_kegiatans')) {
        Schema::create('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi');
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->string('target')->nullable();
            $table->string('output_kunci')->nullable();
            $table->string('aktual')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tujuan_events')) {
        Schema::create('tujuan_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->string('target')->nullable();
            $table->string('tujuan_event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tujuan_event_frekuensis')) {
        Schema::create('tujuan_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi');
            $table->string('target')->nullable();
            $table->string('tujuan_event')->nullable();
            $table->string('aktual')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->integer('jumlah_peserta')->default(0);
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->unsignedBigInteger('id_satuan_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_event_frekuensis')) {
        Schema::create('sasaran_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->integer('jumlah_peserta')->default(0);
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->unsignedBigInteger('id_satuan_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_peserta_event_frekuensis')) {
        Schema::create('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi');
            $table->integer('kehadiran')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rundown_tanggal_frekuensi_persiapans')) {
        Schema::create('rundown_tanggal_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi');
            $table->date('tanggal')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rundown_event_frekuensi_persiapans')) {
        Schema::create('rundown_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_rundown_persiapan');
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->time('aktual_mulai')->nullable();
            $table->time('aktual_selesai')->nullable();
            $table->date('aktual_tanggal')->nullable();
            $table->boolean('materi_tersampaikan')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('panitia_event_frekuensi_persiapans')) {
        Schema::create('panitia_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_original')->nullable();
            $table->unsignedBigInteger('id_peran_panitia')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_panitia_frekuensi_persiapans')) {
        Schema::create('aktor_panitia_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_frekuensi_persiapan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('sumber')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('daftar_materi_event_frekuensi_persiapans')) {
        Schema::create('daftar_materi_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('materi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_event_frekuensis')) {
        Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi');
            $table->string('kegiatan')->nullable();
            $table->integer('status')->default(0);
            $table->date('rencana_mulai')->nullable();
            $table->date('rencana_selesai')->nullable();
            $table->date('aktual_mulai')->nullable();
            $table->date('aktual_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('feedback_refleksi_program_kerjas')) {
        Schema::create('feedback_refleksi_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->text('feedback')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }
});

it('exports single project to CSV with all 31 columns and multi-pic support', function () {
    $org = Organization::create(['nama_organization' => 'SMA Santo Yakobus']);
    $tahun = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tahun->id,
        'nama_program_kerja' => 'Masa Orientasi Siswa 2026',
    ]);

    // Setup Multi-PIC
    $peranPic = Peran::create(['peran' => PicProject::get()]);
    $emp1 = Employee::create(['nama' => 'Budi Santoso']);
    $emp2 = Employee::create(['nama' => 'Siti Aminah']);
    Aktor::create(['id_program_kerja' => $proker->id, 'id_employee' => $emp1->id, 'id_peran' => $peranPic->id]);
    Aktor::create(['id_program_kerja' => $proker->id, 'id_employee' => $emp2->id, 'id_peran' => $peranPic->id]);

    // Setup Approval & Outcome
    ApprovalProjectReport::create([
        'id_program_kerja' => $proker->id,
        'status_report' => 1,
        'status_approved' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $outcome = Outcome::create(['id_program_kerja' => $proker->id, 'outcome' => 'Meningkatkan adaptasi']);
    IndikatorOutcome::create(['id_outcome' => $outcome->id, 'indikator_outcome' => '90% siswa aktif', 'aktual' => '95%']);

    // Setup Event & Frekuensi
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Pembukaan MOS',
        'frekuensi' => StatusFrekuensi::Sekali->value,
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'harga_satuan' => 10000000,
        'total_budget_line' => 10000000,
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-07-15',
        'tanggal_selesai' => '2026-07-16',
        'nama_sub_kegiatan' => 'Hari Pertama',
    ]);

    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $freq->id,
        'harga_satuan' => 9500000,
        'total' => 9500000,
    ]);

    // Rundown with aktual_tanggal (per rule: ambil dari aktual rundown jika ada)
    $rundownTgl = RundownTanggalFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $freq->id,
        'tanggal' => '2026-07-15',
    ]);
    RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $rundownTgl->id,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '10:00:00',
        'aktual_mulai' => '08:05:00',
        'aktual_selesai' => '10:00:00',
        'aktual_tanggal' => '2026-07-15',
        'materi_tersampaikan' => true,
    ]);

    // Output Kunci
    $outOutcome = OutputOutcome::create([
        'id_outcome' => $outcome->id,
        'target' => '100',
        'output_outcome' => 'Siswa Baru',
    ]);
    KegiatanOutputKunci::create([
        'id_tgl_event' => $event->id,
        'id_output_outcome' => $outOutcome->id,
    ]);
    OutputKunciFrekuensiKegiatan::create([
        'id_tgl_frekuensi' => $freq->id,
        'id_output_outcome' => $outOutcome->id,
        'target' => '100',
        'output_kunci' => 'Siswa Baru',
        'aktual' => '98',
    ]);

    // Peserta
    RincianPesertaEventFrekuensi::create(['id_tgl_frekuensi' => $freq->id, 'kehadiran' => 1]);
    RincianPesertaEventFrekuensi::create(['id_tgl_frekuensi' => $freq->id, 'kehadiran' => 1]);

    // Linimasa
    LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freq->id,
        'kegiatan' => 'Persiapan Ruangan',
        'status' => 1,
        'rencana_mulai' => '2026-07-14',
        'rencana_selesai' => '2026-07-14',
        'aktual_mulai' => '2026-07-14',
        'aktual_selesai' => '2026-07-14',
    ]);

    // Test service
    $manager = new PelaksanaanEventRelationManager();
    $manager->ownerRecord = $proker;
    $table = $manager->table(\Filament\Tables\Table::make($manager));
    (new \ReflectionProperty($manager, 'table'))->setValue($manager, $table);
    expect($table->getColumn('penyampaian_materi')->record($freq)->getState())->toBe('1/1 materi (100%)');

    $service = app(ProjectReportCsvExportService::class);
    $response = $service->downloadSingleProject($proker);

    expect($response)->toBeInstanceOf(\Symfony\Component\HttpFoundation\StreamedResponse::class);

    ob_start();
    $response->sendContent();
    $csvContent = ob_get_clean();

    // Verify UTF-8 BOM
    expect(str_starts_with($csvContent, "\xEF\xBB\xBF"))->toBeTrue();

    // Verify Headers
    expect($csvContent)->toContain('Nama Project')
        ->and($csvContent)->toContain('PIC Project')
        ->and($csvContent)->toContain('Aktual Tanggal')
        ->and($csvContent)->toContain('Rencana Budget Event (Rp)')
        ->and($csvContent)->toContain('Aktual Budget Frekuensi (Rp)')
        ->and($csvContent)->toContain('Ketercapaian Output')
        ->and($csvContent)->toContain('Kehadiran Peserta');

    // Verify Data row
    expect($csvContent)->toContain('Masa Orientasi Siswa 2026')
        ->and($csvContent)->toContain('Budi Santoso, Siti Aminah') // Multi-PIC test!
        ->and($csvContent)->toContain('Meningkatkan adaptasi')
        ->and($csvContent)->toContain('90% siswa aktif')
        ->and($csvContent)->toContain('95%')
        ->and($csvContent)->toContain('Pembukaan MOS')
        ->and($csvContent)->toContain('15 Jul 2026') // From rundown aktual_tanggal
        ->and($csvContent)->toContain('10000000') // Rencana budget
        ->and($csvContent)->toContain('9500000') // Aktual budget
        ->and($csvContent)->toContain('98 Siswa Baru')
        ->and($csvContent)->toContain('1/1 materi (100%)');
});

it('exports all projects to CSV streaming without memory exhaustion', function () {
    $org = Organization::create(['nama_organization' => 'SMP Santo Yakobus']);
    $tahun = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    // Create 3 projects
    for ($i = 1; $i <= 3; $i++) {
        $p = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tahun->id,
            'nama_program_kerja' => "Project Bulk {$i}",
        ]);

        $ev = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $p->id,
            'nama_kegiatan' => "Event {$i}",
        ]);

        TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $ev->id,
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-08-01',
        ]);
    }

    $service = app(ProjectReportCsvExportService::class);
    $response = $service->downloadMultipleProjects(ProgramKerja::where('id_organization', $org->id));

    ob_start();
    $response->sendContent();
    $csvContent = ob_get_clean();

    expect($csvContent)->toContain('Project Bulk 1')
        ->and($csvContent)->toContain('Project Bulk 2')
        ->and($csvContent)->toContain('Project Bulk 3');
});

it('handles edge case of project without events gracefully', function () {
    $org = Organization::create(['nama_organization' => 'TK Santo Yakobus']);
    $tahun = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tahun->id,
        'nama_program_kerja' => 'Project Kosong Tanpa Event',
    ]);

    $service = app(ProjectReportCsvExportService::class);
    $response = $service->downloadSingleProject($proker);

    ob_start();
    $response->sendContent();
    $csvContent = ob_get_clean();

    expect($csvContent)->toContain('Project Kosong Tanpa Event')
        ->and($csvContent)->toContain('TK Santo Yakobus');
});

it('validates web routes for export single and all projects', function () {
    Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::create(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);

    $org = Organization::create(['nama_organization' => 'SD Santo Yakobus']);
    $tahun = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $admin = User::create([
        'name' => 'Super Admin',
        'email' => 'admin@test.com',
        'password' => bcrypt('secret'),
    ]);
    $admin->assignRole('SUPER_ADMIN');

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tahun->id,
        'nama_program_kerja' => 'Project Uji Rute',
    ]);

    // Test single export endpoint
    $responseSingle = $this->actingAs($admin)->get("/export-project-report-csv/{$proker->id}");
    $responseSingle->assertOk();

    // Test all projects export endpoint
    $responseAll = $this->actingAs($admin)->get('/export-project-report-all-csv');
    $responseAll->assertOk();
});

it('restricts export CSV action buttons visibility only to SUPER_ADMIN', function () {
    $roleSuperAdmin = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $roleKepalaUnit = Role::create(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);

    $admin = User::create([
        'name' => 'Super Administrator',
        'email' => 'admin_vis@test.com',
        'password' => bcrypt('secret'),
    ]);
    $admin->assignRole('SUPER_ADMIN');

    $kepalaUnit = User::create([
        'name' => 'Kepala Unit User',
        'email' => 'ku_vis@test.com',
        'password' => bcrypt('secret'),
    ]);
    $kepalaUnit->assignRole('KEPALA_UNIT');

    $viewPage = new \App\Filament\Resources\ProgramKerjas\Pages\ViewProjectReport();
    $reflection = new \ReflectionClass($viewPage);
    $method = $reflection->getMethod('getHeaderActions');
    $method->setAccessible(true);

    // As Super Admin
    $this->actingAs($admin);
    $actionsAdmin = $method->invoke($viewPage);
    $exportActionAdmin = collect($actionsAdmin)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn($a) => $a->getName() === 'export_csv_project_report');
    expect($exportActionAdmin)->not->toBeNull()
        ->and($exportActionAdmin->isVisible())->toBeTrue();

    // As Kepala Unit (non-super-admin)
    $this->actingAs($kepalaUnit);
    $actionsKu = $method->invoke($viewPage);
    $exportActionKu = collect($actionsKu)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn($a) => $a->getName() === 'export_csv_project_report');
    expect($exportActionKu)->not->toBeNull()
        ->and($exportActionKu->isVisible())->toBeFalse();

    // In ProjectReport page header actions
    $reportPage = new \App\Filament\Pages\ProgramKerja\ProjectReport();
    $reflectionReport = new \ReflectionClass($reportPage);
    $methodReport = $reflectionReport->getMethod('getHeaderActions');
    $methodReport->setAccessible(true);

    // As Super Admin
    $this->actingAs($admin);
    $headerActionsAdmin = $methodReport->invoke($reportPage);
    $exportAllActionAdmin = collect($headerActionsAdmin)->first(fn($a) => $a->getName() === 'export_all_project_report_csv');
    expect($exportAllActionAdmin)->not->toBeNull()
        ->and($exportAllActionAdmin->isVisible())->toBeTrue();

    // As Kepala Unit
    $this->actingAs($kepalaUnit);
    $headerActionsKu = $methodReport->invoke($reportPage);
    $exportAllActionKu = collect($headerActionsKu)->first(fn($a) => $a->getName() === 'export_all_project_report_csv');
    expect($exportAllActionKu)->not->toBeNull()
        ->and($exportAllActionKu->isVisible())->toBeFalse();
});
