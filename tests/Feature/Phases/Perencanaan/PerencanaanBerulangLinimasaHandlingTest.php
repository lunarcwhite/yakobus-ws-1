<?php

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditDaftarMateriFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditPanitiaEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditRincianKebutuhanEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditRundownEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditSdmEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditTanggalFrekuensiPelaksanaanProject;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\LinimasaEventFrekuensiRelationManager;
use App\Models\ApprovalProposal;
use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject as Frequency;
use App\Models\TanggalPelaksanaanKegiatan as Event;
use App\Services\RecurringEventPlanCopy;
use App\Utils\Event\EventDataSyncHelper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

beforeEach(require __DIR__.'/../../../Fixtures/RecurringEventPlanSchema.php');

beforeEach(function () {
    Schema::create('organization', function (Blueprint $t) {
        $t->id();
        $t->string('nama_organization')->nullable();
    });
    foreach ([
        'tanggal_pelaksanaan_kegiatan' => ['is_active', 'id_employee', 'lokasi_kegiatan'],
        'tanggal_frekuensi_pelaksanaan_projects' => ['is_active', 'id_employee', 'lokasi_kegiatan', 'submitted_at', 'status_persiapan'],
    ] as $table => $cols) {
        foreach ($cols as $col) {
            if (! Schema::hasColumn($table, $col)) {
                Schema::table($table, fn (Blueprint $t) => $t->string($col)->nullable());
            }
        }
    }
    if (! Schema::hasColumn('approval_proposal', 'id_program_kerja')) {
        Schema::table('approval_proposal', fn (Blueprint $t) => $t->unsignedBigInteger('id_program_kerja')->nullable());
    }
    if (! Schema::hasColumn('daftar_materi_event_frekuensis', 'keterangan')) {
        Schema::table('daftar_materi_event_frekuensis', function (Blueprint $t) {
            $t->text('keterangan')->nullable();
            $t->unsignedBigInteger('id_output_outcome')->nullable();
        });
    }
    if (! Schema::hasColumn('sasaran_peserta_event_frekuensis', 'jumlah_peserta')) {
        Schema::table('sasaran_peserta_event_frekuensis', function (Blueprint $t) {
            $t->integer('jumlah_peserta')->nullable();
            $t->integer('realisasi_peserta')->nullable();
        });
    }
    foreach ([
        'employee' => ['nama', 'id_user'],
        'aktor_panitia_frekuensis' => ['id_panitia_frekuensi_event', 'id_employee', 'sumber'],
        'rincian_kebutuhan_event_frekuensis' => ['id_kebutuhan_event', 'item_kebutuhan', 'jumlah', 'durasi'],
        'aktor_sdm_event_frekuensis' => ['id_daftar_sdm_bukan_panitia', 'nama', 'sumber'],
        'rundown_event_frekuensis' => ['id_tanggal_rundown', 'jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi', 'PIC', 'lokasi'],
        'rincian_peserta_event_frekuensis' => ['id_kategori_aktor', 'id_tgl_frekuensi', 'jenjang', 'nama_peserta', 'unit', 'kehadiran'],
        'panitia_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'id_peran_panitia', 'tugas'],
        'aktor_panitia_frekuensi_persiapans' => ['id_panitia_frekuensi_persiapan', 'id_employee', 'sumber', 'kehadiran'],
        'daftar_materi_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'id_output_outcome', 'materi', 'deskripsi', 'keterangan', 'attachment'],
        'daftar_sdm_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'peran', 'tugas'],
        'aktor_sdm_event_frekuensi_persiapans' => ['id_daftar_sdm_frekuensi_persiapan', 'nama', 'sumber', 'kehadiran'],
        'kebutuhan_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
        'rincian_kebutuhan_event_frekuensi_persiapans' => ['id_kebutuhan_event_persiapan', 'item_kebutuhan', 'jumlah', 'durasi', 'status_kesiapan'],
        'rundown_tanggal_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'tanggal', 'keterangan'],
        'rundown_event_frekuensi_persiapans' => ['id_tanggal_rundown_persiapan', 'id_daftar_materi_persiapan', 'jam_mulai', 'jam_selesai', 'aktivitas', 'PIC', 'lokasi'],
    ] as $name => $columns) {
        if (! Schema::hasTable($name)) {
            Schema::create($name, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $column) {
                    $t->string($column)->nullable();
                }
                $t->timestamps();
            });
        }
    }

    DB::table('tahun_pelajaran')->insert(['id' => 1, 'tahun_pelajaran' => '2026/2027', 'is_active' => 1]);
    DB::table('program_kerja')->insert(['id' => 35, 'id_tahun_pelajaran' => 1, 'id_organization' => 1]);

    $user = Mockery::mock(App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturn(true);
    $user->shouldReceive('hasActiveRole')->andReturnUsing(fn ($roles) => is_array($roles) && in_array('SUPER_ADMIN', $roles));
    $this->actingAs($user);

    $this->event = Event::create([
        'id_program_kerja' => 35,
        'nama_kegiatan' => 'Pelayanan Misa UBK',
        'frekuensi' => 5,
        'is_active' => true,
    ]);
    ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $this->event->id,
        'id_program_kerja' => 35,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    $this->september = Frequency::create([
        'id_tanggal_pelaksanaan_kegiatan' => $this->event->id,
        'tanggal_mulai' => '2026-09-13',
        'tanggal_selesai' => '2026-09-13',
        'status_perencanaan' => StatusPerencanaan::APPROVED,
        'is_active' => true,
    ]);
    $this->november = Frequency::create([
        'id_tanggal_pelaksanaan_kegiatan' => $this->event->id,
        'tanggal_mulai' => '2026-11-08',
        'tanggal_selesai' => '2026-11-08',
        'is_active' => true,
    ]);
});

