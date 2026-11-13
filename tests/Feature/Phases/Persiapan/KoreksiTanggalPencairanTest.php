<?php

use App\Models\User;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Budget\LpjBudgetHelper;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager;
use App\Services\Budget\KoreksiTanggalPencairan;
use Filament\Schemas\Schema as FilamentSchema;
use Filament\Tables\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Livewire\Livewire;
use Tests\Fixtures\TableActionsComponent;

class KoreksiTanggalPencairanLivewireHost extends TableActionsComponent
{
    public function table(Table $table): Table
    {
        $manager = new PengajuanPencairanAnggaranRelationManager;
        $manager->ownerRecord = TanggalPelaksanaanKegiatan::findOrFail(1);
        $original = $manager->table(Table::make($this));

        return parent::table($table)
            ->records(fn () => ['5' => PengajuanPencairanAnggaran::findOrFail(5)])
            ->recordActions([$original->getAction('koreksiTanggalPelaksanaan')]);
    }
}

beforeEach(function () {
    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $t) { $t->id(); $t->integer('frekuensi'); $t->timestamps(); });
    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan'); $t->date('tanggal_mulai'); $t->dateTime('lpj_submitted_at')->nullable(); $t->timestamps(); });
    Schema::create('approval_lpj', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('id_tgl_frekuensi'); $t->integer('status_approved')->nullable(); $t->timestamps(); });
    Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan'); $t->unsignedBigInteger('id_tgl_frekuensi'); $t->integer('status_approval'); $t->string('jenis_pencairan_anggaran'); $t->decimal('total_pencairan'); $t->date('tanggal_dibutuhkan')->nullable(); $t->dateTime('approved_at')->nullable(); $t->timestamps(); });
    Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('id_pencairan_anggaran'); $t->timestamps(); });
    Schema::create('pengajuan_anggaran_diambil', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('id_pengajuan_pencairan_anggaran'); $t->decimal('jumlah_anggaran_yang_diambil'); $t->timestamps(); });
    Schema::create('cash_ins', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable(); $t->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable(); $t->string('sumber_pengembalian')->nullable(); $t->timestamps(); });
    Schema::create('defisits', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable(); $t->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable(); $t->timestamps(); });
    Schema::create('realisasi_anggarans', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('id_pencairan_anggaran')->nullable(); $t->unsignedBigInteger('id_tgl_frekuensi'); $t->unsignedBigInteger('id_nota_realisasi_anggaran')->nullable(); $t->string('keterangan')->nullable(); $t->timestamps(); });
    Schema::create('catatan_realisasis', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('id_realisasi_anggaran'); $t->timestamps(); });
    Schema::create('activity_log', function (Blueprint $t) { $t->id(); $t->string('log_name')->nullable(); $t->text('description'); $t->nullableMorphs('subject'); $t->nullableMorphs('causer'); $t->json('properties')->nullable(); $t->uuid('batch_uuid')->nullable(); $t->string('event')->nullable(); $t->timestamps(); });
    DB::table('tanggal_pelaksanaan_kegiatan')->insert(['id' => 1, 'frekuensi' => 3]);
    DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert([
        ['id' => 10, 'id_tanggal_pelaksanaan_kegiatan' => 1, 'tanggal_mulai' => '2026-08-03'],
        ['id' => 11, 'id_tanggal_pelaksanaan_kegiatan' => 1, 'tanggal_mulai' => '2026-09-03'],
        ['id' => 12, 'id_tanggal_pelaksanaan_kegiatan' => 2, 'tanggal_mulai' => '2026-10-03'],
    ]);
    DB::table('pengajuan_pencairan_anggarans')->insert(['id' => 5, 'id_tanggal_pelaksanaan_kegiatan' => 1, 'id_tgl_frekuensi' => 10, 'status_approval' => 2, 'jenis_pencairan_anggaran' => 'Transfer Langsung', 'total_pencairan' => 400000, 'tanggal_dibutuhkan' => '2026-09-02', 'approved_at' => '2026-08-01 09:00:00']);
    $this->actor = Mockery::mock(User::class)->makePartial();
    $this->actor->id = 7;
    $this->actor->shouldReceive('hasRole')->with('SUPER_ADMIN')->andReturn(true);
});

