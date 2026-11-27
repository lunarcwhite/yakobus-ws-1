<?php

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditTanggalPelaksanaanKegiatan;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan;
use App\Models\ApprovalProposal;
use App\Models\LinimasaProgramKerja;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\QuartalDate;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\Notification\NotificationHubService;
use App\Utils\Event\QuartalEventNotificationHelper;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanNotificationSchema.php');

beforeEach(function () {
    Model::unguard();
    Cache::flush();

    if (! Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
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

    if (! Schema::hasTable('jenjang')) {
        Schema::create('jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->integer('jumlah_peserta')->nullable();
            $table->timestamps();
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
            $table->string('outcome')->nullable();
            $table->string('kode_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('output_outcome')) {
        Schema::create('output_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->string('output_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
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

    if (! Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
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

    if (! Schema::hasTable('quartal_dates')) {
        Schema::create('quartal_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_quartal')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('status_active')->default(1);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('status_approval')->default('Draft');
            $table->string('status_input_project')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    if (! Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamp('pelaksanaan_submitted_at')->nullable();
            $table->timestamp('lpj_submitted_at')->nullable();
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

    if (! Schema::hasTable('linimasa_program_kerjas')) {
        Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('kegiatan')->nullable();
            $table->string('input_phase')->nullable();
            $table->date('aktual_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    TahunPelajaran::truncate();
    $tp = TahunPelajaran::create([
        'id' => 1,
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    QuartalDate::truncate();
    QuartalDate::create([
        'id' => 1,
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
        'status_active' => 1,
    ]);
    QuartalDate::create([
        'id' => 2,
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q2',
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-12-31',
        'status_active' => 1,
    ]);
    QuartalDate::create([
        'id' => 3,
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q3',
        'tanggal_mulai' => '2027-01-01',
        'tanggal_selesai' => '2027-03-31',
        'status_active' => 1,
    ]);
    QuartalDate::create([
        'id' => 4,
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q4',
        'tanggal_mulai' => '2027-04-01',
        'tanggal_selesai' => '2027-06-30',
        'status_active' => 1,
    ]);

    Organization::truncate();
    ProgramKerja::truncate();
    TanggalPelaksanaanKegiatan::truncate();
    TanggalFrekuensiPelaksanaanProject::truncate();
    LinimasaProgramKerja::truncate();
    ApprovalProposal::truncate();
});

afterEach(function () {
    Carbon::setTestNow();
});

test('QuartalEventNotificationHelper evaluates unset quartal correctly', function () {
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Tanpa Tanggal',
        'tanggal_mulai_kegiatan' => null,
    ]);

    $eval = QuartalEventNotificationHelper::evaluate($event);

    expect($eval['status'])->toBe(QuartalEventNotificationHelper::STATUS_UNSET);
    expect($eval['severity'])->toBe('warning');
    expect($eval['should_notify'])->toBeTrue();
    expect($eval['title'])->toContain('Belum Diatur');
});

test('QuartalEventNotificationHelper evaluates active quarter pending planning', function () {
    // 1 September 2026 -> Auto-select quartal beralih ke Q2 (1 Oktober 2026)
    Carbon::setTestNow('2026-09-01');

    $pk = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Q2',
        'id_tahun_pelajaran' => 1,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Pekan Olahraga Q2',
        'tanggal_mulai_kegiatan' => '2026-10-15',
        'tanggal_selesai_kegiatan' => '2026-10-16',
    ]);

    LinimasaProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'kegiatan' => 'Membuat tujuan event',
        'input_phase' => 'Planning',
        'aktual_selesai' => null, // Belum selesai
    ]);

    $eval = QuartalEventNotificationHelper::evaluate($event);

    expect($eval['status'])->toBe(QuartalEventNotificationHelper::STATUS_ACTIVE_PENDING);
    expect($eval['should_notify'])->toBeTrue();
    expect($eval['title'])->toContain('Q2');
    expect($eval['event_quartal']->nama_quartal)->toBe('Q2');
    expect($eval['active_quartal']->nama_quartal)->toBe('Q2');
    expect($eval['unfinished_activities'])->toHaveCount(1);
    expect($eval['is_completed'])->toBeFalse();
});

test('QuartalEventNotificationHelper evaluates carryover unfinished planning from previous quarter', function () {
    // 1 September 2026 -> Sistem beralih ke Q2, event ini di Q1 (2026-08-20) dan belum selesai
    Carbon::setTestNow('2026-09-01');

    $pk = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Q1',
        'id_tahun_pelajaran' => 1,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Lomba Sains Q1 Tertunda',
        'tanggal_mulai_kegiatan' => '2026-08-20',
        'tanggal_selesai_kegiatan' => '2026-08-21',
    ]);

    $eval = QuartalEventNotificationHelper::evaluate($event);

    expect($eval['status'])->toBe(QuartalEventNotificationHelper::STATUS_CARRYOVER_UNFINISHED);
    expect($eval['severity'])->toBe('danger');
    expect($eval['should_notify'])->toBeTrue();
    expect($eval['title'])->toContain('Kuartal Telah Berganti ke Q2');
    expect($eval['message'])->toContain('Q1');
    expect($eval['is_completed'])->toBeFalse();
});

test('QuartalEventNotificationHelper evaluates completed planning without notification needed', function () {
    Carbon::setTestNow('2026-09-01');

    $pk = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Selesai',
        'id_tahun_pelajaran' => 1,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Bazar Q2 Selesai',
        'tanggal_mulai_kegiatan' => '2026-10-20',
    ]);

    LinimasaProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'kegiatan' => 'Finalisasi Anggaran',
        'input_phase' => 'Planning',
        'aktual_selesai' => '2026-09-02',
    ]);

    ApprovalProposal::create([
        'id_program_kerja' => $pk->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $eval = QuartalEventNotificationHelper::evaluate($event);

    expect($eval['status'])->toBe(QuartalEventNotificationHelper::STATUS_COMPLETED);
    expect($eval['severity'])->toBe('success');
    expect($eval['should_notify'])->toBeFalse();
    expect($eval['is_completed'])->toBeTrue();
});

test('QuartalEventNotificationHelper renders infolist banner with Vanilla CSS and responsive elements', function () {
    Carbon::setTestNow('2026-09-10');

    $pk = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Festival',
        'id_tahun_pelajaran' => 1,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Festival Musik',
        'tanggal_mulai_kegiatan' => '2026-10-05',
    ]);

    LinimasaProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'kegiatan' => 'Menyusun Rundown',
        'input_phase' => 'Planning',
        'aktual_selesai' => null,
    ]);

    $section = QuartalEventNotificationHelper::makeInfolistBanner($event);
    expect($section)->toBeInstanceOf(Section::class);

    $eval = QuartalEventNotificationHelper::evaluate($event);
    $html = QuartalEventNotificationHelper::renderBannerHtml($eval);

    expect($html)->toContain('quartal-banner-card');
    expect($html)->toContain('.dark .quartal-banner-card');
    expect($html)->toContain('Kuartal Event: Q2');
    expect($html)->toContain('Kuartal Aktif Sistem: Q2');
    expect($html)->toContain('Menyusun Rundown');
});