test('all six frequency planning edit pages update linimasa status and aktual_selesai in afterSave', function () {
    $tasks = [
        Frequency::EVENT_DATA_PLANNING_TASK,
        'Membuat daftar panitia',
        'Membuat daftar materi event',
        'Membuat daftar SDM non panitia',
        'Membuat daftar kebutuhan',
        'Membuat daftar rundown',
    ];
    foreach ($tasks as $kegiatan) {
        $this->november->linimasaProgramKerja()->create([
            'kegiatan' => $kegiatan,
            'input_phase' => 'Planning',
            'status' => 0,
            'aktual_selesai' => null,
        ]);
    }

    // 1. EditTanggalFrekuensiPelaksanaanProject (lokasi & peserta)
    $this->november->update(['lokasi_kegiatan' => 'Gereja St. Yakobus']);
    $this->november->sasaranPeserta()->create(['id_jenjang' => 1, 'jumlah_peserta' => 5]);
    $mainEdit = new EditTanggalFrekuensiPelaksanaanProject;
    (new ReflectionProperty($mainEdit, 'record'))->setValue($mainEdit, $this->november->fresh());
    (new ReflectionMethod($mainEdit, 'afterSave'))->invoke($mainEdit);

    // 2. EditPanitiaEventFrekuensi
    $this->november->panitiaEvent()->create(['tugas' => 'Koordinator']);
    $panitiaEdit = new EditPanitiaEventFrekuensi;
    (new ReflectionProperty($panitiaEdit, 'record'))->setValue($panitiaEdit, $this->november->fresh());
    (new ReflectionMethod($panitiaEdit, 'afterSave'))->invoke($panitiaEdit);

    // 3. EditDaftarMateriFrekuensi
    $this->november->daftarMateri()->create(['materi' => 'Liturgi UBK']);
    $materiEdit = new EditDaftarMateriFrekuensi;
    (new ReflectionProperty($materiEdit, 'record'))->setValue($materiEdit, $this->november->fresh());
    (new ReflectionMethod($materiEdit, 'afterSave'))->invoke($materiEdit);

    // 4. EditSdmEventFrekuensi
    $this->november->daftarSdmNonPanitia()->create(['peran' => 'Romo', 'tugas' => 'Memimpin misa']);
    $sdmEdit = new EditSdmEventFrekuensi;
    (new ReflectionProperty($sdmEdit, 'record'))->setValue($sdmEdit, $this->november->fresh());
    (new ReflectionMethod($sdmEdit, 'afterSave'))->invoke($sdmEdit);

    // 5. EditRincianKebutuhanEventFrekuensi
    $this->november->kebutuhanEvent()->create(['penyedia_kebutuhan' => 'Sarpras']);
    $kebutuhanEdit = new EditRincianKebutuhanEventFrekuensi;
    (new ReflectionProperty($kebutuhanEdit, 'record'))->setValue($kebutuhanEdit, $this->november->fresh());
    (new ReflectionMethod($kebutuhanEdit, 'afterSave'))->invoke($kebutuhanEdit);

    // 6. EditRundownEventFrekuensi
    $this->november->rundownTanggal()->create(['tanggal' => '2026-11-08']);
    $rundownEdit = new EditRundownEventFrekuensi;
    (new ReflectionProperty($rundownEdit, 'record'))->setValue($rundownEdit, $this->november->fresh());
    (new ReflectionMethod($rundownEdit, 'afterSave'))->invoke($rundownEdit);

    foreach ($tasks as $kegiatan) {
        $task = $this->november->linimasaProgramKerja()->where('kegiatan', $kegiatan)->firstOrFail();
        expect((int) $task->status)->toBe(1)
            ->and($task->aktual_selesai)->not->toBeNull();
    }

    // Emptying a planning section and saving resets its linimasa status back to 0
    $this->november->panitiaEvent()->delete();
    (new ReflectionMethod($panitiaEdit, 'afterSave'))->invoke($panitiaEdit);
    $panitiaTask = $this->november->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar panitia')->firstOrFail();
    expect((int) $panitiaTask->status)->toBe(0)
        ->and($panitiaTask->aktual_selesai)->toBeNull();
});

