<?php

use App\Models\User;
use App\Filament\Pages\SystemUpdates\ApaYangBaru;
use App\Filament\Pages\SystemUpdates\KelolaPembaruan;
use App\Services\SystemUpdates\SystemUpdateService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Livewire\Livewire;
use Database\Seeders\HistoricalSystemUpdatesSeeder;

beforeEach(function () {
    Model::unguard();
    Cache::flush();
    Schema::create('users', function (Blueprint $table) {
        $table->id(); $table->string('name'); $table->string('email'); $table->timestamp('email_verified_at')->nullable(); $table->string('password'); $table->rememberToken(); $table->timestamps();
    });
    Schema::create('roles', function (Blueprint $table) {
        $table->id(); $table->string('name'); $table->string('guard_name'); $table->timestamps();
    });
    Schema::create('model_has_roles', function (Blueprint $table) {
        $table->unsignedBigInteger('role_id'); $table->string('model_type'); $table->unsignedBigInteger('model_id');
    });
    (require database_path('migrations/2026_11_12_100000_create_system_updates_tables.php'))->up();
    (require database_path('migrations/2026_11_12_120000_create_system_update_release_imports_table.php'))->up();
    $this->admin = User::factory()->create();
    $this->finance = User::factory()->create();
    $this->pic = User::factory()->create();
    foreach (['SUPER_ADMIN' => $this->admin, 'KEUANGAN' => $this->finance, 'PIC' => $this->pic] as $role => $user) {
        $record = Role::create(['name' => $role, 'guard_name' => 'web']);
        $user->roles()->attach($record);
        $user->unsetRelation('roles');
    }
    $this->service = app(SystemUpdateService::class);
    $this->data = ['title' => 'Filter baru', 'category' => 'feature', 'module' => 'Anggaran', 'summary' => 'Ringkasan', 'content' => 'Cara menggunakan', 'important' => false, 'all_roles' => false, 'roles' => ['KEUANGAN'], 'guide_key' => null, 'feature_key' => null, 'substantive' => true, 'publish_at' => now()->subMinute()->toDateTimeString()];
});

afterEach(function () { Model::reguard(); putenv('SYSTEM_UPDATE_SEEDER_ACTOR_ID'); });

test('published updates respect role context and direct access', function () {
    $revision = $this->service->saveDraft($this->admin, $this->data);
    expect($this->service->visible($this->finance))->toHaveCount(0);
    $this->service->review($this->admin, $revision->id);
    $this->service->publish($this->admin, $revision->id);
    expect($this->service->visible($this->finance))->toHaveCount(1)
        ->and($this->service->visible($this->pic))->toHaveCount(0);
    $this->service->read($this->finance, $revision->system_update_id);
    expect($this->service->visible($this->finance)->first()->is_read)->toBeTrue();
    $this->service->read($this->pic, $revision->system_update_id);
})->throws(Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);

test('minor corrections preserve read state and substantive revisions reset it', function () {
    $first = $this->service->saveDraft($this->admin, $this->data);
    $this->service->review($this->admin, $first->id);
    $this->service->publish($this->admin, $first->id);
    $this->service->read($this->finance, $first->system_update_id);
    $minor = $this->service->saveDraft($this->admin, array_replace($this->data, ['substantive' => false, 'title' => 'Ejaan baru']), $first->system_update_id);
    $this->service->review($this->admin, $minor->id);
    $this->service->publish($this->admin, $minor->id);
    expect($this->service->visible($this->finance)->first()->is_read)->toBeTrue();
    expect($this->service->unreadCount($this->finance))->toBe(0);
    $major = $this->service->saveDraft($this->admin, array_replace($this->data, ['title' => 'Langkah baru']), $first->system_update_id);
    $this->service->review($this->admin, $major->id);
    $this->service->publish($this->admin, $major->id);
    expect($this->service->visible($this->finance)->first()->is_read)->toBeFalse();
    expect($this->service->unreadCount($this->finance))->toBe(1);
    $this->service->withdraw($this->admin, $first->system_update_id);
    expect($this->service->visible($this->finance))->toBeEmpty();
    expect($this->service->unreadCount($this->finance))->toBe(0);
});

test('non administrators cannot create drafts', function () {
    $this->service->saveDraft($this->pic, $this->data);
})->throws(Symfony\Component\HttpKernel\Exception\HttpException::class);

test('real pages support the editorial workflow and reading', function () {
    $this->actingAs($this->admin);
    Livewire::test(KelolaPembaruan::class)
        ->set('data', $this->data)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Filter baru');
    $revision = \App\Models\SystemUpdateRevision::firstOrFail();
    Livewire::test(KelolaPembaruan::class)
        ->call('review', $revision->id)
        ->call('publish', $revision->id);
    $this->actingAs($this->finance);
    Livewire::test(ApaYangBaru::class)
        ->assertSee('Filter baru')
        ->assertSee('Belum dibaca')
        ->call('openUpdate', $revision->system_update_id)
        ->assertSee('Cara menggunakan');
    expect($this->service->visible($this->finance)->first()->is_read)->toBeTrue();
    expect(KelolaPembaruan::canAccess())->toBeFalse();
});

