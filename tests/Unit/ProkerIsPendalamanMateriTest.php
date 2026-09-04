<?php

use App\Filament\Resources\ProkerIsPendalamanMateris\ProkerIsPendalamanMateriResource;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\ProkerIsPendalamanMateri;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Utils\Budget\SisaBudgetHelper;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('proker_is_pendalaman_materis');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('user_organization');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('model_has_roles');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('users');
    Schema::dropIfExists('activity_log');

    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->timestamps();
    });

    Schema::create('activity_log', function (Blueprint $table) {
        $table->id();
        $table->string('log_name')->nullable();
        $table->text('description');
        $table->nullableMorphs('subject', 'subject');
        $table->nullableMorphs('causer', 'causer');
        $table->json('properties')->nullable();
        $table->uuid('batch_uuid')->nullable();
        $table->string('event')->nullable();
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(0);
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization')->nullable();
        $table->string('nama_organization_full')->nullable();
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->default('web');
        $table->timestamps();
    });

    Schema::create('model_has_roles', function (Blueprint $table) {
        $table->unsignedBigInteger('role_id');
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->primary(['role_id', 'model_id', 'model_type']);
    });

    Schema::create('user_organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_user');
        $table->unsignedBigInteger('id_organization');
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->string('status_approval')->nullable();
        $table->string('status_input_project')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('proker_is_pendalaman_materis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->unique();
        $table->timestamps();
    });
});

test('ProkerIsPendalamanMateri belongs to ProgramKerja and ProgramKerja has one ProkerIsPendalamanMateri', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => 1]);
    $org = Organization::create(['nama_organization' => 'SMP']);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Pendalaman Materi UN SMP',
    ]);

    $prokerPM = ProkerIsPendalamanMateri::create([
        'id_program_kerja' => $proker->id,
    ]);

    expect($prokerPM->programKerja)->not->toBeNull()
        ->and($prokerPM->programKerja->id)->toBe($proker->id)
        ->and($proker->prokerIsPendalamanMateri)->not->toBeNull()
        ->and($proker->prokerIsPendalamanMateri->id)->toBe($prokerPM->id);

    // Test whereHas query
    $found = ProgramKerja::whereHas('prokerIsPendalamanMateri')->pluck('id')->toArray();
    expect($found)->toContain($proker->id);
});

test('ActiveTahunPelajaranScope filters ProkerIsPendalamanMateri by active school year', function () {
    $tpActive = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => 1]);
    $tpOld = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => 0]);

    $org = Organization::create(['nama_organization' => 'SMP']);

    $prokerActive = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tpActive->id,
        'nama_program_kerja' => 'Pendalaman Materi 2025/2026',
    ]);

    $prokerOld = ProgramKerja::withoutGlobalScopes()->create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tpOld->id,
        'nama_program_kerja' => 'Pendalaman Materi 2024/2025',
    ]);

    $pmActive = ProkerIsPendalamanMateri::create(['id_program_kerja' => $prokerActive->id]);
    $pmOld = ProkerIsPendalamanMateri::withoutGlobalScopes()->create(['id_program_kerja' => $prokerOld->id]);

    $scopedRecords = ProkerIsPendalamanMateri::pluck('id')->toArray();
    expect($scopedRecords)->toContain($pmActive->id)
        ->and($scopedRecords)->not->toContain($pmOld->id);

    $allRecords = ProkerIsPendalamanMateri::withoutGlobalScopes()->pluck('id')->toArray();
    expect($allRecords)->toContain($pmActive->id)
        ->and($allRecords)->toContain($pmOld->id);
});

test('HasRecordAccessControl and QueryUtils scope ProkerIsPendalamanMateri table and route binding to user organizations', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => 1]);

    $orgA = Organization::create(['nama_organization' => 'SMP']);
    $orgB = Organization::create(['nama_organization' => 'SMA']);

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole(\Spatie\Permission\Models\Role::create(['name' => 'KEPALA_UNIT']));
    $userA->organizations()->attach($orgA->id);

    $prokerA = ProgramKerja::create([
        'id_organization' => $orgA->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'PM SMP',
    ]);

    $prokerB = ProgramKerja::create([
        'id_organization' => $orgB->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'PM SMA',
    ]);

    $pmA = ProkerIsPendalamanMateri::create(['id_program_kerja' => $prokerA->id]);
    $pmB = ProkerIsPendalamanMateri::create(['id_program_kerja' => $prokerB->id]);

    Auth::login($userA);

    // Route binding query check
    $queryRoute = ProkerIsPendalamanMateriResource::getRecordRouteBindingEloquentQuery();
    expect((clone $queryRoute)->where('proker_is_pendalaman_materis.id', $pmA->id)->exists())->toBeTrue()
        ->and((clone $queryRoute)->where('proker_is_pendalaman_materis.id', $pmB->id)->exists())->toBeFalse();

    // Table query check (with QueryUtils access control)
    $tableQuery = QueryUtils::applyAccessControl(ProkerIsPendalamanMateri::query(), 'programKerja');
    expect((clone $tableQuery)->where('proker_is_pendalaman_materis.id', $pmA->id)->exists())->toBeTrue()
        ->and((clone $tableQuery)->where('proker_is_pendalaman_materis.id', $pmB->id)->exists())->toBeFalse();
});

test('SisaBudgetHelper resolves proker id for pendalaman materi by organization', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => 1]);
    $org = Organization::create(['nama_organization' => 'SMP']);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Pendalaman Materi SMP',
    ]);

    ProkerIsPendalamanMateri::create(['id_program_kerja' => $proker->id]);

    expect(SisaBudgetHelper::resolveProkerIdForPendalamanMateri($org->id))->toBe($proker->id);
    expect(SisaBudgetHelper::resolveProkerIdForPendalamanMateri(99999))->toBeNull();
});
