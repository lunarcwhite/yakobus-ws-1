<?php

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusPerencanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ListTanggalFrekuensiPelaksanaanProjects;
use App\Models\ApprovalProposal;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\QuartalDate;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Schema::dropIfExists('linimasa_program_kerjas');
    Schema::dropIfExists('approval_proposal');
    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::dropIfExists('sasaran_peserta_program_kerja');
    Schema::dropIfExists('sasaran_peserta');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('kelas');
    Schema::dropIfExists('jenjang');
    Schema::dropIfExists('siswas');
    Schema::dropIfExists('output_outcome');
    Schema::dropIfExists('indikator_outcome');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('quartal_dates');
    Schema::dropIfExists('user_organization');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('role_has_permissions');
    Schema::dropIfExists('model_has_permissions');
    Schema::dropIfExists('model_has_roles');
    Schema::dropIfExists('permissions');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('users');
    Schema::dropIfExists('activity_log');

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

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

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
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password')->default('password');
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->timestamps();
    });

    Schema::create('user_organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_user');
        $table->unsignedBigInteger('id_organization');
        $table->timestamps();
        $table->unique(['id_user', 'id_organization']);
    });

    Schema::create('roles', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->default('web');
        $table->timestamps();
    });

    Schema::create('permissions', function (Blueprint $table) {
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

    Schema::create('model_has_permissions', function (Blueprint $table) {
        $table->unsignedBigInteger('permission_id');
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->primary(['permission_id', 'model_id', 'model_type']);
    });

    Schema::create('role_has_permissions', function (Blueprint $table) {
        $table->unsignedBigInteger('permission_id');
        $table->unsignedBigInteger('role_id');
        $table->primary(['permission_id', 'role_id']);
    });

    Schema::create('quartal_dates', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->string('nama_quartal')->nullable();
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->boolean('status_active')->default(0);
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->integer('status_approval')->default(1);
        $table->integer('status_input_project')->default(1);
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('indikator_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('output_outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_outcome')->nullable();
        $table->timestamps();
    });

    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->string('nama_lengkap')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('jenjang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function (Blueprint $table) {
        $table->id();
        $table->string('nama_kelas')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->unsignedBigInteger('id_satuan_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->integer('frekuensi')->default(0);
        $table->integer('is_active')->default(1);
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_sub_kegiatan')->nullable();
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->tinyInteger('status_perencanaan')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->integer('status_approved')->nullable();
        $table->timestamps();
    });

    Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->string('kegiatan')->nullable();
        $table->timestamps();
    });

    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $viewAnyPerm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'ViewAny:TanggalFrekuensiPelaksanaanProject', 'guard_name' => 'web']);
    $viewPerm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'View:TanggalFrekuensiPelaksanaanProject', 'guard_name' => 'web']);

    foreach (['SUPER_ADMIN', 'KEPALA_UNIT', 'PIC_EVENT'] as $roleName) {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $role->givePermissionTo([$viewAnyPerm, $viewPerm]);
    }
});

