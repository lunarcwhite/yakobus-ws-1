<?php

namespace Tests\Unit\ProgramKerja;

use App\Enums\StatusApproval;
use App\Jobs\DuplicateProjectsBatchJob;
use App\Models\Aktor;
use App\Models\AktivitasKunci;
use App\Models\Darci;
use App\Models\Employee;
use App\Models\FaseAktifitas;
use App\Models\FaseProgramKerja;
use App\Models\IndikatorOutcome;
use App\Models\KepalaUnit;
use App\Models\Organization;
use App\Models\Outcome;
use App\Models\OutputOutcome;
use App\Models\Peran;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\ProgramKerja\DuplicateProjectService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('cache');
    Schema::dropIfExists('bi_weekly_dates');
    Schema::dropIfExists('sasaran_peserta_program_kerja');
    Schema::dropIfExists('aktivitas_kunci');
    Schema::dropIfExists('fase_program_kerja');
    Schema::dropIfExists('fase_aktifitas');
    Schema::dropIfExists('output_outcome');
    Schema::dropIfExists('indikator_outcomes');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('aktor');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('program_organization');
    Schema::dropIfExists('proker_pengembangan_and_pembinaan_hr');
    Schema::dropIfExists('program_kerja_investasis');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('kepala_unit');
    Schema::dropIfExists('employee_organization');
    Schema::dropIfExists('user_organization');
    Schema::dropIfExists('kelas');
    Schema::dropIfExists('siswas');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('model_has_roles');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('users');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('peran');
    Schema::dropIfExists('darci');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('activity_log');
    Schema::dropIfExists('activity_log_settings');

    Schema::create('cache', function (Blueprint $table) {
        $table->string('key')->primary();
        $table->mediumText('value');
        $table->integer('expiration');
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

    Schema::create('activity_log_settings', function (Blueprint $table) {
        $table->id();
        $table->string('model_class')->nullable();
        $table->boolean('is_enabled')->default(true);
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(1);
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->decimal('anggaran_organization', 15, 2)->default(0);
        $table->decimal('anggaran_awal', 15, 2)->nullable();
        $table->integer('jumlah_siswa')->default(0);
        $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
        $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
        $table->timestamp('tanggal_kunci_design_phase')->nullable();
        $table->timestamps();
    });

    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->default('web');
        $table->timestamps();
    });

    Schema::create('model_has_roles', function (Blueprint $table) {
        $table->unsignedBigInteger('role_id');
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->primary(['role_id', 'model_id', 'model_type']);
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama');
        $table->timestamps();
    });

    Schema::create('user_organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_user');
        $table->unsignedBigInteger('id_organization');
        $table->timestamps();
    });

    Schema::create('kepala_unit', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization');
        $table->unsignedBigInteger('id_employee');
        $table->timestamps();
    });

    Schema::create('peran', function (Blueprint $table) {
        $table->id();
        $table->string('peran');
        $table->timestamps();
    });

    Schema::create('darci', function (Blueprint $table) {
        $table->id();
        $table->string('darci');
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tahun_pelajaran');
        $table->unsignedBigInteger('id_organization');
        $table->string('nama_program_kerja');
        $table->text('latar_belakang_kebutuhan_isu')->nullable();
        $table->text('latar_belakang_konteks')->nullable();
        $table->date('tanggal_mulai_rentang_program')->nullable();
        $table->date('tanggal_selesai_rentang_program')->nullable();
        $table->text('kriteria_sasaran_peserta')->nullable();
        $table->text('keterangan')->nullable();
        $table->integer('status_approval')->default(0);
        $table->string('status_phase')->nullable();
        $table->timestamp('stamps_diajukan')->nullable();
        $table->timestamp('stamps_diapprove_kepala_unit')->nullable();
        $table->timestamp('stamps_diapprove_plh')->nullable();
        $table->timestamp('batas_waktu_diapprove')->nullable();
        $table->string('status_changed_by')->nullable();
        $table->string('status_input_project')->nullable();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->unsignedBigInteger('id_kategori_outcome')->nullable();
        $table->unsignedBigInteger('id_kategori_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tujuan_strategis')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->decimal('max_anggaran', 15, 2)->default(0);
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('program_organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_organization');
        $table->timestamps();
    });

    Schema::create('proker_pengembangan_and_pembinaan_hr', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->timestamps();
    });

    Schema::create('program_kerja_investasis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('kode_outcome')->nullable();
        $table->text('outcome')->nullable();
        $table->text('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('indikator_outcomes', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome');
        $table->text('indikator_outcome')->nullable();
        $table->text('aktual')->nullable();
        $table->string('attachment')->nullable();
        $table->timestamps();
    });

    Schema::create('output_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome');
        $table->text('output_outcome')->nullable();
        $table->string('target')->nullable();
        $table->text('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('fase_aktifitas', function (Blueprint $table) {
        $table->id();
        $table->string('fase');
        $table->timestamps();
    });

    Schema::create('fase_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_fase_aktifitas');
        $table->text('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('aktivitas_kunci', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_fase_program_kerja');
        $table->text('aktivitas_kunci')->nullable();
        $table->text('output_kunci')->nullable();
        $table->text('keterangan')->nullable();
        $table->string('kode_aktivitas_kunci')->nullable();
        $table->string('target')->nullable();
        $table->string('input_phase')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('id_status_warna_kegiatan')->nullable();
        $table->string('nama_kegiatan');
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->integer('frekuensi')->default(1);
        $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
        $table->string('lokasi_kegiatan')->nullable();
        $table->string('nama_sub_kegiatan')->nullable();
        $table->boolean('is_active')->default(true);
        $table->boolean('is_event_tambahan')->default(false);
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event');
        $table->integer('jumlah_peserta')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->unsignedBigInteger('id_satuan_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('bi_weekly_dates', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event');
        $table->string('hari1')->nullable();
        $table->string('hari2')->nullable();
        $table->timestamps();
    });

    Schema::create('aktor', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('id_darci')->nullable();
        $table->unsignedBigInteger('id_peran')->nullable();
        $table->string('unit_bagian_terkait')->nullable();
        $table->text('keterangan')->nullable();
        $table->timestamps();
    });
});

