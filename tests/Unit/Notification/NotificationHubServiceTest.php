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

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanNotificationSchema.php');
