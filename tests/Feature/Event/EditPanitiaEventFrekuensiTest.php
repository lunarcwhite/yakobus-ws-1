<?php

namespace Tests\Feature\Event;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditPanitiaEventFrekuensi;
use App\Models\Aktor;
use App\Models\AktorPanitiaFrekuensi;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\PanitiaEventFrekuensi;
use App\Models\Peran;
use App\Models\PeranPanitia;
use App\Models\ProgramKerja;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema as DbSchema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EditPanitiaEventFrekuensiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        if (!DbSchema::hasTable('siswas')) {
            DbSchema::create('siswas', function (Blueprint $table) {
                $table->id();
                $table->string('nama_lengkap')->nullable();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('darci')) {
            DbSchema::create('darci', function (Blueprint $table) {
                $table->id();
                $table->string('darci')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('jenjang')) {
            DbSchema::create('jenjang', function (Blueprint $table) {
                $table->id();
                $table->string('jenjang')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('kelas')) {
            DbSchema::create('kelas', function (Blueprint $table) {
                $table->id();
                $table->string('nama_kelas')->nullable();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->unsignedBigInteger('id_jenjang')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('activity_log')) {
            DbSchema::create('activity_log', function (Blueprint $table) {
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

        if (!DbSchema::hasTable('bidang')) {
            DbSchema::create('bidang', function (Blueprint $table) {
                $table->id();
                $table->string('nama_bidang')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('organization')) {
            DbSchema::create('organization', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_bidang')->nullable();
                $table->string('nama_organization')->nullable();
                $table->string('nama_organization_full')->nullable();
                $table->string('kategori')->nullable();
                $table->decimal('anggaran_organization', 15, 2)->default(0);
                $table->decimal('anggaran_awal', 15, 2)->nullable();
                $table->integer('jumlah_siswa')->nullable();
                $table->decimal('anggaran_per_siswa', 15, 2)->nullable();
                $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('tahun_pelajaran')) {
            DbSchema::create('tahun_pelajaran', function (Blueprint $table) {
                $table->id();
                $table->string('tahun_pelajaran')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('users')) {
            DbSchema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('roles')) {
            DbSchema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name')->default('web');
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('permissions')) {
            DbSchema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name')->default('web');
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('model_has_roles')) {
            DbSchema::create('model_has_roles', function (Blueprint $table) {
                $table->unsignedBigInteger('role_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->primary(['role_id', 'model_id', 'model_type']);
            });
        }

        if (!DbSchema::hasTable('model_has_permissions')) {
            DbSchema::create('model_has_permissions', function (Blueprint $table) {
                $table->unsignedBigInteger('permission_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->primary(['permission_id', 'model_id', 'model_type']);
            });
        }

        if (!DbSchema::hasTable('role_has_permissions')) {
            DbSchema::create('role_has_permissions', function (Blueprint $table) {
                $table->unsignedBigInteger('permission_id');
                $table->unsignedBigInteger('role_id');
                $table->primary(['permission_id', 'role_id']);
            });
        }

        if (!DbSchema::hasTable('user_organization')) {
            DbSchema::create('user_organization', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_user');
                $table->unsignedBigInteger('id_organization');
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('employee')) {
            DbSchema::create('employee', function (Blueprint $table) {
                $table->id();
                $table->string('nama')->nullable();
                $table->string('nip')->nullable();
                $table->string('unit')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('program_kerja')) {
            DbSchema::create('program_kerja', function (Blueprint $table) {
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

        if (!DbSchema::hasTable('outcome')) {
            DbSchema::create('outcome', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('indikator_outcome')) {
            DbSchema::create('indikator_outcome', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_outcome')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('output_outcome')) {
            DbSchema::create('output_outcome', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_outcome')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('tanggal_pelaksanaan_kegiatan')) {
            DbSchema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->string('nama_kegiatan')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('sasaran_peserta_program_kerja')) {
            DbSchema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tgl_event')->nullable();
                $table->unsignedBigInteger('id_jenjang')->nullable();
                $table->integer('jumlah_peserta')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('satuan_peserta')) {
            DbSchema::create('satuan_peserta', function (Blueprint $table) {
                $table->id();
                $table->string('satuan_peserta')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            DbSchema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                $table->string('nama_sub_kegiatan')->nullable();
                $table->string('nama_event')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->string('lokasi_kegiatan')->nullable();
                $table->string('status_persiapan')->nullable();
                $table->string('status_perencanaan')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('pelaksanaan_submitted_at')->nullable();
                $table->timestamp('lpj_submitted_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('bukti_kehadiran')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('peran_panitias')) {
            DbSchema::create('peran_panitias', function (Blueprint $table) {
                $table->id();
                $table->string('peran_panitia')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('panitia_event_frekuensis')) {
            DbSchema::create('panitia_event_frekuensis', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_peran_panitia')->nullable();
                $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                $table->text('tugas')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('aktor_panitia_frekuensis')) {
            DbSchema::create('aktor_panitia_frekuensis', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_panitia_frekuensi_event')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('peran')) {
            DbSchema::create('peran', function (Blueprint $table) {
                $table->id();
                $table->string('peran')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('aktor')) {
            DbSchema::create('aktor', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->unsignedBigInteger('id_peran')->nullable();
                $table->unsignedBigInteger('id_darci')->nullable();
                $table->string('unit_bagian_terkait')->nullable();
                $table->string('keterangan')->nullable();
                $table->timestamps();
            });
        }

        if (!DbSchema::hasTable('aktors')) {
            DbSchema::create('aktors', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_program_kerja')->nullable();
                $table->unsignedBigInteger('id_employee')->nullable();
                $table->unsignedBigInteger('id_peran')->nullable();
                $table->unsignedBigInteger('id_darci')->nullable();
                $table->string('unit_bagian_terkait')->nullable();
                $table->string('keterangan')->nullable();
                $table->timestamps();
            });
        }

        Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    }

    public function test_hidden_id_program_kerja_default_closure_does_not_error_when_record_is_null(): void
    {
        $user = User::create([
            'name' => 'Super Admin Test',
            'email' => 'admin_test@test.local',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('SUPER_ADMIN');
        $this->actingAs($user);

        $org = Organization::create(['nama_organization' => 'Unit Test']);
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
        session(['tahun_pelajaran_aktif' => $tp->id]);

        $proker = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Proker Uji',
        ]);
        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Kegiatan Uji',
        ]);
        $frek = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'nama_sub_kegiatan' => 'Frekuensi 1',
        ]);

        $page = new EditPanitiaEventFrekuensi();
        $page->record = $frek;

        // Extract form schema to get the Hidden('id_program_kerja') default closure
        $schema = new Schema();
        $schema->livewire($page);
        $form = $page->form($schema);
        $components = $form->getComponents();

        // Navigate components: Section -> panitiaEvent repeater -> Hidden('id_program_kerja')
        $outerSection = $components[0];
        $sectionComponents = $outerSection->getChildComponents();
        
        $repeater = null;
        foreach ($sectionComponents as $component) {
            if ($component instanceof Repeater && $component->getName() === 'panitiaEvent') {
                $repeater = $component;
                break;
            }
        }

        $this->assertNotNull($repeater, 'Repeater panitiaEvent must be present in schema.');

        $repeaterSchema = $repeater->getChildComponents();
        $hiddenField = null;
        foreach ($repeaterSchema as $child) {
            if ($child instanceof Hidden && $child->getName() === 'id_program_kerja') {
                $hiddenField = $child;
                break;
            }
        }

        $this->assertNotNull($hiddenField, 'Hidden id_program_kerja must be present in repeater schema.');

        // Retrieve the closure stored in default property
        $closure = null;
        $currClass = new \ReflectionClass($hiddenField);
        while ($currClass) {
            foreach ($currClass->getProperties() as $prop) {
                if (stripos($prop->getName(), 'default') !== false) {
                    $prop->setAccessible(true);
                    $val = $prop->getValue($hiddenField);
                    if ($val instanceof \Closure) {
                        $closure = $val;
                        break 2;
                    }
                }
            }
            $currClass = $currClass->getParentClass();
        }

        $this->assertNotNull($closure, 'Default closure must be found on Hidden field.');

        // Test 1: $record is null (when a new item is added to repeater). Must not throw exception!
        $defaultValueWithNullRecord = $closure($page, null);
        $this->assertEquals($proker->id, $defaultValueWithNullRecord);

        // Test 2: $record is PanitiaEventFrekuensi (existing row without id_tanggal_pelaksanaan_kegiatan column)
        $panitiaRow = new PanitiaEventFrekuensi();
        $defaultValueWithItemRecord = $closure($page, $panitiaRow);
        $this->assertEquals($proker->id, $defaultValueWithItemRecord);

        // Test 3: $record is directly TanggalFrekuensiPelaksanaanProject
        $defaultValueWithDirectRecord = $closure(null, $frek);
        $this->assertEquals($proker->id, $defaultValueWithDirectRecord);

        // Test 4: When frekuensi has no parent event (null safety check)
        $orphanFrek = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => null,
            'nama_sub_kegiatan' => 'Frekuensi Orphan',
        ]);
        $orphanPage = new EditPanitiaEventFrekuensi();
        $orphanPage->record = $orphanFrek;

        $defaultValueOrphan = $closure($orphanPage, null);
        $this->assertNull($defaultValueOrphan);

        // Test 2: $record is PanitiaEventFrekuensi (existing row without id_tanggal_pelaksanaan_kegiatan column)
        $panitiaRow = new PanitiaEventFrekuensi();
        $defaultValueWithItemRecord = $closure($page, $panitiaRow);
        $this->assertEquals($proker->id, $defaultValueWithItemRecord);

        // Test 3: $record is directly TanggalFrekuensiPelaksanaanProject
        $defaultValueWithDirectRecord = $closure(null, $frek);
        $this->assertEquals($proker->id, $defaultValueWithDirectRecord);

        // Test 4: When frekuensi has no parent event (null safety check)
        $orphanFrek = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => null,
            'nama_sub_kegiatan' => 'Frekuensi Orphan',
        ]);
        $orphanPage = new EditPanitiaEventFrekuensi();
        $orphanPage->record = $orphanFrek;

        $defaultValueOrphan = $closure($orphanPage, null);
        $this->assertNull($defaultValueOrphan);
    }

    public function test_after_state_hydrated_safely_handles_null_parent_event(): void
    {
        $user = User::create([
            'name' => 'Super Admin Orphan',
            'email' => 'admin_orphan@test.local',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('SUPER_ADMIN');
        $this->actingAs($user);

        $orphanFrek = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => null,
            'nama_sub_kegiatan' => 'Frekuensi Orphan',
        ]);

        Livewire::test(EditPanitiaEventFrekuensi::class, ['record' => $orphanFrek->id])
            ->assertSuccessful();
    }

    public function test_edit_panitia_event_frekuensi_page_mounts_successfully(): void
    {
        $org = Organization::create(['nama_organization' => 'Unit Test']);
        $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
        $proker = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Proker Uji Mount',
        ]);
        $kegiatan = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Kegiatan Uji Mount',
        ]);
        $frek = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            'nama_sub_kegiatan' => 'Frekuensi Mount 1',
        ]);

        $user = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@test.local',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('SUPER_ADMIN');

        $this->actingAs($user);

        Livewire::test(EditPanitiaEventFrekuensi::class, ['record' => $frek->id])
            ->assertSuccessful()
            ->assertSee('Detail Project Event')
            ->assertSee('Susunan Panitia');
    }
}
