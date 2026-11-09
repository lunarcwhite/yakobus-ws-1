<?php

use App\Filament\Resources\Organizations\Pages\ViewOrganization;
use App\Filament\Resources\Organizations\RelationManagers\ActivitiesRelationManager;
use App\Models\Organization;
use App\Models\User;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('organization');
    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization')->nullable();
        $table->string('nama_organization_full')->nullable();
        $table->string('kategori')->nullable();
        $table->decimal('anggaran_organization', 15, 2)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::dropIfExists('users');
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::dropIfExists('activity_log');
    Schema::create('activity_log', function (Blueprint $table) {
        $table->bigIncrements('id');
        $table->string('log_name')->nullable();
        $table->text('description')->nullable();
        $table->nullableMorphs('subject', 'subject');
        $table->string('event')->nullable();
        $table->nullableMorphs('causer', 'causer');
        $table->json('properties')->nullable();
        $table->uuid('batch_uuid')->nullable();
        $table->timestamps();
    });
});

test('Organization defines activities morphMany relationship', function () {
    $org = new Organization();

    expect(method_exists($org, 'activities'))->toBeTrue();
    expect($org->activities())->toBeInstanceOf(MorphMany::class);
    expect($org->activities()->getRelated())->toBeInstanceOf(Activity::class);
});

test('Organization activities relationship queries logged activities correctly', function () {
    $org = Organization::create([
        'nama_organization' => 'Unit SD Test',
        'anggaran_organization' => 500000000,
    ]);

    $user = User::create([
        'name' => 'Admin Keuangan',
        'email' => 'keuangan@test.com',
        'password' => bcrypt('password'),
    ]);

    Activity::create([
        'log_name' => 'organization',
        'description' => 'Mengubah Baseline Budget Unit "Unit SD Test" dari Rp 400.000.000 menjadi Rp 500.000.000',
        'subject_type' => Organization::class,
        'subject_id' => $org->id,
        'event' => 'updated',
        'causer_type' => User::class,
        'causer_id' => $user->id,
        'properties' => [
            'attributes' => ['anggaran_organization' => 500000000],
            'old' => ['anggaran_organization' => 400000000],
        ],
    ]);

    // Refresh and check activities
    $org->refresh();
    expect($org->activities)->not->toBeEmpty();
    expect($org->activities->where('event', 'updated')->first()->description)
        ->toBe('Mengubah Baseline Budget Unit "Unit SD Test" dari Rp 400.000.000 menjadi Rp 500.000.000');
    expect($org->activities->where('event', 'updated')->first()->causer->name)
        ->toBe('Admin Keuangan');
});

test('ActivitiesRelationManager resolves activities relationship for Organization without throwing Call to undefined method', function () {
    $org = Organization::create([
        'nama_organization' => 'Unit SMP Test',
        'anggaran_organization' => 300000000,
    ]);

    Activity::create([
        'log_name' => 'organization',
        'description' => 'Mengubah Unit "Unit SMP Test": Baseline Budget Unit dari Rp 200.000.000 menjadi Rp 300.000.000',
        'subject_type' => Organization::class,
        'subject_id' => $org->id,
        'event' => 'updated',
        'properties' => [
            'attributes' => ['anggaran_organization' => 300000000],
            'old' => ['anggaran_organization' => 200000000],
        ],
    ]);

    // Instantiate ActivitiesRelationManager
    $manager = new ActivitiesRelationManager();
    $manager->ownerRecord = $org;

    // Prior to fix, calling $manager->getRelationship() or accessing activities threw:
    // Call to undefined method App\Models\Organization::activities()
    $relationship = $manager->getRelationship();

    expect($relationship)->toBeInstanceOf(MorphMany::class);
    expect($relationship->count())->toBeGreaterThanOrEqual(1);

    // Build the table instance to verify columns and readability configuration
    $table = $manager->table(Table::make($manager));
    expect($table->getColumn('description'))->not->toBeNull();
    expect($table->getColumn('causer.name'))->not->toBeNull();
    expect($table->getColumn('created_at'))->not->toBeNull();
});

