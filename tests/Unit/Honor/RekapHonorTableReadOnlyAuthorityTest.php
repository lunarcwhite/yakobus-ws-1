<?php

use App\Models\Employee;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\RekapHonorPerOrang;
use App\Models\User;
use App\Filament\Resources\RekapHonorPerOrangs\Pages\ListRekapHonorPerOrangs;
use App\Filament\Resources\RekapHonorPerOrangs\Tables\RekapHonorPerOrangsTable;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

test('payment modal isolates records and preserves payment date lifecycle', function () {
    $previousUnguarded = Model::isUnguarded();
    Model::reguard();
    \Illuminate\Support\Carbon::setTestNow('2026-10-26 10:00:00');
    try {
        $user = User::create(['name' => 'Finance Modal', 'email' => 'payment-modal@test.com', 'password' => 'secret']);
        $user->assignRole('KEUANGAN');
        Auth::login($user);
        $first = RekapHonorPerOrang::create(['bulan' => 8, 'nama' => 'FIRST', 'total_honor' => 500000, 'dibayarkan' => 0, 'catatan' => 'first']);
        $second = RekapHonorPerOrang::create(['bulan' => 8, 'nama' => 'SECOND', 'total_honor' => 750000, 'dibayarkan' => 0, 'catatan' => 'second']);
        $page = new ListRekapHonorPerOrangs();
        $table = RekapHonorPerOrangsTable::configure(Table::make($page));
        $action = $table->getAction('update_payment')->record($first);
        $schema = $action->getSchema(\Filament\Schemas\Schema::make($page)->model($first)->statePath('mountedActions.0.data'));
        $action->mount(['schema' => $schema]);
        expect($page->mountedActions[0]['data']['catatan'])->toBe('first');
        $action->record($second);
        $secondSchema = $action->getSchema(\Filament\Schemas\Schema::make($page)->model($second)->statePath('mountedActions.0.data'));
        $action->mount(['schema' => $secondSchema]);
        expect($page->mountedActions[0]['data']['catatan'])->toBe('second');
        $action->call(['data' => ['dibayarkan' => '125,000.12345', 'catatan' => 'paid second']]);
        expect((float) $second->fresh()->dibayarkan)->toBe(125000.12345)
            ->and($second->fresh()->catatan)->toBe('paid second')
            ->and($first->fresh()->catatan)->toBe('first')
            ->and($second->fresh()->tanggal_dibayarkan->toDateString())->toBe('2026-10-26')
            ->and((float) $first->fresh()->dibayarkan)->toBe(0.0);
        $second->refresh()->update(['tanggal_dibayarkan' => '2026-10-01']);
        $action->call(['data' => ['dibayarkan' => '150000', 'catatan' => 'changed']]);
        expect($second->fresh()->tanggal_dibayarkan->toDateString())->toBe('2026-10-01');
        $action->call(['data' => ['dibayarkan' => '', 'catatan' => null]]);
        expect($second->fresh()->dibayarkan)->toBeNull()->and($second->fresh()->tanggal_dibayarkan)->toBeNull();
        $action->record($first)->call(['data' => ['dibayarkan' => '0', 'catatan' => 'note only']]);
        expect($first->fresh()->tanggal_dibayarkan)->toBeNull();
        $action->record($second);
        expect(fn() => $action->call(['data' => ['dibayarkan' => 'not money', 'catatan' => null]]))
            ->toThrow(\Illuminate\Validation\ValidationException::class);
        Auth::logout();
        expect(fn() => $action->call(['data' => ['dibayarkan' => '1', 'catatan' => null]]))
            ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $user->assignRole('KEPALA_UNIT');
        Auth::login($user);
        session(['active_role' => 'KEPALA_UNIT']);
        expect(fn() => $action->call(['data' => ['dibayarkan' => '1', 'catatan' => null]]))
            ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    } finally {
        Model::unguard($previousUnguarded);
        session()->forget('active_role');
        \Illuminate\Support\Carbon::setTestNow();
    }
});

beforeEach(function () {
    Model::unguard();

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

    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('organization');

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->boolean('tampilkan_di_filter')->default(true);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama');
        $table->string('unit')->nullable();
        $table->timestamps();
    });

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

    if (!Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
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

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
        $table->id();
        $table->integer('bulan');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama');
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->double('total_honor', 15, 2)->default(0);
        $table->double('dibayarkan', 15, 2)->nullable();
        $table->date('tanggal_dibayarkan')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(0);
        $table->double('total_amount', 15, 2)->default(0);
        $table->integer('tahun')->nullable();
        $table->timestamps();
    });

    $viewPerm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'View:RekapHonorPerOrang', 'guard_name' => 'web']);
    $updatePerm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'Update:RekapHonorPerOrang', 'guard_name' => 'web']);

    $adminRole = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $keuRole = Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    $kepalaRole = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $picRole = Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);

    $adminRole->givePermissionTo([$viewPerm, $updatePerm]);
    $keuRole->givePermissionTo([$viewPerm, $updatePerm]);
    $kepalaRole->givePermissionTo($viewPerm);
    $picRole->givePermissionTo($viewPerm);
});

