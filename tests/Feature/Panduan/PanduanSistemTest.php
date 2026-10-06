<?php

use App\Filament\Pages\Panduan\PanduanSistem;
use App\Models\User;
use App\Services\Panduan\PanduanRegistry;
use App\Utils\Help\ContextualHelpAction;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;


beforeEach(function () {
    Model::unguard();
    Cache::flush();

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
            $table->index(['model_id', 'model_type']);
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
        });
    }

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

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }
});

test('it can be accessed by authenticated user and mounts default topic', function () {
    $user = User::create([
        'name' => 'Guru Pengusul',
        'email' => 'guru@example.com',
    ]);
    Auth::login($user);

    expect(PanduanSistem::canAccess())->toBeTrue();

    Livewire::test(PanduanSistem::class)
        ->assertSuccessful()
        ->assertSee('Pusat Panduan & Bantuan Sistem')
        ->assertSee('Fase 1: Desain Program Kerja')
        ->assertSet('activeTopicKey', 'fase-desain');
});

test('it switches active topic smoothly via selectTopic', function () {
    $user = User::create([
        'name' => 'PIC Kegiatan',
        'email' => 'pic@example.com',
    ]);
    Auth::login($user);

    Livewire::test(PanduanSistem::class)
        ->call('selectTopic', 'fase-persiapan')
        ->assertSet('activeTopicKey', 'fase-persiapan')
        ->assertSee('Fase 3: Persiapan & Pencairan Anggaran')
        ->assertSee('Poin-Poin Kunci & Aturan Utama')
        ->assertDispatched('topic-changed', topic: 'fase-persiapan');
});

test('it filters topics by search keyword and category', function () {
    $user = User::create([
        'name' => 'Staf Finance',
        'email' => 'finance@example.com',
    ]);
    Auth::login($user);

    // Filter by search
    $searchTest = Livewire::test(PanduanSistem::class)
        ->set('search', 'defisit')
        ->assertSee('Alur & Pengelolaan Defisit Anggaran');
    expect($searchTest->instance()->topics)->toHaveKey('defisit')
        ->not->toHaveKey('fase-desain');

    // Filter by category
    $categoryTest = Livewire::test(PanduanSistem::class)
        ->call('setCategory', 'anggaran')
        ->assertSet('category', 'anggaran')
        ->assertSee('Alur Penerimaan Kas Masuk (Cash In)')
        ->assertSee('Pengajuan & Approval Laporan Honor');
    expect($categoryTest->instance()->topics)->toHaveKey('cash-in')
        ->not->toHaveKey('fase-desain');
});

test('it resets filters properly', function () {
    $user = User::create([
        'name' => 'Admin User',
        'email' => 'admin@example.com',
    ]);
    Auth::login($user);

    Livewire::test(PanduanSistem::class)
        ->set('search', 'honor')
        ->set('category', 'anggaran')
        ->set('role', 'KEUANGAN')
        ->call('resetFilters')
        ->assertSet('search', '')
        ->assertSet('category', 'all')
        ->assertSet('role', 'all');
});

test('contextual help action generates valid action and modal content', function () {
    $action = ContextualHelpAction::make('fase-persiapan');

    expect($action)->toBeInstanceOf(Action::class)
        ->and($action->getName())->toBe('panduan_fase_persiapan')
        ->and($action->getLabel())->toBe('Panduan Fase 3')
        ->and($action->getModalHeading())->toBe('Fase 3: Persiapan & Pencairan Anggaran');
});
