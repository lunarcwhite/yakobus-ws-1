<?php

use App\Filament\Pages\BimbinganKhusus\LaporanHonorBimbinganKhusus;
use App\Filament\Resources\HonorBimbinganKhususes\HonorBimbinganKhususResource;
use App\Models\HonorBimbinganKhusus;
use App\Models\MasterFeeBimbinganKhusus;
use App\Models\User;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Fixtures\ReadableTableComponent;

beforeEach(function () {
    Model::unguard();

    config([
        'app.ws2_url' => 'https://ws2-test.test/api',
        'app.ws2_api_key' => 'test-ws2-key',
    ]);

    Schema::create('organization', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_organization');
        $table->string('kategori')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });
    DB::table('organization')->insert([
        ['id' => 1, 'nama_organization' => 'SMA'],
        ['id' => 2, 'nama_organization' => 'SMP'],
    ]);

    Schema::create('employee', function (Blueprint $table): void {
        $table->id();
        $table->string('nama');
        $table->string('unit')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('fee_transports', function (Blueprint $table): void {
        $table->id();
        $table->decimal('jumlah', 15, 2)->default(60000);
        $table->timestamps();
    });
    DB::table('fee_transports')->insert(['jumlah' => 60000]);

    Schema::create('honor', function (Blueprint $table): void {
        $table->id();
        $table->string('pelatih_id')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->timestamps();
    });
    Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table): void {
        $table->id();
        $table->string('pelatih_id')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->timestamps();
    });
    Schema::create('honor_bina_prestasi_non_akademik', function (Blueprint $table): void {
        $table->id();
        $table->string('pelatih_id')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->timestamps();
    });

    (require database_path('migrations/2026_11_10_000002_create_master_fee_bimbingan_khusus_table.php'))->up();
    (require database_path('migrations/2026_12_10_000001_add_binsus_id_unit_id_to_master_fee_bimbingan_khusus_table.php'))->up();
    (require database_path('migrations/2026_12_10_000001_create_honor_bimbingan_khusus_table.php'))->up();

    Schema::create('pengajuan_honors', function (Blueprint $table): void {
        $table->boolean('is_alternate')->nullable();
        $table->id();
        $table->morphs('honorable');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->string('source')->nullable();
        $table->integer('bulan')->nullable();
        $table->integer('tahun')->nullable();
        $table->date('tanggal')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->integer('status_approval')->default(0);
        $table->text('catatan')->nullable();
        $table->timestamp('submitted_at')->nullable();
        $table->timestamp('approved_ku_at')->nullable();
        $table->timestamp('approved_at')->nullable();
        $table->timestamp('rejected_at')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamps();
    });

    Schema::create('rekap_honor_per_orangs', function (Blueprint $table): void {
        $table->id();
        $table->integer('bulan');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->decimal('total_honor', 15, 2)->default(0);
        $table->decimal('dibayarkan', 15, 2)->default(0);
        $table->date('tanggal_dibayarkan')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });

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
        $table->string('password')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->boolean('is_active')->default(true);
        $table->rememberToken();
        $table->timestamps();
    });

    $this->roles = [];
    foreach (['SUPER_ADMIN', 'KEUANGAN', 'PIC', 'UNIT'] as $roleName) {
        $this->roles[$roleName] = Role::create(['name' => $roleName]);
    }

    // Grant the Shield page permission (if computed) to SUPER_ADMIN + KEUANGAN.
    $method = new ReflectionMethod(LaporanHonorBimbinganKhusus::class, 'getPagePermission');
    $method->setAccessible(true);
    $permissionName = $method->invoke(null);
    if ($permissionName) {
        $permission = Permission::create(['name' => $permissionName, 'guard_name' => 'web']);
        $this->roles['SUPER_ADMIN']->givePermissionTo($permission);
        $this->roles['KEUANGAN']->givePermissionTo($permission);
    }

    $this->makeUser = function (int $id, string $role, ?int $organizationId = null): User {
        $user = User::forceCreate([
            'id' => $id,
            'name' => 'User '.$id,
            'email' => "user{$id}@test.test",
            'password' => bcrypt('password'),
            'id_organization' => $organizationId,
        ]);
        $user->assignRole($role);
        if ($organizationId) {
            DB::table('user_organization')->insert([
                'id_user' => $id,
                'id_organization' => $organizationId,
                'user_id' => $id,
                'organization_id' => $organizationId,
            ]);
        }

        return $user;
    };
});

it('registers resource navigation only for SUPER_ADMIN like Pendalaman Materi', function () {
    $admin = ($this->makeUser)(1, 'SUPER_ADMIN');
    $keuangan = ($this->makeUser)(2, 'KEUANGAN');
    $pic = ($this->makeUser)(3, 'PIC');

    $this->actingAs($admin);
    expect(HonorBimbinganKhususResource::shouldRegisterNavigation())->toBeTrue();

    $this->actingAs($keuangan);
    expect(HonorBimbinganKhususResource::shouldRegisterNavigation())->toBeFalse();

    $this->actingAs($pic);
    expect(HonorBimbinganKhususResource::shouldRegisterNavigation())->toBeFalse();
});

it('registers laporan page navigation for KEUANGAN and SUPER_ADMIN only', function () {
    $admin = ($this->makeUser)(1, 'SUPER_ADMIN');
    $keuangan = ($this->makeUser)(2, 'KEUANGAN');
    $pic = ($this->makeUser)(3, 'PIC');

    $this->actingAs($admin);
    expect(LaporanHonorBimbinganKhusus::shouldRegisterNavigation())->toBeTrue();

    $this->actingAs($keuangan);
    expect(LaporanHonorBimbinganKhusus::shouldRegisterNavigation())->toBeTrue();

    $this->actingAs($pic);
    expect(LaporanHonorBimbinganKhusus::shouldRegisterNavigation())->toBeFalse();
});

