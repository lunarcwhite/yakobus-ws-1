<?php

use App\Enums\StatusApproval;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\User;
use App\Services\Notification\NotificationHubService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Cache::flush();
    \Illuminate\Database\Eloquent\Model::unguard();

    if (! Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->string('nama_kelas')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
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
            $table->unique(['id_user', 'id_organization']);
        });
    }

    if (! Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (! Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja');
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('status_approval')->nullable();
            $table->string('status_input_project')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->integer('is_active')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_approved')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamp('pelaksanaan_submitted_at')->nullable();
            $table->timestamp('lpj_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC_EVENT', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
});

test('it returns zero counts for unauthenticated guest', function () {
    $service = new NotificationHubService();
    $counts = $service->getCounts(null);

    expect($counts)->toBe([
        'total' => 0,
        'approval' => 0,
        'review' => 0,
        'revision' => 0,
        'reminder' => 0,
    ]);

    $items = $service->getItems(null);
    expect($items)->toBeEmpty();
});

test('it aggregates approval items for kepala unit correctly', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);

    $user = User::factory()->create();
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($org->id);

    // Buat program kerja diajukan di unit yang sama
    ProgramKerja::create([
        'nama_program_kerja' => 'RKT Robotika SMA',
        'id_organization' => $org->id,
        'status_approval' => StatusApproval::DIAJUKAN,
    ]);

    $service = new NotificationHubService();
    $counts = $service->getCounts($user);

    expect($counts['approval'])->toBeGreaterThanOrEqual(1);
    expect($counts['total'])->toBeGreaterThanOrEqual(1);

    $items = $service->getItems($user, 'approval');
    expect($items)->not->toBeEmpty();
    expect($items->first()['title'])->toBe('RKT Robotika SMA');
});

test('it categorizes rejected program kerja into revision category', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMP']);

    $user = User::factory()->create();
    $user->assignRole('PIC');
    $user->organizations()->attach($org->id);

    ProgramKerja::create([
        'nama_program_kerja' => 'Pentas Seni Ditolak',
        'id_organization' => $org->id,
        'status_approval' => StatusApproval::DIREJECT_KEPALA_UNIT,
    ]);

    $service = new NotificationHubService();
    $items = $service->getItems($user, 'revision');

    expect($items)->not->toBeEmpty();
    expect($items->first()['category'])->toBe('revision');
    expect($items->first()['title'])->toBe('Pentas Seni Ditolak');
});

test('it fetches lpj deadline reminders for pic without sql errors', function () {
    $org = Organization::create(['nama_organization' => 'Unit SD']);

    $user = User::factory()->create();
    $user->assignRole('PIC');
    $user->organizations()->attach($org->id);

    $emp = \App\Models\Employee::create([
        'nama' => 'Budi Guru',
        'user_id' => $user->id,
    ]);

    \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_selesai' => now()->subDays(5)->toDateString(),
        'pelaksanaan_submitted_at' => now()->subDays(6),
        'lpj_submitted_at' => null,
        'id_employee' => $emp->id,
    ]);

    $service = new NotificationHubService();
    $reminders = $service->getReminderItems($user);

    expect($reminders)->toBeCollection();
    expect($reminders->count())->toBeGreaterThanOrEqual(1);
    expect($reminders->first()['category'])->toBe('reminder');
});