test('koreksi cash tidak mengubah nilai dan status', function () {
    DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->update(['jenis_pencairan_anggaran' => 'Cash']);
    KoreksiTanggalPencairan::jalankan($this->actor, 1, 5, 11, 'Salah periode');
    $row = DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->first();
    expect((int) $row->id_tgl_frekuensi)->toBe(11)->and((int) $row->status_approval)->toBe(2)
        ->and((float) $row->total_pencairan)->toBe(400000.0)->and($row->tanggal_dibutuhkan)->toBe('2026-09-02')
        ->and($row->approved_at)->toBe('2026-08-01 09:00:00');
});

test('koreksi cash pada LPJ asal yang disetujui unit memindahkan dasar anggaran tanpa mengubah approval', function () {
    DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->update(['jenis_pencairan_anggaran' => 'Cash']);
    DB::table('pengajuan_anggaran_diambil')->insert(['id' => 1, 'id_pengajuan_pencairan_anggaran' => 5, 'jumlah_anggaran_yang_diambil' => 400000]);
    DB::table('tanggal_frekuensi_pelaksanaan_projects')->where('id', 10)->update(['lpj_submitted_at' => '2026-10-19 15:07:09']);
    DB::table('approval_lpj')->insert(['id_tgl_frekuensi' => 10, 'status_approved' => 6]);
    $asal = TanggalFrekuensiPelaksanaanProject::findOrFail(10);
    $tujuan = TanggalFrekuensiPelaksanaanProject::findOrFail(11);
    expect(LpjBudgetHelper::calculateTotalAnggaran($asal))->toBe(400000.0)
        ->and(LpjBudgetHelper::calculateTotalAnggaran($tujuan))->toBe(0.0);
    KoreksiTanggalPencairan::jalankan($this->actor, 1, 5, 11, 'Salah memilih periode');
    expect(LpjBudgetHelper::calculateTotalAnggaran($asal))->toBe(0.0)
        ->and(LpjBudgetHelper::calculateTotalAnggaran($tujuan))->toBe(400000.0)
        ->and((int) DB::table('approval_lpj')->where('id_tgl_frekuensi', 10)->value('status_approved'))->toBe(6)
        ->and(DB::table('tanggal_frekuensi_pelaksanaan_projects')->where('id', 10)->value('lpj_submitted_at'))->toBe('2026-10-19 15:07:09')
        ->and((int) DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->value('status_approval'))->toBe(2)
        ->and((float) DB::table('pengajuan_anggaran_diambil')->where('id', 1)->value('jumlah_anggaran_yang_diambil'))->toBe(400000.0);
    $log = DB::table('activity_log')->where('log_name', 'koreksi_pencairan')->first();
    expect(json_decode($log->properties, true))->toMatchArray(['lpj_asal_status' => 6, 'periode_asal' => 10, 'periode_tujuan' => 11]);
});

test('koreksi menjaga approval nominal dan isi realisasi serta mencatat alasan', function () {
    DB::table('realisasi_anggarans')->insert(['id' => 8, 'id_pencairan_anggaran' => 5, 'id_tgl_frekuensi' => 10, 'keterangan' => 'data asli']);
    KoreksiTanggalPencairan::jalankan($this->actor, 1, 5, 11, 'Salah memilih periode');
    $p = DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->first();
    $r = DB::table('realisasi_anggarans')->where('id', 8)->first();
    expect((int) $p->id_tgl_frekuensi)->toBe(11)->and((int) $p->status_approval)->toBe(2)
        ->and((float) $p->total_pencairan)->toBe(400000.0)->and((int) $r->id_tgl_frekuensi)->toBe(11)
        ->and($r->keterangan)->toBe('data asli');
    $log = DB::table('activity_log')->where('log_name', 'koreksi_pencairan')->first();
    expect(json_decode($log->properties, true))->toMatchArray(['periode_asal' => 10, 'periode_tujuan' => 11, 'alasan' => 'Salah memilih periode']);
});

test('menolak peran lain dan periode luar kegiatan', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->with('SUPER_ADMIN')->andReturn(false);
    expect(fn () => KoreksiTanggalPencairan::jalankan($user, 1, 5, 11, 'Salah'))->toThrow(HttpException::class);
    expect(fn () => KoreksiTanggalPencairan::jalankan($this->actor, 1, 5, 12, 'Salah'))->toThrow(ValidationException::class);
    expect((int) DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->value('id_tgl_frekuensi'))->toBe(10);
});

