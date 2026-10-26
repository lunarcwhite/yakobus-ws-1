<?php

namespace Tests\Unit\Event;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RealisasiRundownRelationManager;
use App\Models\Employee;
use App\Models\LinimasaEventFrekuensi;
use App\Models\RundownEventFrekuensiPersiapan;
use App\Models\RundownTanggalFrekuensiPersiapan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

test('rundown time edits save through the modal and reject foreign records and guests', function () {
    $previousUnguarded = Model::isUnguarded();
    Model::reguard();
    \Carbon\Carbon::setTestNow('2026-10-26 10:00:00');
    try {
    (require database_path('migrations/2025_11_06_063800_create_permission_tables.php'))->up();
    $role = \Spatie\Permission\Models\Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Rundown Admin', 'email' => 'rundown-modal@test.com', 'password' => 'secret']);
    $user->assignRole($role);
    $this->actingAs($user);
    $owner = Model::withoutEvents(fn() => TanggalFrekuensiPelaksanaanProject::create(['tanggal_mulai' => '2026-09-24', 'tanggal_selesai' => '2026-09-25']));
    $date = RundownTanggalFrekuensiPersiapan::create(['id_tgl_frekuensi' => $owner->id, 'tanggal' => '2026-09-24']);
    $row = RundownEventFrekuensiPersiapan::create(['id_tanggal_rundown_persiapan' => $date->id, 'aktivitas' => 'First']);
    $manager = new RealisasiRundownRelationManager();
    $manager->ownerRecord = $owner;
    $table = $manager->table(Table::make($manager));
    expect($table->getColumn('aktual_mulai'))->toBeInstanceOf(TextColumn::class)
        ->and($table->getColumn('aktual_selesai'))->toBeInstanceOf(TextColumn::class)
        ->and($table->getColumn('materi_tersampaikan'))->toBeInstanceOf(\Filament\Tables\Columns\CheckboxColumn::class);
    $action = $table->getAction('edit')->record($row)->data(['aktual_mulai' => '08:15:00', 'aktual_selesai' => '09:45:00']);
    $action->callBefore();
    $action->call();
    $action->callAfter();
    expect($row->fresh()->aktual_mulai)->toBe('08:15:00')
        ->and($row->fresh()->aktual_selesai)->toBe('09:45:00')
        ->and($row->fresh()->aktual_tanggal)->toBe('2026-09-24')
        ->and((bool) $row->fresh()->materi_tersampaikan)->toBeFalse();
    $action->data(['aktual_mulai' => '08:20:00', 'aktual_selesai' => '09:45:00', 'aktual_tanggal' => null]);
    $action->callBefore();
    $action->call();
    $action->callAfter();
    expect($row->fresh()->aktual_tanggal)->toBeNull();
    $other = Model::withoutEvents(fn() => TanggalFrekuensiPelaksanaanProject::create([]));
    $otherDate = RundownTanggalFrekuensiPersiapan::create(['id_tgl_frekuensi' => $other->id, 'tanggal' => '2026-09-25']);
    $foreign = RundownEventFrekuensiPersiapan::create(['id_tanggal_rundown_persiapan' => $otherDate->id]);
    $action->record($foreign);
    expect(fn() => $action->callBefore())->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    auth()->guard()->forgetUser();
    $action->record($row);
    expect(fn() => $action->callBefore())->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    } finally {
        Model::unguard($previousUnguarded);
        \Carbon\Carbon::setTestNow();
    }
});

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('rundown_event_frekuensi_persiapans');
    Schema::dropIfExists('rundown_tanggal_frekuensi_persiapans');
    Schema::dropIfExists('linimasa_event_frekuensi');
    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('users');
    Schema::dropIfExists('roles');
    Schema::dropIfExists('model_has_roles');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('nama_lengkap')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->timestamp('submitted_at')->nullable();
        $table->timestamps();
    });

    Schema::create('rundown_tanggal_frekuensi_persiapans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi');
        $table->unsignedBigInteger('id_original')->nullable();
        $table->date('tanggal');
        $table->text('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::create('rundown_event_frekuensi_persiapans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_rundown_persiapan');
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->unsignedBigInteger('id_daftar_materi_persiapan')->nullable();
        $table->text('aktivitas')->nullable();
        $table->string('PIC')->nullable();
        $table->string('lokasi')->nullable();
        $table->date('aktual_tanggal')->nullable();
        $table->time('aktual_mulai')->nullable();
        $table->time('aktual_selesai')->nullable();
        $table->boolean('materi_tersampaikan')->default(false);
        $table->timestamps();
    });

    Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('kegiatan')->nullable();
        $table->string('input_phase')->nullable();
        $table->date('rencana_mulai')->nullable();
        $table->date('rencana_selesai')->nullable();
        $table->string('output')->nullable();
        $table->unsignedTinyInteger('status')->default(0);
        $table->dateTime('aktual_selesai')->nullable();
        $table->string('slug')->nullable();
        $table->timestamps();
    });
});

