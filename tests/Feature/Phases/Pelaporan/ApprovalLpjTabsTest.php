<?php

use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Event\ApprovalLpj;
use App\Models\ApprovalLpj as ApprovalLpjModel;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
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
        $table->unsignedBigInteger('id_program_organization')->nullable();
        $table->unsignedBigInteger('id_kategori_outcome')->nullable();
        $table->unsignedBigInteger('id_tujuan_strategis')->nullable();
        $table->unsignedBigInteger('id_kategori_program_kerja')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->string('status')->nullable();
        $table->integer('status_approval')->default(0);
        $table->integer('status_input_project')->default(1);
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('nama_kegiatan');
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->timestamp('lpj_submitted_at')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->timestamps();
    });

    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('outcome')->nullable();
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

    Schema::create('quartal_dates', function (Blueprint $table) {
        $table->id();
        $table->string('nama_quartal');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
        $table->boolean('status_active')->default(true);
        $table->timestamps();
    });

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    Model::withoutEvents(function () use ($tp) {
        $org1 = Organization::create(['nama_organization' => 'Unit SD']);
        $org2 = Organization::create(['nama_organization' => 'Unit SMP']);

        $proker1 = ProgramKerja::create([
            'nama_program_kerja' => 'Proker SD',
            'id_organization' => $org1->id,
            'id_tahun_pelajaran' => $tp->id,
        ]);

        $proker2 = ProgramKerja::create([
            'nama_program_kerja' => 'Proker SMP',
            'id_organization' => $org2->id,
            'id_tahun_pelajaran' => $tp->id,
        ]);

        $kegiatan1 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker1->id,
            'nama_kegiatan' => 'Event SD',
        ]);

        $kegiatan2 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker2->id,
            'nama_kegiatan' => 'Event SMP',
        ]);

        $freq1 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan1->id,
            'lpj_submitted_at' => now(),
        ]);

        $freq2 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan2->id,
            'lpj_submitted_at' => now(),
        ]);

        // LPJ 1: status DIAJUKAN_KE_EXECUTIVE_DIRECTOR (Eskalasi ED) di SD
        ApprovalLpjModel::create([
            'id_tgl_frekuensi' => $freq1->id,
            'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
        ]);

        // LPJ 2: status DIAPPROVE_KEPALA_UNIT (Submitted to Finance) di SMP
        ApprovalLpjModel::create([
            'id_tgl_frekuensi' => $freq2->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        ]);
    });
});

test('KEUANGAN sees Eskalasi ED tab with accurate badge count', function () {
    $keuanganUser = User::create(['name' => 'Finance User', 'email' => 'finance@test.com']);
    $keuanganUser->assignRole('KEUANGAN');
    Auth::login($keuanganUser);

    $page = new ApprovalLpj();
    $tabs = $page->getTabs();

    expect(array_keys($tabs))->toBe([
        'Submitted to Finance',
        'Eskalasi ED',
        'Approved',
        'Rejected',
    ]);

    expect($tabs['Eskalasi ED']->getBadge())->toBe(1);
    expect($tabs['Submitted to Finance']->getBadge())->toBe(1);
});

test('KEPALA_UNIT sees Eskalasi ED tab scoped to unit organization', function () {
    $kuUser = User::create([
        'name' => 'Kepala Unit SD',
        'email' => 'ku_sd@test.com',
        'id_organization' => 1,
    ]);
    \Illuminate\Support\Facades\DB::table('user_organization')->insert([
        'id_user' => $kuUser->id,
        'id_organization' => 1,
    ]);
    $kuUser->assignRole('KEPALA_UNIT');
    Auth::login($kuUser);

    $page = new ApprovalLpj();
    $tabs = $page->getTabs();

    expect(array_keys($tabs))->toBe([
        'Submitted',
        'Submitted to Finance',
        'Eskalasi ED',
        'Approved',
        'Rejected',
    ]);

    // LPJ 1 is SD and in DIAJUKAN_KE_EXECUTIVE_DIRECTOR
    expect($tabs['Eskalasi ED']->getBadge())->toBe(1);
    expect($tabs['Submitted to Finance']->getBadge())->toBe(0);
    expect($tabs['Approved']->getBadge())->toBe(0);

    // KU SD should not see LPJ 2 (SMP) in Eskalasi ED or Submitted to Finance
    $kuSmpUser = User::create([
        'name' => 'Kepala Unit SMP',
        'email' => 'ku_smp@test.com',
        'id_organization' => 2,
    ]);
    \Illuminate\Support\Facades\DB::table('user_organization')->insert([
        'id_user' => $kuSmpUser->id,
        'id_organization' => 2,
    ]);
    $kuSmpUser->assignRole('KEPALA_UNIT');
    Auth::login($kuSmpUser);

    $pageSmp = new ApprovalLpj();
    $tabsSmp = $pageSmp->getTabs();

    // SMP has no Eskalasi ED, but has 1 in Submitted to Finance (LPJ 2 is DIAPPROVE_KEPALA_UNIT)
    expect($tabsSmp['Eskalasi ED']->getBadge())->toBe(0);
    expect($tabsSmp['Submitted to Finance']->getBadge())->toBe(1);
    expect($tabsSmp['Approved']->getBadge())->toBe(0);
});

