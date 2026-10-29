<?php

use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Honor\ApprovalHonorKeuangan;
use App\Jobs\FixDataWs2Job;
use App\Models\Ekstrakurikuler;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\HonorPendalamanMateri;
use App\Models\MasterFeeBinaPrestasiAkademik;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Models\MasterFeePendalamanMateri;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\RekapHonorPerOrang;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Services\Honor\Ws2HonorFixDataService;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    config([
        'app.ws2_url' => 'https://ws2-test.test/api',
        'app.ws2_api_key' => 'test-ws2-key',
    ]);

    Schema::dropIfExists('model_has_roles');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('notifications');
    Schema::dropIfExists('users');
    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('catatan_rincian_honor');
    Schema::dropIfExists('rincian_honor');
    Schema::dropIfExists('honor');
    Schema::dropIfExists('honor_bina_prestasi_akademik');
    Schema::dropIfExists('honor_bina_prestasi_non_akademik');
    Schema::dropIfExists('honor_pendalaman_materi');
    Schema::dropIfExists('master_fee_bina_prestasi_akademik');
    Schema::dropIfExists('master_fee_bina_prestasi_non_akademik');
    Schema::dropIfExists('master_fee_pendalaman_materi');
    Schema::dropIfExists('ekstrakurikulers');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('fee_transports');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('tahun_pelajaran');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->rememberToken();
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

    Schema::create('notifications', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->string('type');
        $table->morphs('notifiable');
        $table->text('data');
        $table->timestamp('read_at')->nullable();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama');
        $table->string('employee_id')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('unit')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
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

    Schema::create('ekstrakurikulers', function (Blueprint $table) {
        $table->id();
        $table->string('nama_ekskul');
        $table->string('ekskur_api_id')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->decimal('fee_pertemuan', 15, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('master_fee_bina_prestasi_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('bp_id')->index();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('master_fee_bina_prestasi_non_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('bpn_id')->index();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('master_fee_pendalaman_materi', function (Blueprint $table) {
        $table->id();
        $table->string('pm_id')->index();
        $table->string('unit_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('nama_kegiatan');
        $table->decimal('fee_pertemuan', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('fee_transports', function (Blueprint $table) {
        $table->id();
        $table->decimal('jumlah', 15, 2)->default(60000);
        $table->timestamps();
    });

    Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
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

    Schema::create('honor', function (Blueprint $table) {
        $table->id();
        $table->integer('bulan');
        $table->string('ekstrakurikuler')->nullable();
        $table->string('nama_program_api')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->date('tanggal_pertemuan');
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('unit')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('link_absensi')->nullable();
        $table->string('monitoring_id')->nullable()->index();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable()->index();
        $table->string('bp_id');
        $table->string('bp_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan');
        $table->integer('bulan');
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_non_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable()->index();
        $table->string('bpn_id');
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->date('tanggal_pertemuan');
        $table->integer('bulan');
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_pendalaman_materi', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable()->index();
        $table->string('pm_id');
        $table->string('pm_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan');
        $table->integer('bulan');
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->nullableMorphs('honorable');
        $table->string('source')->default('Ekskur');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->string('kegiatan')->nullable();
        $table->string('unit')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('bulan')->nullable();
        $table->integer('tahun')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->string('status_approval')->default('DIAPPROVE_KEPALA_UNIT');
        $table->string('tanggal')->nullable();
        $table->dateTime('submitted_at')->nullable();
        $table->dateTime('approved_ku_at')->nullable();
        $table->dateTime('approved_at')->nullable();
        $table->dateTime('rejected_at')->nullable();
        $table->text('catatan')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamps();
    });

    TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2027-06-30',
        'is_active' => true,
    ]);

    $role = Role::create(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    $user = User::create([
        'name' => 'Finance Staff',
        'email' => 'finance@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole($role);
    test()->actingAs($user);
});

test('Approve action approves single record across all 4 categories and calls correct WS-2 sync endpoint', function () {
    Http::fake([
        '*/ws1/laporan-kehadiran/approve-bp*' => Http::response(['success' => true], 200),
        '*/ws1/laporan-kehadiran/approve-bpn*' => Http::response(['success' => true], 200),
        '*/ws1/laporan-kehadiran/approve-pm*' => Http::response(['success' => true], 200),
        '*/ws1/laporan-kehadiran/approve*' => Http::response(['success' => true], 200),
    ]);

    $org = Organization::create(['nama_organization' => 'SMA']);
    $emp = Employee::create(['nama' => 'PRATAMA BEKTI KRISTANTO']);

    // 1. Bina Prestasi Akademik
    $bpa = HonorBinaPrestasiAkademik::create([
        'bp_id' => 'bp-001',
        'nama_pelatih' => 'PRATAMA BEKTI KRISTANTO',
        'id_employee' => $emp->id,
        'id_organization' => $org->id,
        'tanggal_pertemuan' => '2026-08-10',
        'bulan' => 8,
        'fee' => 150000,
        'monitoring_id' => 'mon-bpa-01',
        'api_approval_status' => 'pending',
    ]);
    $bpa->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        'nama_employee' => 'PRATAMA BEKTI KRISTANTO',
    ]);

    // 2. Bina Prestasi Non-Akademik
    $bpn = HonorBinaPrestasiNonAkademik::create([
        'bpn_id' => 'bpn-001',
        'nama_pelatih' => 'MARIA IKA',
        'id_organization' => $org->id,
        'tanggal_pertemuan' => '2026-08-11',
        'bulan' => 8,
        'fee' => 175000,
        'monitoring_id' => 'mon-bpn-01',
        'api_approval_status' => 'pending',
    ]);
    $bpn->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    // 3. Pendalaman Materi
    $pm = HonorPendalamanMateri::create([
        'pm_id' => 'pm-001',
        'nama_pelatih' => 'GURU BUDI',
        'id_organization' => $org->id,
        'tanggal_pertemuan' => '2026-08-12',
        'bulan' => 8,
        'fee' => 120000,
        'monitoring_id' => 'mon-pm-01',
        'api_approval_status' => 'pending',
    ]);
    $pm->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $page = new ApprovalHonorKeuangan();
    $table = $page->table(new Table($page));
    $approveAction = $table->getAction('approve');

    // Execute approve on BPA
    $approveAction->record($bpa->pengajuanHonor)->call();
    $bpa->refresh();
    expect($bpa->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($bpa->api_approval_status)->toBe('approve_finance')
        ->and($bpa->pengajuanHonor->rekap_honor_per_orang_id)->not->toBeNull();

    // Execute approve on BPN
    $approveAction->record($bpn->pengajuanHonor)->call();
    $bpn->refresh();
    expect($bpn->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($bpn->api_approval_status)->toBe('approve_finance');

    // Execute approve on PM
    $approveAction->record($pm->pengajuanHonor)->call();
    $pm->refresh();
    expect($pm->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($pm->api_approval_status)->toBe('approve_finance');

    // Verify correct endpoints were invoked
    Http::assertSent(fn($req) => str_contains($req->url(), '/approve-bp') && $req['monitoring_id'] === 'mon-bpa-01' && $req['status'] === 'approve_finance');
    Http::assertSent(fn($req) => str_contains($req->url(), '/approve-bpn') && $req['monitoring_id'] === 'mon-bpn-01' && $req['status'] === 'approve_finance');
    Http::assertSent(fn($req) => str_contains($req->url(), '/approve-pm') && $req['monitoring_id'] === 'mon-pm-01' && $req['status'] === 'approve_finance');
});

test('Reject action rejects record, passes reason to WS-2, unlinks rekap, and blocks if already paid', function () {
    Http::fake([
        '*/ws1/laporan-kehadiran/approve-bp*' => Http::response(['success' => true], 200),
    ]);

    $org = Organization::create(['nama_organization' => 'SMA']);
    $bpa = HonorBinaPrestasiAkademik::create([
        'bp_id' => 'bp-001',
        'nama_pelatih' => 'PRATAMA BEKTI KRISTANTO',
        'id_organization' => $org->id,
        'tanggal_pertemuan' => '2026-08-10',
        'bulan' => 8,
        'fee' => 150000,
        'monitoring_id' => 'mon-bpa-reject',
        'api_approval_status' => 'pending',
    ]);
    $bpa->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $page = new ApprovalHonorKeuangan();
    $table = $page->table(new Table($page));
    $rejectAction = $table->getAction('reject');

    // 1. Successful reject with reason
    $rejectAction->record($bpa->pengajuanHonor)->call(['catatan' => 'Jadwal bentrok dengan kegiatan sekolah']);
    $bpa->refresh();

    expect($bpa->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIREJECT_FINANCE)
        ->and($bpa->pengajuanHonor->rejected_at)->not->toBeNull()
        ->and($bpa->pengajuanHonor->catatan)->toBe('Jadwal bentrok dengan kegiatan sekolah')
        ->and($bpa->api_approval_status)->toBe('reject_finance')
        ->and($bpa->catatan_reject_api)->toBe('Jadwal bentrok dengan kegiatan sekolah');

    Http::assertSent(function ($req) {
        return str_contains($req->url(), '/approve-bp')
            && $req['monitoring_id'] === 'mon-bpa-reject'
            && $req['status'] === 'reject_finance'
            && $req['catatan_reject'] === 'Jadwal bentrok dengan kegiatan sekolah';
    });

    // 2. Reject blocked when rekap is already paid
    $rekapPaid = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'COACH PAID',
        'total_honor' => 300000,
        'dibayarkan' => 300000, // Fully paid!
    ]);
    $bpaPaid = HonorBinaPrestasiAkademik::create([
        'bp_id' => 'bp-002',
        'nama_pelatih' => 'COACH PAID',
        'id_organization' => $org->id,
        'tanggal_pertemuan' => '2026-08-15',
        'bulan' => 8,
        'fee' => 300000,
        'monitoring_id' => 'mon-bpa-paid',
        'api_approval_status' => 'approve_finance',
    ]);
    $bpaPaid->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'rekap_honor_per_orang_id' => $rekapPaid->id,
    ]);

    $page->activeTab = 'Approved';
    $rejectAction->record($bpaPaid->pengajuanHonor)->call(['catatan' => 'Mau di-reject']);
    $bpaPaid->refresh();

    // Verify it was NOT rejected because it is already paid
    expect($bpaPaid->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($bpaPaid->pengajuanHonor->rekap_honor_per_orang_id)->toBe($rekapPaid->id);
});

test('Bulk approve and bulk reject handle multiple records cleanly', function () {
    Http::fake([
        '*/ws1/laporan-kehadiran/approve*' => Http::response(['success' => true], 200),
    ]);

    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SD']);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Badminton',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $item1 = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Badminton',
        'guru_pendukung_api' => 'PELATIH A',
        'tanggal_pertemuan' => '2026-08-01',
        'fee' => 100000,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-bulk-1',
        'api_approval_status' => 'pending',
    ]);
    $item1->pengajuanHonor->update(['status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT]);

    $item2 = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Badminton',
        'guru_pendukung_api' => 'PELATIH B',
        'tanggal_pertemuan' => '2026-08-02',
        'fee' => 100000,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-bulk-2',
        'api_approval_status' => 'pending',
    ]);
    $item2->pengajuanHonor->update(['status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT]);

    $page = new ApprovalHonorKeuangan();
    $page->bootedInteractsWithTable();
    $table = $page->getTable();

    $bulkApprove = null;
    $bulkReject = null;
    foreach ($table->getToolbarActions() as $action) {
        if ($action instanceof BulkActionGroup) {
            foreach ($action->getActions() as $sub) {
                if ($sub->getName() === 'approve_selected') {
                    $bulkApprove = $sub;
                }
                if ($sub->getName() === 'reject_selected') {
                    $bulkReject = $sub;
                }
            }
        }
    }

    expect($bulkApprove)->not->toBeNull();
    expect($bulkReject)->not->toBeNull();

    // 1. Test Bulk Approve
    $bulkApprove->call(['records' => collect([$item1->pengajuanHonor, $item2->pengajuanHonor])]);
    $item1->refresh();
    $item2->refresh();

    expect($item1->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($item2->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE);

    // 2. Test Bulk Reject
    $bulkReject->call([
        'records' => collect([$item1->pengajuanHonor, $item2->pengajuanHonor]),
        'catatan' => 'Ditolak massal untuk revisi',
    ]);
    $item1->refresh();
    $item2->refresh();

    expect($item1->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIREJECT_FINANCE)
        ->and($item1->pengajuanHonor->catatan)->toBe('Ditolak massal untuk revisi')
        ->and($item2->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIREJECT_FINANCE)
        ->and($item2->pengajuanHonor->catatan)->toBe('Ditolak massal untuk revisi');
});

test('Tarik Ulang Data row action dispatches FixDataWs2Job with valid category and monitoring ID', function () {
    Queue::fake();

    $org = Organization::create(['nama_organization' => 'SMA']);
    $bpa = HonorBinaPrestasiAkademik::create([
        'bp_id' => 'bp-001',
        'nama_pelatih' => 'PRATAMA BEKTI KRISTANTO',
        'id_organization' => $org->id,
        'tanggal_pertemuan' => '2026-08-10',
        'bulan' => 8,
        'fee' => 150000,
        'monitoring_id' => 'mon-test-tarik-01',
        'api_approval_status' => 'pending',
    ]);

    $page = new ApprovalHonorKeuangan();
    $table = $page->table(new Table($page));
    $fixAction = $table->getAction('fix_data_ws2_row');

    expect($fixAction)->not->toBeNull();
    $fixAction->record($bpa->pengajuanHonor)->call();

    Queue::assertPushed(FixDataWs2Job::class, function ($job) {
        return isset($job->targets[Ws2HonorFixDataService::CATEGORY_BP_AKADEMIK])
            && in_array('mon-test-tarik-01', $job->targets[Ws2HonorFixDataService::CATEGORY_BP_AKADEMIK], true);
    });
});

test('Tarik Ulang Data bulk action dispatches FixDataWs2Job grouping monitoring IDs by category', function () {
    Queue::fake();

    $org = Organization::create(['nama_organization' => 'SMA']);
    $bpa = HonorBinaPrestasiAkademik::create([
        'bp_id' => 'bp-001',
        'nama_pelatih' => 'COACH BPA',
        'id_organization' => $org->id,
        'tanggal_pertemuan' => '2026-08-10',
        'bulan' => 8,
        'fee' => 150000,
        'monitoring_id' => 'mon-bulk-tarik-bpa',
        'api_approval_status' => 'pending',
    ]);

    $bpn = HonorBinaPrestasiNonAkademik::create([
        'bpn_id' => 'bpn-001',
        'nama_pelatih' => 'COACH BPN',
        'id_organization' => $org->id,
        'tanggal_pertemuan' => '2026-08-11',
        'bulan' => 8,
        'fee' => 175000,
        'monitoring_id' => 'mon-bulk-tarik-bpn',
        'api_approval_status' => 'pending',
    ]);

    $page = new ApprovalHonorKeuangan();
    $page->bootedInteractsWithTable();
    $table = $page->getTable();

    $bulkFixAction = null;
    foreach ($table->getToolbarActions() as $action) {
        if ($action instanceof BulkActionGroup) {
            foreach ($action->getActions() as $sub) {
                if ($sub->getName() === 'fix_data_ws2_bulk') {
                    $bulkFixAction = $sub;
                }
            }
        }
    }

    expect($bulkFixAction)->not->toBeNull();
    $bulkFixAction->call(['records' => collect([$bpa->pengajuanHonor, $bpn->pengajuanHonor])]);

    Queue::assertPushed(FixDataWs2Job::class, function ($job) {
        return in_array('mon-bulk-tarik-bpa', $job->targets[Ws2HonorFixDataService::CATEGORY_BP_AKADEMIK] ?? [], true)
            && in_array('mon-bulk-tarik-bpn', $job->targets[Ws2HonorFixDataService::CATEGORY_BP_NON_AKADEMIK] ?? [], true);
    });
});

test('Tarik Ulang Data header action parses textarea input and dispatches FixDataWs2Job', function () {
    Queue::fake();

    $page = new ApprovalHonorKeuangan();
    $reflection = new ReflectionMethod($page, 'getHeaderActions');
    $reflection->setAccessible(true);
    $headerActions = $reflection->invoke($page);

    $fixHeaderAction = null;
    foreach (collect($headerActions)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a]) as $action) {
        if ($action->getName() === 'fix_data_ws2') {
            $fixHeaderAction = $action;
            break;
        }
    }

    expect($fixHeaderAction)->not->toBeNull();

    $fixHeaderAction->call([
        'data' => [
            'category' => Ws2HonorFixDataService::CATEGORY_EKSKUR,
            'monitoring_ids_raw' => "mon-header-1, mon-header-2\nmon-header-3",
        ],
    ]);

    Queue::assertPushed(FixDataWs2Job::class, function ($job) {
        return isset($job->targets[Ws2HonorFixDataService::CATEGORY_EKSKUR])
            && count($job->targets[Ws2HonorFixDataService::CATEGORY_EKSKUR]) === 3
            && in_array('mon-header-1', $job->targets[Ws2HonorFixDataService::CATEGORY_EKSKUR], true)
            && in_array('mon-header-2', $job->targets[Ws2HonorFixDataService::CATEGORY_EKSKUR], true)
            && in_array('mon-header-3', $job->targets[Ws2HonorFixDataService::CATEGORY_EKSKUR], true);
    });
});

test('Consistency: Tarik Ulang Data preserves DIREJECT_FINANCE status when WS-2 is reject_finance and restores to DIAPPROVE_KEPALA_UNIT only if resubmitted', function () {
    $org = Organization::create(['nama_organization' => 'SMP']);
    MasterFeePendalamanMateri::create([
        'pm_id' => 'pm-consist-1',
        'unit_id' => 'unit-consist-1',
        'id_organization' => $org->id,
        'nama_kegiatan' => 'PM Fisika',
        'fee_pertemuan' => 100000,
        'is_active' => true,
    ]);

    Employee::create(['nama' => 'Guru Konsisten', 'pelatih_id' => 'coach-consist-1']);

    $callIndex = 0;
    Http::fake([
        '*/ws1/laporan-kehadiran/approve-pm*' => Http::response(['success' => true], 200),
        '*/laporan-kehadiran-guru-pm/fix-data*' => function () use (&$callIndex) {
            $callIndex++;
            $approvalStatus = match ($callIndex) {
                1 => 'pending',
                2 => 'reject_finance',
                default => 'resubmitted',
            };
            $catatanReject = ($approvalStatus === 'reject_finance') ? 'Presensi tidak lengkap' : null;

            return Http::response([
                'data' => [
                    [
                        'unit_id' => 'unit-consist-1',
                        'unit' => ['id' => 'unit-consist-1', 'nama' => 'SMP'],
                        'bulan' => 'Agustus',
                        'pm_id' => 'pm-consist-1',
                        'pendalaman_materi' => 'PM Fisika',
                        'guru_aktor_pendukung' => 'Guru Konsisten',
                        'pelatih_id' => 'coach-consist-1',
                        'detail_pertemuan' => [
                            [
                                'monitoring_id' => 'mon-consist-101',
                                'tanggal' => '2026-08-20',
                                'approved_kepala_unit_at' => '2026-08-21 10:00:00',
                                'approval_status' => $approvalStatus,
                                'catatan_reject' => $catatanReject,
                                'jam_mulai' => '08:00:00',
                                'jam_selesai' => '09:30:00',
                            ],
                        ],
                    ],
                ],
                'summary' => ['total_pertemuan' => 1],
            ], 200);
        },
    ]);

    // 1. Initial Import as pending
    $service = new Ws2HonorFixDataService();
    $service->importByMonitoringIds(Ws2HonorFixDataService::CATEGORY_PM, 'mon-consist-101');

    $honor = HonorPendalamanMateri::where('monitoring_id', 'mon-consist-101')->first();
    $pengajuan = $honor->pengajuanHonor;
    expect($pengajuan->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);

    // 2. Reject by finance
    $page = new ApprovalHonorKeuangan();
    $page->bootedInteractsWithTable();
    $page->getTable()->getAction('reject')->record($pengajuan)->call([
        'catatan' => 'Presensi tidak lengkap',
    ]);

    $pengajuan->refresh();
    expect($pengajuan->status_approval)->toBe(StatusApprovalProposal::DIREJECT_FINANCE);
    expect($pengajuan->catatan)->toBe('Presensi tidak lengkap');

    // 3. Tarik ulang data when WS-2 still returns reject_finance (must remain DIREJECT_FINANCE)
    $service->importByMonitoringIds(Ws2HonorFixDataService::CATEGORY_PM, 'mon-consist-101');
    $pengajuan->refresh();
    expect($pengajuan->status_approval)->toBe(StatusApprovalProposal::DIREJECT_FINANCE);
    expect($pengajuan->catatan)->toBe('Presensi tidak lengkap');

    // 4. Tarik ulang data when WS-2 has been resubmitted (returns resubmitted) -> moves to Pending
    $service->importByMonitoringIds(Ws2HonorFixDataService::CATEGORY_PM, 'mon-consist-101');
    $pengajuan->refresh();
    expect($pengajuan->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
    expect($pengajuan->catatan)->toBeNull();
});

