<?php

use App\Filament\Resources\ApprovalProgramKerjas\Tables\ApprovalProgramKerjasTable;
use App\Filament\Resources\ApprovalProgramKerjaPLHS\Tables\ApprovalProgramKerjaPLHSTable;
use App\Models\Organization;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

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

    if (!Schema::hasTable('tanggal_terakhir_approval_plh')) {
        Schema::create('tanggal_terakhir_approval_plh', function (Blueprint $table) {
            $table->id();
            $table->dateTime('tanggal')->nullable();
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

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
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

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->integer('status_approval')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja_investasis')) {
        Schema::create('program_kerja_investasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
});

test('ApprovalProgramKerjasTable defines informative empty state with heading, description, icon and PLH back action', function () {
    $plhUser = User::create(['name' => 'PLH User', 'email' => 'plh@test.com']);
    $plhUser->assignRole('PLH');

    Auth::login($plhUser);

    $page = new \App\Filament\Resources\ApprovalProgramKerjas\Pages\ListApprovalProgramKerjas();
    $table = Table::make($page);
    $configuredTable = ApprovalProgramKerjasTable::configure($table);

    // Assert empty state heading
    expect($configuredTable->getEmptyStateHeading())
        ->toBe('Tidak Ada Project yang Perlu Direview');

    // Assert empty state description
    expect($configuredTable->getEmptyStateDescription())
        ->toBe('Anda sudah mengulas semua project atau belum ada pengajuan baru yang membutuhkan persetujuan.');

    // Assert empty state icon
    expect($configuredTable->getEmptyStateIcon())
        ->toBe('heroicon-o-check-circle');

    // Assert empty state actions exist
    $actions = $configuredTable->getEmptyStateActions();
    expect($actions)->toBeArray()
        ->and(count($actions))->toBeGreaterThanOrEqual(1);

    /** @var Action $kembaliAction */
    $kembaliAction = collect($actions)->first(fn($action) => $action->getName() === 'kembaliKePlh');
    expect($kembaliAction)->not->toBeNull()
        ->and($kembaliAction->getLabel())->toBe('Kembali ke Unit Approval');

    // Assert visibility for PLH
    expect($kembaliAction->isVisible())->toBeTrue();

    // Assert target URL
    expect($kembaliAction->getUrl())
        ->toBe(route('filament.admin.resources.approval-program-kerja-p-l-h-s.index'));

    // Assert visibility for non-PLH user
    $kuUser = User::create(['name' => 'KU User', 'email' => 'ku@test.com']);
    $kuUser->assignRole('KEPALA_UNIT');
    Auth::login($kuUser);

    expect($kembaliAction->isVisible())->toBeFalse();
});

test('ApprovalProgramKerjaPLHSTable defines empty state and lihatProker tooltip reacts to belum_diapprove_count', function () {
    $plhUser = User::create(['name' => 'PLH User 2', 'email' => 'plh2@test.com']);
    $plhUser->assignRole('PLH');
    Auth::login($plhUser);

    $page = new \App\Filament\Resources\ApprovalProgramKerjaPLHS\Pages\ListApprovalProgramKerjaPLHS();
    $table = Table::make($page);
    $configuredTable = ApprovalProgramKerjaPLHSTable::configure($table);

    // Assert table empty state
    expect($configuredTable->getEmptyStateHeading())
        ->toBe('Tidak Ada Data Unit');
    expect($configuredTable->getEmptyStateDescription())
        ->toBe('Tidak ditemukan unit atau divisi yang sesuai.');
    expect($configuredTable->getEmptyStateIcon())
        ->toBe('heroicon-o-building-office-2');

    // Assert record actions contain lihatProker
    $configuredTable->getRecordActions();
    $actions = $configuredTable->getFlatActions();
    $lihatProkerAction = collect($actions)->first(fn($action) => $action->getName() === 'lihatProker');
    expect($lihatProkerAction)->not->toBeNull();
    expect($lihatProkerAction->getLabel())->toBe('Lihat Project untuk Approval');

    // Test closure tooltip when belum_diapprove_count == 0
    $orgZero = new Organization(['nama_organization' => 'Unit SD']);
    $orgZero->id = 10;
    $orgZero->belum_diapprove_count = 0;
    $lihatProkerAction->record($orgZero);

    expect($lihatProkerAction->getTooltip())
        ->toBe('Semua project unit ini telah diulas');

    // Test closure tooltip when belum_diapprove_count > 0
    $orgPending = new Organization(['nama_organization' => 'Unit SMP']);
    $orgPending->id = 11;
    $orgPending->belum_diapprove_count = 3;
    $lihatProkerAction->record($orgPending);

    expect($lihatProkerAction->getTooltip())
        ->toBe('Lihat project yang menunggu persetujuan');

    // Test closure tooltip when belum_diapprove_count is null
    $orgNull = new Organization(['nama_organization' => 'Unit SMA']);
    $orgNull->id = 12;
    $orgNull->belum_diapprove_count = null;
    $lihatProkerAction->record($orgNull);

    expect($lihatProkerAction->getTooltip())
        ->toBe('Semua project unit ini telah diulas');

    // Test URL generation
    expect($lihatProkerAction->getUrl())
        ->toBe(route('filament.admin.resources.approval-program-kerjas.index', [
            'filters' => ['id_organization' => ['value' => 12]]
        ]));
});

test('ApprovalProgramKerjaPLHSTable displays synchronized Plafon Unit matching organization baseline', function () {
    $plhUser = User::create(['name' => 'PLH Tester', 'email' => 'plh_tester@test.com']);
    $plhUser->assignRole('PLH');
    Auth::login($plhUser);

    $page = new \App\Filament\Resources\ApprovalProgramKerjaPLHS\Pages\ListApprovalProgramKerjaPLHS();
    $table = Table::make($page);
    $configuredTable = ApprovalProgramKerjaPLHSTable::configure($table);

    $ref = new \ReflectionProperty(\Filament\Resources\Pages\ListRecords::class, 'table');
    $ref->setAccessible(true);
    $ref->setValue($page, $configuredTable);

    $columns = $configuredTable->getColumns();
    $plafonColumn = $columns['anggaran_organization'] ?? null;

    expect($plafonColumn)->not->toBeNull();
    expect($plafonColumn->getLabel())->toBe('Plafon Unit');
    expect($plafonColumn->getTooltip())->toBe('Nilai plafon / baseline anggaran unit saat ini (master unit dan penyesuaian approval proposal/anggaran tambahan).');

    // Test with active organization that has baseline set (e.g., MMP with 412,930,000)
    $orgWithBaseline = new Organization([
        'nama_organization' => 'Unit MMP',
        'anggaran_organization' => 412930000,
    ]);
    $orgWithBaseline->id = 8;
    $plafonColumn->record($orgWithBaseline);

    expect((float) $plafonColumn->getState())->toBe(412930000.0);

    // Test with organization that has zero baseline (fallback to 0 or design budget)
    $orgZero = new Organization([
        'nama_organization' => 'Unit Baru',
        'anggaran_organization' => 0,
    ]);
    $orgZero->id = 99;
    $plafonColumn->record($orgZero);

    expect((float) $plafonColumn->getState())->toBe(0.0);
});
