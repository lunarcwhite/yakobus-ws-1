<?php

namespace Tests\Unit\Event;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusCatatan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\DaftarMateriEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\DaftarSDMEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KebutuhanEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KehadiranPanitiaRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\KehadiranPesertaRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\LinimasaEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\NotaPenggunaanAnggaranRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\NotaRealisasiAnggaranRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\PanitiaEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\PenggunaanAnggaranRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RealisasiAnggaranRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RealisasiRundownRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RincianPesertaEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RundownTanggalFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\TujuanEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\ApprovalLpj;
use App\Models\BalasanCatatanRealisasi;
use App\Models\CatatanRealisasi;
use App\Models\Employee;
use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Closure;
use Tests\TestCase;

uses(TestCase::class);

test('realisasi modal preserves synced-item edit permission and rechecks LPJ state', function () {
    $previousUnguarded = Model::isUnguarded();
    Model::reguard();
    \Carbon\Carbon::setTestNow('2026-10-26 10:00:00');
    try {
        $user = User::create(['name' => 'Lock Admin', 'email' => 'budget-lock@test.com']);
        $user->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']));
        $this->actingAs($user);
        $owner = Model::withoutEvents(fn() => TanggalFrekuensiPelaksanaanProject::create([]));
        $record = Model::withoutEvents(fn() => RealisasiAnggaran::create(['id_tgl_frekuensi' => $owner->id, 'id_item_anggaran' => 1, 'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1, 'harga_satuan' => 100]));
        $manager = new RealisasiAnggaranRelationManager();
        $manager->ownerRecord = $owner;
        $action = $manager->table(Table::make($manager))->getAction('edit')->record($record)->data(['harga_satuan' => 200]);
        $pencairan = Model::withoutEvents(fn() => \App\Models\PengajuanPencairanAnggaran::create(['id_tgl_frekuensi' => $owner->id]));
        Model::withoutEvents(fn() => $record->fresh()->update(['id_pencairan_anggaran' => $pencairan->id]));
        $action->callBefore();
        $action->call();
        $action->callAfter();
        expect((float) $record->fresh()->harga_satuan)->toBe(200.0)
            ->and($record->fresh()->id_pencairan_anggaran)->toBe($pencairan->id);
        $schema = $manager->form(\Filament\Schemas\Schema::make($manager)->model($record));
        $fields = collect($schema->getFlatComponents())->keyBy(fn($field) => $field->getName());
        foreach (['q1_kuantitas', 'q2_frekuensi', 'q3_volume', 'harga_satuan'] as $name) {
            expect($fields[$name]->isDisabled())->toBeFalse();
        }
        $action->data(['harga_satuan' => 300]);
        Model::withoutEvents(fn() => $owner->fresh()->update(['lpj_submitted_at' => now()]));
        expect(fn() => $action->callBefore())->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        expect((float) $record->fresh()->harga_satuan)->toBe(200.0);
    } finally {
        Model::unguard($previousUnguarded);
        \Carbon\Carbon::setTestNow();
    }
});

test('budget numeric fields use the guarded edit modal', function (string $managerClass, string $modelClass, string $ownerKey, array $numericFields, string $totalField) {
    $previousUnguarded = Model::isUnguarded();
    Model::reguard();
    try {
    $user = User::create(['name' => 'Modal Admin', 'email' => 'budget-modal@test.com']);
    $user->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']));
    $this->actingAs($user);
    $owner = Model::withoutEvents(fn() => TanggalFrekuensiPelaksanaanProject::create(['tanggal_mulai' => '2026-10-01', 'tanggal_selesai' => '2026-10-02']));
    $manager = new $managerClass();
    $manager->ownerRecord = $owner;
    $table = $manager->table(Table::make($manager));
    foreach ($numericFields as $field) {
        expect($table->getColumn($field))->toBeInstanceOf(\Filament\Tables\Columns\TextColumn::class);
    }
    $values = array_combine($numericFields, [2, 3, 4, 125.5]);
    $initialValues = array_combine($numericFields, [1, 1, 1, 100]);
    $record = Model::withoutEvents(fn() => $modelClass::create([$ownerKey => $owner->id, 'id_item_anggaran' => 1] + $initialValues));
    $originalForm = $manager->form(\Filament\Schemas\Schema::make($manager)->model($record));
    $priceInput = collect($originalForm->getFlatComponents())->first(fn($field) => $field->getName() === 'harga_satuan');
    $priceForm = \Filament\Schemas\Schema::make($manager)->model($record)
        ->statePath('mountedActions.0.data')->components([$priceInput]);
    $priceForm->fill(['harga_satuan' => 'invalid nominal']);
    expect(fn() => $priceForm->getState())->toThrow(\Illuminate\Validation\ValidationException::class);
    $priceForm->fill(['harga_satuan' => '1,250.12345']);
    expect((float) $priceForm->getState()['harga_satuan'])->toBe(1250.12345);
    $action = $table->getAction('edit')->record($record)->data($values);
    $action->callBefore();
    $action->call();
    $action->callAfter();
    foreach ($numericFields as $field) {
        expect((float) $record->fresh()->{$field})->toBe((float) $values[$field]);
    }
    expect((float) $record->fresh()->{$totalField})->toBe(3012.0);
    if ($modelClass === RealisasiAnggaran::class) {
        expect(LinimasaEventFrekuensi::where('id_tgl_frekuensi', $owner->id)->where('kegiatan', 'Submit LPJ Event')->value('status'))->toBe(1);
    }
    $otherOwner = Model::withoutEvents(fn() => TanggalFrekuensiPelaksanaanProject::create([]));
    $foreign = Model::withoutEvents(fn() => $modelClass::create([$ownerKey => $otherOwner->id, 'id_item_anggaran' => 1] + $values));
    $action->record($foreign);
    expect(fn() => $action->callBefore())->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    Auth::logout();
    $action->record($record);
    expect(fn() => $action->callBefore())->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    } finally {
        Model::unguard($previousUnguarded);
    }
})->with([
    'realisasi' => [RealisasiAnggaranRelationManager::class, RealisasiAnggaran::class, 'id_tgl_frekuensi', ['q1_kuantitas', 'q2_frekuensi', 'q3_volume', 'harga_satuan'], 'total'],
    'penggunaan' => [PenggunaanAnggaranRelationManager::class, \App\Models\PenggunaanAnggaran::class, 'id_tanggal_frekuensi_pelaksanaan_project', ['kuantitas', 'frekuensi', 'volume', 'harga_satuan'], 'jumlah'],
]);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('pengajuan_anggaran_diambil');
    Schema::dropIfExists('pengajuan_pencairan_anggarans');
    Schema::dropIfExists('penggunaan_anggarans');
    Schema::dropIfExists('balasan_catatan_realisasis');
    Schema::dropIfExists('catatan_realisasis');
    Schema::dropIfExists('realisasi_anggarans');
    Schema::dropIfExists('linimasa_event_frekuensis');
    Schema::dropIfExists('linimasa_program_kerjas');
    Schema::dropIfExists('approval_lpj');
    Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->string('email')->unique()->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('nama')->nullable();
        $table->string('unit')->nullable();
        $table->string('job_position')->nullable();
        $table->string('job_level')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->dateTime('submitted_at')->nullable();
        $table->dateTime('lpj_submitted_at')->nullable();
        $table->timestamps();
    });

    Schema::create('approval_lpj', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->integer('status_approved')->default(0);
        $table->timestamps();
    });

    Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->string('kegiatan')->nullable();
        $table->integer('status')->default(0);
        $table->timestamps();
    });

    Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('kegiatan')->nullable();
        $table->string('input_phase')->nullable();
        $table->date('rencana_mulai')->nullable();
        $table->date('rencana_selesai')->nullable();
        $table->dateTime('aktual_selesai')->nullable();
        $table->string('output')->nullable();
        $table->integer('status')->default(0);
        $table->string('slug')->nullable();
        $table->string('attachment')->nullable();
        $table->timestamps();
    });

    Schema::create('realisasi_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
        $table->text('keterangan')->nullable();
        $table->integer('q1_kuantitas')->default(1);
        $table->integer('q2_frekuensi')->default(1);
        $table->integer('q3_volume')->default(1);
        $table->integer('jumlah_q1_q2_q3')->default(1);
        $table->decimal('harga_satuan', 15, 2)->default(0);
        $table->decimal('total', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('catatan_realisasis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_realisasi_anggaran')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->text('catatan')->nullable();
        $table->integer('status')->default(1);
        $table->timestamps();
    });

    Schema::create('balasan_catatan_realisasis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_catatan_realisasi')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->text('catatan')->nullable();
        $table->integer('status')->default(1);
        $table->timestamps();
    });

    Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->integer('status_approval')->default(0);
        $table->string('jenis_pencairan_anggaran')->nullable();
        $table->decimal('total_pencairan', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
        $table->decimal('jumlah_anggaran_yang_diambil', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('penggunaan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->double('kuantitas')->nullable();
        $table->double('frekuensi')->default(1);
        $table->double('volume')->nullable();
        $table->decimal('harga_satuan', 18, 5)->nullable();
        $table->decimal('jumlah', 15, 2)->default(0);
        $table->timestamps();
    });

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
            $table->primary(['role_id', 'model_id', 'model_type']);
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
});

