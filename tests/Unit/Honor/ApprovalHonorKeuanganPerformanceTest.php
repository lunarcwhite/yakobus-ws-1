<?php

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Honor\ApprovalHonorKeuangan;
use App\Models\HonorEkskur;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\RekapHonorPerOrang;
use App\Models\TahunPelajaran;
use App\Models\User;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('rincian_honor');
    Schema::dropIfExists('catatan_rincian_honor');
    Schema::dropIfExists('activity_log');
    Schema::dropIfExists('honor');
    Schema::dropIfExists('honor_bina_prestasi_akademik');
    Schema::dropIfExists('honor_bina_prestasi_non_akademik');
    Schema::dropIfExists('honor_pendalaman_materi');
    Schema::dropIfExists('master_fee_bina_prestasi_akademik');
    Schema::dropIfExists('master_fee_bina_prestasi_non_akademik');
    Schema::dropIfExists('ekstrakurikulers');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('siswas');
    Schema::dropIfExists('kelas');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('fee_transports');
    Schema::dropIfExists('users');
    Schema::dropIfExists('model_has_roles');
    Schema::dropIfExists('roles');

    Schema::create('roles', function ($table) {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->default('web');
        $table->timestamps();
    });

    Schema::create('model_has_roles', function ($table) {
        $table->unsignedBigInteger('role_id');
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->primary(['role_id', 'model_id', 'model_type']);
    });

    Schema::create('users', function ($table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('siswas', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('anggaran_program_kerja', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_pelaksanaan')->nullable();
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('rekap_honor_per_orangs', function ($table) {
        $table->id();
        $table->integer('bulan');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->decimal('total_honor', 15, 2)->default(0);
        $table->decimal('dibayarkan', 15, 2)->default(0);
        $table->date('tanggal_dibayarkan')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });

    Schema::create('rincian_honor', function ($table) {
        $table->id();
        $table->integer('bulan');
        $table->string('kegiatan')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->date('tanggal')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->decimal('jumlah_honor', 15, 2)->default(0);
        $table->text('keterangan')->nullable();
        $table->string('bukti')->nullable();
        $table->timestamps();
    });

    Schema::create('catatan_rincian_honor', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_rincian_honor');
        $table->text('catatan');
        $table->unsignedBigInteger('created_by')->nullable();
        $table->timestamps();
    });

    Schema::create('activity_log', function ($table) {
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

    Schema::create('outcome', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function ($table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('organization', function ($table) {
        $table->id();
        $table->string('nama_organization');
        $table->decimal('anggaran_awal', 15, 2)->default(0);
        $table->decimal('anggaran_organization', 15, 2)->default(0);
        $table->integer('jumlah_siswa')->default(0);
        $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
        $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('bidang', function ($table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function ($table) {
        $table->id();
        $table->string('nama');
        $table->string('unit')->nullable();
        $table->string('employee_id')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function ($table) {
        $table->id();
        $table->string('nama_program_kerja');
        $table->string('kode_program_kerja')->nullable();
        $table->string('status_input_project')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('honor', function ($table) {
        $table->id();
        $table->string('bulan');
        $table->string('ekstrakurikuler');
        $table->string('nama_program_api')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->date('tanggal_pertemuan');
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('unit')->nullable();
        $table->decimal('fee', 15, 2);
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('monitoring_id')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('link_absensi')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function ($table) {
        $table->id();
        $table->unsignedBigInteger('honorable_id');
        $table->string('honorable_type');
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->integer('status_approval')->default(0);
        $table->dateTime('submitted_at')->nullable();
        $table->dateTime('approved_at')->nullable();
        $table->dateTime('rejected_at')->nullable();
        $table->dateTime('approved_ku_at')->nullable();
        $table->integer('tahun')->nullable();
        $table->text('catatan')->nullable();
        $table->string('source')->nullable();
        $table->date('tanggal')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamps();
    });

    TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2027-06-30',
        'is_active' => true,
    ]);

    Cache::flush();
});

test('ApprovalHonorKeuangan getSessionSiblingNames memoizes queries across identical sessions', function () {
    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Basket',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $coach1 = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Basket',
        'guru_pendukung_api' => 'COACH SATU',
        'tanggal_pertemuan' => '2026-08-10',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-perf-100',
        'pelatih_id' => 'PEL-1',
        'api_approval_status' => 'pending',
    ]);
    $coach1->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $coach2 = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Basket',
        'guru_pendukung_api' => 'COACH DUA',
        'tanggal_pertemuan' => '2026-08-10',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-perf-100',
        'pelatih_id' => 'PEL-2',
        'api_approval_status' => 'pending',
    ]);
    $coach2->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $page = new ApprovalHonorKeuangan();

    // First call: executes query and caches
    DB::connection()->enableQueryLog();
    DB::connection()->flushQueryLog();

    $siblingsFirst = $page->getSessionSiblingNames($coach1->pengajuanHonor);
    $queryCountFirst = count(DB::connection()->getQueryLog());

    expect($siblingsFirst->count())->toBe(2)
        ->and($siblingsFirst->toArray())->toEqualCanonicalizing(['COACH SATU', 'COACH DUA']);

    // Second call for same record or another coach in same session: MUST return from cache without executing SQL
    DB::connection()->flushQueryLog();
    $siblingsSecond = $page->getSessionSiblingNames($coach2->pengajuanHonor);
    $queryCountSecond = count(DB::connection()->getQueryLog());

    expect($queryCountSecond)->toBe(0)
        ->and($siblingsSecond->count())->toBe(2)
        ->and($siblingsSecond->toArray())->toEqualCanonicalizing(['COACH SATU', 'COACH DUA']);

    DB::connection()->disableQueryLog();
});

test('ApprovalHonorKeuangan getTabs consolidates tab badge counts into a single aggregated query', function () {
    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Taekwondo',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $rekap = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'PELATIH REKAP',
        'id_organization' => $org->id,
        'total_honor' => 300000,
    ]);

    // 1 Pending
    $h1 = HonorEkskur::create([
        'bulan' => '8', 'ekstrakurikuler' => 'Taekwondo', 'guru_pendukung_api' => 'PELATIH 1',
        'tanggal_pertemuan' => '2026-08-10', 'fee' => 150000.0, 'id_organization' => $org->id,
        'id_program_kerja' => $proker->id, 'monitoring_id' => 'mon-t1',
    ]);
    $h1->pengajuanHonor->update(['status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT]);

    // 1 Approved with rekap
    $h2 = HonorEkskur::create([
        'bulan' => '8', 'ekstrakurikuler' => 'Taekwondo', 'guru_pendukung_api' => 'PELATIH 2',
        'tanggal_pertemuan' => '2026-08-10', 'fee' => 150000.0, 'id_organization' => $org->id,
        'id_program_kerja' => $proker->id, 'monitoring_id' => 'mon-t2',
    ]);
    $h2->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'rekap_honor_per_orang_id' => $rekap->id,
    ]);

    // 1 Approved without rekap (Belum Ter-Rekap)
    $h3 = HonorEkskur::create([
        'bulan' => '8', 'ekstrakurikuler' => 'Taekwondo', 'guru_pendukung_api' => 'PELATIH 3',
        'tanggal_pertemuan' => '2026-08-10', 'fee' => 150000.0, 'id_organization' => $org->id,
        'id_program_kerja' => $proker->id, 'monitoring_id' => 'mon-t3',
    ]);
    $h3->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'rekap_honor_per_orang_id' => null,
    ]);

    // 1 Rejected
    $h4 = HonorEkskur::create([
        'bulan' => '8', 'ekstrakurikuler' => 'Taekwondo', 'guru_pendukung_api' => 'PELATIH 4',
        'tanggal_pertemuan' => '2026-08-10', 'fee' => 150000.0, 'id_organization' => $org->id,
        'id_program_kerja' => $proker->id, 'monitoring_id' => 'mon-t4',
    ]);
    $h4->pengajuanHonor->update(['status_approval' => StatusApprovalProposal::DIREJECT_FINANCE]);

    $conn = (new PengajuanHonor())->getConnection();
    $conn->enableQueryLog();
    $conn->flushQueryLog();

    $page = new ApprovalHonorKeuangan();
    $tabs = $page->getTabs();

    $queries = $conn->getQueryLog();
    $pengajuanQueries = array_filter($queries, fn($q) => str_contains($q['query'], 'pengajuan_honors'));
    expect(count($pengajuanQueries))->toBe(1);

    expect($tabs['Pending']->getBadge())->toBe(1)
        ->and($tabs['Approved']->getBadge())->toBe(1)
        ->and($tabs['Belum Ter-Rekap']->getBadge())->toBe(1)
        ->and($tabs['Rejected']->getBadge())->toBe(1);

    $conn->disableQueryLog();
});

test('getNavigationBadge caches count and invalidates upon saving or deleting PengajuanHonor', function () {
    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Musik',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $h = HonorEkskur::create([
        'bulan' => '8', 'ekstrakurikuler' => 'Musik', 'guru_pendukung_api' => 'PELATIH MUSIK',
        'tanggal_pertemuan' => '2026-08-10', 'fee' => 150000.0, 'id_organization' => $org->id,
        'id_program_kerja' => $proker->id, 'monitoring_id' => 'mon-nav-1',
    ]);
    $h->pengajuanHonor->update(['status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT]);

    Cache::forget('badge_approval_honor_keuangan');

    // First call caches the badge
    $badge1 = ApprovalHonorKeuangan::getNavigationBadge();
    expect($badge1)->toBe('1')
        ->and(Cache::has('badge_approval_honor_keuangan'))->toBeTrue();

    // Direct database change without events would retain cached badge
    // Updating model via Eloquent triggers cache forget
    $h->pengajuanHonor->update(['status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE]);

    expect(Cache::has('badge_approval_honor_keuangan'))->toBeFalse();
    $badge2 = ApprovalHonorKeuangan::getNavigationBadge();
    expect($badge2)->toBeNull();
});

test('Action visibility rules are correctly evaluated without overriding', function () {
    $role = \Spatie\Permission\Models\Role::create(['name' => 'KEUANGAN']);
    $user = User::create([
        'name' => 'Finance Staff',
        'email' => 'finance-test@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole($role);
    $this->actingAs($user);

    $page = new ApprovalHonorKeuangan();
    $page->activeTab = 'Pending';
    $table = $page->table(new Table($page));

    $approveAction = $table->getAction('approve');
    $rejectAction = $table->getAction('reject');
    $hubungkanAction = $table->getAction('hubungkan_rekap');

    // On 'Pending' tab: approve and reject must be visible, hubungkan_rekap hidden
    expect($approveAction->isVisible())->toBeTrue()
        ->and($rejectAction->isVisible())->toBeTrue()
        ->and($hubungkanAction->isVisible())->toBeFalse();

    // Switch to 'Belum Ter-Rekap' tab
    $page->activeTab = 'Belum Ter-Rekap';
    expect($approveAction->isVisible())->toBeFalse()
        ->and($rejectAction->isVisible())->toBeFalse()
        ->and($hubungkanAction->isVisible())->toBeTrue();
});

