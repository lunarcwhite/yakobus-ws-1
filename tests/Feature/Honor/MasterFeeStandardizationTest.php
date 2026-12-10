<?php

use App\Filament\Resources\MasterFeeBinaPrestasiAkademiks\MasterFeeBinaPrestasiAkademikResource;
use App\Filament\Resources\MasterFeeBinaPrestasiAkademiks\Pages\EditMasterFeeBinaPrestasiAkademik;
use App\Filament\Resources\MasterFeeBinaPrestasiAkademiks\Pages\ListMasterFeeBinaPrestasiAkademiks;
use App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\MasterFeeBinaPrestasiNonAkademikResource;
use App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\Pages\EditMasterFeeBinaPrestasiNonAkademik;
use App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\Pages\ListMasterFeeBinaPrestasiNonAkademiks;
use App\Filament\Resources\MasterFeeBimbinganKhusus\MasterFeeBimbinganKhususResource;
use App\Filament\Resources\MasterFeeBimbinganKhusus\Pages\EditMasterFeeBimbinganKhusus;
use App\Filament\Resources\MasterFeeBimbinganKhusus\Pages\ListMasterFeeBimbinganKhususes;
use App\Filament\Resources\MasterFeePendalamanMateris\MasterFeePendalamanMateriResource;
use App\Filament\Resources\MasterFeePendalamanMateris\Pages\EditMasterFeePendalamanMateri;
use App\Filament\Resources\MasterFeePendalamanMateris\Pages\ListMasterFeePendalamanMateris;
use App\Models\MasterFeeBinaPrestasiAkademik;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Models\MasterFeeBimbinganKhusus;
use App\Models\MasterFeePendalamanMateri;
use App\Models\User;
use Filament\Schemas\Schema as FilamentSchema;
use Filament\Tables\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Fixtures\ReadableTableComponent;

function makeMasterFeeStandardizationUser(int $orgId = 1, bool $admin = false): User
{
    $user = User::withoutEvents(fn () => User::create([
        'name' => 'Tester Master Fee '.($admin ? 'Admin' : 'Unit'),
        'email' => 'tester-master-fee-'.uniqid().'@example.com',
        'id_organization' => $orgId,
    ]));
    $user->organizations()->attach($orgId);

    foreach ([
        MasterFeePendalamanMateri::class,
        MasterFeeBinaPrestasiAkademik::class,
        MasterFeeBinaPrestasiNonAkademik::class,
        MasterFeeBimbinganKhusus::class,
    ] as $model) {
        $base = class_basename($model);
        foreach (['ViewAny', 'Create', 'Update', 'Delete'] as $action) {
            $user->givePermissionTo(Permission::findOrCreate("{$action}:{$base}", 'web'));
        }
    }

    if ($admin) {
        $user->assignRole(Role::findOrCreate('SUPER_ADMIN', 'web'));
    }

    return $user;
}

function masterFeeStandardizationDataset(): array
{
    return [
        'pendalaman materi' => [MasterFeePendalamanMateriResource::class, ListMasterFeePendalamanMateris::class, EditMasterFeePendalamanMateri::class, MasterFeePendalamanMateri::class, 'master_fee_pendalaman_materi', 'pm_id'],
        'bina prestasi akademik' => [MasterFeeBinaPrestasiAkademikResource::class, ListMasterFeeBinaPrestasiAkademiks::class, EditMasterFeeBinaPrestasiAkademik::class, MasterFeeBinaPrestasiAkademik::class, 'master_fee_bina_prestasi_akademik', 'bp_id'],
        'bina prestasi non akademik' => [MasterFeeBinaPrestasiNonAkademikResource::class, ListMasterFeeBinaPrestasiNonAkademiks::class, EditMasterFeeBinaPrestasiNonAkademik::class, MasterFeeBinaPrestasiNonAkademik::class, 'master_fee_bina_prestasi_non_akademik', 'bpn_id'],
        'bimbingan khusus' => [MasterFeeBimbinganKhususResource::class, ListMasterFeeBimbinganKhususes::class, EditMasterFeeBimbinganKhusus::class, MasterFeeBimbinganKhusus::class, 'master_fee_bimbingan_khusus', 'binsus_id'],
    ];
}

beforeEach(function () {
    Schema::create('organization', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_organization');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });
    DB::table('organization')->insert([
        ['id' => 1, 'nama_organization' => 'Unit A', 'is_active' => 1],
        ['id' => 2, 'nama_organization' => 'Unit B', 'is_active' => 1],
    ]);

    foreach (masterFeeStandardizationDataset() as [, , , $model, $tableName, $wsIdColumn]) {
        Schema::create($tableName, function (Blueprint $table) use ($wsIdColumn): void {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string($wsIdColumn)->nullable();
            $table->string('unit_id')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->decimal('fee_pertemuan', 15, 2)->default(0);
            $table->decimal('fee_alternate', 18, 5)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    Schema::create('permissions', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->default('web');
        $table->timestamps();
    });
    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->default('web');
        $table->timestamps();
    });
    Schema::create('model_has_permissions', function (Blueprint $table): void {
        $table->unsignedBigInteger('permission_id');
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->primary(['permission_id', 'model_type', 'model_id']);
    });
    Schema::create('model_has_roles', function (Blueprint $table): void {
        $table->unsignedBigInteger('role_id');
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->primary(['role_id', 'model_type', 'model_id']);
    });
    Schema::create('role_has_permissions', function (Blueprint $table): void {
        $table->unsignedBigInteger('permission_id');
        $table->unsignedBigInteger('role_id');
        $table->primary(['permission_id', 'role_id']);
    });
    Schema::create('user_organization', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('id_user')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->unsignedBigInteger('organization_id')->nullable();
        $table->timestamps();
    });
    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name')->nullable();
        $table->string('email')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });
});