test('Super Admin is not read-only across all relation managers even without employee', function () {
    $superAdmin = User::create([
        'name' => 'Super Admin User',
        'email' => 'admin@test.com',
        'id_employee' => null,
    ]);

    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $superAdmin->assignRole($role);

    $this->actingAs($superAdmin);
    session(['active_role' => 'SUPER_ADMIN']);

    $tf = TanggalFrekuensiPelaksanaanProject::create([
        'id_employee' => 999,
        'submitted_at' => now(),
    ]);

    $relationManagers = [
        new DaftarMateriEventFrekuensiRelationManager(),
        new DaftarSDMEventFrekuensiRelationManager(),
        new KebutuhanEventFrekuensiRelationManager(),
        new PanitiaEventFrekuensiRelationManager(),
        new RincianPesertaEventFrekuensiRelationManager(),
        new RundownTanggalFrekuensiRelationManager(),
        new LinimasaEventFrekuensiRelationManager(),
        new PenggunaanAnggaranRelationManager(),
        new RealisasiAnggaranRelationManager(),
        new RealisasiRundownRelationManager(),
        new TujuanEventFrekuensiRelationManager(),
    ];

    foreach ($relationManagers as $manager) {
        $manager->ownerRecord = $tf;
        expect($manager->isReadOnly())->toBeFalse(
            get_class($manager) . ' should return false for SUPER_ADMIN'
        );
    }
});

