<?php

use App\Models\Organization;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('activity_log');
    Schema::create('activity_log', function (Blueprint $table) {
        $table->bigIncrements('id');
        $table->string('log_name')->nullable();
        $table->text('description');
        $table->nullableMorphs('subject', 'subject');
        $table->nullableMorphs('causer', 'causer');
        $table->string('event')->nullable();
        $table->json('properties')->nullable();
        $table->uuid('batch_uuid')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('organization');
    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->decimal('anggaran_organization', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::dropIfExists('users');
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamps();
    });
});

it('cleans up general activity logs older than 90 days while preserving recent logs', function () {
    $now = Carbon::parse('2026-08-24 10:00:00');
    Carbon::setTestNow($now);

    // Old general log (100 days old) -> Should be deleted
    $oldAuthLog = Activity::create([
        'log_name' => 'auth',
        'description' => 'User login',
        'created_at' => $now->copy()->subDays(100),
        'updated_at' => $now->copy()->subDays(100),
    ]);

    // Recent general log (10 days old) -> Should be kept
    $recentAuthLog = Activity::create([
        'log_name' => 'auth',
        'description' => 'User login recent',
        'created_at' => $now->copy()->subDays(10),
        'updated_at' => $now->copy()->subDays(10),
    ]);

    $this->artisan('activitylog:clean-safe')
        ->expectsOutputToContain('Berhasil membersihkan 1 record activity log umum.')
        ->assertSuccessful();

    expect(Activity::find($oldAuthLog->id))->toBeNull();
    expect(Activity::find($recentAuthLog->id))->not->toBeNull();

    Carbon::setTestNow();
});

it('permanently preserves Organization activity logs even when older than 90 days', function () {
    $now = Carbon::parse('2026-08-24 10:00:00');
    Carbon::setTestNow($now);

    $org = Organization::create(['nama_organization' => 'Unit SMA Yakobus']);

    // Old organization log (200 days old) -> MUST BE PRESERVED PERMANENTLY
    $oldOrgLog = Activity::create([
        'log_name' => 'organization',
        'description' => 'Mengubah Unit "Unit SMA Yakobus": Baseline Budget Unit dari Rp 50.000.000 menjadi Rp 60.000.000',
        'subject_type' => Organization::class,
        'subject_id' => $org->id,
        'event' => 'updated',
        'created_at' => $now->copy()->subDays(200),
        'updated_at' => $now->copy()->subDays(200),
    ]);

    // Old general log (120 days old) -> Should be deleted
    $oldGeneralLog = Activity::create([
        'log_name' => 'fee_transport',
        'description' => 'Menambah Fee Transport',
        'created_at' => $now->copy()->subDays(120),
        'updated_at' => $now->copy()->subDays(120),
    ]);

    $this->artisan('activitylog:clean-safe')
        ->expectsOutputToContain('Berhasil membersihkan 1 record activity log umum.')
        ->expectsOutputToContain('Proteksi Permanen: 1 record log Organization tetap dipertahankan utuh untuk audit historis.')
        ->assertSuccessful();

    // Verify Organization log is NOT deleted
    expect(Activity::find($oldOrgLog->id))->not->toBeNull();
    expect(Activity::find($oldOrgLog->id)->description)->toContain('Baseline Budget Unit');

    // Verify general log is deleted
    expect(Activity::find($oldGeneralLog->id))->toBeNull();

    Carbon::setTestNow();
});

it('supports custom days retention option while still protecting Organization logs', function () {
    $now = Carbon::parse('2026-08-24 10:00:00');
    Carbon::setTestNow($now);

    $org = Organization::create(['nama_organization' => 'Unit SMP Yakobus']);

    // 40 days old org log -> Should be preserved
    $orgLog = Activity::create([
        'log_name' => 'organization',
        'description' => 'Mengubah Unit "Unit SMP Yakobus": Jumlah Siswa dari 100 menjadi 120',
        'subject_type' => Organization::class,
        'subject_id' => $org->id,
        'created_at' => $now->copy()->subDays(40),
        'updated_at' => $now->copy()->subDays(40),
    ]);

    // 40 days old general log -> Should be deleted when --days=30
    $generalLog = Activity::create([
        'log_name' => 'item_anggaran',
        'description' => 'Menambah Item Anggaran',
        'created_at' => $now->copy()->subDays(40),
        'updated_at' => $now->copy()->subDays(40),
    ]);

    $this->artisan('activitylog:clean-safe', ['--days' => 30])
        ->expectsOutputToContain('Berhasil membersihkan 1 record activity log umum.')
        ->assertSuccessful();

    expect(Activity::find($orgLog->id))->not->toBeNull();
    expect(Activity::find($generalLog->id))->toBeNull();

    Carbon::setTestNow();
});
