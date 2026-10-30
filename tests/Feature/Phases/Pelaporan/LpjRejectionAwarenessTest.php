<?php

use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Event\ApprovalLpj;
use App\Filament\Pages\Event\ListFrekuensiLpj;
use App\Filament\Pages\Event\LpjEvent;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewLpj;
use App\Models\ApprovalLpj as ApprovalLpjModel;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\Notification\NotificationHubService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('approval_lpj');
    Schema::dropIfExists('quartal_dates');
    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('user_organization');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('model_has_roles');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('users');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('activity_log');

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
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

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->string('nama_organization');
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
        $table->string('nama_kelas')->nullable();
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password')->default('secret');
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('nama')->nullable();
        $table->string('email')->nullable();
        $table->string('unit')->nullable();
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

    Schema::create('user_organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_user')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->unsignedBigInteger('organization_id')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->integer('status_approved')->default(1);
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_kegiatan');
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_sub_kegiatan')->nullable();
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->integer('status_perencanaan')->default(1);
        $table->timestamp('pelaksanaan_submitted_at')->nullable();
        $table->timestamp('lpj_submitted_at')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('approval_lpj', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi');
        $table->integer('status_lpj')->default(1);
        $table->integer('status_approved')->default(0);
        $table->timestamp('stamp_waktu_under_review')->nullable();
        $table->timestamp('stamp_waktu_approved')->nullable();
        $table->timestamp('stamp_waktu_executive_director')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC_EVENT', 'guard_name' => 'web']);

    TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
});

test('assigned pic event receives rejected lpj revision notification with feedback notes', function () {
    Model::withoutEvents(function () use (&$picUser, &$otherUser) {
        $org = Organization::create(['nama_organization' => 'Unit SD']);
        $tp = TahunPelajaran::first();

        $picUser = User::create(['name' => 'PIC Event User', 'email' => 'pic@test.com']);
        $picUser->assignRole('PIC_EVENT');
        $emp = Employee::create(['nama' => 'Pak Budi', 'user_id' => $picUser->id]);

        $pk = ProgramKerja::create([
            'nama_program_kerja' => 'RKT SD 2026',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
        ]);

        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $pk->id,
            'id_employee' => $emp->id,
            'nama_kegiatan' => 'Pentas Seni Akhir Tahun',
        ]);

        $freq = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_employee' => $emp->id,
            'nama_sub_kegiatan' => 'Pentas Musik',
            'lpj_submitted_at' => now()->subDay(),
        ]);

        ApprovalLpjModel::create([
            'id_tgl_frekuensi' => $freq->id,
            'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
            'catatan' => 'Kwitansi transportasi sewa bus belum ditandatangani vendor.',
        ]);

        // Other non-assigned PIC
        $otherUser = User::create(['name' => 'Other PIC', 'email' => 'other_pic@test.com']);
        $otherUser->assignRole('PIC_EVENT');
        Employee::create(['nama' => 'Bu Ani', 'user_id' => $otherUser->id]);
    });

    $service = new NotificationHubService();
    $items = $service->getRevisionItems($picUser);

    $rejectedLpj = $items->firstWhere('type_label', 'LPJ Ditolak');
    expect($rejectedLpj)->not->toBeNull()
        ->and($rejectedLpj['title'])->toContain('Pentas Seni Akhir Tahun')
        ->and($rejectedLpj['title'])->toContain('Pentas Musik')
        ->and($rejectedLpj['subtitle'])->toContain('Kwitansi transportasi sewa bus')
        ->and($rejectedLpj['status_color'])->toBe('danger')
        ->and($rejectedLpj['action_label'])->toBe('Perbaiki LPJ');

    // Other non-assigned PIC does not receive this item
    $otherItems = $service->getRevisionItems($otherUser);
    expect($otherItems->firstWhere('type_label', 'LPJ Ditolak'))->toBeNull();
});

test('kepala unit sees rejected lpjs in tab regardless of whether rejected by KU, Finance, or PLH', function () {
    Model::withoutEvents(function () use (&$kuUser) {
        $org = Organization::create(['nama_organization' => 'Unit SMP']);
        $tp = TahunPelajaran::first();

        $kuUser = User::create([
            'name' => 'Kepala Unit SMP',
            'email' => 'ku_smp@test.com',
            'id_organization' => $org->id,
        ]);
        \Illuminate\Support\Facades\DB::table('user_organization')->insert([
            'id_user' => $kuUser->id,
            'id_organization' => $org->id,
        ]);
        $kuUser->assignRole('KEPALA_UNIT');

        $pk = ProgramKerja::create([
            'nama_program_kerja' => 'RKT SMP',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
        ]);

        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $pk->id,
            'nama_kegiatan' => 'Study Tour SMP',
        ]);

        $freq1 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'lpj_submitted_at' => now(),
        ]);
        $freq2 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'lpj_submitted_at' => now(),
        ]);

        ApprovalLpjModel::create([
            'id_tgl_frekuensi' => $freq1->id,
            'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
            'catatan' => 'Ditolak keuangan',
        ]);
        ApprovalLpjModel::create([
            'id_tgl_frekuensi' => $freq2->id,
            'status_approved' => StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
            'catatan' => 'Ditolak ED',
        ]);
    });

    Auth::login($kuUser);

    $page = new ApprovalLpj();
    $tabs = $page->getTabs();

    expect($tabs['Rejected']->getBadge())->toBe(2);

    $page->activeTab = 'Rejected';
    $table = $page->table(\Filament\Tables\Table::make($page));
    $results = $table->getQuery()->get();

    expect($results)->toHaveCount(2);
});