test('RealisasiRundownRelationManager columns do not expose inline TextInputColumn for aktual_tanggal', function () {
    $owner = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-09-24',
        'tanggal_selesai' => '2026-09-25',
    ]);

    $manager = new RealisasiRundownRelationManager();
    $manager->ownerRecord = $owner;

    $table = $manager->table(Table::make($manager));
    $columns = $table->getColumns();

    expect(array_key_exists('aktual_tanggal', $columns))->toBeTrue();
    // It should be a TextColumn (toggleable), NOT a TextInputColumn
    expect($columns['aktual_tanggal'])->toBeInstanceOf(TextColumn::class);
    expect($columns['aktual_tanggal']->isToggleable())->toBeTrue();
    expect($columns['aktual_tanggal']->isToggledHiddenByDefault())->toBeFalse();
});

test('aktivitas column displays shift warning description when aktual_tanggal differs from tanggal_rundown', function () {
    $owner = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-09-24',
        'tanggal_selesai' => '2026-09-25',
    ]);

    $tglRundown = RundownTanggalFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $owner->id,
        'tanggal' => '2026-09-24',
        'keterangan' => 'Hari 1',
    ]);

    $eventShifted = RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $tglRundown->id,
        'aktivitas' => 'Sesi Pembukaan',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '09:00:00',
        'aktual_tanggal' => '2026-09-25', // shifted
    ]);
    $eventShifted->tanggal_rundown = '2026-09-24';

    $eventNormal = RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $tglRundown->id,
        'aktivitas' => 'Sesi Ice Breaking',
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '10:00:00',
        'aktual_tanggal' => '2026-09-24', // on schedule
    ]);
    $eventNormal->tanggal_rundown = '2026-09-24';

    $manager = new RealisasiRundownRelationManager();
    $manager->ownerRecord = $owner;

    $table = $manager->table(Table::make($manager));
    $colAktivitas = $table->getColumns()['aktivitas'];

    $colAktivitas->record($eventShifted);
    expect($colAktivitas->getDescriptionBelow())->toContain('⚠️ Pelaksanaan geser: 25 Sep 2026');

    $colAktivitas->record($eventNormal);
    expect($colAktivitas->getDescriptionBelow())->toBeNull();
});

