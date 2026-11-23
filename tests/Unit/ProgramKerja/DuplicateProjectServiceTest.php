<?php

namespace Tests\Unit\ProgramKerja;

use App\Enums\StatusApproval;
use App\Jobs\DuplicateProjectsBatchJob;
use App\Models\Aktor;
use App\Models\AktivitasKunci;
use App\Models\AnggaranProgramKerja;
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

    config([
        'session.driver' => 'array',
        'queue.default' => 'sync',
    ]);

    Schema::dropIfExists('cache');
    Schema::dropIfExists('sessions');
    Schema::dropIfExists('jobs');
    Schema::dropIfExists('notifications');
    Schema::dropIfExists('anggaran_program_kerja');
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

    Schema::create('sessions', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->foreignId('user_id')->nullable()->index();
        $table->string('ip_address', 45)->nullable();
        $table->text('user_agent')->nullable();
        $table->longText('payload');
        $table->integer('last_activity')->index();
    });

    Schema::create('jobs', function (Blueprint $table) {
        $table->bigIncrements('id');
        $table->string('queue')->index();
        $table->longText('payload');
        $table->unsignedTinyInteger('attempts');
        $table->unsignedInteger('reserved_at')->nullable();
        $table->unsignedInteger('available_at');
        $table->unsignedInteger('created_at');
    });

    Schema::create('notifications', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->string('type');
        $table->morphs('notifiable');
        $table->text('data');
        $table->timestamp('read_at')->nullable();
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

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_sumber_dana')->nullable();
        $table->text('keterangan')->nullable();
        $table->integer('q1_kuantitas')->nullable();
        $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
        $table->integer('q2_frekuensi')->nullable();
        $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
        $table->integer('q3_volume')->nullable();
        $table->unsignedBigInteger('id_satuan_volume')->nullable();
        $table->decimal('harga_satuan', 15, 2)->nullable();
        $table->decimal('total_budget_line', 15, 2)->nullable();
        $table->string('input_phase')->nullable();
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

    // Anggaran Program Kerja (Active budget)
    AnggaranProgramKerja::withoutGlobalScopes()->create([
        'id_program_kerja' => $sourceProject->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'keterangan' => 'Konsumsi Peserta Retret',
        'q1_kuantitas' => 10,
        'q2_frekuensi' => 2,
        'q3_volume' => 1,
        'harga_satuan' => 25000,
        'input_phase' => 'Design',
    ]);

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

    // Verify Anggaran Program Kerja duplicated and mapped to new event
    $newAnggaran = AnggaranProgramKerja::withoutGlobalScopes()->where('id_program_kerja', $newProject->id)->first();
    expect($newAnggaran)->not->toBeNull();
    expect($newAnggaran->keterangan)->toBe('Konsumsi Peserta Retret');
    expect($newAnggaran->id_tanggal_pelaksanaan_kegiatan)->toBe($newEvent->id);
    expect((float) $newAnggaran->total_budget_line)->toBe(500000.0);
    expect($newAnggaran->input_phase)->toBe('Design');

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

test('duplicate project allows re-duplication if previous target project was soft-deleted', function () {
    $tahun2025 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => false]);
    $tahun2026 = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'SMP']);

    $sourceProject = ProgramKerja::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tahun2025->id,
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Retret Siswa',
        'status_approval' => 0,
    ]);

    // Already registered in target year, BUT soft-deleted
    $deletedProject = ProgramKerja::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tahun2026->id,
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Retret Siswa',
        'status_approval' => 0,
        'deleted_at' => now(),
    ]);

    $service = new DuplicateProjectService();
    $result = $service->duplicate($sourceProject, $tahun2026->id);

    // Should successfully re-duplicate
    expect($result)->not->toBeNull();
    expect($result->id)->not->toBe($deletedProject->id);
    expect($result->id_tahun_pelajaran)->toBe($tahun2026->id);
    expect($result->deleted_at)->toBeNull();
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

    // Cache flags updated for UI polling & toast notification
    expect(\Illuminate\Support\Facades\Cache::has("user_duplicating_projects_{$user->id}"))->toBeFalse();
    $cacheResult = \Illuminate\Support\Facades\Cache::get("user_duplication_result_{$user->id}");
    expect($cacheResult)->not->toBeNull();
    expect($cacheResult['success'])->toBe(1);
    expect($cacheResult['errors'])->toHaveCount(1);
});