test('PLH retains Eskalasi ED tab unchanged', function () {
    $plhUser = User::create(['name' => 'PLH User', 'email' => 'plh@test.com']);
    $plhUser->assignRole('PLH');
    Auth::login($plhUser);

    $page = new ApprovalLpj();
    $tabs = $page->getTabs();

    expect(array_keys($tabs))->toBe([
        'Eskalasi ED',
        'Approved',
        'Rejected',
    ]);

    expect($tabs['Eskalasi ED']->getBadge())->toBe(1);
});

test('KEUANGAN table query filters records in Eskalasi ED tab', function () {
    $keuanganUser = User::create(['name' => 'Finance User 2', 'email' => 'finance2@test.com']);
    $keuanganUser->assignRole('KEUANGAN');
    Auth::login($keuanganUser);

    $page = new ApprovalLpj();
    $page->activeTab = 'Eskalasi ED';

    $table = $page->table(\Filament\Tables\Table::make($page));
    $results = $table->getQuery()->get();

    expect($results)->toHaveCount(1)
        ->and($results->first()->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR);
});

test('KEPALA_UNIT table query filters records in Eskalasi ED tab scoped to unit', function () {
    $kuUser = User::create([
        'name' => 'Kepala Unit SD 2',
        'email' => 'ku_sd2@test.com',
        'id_organization' => 1,
    ]);
    \Illuminate\Support\Facades\DB::table('user_organization')->insert([
        'id_user' => $kuUser->id,
        'id_organization' => 1,
    ]);
    $kuUser->assignRole('KEPALA_UNIT');
    Auth::login($kuUser);

    $page = new ApprovalLpj();
    $page->activeTab = 'Eskalasi ED';

    $table = $page->table(\Filament\Tables\Table::make($page));
    $results = $table->getQuery()->get();

    expect($results)->toHaveCount(1)
        ->and($results->first()->status_approved)->toBe(StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR);
});

test('KEPALA_UNIT table query filters records in Submitted to Finance tab scoped to unit', function () {
    $kuSmpUser = User::create([
        'name' => 'Kepala Unit SMP Tab',
        'email' => 'ku_smp_tab@test.com',
        'id_organization' => 2,
    ]);
    \Illuminate\Support\Facades\DB::table('user_organization')->insert([
        'id_user' => $kuSmpUser->id,
        'id_organization' => 2,
    ]);
    $kuSmpUser->assignRole('KEPALA_UNIT');
    Auth::login($kuSmpUser);

    $page = new ApprovalLpj();
    $page->activeTab = 'Submitted to Finance';

    $table = $page->table(\Filament\Tables\Table::make($page));
    $results = $table->getQuery()->get();

    expect($results)->toHaveCount(1)
        ->and($results->first()->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT);
});

test('KEPALA_UNIT Approved tab only queries DIAPPROVE_EXECUTIVE_DIRECTOR records', function () {
    $kuUser = User::create([
        'name' => 'Kepala Unit SD Approved',
        'email' => 'ku_sd_appr@test.com',
        'id_organization' => 1,
    ]);
    \Illuminate\Support\Facades\DB::table('user_organization')->insert([
        'id_user' => $kuUser->id,
        'id_organization' => 1,
    ]);
    $kuUser->assignRole('KEPALA_UNIT');
    Auth::login($kuUser);

    // Create a final approved LPJ in SD
    Model::withoutEvents(function () {
        $orgSD = Organization::where('nama_organization', 'Unit SD')->first();
        $prokerSD = ProgramKerja::where('id_organization', $orgSD->id)->first();
        $kegiatanSD = TanggalPelaksanaanKegiatan::where('id_program_kerja', $prokerSD->id)->first();
        $freqFinal = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatanSD->id,
            'lpj_submitted_at' => now(),
        ]);
        ApprovalLpjModel::create([
            'id_tgl_frekuensi' => $freqFinal->id,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
        ]);
    });

    $page = new ApprovalLpj();
    $page->activeTab = 'Approved';

    $table = $page->table(\Filament\Tables\Table::make($page));
    $results = $table->getQuery()->get();

    expect($results)->toHaveCount(1)
        ->and($results->first()->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);
});

