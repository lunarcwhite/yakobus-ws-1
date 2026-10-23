<?php

namespace Tests\Feature\Scorecard;

use App\Filament\Widgets\Penjadwalan\PenjadwalanStatsOverview;
use App\Models\Jenjang;
use App\Models\Kelas;
use App\Models\Organization;
use App\Models\PenjadwalanEfektif;
use App\Models\PenjadwalanEfektifKelas;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\PenjadwalanKategori;
use App\Models\PenjadwalanKelas;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Utils\Scorecard\PenjadwalanScorecardDetailHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

beforeEach(function () {
    Model::unguard();
    Cache::flush();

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
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });
    }

    if (!Schema::hasTable('activity_log')) {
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
    }

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('organization_id')->nullable();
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

    if (!Schema::hasTable('organizations')) {
        Schema::create('organizations', function (Blueprint $table) {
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

    if (!Schema::hasTable('jenjang')) {
        Schema::create('jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang')->nullable();
            $table->string('nama_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('jenjangs')) {
        Schema::create('jenjangs', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang')->nullable();
            $table->string('nama_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->string('nama_kelas')->nullable();
            $table->integer('durasi_per_jp')->default(40);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('penjadwalan_efektif')) {
        Schema::create('penjadwalan_efektif', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('id_unit')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('penjadwalan_efektif_kelas')) {
        Schema::create('penjadwalan_efektif_kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_penjadwalan_efektif')->nullable();
            $table->unsignedBigInteger('id_penjadwalan_kelas')->nullable();
            $table->integer('status')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('penjadwalan_kelas')) {
        Schema::create('penjadwalan_kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('jam_pelajaran_efektif_kelas')) {
        Schema::create('jam_pelajaran_efektif_kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_penjadwalan_efektif_kelas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pj_holidays')) {
        Schema::create('pj_holidays', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pj_foundation_days')) {
        Schema::create('pj_foundation_days', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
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

    if (!Schema::hasTable('pj_categories')) {
        Schema::create('pj_categories', function (Blueprint $table) {
            $table->string('id', 50)->primary();
            $table->string('name', 100)->nullable();
            $table->string('color')->nullable();
            $table->integer('priority')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_outcomes')) {
        Schema::create('kategori_outcomes', function (Blueprint $table) {
            $table->id();
            $table->string('id_pj_categories')->nullable();
            $table->string('kategori_outcome')->nullable();
            $table->string('nama_kategori_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->unsignedBigInteger('id_kategori_outcome')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->integer('status_input_project')->default(1);
            $table->integer('status_approval')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('outcome')->nullable();
            $table->string('kode_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('indikator_outcomes')) {
        Schema::create('indikator_outcomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->string('indikator_outcome')->nullable();
            $table->string('aktual')->nullable();
            $table->string('attachment')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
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
            $table->unsignedBigInteger('id_tgl_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->integer('is_active')->default(1);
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

    if (!Schema::hasTable('exclude_project_from_calculate_jps')) {
        Schema::create('exclude_project_from_calculate_jps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->decimal('custom_jp', 8, 2)->default(1);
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
});

it('mounts PenjadwalanStatsOverview widget and renders stats successfully for Super Admin', function () {
    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Admin Penjadwalan', 'email' => 'admin_pj@example.com']);
    $user->assignRole('SUPER_ADMIN');
    $this->actingAs($user);

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $component = Livewire::test(PenjadwalanStatsOverview::class, [
        'tahunPelajaran' => $tp->id,
        'organizationId' => null,
    ]);
    $component->assertSuccessful();
});

it('has viewPenjadwalanDetail action defined on PenjadwalanStatsOverview', function () {
    $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Admin Penjadwalan', 'email' => 'admin_pj2@example.com']);
    $user->assignRole('SUPER_ADMIN');
    $this->actingAs($user);

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);

    $component = Livewire::test(PenjadwalanStatsOverview::class, [
        'tahunPelajaran' => $tp->id,
        'organizationId' => null,
    ]);
    $component->assertActionExists('viewPenjadwalanDetail');
});

it('evaluates weekly schedule status, color, icon and tooltip consistently', function ($overlaps, $activities, $expectedState, $expectedTooltip) {
    Carbon::setTestNow('2026-10-20 08:00:00');
    try {
        $role = Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
        $user = User::create(['name' => 'Admin Weekly', 'email' => 'weekly@example.com']);
        $user->assignRole($role);
        $this->actingAs($user);

        $calendar = Mockery::mock(\App\Utils\Penjadwalan\AcademicCalendar::class);
        $calendar->shouldReceive('getYearRange')->with(17)->andReturn(['2026-07-01', '2027-06-30']);
        $this->app->instance(\App\Utils\Penjadwalan\AcademicCalendar::class, $calendar);
        $calculator = Mockery::mock(\App\Utils\Penjadwalan\JpCalculator::class);
        $calculator->shouldReceive('adaGangguanPembelajaranPerMinggu')->with(17, Mockery::type(Carbon::class), Mockery::type(Carbon::class))->andReturn($overlaps);
        if ($overlaps) {
            $calculator->shouldReceive('getGangguanPembelajaranPerMinggu')->with(17, Mockery::type(Carbon::class), Mockery::type(Carbon::class))->andReturn($activities);
        }
        $this->app->instance(\App\Utils\Penjadwalan\JpCalculator::class, $calculator);

        $widget = new \App\Filament\Widgets\Penjadwalan\JpMingguanTableWidget();
        $table = $widget->table(\Filament\Tables\Table::make($widget));
        $column = $table->getColumn('status_gangguan');
        $record = new Kelas();
        $record->id = 17;
        $column->record($record);
        $state = $column->getState();
        expect($state)->toBe($expectedState)
            ->and($column->getColor($state))->toBe($overlaps ? 'danger' : 'success')
            ->and($column->getIcon($state))->toBe($overlaps ? 'heroicon-m-x-circle' : 'heroicon-m-check-badge')
            ->and($column->getTooltip($state))->toContain($expectedTooltip);
    } finally {
        Carbon::setTestNow();
    }
})->with([
    'clear' => [false, [], 'Aman', 'Tidak ada irisan jadwal'],
    'named overlap' => [true, ['Retret'], 'Jadwal Beririsan', 'Retret'],
    'overlap explanation' => [true, [], 'Jadwal Beririsan', 'Ada irisan jadwal antara'],
]);

it('isolates multi-tenant data in PenjadwalanScorecardDetailHelper for unit restricted roles', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org1 = Organization::create(['nama_organization' => 'Unit SD']);
    $org2 = Organization::create(['nama_organization' => 'Unit SMP']);
    $jenjang = Jenjang::create(['jenjang' => 'SD', 'nama_jenjang' => 'SD']);

    $role = Role::create(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Kepala Unit SD', 'email' => 'ku_sd_pj@example.com']);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($org1->id);
    $this->actingAs($user);

    Kelas::create([
        'id_organization' => $org1->id,
        'id_jenjang'      => $jenjang->id,
        'nama_kelas'      => 'Kelas 1 SD',
        'durasi_per_jp'   => 35,
    ]);

    Kelas::create([
        'id_organization' => $org2->id,
        'id_jenjang'      => $jenjang->id,
        'nama_kelas'      => 'Kelas 7 SMP',
        'durasi_per_jp'   => 40,
    ]);

    $data = PenjadwalanScorecardDetailHelper::getDetailData('jp_supply');

    // Kepala Unit SD should only see their own class (Kelas 1 SD)
    expect($data['class_breakdown'])->toHaveCount(1);
    expect($data['class_breakdown'][0]['nama_kelas'])->toBe('Kelas 1 SD');
    expect($data['class_breakdown'][0]['unit'])->toBe('Unit SD');
    $html = view('filament.widgets.penjadwalan.penjadwalan-scorecard-detail-modal', ['data' => $data])->render();
    expect($html)->toContain('Kelas 1 SD', 'table-readable-text')->not->toContain('Kelas 7 SMP');
});
