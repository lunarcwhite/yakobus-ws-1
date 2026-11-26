<?php

namespace Tests\Unit\Monitoring;

use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Monitoring\MonitoringOrgFilter;
use App\Utils\Scorecard\MonitoringScorecardDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    foreach (['users', 'roles', 'model_has_roles', 'organization', 'tahun_pelajaran', 'program_kerja', 'outcome', 'indikator_outcome', 'indikator_outcomes', 'tanggal_pelaksanaan_kegiatan', 'tanggal_frekuensi_pelaksanaan_projects', 'bi_weekly_dates', 'linimasa_program_kerja', 'linimasa_event_frekuensis', 'output_kunci_frekuensi_kegiatans', 'rincian_peserta_event_frekuensis', 'peran_panitias', 'panitia_event_frekuensis', 'aktor_panitia_frekuensis'] as $table) {
        if (! Schema::hasTable($table)) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                if ($table !== 'model_has_roles') {
                    $t->id();
                }
                switch ($table) {
                    case 'users':
                        $t->string('name')->nullable();
                        $t->string('email')->nullable();
                        $t->string('password')->nullable();
                        $t->rememberToken();
                        $t->timestamps();
                        break;
                    case 'roles':
                        $t->string('name');
                        $t->string('guard_name')->default('web');
                        $t->timestamps();
                        break;
                    case 'model_has_roles':
                        $t->unsignedBigInteger('role_id');
                        $t->string('model_type');
                        $t->unsignedBigInteger('model_id');
                        $t->primary(['role_id', 'model_id', 'model_type']);
                        break;
                    case 'organization':
                        $t->unsignedBigInteger('id_bidang')->nullable();
                        $t->string('nama_organization')->nullable();
                        $t->timestamps();
                        break;
                    case 'tahun_pelajaran':
                        $t->string('tahun_pelajaran')->nullable();
                        $t->boolean('is_active')->default(true);
                        $t->timestamps();
                        break;
                    case 'program_kerja':
                        $t->unsignedBigInteger('id_organization')->nullable();
                        $t->unsignedBigInteger('id_tahun_pelajaran')->nullable();
                        $t->string('nama_program_kerja')->nullable();
                        $t->string('kode_program_kerja')->nullable();
                        $t->integer('status_approval')->default(1);
                        $t->softDeletes();
                        $t->timestamps();
                        break;
                    case 'outcome':
                        $t->unsignedBigInteger('id_program_kerja')->nullable();
                        $t->string('kode_outcome')->nullable();
                        $t->timestamps();
                        break;
                    case 'indikator_outcome':
                    case 'indikator_outcomes':
                        $t->unsignedBigInteger('id_outcome')->nullable();
                        $t->string('indikator_outcome')->nullable();
                        $t->string('aktual')->nullable();
                        $t->timestamps();
                        break;
                    case 'tanggal_pelaksanaan_kegiatan':
                        $t->unsignedBigInteger('id_program_kerja')->nullable();
                        $t->string('nama_kegiatan')->nullable();
                        $t->integer('frekuensi')->default(0);
                        $t->timestamps();
                        break;
                    case 'tanggal_frekuensi_pelaksanaan_projects':
                        $t->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                        $t->date('tanggal_mulai')->nullable();
                        $t->date('tanggal_selesai')->nullable();
                        $t->timestamps();
                        break;
                    case 'bi_weekly_dates':
                        $t->unsignedBigInteger('id_tgl_event')->nullable();
                        $t->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                        $t->string('hari1')->nullable();
                        $t->string('hari2')->nullable();
                        $t->timestamps();
                        break;
                    case 'linimasa_program_kerja':
                        $t->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                        $t->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                        $t->string('input_phase')->nullable();
                        $t->integer('status')->default(0);
                        $t->timestamps();
                        break;
                    case 'linimasa_event_frekuensis':
                        $t->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                        $t->string('input_phase')->nullable();
                        $t->integer('status')->default(0);
                        $t->timestamps();
                        break;
                    case 'output_kunci_frekuensi_kegiatans':
                        $t->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                        $t->string('output_kunci')->nullable();
                        $t->string('aktual')->nullable();
                        $t->timestamps();
                        break;
                    case 'rincian_peserta_event_frekuensis':
                        $t->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                        $t->string('nama_peserta')->nullable();
                        $t->boolean('kehadiran')->default(false);
                        $t->timestamps();
                        break;
                    case 'peran_panitias':
                        $t->string('peran_panitia')->nullable();
                        $t->timestamps();
                        break;
                    case 'panitia_event_frekuensis':
                        $t->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                        $t->unsignedBigInteger('id_peran_panitia')->nullable();
                        $t->timestamps();
                        break;
                    case 'aktor_panitia_frekuensis':
                        $t->unsignedBigInteger('id_panitia_frekuensi_event')->nullable();
                        $t->unsignedBigInteger('id_employee')->nullable();
                        $t->timestamps();
                        break;
                }
            });
        }
    }

    foreach (['program_kerja', 'tanggal_pelaksanaan_kegiatan', 'tanggal_frekuensi_pelaksanaan_projects', 'organization', 'outcome', 'indikator_outcome', 'indikator_outcomes'] as $table) {
        try {
            \Illuminate\Support\Facades\DB::table($table)->delete();
        } catch (\Throwable $e) {
        }
    }
});

it('normalizes legacy scalar and empty filter values to null (semua unit)', function () {
    expect(MonitoringOrgFilter::normalize(null))->toBeNull()
        ->and(MonitoringOrgFilter::normalize(''))->toBeNull()
        ->and(MonitoringOrgFilter::normalize([]))->toBeNull()
        ->and(MonitoringOrgFilter::normalize('all'))->toBeNull()
        ->and(MonitoringOrgFilter::normalize(['']))->toBeNull()
        ->and(MonitoringOrgFilter::normalize(['all']))->toBeNull();
});