it('scopes honor resource records to the user organization for non-admin roles', function () {
    $own = HonorBimbinganKhusus::withoutEvents(fn () => HonorBimbinganKhusus::create([
        'binsus_id' => 'binsus-own',
        'nama_kegiatan' => 'Ekonomi SMA',
        'nama_pelatih' => 'GURU A',
        'fee' => 150000,
        'bulan' => 9,
        'id_organization' => 1,
    ]));
    $other = HonorBimbinganKhusus::withoutEvents(fn () => HonorBimbinganKhusus::create([
        'binsus_id' => 'binsus-other',
        'nama_kegiatan' => 'Ekonomi SMP',
        'nama_pelatih' => 'GURU B',
        'fee' => 150000,
        'bulan' => 9,
        'id_organization' => 2,
    ]));

    $unit = ($this->makeUser)(4, 'UNIT', 1);
    $this->actingAs($unit);

    $query = HonorBimbinganKhususResource::getRecordRouteBindingEloquentQuery();
    expect((clone $query)->whereKey($own->id)->exists())->toBeTrue()
        ->and((clone $query)->whereKey($other->id)->exists())->toBeFalse();

    $component = new ReadableTableComponent;
    $table = HonorBimbinganKhususResource::table(Table::make($component)->query(HonorBimbinganKhusus::query()));
    expect($table->getColumn('nama_kegiatan'))->not->toBeNull()
        ->and($table->getColumn('fee'))->not->toBeNull()
        ->and($table->getQuery()->pluck('nama_kegiatan')->all())->toBe(['Ekonomi SMA']);

    // Execute reactive closures against a real record (no SQL errors).
    $column = $table->getColumn('nama_pelatih');
    expect($column->record($own->fresh())->formatState($own->fresh()->nama_pelatih))->toBe('GURU A');
});

it('fetches laporan from WS-2 and syncs honors through the laporan page', function () {
    $admin = ($this->makeUser)(1, 'SUPER_ADMIN');
    $this->actingAs($admin);

    MasterFeeBimbinganKhusus::withoutEvents(fn () => MasterFeeBimbinganKhusus::create([
        'binsus_id' => 'binsus-201',
        'unit_id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95',
        'id_organization' => 1,
        'nama_kegiatan' => 'Ekonomi',
        'fee_pertemuan' => 175000,
        'is_active' => true,
    ]));

    $rows = [[
        'guru_id' => 'GURU-01',
        'guru' => [
            'nama_guru' => 'Joko Tingkir',
            'jenis' => 'Internal',
            'transport' => true,
            'is_alternate' => false,
        ],
        'binsus_id' => 'binsus-201',
        'binsus_kelas_id' => 'bk-10',
        'nama_binsus' => 'Ekonomi',
        'nama_kelas' => 'XII IPA 1',
        'bimbingan_khusus' => 'Ekonomi',
        'unit' => 'SMA',
        'link_absensi' => null,
        'detail_pertemuan' => [
            [
                'monitoring_id' => 'mon-binsus-ui-001',
                'tanggal' => '2026-09-08',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '09:30:00',
                'approval_status' => 'approved_kepala_unit',
                'approved_kepala_unit_at' => '2026-09-08 10:00:00',
                'submitted_at' => '2026-09-08 09:00:00',
            ],
            [
                'monitoring_id' => 'mon-binsus-ui-002',
                'tanggal' => '2026-09-09',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '09:30:00',
                'approval_status' => 'approved_kepala_unit',
                'approved_kepala_unit_at' => '2026-09-09 10:00:00',
                'submitted_at' => '2026-09-09 09:00:00',
            ],
        ],
    ]];

    Http::fake([
        'https://ws2-test.test/api/laporan-kehadiran-guru-binsus*' => Http::response(['success' => true, 'data' => $rows], 200),
        '*/ws1/units*' => Http::response(['data' => [['id' => 'c8867c56-af7d-4fdd-a6ac-cc0fa081ed95', 'name' => 'SMA']]], 200),
        '*/ws1/guru*' => Http::response(['data' => [['id' => 'GURU-01', 'name' => 'Joko Tingkir']]], 200),
        '*/ws1/pelatih*' => Http::response(['data' => []], 200),
    ]);

    $component = Livewire::test(LaporanHonorBimbinganKhusus::class)
        ->fillForm(['bulan' => 9, 'tahun' => 2026]);

    // academic_year_id must not exist on the binsus laporan form.
    $schema = $component->instance()->form;
    expect($schema->getComponent('academic_year_id'))->toBeNull()
        ->and($schema->getComponent('bulan'))->not->toBeNull()
        ->and($schema->getComponent('tahun'))->not->toBeNull()
        ->and($schema->getComponent('unit_id'))->not->toBeNull()
        ->and($schema->getComponent('guru_id'))->not->toBeNull();

    $component->call('fetchLaporan')
        ->assertSet('hasFetched', true)
        ->assertSet('summary.total_baris', 1)
        ->assertSet('summary.total_pertemuan', 2)
        ->assertSet('summary.total_guru', 1);

    expect($component->instance()->getFee($rows[0]))->toBe(175000.0);

    $component->call('syncKeKeuangan');

    $this->assertDatabaseHas('honor_bimbingan_khusus', [
        'monitoring_id' => 'mon-binsus-ui-001',
        'binsus_id' => 'binsus-201',
        'nama_pelatih' => 'JOKO TINGKIR',
    ]);
    expect(HonorBimbinganKhusus::count())->toBe(2);
});
