<?php

use App\Jobs\FixDataWs2Job;
use App\Jobs\SyncHonorWs2Job;
use App\Models\User;
use App\Services\Honor\Ws2HonorFixDataService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('notifications')) {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }
});

test('Queue looping event listener ensures max_execution_time is set to 0 in console', function () {
    @ini_set('max_execution_time', '600');
    expect(ini_get('max_execution_time'))->toBe('600');

    // Trigger the looping event
    Event::dispatch(new Looping('sync', 'default'));

    expect((int) ini_get('max_execution_time'))->toBe(0);
});

test('FixDataWs2Job resets max_execution_time to 0 after execution in console', function () {
    $user = User::create([
        'name' => 'Worker Test User',
        'email' => 'worker_test@yakobus.sch.id',
    ]);

    $mockService = Mockery::mock(Ws2HonorFixDataService::class);
    $mockService->shouldReceive('importByMonitoringIds')->andReturn(1);

    // Artificially set max_execution_time before running job
    @ini_set('max_execution_time', '600');

    $job = new FixDataWs2Job($user->id, [
        'ekskur' => ['uuid-1'],
    ]);

    $job->handle($mockService);

    expect((int) ini_get('max_execution_time'))->toBe(0);
});

test('SyncHonorWs2Job resets max_execution_time to 0 after execution in console', function () {
    $user = User::create([
        'name' => 'Worker Test User 2',
        'email' => 'worker_test2@yakobus.sch.id',
    ]);

    Http::fake([
        '*/laporan-kehadiran-*' => Http::response(['data' => []], 200),
    ]);

    // Ensure required tables for SyncHonorWs2Job exist if query runs
    if (! Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }

    // Artificially set max_execution_time before running job
    @ini_set('max_execution_time', '180');

    $job = new SyncHonorWs2Job($user->id);

    try {
        $job->handle();
    } catch (\Throwable $e) {
        // Even if an error or incomplete DB occurs, finally block must execute
    }

    expect((int) ini_get('max_execution_time'))->toBe(0);
});