test('role switching and authorized simulation change the visible updates', function () {
    $revision = $this->service->saveDraft($this->admin, $this->data);
    $this->service->review($this->admin, $revision->id);
    $this->service->publish($this->admin, $revision->id);
    $this->finance->roles()->attach(Role::where('name', 'PIC')->firstOrFail());
    $this->finance->unsetRelation('roles');
    session(['active_role' => 'PIC']);
    expect($this->service->visible($this->finance))->toBeEmpty();
    session(['active_role' => 'KEUANGAN']);
    expect($this->service->visible($this->finance))->toHaveCount(1);
    session()->forget('active_role');
    expect($this->service->visible($this->finance))->toHaveCount(1);
    session(['simulated_role' => 'KEUANGAN']);
    expect($this->service->visible($this->admin))->toHaveCount(1)
        ->and($this->service->visible($this->pic))->toBeEmpty();
});

test('scheduled updates become visible only at their effective time and review can be returned to draft', function () {
    $future = $this->service->saveDraft($this->admin, array_replace($this->data, ['publish_at' => now()->addDay()->toDateTimeString()]));
    $this->service->review($this->admin, $future->id);
    $this->service->returnToDraft($this->admin, $future->id);
    expect($future->fresh()->status)->toBe('draft');
    $this->service->review($this->admin, $future->id);
    $this->service->publish($this->admin, $future->id);
    expect($this->service->visible($this->finance))->toBeEmpty();
    expect($this->service->unreadCount($this->finance))->toBe(0);
    $this->travel(2)->days();
    expect($this->service->visible($this->finance))->toHaveCount(1);
    expect($this->service->unreadCount($this->finance))->toBe(1);
});

test('navigation badge counts unread updates and follows the selected role', function () {
    $revision = $this->service->saveDraft($this->admin, $this->data);
    $this->service->review($this->admin, $revision->id);
    $this->service->publish($this->admin, $revision->id);
    $this->actingAs($this->finance);
    expect(ApaYangBaru::getNavigationBadge())->toBe('1');
    $this->service->read($this->finance, $revision->system_update_id);
    expect(ApaYangBaru::getNavigationBadge())->toBeNull();
    $this->actingAs($this->pic);
    expect(ApaYangBaru::getNavigationBadge())->toBeNull();
});

test('release import previews and creates drafts once without overwriting edits', function () {
    $path = tempnam(sys_get_temp_dir(), 'updates-');
    try {
        $item = ['key' => 'dashboard-loading', 'version' => 1, 'data' => $this->data];
        file_put_contents($path, json_encode([$item]));
        $importer = new \App\Services\SystemUpdates\ReleaseUpdateImportService($path);
        app()->instance(\App\Services\SystemUpdates\ReleaseUpdateImportService::class, $importer);
        $this->actingAs($this->admin);
        Livewire::test(KelolaPembaruan::class)->call('previewRelease')->assertSee('Filter baru')->call('importRelease')->assertSee('1 draf berhasil diimpor');
        $revision = \App\Models\SystemUpdateRevision::firstOrFail();
        expect($revision->status)->toBe('draft')->and($this->service->visible($this->finance))->toBeEmpty();
        $revision->update(['title' => 'Disunting peninjau']);
        $preview = $importer->preview($this->admin);
        expect($preview['items'][0]['status'])->toBe('existing')
            ->and($importer->import($this->admin, $preview['file_hash']))->toBe(0)
            ->and($revision->fresh()->title)->toBe('Disunting peninjau');
        $item['data']['title'] = 'Isi berbeda';
        file_put_contents($path, json_encode([$item]));
        expect(fn () => $importer->preview($this->admin))->toThrow(\Illuminate\Validation\ValidationException::class);
    } finally {
        unlink($path);
        app()->forgetInstance(\App\Services\SystemUpdates\ReleaseUpdateImportService::class);
    }
});

test('release import rejects unauthorized users and changed files', function () {
    $path = tempnam(sys_get_temp_dir(), 'updates-');
    try {
        file_put_contents($path, json_encode([['key' => 'first', 'version' => 1, 'data' => $this->data]]));
        $importer = new \App\Services\SystemUpdates\ReleaseUpdateImportService($path);
        expect(fn () => $importer->preview($this->pic))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        expect(fn () => $importer->import($this->pic, hash_file('sha256', $path)))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $preview = $importer->preview($this->admin);
        file_put_contents($path, '[]');
        expect(fn () => $importer->import($this->admin, $preview['file_hash']))->toThrow(\Illuminate\Validation\ValidationException::class)
            ->and(\App\Models\SystemUpdateRevision::count())->toBe(0);
    } finally {
        unlink($path);
    }
});