test('recurring plan copy auto-completes parent proposal tasks, event data, and populated lists while keeping empty lists unfinished', function () {
    $this->event->linimasaProgramKerja()->create([
        'kegiatan' => 'Membuat tujuan event',
        'input_phase' => 'Planning',
        'status' => 1,
        'aktual_selesai' => '2026-04-01',
        'slug' => $this->event->id.'/edit/tujuan',
    ]);
    $this->september->linimasaProgramKerja()->create(['kegiatan' => Frequency::EVENT_DATA_PLANNING_TASK, 'input_phase' => 'Planning', 'slug' => $this->event->id.'/edit']);
    $this->september->linimasaProgramKerja()->create(['kegiatan' => 'Membuat tujuan event', 'input_phase' => 'Planning', 'slug' => $this->event->id.'/edit/tujuan']);
    $this->september->linimasaProgramKerja()->create(['kegiatan' => 'Sinkronisasi budget event', 'input_phase' => 'Planning', 'slug' => $this->event->id.'?relation=budget']);
    $this->september->linimasaProgramKerja()->create(['kegiatan' => 'Penyusunan Rencana Kegiatan Tahunan', 'input_phase' => 'Planning']);
    $this->september->linimasaProgramKerja()->create(['kegiatan' => 'Membuat daftar materi event', 'input_phase' => 'Planning', 'slug' => $this->september->id.'/edit/materi']);
    $this->september->linimasaProgramKerja()->create(['kegiatan' => 'Membuat daftar panitia', 'input_phase' => 'Planning', 'slug' => $this->september->id.'/edit/panitia']);
    $this->september->linimasaProgramKerja()->create(['kegiatan' => 'Validasi daftar materi event', 'input_phase' => 'Preparation', 'status' => 1, 'aktual_selesai' => '2026-09-10', 'slug' => $this->september->id.'/persiapan?relation=materi']);

    // September has material populated, panitia empty
    $this->september->daftarMateri()->create(['materi' => 'Materi Misa']);

    app(RecurringEventPlanCopy::class)->execute($this->november, $this->september->id);

    $tujuan = $this->november->linimasaProgramKerja()->where('kegiatan', 'Membuat tujuan event')->firstOrFail();
    $budget = $this->november->linimasaProgramKerja()->where('kegiatan', 'Sinkronisasi budget event')->firstOrFail();
    $rktPlanning = $this->november->linimasaProgramKerja()->where('kegiatan', 'Penyusunan Rencana Kegiatan Tahunan')->firstOrFail();
    $eventData = $this->november->linimasaProgramKerja()->where('kegiatan', Frequency::EVENT_DATA_PLANNING_TASK)->firstOrFail();
    $materi = $this->november->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar materi event')->firstOrFail();
    $panitia = $this->november->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar panitia')->firstOrFail();
    $prep = $this->november->linimasaProgramKerja()->where('kegiatan', 'Validasi daftar materi event')->firstOrFail();

    expect((int) $tujuan->status)->toBe(1)->and($tujuan->aktual_selesai)->toBe('2026-04-01')->and($tujuan->slug)->toBeNull();
    expect((int) $budget->status)->toBe(1)->and($budget->slug)->toBeNull();
    expect((int) $rktPlanning->status)->toBe(1);
    expect((int) $eventData->status)->toBe(1)->and($eventData->slug)->toBe($this->november->id.'/edit');
    expect((int) $materi->status)->toBe(1)->and($materi->slug)->toBe($this->november->id.'/edit/materi');
    expect((int) $panitia->status)->toBe(0)->and($panitia->aktual_selesai)->toBeNull();
    expect((int) $prep->status)->toBe(0)->and($prep->aktual_selesai)->toBeNull()->and($prep->slug)->toBe($this->november->id.'/persiapan?relation=materi');
});