it('normalizes scalar and array unit ids to sorted unique int list', function () {
    expect(MonitoringOrgFilter::normalize('5'))->toBe([5])
        ->and(MonitoringOrgFilter::normalize(5))->toBe([5])
        ->and(MonitoringOrgFilter::normalize(['3', '1', '2']))->toBe([1, 2, 3])
        ->and(MonitoringOrgFilter::normalize([2, 2, 1]))->toBe([1, 2])
        ->and(MonitoringOrgFilter::normalize(['1', '']))->toBe([1])
        ->and(MonitoringOrgFilter::normalize('1,2'))->toBe([1, 2]);
});

it('fails closed on invalid unit filter tokens', function () {
    expect(MonitoringOrgFilter::normalize('abc'))->toBe([])
        ->and(MonitoringOrgFilter::normalize(['abc']))->toBe([])
        ->and(MonitoringOrgFilter::normalize(0))->toBe([])
        ->and(MonitoringOrgFilter::normalize(-3))->toBe([]);
});

it('builds stable cache suffix for scalar and array filters', function () {
    expect(MonitoringOrgFilter::cacheSuffix(null))->toBe('all')
        ->and(MonitoringOrgFilter::cacheSuffix(''))->toBe('all')
        ->and(MonitoringOrgFilter::cacheSuffix([]))->toBe('all')
        ->and(MonitoringOrgFilter::cacheSuffix('7'))->toBe('7')
        ->and(MonitoringOrgFilter::cacheSuffix([2, 1]))->toBe('1-2')
        ->and(MonitoringOrgFilter::cacheSuffix('abc'))->toBe('none');
});

it('filters total_project detail by multiple unit ids with backward compat', function () {
    $role = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = Model::withoutEvents(fn () => User::create(['name' => 'Super Admin', 'email' => 'multi_org@test.com']));
    $user->assignRole($role);
    $this->actingAs($user);

    [$orgA, $orgB] = Model::withoutEvents(fn () => [
        Organization::create(['nama_organization' => 'Unit A Multi']),
        Organization::create(['nama_organization' => 'Unit B Multi']),
    ]);

    Model::withoutEvents(function () use ($orgA, $orgB) {
        ProgramKerja::create(['id_organization' => $orgA->id, 'nama_program_kerja' => 'Proker A', 'kode_program_kerja' => 'M-A']);
        ProgramKerja::create(['id_organization' => $orgB->id, 'nama_program_kerja' => 'Proker B', 'kode_program_kerja' => 'M-B']);
    });

    $all = MonitoringScorecardDetailHelper::getDetailData('total_project', ['id_organization' => []]);
    $onlyA = MonitoringScorecardDetailHelper::getDetailData('total_project', ['id_organization' => [$orgA->id]]);
    $both = MonitoringScorecardDetailHelper::getDetailData('total_project', ['id_organization' => [$orgA->id, $orgB->id]]);
    $legacyScalar = MonitoringScorecardDetailHelper::getDetailData('total_project', ['id_organization' => (string) $orgA->id]);
    $legacyKey = MonitoringScorecardDetailHelper::getDetailData('total_project', ['organization_id' => (string) $orgB->id]);
    $invalid = MonitoringScorecardDetailHelper::getDetailData('total_project', ['id_organization' => ['abc']]);

    expect($all['projects'])->toHaveCount(2)
        ->and($onlyA['projects'])->toHaveCount(1)
        ->and($onlyA['projects'][0]['nama_proker'])->toBe('Proker A')
        ->and($both['projects'])->toHaveCount(2)
        ->and($legacyScalar['projects'])->toHaveCount(1)
        ->and($legacyKey['projects'])->toHaveCount(1)
        ->and($legacyKey['projects'][0]['nama_proker'])->toBe('Proker B')
        ->and($invalid['projects'])->toHaveCount(0);
});

it('filters total_event detail by multiple unit ids', function () {
    $role = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = Model::withoutEvents(fn () => User::create(['name' => 'Super Admin', 'email' => 'multi_event@test.com']));
    $user->assignRole($role);
    $this->actingAs($user);

    [$orgA, $orgB] = Model::withoutEvents(fn () => [
        Organization::create(['nama_organization' => 'Unit A Event']),
        Organization::create(['nama_organization' => 'Unit B Event']),
    ]);

    Model::withoutEvents(function () use ($orgA, $orgB) {
        $pkA = ProgramKerja::create(['id_organization' => $orgA->id, 'nama_program_kerja' => 'Proker A Event']);
        $pkB = ProgramKerja::create(['id_organization' => $orgB->id, 'nama_program_kerja' => 'Proker B Event']);
        $evA = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pkA->id, 'nama_kegiatan' => 'Event A', 'frekuensi' => 0]);
        $evB = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pkB->id, 'nama_kegiatan' => 'Event B', 'frekuensi' => 0]);
        TanggalFrekuensiPelaksanaanProject::create(['id_tanggal_pelaksanaan_kegiatan' => $evA->id]);
        TanggalFrekuensiPelaksanaanProject::create(['id_tanggal_pelaksanaan_kegiatan' => $evB->id]);
    });

    $onlyA = MonitoringScorecardDetailHelper::getDetailData('total_event', ['id_organization' => [$orgA->id]]);
    $both = MonitoringScorecardDetailHelper::getDetailData('total_event', ['id_organization' => [$orgA->id, $orgB->id]]);

    expect($onlyA['events'])->toHaveCount(1)
        ->and($onlyA['events'][0]['nama_kegiatan'])->toBe('Event A')
        ->and($both['events'])->toHaveCount(2);
});
