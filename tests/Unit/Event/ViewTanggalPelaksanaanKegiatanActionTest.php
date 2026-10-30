<?php

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan;
use App\Models\ApprovalProposal;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->string('nama_kegiatan')->nullable();
        $table->timestamps();
    });

    \Illuminate\Support\Facades\Cache::forget('holiday_dates_array');

    Schema::dropIfExists('pj_holidays');
    Schema::create('pj_holidays', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->date('start_date');
        $table->date('end_date');
        $table->text('description')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('approval_proposal');
    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedTinyInteger('status_approved')->default(0);
        $table->timestamp('stamp_diajukan_ke_kepala_unit')->nullable();
        $table->timestamp('stamp_diapprove_kepala_unit')->nullable();
        $table->timestamps();
    });

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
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

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }
});

function getSubmitEventUnitAction(): \Filament\Actions\Action
{
    $page = new ViewTanggalPelaksanaanKegiatan();
    $reflection = new \ReflectionMethod(ViewTanggalPelaksanaanKegiatan::class, 'getHeaderActions');
    $reflection->setAccessible(true);
    $actions = $reflection->invoke($page);

    $action = collect($actions)
        ->flatMap(fn ($action) => $action instanceof \Filament\Actions\ActionGroup ? array_values($action->getFlatActions()) : [$action])
        ->first(fn ($action) => $action->getName() === 'submit_event_unit');
    expect($action)->not->toBeNull();

    return $action;
}

test('submit_event_unit action is NOT visible and does NOT crash when record has null approvalProposal for UNIT user', function () {
    $unitUser = User::create([
        'name' => 'Unit User',
        'email' => 'unit@test.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::firstOrCreate(['name' => 'UNIT', 'guard_name' => 'web']);
    $unitUser->assignRole($role);
    $this->actingAs($unitUser);

    $record = TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event Without Proposal']);

    $action = getSubmitEventUnitAction();
    $action->record($record);

    // Prior to fix, this threw: Attempt to read property "status_approval" on null
    expect($action->isVisible())->toBeFalse();
});

test('submit_event_unit action is NOT visible if user does not have UNIT role', function () {
    $picUser = User::create([
        'name' => 'PIC User',
        'email' => 'pic@test.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    $picUser->assignRole($role);
    $this->actingAs($picUser);

    $record = TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event With Proposal']);
    ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $record->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        'stamp_diajukan_ke_kepala_unit' => Carbon::now()->subDays(10),
    ]);

    $action = getSubmitEventUnitAction();
    $action->record($record);

    expect($action->isVisible())->toBeFalse();
});

test('submit_event_unit action is NOT visible if status_approved is not DIAJUKAN', function () {
    $unitUser = User::create([
        'name' => 'Unit User 2',
        'email' => 'unit2@test.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::firstOrCreate(['name' => 'UNIT', 'guard_name' => 'web']);
    $unitUser->assignRole($role);
    $this->actingAs($unitUser);

    $record = TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Approved Event']);
    ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $record->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        'stamp_diajukan_ke_kepala_unit' => Carbon::now()->subDays(10),
    ]);

    $action = getSubmitEventUnitAction();
    $action->record($record);

    expect($action->isVisible())->toBeFalse();
});

test('submit_event_unit action is NOT visible if stamp_diajukan_ke_kepala_unit is within SLA 5 workdays', function () {
    $unitUser = User::create([
        'name' => 'Unit User 3',
        'email' => 'unit3@test.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::firstOrCreate(['name' => 'UNIT', 'guard_name' => 'web']);
    $unitUser->assignRole($role);
    $this->actingAs($unitUser);

    $record = TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Recent Event']);
    ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $record->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        'stamp_diajukan_ke_kepala_unit' => Carbon::now()->subDay(), // only 1 day ago
    ]);

    $action = getSubmitEventUnitAction();
    $action->record($record);

    expect($action->isVisible())->toBeFalse();
});

test('submit_event_unit action IS visible if UNIT user and DIAJUKAN and past SLA 5 workdays', function () {
    $unitUser = User::create([
        'name' => 'Unit User 4',
        'email' => 'unit4@test.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::firstOrCreate(['name' => 'UNIT', 'guard_name' => 'web']);
    $unitUser->assignRole($role);
    $this->actingAs($unitUser);

    $record = TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Overdue Event']);
    ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $record->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
        'stamp_diajukan_ke_kepala_unit' => Carbon::now()->subDays(14), // well past 5 workdays
    ]);

    $action = getSubmitEventUnitAction();
    $action->record($record);

    expect($action->isVisible())->toBeTrue();
});