test('Owner employee is not read-only when project is not submitted', function () {
    $picUser = User::create([
        'name' => 'Owner User',
        'email' => 'owner@test.com',
    ]);
    $emp = Employee::create([
        'nama' => 'Owner PIC',
        'user_id' => $picUser->id,
    ]);
    $picUser->update(['id_employee' => $emp->id]);

    $this->actingAs($picUser);
    session()->forget('active_role');

    $tf = TanggalFrekuensiPelaksanaanProject::create([
        'id_employee' => $emp->id,
        'submitted_at' => null,
        'lpj_submitted_at' => null,
    ]);

    $manager = new RealisasiAnggaranRelationManager();
    $manager->ownerRecord = $tf;
    expect($manager->isReadOnly())->toBeFalse();

    $linimasaManager = new LinimasaEventFrekuensiRelationManager();
    $linimasaManager->ownerRecord = $tf;
    expect($linimasaManager->isReadOnly())->toBeFalse();
});

test('Non-owner employee is read-only', function () {
    $user = User::create([
        'name' => 'Other User',
        'email' => 'other@test.com',
    ]);
    $emp = Employee::create([
        'nama' => 'Other Employee',
        'user_id' => $user->id,
    ]);
    $user->update(['id_employee' => $emp->id]);

    $this->actingAs($user);
    session()->forget('active_role');

    $tf = TanggalFrekuensiPelaksanaanProject::create([
        'id_employee' => 888,
        'submitted_at' => null,
        'lpj_submitted_at' => null,
    ]);

    $manager = new RealisasiAnggaranRelationManager();
    $manager->ownerRecord = $tf;
    expect($manager->isReadOnly())->toBeTrue();

    $linimasaManager = new LinimasaEventFrekuensiRelationManager();
    $linimasaManager->ownerRecord = $tf;
    expect($linimasaManager->isReadOnly())->toBeTrue();
});

