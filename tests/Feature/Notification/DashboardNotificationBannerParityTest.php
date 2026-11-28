<?php

use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalAnggaranTambahan;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Livewire\KepalaUnit\KepalaUnitNotificationBanner;
use App\Livewire\Keuangan\KeuanganNotificationBanner;
use App\Livewire\Topbar\UnifiedNotificationCenter;
use App\Models\ApprovalLpj;
use App\Models\ApprovalProjectReport;
use App\Models\ApprovalProposal;
use App\Models\Employee;
use App\Models\HonorEkskur;
use App\Models\Organization;
use App\Models\PengajuanAnggaranTambahan;
use App\Models\PengajuanHonor;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\Notification\NotificationHubService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

require_once __DIR__.'/../../Fixtures/BudgetSyncSchema.php';

beforeEach(function () {
    Cache::flush();
    Model::unguard();

    \Tests\Feature\Scorecard\createBudgetSyncSchema();

    if (! Schema::hasColumn('approval_proposal', 'created_at')) {
        Schema::table('approval_proposal', function (Blueprint $table) {
            $table->timestamps();
        });
    }

    if (! Schema::hasColumn('tanggal_pelaksanaan_kegiatan', 'id_employee')) {
        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_employee')->nullable();
        });
    }

    if (! Schema::hasColumn('tanggal_frekuensi_pelaksanaan_projects', 'status_perencanaan')) {
        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->tinyInteger('status_perencanaan')->nullable();
            $table->timestamp('submitted_at')->nullable();
        });
    }

    if (! Schema::hasColumn('pengajuan_pencairan_anggarans', 'submitted_at')) {
        Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable();
        });
    }

    if (! Schema::hasColumn('pengajuan_honors', 'submitted_at')) {
        Schema::table('pengajuan_honors', function (Blueprint $table) {
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
        });
    }

    if (! Schema::hasTable('approval_project_report')) {
        Schema::create('approval_project_report', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->boolean('status_report')->default(1);
            $table->boolean('status_under_review')->default(0);
            $table->dateTime('stamp_waktu_under_review')->nullable();
            $table->integer('status_approved')->default(0);
            $table->dateTime('stamp_waktu_approved')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_anggaran_tambahans')) {
        Schema::create('pengajuan_anggaran_tambahans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->text('keterangan_kebutuhan')->nullable();
            $table->date('tanggal_dibutuhkan');
            $table->string('jenis_pencairan_anggaran')->default('Transfer PIC');
            $table->decimal('total_nominal', 18, 5)->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_kepala_unit_at')->nullable();
            $table->timestamp('approved_ed_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('alasan_reject')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('catatan_nonaktif_events')) {
        Schema::create('catatan_nonaktif_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('employee_organization')) {
        Schema::create('employee_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
            $table->unique(['id_employee', 'id_organization']);
        });
    }

    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
});

test('kepala unit banner shares the exact same approval items and exclusions as unified notification center', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $unitA = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true, 'is_tampilkan' => true]);
    $unitB = Organization::create(['nama_organization' => 'Unit SMP', 'is_active' => true, 'is_tampilkan' => true]);

    $headA = User::create(['name' => 'Kepala Unit SMA', 'email' => 'ku-sma@example.test']);
    $headA->assignRole('KEPALA_UNIT');
    $headA->organizations()->sync([$unitA->id]);

    $picEmp = Employee::create(['nama' => 'Budi PIC', 'user_id' => $headA->id]);

    $prokerDiajukan = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Baru SMA',
        'id_organization' => $unitA->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAJUKAN->value,
    ]);

    $prokerAktif = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Aktif SMA',
        'id_organization' => $unitA->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    ApprovalProjectReport::create([
        'id_program_kerja' => $prokerAktif->id,
        'status_report' => 1,
        'status_approved' => StatusApproval::DIAJUKAN->value,
    ]);

    $activeEvent = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerAktif->id,
        'id_employee' => $picEmp->id,
        'nama_kegiatan' => 'Lomba Sains Aktif',
        'tanggal_mulai_kegiatan' => '2026-12-01',
        'tanggal_selesai_kegiatan' => '2026-12-02',
        'is_active' => StatusActiveEvent::ACTIVE->value,
    ]);

    $inactiveEvent = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerAktif->id,
        'id_employee' => $picEmp->id,
        'nama_kegiatan' => 'Event Nonaktif Tersembunyi',
        'tanggal_mulai_kegiatan' => '2026-12-03',
        'tanggal_selesai_kegiatan' => '2026-12-04',
        'is_active' => StatusActiveEvent::NON_ACTIVE->value,
    ]);

    $otherUnitProker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Unit SMP',
        'id_organization' => $unitB->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $otherUnitEvent = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $otherUnitProker->id,
        'nama_kegiatan' => 'Event Unit Lain',
        'tanggal_mulai_kegiatan' => '2026-12-05',
        'tanggal_selesai_kegiatan' => '2026-12-06',
        'is_active' => StatusActiveEvent::ACTIVE->value,
    ]);

    ApprovalProposal::create([
        'id_program_kerja' => $prokerAktif->id,
        'id_tanggal_pelaksanaan_kegiatan' => $activeEvent->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $prokerAktif->id,
        'id_tanggal_pelaksanaan_kegiatan' => $inactiveEvent->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $otherUnitProker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $otherUnitEvent->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
    ]);

    $activeFreq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $activeEvent->id,
        'id_employee' => $picEmp->id,
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-02',
        'status_perencanaan' => StatusPerencanaan::SUBMITTED->value,
        'submitted_at' => now(),
    ]);
    $inactiveFreq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $inactiveEvent->id,
        'id_employee' => $picEmp->id,
        'tanggal_mulai' => '2026-12-03',
        'tanggal_selesai' => '2026-12-04',
        'status_perencanaan' => StatusPerencanaan::SUBMITTED->value,
        'submitted_at' => now(),
    ]);

    ApprovalLpj::create([
        'id_tgl_frekuensi' => $activeFreq->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
    ]);
    ApprovalLpj::create([
        'id_tgl_frekuensi' => $inactiveFreq->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
    ]);

    PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $activeEvent->id,
        'tanggal_dibutuhkan' => '2026-12-01',
        'total_nominal' => 250000,
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT->value,
        'submitted_at' => now(),
        'created_by' => $headA->id,
    ]);

    $this->actingAs($headA);
    Cache::flush();

    $hubItems = app(NotificationHubService::class)->getItems($headA, 'approval');
    $bannerItems = (new KepalaUnitNotificationBanner)->notifications;

    expect($bannerItems->pluck('id')->all())
        ->toBe($hubItems->pluck('id')->all())
        ->and($bannerItems->pluck('url')->all())->toBe($hubItems->pluck('url')->all())
        ->and($bannerItems->pluck('title')->all())->not->toContain('Event Nonaktif Tersembunyi')
        ->and($bannerItems->pluck('title')->all())->not->toContain('Event Unit Lain')
        ->and($bannerItems->pluck('badge')->all())->toContain('Approval Laporan Project')
        ->and($bannerItems->pluck('badge')->all())->toContain('Anggaran Tambahan');

    // Verify UnifiedNotificationCenter drawer and KepalaUnitNotificationBanner render the same items
    Livewire::test(UnifiedNotificationCenter::class)
        ->call('openDrawer')
        ->assertSee('Lomba Sains Aktif')
        ->assertSee('Proker Baru SMA')
        ->assertDontSee('Event Nonaktif Tersembunyi')
        ->assertDontSee('Event Unit Lain');

    $renderedBanner = new class extends KepalaUnitNotificationBanner
    {
        public function mount(): void
        {
            $this->isVisible = true;
        }
    };

    Livewire::test($renderedBanner::class)
        ->assertSee('Lomba Sains Aktif')
        ->assertSee('Proker Baru SMA')
        ->assertSee('Approval Laporan Project')
        ->assertSee('Anggaran Tambahan')
        ->assertDontSee('Event Nonaktif Tersembunyi')
        ->assertDontSee('Event Unit Lain');
});