test('view lpj header action displays the actual rejecting role and danger status', function ($rejectedStatus, $roleLabel) {
    Model::withoutEvents(function () use (&$freq, &$approval, $rejectedStatus) {
        $org = Organization::create(['nama_organization' => 'Unit SMA']);
        $pk = ProgramKerja::create(['nama_program_kerja' => 'RKT SMA', 'id_organization' => $org->id]);
        $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk->id, 'nama_kegiatan' => 'Retret SMA']);
        $freq = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'lpj_submitted_at' => now()->subDay(),
        ]);

        $approval = ApprovalLpjModel::create([
            'id_tgl_frekuensi' => $freq->id,
            'status_approved' => $rejectedStatus,
            'catatan' => 'Perbaiki laporan keuangan dan nota penginapan.',
        ]);

        $freq->setRelation('approvalLpj', $approval);
    });

    $viewPage = new ViewLpj();
    $viewPage->record = $freq;
    $method = new ReflectionMethod(ViewLpj::class, 'getHeaderActions');
    $method->setAccessible(true);
    $actions = $method->invoke($viewPage);

    $statusAction = collect($actions)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn($a) => $a->getName() === 'status_lpj_indicator');
    expect($statusAction)->not->toBeNull();
    $statusAction->record($freq);

    expect($statusAction->getLabel())->toBe('LPJ Ditolak: Rejected by ' . $roleLabel);
    expect($statusAction->getColor())->toBe('danger');
    expect($statusAction->getTooltip())->toContain('Perbaiki laporan keuangan');

    $submitAction = collect($actions)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn($a) => $a->getName() === 'submit_lpj');
    expect($submitAction)->not->toBeNull();
    $submitAction->record($freq);

    expect($submitAction->getLabel())->toBe('Submit Ulang LPJ Event');
    expect($submitAction->getColor())->toBe('warning');
})->with([
    'Finance' => [StatusApprovalProposal::DIREJECT_FINANCE, 'Finance'],
    'Executive Director' => [StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR, 'Executive Director'],
]);

test('list frekuensi lpj action button highlights rejection with Perbaiki LPJ label and danger color', function () {
    Model::withoutEvents(function () use (&$kegiatan, &$freq, &$approval) {
        $org = Organization::create(['nama_organization' => 'Unit TK']);
        $pk = ProgramKerja::create(['nama_program_kerja' => 'RKT TK', 'id_organization' => $org->id]);
        $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk->id, 'nama_kegiatan' => 'Pentas TK']);
        $freq = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'lpj_submitted_at' => now()->subDay(),
        ]);

        $approval = ApprovalLpjModel::create([
            'id_tgl_frekuensi' => $freq->id,
            'status_approved' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
            'catatan' => 'Dokumentasi belum ada',
        ]);
        $freq->setRelation('approvalLpj', $approval);
    });

    $page = new ListFrekuensiLpj();
    $page->record = $kegiatan->id;
    $table = $page->table(\Filament\Tables\Table::make($page));

    $table->getRecordActions();
    $recordActions = $table->getFlatActions();
    $viewAction = collect($recordActions)->first(fn($a) => $a instanceof \Filament\Tables\Actions\ViewAction || $a->getName() === 'view');

    expect($viewAction)->not->toBeNull();
    $viewAction->record($freq);

    expect($viewAction->getLabel())->toContain('Perbaiki LPJ (Ditolak)');
    expect($viewAction->getColor())->toBe('danger');

    $col = $table->getColumns()['approvalLpj.status_approved'] ?? null;
    expect($col)->not->toBeNull();
    $col->record($freq);
    $desc = $col->getDescriptionBelow();
    expect($desc)->toContain('Catatan: Dokumentasi belum ada');
});

test('lpj event table column displays red warning status badge when a frequency lpj is rejected', function () {
    Model::withoutEvents(function () use (&$kegiatan, &$freq) {
        $org = Organization::create(['nama_organization' => 'Unit SD 2']);
        $tp = TahunPelajaran::first();

        $pk = ProgramKerja::create([
            'nama_program_kerja' => 'RKT SD Event Test',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
        ]);

        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $pk->id,
            'nama_kegiatan' => 'Pramuka Camp',
        ]);

        $freq = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'nama_sub_kegiatan' => 'Jadwal 1',
            'lpj_submitted_at' => now(),
        ]);

        $approval = ApprovalLpjModel::create([
            'id_tgl_frekuensi' => $freq->id,
            'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
            'catatan' => 'Kwitansi hilang',
        ]);

        $freq->setRelation('approvalLpj', $approval);
        $kegiatan->setRelation('tanggalFrekuensiPelaksanaanProject', collect([$freq]));
    });

    $adminUser = User::create(['name' => 'Admin Test', 'email' => 'admin_test@test.com']);
    $adminUser->assignRole('SUPER_ADMIN');
    Auth::login($adminUser);

    $page = new LpjEvent();
    $table = $page->table(\Filament\Tables\Table::make($page));
    $ref = new ReflectionProperty($page, 'table');
    $ref->setAccessible(true);
    $ref->setValue($page, $table);
    $columns = $table->getColumns();

    $statusCol = $columns['status_lpj_summary'] ?? null;
    expect($statusCol)->not->toBeNull();
    $statusCol->record($kegiatan);

    $state = $statusCol->getState();
    expect($state)->toContain('LPJ Ditolak');
    expect($statusCol->getColor($state))->toBe('danger');
    expect($statusCol->getTooltip($state))->toContain('Kwitansi hilang');

    $table->getRecordActions();
    $actions = $table->getFlatActions();
    $lihatAction = collect($actions)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn($a) => $a->getName() === 'lihat_persiapan');
    expect($lihatAction)->not->toBeNull();
    $lihatAction->record($kegiatan);

    expect($lihatAction->getLabel())->toContain('Periksa LPJ Ditolak');
    expect($lihatAction->getColor())->toBe('danger');
});