test('salin_target_ke_realisasi header action populates dates, times, and status correctly', function () {
    $owner = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-09-24',
        'tanggal_selesai' => '2026-09-25',
    ]);

    $tgl1 = RundownTanggalFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $owner->id,
        'tanggal' => '2026-09-24',
        'keterangan' => 'Hari 1',
    ]);

    $item1 = RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $tgl1->id,
        'aktivitas' => 'Sesi 1',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '09:30:00',
        'aktual_tanggal' => null,
        'aktual_mulai' => null,
        'aktual_selesai' => null,
        'materi_tersampaikan' => false,
    ]);

    $item2 = RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $tgl1->id,
        'aktivitas' => 'Sesi 2',
        'jam_mulai' => '10:00:00',
        'jam_selesai' => '11:30:00',
        'aktual_tanggal' => null,
        'aktual_mulai' => null,
        'aktual_selesai' => null,
        'materi_tersampaikan' => false,
    ]);

    $manager = new RealisasiRundownRelationManager();
    $manager->ownerRecord = $owner;

    $table = $manager->table(Table::make($manager));
    $action = $table->getAction('salin_target_ke_realisasi');

    expect($action)->not->toBeNull();

    // Execute the action callback
    $action->call([
        'data' => [
            'target_scope' => 'all',
            'isi_tanggal' => true,
            'isi_jam' => true,
            'tandai_tersampaikan' => true,
            'overwrite_existing' => false,
        ],
    ]);

    $item1->refresh();
    $item2->refresh();

    expect($item1->aktual_tanggal)->toBe('2026-09-24');
    expect($item1->aktual_mulai)->toBe('08:00:00');
    expect($item1->aktual_selesai)->toBe('09:30:00');
    expect((bool) $item1->materi_tersampaikan)->toBeTrue();

    expect($item2->aktual_tanggal)->toBe('2026-09-24');
    expect($item2->aktual_mulai)->toBe('10:00:00');
    expect($item2->aktual_selesai)->toBe('11:30:00');
    expect((bool) $item2->materi_tersampaikan)->toBeTrue();

    // Verify linimasa was created/updated
    expect(LinimasaEventFrekuensi::where('id_tgl_frekuensi', $owner->id)->exists())->toBeTrue();
});

test('set_tanggal_aktual header action updates all items under selected day', function () {
    $owner = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-09-24',
        'tanggal_selesai' => '2026-09-25',
    ]);

    $tgl1 = RundownTanggalFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $owner->id,
        'tanggal' => '2026-09-24',
        'keterangan' => 'Hari 1',
    ]);

    $item1 = RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $tgl1->id,
        'aktivitas' => 'Sesi 1',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '09:30:00',
    ]);

    $item2 = RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $tgl1->id,
        'aktivitas' => 'Sesi 2',
        'jam_mulai' => '10:00:00',
        'jam_selesai' => '11:30:00',
    ]);

    $manager = new RealisasiRundownRelationManager();
    $manager->ownerRecord = $owner;

    $table = $manager->table(Table::make($manager));
    $action = $table->getAction('set_tanggal_aktual');

    expect($action)->not->toBeNull();

    // Run action to shift to 2026-09-26
    $action->call([
        'data' => [
            'id_tanggal_rundown_persiapan' => $tgl1->id,
            'tanggal_aktual' => '2026-09-26',
        ],
    ]);

    $item1->refresh();
    $item2->refresh();

    expect($item1->aktual_tanggal)->toBe('2026-09-26');
    expect($item2->aktual_tanggal)->toBe('2026-09-26');
});

test('bulk_salin_target bulk action copies target to selected records', function () {
    $owner = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-09-24',
        'tanggal_selesai' => '2026-09-25',
    ]);

    $tgl1 = RundownTanggalFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $owner->id,
        'tanggal' => '2026-09-24',
        'keterangan' => 'Hari 1',
    ]);

    $item1 = RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $tgl1->id,
        'aktivitas' => 'Sesi 1',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '09:00:00',
    ]);

    $manager = new RealisasiRundownRelationManager();
    $manager->ownerRecord = $owner;

    $table = $manager->table(Table::make($manager));
    $bulkGroup = collect($table->getBulkActions())->first();
    $bulkAction = collect($bulkGroup->getActions())->first(fn ($a) => $a->getName() === 'bulk_salin_target');

    expect($bulkAction)->not->toBeNull();

    $bulkAction->call([
        'records' => new \Illuminate\Database\Eloquent\Collection([$item1]),
    ]);

    $item1->refresh();
    expect($item1->aktual_tanggal)->toBe('2026-09-24');
    expect($item1->aktual_mulai)->toBe('08:00:00');
    expect($item1->aktual_selesai)->toBe('09:00:00');
    expect((bool) $item1->materi_tersampaikan)->toBeTrue();
});

