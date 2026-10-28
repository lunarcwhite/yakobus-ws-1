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

beforeEach(function () {
    $this->previousUnguardedState = Model::isUnguarded();
    Model::unguard();
    Cache::flush();

    if (! Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (! Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (! Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });
    }

    if (! Schema::hasTable('activity_log')) {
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

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }
});

afterEach(function () {
    Model::unguard($this->previousUnguardedState);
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
        ->assertSee('Memilih Event untuk Pengajuan Budget')
        ->assertSet('activeTopicKey', 'pencairan-event');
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

test('topic URLs mount the intended article and provide browser history effects', function () {
    $user = User::create(['name' => 'Pembaca Panduan', 'email' => 'pembaca@example.com']);
    Auth::login($user);

    $component = Livewire::withQueryParams(['topic' => 'pencairan-transfer', 'category' => 'panduan-halaman'])
        ->test(PanduanSistem::class)
        ->assertSet('activeTopicKey', 'pencairan-transfer')
        ->assertSet('category', 'panduan-halaman')
        ->assertSee('Mencatat Transfer Pengajuan');

    expect($component->effects['url']['activeTopicKey'])->toMatchArray(['as' => 'topic', 'use' => 'push']);
    $component->call('selectTopic', 'pencairan-cash')->assertSet('activeTopicKey', 'pencairan-cash');
    Livewire::withQueryParams(['topic' => 'pencairan-cash'])->test(PanduanSistem::class)
        ->assertSee('Mencatat Pengambilan Dana Tunai')->assertSet('activeTopicKey', 'pencairan-cash');
});

test('invalid query and tampered guide state are rejected instead of showing unrelated guidance', function () {
    Auth::login(User::create(['name' => 'Pembaca', 'email' => 'invalid-guide@example.com']));
    foreach (['topic' => 'tidak-ada', 'category' => ['anggaran'], 'role' => 'ROLE_BUATAN', 'search' => ['teks']] as $field => $invalid) {
        Livewire::withQueryParams([$field => $invalid])->test(PanduanSistem::class)->assertStatus(422);
    }
    Livewire::withQueryParams([])->test(PanduanSistem::class)->call('selectTopic', 'tidak-ada')->assertHasErrors('topic')
        ->assertSet('activeTopicKey', 'pencairan-event');
    Livewire::test(PanduanSistem::class)->call('setCategory', 'tidak-ada')->assertHasErrors('category')
        ->assertSet('category', 'all');
    Livewire::test(PanduanSistem::class)->call('setRole', 'ROLE_BUATAN')->assertHasErrors('role')->assertSet('role', 'all');
    Livewire::test(PanduanSistem::class)->set('activeTopicKey', 'tidak-ada')->assertStatus(422);
});

test('the same help action reevaluates active combined and simulated roles at render time', function () {
    foreach (['PIC_EVENT', 'KEUANGAN', 'SUPER_ADMIN'] as $name) {
        Role::findOrCreate($name, 'web');
    }
    $user = User::create(['name' => 'Multi Peran', 'email' => 'multi-guide@example.com']);
    $user->assignRole(['PIC_EVENT', 'KEUANGAN']);
    Auth::login($user);
    $action = ContextualHelpAction::make('pencairan-pengajuan');

    session(['active_role' => 'PIC_EVENT']);
    expect($action->getModalContent()->getData()['guidance'])->toHaveKey('PIC_EVENT')->not->toHaveKey('KEUANGAN');
    session(['active_role' => 'KEUANGAN']);
    expect($action->getModalContent()->getData()['guidance'])->toHaveKey('KEUANGAN')->not->toHaveKey('PIC_EVENT');
    session(['active_role' => 'ALL']);
    expect($action->getModalContent()->getData()['guidance'])->toHaveKeys(['PIC_EVENT', 'KEUANGAN']);

    $user->assignRole('SUPER_ADMIN');
    session(['simulated_role' => 'PIC_EVENT']);
    expect($action->getModalContent()->getData()['guidance'])->toHaveKey('PIC_EVENT')
        ->not->toHaveKeys(['KEUANGAN', 'SUPER_ADMIN']);
});

function renderMountedPanduanModal(\Livewire\Component $component): string
{
    // Filament's modal template uses $this; bind the same Livewire render context as the UI.
    $renderer = app(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::class);
    $renderer->startLivewireRendering($component);
    try {
        return $component->getMountedAction()->toModalHtmlable()->toHtml();
    } finally {
        $renderer->endLivewireRendering();
    }
}

class PanduanTableHelpHost extends \Filament\Pages\Page implements \Filament\Tables\Contracts\HasTable
{
    use \Filament\Tables\Concerns\InteractsWithTable;

    protected string $view = 'panduan-tests::panduan-help-host';

    public string $draft = '';

    public string $guideTopic = 'pencairan-pengajuan';

    public function mount(string $guideTopic = 'pencairan-pengajuan'): void
    {
        $this->guideTopic = $guideTopic;
    }

    protected function getHeaderActions(): array
    {
        return [ContextualHelpAction::make($this->guideTopic, 'Panduan halaman ini')];
    }

    public function table(\Filament\Tables\Table $table): \Filament\Tables\Table
    {
        // users.name is physical: 0001_01_01_000000_create_users_table.php.
        return $table->query(User::query())
            ->columns([\Filament\Tables\Columns\TextColumn::make('name')->searchable()])
            ->filters([\Filament\Tables\Filters\SelectFilter::make('name')->options(['Keuangan' => 'Keuangan'])])
            ->persistFiltersInSession();
    }
}

test('opening and closing real help modal preserves unsaved input and active table filters and records', function () {
    view()->addNamespace('panduan-tests', base_path('tests/Fixtures'));
    $user = User::create(['name' => 'Keuangan', 'email' => 'finance-guide@example.com']);
    $other = User::create(['name' => 'Pengusul', 'email' => 'pengusul-guide@example.com']);
    Auth::login($user);
    $component = Livewire::test(PanduanTableHelpHost::class)
        ->set('draft', 'Keterangan yang belum disimpan')
        ->set('tableFilters.name.value', 'Keuangan')
        ->assertCanSeeTableRecords([$user])->assertCanNotSeeTableRecords([$other])
        ->mountAction('panduan_pencairan_pengajuan')
        ->assertActionMounted('panduan_pencairan_pengajuan')
        ->assertSet('draft', 'Keterangan yang belum disimpan')
        ->assertSet('tableFilters.name.value', 'Keuangan')
        ->assertCanSeeTableRecords([$user])->assertCanNotSeeTableRecords([$other]);
    // Filament action modals are a Livewire partial, not part of the table's main HTML.
    $modal = renderMountedPanduanModal($component->instance());
    expect($modal)->toContain('Membuat dan Mengirim Pengajuan Pencairan', 'Yang perlu disiapkan');
    $component->unmountAction()
        ->assertSet('draft', 'Keterangan yang belum disimpan')
        ->assertSet('tableFilters.name.value', 'Keuangan')
        ->assertCanSeeTableRecords([$user])->assertCanNotSeeTableRecords([$other]);

    expect($user->fresh()->name)->toBe('Keuangan');
});

test('workflow guide modal renders task and role without changing unsaved fields filters or sending HTTP', function (string $topicKey) {
    view()->addNamespace('panduan-tests', base_path('tests/Fixtures'));
    \Illuminate\Support\Facades\Http::fake();
    Role::findOrCreate('SUPER_ADMIN', 'web');
    $user = User::create(['name' => 'Keuangan', 'email' => 'workflow-guide@example.com']);
    $user->assignRole('SUPER_ADMIN');
    $other = User::create(['name' => 'Pengusul', 'email' => 'workflow-other@example.com']);
    Auth::login($user);
    $article = PanduanRegistry::getArticle($topicKey);
    $actionName = 'panduan_'.str_replace('-', '_', $topicKey);
    $component = Livewire::test(PanduanTableHelpHost::class, ['guideTopic' => $topicKey])
        ->set('draft', 'Belum disimpan')
        ->set('tableFilters.name.value', 'Keuangan')
        ->assertCanSeeTableRecords([$user])->assertCanNotSeeTableRecords([$other])
        ->mountAction($actionName)->assertActionMounted($actionName);
    $modal = renderMountedPanduanModal($component->instance());
    expect($modal)->toContain(e($article['title']), 'Langkah kerja', 'Hasil dan tahap berikutnya', 'Petunjuk sesuai peran aktif');
    $component->unmountAction()
        ->assertSet('draft', 'Belum disimpan')
        ->assertSet('tableFilters.name.value', 'Keuangan')
        ->assertCanSeeTableRecords([$user])->assertCanNotSeeTableRecords([$other]);
    expect($user->fresh()->name)->toBe('Keuangan');
    \Illuminate\Support\Facades\Http::assertNothingSent();
})->with(array_keys(\App\Services\Panduan\WorkflowGuideRegistry::definitions()));