test('it fetches rejected lpj items for assigned pic event including rejection notes across all stages', function () {
    \Illuminate\Database\Eloquent\Model::withoutEvents(function () use (&$user) {
        $org = Organization::create(['nama_organization' => 'Unit SMA']);

        $user = User::factory()->create();
        $user->assignRole('PIC_EVENT');
        $user->organizations()->attach($org->id);

        $emp = \App\Models\Employee::create([
            'nama' => 'Siti Guru',
            'user_id' => $user->id,
        ]);

        $pk = ProgramKerja::create([
            'nama_program_kerja' => 'Proker SMA',
            'id_organization' => $org->id,
        ]);

        $kegiatan = \App\Models\TanggalPelaksanaanKegiatan::create([
            'nama_kegiatan' => 'Lomba Debat Bahasa Inggris',
            'id_program_kerja' => $pk->id,
            'id_employee' => $emp->id,
        ]);

        $freq = \App\Models\TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'nama_sub_kegiatan' => 'Sesi Final',
            'id_employee' => $emp->id,
            'lpj_submitted_at' => now()->subDays(2),
        ]);

        \App\Models\ApprovalLpj::create([
            'id_tgl_frekuensi' => $freq->id,
            'status_approved' => \App\Enums\StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
            'catatan' => 'Mohon lengkapi kwitansi konsumsi dan foto dokumentasi kegiatan.',
        ]);
    });

    $service = new NotificationHubService();
    $items = $service->getRevisionItems($user);

    expect($items)->not->toBeEmpty();
    $rejectedLpj = $items->firstWhere('type_label', 'LPJ Ditolak');
    expect($rejectedLpj)->not->toBeNull();
    expect($rejectedLpj['title'])->toContain('Lomba Debat Bahasa Inggris');
    expect($rejectedLpj['title'])->toContain('Sesi Final');
    expect($rejectedLpj['subtitle'])->toContain('Catatan: Mohon lengkapi kwitansi');
    expect($rejectedLpj['status_color'])->toBe('danger');
    expect($rejectedLpj['url'])->toContain('/lpj');
});

test('it does not show rejected lpj items to a pic who is not assigned to the event', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);

    $otherUser = User::factory()->create();
    $otherUser->assignRole('PIC');
    $otherUser->organizations()->attach($org->id);

    \App\Models\Employee::create([
        'nama' => 'Rudi Guru Lain',
        'user_id' => $otherUser->id,
    ]);

    $service = new NotificationHubService();
    $items = $service->getRevisionItems($otherUser);

    $rejectedLpj = $items->firstWhere('type_label', 'LPJ Ditolak');
    expect($rejectedLpj)->toBeNull();
});

test('it surfaces program kerja diajukan_ke_plh to plh and super_admin', function () {
    $org = Organization::create(['nama_organization' => 'Unit GA1']);

    $plh = User::factory()->create();
    $plh->assignRole('PLH');
    $plh->organizations()->attach($org->id);

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('SUPER_ADMIN');
    $superAdmin->organizations()->attach($org->id);

    ProgramKerja::create([
        'nama_program_kerja' => 'RKT Fast Track GA1',
        'id_organization' => $org->id,
        'status_approval' => StatusApproval::DIAJUKAN_KE_PLH,
    ]);

    $service = new NotificationHubService();

    $plhItems = $service->getApprovalItems($plh);
    $plhProker = $plhItems->firstWhere('title', 'RKT Fast Track GA1');
    expect($plhProker)->not->toBeNull();
    expect($plhProker['category'])->toBe('approval');
    expect($plhProker['id'])->toContain('proker-diajukan-');

    $saItems = $service->getApprovalItems($superAdmin);
    expect($saItems->firstWhere('title', 'RKT Fast Track GA1'))->not->toBeNull();
});