test('menolak status lain periode sama dan alasan kosong', function () {
    expect(fn () => KoreksiTanggalPencairan::jalankan($this->actor, 1, 5, 10, 'Salah'))->toThrow(ValidationException::class);
    expect(fn () => KoreksiTanggalPencairan::jalankan($this->actor, 1, 5, 11, '  '))->toThrow(ValidationException::class);
    DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->update(['status_approval' => 1]);
    expect(fn () => KoreksiTanggalPencairan::jalankan($this->actor, 1, 5, 11, 'Salah'))->toThrow(ValidationException::class);
    expect((int) DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->value('id_tgl_frekuensi'))->toBe(10);
});

test('membatalkan koreksi jika riwayat tidak dapat dicatat', function () {
    config(['activitylog.enabled' => false]);
    try {
        expect(fn () => KoreksiTanggalPencairan::jalankan($this->actor, 1, 5, 11, 'Salah'))->toThrow(ValidationException::class);
        expect((int) DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->value('id_tgl_frekuensi'))->toBe(10);
    } finally {
        config(['activitylog.enabled' => true]);
    }
});

test('kegiatan mingguan mempertahankan realisasi pada periode LPJ tunggal', function () {
    DB::table('tanggal_pelaksanaan_kegiatan')->where('id', 1)->update(['frekuensi' => 2]);
    DB::table('realisasi_anggarans')->insert(['id' => 8, 'id_pencairan_anggaran' => 5, 'id_tgl_frekuensi' => 10, 'keterangan' => 'asli']);
    KoreksiTanggalPencairan::jalankan($this->actor, 1, 5, 11, 'Salah memilih sesi');
    expect((int) DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->value('id_tgl_frekuensi'))->toBe(11)
        ->and((int) DB::table('realisasi_anggarans')->where('id', 8)->value('id_tgl_frekuensi'))->toBe(10);
});