test('Relation managers define standard Livewire 3 listeners', function () {
    $realisasiManager = new RealisasiAnggaranRelationManager();
    $reflection = new \ReflectionClass($realisasiManager);
    $prop = $reflection->getProperty('listeners');
    $prop->setAccessible(true);
    $listeners = $prop->getValue($realisasiManager);

    expect($listeners)->toBeArray();
    expect($listeners)->toHaveKey('lpjSubmitted');
    expect($listeners['lpjSubmitted'])->toBe('$refresh');
    expect($listeners)->toHaveKey('refreshRelation');
    expect($listeners['refreshRelation'])->toBe('$refresh');

    $notaRealisasiManager = new NotaRealisasiAnggaranRelationManager();
    $reflection2 = new \ReflectionClass($notaRealisasiManager);
    $prop2 = $reflection2->getProperty('listeners');
    $prop2->setAccessible(true);
    $listeners2 = $prop2->getValue($notaRealisasiManager);

    expect($listeners2)->toHaveKey('refreshRelation');
    expect($listeners2['refreshRelation'])->toBe('$refresh');

    $linimasaManager = new LinimasaEventFrekuensiRelationManager();
    $reflection3 = new \ReflectionClass($linimasaManager);
    $prop3 = $reflection3->getProperty('listeners');
    $prop3->setAccessible(true);
    $listeners3 = $prop3->getValue($linimasaManager);

    expect($listeners3)->toHaveKey('linimasaUpdated');
    expect($listeners3['linimasaUpdated'])->toBe('$refresh');
});

test('RealisasiAnggaranRelationManager getTabComponent badge executes single aggregate query', function () {
    $picUser = User::create([
        'name' => 'Owner User',
        'email' => 'owner2@test.com',
    ]);
    $emp = Employee::create([
        'nama' => 'Owner PIC',
        'user_id' => $picUser->id,
    ]);
    $picUser->update(['id_employee' => $emp->id]);

    $this->actingAs($picUser);

    $tf = TanggalFrekuensiPelaksanaanProject::create([
        'id_employee' => $emp->id,
    ]);

    $realisasi1 = RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $tf->id,
        'harga_satuan' => 100000,
        'total' => 100000,
    ]);
    $realisasi2 = RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $tf->id,
        'harga_satuan' => 200000,
        'total' => 200000,
    ]);

    $c1 = CatatanRealisasi::create([
        'id_realisasi_anggaran' => $realisasi1->id,
        'catatan' => 'Catatan 1',
        'status' => StatusCatatan::AKTIF,
    ]);
    $c2 = CatatanRealisasi::create([
        'id_realisasi_anggaran' => $realisasi2->id,
        'catatan' => 'Catatan 2',
        'status' => StatusCatatan::AKTIF,
    ]);

    $tab = RealisasiAnggaranRelationManager::getTabComponent($tf, 'dummyPage');
    $badgeClosure = $tab->getBadge();

    $badgeValue = is_callable($badgeClosure) ? $badgeClosure() : $badgeClosure;
    expect($badgeValue)->toBe(2);

    // Test non-owner branch (evaluates BalasanCatatanRealisasi query without column error)
    $otherUser = User::create(['name' => 'Reviewer', 'email' => 'reviewer@test.com']);
    $otherEmp = Employee::create(['nama' => 'Reviewer Emp', 'user_id' => $otherUser->id]);
    $otherUser->update(['id_employee' => $otherEmp->id]);
    $this->actingAs($otherUser);

    BalasanCatatanRealisasi::create([
        'id_catatan_realisasi' => $c1->id,
        'catatan' => 'Balasan 1',
        'status' => 1,
        'created_by' => $picUser->id,
    ]);

    $badgeClosureNonOwner = $tab->getBadge();
    $badgeValueNonOwner = is_callable($badgeClosureNonOwner) ? $badgeClosureNonOwner() : $badgeClosureNonOwner;
    expect($badgeValueNonOwner)->toBe(1);
});