test('it surfaces submitted honor non ekskur (rincian_honor) to kepala_unit in notification center', function () {
    if (! Schema::hasTable('rincian_honor')) {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->string('bulan')->nullable();
            $table->string('kegiatan')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->date('tanggal')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->decimal('jumlah_honor', 18, 2)->nullable();
            $table->text('keterangan')->nullable();
            $table->string('bukti')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->string('honorable_type')->nullable();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->integer('status_approval')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_ku_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->decimal('total_amount', 18, 2)->nullable();
            $table->string('kegiatan')->nullable();
            $table->string('source')->nullable();
            $table->string('nama_employee')->nullable();
            $table->timestamps();
        });
    }

    $orgA = Organization::create(['nama_organization' => 'Unit SD']);
    $orgB = Organization::create(['nama_organization' => 'Unit SMP']);

    $kepalaUnitA = User::factory()->create();
    $kepalaUnitA->assignRole('KEPALA_UNIT');
    $kepalaUnitA->organizations()->attach($orgA->id);

    $kepalaUnitB = User::factory()->create();
    $kepalaUnitB->assignRole('KEPALA_UNIT');
    $kepalaUnitB->organizations()->attach($orgB->id);

    $employee = \App\Models\Employee::create(['nama' => 'Pelatih Basket']);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Program Basket SD',
        'id_organization' => $orgA->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = \App\Models\TanggalPelaksanaanKegiatan::withoutEvents(fn () => \App\Models\TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Turnamen Basket SD',
        'id_program_kerja' => $proker->id,
        'is_active' => \App\Enums\StatusActiveEvent::ACTIVE->value,
    ]));

    $honor = \App\Models\HonorNonEkskur::withoutEvents(fn () => \App\Models\HonorNonEkskur::create([
        'bulan' => '12',
        'kegiatan' => 'Melatih Basket',
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_employee' => $employee->id,
        'nama_employee' => 'PELATIH BASKET',
        'jumlah_honor' => 250000,
    ]));

    \App\Models\PengajuanHonor::withoutEvents(fn () => \App\Models\PengajuanHonor::create([
        'honorable_type' => \App\Models\HonorNonEkskur::class,
        'honorable_id' => $honor->id,
        'id_organization' => $orgA->id,
        'status_approval' => \App\Enums\StatusApprovalProposal::DIAJUKAN,
        'submitted_at' => now(),
        'total_amount' => 250000,
        'kegiatan' => 'Melatih Basket',
        'source' => 'Non-Ekskur',
        'nama_employee' => 'PELATIH BASKET',
    ]));

    $service = new NotificationHubService();

    $this->actingAs($kepalaUnitA);
    $itemsA = $service->getItems($kepalaUnitA, 'approval');
    $honorItem = $itemsA->firstWhere('id', "honor-unit-{$honor->id}");

    expect($honorItem)->not->toBeNull()
        ->and($honorItem['type_label'])->toBe('Honor Bina Prestasi')
        ->and($honorItem['title'])->toBe('Turnamen Basket SD')
        ->and($honorItem['url'])->toBe(url('/admin/approval-honor-kepala-unit'))
        ->and($honorItem['banner_roles'])->toBe(['KEPALA_UNIT'])
        ->and($service->getCounts($kepalaUnitA)['approval'])->toBeGreaterThanOrEqual(1);

    $this->actingAs($kepalaUnitB);
    $itemsB = $service->getItems($kepalaUnitB, 'approval');
    expect($itemsB->firstWhere('id', "honor-unit-{$honor->id}"))->toBeNull();
});