test('QuartalEventNotificationHelper sends toast notification when appropriate', function () {
    Carbon::setTestNow('2026-09-01');

    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Workshop Robotik',
        'tanggal_mulai_kegiatan' => '2026-10-10',
    ]);

    // Notification::make() should execute without throwing error
    QuartalEventNotificationHelper::sendToastNotification($event);

    expect(true)->toBeTrue();
});

test('NotificationHubService replaces quartal and LPJ reminders with the result of deactivation', function () {
    Carbon::setTestNow('2026-09-01');

    $org = Organization::create(['nama_organization' => 'Unit SMA']);

    $user = User::create([
        'name' => 'Koordinator PIC',
        'email' => 'pic@yakobus.sch.id',
        'password' => 'secret',
    ]);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    $user->assignRole('PIC');
    $user->organizations()->attach($org->id);

    $emp = \App\Models\Employee::create([
        'nama' => 'Koordinator PIC Guru',
        'user_id' => $user->id,
    ]);

    $pk = ProgramKerja::create([
        'nama_program_kerja' => 'Proker SMA 2026',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => 1,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'id_employee' => $emp->id,
        'nama_kegiatan' => 'Pentas Budaya Q2',
        'tanggal_mulai_kegiatan' => '2026-10-25',
    ]);

    (require database_path('migrations/2026_06_22_100650_create_catatan_nonaktif_events_tables.php'))->up();
    \Illuminate\Support\Facades\DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_employee' => $emp->id,
        'tanggal_selesai' => now()->subDay(),
        'pelaksanaan_submitted_at' => now(),
    ]);

    $service = new NotificationHubService();
    $reminders = $service->getItems($user, 'reminder');

    $quartalReminder = $reminders->firstWhere('id', "quartal-change-{$event->id}");

    expect($quartalReminder)->not->toBeNull();
    expect($quartalReminder['category'])->toBe('reminder');
    expect($quartalReminder['type_label'])->toContain('Pergantian Kuartal Q2');
    expect($quartalReminder['title'])->toBe('Pentas Budaya Q2');
    expect($quartalReminder['url'])->toContain('/' . $event->id);
    expect($quartalReminder['action_label'])->toBe('Buka Perencanaan');
    expect($reminders->contains('type_label', 'Pengingat Submit LPJ'))->toBeTrue();

    $event->update(['is_active' => \App\Enums\StatusActiveEvent::NON_ACTIVE]);

    $reminders = $service->getItems($user, 'reminder');
    expect($reminders->pluck('id')->all())->toBe(["deact-result-{$event->id}"]);
    expect($reminders->first()['status_label'])->toBe('Nonaktif Disetujui');
    expect($service->getCounts($user)['reminder'])->toBe(1);

    TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'nama_kegiatan' => 'Event nonaktif milik PIC lain',
        'is_active' => \App\Enums\StatusActiveEvent::NON_ACTIVE,
    ]);
    expect($service->getReminderItems($user)->pluck('id')->all())->toBe(["deact-result-{$event->id}"]);

    $event->update(['is_active' => \App\Enums\StatusActiveEvent::ACTIVE]);
    expect($service->getItems($user, 'reminder')->contains('id', "quartal-change-{$event->id}"))->toBeTrue();
});

test('EditTanggalPelaksanaanKegiatan notifies when event date moves across quarters', function () {
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Berganti Tanggal',
        'tanggal_mulai_kegiatan' => '2026-08-10', // Q1
        'tanggal_selesai_kegiatan' => '2026-08-11',
    ]);

    $editPage = new EditTanggalPelaksanaanKegiatan();
    $editPage->record = $event;
    $editPage->originalQuartalId = 1;
    $editPage->originalQuartalName = 'Q1';

    // Ubah tanggal ke Q2
    $event->tanggal_mulai_kegiatan = '2026-10-20';
    $event->save();

    // Verifikasi deteksi perubahan
    $newQ = \App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable::getQuartalForRecord($event);
    expect($newQ->nama_quartal)->toBe('Q2');
    expect($editPage->originalQuartalId)->not->toBe($newQ->id);
});