test('duplicate project creates a clean design-phase project in target academic year with shifted dates', function () {
    Queue::fake();

    $tahun2025 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => false]);
    $tahun2026 = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $org = Organization::create(['nama_organization' => 'SD']);
    $guruLama = Employee::create(['nama' => 'Guru Lama']);
    $kepalaUnitBaru = Employee::create(['nama' => 'Kepala Unit Baru']);
    KepalaUnit::create(['id_organization' => $org->id, 'id_employee' => $kepalaUnitBaru->id]);

    $accountableDarci = Darci::create(['darci' => 'Accountable']);
    $responsibleDarci = Darci::create(['darci' => 'Responsible']);
    $picPeran = Peran::create(['peran' => 'PIC Project']);

    $sourceProject = ProgramKerja::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tahun2025->id,
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Retret Siswa',
        'latar_belakang_kebutuhan_isu' => 'Pembinaan karakter',
        'tanggal_mulai_rentang_program' => '2025-08-01',
        'tanggal_selesai_rentang_program' => '2025-08-30',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
        'status_phase' => 'Reporting and Evaluation',
        'stamps_diajukan' => now(),
        'stamps_diapprove_kepala_unit' => now(),
        'stamps_diapprove_plh' => now(),
    ]);

    // Outcome & Children
    $outcome = Outcome::withoutGlobalScopes()->create([
        'id_program_kerja' => $sourceProject->id,
        'outcome' => 'Karakter meningkat',
    ]);
    IndikatorOutcome::withoutGlobalScopes()->create([
        'id_outcome' => $outcome->id,
        'indikator_outcome' => '100% siswa hadir',
        'aktual' => '98% tercapai',
        'attachment' => 'laporan_2025.pdf',
    ]);
    OutputOutcome::withoutGlobalScopes()->create([
        'id_outcome' => $outcome->id,
        'output_outcome' => 'Modul retret',
        'target' => '1 dokumen',
    ]);

    // 5 Fase & Aktivitas Kunci
    $faseAktifitas = FaseAktifitas::create(['fase' => 'Design']);
    $fase = FaseProgramKerja::withoutGlobalScopes()->create([
        'id_program_kerja' => $sourceProject->id,
        'id_fase_aktifitas' => $faseAktifitas->id,
    ]);
    AktivitasKunci::create([
        'id_fase_program_kerja' => $fase->id,
        'aktivitas_kunci' => 'Menyusun Desain',
        'output_kunci' => 'Desain Final',
    ]);

    // Event & Sasaran Peserta
    $event = TanggalPelaksanaanKegiatan::withoutGlobalScopes()->create([
        'id_program_kerja' => $sourceProject->id,
        'nama_kegiatan' => 'Sesi Retret',
        'tanggal_mulai_kegiatan' => '2025-08-15',
        'tanggal_selesai_kegiatan' => '2025-08-16',
        'jam_mulai' => '08:00',
        'jam_selesai' => '15:00',
    ]);
    $event->sasaranPeserta()->create(['jumlah_peserta' => 120]);

    // Aktor RACI
    Aktor::withoutGlobalScopes()->create([
        'id_program_kerja' => $sourceProject->id,
        'id_employee' => $guruLama->id,
        'id_darci' => $accountableDarci->id,
        'unit_bagian_terkait' => 'SD Lama',
    ]);
    Aktor::withoutGlobalScopes()->create([
        'id_program_kerja' => $sourceProject->id,
        'id_employee' => $guruLama->id,
        'id_darci' => $responsibleDarci->id,
        'id_peran' => $picPeran->id,
    ]);

    // Execute Duplicate
    $service = new DuplicateProjectService();
    $newProject = $service->duplicate($sourceProject, $tahun2026->id, ['shift_dates' => true]);

    expect($newProject)->not->toBeNull();
    expect($newProject->id)->not->toBe($sourceProject->id);
    expect($newProject->id_tahun_pelajaran)->toBe($tahun2026->id);
    expect($newProject->nama_program_kerja)->toBe('Retret Siswa');
    expect($newProject->status_approval)->toBe(StatusApproval::PENDING);
    expect($newProject->status_phase)->toBe('Design');
    expect($newProject->stamps_diajukan)->toBeNull();
    expect($newProject->stamps_diapprove_kepala_unit)->toBeNull();
    expect($newProject->stamps_diapprove_plh)->toBeNull();

    // Verify Date Shifting (+1 year)
    expect($newProject->tanggal_mulai_rentang_program)->toBe('2026-08-01');
    expect($newProject->tanggal_selesai_rentang_program)->toBe('2026-08-30');

    // Verify Outcome & Sanitized Indikator (no past evaluation artifacts)
    $newOutcome = Outcome::withoutGlobalScopes()->where('id_program_kerja', $newProject->id)->first();
    expect($newOutcome)->not->toBeNull();
    expect($newOutcome->outcome)->toBe('Karakter meningkat');

    $newIndikator = IndikatorOutcome::withoutGlobalScopes()->where('id_outcome', $newOutcome->id)->first();
    expect($newIndikator->indikator_outcome)->toBe('100% siswa hadir');
    expect($newIndikator->aktual)->toBeNull();
    expect($newIndikator->attachment)->toBeNull();

    // Verify Events
    $newEvent = TanggalPelaksanaanKegiatan::withoutGlobalScopes()->where('id_program_kerja', $newProject->id)->first();
    expect($newEvent)->not->toBeNull();
    expect($newEvent->tanggal_mulai_kegiatan)->toBe('2026-08-15');
    expect($newEvent->tanggal_selesai_kegiatan)->toBe('2026-08-16');
    expect($newEvent->sasaranPeserta()->first()?->jumlah_peserta)->toBe(120);

    // Verify RACI: Accountable actor was updated to new Kepala Unit
    $newAccountableAktor = Aktor::withoutGlobalScopes()->where('id_program_kerja', $newProject->id)
        ->where('id_darci', $accountableDarci->id)
        ->first();
    expect($newAccountableAktor->id_employee)->toBe($kepalaUnitBaru->id);
    expect($newAccountableAktor->unit_bagian_terkait)->toBe('SD');
});

