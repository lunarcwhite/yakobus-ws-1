<?php

namespace Tests\Feature\Api;

use App\Filament\Widgets\Penjadwalan\JpMingguanTableWidget;
use App\Imports\StatusWarnaKegiatanImport;
use App\Models\Kelas;
use App\Models\User;
use App\Utils\Cache\CacheStd;
use App\Utils\Penjadwalan\JpCalculator;
use App\Utils\Penjadwalan\MingguStatus;
use Carbon\Carbon;
use Database\Seeders\StatusWarnaKegiatanSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MingguStatusRedEventsTest extends TestCase
{
    protected int $kelasId;
    protected int $jenjangId;
    protected int $programId;
    protected bool $previousUnguarded;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousUnguarded = Model::isUnguarded();
        Model::unguard();
        Cache::flush();
        Carbon::setTestNow('2026-10-19 08:00:00');

        // Use real production migrations, including the later FK/status column changes.
        foreach ([
            '2025_11_04_062103_create_organizations_table.php',
            '0001_01_01_000000_create_users_table.php',
            '2026_08_14_100001_create_user_organization_table.php',
            '2025_11_04_062224_create_tahun_pelajarans_table.php',
            '2026_07_20_164025_add_field_is_active_tahun_ajaran.php',
            '2025_11_17_065101_create_jenjangs_table.php',
            '2026_02_06_135127_create_kelas_table.php',
            '2026_02_11_072902_add_field_id_jenjang_on_kelas_table.php',
            '2025_12_05_100724_create_pj_categories_table.php',
            '2026_01_30_160853_create_kategori_outcomes_table.php',
            '2026_02_06_104025_add_field_id_pj_categories_on_kategori_outcome_table.php',
            '2025_11_07_075524_create_program_kerjas_table.php',
            '2026_01_30_162343_add_field_id_kategori_outcome_on_program_kerja_table.php',
            '2026_03_13_141323_add_soft_deletes_on_program_kerja_table.php',
            '2025_11_07_075533_create_tanggal_pelaksanaan_kegiatans_table.php',
            '2025_11_17_063839_add_column_to_tanggal_pelaksanaan_kegiatan_table.php',
            '2026_02_12_072123_drop_column_on_tanggal_pelaksanaan_kegiatan.php',
            '2026_02_12_073705_add_column_on_tanggal_pelaksanaan_kegiatan.php',
            '2025_11_07_075545_create_sasaran_peserta_program_kerjas_table.php',
            '2025_11_17_070326_add_column_satuan_and_jenjang_to_sasaran_peserta_program_kerja_table.php',
            '2026_02_12_071245_drop_column_on_sasaran_peserta.php',
            '2026_02_12_071758_add_column_id_tanggal_pelaksanaan_kegiatan_on_sasaran_peserta_program_kerja.php',
            '2026_02_13_024711_create_bi_weekly_dates_table.php',
            '2026_02_25_131209_create_tanggal_frekuensi_pelaksanaan_projects_table.php',
            '2025_12_05_101048_create_pj_activities.php',
            '2026_02_25_094259_create_tanggal_frekuensi_penjadwalan_events_table.php',
            '2026_05_15_115420_add_is_active_to_penjadwalan_tables.php',
            '2026_03_29_230815_create_exclude_project_from_calculate_jps_table.php',
            '2026_06_02_000000_update_exclude_project_from_calculate_jps_table.php',
            '2026_10_13_140000_create_status_warna_kegiatans_table.php',
            '2026_10_13_150000_add_id_status_warna_kegiatan_to_tanggal_pelaksanaan_kegiatan_table.php',
            '2026_10_13_160000_add_kode_hex_to_status_warna_kegiatans_table.php',
            '2026_02_10_133145_create_penjadwalan_efektifs_table.php',
            '2026_02_20_172405_add_kelas_column_to_penjadwalan_efektif_table.php',
            '2026_02_12_094125_create_penjadwalan_kelas_table.php',
            '2026_03_10_103940_create_penjadwalan_efektif_kelas_table.php',
            '2026_03_11_155138_add_status_column_to_penjadwalan_efektif_kelas_table.php',
            '2026_03_10_134215_create_jam_pelajaran_efektif_kelas_table.php',
            '2025_12_05_100857_create_pj_holidays_table.php',
            '2025_12_05_100954_create_pj_foundation_days.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        Model::withoutEvents(fn () => (new StatusWarnaKegiatanSeeder())->run());
        DB::table('tahun_pelajaran')->insert(['id' => 1, 'tahun_pelajaran' => '2026/2027', 'is_active' => true]);
        $orgId = DB::table('organization')->insertGetId(['nama_organization' => 'Unit Test']);
        DB::table('users')->insert(['id' => 17, 'name' => 'Weekly API', 'email' => 'weekly@example.com', 'password' => bcrypt('password')]);
        DB::table('user_organization')->insert(['id_user' => 17, 'id_organization' => $orgId]);
        $this->jenjangId = DB::table('jenjang')->insertGetId(['jenjang' => 'SD 1']);
        $this->kelasId = DB::table('kelas')->insertGetId([
            'nama_kelas' => 'SD 1A', 'id_jenjang' => $this->jenjangId,
            'id_organization' => $orgId, 'durasi_per_jp' => 60,
        ]);
        $effectiveId = DB::table('penjadwalan_efektif')->insertGetId([
            'id_kelas' => $this->kelasId, 'tanggal_mulai' => '2026-10-19', 'tanggal_selesai' => '2026-10-19',
        ]);
        $scheduleId = DB::table('penjadwalan_kelas')->insertGetId(['id_kelas' => $this->kelasId]);
        $effectiveClassId = DB::table('penjadwalan_efektif_kelas')->insertGetId([
            'id_penjadwalan_efektif' => $effectiveId, 'id_penjadwalan_kelas' => $scheduleId, 'status' => 1,
            'jam_efektif_mulai_pembelajaran' => '08:00:00', 'jam_efektif_selesai_pembelajaran' => '10:00:00',
        ]);
        foreach (['08:00:00', '09:00:00'] as $time) {
            DB::table('jam_pelajaran_efektif_kelas')->insert(['id_penjadwalan_efektif_kelas' => $effectiveClassId, 'jam_mulai' => $time]);
        }
        foreach ([1, 2] as $priority) {
            DB::table('pj_categories')->insert(['id' => 'p' . $priority, 'name' => 'P' . $priority, 'color' => '#000000', 'priority' => $priority]);
            $categoryId = DB::table('kategori_outcomes')->insertGetId([
                'kategori_outcome' => 'Priority ' . $priority, 'id_statis' => $priority, 'id_pj_categories' => 'p' . $priority,
            ]);
            $programId = DB::table('program_kerja')->insertGetId([
                'id_kategori_outcome' => $categoryId, 'id_tahun_pelajaran' => 1, 'id_organization' => $orgId,
                'nama_program_kerja' => 'Program P' . $priority, 'status_approval' => 0,
            ]);
            if ($priority === 1) {
                $this->event($programId, 'KBM biru', 'BIRU - Routine / Embedded / Academic Replacement', '08:00:00', '10:00:00');
            } else {
                $this->programId = $programId;
            }
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Model::unguard($this->previousUnguarded);
        parent::tearDown();
    }

    protected function event(int $programId, string $name, ?string $color, string $start = '08:30:00', string $end = '09:30:00', ?int $grade = null): int
    {
        $id = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
            'id_program_kerja' => $programId, 'nama_kegiatan' => $name,
            'id_status_warna_kegiatan' => $color === null ? null : DB::table('status_warna_kegiatans')->where('status', $color)->soleValue('id'),
            'tanggal_mulai_kegiatan' => '2026-10-19', 'tanggal_selesai_kegiatan' => '2026-10-19',
            'jam_mulai' => $start, 'jam_selesai' => $end, 'frekuensi' => 0, 'is_active' => true,
        ]);
        DB::table('sasaran_peserta_program_kerja')->insert(['id_tgl_event' => $id, 'id_jenjang' => $grade ?? $this->jenjangId]);
        DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert([
            'id_tanggal_pelaksanaan_kegiatan' => $id, 'tanggal_mulai' => '2026-10-19', 'tanggal_selesai' => '2026-10-19',
            'jam_mulai' => $start, 'jam_selesai' => $end, 'is_active' => true,
        ]);
        return $id;
    }

    protected function assertWeekly(bool $disrupted): void
    {
        $calculator = app(JpCalculator::class);
        $start = Carbon::parse('2026-10-19');
        $end = Carbon::parse('2026-10-25');
        $this->assertSame(4.0, $calculator->hitungJpSupplyPerKelasPerMinggu($this->kelasId, $start, $end));
        $this->assertSame($disrupted ? 5.0 : 4.0, $calculator->hitungJpDemandPerKelasPerMinggu($this->kelasId, $start, $end));
        $this->assertSame($disrupted, $calculator->adaGangguanPembelajaranPerMinggu($this->kelasId, $start, $end));
        $this->assertSame($disrupted ? ['Event pengganggu'] : [], $calculator->getGangguanPembelajaranPerMinggu($this->kelasId, $start, $end));
        $weeks = app(MingguStatus::class)->generateStatusPerMinggu($this->kelasId, '2026-10-19', '2026-10-19');
        $this->assertSame($disrupted ? 'orange' : 'hijau', $weeks[0]['warna']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('colors')]
    public function test_weekly_demand_disruption_details_and_api_only_use_red(?string $color, bool $disrupted): void
    {
        $this->event($this->programId, 'Event pengganggu', $color);
        $this->assertWeekly($disrupted);
        $user = User::findOrFail(17);
        $user->setRelation('roles', new Collection());
        $this->actingAs($user)->getJson('/api/minggu-status/' . $this->kelasId)
            ->assertOk()->assertJsonPath('data.0.warna', $disrupted ? 'orange' : 'hijau');

        // Execute the real Filament closures against the real calculator and database.
        $widget = new JpMingguanTableWidget();
        $table = $widget->getTable();
        $column = $table->getColumn('status_gangguan')->record(Kelas::findOrFail($this->kelasId));
        $state = $column->getState();
        $this->assertSame($disrupted ? 'Jadwal Beririsan' : 'Aman', $state);
        if ($disrupted) {
            $this->assertStringContainsString('Event pengganggu', $column->getTooltip($state));
        }
    }

    public static function colors(): array
    {
        return [
            'red' => ['MERAH - Blocking', true],
            'blue' => ['BIRU - Routine / Embedded / Academic Replacement', false],
            'yellow' => ['KUNING - Perlu Detail', false],
            'gray' => ['ABU-ABU - False Conflict', false],
            'null' => [null, false],
        ];
    }

    public function test_red_outside_hours_and_same_program_siblings_do_not_mark_week_orange(): void
    {
        $this->event($this->programId, 'Red outside', 'MERAH - Blocking', '11:00:00', '12:00:00');
        $otherGrade = DB::table('jenjang')->insertGetId(['jenjang' => 'SMP 7']);
        $this->event($this->programId, 'Red other grade', 'MERAH - Blocking', grade: $otherGrade);
        $this->event($this->programId, 'Blue inside', 'BIRU - Routine / Embedded / Academic Replacement');
        $this->assertWeekly(false);
    }

    public function test_imported_color_changes_invalidate_all_warmed_weekly_caches(): void
    {
        $id = $this->event($this->programId, 'Event pengganggu', null);
        $this->assertWeekly(false);
        $orgVersion = CacheStd::getCacheVersion(Kelas::findOrFail($this->kelasId)->id_organization);
        (new StatusWarnaKegiatanImport())->collection(collect([['event' => 'Event pengganggu', 'id_event' => $id, 'warna' => 'MERAH']]));
        $this->assertSame($orgVersion, CacheStd::getCacheVersion(Kelas::findOrFail($this->kelasId)->id_organization));
        $this->assertWeekly(true);
        (new StatusWarnaKegiatanImport())->collection(collect([['event' => 'Event pengganggu', 'id_event' => $id, 'warna' => 'BIRU']]));
        $this->assertWeekly(false);
    }

    public function test_inactive_red_occurrences_and_excluded_red_events_do_not_disrupt(): void
    {
        $inactive = $this->event($this->programId, 'Inactive red', 'MERAH - Blocking');
        DB::table('tanggal_frekuensi_pelaksanaan_projects')->where('id_tanggal_pelaksanaan_kegiatan', $inactive)->update(['is_active' => false]);
        $excluded = $this->event($this->programId, 'Excluded red', 'MERAH - Blocking');
        DB::table('exclude_project_from_calculate_jps')->insert(['id_tanggal_pelaksanaan_kegiatan' => $excluded, 'custom_jp' => 1]);
        $this->assertWeekly(false);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('additionalPriorities')]
    public function test_red_priority_three_and_four_are_also_counted(int $priority): void
    {
        DB::table('pj_categories')->where('id', 'p2')->update(['priority' => $priority]);
        $this->event($this->programId, 'Event pengganggu', 'MERAH - Blocking');
        $this->assertWeekly(true);
    }

    public static function additionalPriorities(): array
    {
        return ['priority 3' => [3], 'priority 4' => [4]];
    }

    public function test_touching_hours_boundary_is_not_a_disruption(): void
    {
        $this->event($this->programId, 'Red at boundary', 'MERAH - Blocking', '10:00:00', '11:00:00');
        $this->assertWeekly(false);
    }

    public function test_red_effective_hours_overlap_marks_orange_even_without_extra_demand(): void
    {
        DB::table('tanggal_pelaksanaan_kegiatan')->where('nama_kegiatan', 'KBM biru')->update(['is_active' => false]);
        $this->event($this->programId, 'Event pengganggu', 'MERAH - Blocking');
        $calculator = app(JpCalculator::class);
        $start = Carbon::parse('2026-10-19');
        $end = Carbon::parse('2026-10-25');
        $this->assertSame(2.0, $calculator->hitungJpSupplyPerKelasPerMinggu($this->kelasId, $start, $end));
        $this->assertSame(2.0, $calculator->hitungJpDemandPerKelasPerMinggu($this->kelasId, $start, $end));
        $this->assertTrue($calculator->adaGangguanPembelajaranPerMinggu($this->kelasId, $start, $end));
        $this->assertSame('orange', app(MingguStatus::class)->generateStatusPerMinggu($this->kelasId, '2026-10-19', '2026-10-19')[0]['warna']);
    }
}