test('kepala unit banner keeps visibility locked against client tampering', function () {
    $visibility = new ReflectionProperty(KepalaUnitNotificationBanner::class, 'isVisible');
    expect($visibility->getAttributes(Locked::class))->toHaveCount(1);

    Livewire::test(KepalaUnitNotificationBanner::class)
        ->assertSet('isVisible', false)
        ->set('isVisible', true);
})->throws(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

test('kepala unit banner denies cross-unit access when user has no assigned organizations', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $unit = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true, 'is_tampilkan' => true]);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Rahasia SMA',
        'id_organization' => $unit->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Proposal Rahasia SMA',
        'tanggal_mulai_kegiatan' => '2026-12-10',
        'tanggal_selesai_kegiatan' => '2026-12-11',
        'is_active' => StatusActiveEvent::ACTIVE->value,
    ]);

    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
    ]);

    $unassignedHead = User::create(['name' => 'KU Tanpa Unit', 'email' => 'ku-empty@example.test']);
    $unassignedHead->assignRole('KEPALA_UNIT');

    $this->actingAs($unassignedHead);
    Cache::flush();

    expect(app(NotificationHubService::class)->getItems($unassignedHead, 'approval'))->toBeEmpty()
        ->and((new KepalaUnitNotificationBanner)->notifications)->toBeEmpty();
});