test('linimasa activity redirect resolver routes frequency edits, locked tabs, parent proposal tasks, and normalized slugs accurately', function () {
    $editable = fn (string $kegiatan, string $phase = 'Planning', ?string $slug = null) => new LinimasaEventFrekuensi([
        'id_tgl_frekuensi' => $this->november->id,
        'kegiatan' => $kegiatan,
        'input_phase' => $phase,
        'slug' => $slug,
    ]);

    expect(LinimasaEventFrekuensiRelationManager::resolveActivityRedirectUrl($editable(Frequency::EVENT_DATA_PLANNING_TASK), $this->november))
        ->toEndWith("/admin/tanggal-frekuensi-pelaksanaan-projects/{$this->november->id}/edit");
    expect(LinimasaEventFrekuensiRelationManager::resolveActivityRedirectUrl($editable('Membuat daftar SDM non panitia'), $this->november))
        ->toEndWith("/admin/tanggal-frekuensi-pelaksanaan-projects/{$this->november->id}/edit/sdm");
    expect(LinimasaEventFrekuensiRelationManager::resolveActivityRedirectUrl($editable('Membuat tujuan event'), $this->november))
        ->toEndWith("/admin/tanggal-pelaksanaan-kegiatans/{$this->event->id}?tab=Tujuan+Event");
    expect(LinimasaEventFrekuensiRelationManager::resolveActivityRedirectUrl($editable('Sinkronisasi budget event'), $this->november))
        ->toEndWith("/admin/tanggal-pelaksanaan-kegiatans/{$this->event->id}?relation=budget");
    expect(LinimasaEventFrekuensiRelationManager::resolveActivityRedirectUrl($editable('Penyusunan Rencana Kegiatan Tahunan', 'Planning'), $this->november))
        ->toEndWith("/admin/tanggal-pelaksanaan-kegiatans/{$this->event->id}");
    expect(LinimasaEventFrekuensiRelationManager::resolveActivityRedirectUrl($editable('Penyusunan Rencana Kegiatan Tahunan', 'Design', null), $this->november))
        ->toBeNull();
    // Stale parent ID slug on Preparation/Execution is rewritten to owner frequency ID
    expect(LinimasaEventFrekuensiRelationManager::resolveActivityRedirectUrl($editable('Validasi daftar SDM', 'Preparation', "{$this->event->id}/edit/sdmNonPanitia"), $this->november))
        ->toEndWith("/admin/tanggal-frekuensi-pelaksanaan-projects/{$this->november->id}/edit/sdm");
    expect(LinimasaEventFrekuensiRelationManager::resolveActivityRedirectUrl($editable('Membuat rincian daftar peserta', 'Preparation', "{$this->event->id}/persiapan?relation=peserta"), $this->november))
        ->toEndWith("/admin/tanggal-frekuensi-pelaksanaan-projects/{$this->november->id}/persiapan?relation=peserta");

    // Once submitted/approved, Planning links fall back to read-only view tabs instead of edit routes
    $this->november->update(['status_perencanaan' => StatusPerencanaan::SUBMITTED]);
    expect(LinimasaEventFrekuensiRelationManager::resolveActivityRedirectUrl($editable('Membuat daftar panitia'), $this->november))
        ->toEndWith("/admin/tanggal-frekuensi-pelaksanaan-projects/{$this->november->id}?tab=Daftar+Panitia");
});