test('ApprovalLpj table status_approved description only shows catatan when rejected', function () {
    $user = User::create(['name' => 'Admin User Note', 'email' => 'admin_note@test.com']);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);

    $page = new ApprovalLpj();
    $table = $page->table(\Filament\Tables\Table::make($page));
    $columns = $table->getColumns();
    $statusCol = $columns['status_approved'];

    // Mock record approved with old catatan
    $approvedRecord = new ApprovalLpjModel([
        'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        'catatan' => 'Residu catatan lama',
    ]);
    $statusCol->record($approvedRecord);
    expect($statusCol->getDescriptionBelow())->toBeNull();

    // Mock record rejected with catatan
    $rejectedRecord = new ApprovalLpjModel([
        'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
        'catatan' => 'Catatan penolakan aktual',
    ]);
    $statusCol->record($rejectedRecord);
    expect($statusCol->getDescriptionBelow())->toBe('Catatan: Catatan penolakan aktual');
});

test('ApprovalLpj table registers Organization, Quartal, and Bulan select filters', function () {
    $user = User::create(['name' => 'Admin User', 'email' => 'admin@test.com']);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);

    $page = new ApprovalLpj();
    $table = $page->table(\Filament\Tables\Table::make($page));
    $filters = $table->getFilters();

    expect(array_keys($filters))->toContain('id_organization')
        ->and(array_keys($filters))->toContain('quartal_filter')
        ->and(array_keys($filters))->toContain('bulan');

    // OrganizationSelectFilter config
    expect($filters['id_organization']->getLabel())->toBe('Unit / Organisasi')
        ->and($filters['quartal_filter']->getLabel())->toBe('Filter Quartal')
        ->and($filters['bulan']->getLabel())->toBe('Bulan');
});

test('filters query records accurately in ApprovalLpj', function () {
    $user = User::create(['name' => 'Admin User 2', 'email' => 'admin2@test.com']);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);

    Model::withoutEvents(function () use (&$lpjAug, &$lpjDec, &$q1) {
        $tp = TahunPelajaran::first();
        $orgSD = Organization::where('nama_organization', 'Unit SD')->first();
        $orgSMP = Organization::where('nama_organization', 'Unit SMP')->first();

        $prokerSD = ProgramKerja::where('id_organization', $orgSD->id)->first();
        $kegiatanSD = TanggalPelaksanaanKegiatan::where('id_program_kerja', $prokerSD->id)->first();

        // Frequency with August date
        $freqAug = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatanSD->id,
            'tanggal_mulai' => '2026-08-15',
            'tanggal_selesai' => '2026-08-16',
        ]);
        $lpjAug = ApprovalLpjModel::create([
            'id_tgl_frekuensi' => $freqAug->id,
            'status_approved' => StatusApprovalProposal::DIAJUKAN,
        ]);

        // Frequency with December date
        $prokerSMP = ProgramKerja::where('id_organization', $orgSMP->id)->first();
        $kegiatanSMP = TanggalPelaksanaanKegiatan::where('id_program_kerja', $prokerSMP->id)->first();
        $freqDec = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatanSMP->id,
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-11',
        ]);
        $lpjDec = ApprovalLpjModel::create([
            'id_tgl_frekuensi' => $freqDec->id,
            'status_approved' => StatusApprovalProposal::DIAJUKAN,
        ]);

        $q1 = \App\Models\QuartalDate::create([
            'nama_quartal' => 'Q1',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-09-30',
            'status_active' => true,
        ]);
    });

    $page = new ApprovalLpj();
    $table = $page->table(\Filament\Tables\Table::make($page));
    $filters = $table->getFilters();

    // 1. Filter Organization (Unit SD)
    $orgFilter = $filters['id_organization'];
    $orgQuery = $orgFilter->apply(ApprovalLpjModel::query(), ['value' => 1]);
    expect($orgQuery->pluck('id')->toArray())->toContain($lpjAug->id)
        ->and($orgQuery->pluck('id')->toArray())->not->toContain($lpjDec->id);

    // 2. Filter Bulan (August = 8 vs December = 12)
    $bulanFilter = $filters['bulan'];
    $augQuery = $bulanFilter->apply(ApprovalLpjModel::query(), ['value' => 8]);
    expect($augQuery->pluck('id')->toArray())->toContain($lpjAug->id)
        ->and($augQuery->pluck('id')->toArray())->not->toContain($lpjDec->id);

    $decQuery = $bulanFilter->apply(ApprovalLpjModel::query(), ['value' => 12]);
    expect($decQuery->pluck('id')->toArray())->toContain($lpjDec->id)
        ->and($decQuery->pluck('id')->toArray())->not->toContain($lpjAug->id);

    // 3. Filter Quartal (Q1: July - Sept)
    $quartalFilter = $filters['quartal_filter'];
    $quartalQuery = $quartalFilter->apply(ApprovalLpjModel::query(), ['value' => $q1->id]);
    expect($quartalQuery->pluck('id')->toArray())->toContain($lpjAug->id)
        ->and($quartalQuery->pluck('id')->toArray())->not->toContain($lpjDec->id);
});