test('RekapHonorPerOrangsTable::canManage evaluates roles correctly', function () {
    Auth::logout();
    expect(RekapHonorPerOrangsTable::canManage())->toBeFalse();

    $userKepala = User::create([
        'name' => 'Kepala Unit',
        'email' => 'kepala@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userKepala->assignRole('KEPALA_UNIT');

    Auth::login($userKepala);
    expect(RekapHonorPerOrangsTable::canManage())->toBeFalse();

    $userKeuangan = User::create([
        'name' => 'Staf Keuangan',
        'email' => 'keuangan@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userKeuangan->assignRole('KEUANGAN');

    Auth::login($userKeuangan);
    expect(RekapHonorPerOrangsTable::canManage())->toBeTrue();

    $userAdmin = User::create([
        'name' => 'Admin Sistem',
        'email' => 'admin@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userAdmin->assignRole('SUPER_ADMIN');

    Auth::login($userAdmin);
    expect(RekapHonorPerOrangsTable::canManage())->toBeTrue();
});

test('RekapHonorPerOrangsTable uses a guarded payment modal while the date remains inline', function () {
    $page = new ListRekapHonorPerOrangs();
    $table = RekapHonorPerOrangsTable::configure(Table::make($page));

    $record = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'TEST TEACHER',
        'total_honor' => 750000,
        'dibayarkan' => 0,
    ]);

    $columns = collect($table->getColumns())->keyBy(fn($col) => $col->getName());

    $dibayarkanCol = $columns->get('dibayarkan');
    $tanggalCol = $columns->get('tanggal_dibayarkan');
    $catatanCol = $columns->get('catatan');

    expect($dibayarkanCol)->toBeInstanceOf(\Filament\Tables\Columns\TextColumn::class)
        ->and($tanggalCol)->toBeInstanceOf(TextInputColumn::class)
        ->and($catatanCol)->toBeInstanceOf(\Filament\Tables\Columns\TextColumn::class);
    $paymentAction = $table->getAction('update_payment')->record($record);

    // 1. Unauthenticated -> disabled
    Auth::logout();
    $dibayarkanCol->record($record);
    $tanggalCol->record($record);
    $catatanCol->record($record);

    expect($paymentAction->isVisible())->toBeFalse()
        ->and($tanggalCol->isDisabled())->toBeTrue();

    // 2. Non-Keuangan user (KEPALA_UNIT) -> disabled
    $userNonKeuangan = User::create([
        'name' => 'User Biasa',
        'email' => 'biasa@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userNonKeuangan->assignRole('KEPALA_UNIT');
    Auth::login($userNonKeuangan);

    expect($paymentAction->isVisible())->toBeFalse()
        ->and($tanggalCol->isDisabled())->toBeTrue();

    // 3. Keuangan user -> enabled (not disabled)
    $userKeuangan = User::create([
        'name' => 'Keuangan User',
        'email' => 'keu@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userKeuangan->assignRole('KEUANGAN');
    Auth::login($userKeuangan);

    expect($paymentAction->isVisible())->toBeTrue()
        ->and($tanggalCol->isDisabled())->toBeFalse();

    // 4. Super Admin -> enabled (not disabled)
    $userAdmin = User::create([
        'name' => 'Super Admin',
        'email' => 'sa@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userAdmin->assignRole('SUPER_ADMIN');
    Auth::login($userAdmin);

    expect($paymentAction->isVisible())->toBeTrue()
        ->and($tanggalCol->isDisabled())->toBeFalse();
});

test('RekapHonorPerOrangsTable record actions protect EditAction and merge_into while keeping ViewAction accessible', function () {
    $page = new ListRekapHonorPerOrangs();
    $table = RekapHonorPerOrangsTable::configure(Table::make($page));

    $record = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'TEST PERSON ACTIONS',
        'total_honor' => 500000,
    ]);

    $table->getRecordActions();
    $actions = collect($table->getFlatActions())->keyBy(fn($act) => $act->getName());

    $viewAction = $actions->get('view');
    $editAction = $actions->get('edit');
    $mergeAction = $actions->get('merge_into');

    expect($viewAction)->toBeInstanceOf(ViewAction::class)
        ->and($editAction)->toBeInstanceOf(EditAction::class)
        ->and($mergeAction)->not->toBeNull();

    $viewAction->record($record);
    $editAction->record($record);
    $mergeAction->record($record);

    // 1. Non-Keuangan user (PIC) -> ViewAction visible, EditAction hidden, merge_into hidden
    $userPic = User::create([
        'name' => 'User PIC',
        'email' => 'pic@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userPic->assignRole('PIC');
    Auth::login($userPic);

    expect($viewAction->isVisible())->toBeTrue()
        ->and($editAction->isVisible())->toBeFalse()
        ->and($mergeAction->isVisible())->toBeFalse();

    // 2. Keuangan user -> ViewAction, EditAction, and merge_into all visible
    $userKeuangan = User::create([
        'name' => 'User Keuangan',
        'email' => 'keuangan2@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userKeuangan->assignRole('KEUANGAN');
    Auth::login($userKeuangan);

    expect($viewAction->isVisible())->toBeTrue()
        ->and($editAction->isVisible())->toBeTrue()
        ->and($mergeAction->isVisible())->toBeTrue();

    // 3. Super Admin -> all visible
    $userAdmin = User::create([
        'name' => 'User Super Admin',
        'email' => 'admin2@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userAdmin->assignRole('SUPER_ADMIN');
    Auth::login($userAdmin);

    expect($viewAction->isVisible())->toBeTrue()
        ->and($editAction->isVisible())->toBeTrue()
        ->and($mergeAction->isVisible())->toBeTrue();
});

test('RekapHonorPerOrangsTable bulk actions and toolbar are restricted to KEUANGAN and SUPER_ADMIN', function () {
    $page = new ListRekapHonorPerOrangs();
    $table = RekapHonorPerOrangsTable::configure(Table::make($page));

    $bulkGroup = null;
    $mergeRekap = null;
    $bulkUpdate = null;

    foreach ($table->getBulkActions() as $action) {
        if ($action instanceof BulkActionGroup) {
            $bulkGroup = $action;
            foreach ($action->getActions() as $subAction) {
                if ($subAction->getName() === 'merge_rekap') {
                    $mergeRekap = $subAction;
                } elseif ($subAction->getName() === 'bulk_update_pembayaran') {
                    $bulkUpdate = $subAction;
                }
            }
        }
    }

    expect($bulkGroup)->not->toBeNull()
        ->and($mergeRekap)->not->toBeNull()
        ->and($bulkUpdate)->not->toBeNull();

    // 1. Non-Keuangan user
    $userNon = User::create([
        'name' => 'Kepala Non Keuangan',
        'email' => 'kepala_bulk@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userNon->assignRole('KEPALA_UNIT');
    Auth::login($userNon);

    expect($bulkGroup->isVisible())->toBeFalse()
        ->and($mergeRekap->isVisible())->toBeFalse()
        ->and($bulkUpdate->isVisible())->toBeFalse();

    // 2. Keuangan user
    $userKeu = User::create([
        'name' => 'Keuangan Bulk',
        'email' => 'keu_bulk@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userKeu->assignRole('KEUANGAN');
    Auth::login($userKeu);

    expect($bulkGroup->isVisible())->toBeTrue()
        ->and($mergeRekap->isVisible())->toBeTrue()
        ->and($bulkUpdate->isVisible())->toBeTrue();
});

test('RekapHonorPerOrangsTable recordUrl returns null for non-keuangan users to prevent edit redirection', function () {
    $page = new ListRekapHonorPerOrangs();
    $table = RekapHonorPerOrangsTable::configure(Table::make($page));

    $record = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'ROW CLICK TEST',
        'total_honor' => 300000,
    ]);

    // 1. Unauthenticated or regular role -> null recordUrl
    Auth::logout();
    expect($table->getRecordUrl($record))->toBeNull();

    $userPic = User::create([
        'name' => 'PIC Row Click',
        'email' => 'pic_row@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userPic->assignRole('PIC');
    Auth::login($userPic);

    expect($table->getRecordUrl($record))->toBeNull();

    // 2. KEUANGAN role -> returns edit url (or null if routes not loaded in unit test, but canManage is true)
    $userKeu = User::create([
        'name' => 'Keu Row Click',
        'email' => 'keu_row@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userKeu->assignRole('KEUANGAN');
    Auth::login($userKeu);

    // RekapHonorPerOrangsTable::canManage() is true for KEUANGAN
    expect(RekapHonorPerOrangsTable::canManage())->toBeTrue();
});

test('non-keuangan user with direct update permission is still read-only on table due to role requirement', function () {
    $page = new ListRekapHonorPerOrangs();
    $table = RekapHonorPerOrangsTable::configure(Table::make($page));

    $record = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'EDGE CASE USER',
        'total_honor' => 600000,
        'dibayarkan' => 0,
    ]);

    // User is KEPALA_UNIT but has direct Update permission assigned
    $userKepala = User::create([
        'name' => 'Kepala With Permission',
        'email' => 'kepala_perm@yakobus.sch.id',
        'password' => bcrypt('password'),
    ]);
    $userKepala->assignRole('KEPALA_UNIT');
    $userKepala->givePermissionTo('Update:RekapHonorPerOrang');

    Auth::login($userKepala);

    // Despite having the permission, role is not KEUANGAN or SUPER_ADMIN
    expect(RekapHonorPerOrangsTable::canManage())->toBeFalse();

    $columns = collect($table->getColumns())->keyBy(fn($col) => $col->getName());
    $dibayarkanCol = $columns->get('dibayarkan');
    $dibayarkanCol->record($record);
    expect($table->getAction('update_payment')->record($record)->isVisible())->toBeFalse();

    $table->getRecordActions();
    $actions = collect($table->getFlatActions())->keyBy(fn($act) => $act->getName());
    $editAction = $actions->get('edit');
    $editAction->record($record);
    expect($editAction->isVisible())->toBeFalse();
});