test('it surfaces rejected honor non ekskur (rincian_honor) to assigned pic_event in revision items', function () {
    if (! Schema::hasTable('rincian_honor')) {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->string('bulan')->nullable();
            $table->string('kegiatan')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->date('tanggal')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->decimal('jumlah_honor', 18, 2)->nullable();
            $table->text('keterangan')->nullable();
            $table->string('bukti')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->string('honorable_type')->nullable();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->integer('status_approval')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_ku_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->decimal('total_amount', 18, 2)->nullable();
            $table->string('kegiatan')->nullable();
            $table->string('source')->nullable();
            $table->string('nama_employee')->nullable();
            $table->timestamps();
        });
    }

    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $picUser = User::factory()->create();
    $picUser->assignRole('PIC_EVENT');
    $picUser->organizations()->attach($org->id);

    $picEmployee = \App\Models\Employee::create([
        'nama' => 'PIC Event SMA',
        'user_id' => $picUser->id,
    ]);

    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Program Seni SMA',
        'id_organization' => $org->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = \App\Models\TanggalPelaksanaanKegiatan::withoutEvents(fn () => \App\Models\TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Pentas Seni SMA',
        'id_program_kerja' => $proker->id,
        'id_employee' => $picEmployee->id,
        'is_active' => \App\Enums\StatusActiveEvent::ACTIVE->value,
    ]));

    $honor = \App\Models\HonorNonEkskur::withoutEvents(fn () => \App\Models\HonorNonEkskur::create([
        'bulan' => '12',
        'kegiatan' => 'Juri Seni',
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_employee' => $picEmployee->id,
        'nama_employee' => 'JURI SENI',
        'jumlah_honor' => 300000,
    ]));

    \App\Models\PengajuanHonor::withoutEvents(fn () => \App\Models\PengajuanHonor::create([
        'honorable_type' => \App\Models\HonorNonEkskur::class,
        'honorable_id' => $honor->id,
        'id_organization' => $org->id,
        'status_approval' => \App\Enums\StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
        'rejected_at' => now(),
        'total_amount' => 300000,
        'kegiatan' => 'Juri Seni',
        'source' => 'Non-Ekskur',
        'nama_employee' => 'JURI SENI',
    ]));

    $service = new NotificationHubService();
    $revisionItems = $service->getRevisionItems($picUser);

    expect($revisionItems->firstWhere('id', "honor-ditolak-{$honor->id}"))->not->toBeNull();
});

test('plh active only receives approval items and queue-related review replies', function () {
    if (! Schema::hasTable('review_notes')) {
        Schema::create('review_notes', function (Blueprint $table) {
            $table->id();
            $table->string('notable_type');
            $table->unsignedBigInteger('notable_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('section')->nullable();
            $table->string('type')->default('general_note');
            $table->string('status')->default('open');
            $table->boolean('is_unread')->default(true);
            $table->text('note');
            $table->text('attachments')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->integer('status_approved')->nullable();
            $table->timestamps();
        });
    }

    $org = Organization::create(['nama_organization' => 'Unit GA']);

    $plh = User::factory()->create();
    $plh->assignRole('PLH');
    $plh->organizations()->attach($org->id);

    $pic = User::factory()->create();
    $pic->assignRole('PIC');
    $pic->organizations()->attach($org->id);

    $emp = \App\Models\Employee::create(['nama' => 'PIC GA', 'user_id' => $pic->id]);

    // Proker antrean Kepala Unit tidak boleh terlihat PLH; antrean PLH terlihat.
    ProgramKerja::create(['nama_program_kerja' => 'RKT Antrean KU', 'id_organization' => $org->id, 'status_approval' => StatusApproval::DIAJUKAN]);
    ProgramKerja::create(['nama_program_kerja' => 'RKT Antrean ED', 'id_organization' => $org->id, 'status_approval' => StatusApproval::DIAJUKAN_KE_PLH]);

    $pk = ProgramKerja::create(['nama_program_kerja' => 'Proker Kegiatan GA', 'id_organization' => $org->id, 'status_approval' => StatusApproval::DIAPPROVE_PLH]);
    $kegiatan = \App\Models\TanggalPelaksanaanKegiatan::withoutEvents(fn () => \App\Models\TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Kegiatan GA',
        'id_program_kerja' => $pk->id,
        'id_employee' => $emp->id,
        'is_active' => \App\Enums\StatusActiveEvent::ACTIVE->value,
    ]));

    // Proposal tereskalasi ke ED masuk kategori approval, bukan reminder.
    $proposal = \App\Models\ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'status_approved' => \App\Enums\StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
    ]);

    $makeLpj = function (string $nama, $status) use ($kegiatan, $emp) {
        $freqLpj = \App\Models\TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_employee' => $emp->id,
            'nama_sub_kegiatan' => $nama,
        ]);

        return \App\Models\ApprovalLpj::create(['id_tgl_frekuensi' => $freqLpj->id, 'status_approved' => $status]);
    };

    $lpjEd = $makeLpj('LPJ Tahap ED', \App\Enums\StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR);
    $lpjKu = $makeLpj('LPJ Tahap KU', \App\Enums\StatusApprovalProposal::DIAJUKAN);

    $makeReply = function ($lpj) use ($plh, $pic) {
        $parent = \App\Models\ReviewNote::create([
            'notable_type' => \App\Models\ApprovalLpj::class,
            'notable_id' => $lpj->id,
            'user_id' => $plh->id,
            'note' => 'Catatan PLH',
            'is_unread' => false,
        ]);

        return \App\Models\ReviewNote::create([
            'notable_type' => \App\Models\ApprovalLpj::class,
            'notable_id' => $lpj->id,
            'parent_id' => $parent->id,
            'user_id' => $pic->id,
            'note' => 'Balasan PIC',
            'is_unread' => true,
        ]);
    };

    $replyEd = $makeReply($lpjEd);
    $makeReply($lpjKu);

    session(['active_role' => 'PLH']);
    $this->actingAs($plh);
    Cache::flush();

    $service = new NotificationHubService();
    $items = $service->getItems($plh);

    expect($items->pluck('category')->unique()->all())->not->toContain('revision', 'reminder')
        ->and($items->firstWhere('title', 'RKT Antrean KU'))->toBeNull()
        ->and($items->firstWhere('title', 'RKT Antrean ED'))->not->toBeNull()
        ->and($items->firstWhere('id', "prop-escalated-{$proposal->id}"))->not->toBeNull()
        ->and($items->firstWhere('id', "review-note-reply-{$replyEd->id}"))->not->toBeNull()
        ->and($service->getCounts($plh)['revision'])->toBe(0)
        ->and($service->getCounts($plh)['reminder'])->toBe(0)
        ->and($service->getReminderItems($plh)->firstWhere('id', "prop-escalated-{$proposal->id}"))->toBeNull();

    // Balasan pada LPJ tahap Kepala Unit memang ada di sumber review, tapi tersembunyi untuk PLH.
    expect($service->getReviewItems($plh)->where('category', 'review')->count())->toBeGreaterThanOrEqual(2);
});

