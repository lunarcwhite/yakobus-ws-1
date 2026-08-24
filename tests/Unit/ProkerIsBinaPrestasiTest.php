<?php

use App\Filament\Resources\ProkerIsBinaPrestasis\ProkerIsBinaPrestasiResource;
use App\Models\Bidang;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\ProkerIsBinaPrestasi;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('proker_is_bina_prestasis');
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

    Schema::create('proker_is_bina_prestasis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->unique();
        $table->timestamps();
    });
});

test('ProkerIsBinaPrestasi belongs to ProgramKerja and ProgramKerja has one ProkerIsBinaPrestasi', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => 1]);
    $org = Organization::create(['nama_organization' => 'SMP']);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Bina Prestasi Olimpiade Sains SMP',
    ]);

    $prokerBinpres = ProkerIsBinaPrestasi::create([
        'id_program_kerja' => $proker->id,
    ]);

    expect($prokerBinpres->programKerja)->not->toBeNull()
        ->and($prokerBinpres->programKerja->id)->toBe($proker->id)
        ->and($proker->prokerIsBinaPrestasi)->not->toBeNull()
        ->and($proker->prokerIsBinaPrestasi->id)->toBe($prokerBinpres->id);

    // Test whereHas query
    $found = ProgramKerja::whereHas('prokerIsBinaPrestasi')->pluck('id')->toArray();
    expect($found)->toContain($proker->id);
});

test('ActiveTahunPelajaranScope filters ProkerIsBinaPrestasi by active school year', function () {
    $tpActive = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => 1]);
    $tpOld = TahunPelajaran::create(['tahun_pelajaran' => '2024/2025', 'is_active' => 0]);

    $org = Organization::create(['nama_organization' => 'SMP']);

    $prokerActive = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tpActive->id,
        'nama_program_kerja' => 'Bina Prestasi 2025/2026',
    ]);

    $prokerOld = ProgramKerja::withoutGlobalScopes()->create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tpOld->id,
        'nama_program_kerja' => 'Bina Prestasi 2024/2025',
    ]);

    $binpresActive = ProkerIsBinaPrestasi::create(['id_program_kerja' => $prokerActive->id]);
    $binpresOld = ProkerIsBinaPrestasi::withoutGlobalScopes()->create(['id_program_kerja' => $prokerOld->id]);

    $scopedRecords = ProkerIsBinaPrestasi::pluck('id')->toArray();
    expect($scopedRecords)->toContain($binpresActive->id)
        ->and($scopedRecords)->not->toContain($binpresOld->id);

    $allRecords = ProkerIsBinaPrestasi::withoutGlobalScopes()->pluck('id')->toArray();
    expect($allRecords)->toContain($binpresActive->id)
        ->and($allRecords)->toContain($binpresOld->id);
});

test('HasRecordAccessControl and QueryUtils scope ProkerIsBinaPrestasi table and route binding to user organizations', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => 1]);

    $orgA = Organization::create(['nama_organization' => 'SMP']);
    $orgB = Organization::create(['nama_organization' => 'SMA']);

    $userA = User::create(['name' => 'Kepala SMP', 'email' => 'smp@yakobus.sch.id', 'password' => bcrypt('password')]);
    $userA->assignRole(\Spatie\Permission\Models\Role::create(['name' => 'KEPALA_UNIT']));
    $userA->organizations()->attach($orgA->id);

    $prokerA = ProgramKerja::create([
        'id_organization' => $orgA->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Binpres SMP',
    ]);

    $prokerB = ProgramKerja::create([
        'id_organization' => $orgB->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Binpres SMA',
    ]);

    $binpresA = ProkerIsBinaPrestasi::create(['id_program_kerja' => $prokerA->id]);
    $binpresB = ProkerIsBinaPrestasi::create(['id_program_kerja' => $prokerB->id]);

    Auth::login($userA);

    // Route binding query check
    $queryRoute = ProkerIsBinaPrestasiResource::getRecordRouteBindingEloquentQuery();
    expect((clone $queryRoute)->where('proker_is_bina_prestasis.id', $binpresA->id)->exists())->toBeTrue()
        ->and((clone $queryRoute)->where('proker_is_bina_prestasis.id', $binpresB->id)->exists())->toBeFalse();

    // Table query check (with QueryUtils access control)
    $tableQuery = QueryUtils::applyAccessControl(ProkerIsBinaPrestasi::query(), 'programKerja');
    expect((clone $tableQuery)->where('proker_is_bina_prestasis.id', $binpresA->id)->exists())->toBeTrue()
        ->and((clone $tableQuery)->where('proker_is_bina_prestasis.id', $binpresB->id)->exists())->toBeFalse();
});