test('filament v4 action schemas and reactive options closures execute safely', function () {
    $tahun2025 = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => false]);
    $tahun2026 = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $org = Organization::create(['nama_organization' => 'SD']);
    $user = User::create([
        'name' => 'User SD',
        'email' => 'user.sd2@example.com',
        'password' => bcrypt('secret'),
    ]);
    \DB::table('user_organization')->insert(['id_user' => $user->id, 'id_organization' => $org->id]);
    auth()->login($user);

    // Source project in 2025
    $sourceProject = ProgramKerja::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tahun2025->id,
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Karnaval Budaya',
        'status_approval' => 0,
    ]);

    // Already registered project in 2026
    ProgramKerja::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tahun2026->id,
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Bazar Sekolah',
        'status_approval' => 0,
    ]);

    // Another project in 2025 with same name as already registered in 2026 (should be filtered out)
    ProgramKerja::withoutGlobalScopes()->create([
        'id_tahun_pelajaran' => $tahun2025->id,
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Bazar Sekolah',
        'status_approval' => 0,
    ]);

    // 1. Test ListProgramKerjas bulk_duplicate_project action and reactive options closure
    $listPage = new \App\Filament\Resources\ProgramKerjas\Pages\ListProgramKerjas();
    $reflection = new \ReflectionMethod($listPage, 'getHeaderActions');
    $reflection->setAccessible(true);
    $headerActions = $reflection->invoke($listPage);

    $bulkAction = collect($headerActions)->first(fn($a) => $a->getName() === 'bulk_duplicate_project');
    expect($bulkAction)->not->toBeNull();

    $schema = $bulkAction->getSchema(\Filament\Schemas\Schema::make($listPage));
    $components = $schema->getComponents();
    expect($components)->toBeArray()->and(count($components))->toBe(3);

    $checkboxComponent = collect($components)->first(fn($c) => $c instanceof \Filament\Forms\Components\CheckboxList);
    expect($checkboxComponent)->not->toBeNull();

    // Invoke options closure using a Get mock
    $getMock = \Mockery::mock(\Filament\Schemas\Components\Utilities\Get::class);
    $getMock->shouldReceive('__invoke')->with('source_tahun_pelajaran_id')->andReturn($tahun2025->id);

    $rawClosure = (new \ReflectionProperty($checkboxComponent, 'options'))->getValue($checkboxComponent);
    $evaluatedOptions = $checkboxComponent->evaluate($rawClosure, ['get' => $getMock]);

    expect($evaluatedOptions)->toBeArray();
    expect($evaluatedOptions)->toHaveKey($sourceProject->id);
    expect($evaluatedOptions[$sourceProject->id])->toBe('Karnaval Budaya');
    expect($evaluatedOptions)->not->toContain('Bazar Sekolah');

    // 2. Test ProgramKerjasTable row action duplicate_project fillForm and schema
    $table = \App\Filament\Tables\Table::make($listPage);
    $table = \App\Filament\Resources\ProgramKerjas\Tables\ProgramKerjasTable::configure($table);

    $duplicateAction = $table->getAction('duplicate_project');
    expect($duplicateAction)->not->toBeNull();

    $duplicateAction->record($sourceProject);
    $tableSchema = $duplicateAction->getSchema(\Filament\Schemas\Schema::make($listPage));
    $tableComponents = $tableSchema->getComponents();

    expect($tableComponents)->toBeArray()->and(count($tableComponents))->toBe(3);
    expect($tableComponents[0])->toBeInstanceOf(\Filament\Forms\Components\Select::class);
    expect($tableComponents[1])->toBeInstanceOf(\Filament\Forms\Components\TextInput::class);
    expect($tableComponents[2])->toBeInstanceOf(\Filament\Forms\Components\Toggle::class);

    $targetYearOptions = $tableComponents[0]->getOptions();
    expect($targetYearOptions)->toBeArray();
    expect($targetYearOptions)->toHaveKey($tahun2026->id);

    // 3. Test getTablePollingInterval and on-screen toast notification via render()
    expect($listPage->getTablePollingInterval())->toBeNull();
    \Illuminate\Support\Facades\Cache::put("user_duplicating_projects_{$user->id}", true, 300);
    expect($listPage->getTablePollingInterval())->toBe('2s');
    \Illuminate\Support\Facades\Cache::forget("user_duplicating_projects_{$user->id}");

    \Illuminate\Support\Facades\Cache::put("user_duplication_result_{$user->id}", [
        'success' => 2,
        'skipped' => 1,
        'errors' => [],
        'target_year_name' => '2026/2027',
    ], 60);

    $listPage->render();
    expect(\Illuminate\Support\Facades\Cache::has("user_duplication_result_{$user->id}"))->toBeFalse();
    expect(session()->get('filament.notifications'))->not->toBeEmpty();
});