function createRecurringTabsFixture(): array
{
    return Model::unguarded(function () {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
        $orgA = Organization::create(['nama_organization' => 'Unit SMP', 'is_active' => true]);
        $orgB = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true]);

        $q1 = QuartalDate::create([
            'id_tahun_pelajaran' => $tp->id,
            'nama_quartal' => 'Quartal 1',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-09-30',
            'status_active' => true,
        ]);
        $q2 = QuartalDate::create([
            'id_tahun_pelajaran' => $tp->id,
            'nama_quartal' => 'Quartal 2',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-12-31',
            'status_active' => false,
        ]);

        $admin = User::create(['name' => 'Super Admin', 'email' => 'super@test.com']);
        $admin->assignRole('SUPER_ADMIN');

        $kuA = User::create(['name' => 'Kepala Unit SMP', 'email' => 'ku-smp@test.com', 'id_organization' => $orgA->id]);
        $kuA->assignRole('KEPALA_UNIT');
        $kuA->organizations()->attach($orgA->id);

        $empA = Employee::create(['nama' => 'PIC SMP', 'user_id' => $kuA->id]);

        $prokerA = ProgramKerja::create([
            'id_organization' => $orgA->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Program SMP',
        ]);
        $prokerB = ProgramKerja::create([
            'id_organization' => $orgB->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Program SMA',
        ]);

        // Approved multi-tanggal event on Unit SMP
        $eventA = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $prokerA->id,
            'id_employee' => $empA->id,
            'nama_kegiatan' => 'Koordinasi Bulanan SMP',
            'frekuensi' => StatusFrekuensi::Bulanan->value,
        ]);
        ApprovalProposal::create([
            'id_program_kerja' => $prokerA->id,
            'id_tanggal_pelaksanaan_kegiatan' => $eventA->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        ]);

        // First frequency (excluded by onlyRecurringPerencanaan)
        $firstA = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventA->id,
            'id_employee' => $empA->id,
            'nama_sub_kegiatan' => 'Pertama (Harus Terkecuali)',
            'tanggal_mulai' => '2026-07-05',
            'tanggal_selesai' => '2026-07-05',
            'status_perencanaan' => null,
        ]);
        $draftA = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventA->id,
            'id_employee' => $empA->id,
            'nama_sub_kegiatan' => 'Draft Q1',
            'tanggal_mulai' => '2026-08-10',
            'tanggal_selesai' => '2026-08-10',
            'status_perencanaan' => null,
        ]);
        $draftQ2A = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventA->id,
            'id_employee' => $empA->id,
            'nama_sub_kegiatan' => 'Draft Q2',
            'tanggal_mulai' => '2026-10-15',
            'tanggal_selesai' => '2026-10-15',
            'status_perencanaan' => null,
        ]);
        $submittedA = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventA->id,
            'id_employee' => $empA->id,
            'nama_sub_kegiatan' => 'Submitted Q1',
            'tanggal_mulai' => '2026-08-20',
            'tanggal_selesai' => '2026-08-20',
            'status_perencanaan' => StatusPerencanaan::SUBMITTED->value,
        ]);
        $approvedA = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventA->id,
            'id_employee' => $empA->id,
            'nama_sub_kegiatan' => 'Approved Q1',
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2026-09-01',
            'status_perencanaan' => StatusPerencanaan::APPROVED->value,
        ]);
        $rejectedA = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventA->id,
            'id_employee' => $empA->id,
            'nama_sub_kegiatan' => 'Rejected Q1',
            'tanggal_mulai' => '2026-09-10',
            'tanggal_selesai' => '2026-09-10',
            'status_perencanaan' => StatusPerencanaan::REJECTED->value,
        ]);

        // Approved multi-tanggal event on Unit SMA (different org)
        $eventB = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $prokerB->id,
            'nama_kegiatan' => 'Koordinasi Bulanan SMA',
            'frekuensi' => StatusFrekuensi::Bulanan->value,
        ]);
        ApprovalProposal::create([
            'id_program_kerja' => $prokerB->id,
            'id_tanggal_pelaksanaan_kegiatan' => $eventB->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        ]);
        $firstB = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventB->id,
            'tanggal_mulai' => '2026-07-07',
            'tanggal_selesai' => '2026-07-07',
            'status_perencanaan' => StatusPerencanaan::SUBMITTED->value,
        ]);
        $submittedB = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventB->id,
            'tanggal_mulai' => '2026-08-25',
            'tanggal_selesai' => '2026-08-25',
            'status_perencanaan' => StatusPerencanaan::SUBMITTED->value,
        ]);

        // Unapproved event on Unit SMP (must never be counted)
        $eventUnapproved = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $prokerA->id,
            'nama_kegiatan' => 'Belum Disetujui Proposal',
            'frekuensi' => StatusFrekuensi::Bulanan->value,
        ]);
        ApprovalProposal::create([
            'id_program_kerja' => $prokerA->id,
            'id_tanggal_pelaksanaan_kegiatan' => $eventUnapproved->id,
            'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        ]);
        TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventUnapproved->id,
            'tanggal_mulai' => '2026-07-08',
            'status_perencanaan' => null,
        ]);
        TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventUnapproved->id,
            'tanggal_mulai' => '2026-08-08',
            'status_perencanaan' => StatusPerencanaan::APPROVED->value,
        ]);

        // Single-tanggal event on Unit SMP (must never be counted)
        $eventSingle = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $prokerA->id,
            'nama_kegiatan' => 'Event Harian',
            'frekuensi' => StatusFrekuensi::Harian->value,
        ]);
        ApprovalProposal::create([
            'id_program_kerja' => $prokerA->id,
            'id_tanggal_pelaksanaan_kegiatan' => $eventSingle->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        ]);
        TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventSingle->id,
            'tanggal_mulai' => '2026-07-09',
            'status_perencanaan' => StatusPerencanaan::REJECTED->value,
        ]);
        TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $eventSingle->id,
            'tanggal_mulai' => '2026-07-10',
            'status_perencanaan' => StatusPerencanaan::REJECTED->value,
        ]);

        return compact(
            'tp', 'orgA', 'orgB', 'q1', 'q2', 'admin', 'kuA',
            'firstA', 'draftA', 'draftQ2A', 'submittedA', 'approvedA', 'rejectedA',
            'firstB', 'submittedB'
        );
    });
}