test('keuangan active hides database notifications and off-stage review replies', function () {
    if (! Schema::hasTable('review_notes')) {
        Schema::create('review_notes', function (Blueprint $table) {
            $table->id();
            $table->string('notable_type');
            $table->unsignedBigInteger('notable_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('section')->nullable();
            $table->string('type')->default('general_note');
            $table->string('status')->default('open');
            $table->boolean('is_unread')->default(true);
            $table->text('note');
            $table->text('attachments')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('notifications')) {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    $org = Organization::create(['nama_organization' => 'Unit Keuangan']);

    $finance = User::factory()->create();
    $finance->assignRole('KEUANGAN');
    $finance->organizations()->attach($org->id);

    $pic = User::factory()->create();
    $pic->assignRole('PIC');
    $pic->organizations()->attach($org->id);

    $emp = \App\Models\Employee::create(['nama' => 'PIC Keuangan', 'user_id' => $pic->id]);
    $pk = ProgramKerja::create(['nama_program_kerja' => 'Proker Keuangan', 'id_organization' => $org->id, 'status_approval' => StatusApproval::DIAPPROVE_PLH]);
    $kegiatan = \App\Models\TanggalPelaksanaanKegiatan::withoutEvents(fn () => \App\Models\TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Kegiatan Keuangan',
        'id_program_kerja' => $pk->id,
        'id_employee' => $emp->id,
        'is_active' => \App\Enums\StatusActiveEvent::ACTIVE->value,
    ]));

    $makeLpj = function (string $nama, $status) use ($kegiatan, $emp) {
        $freqLpj = \App\Models\TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'id_employee' => $emp->id,
            'nama_sub_kegiatan' => $nama,
        ]);

        return \App\Models\ApprovalLpj::create(['id_tgl_frekuensi' => $freqLpj->id, 'status_approved' => $status]);
    };

    $makeReply = function ($lpj) use ($finance, $pic) {
        $parent = \App\Models\ReviewNote::create([
            'notable_type' => \App\Models\ApprovalLpj::class,
            'notable_id' => $lpj->id,
            'user_id' => $finance->id,
            'note' => 'Catatan Finance',
            'is_unread' => false,
        ]);

        return \App\Models\ReviewNote::create([
            'notable_type' => \App\Models\ApprovalLpj::class,
            'notable_id' => $lpj->id,
            'parent_id' => $parent->id,
            'user_id' => $pic->id,
            'note' => 'Balasan PIC',
            'is_unread' => true,
        ]);
    };

    $replyFinance = $makeReply($makeLpj('LPJ Tahap Finance', \App\Enums\StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT));
    $makeReply($makeLpj('LPJ Tahap KU', \App\Enums\StatusApprovalProposal::DIAJUKAN));

    \Filament\Notifications\Notification::make()
        ->title('Sinkronisasi Honor Selesai')
        ->body('Ekskur: 5 pertemuan')
        ->success()
        ->sendToDatabase($finance);

    \Filament\Notifications\Notification::make()
        ->title('Sinkronisasi Honor Selesai')
        ->body('Ekskur: 5 pertemuan')
        ->success()
        ->sendToDatabase($pic);

    session(['active_role' => 'KEUANGAN']);
    $this->actingAs($finance);
    Cache::flush();

    $service = new NotificationHubService();
    $items = $service->getItems($finance);

    expect($items->pluck('category')->unique()->all())->not->toContain('revision', 'reminder')
        ->and($items->first(fn ($i) => str_starts_with((string) $i['id'], 'db-notif-')))->toBeNull()
        ->and($items->firstWhere('id', "review-note-reply-{$replyFinance->id}"))->not->toBeNull()
        ->and($service->getCounts($finance)['reminder'])->toBe(0);

    // Kontrol: PIC tanpa konteks KEUANGAN tetap menerima notifikasi database.
    expect($service->getItems($pic)->first(fn ($i) => str_starts_with((string) $i['id'], 'db-notif-')))->not->toBeNull();
});