test('aksi dan opsi periode dievaluasi pada tabel pencairan', function () {
    $actor = new User;
    $actor->id = 7;
    $actor->setRelation('roles', new \Illuminate\Database\Eloquent\Collection([
        new \Spatie\Permission\Models\Role(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']),
    ]));
    auth()->setUser($actor);
    $manager = new PengajuanPencairanAnggaranRelationManager;
    $manager->ownerRecord = TanggalPelaksanaanKegiatan::findOrFail(1);
    $action = $manager->table(Table::make($manager))->getAction('koreksiTanggalPelaksanaan');
    $action->record(PengajuanPencairanAnggaran::findOrFail(5));
    expect($action->isVisible())->toBeTrue();
    $form = $action->getSchema(FilamentSchema::make($manager));
    $select = collect($form->getComponents())->first(fn ($component) => $component->getName() === 'id_tgl_frekuensi');
    expect(array_keys($select->getOptions()))->toEqual([10, 11]);
    $action->call(['data' => ['id_tgl_frekuensi' => 11, 'alasan' => 'Salah memilih tanggal']]);
    expect((int) DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->value('id_tgl_frekuensi'))->toBe(11);
    expect(PengajuanPencairanAnggaran::findOrFail(5)->tanggalFrekuensiPelaksanaanProject->tanggal_mulai)->toBe('2026-09-03');
    $action->record(new PengajuanPencairanAnggaran(['status_approval' => 0]));
    expect($action->isVisible())->toBeFalse();
});

test('form koreksi menyimpan melalui mounted action Livewire', function () {
    $actor = new User;
    $actor->id = 7;
    $actor->setRelation('roles', new \Illuminate\Database\Eloquent\Collection([
        new \Spatie\Permission\Models\Role(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']),
    ]));
    auth()->setUser($actor);
    DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->update(['jenis_pencairan_anggaran' => 'Cash']);
    DB::table('tanggal_frekuensi_pelaksanaan_projects')->where('id', 10)->update(['lpj_submitted_at' => '2026-10-19 15:07:09']);
    DB::table('approval_lpj')->insert(['id_tgl_frekuensi' => 10, 'status_approved' => 6]);
    Livewire::test(KoreksiTanggalPencairanLivewireHost::class)
        ->call('mountAction', 'koreksiTanggalPelaksanaan', [], ['table' => true, 'recordKey' => '5'])
        ->set('mountedActions.0.data.id_tgl_frekuensi', '11')
        ->set('mountedActions.0.data.alasan', 'Salah pilih periode')
        ->call('callMountedAction')
        ->assertHasNoErrors();
    expect((int) DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->value('id_tgl_frekuensi'))->toBe(11)
        ->and((int) DB::table('approval_lpj')->where('id_tgl_frekuensi', 10)->value('status_approved'))->toBe(6);
});

test('form koreksi menampilkan alasan saat LPJ sudah diproses', function () {
    $actor = new User;
    $actor->id = 7;
    $actor->setRelation('roles', new \Illuminate\Database\Eloquent\Collection([
        new \Spatie\Permission\Models\Role(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']),
    ]));
    auth()->setUser($actor);
    DB::table('tanggal_frekuensi_pelaksanaan_projects')->where('id', 10)->update(['lpj_submitted_at' => now()]);
    Livewire::test(KoreksiTanggalPencairanLivewireHost::class)
        ->call('mountAction', 'koreksiTanggalPelaksanaan', [], ['table' => true, 'recordKey' => '5'])
        ->set('mountedActions.0.data.id_tgl_frekuensi', '11')
        ->set('mountedActions.0.data.alasan', 'Salah pilih periode')
        ->call('callMountedAction')
        ->assertHasErrors(['mountedActions.0.data.id_tgl_frekuensi']);
    $notification = collect(session('filament.notifications'))->last();
    expect($notification['title'])->toBe('Tanggal pelaksanaan belum dapat dikoreksi')
        ->and($notification['body'])->toBe('LPJ periode terkait masih dalam proses atau sudah disetujui.')
        ->and((int) DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->value('id_tgl_frekuensi'))->toBe(10);
});

test('menolak LPJ terkirim pengembalian dan realisasi bernota atau bercatatan', function (string $condition) {
    if ($condition === 'lpj') DB::table('tanggal_frekuensi_pelaksanaan_projects')->where('id', 11)->update(['lpj_submitted_at' => now()]);
    if ($condition === 'lpj_asal') DB::table('tanggal_frekuensi_pelaksanaan_projects')->where('id', 10)->update(['lpj_submitted_at' => now()]);
    if ($condition === 'lpj_approved_tanpa_timestamp') DB::table('approval_lpj')->insert(['id_tgl_frekuensi' => 10, 'status_approved' => 1]);
    if ($condition === 'cashin') DB::table('cash_ins')->insert(['id_pengajuan_pencairan_anggaran' => 5]);
    if ($condition === 'cashin_periode') DB::table('cash_ins')->insert(['id_tanggal_frekuensi_pelaksanaan_project' => 10, 'sumber_pengembalian' => 'pencairan']);
    if ($condition === 'cashin_lpj') DB::table('cash_ins')->insert(['id_tanggal_frekuensi_pelaksanaan_project' => 10, 'sumber_pengembalian' => 'lpj']);
    if ($condition === 'defisit') DB::table('defisits')->insert(['id_tanggal_frekuensi_pelaksanaan_project' => 11]);
    if ($condition === 'nota') DB::table('realisasi_anggarans')->insert(['id_pencairan_anggaran' => 5, 'id_tgl_frekuensi' => 10, 'id_nota_realisasi_anggaran' => 4]);
    if ($condition === 'catatan') {
        DB::table('realisasi_anggarans')->insert(['id' => 8, 'id_pencairan_anggaran' => 5, 'id_tgl_frekuensi' => 10]);
        DB::table('catatan_realisasis')->insert(['id_realisasi_anggaran' => 8]);
    }
    expect(fn () => KoreksiTanggalPencairan::jalankan($this->actor, 1, 5, 11, 'Salah'))->toThrow(ValidationException::class);
    expect((int) DB::table('pengajuan_pencairan_anggarans')->where('id', 5)->value('id_tgl_frekuensi'))->toBe(10)
        ->and(DB::table('activity_log')->count())->toBe(0);
})->with(['lpj', 'lpj_asal', 'lpj_approved_tanpa_timestamp', 'cashin', 'cashin_periode', 'cashin_lpj', 'defisit', 'nota', 'catatan']);
