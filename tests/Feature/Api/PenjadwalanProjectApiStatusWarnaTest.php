<?php

namespace Tests\Feature\Api;

use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\StatusWarnaKegiatan;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Database\Seeders\StatusWarnaKegiatanSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PenjadwalanProjectApiStatusWarnaTest extends TestCase
{
    protected User $user;
    protected Organization $org;
    protected TahunPelajaran $tahunPelajaran;
    protected StatusWarnaKegiatan $merah;
    protected StatusWarnaKegiatan $biru;
    protected StatusWarnaKegiatan $kuning;
    protected StatusWarnaKegiatan $abu;

    protected bool $previousUnguarded;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousUnguarded = Model::isUnguarded();
        Model::unguard();
        Cache::flush();

        if (!Schema::hasTable('bidang')) {
            Schema::create('bidang', function (Blueprint $table) {
                $table->id();
                $table->string('nama_bidang')->nullable();
                $table->timestamps();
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

        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name');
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

        if (!Schema::hasTable('users')) {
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

        if (!Schema::hasTable('organization')) {
            Schema::create('organization', function (Blueprint $table) {
                $table->id();
                $table->string('nama_organization')->nullable();
                $table->string('nama_organization_full')->nullable();
                $table->string('kategori')->nullable();
                $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('user_organization')) {
            Schema::create('user_organization', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_user');
                $table->foreignId('id_organization');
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

        if (!Schema::hasTable('program_kerja')) {
            Schema::create('program_kerja', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
                $table->string('kode_program_kerja')->nullable();
                $table->string('nama_program_kerja')->nullable();
                $table->date('tanggal_mulai_rentang_program')->nullable();
                $table->date('tanggal_selesai_rentang_program')->nullable();
                $table->string('status_approval')->nullable();
                $table->string('status_input_project')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('status_warna_kegiatans')) {
            Schema::create('status_warna_kegiatans', function (Blueprint $table) {
                $table->id();
                $table->string('status');
                $table->string('kode_hex', 20)->nullable();
                $table->text('makna')->nullable();
                $table->string('masuk_grid', 50)->nullable();
                $table->string('dihitung_sebagai_hari_terdampak', 50)->nullable();
                $table->text('contoh')->nullable();
                $table->text('cara_baca')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
            Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->unsignedBigInteger('id_status_warna_kegiatan')->nullable();
                $table->string('nama_kegiatan')->nullable();
                $table->date('tanggal_mulai_kegiatan')->nullable();
                $table->date('tanggal_selesai_kegiatan')->nullable();
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->string('frekuensi')->nullable();
                $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
                $table->string('lokasi_kegiatan')->nullable();
                $table->string('nama_sub_kegiatan')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->string('lokasi_kegiatan')->nullable();
                $table->string('status_persiapan')->nullable();
                $table->string('status_perencanaan')->nullable();
                $table->string('nama_sub_kegiatan')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('pelaksanaan_submitted_at')->nullable();
                $table->timestamp('lpj_submitted_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('bukti_kehadiran')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('proker_pengembangan_and_pembinaan_hr')) {
            Schema::create('proker_pengembangan_and_pembinaan_hr', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pj_activities')) {
            Schema::create('pj_activities', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->string('nama')->nullable();
                $table->string('kategori')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                $table->string('frekuensi')->nullable();
                $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pj_frekuensi_events')) {
            Schema::create('pj_frekuensi_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_penjadwalan_aktivitas')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pj_categories')) {
            Schema::create('pj_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('color')->nullable();
                $table->integer('priority')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('siswas')) {
            Schema::create('siswas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
                $table->string('nama_lengkap')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('kelas')) {
            Schema::create('kelas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_jenjang')->nullable();
                $table->string('nama_kelas')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('jenjang')) {
            Schema::create('jenjang', function (Blueprint $table) {
                $table->id();
                $table->string('jenjang')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('satuan_peserta')) {
            Schema::create('satuan_peserta', function (Blueprint $table) {
                $table->id();
                $table->string('satuan_peserta')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('penjadwalan_efektif')) {
            Schema::create('penjadwalan_efektif', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_kelas')->nullable();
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
                $table->time('jam_efektif_mulai_pembelajaran')->nullable();
                $table->time('jam_efektif_selesai_pembelajaran')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('kategori_outcomes')) {
            Schema::create('kategori_outcomes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_pj_categories')->nullable();
                $table->string('kategori')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pj_activity_approvals')) {
            Schema::create('pj_activity_approvals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('activity_id')->nullable();
                $table->unsignedBigInteger('unit_id')->nullable();
                $table->string('status')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('outcome')) {
            Schema::create('outcome', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('indikator_outcome')) {
            Schema::create('indikator_outcome', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_outcome')->nullable();
                $table->decimal('capaian_score', 8, 2)->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
            Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tgl_event')->nullable();
                $table->unsignedBigInteger('id_jenjang')->nullable();
                $table->unsignedBigInteger('id_satuan_peserta')->nullable();
                $table->integer('jumlah_peserta')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('anggaran_program_kerja')) {
            Schema::create('anggaran_program_kerja', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                $table->decimal('total_budget_line', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        // Seed Status Warna
        $this->seed(StatusWarnaKegiatanSeeder::class);
        $this->merah = StatusWarnaKegiatan::where('status', 'like', '%MERAH%')->first();
        $this->biru = StatusWarnaKegiatan::where('status', 'like', '%BIRU%')->first();
        $this->kuning = StatusWarnaKegiatan::where('status', 'like', '%KUNING%')->first();
        $this->abu = StatusWarnaKegiatan::where('status', 'like', '%ABU-ABU%')->first();

        // Create base org & user
        $this->org = Organization::create([
            'nama_organization' => 'SD',
            'nama_organization_full' => 'Sekolah Dasar',
            'kategori' => \App\Enums\KategoriOrganization::Pendidikan->value,
            'is_active' => true,
        ]);

        $this->tahunPelajaran = TahunPelajaran::create([
            'tahun_pelajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $this->user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@yakobus.sch.id',
            'password' => bcrypt('password'),
        ]);

        $this->user->organizations()->attach($this->org->id);
    }

    protected function tearDown(): void
    {
        Model::unguard($this->previousUnguarded);
        parent::tearDown();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('calendarScopeCases')]
    public function test_calendar_scope_follows_role_and_participant_filter(array $roles, ?string $activeRole, bool $filterKelas, bool $byUnit, array $expectedNames, bool $filterUnit = true): void
    {
        foreach ([
            '2025_11_05_085843_create_employees_table.php',
            '2025_12_01_140704_add_user_id_to_employee_table.php',
            '2025_11_06_041803_create_perans_table.php',
            '2025_11_07_080240_create_aktors_table.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        $employeeId = \DB::table('employee')->insertGetId(['nama' => 'PIC Kalender', 'user_id' => $this->user->id]);
        $peranId = \DB::table('peran')->insertGetId(['peran' => 'PIC Project']);
        foreach ($roles as $role) {
            \Spatie\Permission\Models\Role::findOrCreate($role, 'web');
        }
        $this->user->syncRoles($roles);
        session(['active_role' => $activeRole]);
        $foreignOrgId = \DB::table('organization')->insertGetId([
            'nama_organization' => 'CCD',
            'kategori' => \App\Enums\KategoriOrganization::NonPendidikan->value,
        ]);
        $gradeId = \DB::table('jenjang')->insertGetId(['jenjang' => 'SD I']);
        $otherGradeId = \DB::table('jenjang')->insertGetId(['jenjang' => 'SMP VII']);
        $kelasId = \DB::table('kelas')->insertGetId(['nama_kelas' => 'SD I', 'id_jenjang' => $gradeId]);
        $fixtures = [
            ['own-assigned', $this->org->id, $gradeId, true],
            ['own-unassigned', $this->org->id, $gradeId, false],
            ['foreign-assigned', $foreignOrgId, $gradeId, true],
            ['foreign-invited', $foreignOrgId, $gradeId, false],
            ['foreign-other-grade', $foreignOrgId, $otherGradeId, false],
            ['own-other-grade', $this->org->id, $otherGradeId, true],
        ];
        foreach ($fixtures as [$name, $orgId, $participantGrade, $assigned]) {
            $programId = \DB::table('program_kerja')->insertGetId([
                'nama_program_kerja' => $name,
                'id_organization' => $orgId,
                'id_tahun_pelajaran' => $this->tahunPelajaran->id,
            ]);
            $eventId = \DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
                'id_program_kerja' => $programId,
                'id_employee' => $assigned ? $employeeId : null,
                'id_status_warna_kegiatan' => $this->merah->id,
                'nama_kegiatan' => $name,
                'tanggal_mulai_kegiatan' => '2026-09-07',
                'tanggal_selesai_kegiatan' => '2026-09-07',
                'frekuensi' => 0,
                'is_active' => true,
            ]);
            \DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert([
                'id_tanggal_pelaksanaan_kegiatan' => $eventId,
                'tanggal_mulai' => '2026-09-07',
                'tanggal_selesai' => '2026-09-07',
                'is_active' => true,
            ]);
            \DB::table('sasaran_peserta_program_kerja')->insert([
                'id_tgl_event' => $eventId,
                'id_jenjang' => $participantGrade,
                'jumlah_peserta' => 10,
            ]);
            if ($assigned) {
                \DB::table('aktor')->insert([
                    'id_program_kerja' => $programId,
                    'id_employee' => $employeeId,
                    'id_peran' => $peranId,
                ]);
            }
            if ($name === 'foreign-invited') {
                $activityId = \DB::table('pj_activities')->insertGetId(['id_program_kerja' => $programId]);
                \DB::table('pj_activity_approvals')->insert([
                    'activity_id' => $activityId,
                    'unit_id' => $this->org->id,
                    'status' => 'approved',
                ]);
            }
        }
        Model::unguard($this->previousUnguarded);
        $path = $byUnit ? '/api/units/CCD/projects' : '/api/project-activities';
        $parameters = $filterKelas ? ['kelas' => $kelasId] : [];
        if ($filterKelas && $filterUnit) {
            $parameters['id_unit'] = $this->org->id;
        }
        $url = $path . '?' . http_build_query($parameters);
        $cacheVersion = \App\Utils\Cache\CacheStd::getProjectsCacheVersion();
        $scheduleVersion = \App\Utils\Cache\CacheStd::getKelasSchedulesCacheVersion();
        $queryHash = md5(json_encode(array_map('strval', $parameters)));
        $legacyCacheKey = $byUnit
            ? "projects_unit:{$cacheVersion}:{$scheduleVersion}:unit_CCD:user_{$this->user->id}:q_{$queryHash}"
            : "projects_list:{$cacheVersion}:{$scheduleVersion}:user_{$this->user->id}:q_{$queryHash}";
        Cache::put($legacyCacheKey, [['nama' => 'legacy-unauthorized-event']], 60);
        $response = $this->actingAs($this->user)->getJson($url)->assertOk();
        $this->assertEqualsCanonicalizing($expectedNames, collect($response->json('data'))->pluck('nama')->all());
        $cachedResponse = $this->getJson($url)->assertOk();
        $this->assertSame($response->json('data'), $cachedResponse->json('data'));
    }

    public static function calendarScopeCases(): array
    {
        return [
            'unit default ACL' => [['UNIT'], null, false, false, ['own-assigned', 'own-unassigned', 'own-other-grade', 'foreign-invited']],
            'unit grade permits cross-unit participants' => [['UNIT'], null, true, false, ['own-assigned', 'own-unassigned', 'foreign-assigned', 'foreign-invited']],
            'unit named route with grade' => [['UNIT'], null, true, true, ['foreign-assigned', 'foreign-invited']],
            'PIC default excludes invitation' => [['PIC'], null, false, false, ['own-assigned', 'foreign-assigned', 'own-other-grade']],
            'PIC grade narrows assignments' => [['PIC'], null, true, false, ['own-assigned']],
            'PIC grade keeps assigned cross-unit event without owner filter' => [['PIC'], null, true, false, ['own-assigned', 'foreign-assigned'], false],
            'PIC named route cannot bypass unit intersection' => [['PIC'], null, true, true, []],
            'PIC named route keeps assigned foreign event' => [['PIC'], null, true, true, ['foreign-assigned'], false],
            'PIC Event retains personal access' => [['PIC_EVENT'], null, true, false, ['own-assigned']],
            'PIC Event retains existing collaboration access' => [['PIC_EVENT'], null, true, false, ['own-assigned', 'foreign-assigned', 'foreign-invited'], false],
            'combined unit and PIC keeps unit access' => [['UNIT', 'PIC'], null, true, false, ['own-assigned', 'own-unassigned', 'foreign-assigned', 'foreign-invited']],
            'focus PIC keeps personal access' => [['UNIT', 'PIC'], 'PIC', true, false, ['own-assigned']],
            'focus unit keeps participant access' => [['UNIT', 'PIC'], 'UNIT', true, false, ['own-assigned', 'own-unassigned', 'foreign-assigned', 'foreign-invited']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('overlapRangeCases')]
    public function test_calendar_returns_overlapping_occurrences_and_preserves_access_scope(bool $byUnit, array $params, array $expected): void
    {
        Model::unguard($this->previousUnguarded);
        \Spatie\Permission\Models\Role::findOrCreate('UNIT', 'web');
        $this->user->assignRole('UNIT');
        $foreignOrg = \DB::table('organization')->insertGetId(['nama_organization' => 'SMP']);
        $ranges = [
            ['cross-left', '2026-10-28', '2026-11-03', $this->org->id],
            ['cross-right', '2026-11-28', '2026-12-03', $this->org->id],
            ['enclosing', '2026-10-01', '2026-12-31', $this->org->id],
            ['inside', '2026-11-12', '2026-11-15', $this->org->id],
            ['touch-start', '2026-10-30', '2026-11-01', $this->org->id],
            ['touch-end', '2026-11-30', '2026-12-02', $this->org->id],
            ['single-day', '2026-11-01', '2026-11-01', $this->org->id],
            ['before', '2026-10-01', '2026-10-31', $this->org->id],
            ['after', '2026-12-01', '2026-12-03', $this->org->id],
            ['foreign-overlap', '2026-10-28', '2026-11-03', $foreignOrg],
        ];
        foreach ($ranges as [$name, $start, $end, $organization]) {
            $program = \DB::table('program_kerja')->insertGetId([
                'nama_program_kerja' => $name, 'id_organization' => $organization,
                'id_tahun_pelajaran' => $this->tahunPelajaran->id,
            ]);
            $event = \DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
                'nama_kegiatan' => $name, 'id_program_kerja' => $program,
                'id_status_warna_kegiatan' => $this->merah->id,
                'tanggal_mulai_kegiatan' => $start, 'tanggal_selesai_kegiatan' => $end,
                'frekuensi' => 0, 'is_active' => true,
            ]);
            \DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert([
                'id_tanggal_pelaksanaan_kegiatan' => $event, 'tanggal_mulai' => $start,
                'tanggal_selesai' => $end, 'is_active' => true,
            ]);
            if ($name === 'before') {
                // The parent's two separate sessions straddle November; neither session overlaps it.
                \DB::table('tanggal_pelaksanaan_kegiatan')->where('id', $event)->update(['tanggal_selesai_kegiatan' => '2026-12-03']);
                \DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert([
                    'id_tanggal_pelaksanaan_kegiatan' => $event, 'tanggal_mulai' => '2026-12-01',
                    'tanggal_selesai' => '2026-12-03', 'is_active' => true,
                ]);
            }
            if ($name === 'inside') {
                // A partial date must not reach Carbon::parse(null) through a start-only filter.
                \DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert([
                    'id_tanggal_pelaksanaan_kegiatan' => $event, 'tanggal_mulai' => null,
                    'tanggal_selesai' => '2026-11-15', 'is_active' => true,
                ]);
            }
        }
        $path = $byUnit ? '/api/units/SD/projects' : '/api/project-activities';
        $url = $path . '?' . http_build_query($params);
        $cacheVersion = \App\Utils\Cache\CacheStd::getProjectsCacheVersion();
        $scheduleVersion = \App\Utils\Cache\CacheStd::getKelasSchedulesCacheVersion();
        $queryHash = md5(json_encode($params));
        $oldKey = $byUnit
            ? "projects_unit:pic_scope_v2:{$cacheVersion}:{$scheduleVersion}:unit_SD:user_{$this->user->id}:q_{$queryHash}"
            : "projects_list:pic_scope_v2:{$cacheVersion}:{$scheduleVersion}:user_{$this->user->id}:q_{$queryHash}";
        Cache::put($oldKey, [], 60);
        $response = $this->actingAs($this->user)->getJson($url)->assertOk();
        $this->assertEqualsCanonicalizing($expected, collect($response->json('data'))->pluck('nama')->all());
        $crossing = collect($response->json('data'))->firstWhere('nama', 'cross-left');
        $this->assertSame('2026-10-28', $crossing['tanggalMulai']);
        $this->assertSame('2026-11-03', $crossing['tanggalSelesai']);
        $cached = $this->getJson($url)->assertOk();
        $this->assertSame($response->json('data'), $cached->json('data'));
    }

    public static function overlapRangeCases(): array
    {
        $overlapping = ['cross-left', 'cross-right', 'enclosing', 'inside', 'touch-start', 'touch-end', 'single-day'];
        $cases = [];
        foreach ([false, true] as $byUnit) {
            $prefix = $byUnit ? 'unit' : 'list';
            $cases[$prefix . ' bounded'] = [$byUnit, ['start_date' => '2026-11-01', 'end_date' => '2026-11-30'], $overlapping];
            $cases[$prefix . ' start only'] = [$byUnit, ['start_date' => '2026-11-01'], array_merge($overlapping, ['after', 'before'])];
            $cases[$prefix . ' end only'] = [$byUnit, ['end_date' => '2026-11-30'], array_merge($overlapping, ['before'])];
        }
        return $cases;
    }

    public function test_public_and_auth_status_warna_endpoint_returns_data(): void
    {
        $publicRes = $this->getJson('/api/public/status-warna');
        $publicRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Get status warna kegiatan successfully',
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'status',
                        'kode_hex',
                        'makna',
                        'masuk_grid',
                    ],
                ],
            ]);

        $authRes = $this->actingAs($this->user)->getJson('/api/status-warna');
        $authRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Get status warna kegiatan successfully',
            ]);
    }

    public function test_project_activities_returns_status_warna_and_supports_filtering(): void
    {
        // 1. Create proker
        $proker = ProgramKerja::create([
            'id_organization' => $this->org->id,
            'id_tahun_pelajaran' => $this->tahunPelajaran->id,
            'kode_program_kerja' => 'PROKER-01',
            'nama_program_kerja' => 'Program Siswa',
            'tanggal_mulai_rentang_program' => '2026-09-01',
            'tanggal_selesai_rentang_program' => '2026-09-30',
        ]);

        // Event Merah
        $kegiatanMerah = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_status_warna_kegiatan' => $this->merah->id,
            'nama_kegiatan' => 'Misa Jumat Pertama',
            'tanggal_mulai_kegiatan' => '2026-09-04',
            'tanggal_selesai_kegiatan' => '2026-09-04',
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:30:00',
            'is_active' => true,
        ]);
        $frekMerah = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatanMerah->id,
            'tanggal_mulai' => '2026-09-04',
            'tanggal_selesai' => '2026-09-04',
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:30:00',
            'is_active' => true,
        ]);

        // Event Biru
        $kegiatanBiru = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_status_warna_kegiatan' => $this->biru->id,
            'nama_kegiatan' => 'Senam Bersama',
            'tanggal_mulai_kegiatan' => '2026-09-21',
            'tanggal_selesai_kegiatan' => '2026-09-21',
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '09:00:00',
            'is_active' => true,
        ]);
        $frekBiru = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatanBiru->id,
            'tanggal_mulai' => '2026-09-21',
            'tanggal_selesai' => '2026-09-21',
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '09:00:00',
            'is_active' => true,
        ]);

        // Event Abu-abu (False Conflict)
        $kegiatanAbu = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_status_warna_kegiatan' => $this->abu->id,
            'nama_kegiatan' => 'Pendampingan Individual',
            'tanggal_mulai_kegiatan' => '2026-09-10',
            'tanggal_selesai_kegiatan' => '2026-09-10',
            'is_active' => true,
        ]);
        $frekAbu = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatanAbu->id,
            'tanggal_mulai' => '2026-09-10',
            'tanggal_selesai' => '2026-09-10',
            'is_active' => true,
        ]);

        // 2. Fetch all project activities without filter
        $response = $this->actingAs($this->user)->getJson('/api/project-activities');
        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(2, $data);

        // Check status_warna payload on occurrence
        $merahItem = collect($data)->firstWhere('nama', 'Misa Jumat Pertama');
        $this->assertNotNull($merahItem);
        $this->assertEquals($this->merah->id, $merahItem['id_status_warna_kegiatan']);
        $this->assertNotNull($merahItem['status_warna']);
        $this->assertEquals($this->merah->kode_hex, $merahItem['status_warna']['kode_hex']);
        $this->assertStringContainsString('MERAH', $merahItem['status_warna']['status']);

        // 3. Filter by id_status_warna_kegiatan
        $resFilterId = $this->actingAs($this->user)->getJson('/api/project-activities?id_status_warna_kegiatan=' . $this->merah->id);
        $resFilterId->assertStatus(200);
        $dataFilterId = $resFilterId->json('data');
        $this->assertCount(1, $dataFilterId);
        $this->assertEquals('Misa Jumat Pertama', $dataFilterId[0]['nama']);

        // 4. Filter by status_warna keyword (e.g. 'biru')
        $resFilterName = $this->actingAs($this->user)->getJson('/api/project-activities?status_warna=biru');
        $resFilterName->assertStatus(200);
        $dataFilterName = $resFilterName->json('data');
        $this->assertCount(1, $dataFilterName);
        $this->assertEquals('Senam Bersama', $dataFilterName[0]['nama']);

        // 5. Filter multiple comma-separated: 'merah,biru'
        $resFilterMulti = $this->actingAs($this->user)->getJson('/api/project-activities?status_warna=merah,biru');
        $resFilterMulti->assertStatus(200);
        $dataFilterMulti = $resFilterMulti->json('data');
        $this->assertCount(2, $dataFilterMulti);

        // 6. Filter by masuk_grid=true (Clean calendar grid: exclude ABU-ABU)
        $resGrid = $this->actingAs($this->user)->getJson('/api/project-activities?masuk_grid=true');
        $resGrid->assertStatus(200);
        $dataGrid = $resGrid->json('data');
        $this->assertCount(2, $dataGrid);
        $this->assertEmpty(collect($dataGrid)->where('nama', 'Pendampingan Individual'));

        // 7. Filter show_abu_abu=false
        $resNoAbu = $this->actingAs($this->user)->getJson('/api/project-activities?show_abu_abu=false');
        $resNoAbu->assertStatus(200);
        $dataNoAbu = $resNoAbu->json('data');
        $this->assertCount(2, $dataNoAbu);

        // 8. Test getOneProject
        $resOne = $this->actingAs($this->user)->getJson('/api/project-activities/' . $frekMerah->id);
        $resOne->assertStatus(200)
            ->assertJsonPath('data.id_status_warna_kegiatan', $this->merah->id)
            ->assertJsonPath('data.status_warna.kode_hex', $this->merah->kode_hex);
    }

    public function test_authenticated_project_calendar_only_publishes_red_and_blue(): void
    {
        $proker = ProgramKerja::create([
            'id_organization' => $this->org->id,
            'id_tahun_pelajaran' => $this->tahunPelajaran->id,
            'nama_program_kerja' => 'Calendar publication',
        ]);

        $occurrences = [];
        foreach ([$this->merah, $this->biru, $this->kuning, $this->abu, null] as $index => $status) {
            $event = Model::withoutEvents(fn () => TanggalPelaksanaanKegiatan::create([
                'id_program_kerja' => $proker->id,
                'id_status_warna_kegiatan' => $status?->id,
                'nama_kegiatan' => 'Calendar ' . $index,
                'tanggal_mulai_kegiatan' => '2026-09-07',
                'tanggal_selesai_kegiatan' => '2026-09-07',
                'frekuensi' => 0,
                'is_active' => true,
            ]));
            $occurrences[] = Model::withoutEvents(fn () => TanggalFrekuensiPelaksanaanProject::create([
                'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'tanggal_mulai' => '2026-09-07',
                'tanggal_selesai' => '2026-09-07',
                'is_active' => true,
            ]));
        }

        $this->actingAs($this->user);
        foreach (['/api/project-activities', '/api/units/SD/projects'] as $path) {
            foreach (['', '?show_abu_abu=true&show_nonactive=1', '?status_warna=merah,biru,kuning,abu-abu'] as $params) {
                $response = $this->getJson($path . $params)->assertOk()->assertJsonCount(2, 'data');
                $this->assertEqualsCanonicalizing(
                    [$this->merah->id, $this->biru->id],
                    array_column($response->json('data'), 'id_status_warna_kegiatan'),
                );
            }
            foreach ([$this->kuning, $this->abu] as $blocked) {
                $this->getJson($path . '?id_status_warna_kegiatan=' . $blocked->id)
                    ->assertOk()->assertJsonCount(0, 'data');
            }
        }
        foreach ($occurrences as $index => $occurrence) {
            $this->getJson('/api/project-activities/' . $occurrence->id)
                ->assertStatus($index < 2 ? 200 : 404);
        }

        // The rule is explicit to the calendar API, not a global model scope.
        $this->assertSame(5, TanggalPelaksanaanKegiatan::count());
        $this->assertSame(2, TanggalPelaksanaanKegiatan::forSchedulingApi()->count());
    }

    public function test_authenticated_conflict_count_applies_calendar_color_filter(): void
    {
        $proker = ProgramKerja::create([
            'id_organization' => $this->org->id,
            'id_tahun_pelajaran' => $this->tahunPelajaran->id,
        ]);
        foreach ([$this->merah, $this->biru, $this->kuning, $this->abu, null] as $status) {
            Model::withoutEvents(fn () => TanggalPelaksanaanKegiatan::create([
                'id_program_kerja' => $proker->id,
                'id_status_warna_kegiatan' => $status?->id,
            ]));
        }
        Model::withoutEvents(fn () => Organization::create([
            'nama_organization' => 'SMP',
            'is_active' => true,
        ]));

        // Run the actual controller-injected closure against SQLite, isolating conflict expansion.
        $engine = \Mockery::mock(\App\Utils\ScheduleConflict\ConflictMatrixEngine::class)->makePartial();
        $engine->shouldReceive('buildConflictsBetween')->once()->andReturnUsing(function () use ($engine) {
            $query = TanggalPelaksanaanKegiatan::query();
            ($engine->eventQueryModifier)($query);
            $this->assertEqualsCanonicalizing(
                [$this->merah->id, $this->biru->id],
                $query->pluck('id_status_warna_kegiatan')->all(),
            );
            return [];
        });
        $this->app->instance(\App\Utils\ScheduleConflict\ConflictMatrixEngine::class, $engine);
        $this->actingAs($this->user)->getJson('/api/activities/conflicted/count')
            ->assertOk()->assertJsonPath('data.total_conflicts', 0);
    }

    public function test_authenticated_activity_calendar_filters_lists_units_and_details(): void
    {
        // Execute the real table migrations rather than inventing columns for API fixtures.
        foreach ([
            '2025_12_05_105053_create_aktivitas_organisasis_table.php',
            '2026_02_13_103422_create_sasaran_peserta_events_table.php',
            '2026_02_18_115515_create_bi_weekly_dates_events_table.php',
            '2026_02_25_094259_create_tanggal_frekuensi_penjadwalan_events_table.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        // Verified in 2026_05_15_115420_add_is_active_to_penjadwalan_tables.php.
        Schema::table('tanggal_frekuensi_penjadwalan_events', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });
        $proker = ProgramKerja::create([
            'id_organization' => $this->org->id,
            'id_tahun_pelajaran' => $this->tahunPelajaran->id,
        ]);
        $occurrences = [];
        foreach ([$this->merah, $this->biru, $this->kuning, $this->abu, null] as $index => $status) {
            $event = Model::withoutEvents(fn () => TanggalPelaksanaanKegiatan::create([
                'id_program_kerja' => $proker->id,
                'id_status_warna_kegiatan' => $status?->id,
                'nama_kegiatan' => 'Activity ' . $index,
            ]));
            $activity = Model::withoutEvents(fn () => \App\Models\PenjadwalanAktivitas::create([
                'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'created_by' => $this->org->id,
                'nama' => 'Activity ' . $index,
                'tanggal_mulai' => '2026-09-07',
                'tanggal_selesai' => '2026-09-07',
                'frekuensi' => 2,
                'is_active' => true,
            ]));
            $occurrences[] = Model::withoutEvents(fn () => \App\Models\TanggalFrekuensiPenjadwalanEvent::create([
                'id_penjadwalan_aktivitas' => $activity->id,
                'tanggal_mulai' => '2026-09-07',
                'tanggal_selesai' => '2026-09-07',
                'is_active' => true,
            ]));
        }
        $this->actingAs($this->user);
        foreach (['/api/activities', '/api/units/SD/activities'] as $path) {
            $response = $this->getJson($path)->assertOk();
            $this->assertCount(2, $response->json('data'), $path);
            $this->assertEqualsCanonicalizing(['Activity 0', 'Activity 1'], array_column($response->json('data'), 'nama'));
        }
        foreach ([$this->kuning, $this->abu] as $blocked) {
            $this->getJson('/api/activities?id_status_warna_kegiatan=' . $blocked->id)
                ->assertOk()->assertJsonCount(0, 'data');
        }
        foreach ($occurrences as $index => $occurrence) {
            $this->getJson('/api/activities/' . $occurrence->id)->assertStatus($index < 2 ? 200 : 404);
        }
        // The public calendar is explicitly outside this change's scope.
        $this->getJson('/api/public/activities')->assertOk()->assertJsonCount(5, 'data');

        // A color change must invalidate already warmed authenticated activity caches.
        $parent = $occurrences[0]->penjadwalanAktivitas?->tanggalPelaksanaanKegiatan;
        $this->assertNotNull($parent);
        $parent->update(['id_status_warna_kegiatan' => $this->kuning->id]);
        foreach (['/api/activities', '/api/units/SD/activities'] as $path) {
            $this->getJson($path)->assertOk()->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.nama', 'Activity 1');
        }
        $this->getJson('/api/activities/' . $occurrences[0]->id)->assertNotFound();
    }

    public function test_project_hr_and_schedule_endpoints_return_status_warna(): void
    {
        $proker = ProgramKerja::create([
            'id_organization' => $this->org->id,
            'id_tahun_pelajaran' => $this->tahunPelajaran->id,
            'kode_program_kerja' => 'PROKER-HR-01',
            'nama_program_kerja' => 'Workshop Guru',
        ]);

        \DB::table('proker_pengembangan_and_pembinaan_hr')->insert([
            'id_program_kerja' => $proker->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'id_status_warna_kegiatan' => $this->kuning->id,
            'nama_kegiatan' => 'Bimbingan Klasikal',
            'tanggal_mulai_kegiatan' => '2026-09-07',
            'tanggal_selesai_kegiatan' => '2026-09-07',
            'is_active' => true,
        ]);

        // GET /api/project-hr
        $resHr = $this->getJson('/api/project-hr');
        $resHr->assertStatus(200);
        $dataHr = $resHr->json('data');
        $this->assertNotEmpty($dataHr);
        $jadwal = $dataHr[0]['tanggal_pelaksanaan_kegiatan'];
        $this->assertNotEmpty($jadwal);
        $this->assertEquals($this->kuning->id, $jadwal[0]['id_status_warna_kegiatan']);
        $this->assertEquals($this->kuning->kode_hex, $jadwal[0]['status_warna']['kode_hex']);

        // GET /api/project/all/schedule
        $resSchedule = $this->getJson('/api/project/all/schedule');
        $resSchedule->assertStatus(200);
        $dataSchedule = $resSchedule->json('data');
        $this->assertNotEmpty($dataSchedule);
        $tglPelaksanaan = $dataSchedule[0]['tanggal_pelaksanaan'];
        $this->assertNotEmpty($tglPelaksanaan);
        $this->assertEquals($this->kuning->id, $tglPelaksanaan[0]['id_status_warna_kegiatan']);
    }
}