test('keuangan banner shares the exact same approval items and exclusions as unified notification center', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $unit = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true, 'is_tampilkan' => true]);

    $finance = User::create(['name' => 'Staff Keuangan', 'email' => 'finance@example.test']);
    $finance->assignRole('KEUANGAN');

    $picEmp = Employee::create(['nama' => 'Siti PIC', 'user_id' => $finance->id]);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Keuangan',
        'id_organization' => $unit->id,
        'id_tahun_pelajaran' => $tp->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $activeEvent = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $picEmp->id,
        'nama_kegiatan' => 'Workshop Keuangan Aktif',
        'tanggal_mulai_kegiatan' => '2026-12-10',
        'tanggal_selesai_kegiatan' => '2026-12-11',
        'is_active' => StatusActiveEvent::ACTIVE->value,
    ]);

    $inactiveEvent = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $picEmp->id,
        'nama_kegiatan' => 'Workshop Nonaktif',
        'tanggal_mulai_kegiatan' => '2026-12-12',
        'tanggal_selesai_kegiatan' => '2026-12-13',
        'is_active' => StatusActiveEvent::NON_ACTIVE->value,
    ]);

    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $activeEvent->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE->value,
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $inactiveEvent->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE->value,
    ]);

    $activeFreq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $activeEvent->id,
        'id_employee' => $picEmp->id,
        'tanggal_mulai' => '2026-12-10',
        'tanggal_selesai' => '2026-12-11',
    ]);
    $inactiveFreq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $inactiveEvent->id,
        'id_employee' => $picEmp->id,
        'tanggal_mulai' => '2026-12-12',
        'tanggal_selesai' => '2026-12-13',
    ]);

    PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $activeEvent->id,
        'id_tgl_frekuensi' => $activeFreq->id,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value,
        'total_pencairan' => 500000,
        'total_amount' => 500000,
        'submitted_at' => now(),
    ]);
    PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $inactiveEvent->id,
        'id_tgl_frekuensi' => $inactiveFreq->id,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value,
        'total_pencairan' => 300000,
        'total_amount' => 300000,
        'submitted_at' => now(),
    ]);

    ApprovalLpj::create([
        'id_tgl_frekuensi' => $activeFreq->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
    ]);
    ApprovalLpj::create([
        'id_tgl_frekuensi' => $inactiveFreq->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
    ]);

    $honorEkskur = HonorEkskur::create([
        'id_program_kerja' => $proker->id,
        'id_organization' => $unit->id,
        'id_employee' => $picEmp->id,
        'unit' => 'SMA',
        'bulan' => 12,
        'tanggal_pertemuan' => '2026-12-10',
        'fee' => 150000,
    ]);

    PengajuanHonor::create([
        'id_organization' => $unit->id,
        'id_employee' => $picEmp->id,
        'nama_employee' => 'Siti PIC',
        'kegiatan' => 'Ekskur Basket',
        'honorable_type' => HonorEkskur::class,
        'honorable_id' => $honorEkskur->id,
        'source' => 'Ekskur',
        'unit' => 'SMA',
        'bulan' => '12',
        'tahun' => '2026',
        'fee' => 150000,
        'total_amount' => 150000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
        'approved_at' => now(),
    ]);

    $this->actingAs($finance);
    Cache::flush();

    $hubItems = app(NotificationHubService::class)->getItems($finance, 'approval');
    $bannerItems = (new KeuanganNotificationBanner)->notifications;

    expect($bannerItems->pluck('id')->all())
        ->toBe($hubItems->pluck('id')->all())
        ->and($bannerItems->pluck('url')->all())->toBe($hubItems->pluck('url')->all())
        ->and($bannerItems->pluck('title')->all())->not->toContain('Workshop Nonaktif')
        ->and($bannerItems->pluck('badge')->all())->toContain('Approval LPJ')
        ->and($bannerItems->pluck('badge')->all())->toContain('Budget Proposal')
        ->and($bannerItems->pluck('badge')->all())->toContain('Pencairan Anggaran')
        ->and($bannerItems->pluck('badge')->all())->toContain('Approval Honor');

    $renderedBanner = new class extends KeuanganNotificationBanner
    {
        public function mount(): void
        {
            $this->isVisible = true;
        }
    };

    Livewire::test($renderedBanner::class)
        ->assertSee('Workshop Keuangan Aktif')
        ->assertSee('Ekskur Basket')
        ->assertSee('Approval LPJ')
        ->assertDontSee('Workshop Nonaktif');

    $visibility = new ReflectionProperty(KepalaUnitNotificationBanner::class, 'isVisible');
    expect($visibility->getAttributes(Locked::class))->toHaveCount(1);
});