test('TanggalFrekuensiPelaksanaanProjectResource getGlobalSearchEloquentQuery eager loads parent kegiatan', function () {
    $query = TanggalFrekuensiPelaksanaanProjectResource::getGlobalSearchEloquentQuery();

    expect($query->getEagerLoads())->toHaveKey('tanggalPelaksanaanKegiatan');
});

test('RealisasiAnggaranRelationManager table total summarizer accepts Query Builder without TypeError', function () {
    $tf = TanggalFrekuensiPelaksanaanProject::create([
        'id_employee' => 1,
    ]);

    DB::table('realisasi_anggarans')->insert([
        'id_tgl_frekuensi' => $tf->id,
        'total' => 100000.92,
    ]);

    $manager = new RealisasiAnggaranRelationManager();
    $manager->ownerRecord = $tf;

    $table = $manager->table(Table::make($manager));
    $column = $table->getColumn('total');
    expect($column)->not->toBeNull();

    $summarizers = $column->getSummarizers();
    expect($summarizers)->not->toBeEmpty();

    $summarizer = $summarizers[0];
    $usingClosure = (fn() => $this->using)->call($summarizer);
    expect($usingClosure)->not->toBeNull();

    // Filament table summary row evaluates with \Illuminate\Database\Query\Builder
    $query = DB::table('realisasi_anggarans')->where('id_tgl_frekuensi', $tf->id);
    $result = Closure::bind($usingClosure, $manager, RealisasiAnggaranRelationManager::class)($query);

    expect($result)->toBeInstanceOf(\Illuminate\Support\HtmlString::class);
    $html = $result->toHtml();
    expect($html)->toContain('SURPLUS / DEFISIT');
    expect($html)->toContain('Rp 100.000,92');
    expect($html)->not->toContain('Rp 100.001');
});

test('PenggunaanAnggaranRelationManager table jumlah summarizer accepts Query Builder without TypeError', function () {
    $tf = TanggalFrekuensiPelaksanaanProject::create([
        'id_employee' => 1,
    ]);

    DB::table('penggunaan_anggarans')->insert([
        'id_tanggal_frekuensi_pelaksanaan_project' => $tf->id,
        'jumlah' => 75000.50,
    ]);

    $manager = new PenggunaanAnggaranRelationManager();
    $manager->ownerRecord = $tf;

    $table = $manager->table(Table::make($manager));
    $column = $table->getColumn('jumlah');
    expect($column)->not->toBeNull();

    $summarizers = $column->getSummarizers();
    expect($summarizers)->not->toBeEmpty();

    $summarizer = $summarizers[0];
    $usingClosure = (fn() => $this->using)->call($summarizer);
    expect($usingClosure)->not->toBeNull();

    // Filament table summary row evaluates with \Illuminate\Database\Query\Builder
    $query = DB::table('penggunaan_anggarans')->where('id_tanggal_frekuensi_pelaksanaan_project', $tf->id);
    $result = Closure::bind($usingClosure, $manager, PenggunaanAnggaranRelationManager::class)($query);

    expect($result)->toBeInstanceOf(\Illuminate\Support\HtmlString::class);
    $html = $result->toHtml();
    expect($html)->toContain('Sisa');
    expect($html)->toContain('Rp 75.000,5');
});

test('RealisasiAnggaranRelationManager cetak_lpj action is enabled without waiting for lpj_submitted_at', function () {
    $tf = TanggalFrekuensiPelaksanaanProject::create([
        'id_employee' => 1,
        'lpj_submitted_at' => null,
    ]);

    $manager = new RealisasiAnggaranRelationManager();
    $manager->ownerRecord = $tf;

    $table = $manager->table(Table::make($manager));
    $action = collect($table->getHeaderActions())->first(fn($a) => $a->getName() === 'cetak_lpj');

    expect($action)->not->toBeNull();
    expect($action->isDisabled())->toBeFalse();
    expect($action->getUrl())->toBe(route('cetak.lpj', $tf->id));
});