test('bulk update fee updates selected records only in every master fee menu', function (string $resource, string $listPage, string $editPage, string $model, string $tableName, string $wsIdColumn) {
    $first = $model::withoutEvents(fn () => $model::create([
        'id_organization' => 1, 'nama_kegiatan' => 'Fee Satu', 'fee_pertemuan' => 100000,
        'fee_alternate' => 50000, 'is_active' => true,
    ]));
    $second = $model::withoutEvents(fn () => $model::create([
        'id_organization' => 1, 'nama_kegiatan' => 'Fee Dua', 'fee_pertemuan' => 110000,
        'fee_alternate' => 60000, 'is_active' => true,
    ]));
    $untouched = $model::withoutEvents(fn () => $model::create([
        'id_organization' => 1, 'nama_kegiatan' => 'Fee Tiga', 'fee_pertemuan' => 120000,
        'fee_alternate' => 70000, 'is_active' => true,
    ]));

    $this->actingAs(makeMasterFeeStandardizationUser(1));

    Livewire::test($listPage)
        ->assertTableBulkActionExists('update_fee')
        ->callTableBulkAction('update_fee', collect([$first, $second]), ['fee_pertemuan' => 175000]);

    expect((float) $first->fresh()->fee_pertemuan)->toBe(175000.0)
        ->and((float) $second->fresh()->fee_pertemuan)->toBe(175000.0)
        ->and((float) $first->fresh()->fee_alternate)->toBe(50000.0)
        ->and((float) $untouched->fresh()->fee_pertemuan)->toBe(120000.0);
})->with(masterFeeStandardizationDataset());

test('edit page header delete action removes the record in every master fee menu', function (string $resource, string $listPage, string $editPage, string $model, string $tableName, string $wsIdColumn) {
    $record = $model::withoutEvents(fn () => $model::create([
        'id_organization' => 1, 'nama_kegiatan' => 'Fee Hapus', 'fee_pertemuan' => 100000,
        'fee_alternate' => 50000, 'is_active' => true,
    ]));

    $this->actingAs(makeMasterFeeStandardizationUser(1));

    Livewire::test($editPage, ['record' => $record->id])
        ->assertActionExists('delete')
        ->callAction('delete')
        ->assertRedirect($resource::getUrl('index'));

    $this->assertDatabaseMissing($tableName, ['id' => $record->id]);
})->with(masterFeeStandardizationDataset());

test('every master fee table has active and unit filters', function (string $resource, string $listPage, string $editPage, string $model, string $tableName, string $wsIdColumn) {
    $model::withoutEvents(fn () => $model::create([
        'id_organization' => 1, 'nama_kegiatan' => 'Fee Aktif', 'fee_pertemuan' => 100000,
        'fee_alternate' => 50000, 'is_active' => true,
    ]));
    $model::withoutEvents(fn () => $model::create([
        'id_organization' => 1, 'nama_kegiatan' => 'Fee Nonaktif', 'fee_pertemuan' => 100000,
        'fee_alternate' => 50000, 'is_active' => false,
    ]));
    $model::withoutEvents(fn () => $model::create([
        'id_organization' => null, 'nama_kegiatan' => 'Fee Tanpa Unit', 'fee_pertemuan' => 100000,
        'fee_alternate' => 50000, 'is_active' => true,
    ]));

    $this->actingAs(makeMasterFeeStandardizationUser(1, admin: true));

    Livewire::test($listPage)
        ->assertSee('Fee Aktif')
        ->assertSee('Fee Tanpa Unit')
        ->filterTable('is_active', ['value' => true])
        ->assertSee('Fee Aktif')
        ->assertDontSee('Fee Nonaktif');
})->with(masterFeeStandardizationDataset());

test('every master fee table groups by unit and sorts by kegiatan by default', function (string $resource, string $listPage, string $editPage, string $model, string $tableName, string $wsIdColumn) {
    $this->actingAs(makeMasterFeeStandardizationUser(1, admin: true));

    $component = new ReadableTableComponent;
    $table = $resource::table(Table::make($component)->query($model::query()));

    expect($table->getFilter('is_active'))->not->toBeNull()
        ->and($table->getFilter('id_organization'))->not->toBeNull()
        ->and($table->getDefaultGroup()?->getId())->toBe('organization.nama_organization')
        ->and($table->getDefaultSortColumn())->toBe('nama_kegiatan');
})->with(masterFeeStandardizationDataset());

test('unit field is required and scoped to allowed organizations in every master fee form', function (string $resource, string $listPage, string $editPage, string $model, string $tableName, string $wsIdColumn) {
    $this->actingAs(makeMasterFeeStandardizationUser(1));

    $component = new ReadableTableComponent;
    $schema = $resource::form(FilamentSchema::make($component)->model($model));
    $select = $schema->getComponent('id_organization');
    $rules = $select->getValidationRules();

    expect($select->isRequired())->toBeTrue()
        ->and(Validator::make(['unit' => 1], ['unit' => $rules])->passes())->toBeTrue()
        ->and(Validator::make(['unit' => 2], ['unit' => $rules])->fails())->toBeTrue()
        ->and($select->getOptions())->toBe([1 => 'Unit A']);
})->with(masterFeeStandardizationDataset());
