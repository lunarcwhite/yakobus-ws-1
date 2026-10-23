<?php

namespace Tests\Feature\Scorecard;

use App\Filament\Widgets\Monitoring\KeterlibatanLinimasaTableWidget;
use App\Filament\Widgets\Monitoring\KeterlibatanPanitiaTableWidget;
use App\Models\AktorPanitiaFrekuensi;
use App\Models\Employee;
use App\Models\LinimasaEventFrekuensi;
use App\Models\Organization;
use App\Models\PanitiaEventFrekuensi;
use App\Models\PeranPanitia;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

beforeEach(function () {
    Model::unguard();
    Cache::flush();

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->double('anggaran_event_peserta_didik')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_tampilkan')->default(true);
            $table->boolean('is_tampilkan_di_dashboard')->default(true);
            $table->boolean('is_pendidikan')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('nama')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('jenjang')) {
        Schema::create('jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('peran_panitias')) {
        Schema::create('peran_panitias', function (Blueprint $table) {
            $table->id();
            $table->string('peran_panitia')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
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
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('kode_outcome')->nullable();
            $table->string('outcome')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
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

    if (!Schema::hasTable('bi_weekly_dates')) {
        Schema::create('bi_weekly_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('hari1')->nullable();
            $table->string('hari2')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta')) {
        Schema::create('sasaran_peserta', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->double('total_budget_line')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('status_perencanaan')->nullable();
            $table->string('status_persiapan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('panitia_event_frekuensis')) {
        Schema::create('panitia_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_peran_panitia')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_panitia_frekuensis')) {
        Schema::create('aktor_panitia_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_frekuensi_event')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_darci')->nullable();
            $table->unsignedBigInteger('id_peran')->nullable();
            $table->string('unit_bagian_terkait')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_event_frekuensis')) {
        Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('kegiatan')->nullable();
            $table->string('input_phase')->nullable();
            $table->date('rencana_mulai')->nullable();
            $table->date('rencana_selesai')->nullable();
            $table->date('aktual_selesai')->nullable();
            $table->integer('status')->nullable();
            $table->string('url_file')->nullable();
            $table->timestamps();
        });
    }
});

it('calculates tab counts correctly and switches tabs in KeterlibatanPanitiaTableWidget', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $rolePic = Role::create(['name' => 'PIC', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Budi Guru', 'email' => 'budi@test.com']);
    $user->assignRole($rolePic);

    $empUser = Employee::create([
        'user_id'         => $user->id,
        'nama'            => 'Budi Guru',
        'id_organization' => $org->id,
    ]);

    $empOther = Employee::create([
        'nama'            => 'Siti Guru Lain',
        'id_organization' => $org->id,
    ]);

    $peran = PeranPanitia::create(['peran_panitia' => 'Sie Acara']);

    $pk = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Proker Bersama',
    ]);

    // Event 1: Dimiliki Budi (PIC Event = Budi)
    $eventOwn = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'id_employee'      => $empUser->id,
        'nama_kegiatan'    => 'Event Budi Sendiri',
    ]);
    $freqOwn = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventOwn->id,
        'tanggal_mulai'                   => '2026-10-01',
        'tanggal_selesai'                 => '2026-10-02',
    ]);
    $longTask = 'Mengatur koordinasi peserta, mendampingi pelaksanaan kegiatan lintas unit dan memastikan seluruh dokumen pelaporan tersedia lengkap';
    $panitiaOwn = PanitiaEventFrekuensi::create([
        'tugas' => $longTask,
        'id_tgl_frekuensi' => $freqOwn->id,
        'id_peran_panitia' => $peran->id,
    ]);
    AktorPanitiaFrekuensi::create([
        'id_panitia_frekuensi_event' => $panitiaOwn->id,
        'id_employee'                => $empUser->id,
    ]);

    // Event 2: Dimiliki Siti (PIC Event = Siti), Budi sebagai panitia
    $eventOther = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'id_employee'      => $empOther->id,
        'nama_kegiatan'    => 'Event Siti Rekan',
    ]);
    $freqOther = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventOther->id,
        'tanggal_mulai'                   => '2026-10-10',
        'tanggal_selesai'                 => '2026-10-11',
    ]);
    $panitiaOther = PanitiaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freqOther->id,
        'id_peran_panitia' => $peran->id,
    ]);
    AktorPanitiaFrekuensi::create([
        'id_panitia_frekuensi_event' => $panitiaOther->id,
        'id_employee'                => $empUser->id,
    ]);

    $this->actingAs($user);

    $component = Livewire::test(KeterlibatanPanitiaTableWidget::class);

    // Verifikasi tab counts
    $counts = $component->instance()->getTabCounts();
    expect($counts['all'])->toBe(2)
        ->and($counts['own'])->toBe(1)
        ->and($counts['other'])->toBe(1);

    // Default tab = all (tampil 2)
    $component->assertSee('Event Budi Sendiri')
        ->assertSee('Event Siti Rekan')
        ->assertSee($longTask);

    $projectColumn = 'tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja';
    $columns = $component->get('tableColumns');
    expect(collect($columns)->firstWhere('name', $projectColumn)['isToggled'])->toBeFalse();
    foreach ($columns as &$column) {
        if ($column['name'] === $projectColumn) {
            $column['isToggled'] = true;
        }
    }
    unset($column);
    $component->call('applyTableColumnManager', $columns)
        ->assertSee('Proker Bersama')->assertSee('Event Budi Sendiri')->assertSee('Event Siti Rekan');

    // Switch ke tab 'own'
    $component->set('activeTab', 'own')
        ->assertSee('Event Budi Sendiri')
        ->assertDontSee('Event Siti Rekan');

    // Switch ke tab 'other'
    $component->set('activeTab', 'other')
        ->assertDontSee('Event Budi Sendiri')
        ->assertSee('Event Siti Rekan');
});

