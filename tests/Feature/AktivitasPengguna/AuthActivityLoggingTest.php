<?php

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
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

    Schema::dropIfExists('user_organization');
    Schema::create('user_organization', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_user');
        $table->unsignedBigInteger('id_organization');
        $table->timestamps();
    });

    Schema::dropIfExists('users');
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password')->nullable();
        $table->timestamps();
    });
});

it('logs successful user login event', function () {
    $user = User::create([
        'name' => 'Budi Staf',
        'email' => 'budi@example.com',
    ]);

    event(new Login('web', $user, false));

    $activity = Activity::where('log_name', 'auth')
        ->where('event', 'login')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($user->id);
    expect($activity->causer_type)->toBe(User::class);
    expect($activity->description)->toContain('User login: Budi Staf');
    expect($activity->properties['guard'])->toBe('web');
    expect($activity->properties['ip_address'])->not->toBeEmpty();
});

it('logs user logout event', function () {
    $user = User::create([
        'name' => 'Siti Kepala Unit',
        'email' => 'siti@example.com',
    ]);

    event(new Logout('web', $user));

    $activity = Activity::where('log_name', 'auth')
        ->where('event', 'logout')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($user->id);
    expect($activity->description)->toContain('User logout: Siti Kepala Unit');
});

it('logs failed login attempt event with email and metadata', function () {
    event(new Failed('web', null, ['email' => 'hacker@example.com', 'password' => 'secret123']));

    $activity = Activity::where('log_name', 'auth')
        ->where('event', 'login_failed')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBeNull();
    expect($activity->description)->toContain('Percobaan login gagal untuk: hacker@example.com');
    expect($activity->properties['attempted_email'])->toBe('hacker@example.com');
    expect($activity->properties)->not->toHaveKey('password');
});