test('autoFillAktualTanggalIfEmpty automatically stamps tanggal_rundown when editing aktual_mulai', function () {
    $owner = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-09-24',
        'tanggal_selesai' => '2026-09-25',
    ]);

    $tgl1 = RundownTanggalFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $owner->id,
        'tanggal' => '2026-09-24',
        'keterangan' => 'Hari 1',
    ]);

    $item1 = RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $tgl1->id,
        'aktivitas' => 'Sesi 1',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '09:00:00',
        'aktual_tanggal' => null,
    ]);
    $item1->tanggal_rundown = '2026-09-24';

    $manager = new RealisasiRundownRelationManager();
    $manager->ownerRecord = $owner;

    $table = $manager->table(Table::make($manager));
    expect($table->getColumns()['aktual_mulai'])->toBeInstanceOf(TextColumn::class)
        ->and($table->getColumns()['aktual_selesai'])->toBeInstanceOf(TextColumn::class);
    $table->getAction('edit')->record($item1)->callAfter();

    $item1->refresh();
    expect($item1->aktual_tanggal)->toBe('2026-09-24');
});

test('form and action reactive closures execute without SQL runtime errors', function () {
    $owner = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-09-24',
        'tanggal_selesai' => '2026-09-25',
    ]);

    $tgl1 = RundownTanggalFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $owner->id,
        'tanggal' => '2026-09-24',
        'keterangan' => 'Hari 1',
    ]);

    $manager = new RealisasiRundownRelationManager();
    $manager->ownerRecord = $owner;

    $table = $manager->table(Table::make($manager));

    // 1. Test salin_target_ke_realisasi form options
    $actionSalin = $table->getAction('salin_target_ke_realisasi');
    $schemaSalin = \Filament\Schemas\Schema::make($table->getLivewire());
    $formSalin = $actionSalin->getSchema($schemaSalin);
    $targetScopeComponent = collect($formSalin->getComponents())->first(fn ($c) => $c->getName() === 'target_scope');
    $optionsScope = $targetScopeComponent->getOptions();
    expect($optionsScope)->toHaveKey('all');
    expect($optionsScope)->toHaveKey($tgl1->id);

    // 2. Test set_tanggal_aktual form options and afterStateUpdated
    $actionSetTgl = $table->getAction('set_tanggal_aktual');
    $schemaSetTgl = \Filament\Schemas\Schema::make($table->getLivewire());
    $formSetTgl = $actionSetTgl->getSchema($schemaSetTgl);
    $selectHari = collect($formSetTgl->getComponents())->first(fn ($c) => $c->getName() === 'id_tanggal_rundown_persiapan');
    $optionsHari = $selectHari->getOptions();
    expect($optionsHari)->toHaveKey($tgl1->id);

    // 3. Test afterStateUpdated on set_tanggal_aktual
    $afterStateUpdatedProp = (new \ReflectionClass($selectHari))->getProperty('afterStateUpdated');
    $afterStateUpdatedProp->setAccessible(true);
    $afterClosures = $afterStateUpdatedProp->getValue($selectHari);
    $firstClosure = is_array($afterClosures) ? ($afterClosures[0] ?? null) : $afterClosures;
    expect($firstClosure)->not->toBeNull();

    $stateContainer = new \stdClass();
    $stateContainer->called = false;
    $setMock = new class($stateContainer, $tgl1) extends \Filament\Schemas\Components\Utilities\Set {
        private $container;
        private $tgl;
        public function __construct($container, $tgl) {
            $this->container = $container;
            $this->tgl = $tgl;
        }
        public function __invoke(string | \Filament\Schemas\Components\Component $path, mixed $state, bool $isAbsolute = false, bool $shouldCallUpdatedHooks = false): mixed {
            if ($path === 'tanggal_aktual' && $state === $this->tgl->tanggal) {
                $this->container->called = true;
            }
            return null;
        }
    };

    $firstClosure($tgl1->id, $setMock);
    expect($stateContainer->called)->toBeTrue();
});