test('approval-only gate is off in all-roles mode but on for single-role plh without session', function () {
    $org = Organization::create(['nama_organization' => 'Unit Semua Peran']);

    $multi = User::factory()->create();
    $multi->assignRole(['PLH', 'PIC']);
    $multi->organizations()->attach($org->id);

    $singlePlh = User::factory()->create();
    $singlePlh->assignRole('PLH');
    $singlePlh->organizations()->attach($org->id);

    ProgramKerja::create(['nama_program_kerja' => 'Proker Ditolak Semua', 'id_organization' => $org->id, 'status_approval' => StatusApproval::DIREJECT_KEPALA_UNIT]);
    ProgramKerja::create(['nama_program_kerja' => 'RKT ED Tanpa Sesi', 'id_organization' => $org->id, 'status_approval' => StatusApproval::DIAJUKAN_KE_PLH]);

    $service = new NotificationHubService();

    $multiItems = $service->getItems($multi);
    expect($multiItems->firstWhere('title', 'Proker Ditolak Semua'))->not->toBeNull()
        ->and($multiItems->firstWhere('title', 'Proker Ditolak Semua')['category'])->toBe('revision');

    Cache::flush();
    $singleCounts = $service->getCounts($singlePlh);
    expect($singleCounts['revision'])->toBe(0)
        ->and($singleCounts['reminder'])->toBe(0)
        ->and($service->getItems($singlePlh)->firstWhere('title', 'RKT ED Tanpa Sesi'))->not->toBeNull();
});

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanNotificationSchema.php');