test('duplicate project skips if project already registered in target academic year', function () {
    $tahun2025 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => false]);
    $tahun2026 = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'SMP']);

    $sourceProject = ProgramKerja::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tahun2025->id,
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Lomba Sains',
        'status_approval' => 0,
    ]);

    // Already registered in target year
    ProgramKerja::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tahun2026->id,
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Lomba Sains',
        'status_approval' => 0,
    ]);

    $service = new DuplicateProjectService();
    $result = $service->duplicate($sourceProject, $tahun2026->id);

    expect($result)->toBeNull();
    expect(ProgramKerja::withoutGlobalScopes()->where('id_tahun_pelajaran', $tahun2026->id)->count())->toBe(1);
});

test('batch job processes multiple projects and enforces anti-idor', function () {
    $tahun2025 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => false]);
    $tahun2026 = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $org1 = Organization::create(['nama_organization' => 'SD']);
    $org2 = Organization::create(['nama_organization' => 'SMP']);

    $user = User::create([
        'name' => 'User SD',
        'email' => 'user.sd@example.com',
        'password' => bcrypt('secret'),
    ]);
    \DB::table('user_organization')->insert(['id_user' => $user->id, 'id_organization' => $org1->id]);

    $p1 = ProgramKerja::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tahun2025->id,
        'id_organization' => $org1->id,
        'nama_program_kerja' => 'Project Milik SD',
        'status_approval' => 0,
    ]);

    $p2 = ProgramKerja::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tahun2025->id,
        'id_organization' => $org2->id,
        'nama_program_kerja' => 'Project Milik SMP (Illegal)',
        'status_approval' => 0,
    ]);

    $service = new DuplicateProjectService();
    $job = new DuplicateProjectsBatchJob(
        projectIds: [$p1->id, $p2->id],
        targetTahunPelajaranId: $tahun2026->id,
        userId: $user->id,
        options: ['shift_dates' => false]
    );

    $job->handle($service);

    // p1 should succeed, p2 should be blocked by Anti-IDOR
    expect(ProgramKerja::withoutGlobalScopes()->where('id_tahun_pelajaran', $tahun2026->id)->where('nama_program_kerja', 'Project Milik SD')->exists())->toBeTrue();
    expect(ProgramKerja::withoutGlobalScopes()->where('id_tahun_pelajaran', $tahun2026->id)->where('nama_program_kerja', 'Project Milik SMP (Illegal)')->exists())->toBeFalse();
});