test('RealisasiRundownRelationManager group scopes query using physical table column avoiding SQL 1054 error', function () {
    $owner = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-09-24',
        'tanggal_selesai' => '2026-09-25',
    ]);

    $tgl1 = RundownTanggalFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $owner->id,
        'tanggal' => '2026-09-24',
        'keterangan' => 'Hari 1',
    ]);

    $tgl2 = RundownTanggalFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $owner->id,
        'tanggal' => '2026-09-25',
        'keterangan' => 'Hari 2',
    ]);

    $item1 = RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $tgl1->id,
        'aktivitas' => 'Sesi 1',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '09:30:00',
    ]);

    $item2 = RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $tgl2->id,
        'aktivitas' => 'Sesi 2',
        'jam_mulai' => '10:00:00',
        'jam_selesai' => '11:30:00',
    ]);

    $manager = new RealisasiRundownRelationManager();
    $manager->ownerRecord = $owner;

    $table = $manager->table(Table::make($manager));
    $group = $table->getGroup('tanggal_rundown');
    expect($group)->not->toBeNull();

    // Base query as configured in Filament
    $query = $owner->rundownEventPersiapan()->getQuery();
    $reflection = new \ReflectionMethod($table, 'applyQueryScopes');
    $reflection->setAccessible(true);
    $query = $reflection->invoke($table, $query);

    // Call scopeQueryByKey
    $group->scopeQueryByKey($query, '2026-09-24');

    $sql = $query->toSql();
    // Must use qualified column name, NOT alias
    expect($sql)->toContain('rundown_tanggal_frekuensi_persiapans.tanggal');
    expect($sql)->not->toContain('`tanggal_rundown` =');

    // Executing the query should return only item1
    $results = $query->get();
    expect($results->count())->toBe(1);
    expect($results->first()->id)->toBe($item1->id);
});

test('RundownTanggalFrekuensiRelationManager group scopes query using physical table column avoiding SQL 1054 error', function () {
    $owner = TanggalFrekuensiPelaksanaanProject::create([
        'tanggal_mulai' => '2026-09-24',
        'tanggal_selesai' => '2026-09-25',
    ]);

    $tgl1 = RundownTanggalFrekuensiPersiapan::create([
        'id_tgl_frekuensi' => $owner->id,
        'tanggal' => '2026-09-24',
        'keterangan' => 'Hari 1',
    ]);

    $item1 = RundownEventFrekuensiPersiapan::create([
        'id_tanggal_rundown_persiapan' => $tgl1->id,
        'aktivitas' => 'Sesi Perencanaan 1',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '09:30:00',
    ]);

    $manager = new \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RundownTanggalFrekuensiRelationManager();
    $manager->ownerRecord = $owner;

    $table = $manager->table(Table::make($manager));
    $group = $table->getGroup('tanggal_rundown');
    expect($group)->not->toBeNull();

    $query = $owner->rundownEventPersiapan()->getQuery();
    $reflection = new \ReflectionMethod($table, 'applyQueryScopes');
    $reflection->setAccessible(true);
    $query = $reflection->invoke($table, $query);

    $group->scopeQueryByKey($query, '2026-09-24');

    $sql = $query->toSql();
    expect($sql)->toContain('rundown_tanggal_frekuensi_persiapans.tanggal');
    expect($sql)->not->toContain('`tanggal_rundown` =');

    $results = $query->get();
    expect($results->count())->toBe(1);
    expect($results->first()->id)->toBe($item1->id);
});



