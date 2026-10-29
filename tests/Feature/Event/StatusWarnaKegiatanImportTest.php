<?php

namespace Tests\Feature\Event;

use App\Filament\Pages\Event\MonitoringEvent;
use App\Imports\StatusWarnaKegiatanImport;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\StatusWarnaKegiatan;
use App\Models\TahunPelajaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Database\Seeders\StatusWarnaKegiatanSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StatusWarnaKegiatanImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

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

        if (!Schema::hasTable('model_has_permissions')) {
            Schema::create('model_has_permissions', function (Blueprint $table) {
                $table->unsignedBigInteger('permission_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->primary(['permission_id', 'model_id', 'model_type']);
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

        if (!Schema::hasTable('role_has_permissions')) {
            Schema::create('role_has_permissions', function (Blueprint $table) {
                $table->unsignedBigInteger('permission_id');
                $table->unsignedBigInteger('role_id');
                $table->primary(['permission_id', 'role_id']);
            });
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->rememberToken();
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

        if (!Schema::hasTable('organization')) {
            Schema::create('organization', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_bidang')->nullable();
                $table->string('nama_organization')->nullable();
                $table->string('nama_organization_full')->nullable();
                $table->string('kategori')->nullable();
                $table->decimal('anggaran_organization', 15, 2)->default(0);
                $table->integer('jumlah_siswa')->default(0);
                $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
                $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('user_organization')) {
            Schema::create('user_organization', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_user');
                $table->unsignedBigInteger('id_organization');
                $table->timestamps();
                $table->unique(['id_user', 'id_organization']);
            });
        }

        if (!Schema::hasTable('employee')) {
            Schema::create('employee', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_employee_ws4')->nullable();
                $table->string('employee_id')->nullable();
                $table->string('nama')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('email')->nullable();
                $table->string('unit')->nullable();
                $table->string('mobile_phone')->nullable();
                $table->string('job_position')->nullable();
                $table->string('job_level')->nullable();
                $table->string('employment_status')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tahun_pelajaran')) {
            Schema::create('tahun_pelajaran', function (Blueprint $table) {
                $table->id();
                $table->string('tahun_pelajaran');
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->boolean('is_active')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('program_kerja')) {
            Schema::create('program_kerja', function (Blueprint $table) {
                $table->id();
                $table->string('nama_program_kerja')->nullable();
                $table->string('kode_program_kerja')->nullable();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
                $table->integer('status_input_project')->default(1);
                $table->softDeletes();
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

        if (!Schema::hasTable('siswas')) {
            Schema::create('siswas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('kelas')) {
            Schema::create('kelas', function (Blueprint $table) {
                $table->id();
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
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                $table->decimal('total_budget_line', 15, 2)->default(0);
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

        if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
            Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->unsignedBigInteger('id_status_warna_kegiatan')->nullable();
                $table->string('nama_kegiatan');
                $table->string('nama_sub_kegiatan')->nullable();
                $table->string('tempat_kegiatan')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->date('tanggal_mulai_kegiatan')->nullable();
                $table->date('tanggal_selesai_kegiatan')->nullable();
                $table->integer('frekuensi')->default(0);
                $table->string('is_active')->default('ACTIVE');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('status_warna_kegiatans')) {
            $migrationStatus = require database_path('migrations/2026_10_13_140000_create_status_warna_kegiatans_table.php');
            $migrationStatus->up();
            $migrationHex = require database_path('migrations/2026_10_13_160000_add_kode_hex_to_status_warna_kegiatans_table.php');
            $migrationHex->up();
        }

        $superAdminRole = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
        $unitRole = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
        $viewPerm = Permission::firstOrCreate(['name' => 'View:MonitoringEvent', 'guard_name' => 'web']);
        $unitRole->givePermissionTo($viewPerm);

        $this->seed(StatusWarnaKegiatanSeeder::class);
    }

    protected function colorExportEvents(): array
    {
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
        $org = Organization::create(['nama_organization' => 'Unit Export']);
        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Program Export',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
        ]);
        $red = StatusWarnaKegiatan::where('status', 'MERAH - Blocking')->firstOrFail();
        $events = [];
        foreach ([null, null, $red->id] as $statusId) {
            $events[] = Model::withoutEvents(fn () => TanggalPelaksanaanKegiatan::create([
                'id_program_kerja' => $proker->id,
                'nama_kegiatan' => 'Event Sama',
                'id_status_warna_kegiatan' => $statusId,
                'tanggal_mulai_kegiatan' => '2026-10-01',
                'tanggal_selesai_kegiatan' => '2026-10-02',
                'frekuensi' => 0,
                'is_active' => 1,
            ]));
        }
        return $events;
    }

    public function test_export_action_executes_and_preserves_table_filters_and_empty_color_choice(): void
    {
        \Carbon\Carbon::setTestNow('2026-10-29 10:00:00');
        try {
            $events = $this->colorExportEvents();
            Model::withoutEvents(fn () => $events[1]->update(['is_active' => 0]));
            $admin = User::create(['name' => 'Exporter', 'email' => 'exporter@example.com', 'password' => bcrypt('password')]);
            $admin->assignRole('SUPER_ADMIN');
            $this->actingAs($admin);
            \Maatwebsite\Excel\Facades\Excel::fake();

            Livewire::test(MonitoringEvent::class)
                ->searchTable('Event Sama')
                ->filterTable('is_active', true)
                ->callAction('export_status_warna_kegiatan');
            \Maatwebsite\Excel\Facades\Excel::assertDownloaded('Status_Warna_Event_2026_10_29_100000.xlsx', function ($export) use ($events) {
                $this->assertInstanceOf(\App\Exports\StatusWarnaKegiatanExport::class, $export);
                $this->assertSame([$events[0]->id], $export->query()->pluck('id')->all());
                return true;
            });

            Livewire::test(MonitoringEvent::class)
                ->searchTable('Tidak Ada Event Ini')
                ->callAction('export_status_warna_kegiatan', data: ['hanya_belum_diisi' => false]);
            \Maatwebsite\Excel\Facades\Excel::assertDownloaded('Status_Warna_Event_2026_10_29_100000.xlsx', fn ($export) => $export->query()->count() === 0);

            Livewire::test(MonitoringEvent::class)
                ->callAction('export_status_warna_kegiatan', data: ['hanya_belum_diisi' => false]);
            \Maatwebsite\Excel\Facades\Excel::assertDownloaded('Status_Warna_Event_2026_10_29_100000.xlsx', fn ($export) => $export->query()->count() === 3);
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }

    public function test_exported_xlsx_can_be_filled_and_imported_without_changing_same_named_events(): void
    {
        $events = $this->colorExportEvents();
        $query = TanggalPelaksanaanKegiatan::whereIn('id', array_map(fn ($event) => $event->id, $events))
            ->with(['statusWarnaKegiatan', 'programKerja.organization', 'employee'])->orderBy('id');
        $export = new \App\Exports\StatusWarnaKegiatanExport($query);
        $path = tempnam(sys_get_temp_dir(), 'color-export-');
        try {
            file_put_contents($path, \Maatwebsite\Excel\Facades\Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX));
            $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $sheet = $book->getActiveSheet();
            $this->assertSame($export->headings(), $sheet->rangeToArray('A1:I1')[0]);
            $this->assertNull($sheet->getCell('B2')->getValue());
            $this->assertSame((string) $events[0]->id, $sheet->getCell('C2')->getValue());
            $this->assertSame('MERAH - Blocking', $sheet->getCell('B4')->getValue());
            $this->assertIsNumeric($sheet->getCell('G2')->getValue());
            $this->assertSame('list', $sheet->getCell('B2')->getDataValidation()->getType());
            $sheet->setCellValue('B2', 'BIRU - Routine / Embedded / Academic Replacement');
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);

            \Maatwebsite\Excel\Facades\Excel::import(new StatusWarnaKegiatanImport(), $path, null, \Maatwebsite\Excel\Excel::XLSX);
            $blue = StatusWarnaKegiatan::where('status', 'BIRU - Routine / Embedded / Academic Replacement')->firstOrFail();
            $this->assertSame($blue->id, $events[0]->fresh()->id_status_warna_kegiatan);
            $this->assertNull($events[1]->fresh()->id_status_warna_kegiatan);
            $this->assertSame($events[2]->id_status_warna_kegiatan, $events[2]->fresh()->id_status_warna_kegiatan);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_supplied_invalid_event_id_fails_without_name_matching_or_partial_updates(): void
    {
        $events = $this->colorExportEvents();
        foreach ([999999, '', null, 'not-an-id'] as $invalidId) {
            try {
                (new StatusWarnaKegiatanImport())->collection(collect([
                    ['id_event' => $events[0]->id, 'event' => 'Event Sama', 'warna' => 'MERAH'],
                    ['id_event' => $invalidId, 'event' => 'Event Sama', 'warna' => 'BIRU'],
                ]));
                $this->fail('Invalid ID must fail explicitly.');
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $this->assertStringContainsString('id_event', $exception->getMessage());
            }
        }
        $this->assertNull($events[0]->fresh()->id_status_warna_kegiatan);
        $this->assertNull($events[1]->fresh()->id_status_warna_kegiatan);
    }

    public function test_sample_excel_route_can_be_downloaded(): void
    {
        $response = $this->get('/excel/status_warna_kegiatan');

        $response->assertStatus(200);
        $response->assertHeader('content-disposition');
    }

    public function test_status_warna_kegiatan_import_updates_records_correctly(): void
    {
        $tp = TahunPelajaran::create([
            'tahun_pelajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'nama_organization' => 'Unit SD',
        ]);

        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Proker Pembelajaran SD',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
        ]);

        $event1 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Misa awal tahun Klinik, Daycare, TK & SD',
            'nama_sub_kegiatan' => null,
            'id_status_warna_kegiatan' => null,
        ]);

        $event2 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Independence Day',
            'nama_sub_kegiatan' => null,
            'id_status_warna_kegiatan' => null,
        ]);

        $event3 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Rapat Koordinasi Rutin',
            'nama_sub_kegiatan' => 'Sesi Guru Hebat, Murid Berbakat',
            'id_status_warna_kegiatan' => null,
        ]);

        $import = new StatusWarnaKegiatanImport();

        $rows = new Collection([
            // Row 1: exact match nama status
            [
                'event' => 'Misa awal tahun Klinik, Daycare, TK & SD',
                'warna' => 'MERAH - Blocking',
            ],
            // Row 2: lowercase & partial color match ("merah")
            [
                'event' => 'independence day',
                'warna' => 'merah',
            ],
            // Row 3: matched by nama_sub_kegiatan
            [
                'event' => 'Sesi Guru Hebat, Murid Berbakat',
                'warna' => 'BIRU - Routine / Embedded / Academic Replacement',
            ],
            // Row 4: event yang tidak ada (harus gracefully diabaikan)
            [
                'event' => 'Kegiatan Yang Tidak Ada Di Database',
                'warna' => 'KUNING - Perlu Detail',
            ],
            // Row 5: warna yang tidak dikenali
            [
                'event' => 'Independence Day',
                'warna' => 'UNGU - Tidak Ada',
            ],
        ]);

        $import->collection($rows);

        $event1->refresh();
        $event2->refresh();
        $event3->refresh();

        $merah = StatusWarnaKegiatan::where('status', 'like', 'MERAH%')->first();
        $biru = StatusWarnaKegiatan::where('status', 'like', 'BIRU%')->first();

        $this->assertNotNull($event1->id_status_warna_kegiatan);
        $this->assertEquals($merah->id, $event1->id_status_warna_kegiatan);

        $this->assertNotNull($event2->id_status_warna_kegiatan);
        $this->assertEquals($merah->id, $event2->id_status_warna_kegiatan);

        $this->assertNotNull($event3->id_status_warna_kegiatan);
        $this->assertEquals($biru->id, $event3->id_status_warna_kegiatan);
    }

    public function test_monitoring_event_page_actions_visibility_for_super_admin(): void
    {
        $superAdminRole = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
        $userSuper = User::create([
            'name' => 'Super Admin Import Test',
            'email' => 'superimport@example.com',
            'password' => bcrypt('password'),
        ]);
        $userSuper->assignRole($superAdminRole);

        $this->actingAs($userSuper);

        Livewire::test(MonitoringEvent::class)
            ->assertActionExists('import_status_warna_kegiatan')
            ->assertActionVisible('import_status_warna_kegiatan')
            ->assertActionVisible('export_status_warna_kegiatan');
    }

    public function test_monitoring_event_page_actions_hidden_for_non_super_admin(): void
    {
        $unitRole = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
        $userKu = User::create([
            'name' => 'Kepala Unit Test User',
            'email' => 'kutestuser@example.com',
            'password' => bcrypt('password'),
        ]);
        $userKu->assignRole($unitRole);

        $org = Organization::create([
            'nama_organization' => 'Unit TK',
        ]);
        $userKu->organizations()->attach($org->id);

        $this->actingAs($userKu);

        Livewire::test(MonitoringEvent::class)
            ->assertActionExists('import_status_warna_kegiatan')
            ->assertActionHidden('import_status_warna_kegiatan')
            ->assertActionHidden('export_status_warna_kegiatan');
    }

    public function test_import_accepts_latest_excel_format_with_standard_color_names_and_fuzzy_matches(): void
    {
        $tp = TahunPelajaran::create([
            'tahun_pelajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'nama_organization' => 'Unit Gabungan',
        ]);

        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Proker Gabungan',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
        ]);

        $eventMerah = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Yakobian Faith Camp',
            'id_status_warna_kegiatan' => null,
        ]);

        $eventBiru1 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'MPLS',
            'id_status_warna_kegiatan' => null,
        ]);

        $eventBiru2 = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'MPLS',
            'id_status_warna_kegiatan' => null,
        ]);

        $eventMojibake = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'The Spirit of Christmas: Yakobian Cilikâ€™s Giving',
            'id_status_warna_kegiatan' => null,
        ]);

        $eventTypo = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Aksi Paskah (Aksi Puasa Pembanguan)',
            'id_status_warna_kegiatan' => null,
        ]);

        $eventAbu = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Pendampingan Individual TK',
            'id_status_warna_kegiatan' => null,
        ]);

        $import = new StatusWarnaKegiatanImport();

        $rows = new Collection([
            ['event' => 'Yakobian Faith Camp', 'warna' => 'MERAH'],
            ['event' => 'MPLS', 'warna' => 'BIRU'],
            ['event' => 'The Spirit of Christmas: Yakobian Cilik’s Giving', 'warna' => 'KUNING'],
            ['event' => 'Aksi Paskah (Aksi Puasa Pembangunan)', 'warna' => 'KUNING'],
            ['event' => 'Pendampingan Individual TK', 'warna' => 'ABU-ABU'],
        ]);

        $import->collection($rows);

        $eventMerah->refresh();
        $eventBiru1->refresh();
        $eventBiru2->refresh();
        $eventMojibake->refresh();
        $eventTypo->refresh();
        $eventAbu->refresh();

        $merah = StatusWarnaKegiatan::where('status', 'like', 'MERAH%')->first();
        $biru = StatusWarnaKegiatan::where('status', 'like', 'BIRU%')->first();
        $kuning = StatusWarnaKegiatan::where('status', 'like', 'KUNING%')->first();
        $abu = StatusWarnaKegiatan::where('status', 'like', 'ABU-ABU%')->first();

        $this->assertEquals($merah->id, $eventMerah->id_status_warna_kegiatan);
        $this->assertEquals($biru->id, $eventBiru1->id_status_warna_kegiatan);
        $this->assertEquals($biru->id, $eventBiru2->id_status_warna_kegiatan);
        $this->assertEquals($kuning->id, $eventMojibake->id_status_warna_kegiatan);
        $this->assertEquals($kuning->id, $eventTypo->id_status_warna_kegiatan);
        $this->assertEquals($abu->id, $eventAbu->id_status_warna_kegiatan);
    }

    public function test_import_auto_seeds_status_warna_when_table_is_empty(): void
    {
        // Kosongkan referensi foreign key dulu lalu kosongkan status warna
        TanggalPelaksanaanKegiatan::query()->update(['id_status_warna_kegiatan' => null]);
        StatusWarnaKegiatan::query()->delete();

        $this->assertEquals(0, StatusWarnaKegiatan::count());

        $tp = TahunPelajaran::create([
            'tahun_pelajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'nama_organization' => 'Unit SMA',
        ]);

        $proker = ProgramKerja::create([
            'nama_program_kerja' => 'Proker SMA',
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
        ]);

        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Independence Day',
            'id_status_warna_kegiatan' => null,
        ]);

        $import = new StatusWarnaKegiatanImport();
        $import->collection(new Collection([
            ['event' => 'Independence Day', 'warna' => 'MERAH'],
        ]));

        $this->assertGreaterThan(0, StatusWarnaKegiatan::count());

        $event->refresh();
        $merah = StatusWarnaKegiatan::where('status', 'like', 'MERAH%')->first();
        $this->assertNotNull($event->id_status_warna_kegiatan);
        $this->assertEquals($merah->id, $event->id_status_warna_kegiatan);
    }
}