test('ListTanggalFrekuensiPelaksanaanProjects defines tabs for each status perencanaan with accurate access-scoped badge counts', function () {
    $fx = createRecurringTabsFixture();

    Auth::login($fx['admin']);
    $adminPage = new ListTanggalFrekuensiPelaksanaanProjects();
    $adminTabs = $adminPage->getTabs();

    expect(array_keys($adminTabs))->toBe([
        'Belum Diajukan',
        'Submitted',
        'Approved',
        'Rejected',
    ]);

    expect($adminTabs['Belum Diajukan']->getBadge())->toBe(2) // draftA, draftQ2A
        ->and($adminTabs['Submitted']->getBadge())->toBe(2) // submittedA, submittedB
        ->and($adminTabs['Approved']->getBadge())->toBe(1) // approvedA
        ->and($adminTabs['Rejected']->getBadge())->toBe(1); // rejectedA

    expect($adminTabs['Belum Diajukan']->getBadgeColor())->toBe('gray')
        ->and($adminTabs['Submitted']->getBadgeColor())->toBe('info')
        ->and($adminTabs['Approved']->getBadgeColor())->toBe('success')
        ->and($adminTabs['Rejected']->getBadgeColor())->toBe('danger');

    // Non-admin user (Unit SMP) must only count own organization records
    Auth::login($fx['kuA']);
    $unitPage = new ListTanggalFrekuensiPelaksanaanProjects();
    $unitTabs = $unitPage->getTabs();

    expect($unitTabs['Belum Diajukan']->getBadge())->toBe(2)
        ->and($unitTabs['Submitted']->getBadge())->toBe(1)
        ->and($unitTabs['Approved']->getBadge())->toBe(1)
        ->and($unitTabs['Rejected']->getBadge())->toBe(1);
});

test('Livewire list page filters recurring frequencies by active status tab and preserves table filters when switching tabs', function () {
    $fx = createRecurringTabsFixture();
    $this->actingAs($fx['admin']);

    $component = Livewire::test(ListTanggalFrekuensiPelaksanaanProjects::class)
        ->assertSuccessful()
        ->assertSet('activeTab', 'Belum Diajukan')
        ->assertCanSeeTableRecords([$fx['draftA'], $fx['draftQ2A']])
        ->assertCanNotSeeTableRecords([$fx['firstA'], $fx['submittedA'], $fx['submittedB'], $fx['approvedA'], $fx['rejectedA']]);

    // Ensure redundant status_perencanaan filter was removed and quartal/organization filters exist
    $component->assertTableFilterExists('quartal_filter')
        ->assertTableFilterExists('organization');
    expect($component->instance()->getTable()->getFilter('status_perencanaan'))->toBeNull();

    // Apply organization filter (Unit SMP) and switch tabs: filter must be preserved
    $component->filterTable('organization', $fx['orgA']->id)
        ->assertCanSeeTableRecords([$fx['draftA'], $fx['draftQ2A']])
        ->set('activeTab', 'Submitted')
        ->assertSet('tableFilters.organization.value', $fx['orgA']->id)
        ->assertCanSeeTableRecords([$fx['submittedA']])
        ->assertCanNotSeeTableRecords([$fx['submittedB'], $fx['draftA'], $fx['approvedA'], $fx['rejectedA']]);

    // Switch to Approved and Rejected while filter stays intact
    $component->set('activeTab', 'Approved')
        ->assertSet('tableFilters.organization.value', $fx['orgA']->id)
        ->assertCanSeeTableRecords([$fx['approvedA']])
        ->assertCanNotSeeTableRecords([$fx['draftA'], $fx['submittedA'], $fx['rejectedA']]);

    $component->set('activeTab', 'Rejected')
        ->assertSet('tableFilters.organization.value', $fx['orgA']->id)
        ->assertCanSeeTableRecords([$fx['rejectedA']])
        ->assertCanNotSeeTableRecords([$fx['draftA'], $fx['submittedA'], $fx['approvedA']]);
});

test('ListTanggalFrekuensiPelaksanaanProjects rejects unknown or empty activeTab without bypassing status filter and guards unbooted table', function () {
    $fx = createRecurringTabsFixture();
    $this->actingAs($fx['admin']);

    // Guard unbooted table in unit context
    $unbootedPage = new ListTanggalFrekuensiPelaksanaanProjects();
    $unbootedPage->activeTab = 'Submitted';
    $unbootedPage->updatedActiveTab();
    expect($unbootedPage->activeTab)->toBe('Submitted');

    // Reject invalid tab on updatedActiveTab
    $unbootedPage->activeTab = 'TabPalsu';
    expect(fn () => $unbootedPage->updatedActiveTab())
        ->toThrow(InvalidArgumentException::class);

    // Reject empty or unknown tab when booting/querying active table
    $page = new ListTanggalFrekuensiPelaksanaanProjects();
    $page->mount();
    $page->bootedInteractsWithTable();

    foreach (['', 'TidakValid'] as $invalidTab) {
        $page->activeTab = $invalidTab;

        expect(function () use ($page) {
            $method = new ReflectionMethod($page, 'modifyQueryWithActiveTab');
            $method->setAccessible(true);
            $method->invoke($page, TanggalFrekuensiPelaksanaanProject::query());
        })->toThrow(InvalidArgumentException::class);
    }
});