test('submit_perencanaan is disabled and blocked when any Planning task is unfinished, and unlocks when all Planning tasks complete', function () {
    $page = new ViewTanggalFrekuensiPelaksanaanProject;
    (new ReflectionProperty($page, 'record'))->setValue($page, $this->november);
    $actions = (new ReflectionMethod($page, 'getHeaderActions'))->invoke($page);
    $submit = collect($actions)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn ($a) => $a instanceof Filament\Actions\Action && $a->getName() === 'submit_perencanaan');
    $submitClosure = (new ReflectionProperty($submit, 'action'))->getValue($submit);

    // 1. Empty linimasa blocks submit
    expect($submit->isDisabled())->toBeTrue();
    expect(fn () => $submitClosure($this->november))->toThrow(ValidationException::class);

    // 2. Incomplete Planning task blocks submit
    $task = $this->november->linimasaProgramKerja()->create([
        'kegiatan' => Frequency::EVENT_DATA_PLANNING_TASK,
        'input_phase' => 'Planning',
        'status' => 0,
        'aktual_selesai' => null,
    ]);
    expect($submit->isDisabled())->toBeTrue()
        ->and($submit->getTooltip())->toContain('1 tugas Planning');
    expect(fn () => $submitClosure($this->november))->toThrow(ValidationException::class);

    // 3. Completing Planning tasks unlocks submit and updates status
    $task->update(['status' => 1, 'aktual_selesai' => '2026-11-01']);
    expect($submit->isDisabled())->toBeFalse();
    $submitClosure($this->november);
    expect($this->november->fresh()->status_perencanaan)->toBe(StatusPerencanaan::SUBMITTED);
});

test('syncStatusFromBlueprint resolves stale parent-only planning tasks and normalizes slugs on existing frequencies', function () {
    $this->event->linimasaProgramKerja()->create([
        'kegiatan' => 'Membuat tujuan event',
        'input_phase' => 'Planning',
        'status' => 1,
        'aktual_selesai' => '2026-04-01',
        'slug' => $this->event->id.'/edit/tujuan',
    ]);
    $this->november->update(['lokasi_kegiatan' => 'Gereja St. Yakobus']);
    $this->november->linimasaProgramKerja()->create([
        'kegiatan' => Frequency::EVENT_DATA_PLANNING_TASK,
        'input_phase' => 'Planning',
        'status' => 0,
        'slug' => $this->event->id.'/edit',
    ]);
    $this->november->linimasaProgramKerja()->create([
        'kegiatan' => 'Membuat tujuan event',
        'input_phase' => 'Planning',
        'status' => 0,
        'slug' => $this->event->id.'/edit/tujuan',
    ]);
    $this->november->linimasaProgramKerja()->create([
        'kegiatan' => 'Penyusunan Rencana Kegiatan Tahunan',
        'input_phase' => 'Planning',
        'status' => 0,
    ]);

    $rm = new LinimasaEventFrekuensiRelationManager;
    (new ReflectionProperty($rm, 'ownerRecord'))->setValue($rm, $this->november);
    (new ReflectionMethod($rm, 'syncStatusFromBlueprint'))->invoke($rm, false);

    $eventTask = $this->november->linimasaProgramKerja()->where('kegiatan', Frequency::EVENT_DATA_PLANNING_TASK)->firstOrFail();
    $tujuanTask = $this->november->linimasaProgramKerja()->where('kegiatan', 'Membuat tujuan event')->firstOrFail();
    $rktTask = $this->november->linimasaProgramKerja()->where('kegiatan', 'Penyusunan Rencana Kegiatan Tahunan')->firstOrFail();

    expect((int) $eventTask->status)->toBe(1)->and($eventTask->slug)->toBe($this->november->id.'/edit');
    expect((int) $tujuanTask->status)->toBe(1)->and($tujuanTask->aktual_selesai)->toBe('2026-04-01')->and($tujuanTask->slug)->toBeNull();
    expect((int) $rktTask->status)->toBe(1);
});

