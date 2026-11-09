<?php

namespace Tests\Feature\ProgramKerja;

use App\Enums\StatusApproval;
use App\Enums\StatusInputProject;
use App\Filament\Resources\ProgramKerjas\Pages\ListProgramKerjas;
use App\Filament\Resources\ProgramKerjas\Tables\ProgramKerjasTable;
use App\Models\Darci;
use App\Models\Organization;
use App\Models\Peran;
use App\Models\ProgramKerja;
use App\Models\User;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProgramKerjasTableStatusInputProjectFilterTest extends TestCase
{
    protected User $superAdmin;
    protected Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name')->default('web');
                $table->timestamps();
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
                $table->string('name')->nullable();
                $table->string('username')->nullable();
                $table->string('email')->nullable();
                $table->string('password')->nullable();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('organization')) {
            Schema::create('organization', function (Blueprint $table) {
                $table->id();
                $table->string('nama_organization')->nullable();
                $table->string('nama_organization_full')->nullable();
                $table->string('kategori')->nullable();
                $table->decimal('anggaran_organization', 15, 2)->default(0);
                $table->decimal('anggaran_awal', 15, 2)->default(0);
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
                $table->string('nama')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('email')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('peran')) {
            Schema::create('peran', function (Blueprint $table) {
                $table->id();
                $table->string('peran')->nullable();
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

        if (!Schema::hasTable('darci')) {
            Schema::create('darci', function (Blueprint $table) {
                $table->id();
                $table->string('darci');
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

        if (!Schema::hasTable('kategori_program_kerja')) {
            Schema::create('kategori_program_kerja', function (Blueprint $table) {
                $table->id();
                $table->string('kategori_program_kerja');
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

        if (!Schema::hasTable('program_kerja')) {
            Schema::create('program_kerja', function (Blueprint $table) {
                $table->id();
                $table->string('nama_program_kerja')->nullable();
                $table->string('kode_program_kerja')->nullable();
                $table->unsignedBigInteger('id_organization')->nullable();
                $table->unsignedBigInteger('id_user')->nullable();
                $table->unsignedBigInteger('id_bidang')->nullable();
                $table->unsignedBigInteger('id_kategori_program_kerja')->nullable();
                $table->integer('status_approval')->default(0);
                $table->tinyInteger('status_input_project')->default(1);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        Darci::firstOrCreate(['darci' => 'Accountable']);
        Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);

        $this->organization = Organization::create([
            'nama_organization' => 'Unit SD',
            'is_active' => true,
        ]);

        $this->superAdmin = User::create([
            'name' => 'Super Admin Test',
            'email' => 'admin@test.com',
            'id_organization' => $this->organization->id,
        ]);
        $this->superAdmin->assignRole('SUPER_ADMIN');

        Auth::login($this->superAdmin);
    }

    public function test_program_kerjas_table_has_status_input_project_select_filter(): void
    {
        $page = new ListProgramKerjas();
        $table = Table::make($page);
        $configuredTable = ProgramKerjasTable::configure($table);

        $filter = $configuredTable->getFilter('status_input_project');

        $this->assertNotNull($filter, 'Filter status_input_project harus ada pada ProgramKerjasTable');
        $this->assertInstanceOf(SelectFilter::class, $filter);
        $this->assertEquals('Status Input Project', $filter->getLabel());
        $this->assertEquals('status_input_project', $filter->getAttribute());

        $options = $filter->getOptions();
        $this->assertIsArray($options);
        $this->assertArrayHasKey(StatusInputProject::Utama->value, $options);
        $this->assertArrayHasKey(StatusInputProject::Tambahan->value, $options);
        $this->assertArrayHasKey(StatusInputProject::DiInputExecutiveDirector->value, $options);
        $this->assertEquals(StatusInputProject::Utama->getLabel(), $options[StatusInputProject::Utama->value]);
        $this->assertEquals(StatusInputProject::Tambahan->getLabel(), $options[StatusInputProject::Tambahan->value]);
        $this->assertEquals(StatusInputProject::DiInputExecutiveDirector->getLabel(), $options[StatusInputProject::DiInputExecutiveDirector->value]);
    }

    public function test_status_input_project_filter_applies_query_correctly(): void
    {
        ProgramKerja::truncate();

        $projectUtama = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
            'nama_program_kerja' => 'Project Utama Test',
            'id_organization' => $this->organization->id,
            'status_input_project' => StatusInputProject::Utama->value,
            'status_approval' => StatusApproval::PENDING->value,
        ]));

        $projectTambahan = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
            'nama_program_kerja' => 'Project Tambahan Test',
            'id_organization' => $this->organization->id,
            'status_input_project' => StatusInputProject::Tambahan->value,
            'status_approval' => StatusApproval::PENDING->value,
        ]));

        $projectEd = ProgramKerja::withoutEvents(fn() => ProgramKerja::create([
            'nama_program_kerja' => 'Project Executive Director Test',
            'id_organization' => $this->organization->id,
            'status_input_project' => StatusInputProject::DiInputExecutiveDirector->value,
            'status_approval' => StatusApproval::PENDING->value,
        ]));

        $page = new ListProgramKerjas();
        $table = Table::make($page);
        $configuredTable = ProgramKerjasTable::configure($table);
        $filter = $configuredTable->getFilter('status_input_project');

        // Test filter value = Utama (1)
        $queryUtama = ProgramKerja::query();
        $filter->apply($queryUtama, ['value' => (string) StatusInputProject::Utama->value]);
        $resultsUtama = $queryUtama->pluck('id')->all();
        $this->assertEquals([$projectUtama->id], $resultsUtama);

        // Test filter value = Tambahan (2)
        $queryTambahan = ProgramKerja::query();
        $filter->apply($queryTambahan, ['value' => (string) StatusInputProject::Tambahan->value]);
        $resultsTambahan = $queryTambahan->pluck('id')->all();
        $this->assertEquals([$projectTambahan->id], $resultsTambahan);

        // Test filter value = DiInputExecutiveDirector (3)
        $queryEd = ProgramKerja::query();
        $filter->apply($queryEd, ['value' => (string) StatusInputProject::DiInputExecutiveDirector->value]);
        $resultsEd = $queryEd->pluck('id')->all();
        $this->assertEquals([$projectEd->id], $resultsEd);

        // Test filter value = null (all)
        $queryAll = ProgramKerja::query();
        $filter->apply($queryAll, ['value' => null]);
        $this->assertCount(3, $queryAll->get());
    }

    public function test_status_input_project_filter_is_visible_and_accessible_for_all_roles(): void
    {
        Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);

        $unitUser = User::create([
            'name' => 'Kepala Unit Test',
            'email' => 'ku@test.com',
            'id_organization' => $this->organization->id,
        ]);
        $unitUser->assignRole('KEPALA_UNIT');

        Auth::login($unitUser);

        $page = new ListProgramKerjas();
        $table = Table::make($page);
        $configuredTable = ProgramKerjasTable::configure($table);

        $filter = $configuredTable->getFilter('status_input_project');

        $this->assertNotNull($filter);
        $this->assertFalse($filter->isHidden());
        $this->assertEquals('Status Input Project', $filter->getLabel());
        $this->assertCount(3, $filter->getOptions());
    }
}
