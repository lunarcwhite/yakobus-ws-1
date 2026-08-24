<?php

use App\Models\ActivityLogSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('activity_log_settings');
    Schema::create('activity_log_settings', function (Blueprint $table) {
        $table->bigIncrements('id');
        $table->string('subject_type')->unique();
        $table->json('events')->nullable();
        $table->boolean('enabled')->default(true);
        $table->timestamps();
    });

    ActivityLogSetting::flushCache();
});

it('defaults to enabled when no setting exists for model', function () {
    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\PengajuanHonor'))->toBeTrue();
    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\PengajuanHonor', 'created'))->toBeTrue();
    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\PengajuanHonor', 'deleted'))->toBeTrue();
});

it('disables logging when model setting enabled is false', function () {
    ActivityLogSetting::create([
        'subject_type' => 'App\Models\PengajuanHonor',
        'enabled' => false,
    ]);

    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\PengajuanHonor'))->toBeFalse();
    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\PengajuanHonor', 'created'))->toBeFalse();
});

it('restricts logging to specific events when configured', function () {
    ActivityLogSetting::create([
        'subject_type' => 'App\Models\PengajuanHonor',
        'events' => ['created', 'deleted'],
        'enabled' => true,
    ]);

    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\PengajuanHonor', 'created'))->toBeTrue();
    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\PengajuanHonor', 'deleted'))->toBeTrue();
    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\PengajuanHonor', 'updated'))->toBeFalse();
});

it('matches model by class basename or full namespace', function () {
    ActivityLogSetting::create([
        'subject_type' => 'App\Models\PengajuanHonor',
        'enabled' => false,
    ]);

    expect(ActivityLogSetting::isModelLoggingEnabled('PengajuanHonor'))->toBeFalse();
    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\PengajuanHonor'))->toBeFalse();
});

it('automatically flushes and refreshes cache on save and delete', function () {
    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\MasterFee'))->toBeTrue();

    $setting = ActivityLogSetting::create([
        'subject_type' => 'App\Models\MasterFee',
        'enabled' => false,
    ]);

    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\MasterFee'))->toBeFalse();

    $setting->delete();

    expect(ActivityLogSetting::isModelLoggingEnabled('App\Models\MasterFee'))->toBeTrue();
});