test('invalid release entries do not create partial drafts', function () {
    $path = tempnam(sys_get_temp_dir(), 'updates-');
    try {
        $items = [
            ['key' => 'valid', 'version' => 1, 'data' => $this->data],
            ['key' => 'invalid', 'version' => 1, 'data' => array_replace($this->data, ['roles' => ['UNKNOWN_ROLE']])],
        ];
        file_put_contents($path, json_encode($items));
        $importer = new \App\Services\SystemUpdates\ReleaseUpdateImportService($path);
        expect(fn () => $importer->import($this->admin, hash_file('sha256', $path)))->toThrow(\Illuminate\Validation\ValidationException::class)
            ->and(\App\Models\SystemUpdateRevision::count())->toBe(0);
    } finally {
        unlink($path);
    }
});

test('release revisions preserve reads and reject pending edits and version gaps', function () {
    $path = tempnam(sys_get_temp_dir(), 'updates-');
    try {
        $item = ['key' => 'dashboard-loading', 'version' => 1, 'data' => $this->data];
        file_put_contents($path, json_encode([$item]));
        $importer = new \App\Services\SystemUpdates\ReleaseUpdateImportService($path);
        $this->actingAs($this->admin);
        $preview = $importer->preview($this->admin);
        $importer->import($this->admin, $preview['file_hash']);
        $first = \App\Models\SystemUpdateRevision::firstOrFail();
        $item['version'] = 2;
        $item['data']['substantive'] = false;
        $item['data']['title'] = 'Koreksi kecil';
        file_put_contents($path, json_encode([$item]));
        expect(fn () => $importer->preview($this->admin))->toThrow(\Illuminate\Validation\ValidationException::class);
        $this->service->review($this->admin, $first->id);
        $this->service->publish($this->admin, $first->id);
        $this->service->read($this->finance, $first->system_update_id);
        $preview = $importer->preview($this->admin);
        expect($importer->import($this->admin, $preview['file_hash']))->toBe(1);
        $second = \App\Models\SystemUpdateRevision::where('version', 2)->firstOrFail();
        $this->service->review($this->admin, $second->id);
        $this->service->publish($this->admin, $second->id);
        expect($this->service->visible($this->finance)->first()->is_read)->toBeTrue();
        $item['version'] = 4;
        file_put_contents($path, json_encode([$item]));
        expect(fn () => $importer->preview($this->admin))->toThrow(\Illuminate\Validation\ValidationException::class);
    } finally {
        unlink($path);
    }
});

test('historical seeder publishes once without changing existing reads or revisions', function () {
    foreach (['MANAJEMEN', 'KEPALA_UNIT', 'PLH', 'YAYASAN', 'UNIT', 'PIC_EVENT', 'PENGURUS_YAYASAN', 'PURCHASING'] as $role) {
        Role::create(['name' => $role, 'guard_name' => 'web']);
    }
    putenv('SYSTEM_UPDATE_SEEDER_ACTOR_ID='.$this->admin->id);
    app(HistoricalSystemUpdatesSeeder::class)->run();
    expect(\App\Models\SystemUpdate::count())->toBe(20)
        ->and(\App\Models\SystemUpdateRevision::where('status', 'published')->count())->toBe(20);
    $first = $this->service->visible($this->finance)->first();
    $this->service->read($this->finance, $first->system_update_id);
    app(HistoricalSystemUpdatesSeeder::class)->run();
    expect(\App\Models\SystemUpdate::count())->toBe(20)
        ->and(\App\Models\SystemUpdateRevision::count())->toBe(20)
        ->and($this->service->visible($this->finance)->firstWhere('system_update_id', $first->system_update_id)->is_read)->toBeTrue();
});

test('historical seeder requires an explicit super administrator', function () {
    putenv('SYSTEM_UPDATE_SEEDER_ACTOR_ID='.$this->pic->id);
    app(HistoricalSystemUpdatesSeeder::class)->run();
})->throws(RuntimeException::class, 'SUPER_ADMIN');

test('historical seeder rolls back when a matching title conflicts', function () {
    foreach (['MANAJEMEN', 'KEPALA_UNIT', 'PLH', 'YAYASAN', 'UNIT', 'PIC_EVENT', 'PENGURUS_YAYASAN', 'PURCHASING'] as $role) {
        Role::create(['name' => $role, 'guard_name' => 'web']);
    }
    $items = json_decode(file_get_contents(database_path('seeders/data/historical-system-updates-2026.json')), true, 512, JSON_THROW_ON_ERROR);
    $data = array_replace($items[1], ['summary' => 'Isi lain', 'substantive' => true, 'publish_at' => now()->toDateTimeString()]);
    $this->service->saveDraft($this->admin, $data);
    putenv('SYSTEM_UPDATE_SEEDER_ACTOR_ID='.$this->admin->id);
    try {
        app(HistoricalSystemUpdatesSeeder::class)->run();
        test()->fail('Konflik judul harus ditolak.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toContain('Isi pengumuman berbeda');
    }
    expect(\App\Models\SystemUpdate::count())->toBe(1)
        ->and(\App\Models\SystemUpdateRevision::count())->toBe(1);
});