it('calculates tab counts correctly and switches tabs in KeterlibatanLinimasaTableWidget', function () {
    $org = Organization::create(['nama_organization' => 'Unit SMA']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);

    $rolePic = Role::create(['name' => 'PIC', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Budi Guru', 'email' => 'budi_lini@test.com']);
    $user->assignRole($rolePic);

    $empUser = Employee::create([
        'user_id'         => $user->id,
        'nama'            => 'Budi Guru',
        'id_organization' => $org->id,
    ]);

    $empOther = Employee::create([
        'nama'            => 'Siti Guru Lain',
        'id_organization' => $org->id,
    ]);

    $pk = ProgramKerja::create([
        'id_organization'     => $org->id,
        'id_tahun_pelajaran'  => $tp->id,
        'nama_program_kerja'  => 'Proker Linimasa',
    ]);

    // Event 1: Dimiliki Budi
    $eventOwn = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'id_employee'      => $empUser->id,
        'nama_kegiatan'    => 'Event Linimasa Sendiri',
    ]);
    $freqOwn = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventOwn->id,
        'tanggal_mulai'                   => '2026-10-01',
        'tanggal_selesai'                 => '2026-10-02',
    ]);
    $longTask = 'Task Linimasa Milik Sendiri dengan rincian koordinasi peserta dan kelengkapan dokumen kegiatan yang wajib terbaca secara utuh';
    LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freqOwn->id,
        'id_employee'      => $empUser->id,
        'kegiatan'         => $longTask,
        'input_phase'      => 'Preparation',
    ]);

    // Event 2: Dimiliki Siti
    $eventOther = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk->id,
        'id_employee'      => $empOther->id,
        'nama_kegiatan'    => 'Event Linimasa Rekan',
    ]);
    $freqOther = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $eventOther->id,
        'tanggal_mulai'                   => '2026-10-10',
        'tanggal_selesai'                 => '2026-10-11',
    ]);
    LinimasaEventFrekuensi::create([
        'id_tgl_frekuensi' => $freqOther->id,
        'id_employee'      => $empUser->id,
        'kegiatan'         => 'Task Linimasa di Event Rekan',
        'input_phase'      => 'Preparation',
    ]);

    $this->actingAs($user);

    $component = Livewire::test(KeterlibatanLinimasaTableWidget::class);

    // Verifikasi tab counts
    $counts = $component->instance()->getTabCounts();
    expect($counts['all'])->toBe(2)
        ->and($counts['own'])->toBe(1)
        ->and($counts['other'])->toBe(1);

    // Switch ke tab 'own'
    $component->set('activeTab', 'own')
        ->assertSee('Event Linimasa Sendiri')
        ->assertSee($longTask)
        ->assertDontSee('Event Linimasa Rekan');

    // Switch ke tab 'other'
    $component->set('activeTab', 'other')
        ->assertDontSee('Event Linimasa Sendiri')
        ->assertSee('Event Linimasa Rekan');
});