it('locks EVENT_DATA_PLANNING_TASK from edit and delete on frequency linimasa', function () {
    \Illuminate\Support\Facades\Gate::before(fn () => true);
    if (! Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('guard_name')->default('web');
            $t->timestamps();
        });
    }

    $lockedTask = $this->november->linimasaProgramKerja()->create([
        'kegiatan' => Frequency::EVENT_DATA_PLANNING_TASK,
        'input_phase' => 'Planning',
        'status' => 1,
        'slug' => $this->november->id.'/edit',
    ]);
    $regularTask = $this->november->linimasaProgramKerja()->create([
        'kegiatan' => 'Membuat daftar panitia',
        'input_phase' => 'Planning',
        'status' => 0,
        'slug' => $this->november->id.'/edit/panitia',
    ]);

    $component = Livewire::test(LinimasaEventFrekuensiRelationManager::class, [
        'ownerRecord' => $this->november,
        'pageClass' => ViewTanggalFrekuensiPelaksanaanProject::class,
    ]);

    $table = $component->instance()->getTable();
    $editAction = $table->getAction('edit');
    $deleteAction = $table->getAction('delete');

    expect($editAction->getClone()->record($lockedTask)->isHidden())->toBeTrue()
        ->and($deleteAction->getClone()->record($lockedTask)->isHidden())->toBeTrue()
        ->and($editAction->getClone()->record($regularTask)->isHidden())->toBeFalse()
        ->and($deleteAction->getClone()->record($regularTask)->isHidden())->toBeFalse();

    $component->callTableBulkAction('delete', [$lockedTask, $regularTask]);

    expect($this->november->linimasaProgramKerja()->whereKey($lockedTask->id)->exists())->toBeTrue();
    expect($this->november->linimasaProgramKerja()->whereKey($regularTask->id)->exists())->toBeFalse();
});

it('shows phase-appropriate generate linimasa button on perencanaan vs persiapan and restores planning tasks only', function () {
    \Illuminate\Support\Facades\Gate::before(fn () => true);
    if (! Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('guard_name')->default('web');
            $t->timestamps();
        });
    }

    $employeeId = DB::table('employee')->insertGetId(['nama' => 'Sri Supatmi']);
    $this->november->update([
        'id_employee' => $employeeId,
        'lokasi_kegiatan' => 'Ruang Rapat Paroki',
    ]);
    $this->november->linimasaProgramKerja()->create([
        'kegiatan' => 'Membuat daftar materi event',
        'input_phase' => 'Planning',
        'status' => 0,
        'slug' => $this->november->id.'/edit/materi',
    ]);

    $createUserMock = Mockery::mock(\App\Services\CreateUserForEmployee::class);
    $createUserMock->shouldReceive('execute')->once()->with($employeeId, false, true);
    app()->instance(\App\Services\CreateUserForEmployee::class, $createUserMock);

    // On Perencanaan page: restore_planning_tasks is visible, restore_additional_tasks (Persiapan) is hidden
    Livewire::test(LinimasaEventFrekuensiRelationManager::class, [
        'ownerRecord' => $this->november,
        'pageClass' => ViewTanggalFrekuensiPelaksanaanProject::class,
    ])
        ->assertTableActionVisible('restore_planning_tasks')
        ->assertTableActionHidden('restore_additional_tasks')
        ->callTableAction('restore_planning_tasks');

    // Planning tasks including EVENT_DATA_PLANNING_TASK are restored, Preparation tasks are NOT generated
    $eventDataTask = $this->november->linimasaProgramKerja()
        ->where('kegiatan', Frequency::EVENT_DATA_PLANNING_TASK)
        ->first();

    expect($eventDataTask)->not->toBeNull()
        ->and($eventDataTask->input_phase)->toBe('Planning')
        ->and((int) $eventDataTask->status)->toBe(1)
        ->and($eventDataTask->slug)->toBe($this->november->id.'/edit');

    expect($this->november->linimasaProgramKerja()->where('input_phase', 'Preparation')->exists())->toBeFalse();

    // On Persiapan page: restore_additional_tasks is visible, restore_planning_tasks is hidden
    Livewire::test(LinimasaEventFrekuensiRelationManager::class, [
        'ownerRecord' => $this->november,
        'pageClass' => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPersiapan::class,
    ])
        ->assertTableActionHidden('restore_planning_tasks')
        ->assertTableActionVisible('restore_additional_tasks');
});
