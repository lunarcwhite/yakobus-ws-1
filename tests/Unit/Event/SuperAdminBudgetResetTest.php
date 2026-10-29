<?php

use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\AnggaranProgramKerjaRelationManager;
use App\Models\AnggaranProgramKerja;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\LinimasaProgramKerja;
use App\Models\ProgramKerja;
use App\Models\SatuanFrekuensi;
use App\Models\SatuanKuantitas;
use App\Models\SatuanVolume;
use App\Models\SumberDana;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Models\User;
use App\Utils\Budget\SuperAdminBudgetResetHelper;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    if (DB::connection()->getDriverName() === 'sqlite') {
        DB::connection()->getPdo()->sqliteCreateFunction('FIELD', function (...$args) {
            $value = array_shift($args);
            $pos = array_search($value, $args);
            return $pos === false ? 0 : $pos + 1;
        });
    }

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->decimal('anggaran_awal', 15, 2)->nullable();
            $table->integer('jumlah_siswa')->nullable();
            $table->decimal('anggaran_per_siswa', 15, 2)->nullable();
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->string('status')->nullable();
            $table->integer('status_approval')->default(0);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_program_kerjas')) {
        Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->string('kegiatan');
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->dateTime('rencana_mulai')->nullable();
            $table->dateTime('rencana_selesai')->nullable();
            $table->string('output')->nullable();
            $table->dateTime('aktual_selesai')->nullable();
            $table->string('url_file')->nullable();
            $table->integer('status')->default(0);
            $table->string('input_phase')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_item_anggaran')) {
        Schema::create('kategori_item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori_item_anggaran');
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->decimal('max_perubahan_persen', 5, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('item_anggaran')) {
        Schema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
            $table->string('nama_item_anggaran');
            $table->string('satuan_item_anggaran')->nullable();
            $table->decimal('budget_item_anggaran', 15, 2)->default(0);
            $table->string('isEditable')->default('1');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_kuantitas')) {
        Schema::create('satuan_kuantitas', function (Blueprint $table) {
            $table->id();
            $table->string('satuan_kuantitas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_frekuensi')) {
        Schema::create('satuan_frekuensi', function (Blueprint $table) {
            $table->id();
            $table->string('satuan_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_volume')) {
        Schema::create('satuan_volume', function (Blueprint $table) {
            $table->id();
            $table->string('satuan_volume')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_dana')) {
        Schema::create('sumber_dana', function (Blueprint $table) {
            $table->id();
            $table->string('sumber_dana')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_sumber_dana')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->integer('q1_kuantitas')->default(1);
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->integer('q2_frekuensi')->default(1);
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->integer('q3_volume')->default(1);
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->string('input_phase')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->integer('q1_kuantitas')->default(1);
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->integer('q2_frekuensi')->default(1);
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->integer('q3_volume')->default(1);
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_outcome')) {
        Schema::create('output_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kegiatan_output_kunci')) {
        Schema::create('kegiatan_output_kunci', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('fase_program_kerja')) {
        Schema::create('fase_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_fase_aktifitas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('fase_aktifitas')) {
        Schema::create('fase_aktifitas', function (Blueprint $table) {
            $table->id();
            $table->string('fase')->nullable();
            $table->timestamps();
        });
    }
});

test('SuperAdminBudgetResetHelper::forceSyncBaseline creates baseline snapshot and completes linimasa task', function () {
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker Baseline Sync']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Manual Input',
        'id_employee' => 10,
    ]);

    // Simulasikan user yang menginput manual 2 budget line tanpa sinkronisasi
    $apk1 = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 101,
        'keterangan' => 'Honor Pembicara',
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 500000,
        'total_budget_line' => 500000,
    ]);

    $apk2 = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 102,
        'keterangan' => 'Konsumsi Snack',
        'q1_kuantitas' => 50,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 15000,
        'total_budget_line' => 750000,
    ]);

    // Pastikan belum ada update_anggaran_program_kerja sebelumnya
    expect($event->updateAnggaranProgramKerja()->count())->toBe(0);

    // Jalankan force sync baseline
    $result = SuperAdminBudgetResetHelper::forceSyncBaseline($event);

    expect($result['success'])->toBeTrue();
    expect($event->updateAnggaranProgramKerja()->count())->toBe(2);

    // Verifikasi relasi id_anggaran_program_kerja dan nilainya
    $backup1 = UpdateAnggaranProgramKerja::where('id_anggaran_program_kerja', $apk1->id)->first();
    expect($backup1)->not->toBeNull();
    expect((float) $backup1->harga_satuan)->toBe(500000.0);
    expect($backup1->id_tgl_event)->toBe($event->id);

    $backup2 = UpdateAnggaranProgramKerja::where('id_anggaran_program_kerja', $apk2->id)->first();
    expect($backup2)->not->toBeNull();
    expect((int) $backup2->q1_kuantitas)->toBe(50);
    expect((float) $backup2->harga_satuan)->toBe(15000.0);

    // Verifikasi task linimasa sinkronisasi berstatus selesai
    $linimasa = LinimasaProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $event->id)
        ->where('kegiatan', 'Sinkronisasi budget event')
        ->first();
    expect($linimasa)->not->toBeNull();
    expect($linimasa->status)->toBe(1);
    expect($linimasa->aktual_selesai)->not->toBeNull();
});

test('SuperAdminBudgetResetHelper::resetToDesign reverts changes, deletes rogue items, and restores missing baseline items', function () {
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker Undo Reset']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Reset',
        'id_employee' => 12,
    ]);

    // 1. Setup baseline desain di update_anggaran_program_kerja (Item A dan Item B)
    $backupA = UpdateAnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tgl_event' => $event->id,
        'id_item_anggaran' => 201,
        'keterangan' => 'Sewa Gedung Baseline',
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 2000000,
        'total_budget_line' => 2000000,
    ]);

    $backupB = UpdateAnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tgl_event' => $event->id,
        'id_item_anggaran' => 202,
        'keterangan' => 'Sound System Baseline',
        'q1_kuantitas' => 2,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 300000,
        'total_budget_line' => 600000,
    ]);

    // 2. Di perencanaan:
    // - Item A dimodifikasi harganya membengkak ke 3500000
    $activeA = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 201,
        'keterangan' => 'Sewa Gedung (Dimodifikasi)',
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 3500000,
        'total_budget_line' => 3500000,
    ]);
    $backupA->update(['id_anggaran_program_kerja' => $activeA->id]);

    // - Item B terhapus (tidak ada di anggaran_program_kerja aktif)

    // - Item C adalah baris rogue yang ditambahkan tanpa baseline
    $activeRogue = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 999,
        'keterangan' => 'Rogue Line Tanpa Baseline',
        'q1_kuantitas' => 10,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 50000,
        'total_budget_line' => 500000,
    ]);

    expect($event->anggaranProgramKerja()->count())->toBe(2);

    // 3. Jalankan resetToDesign
    $result = SuperAdminBudgetResetHelper::resetToDesign($event);

    expect($result['success'])->toBeTrue();

    // 4. Verifikasi hasil reset:
    // - Rogue line harus dihapus
    expect(AnggaranProgramKerja::find($activeRogue->id))->toBeNull();

    // - Item A harus dikembalikan ke harga baseline 2000000
    $activeA->refresh();
    expect((float) $activeA->harga_satuan)->toBe(2000000.0);
    expect($activeA->keterangan)->toBe('Sewa Gedung Baseline');

    // - Item B yang terhapus harus dipulihkan
    $restoredB = AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $event->id)
        ->where('id_item_anggaran', 202)
        ->first();
    expect($restoredB)->not->toBeNull();
    expect((int) $restoredB->q1_kuantitas)->toBe(2);
    expect((float) $restoredB->harga_satuan)->toBe(300000.0);

    // Total record aktif harus 2 (Item A dan Item B)
    expect($event->anggaranProgramKerja()->count())->toBe(2);
});

test('SuperAdminBudgetResetHelper::resetToDesign returns false if no baseline exists', function () {
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker No Baseline']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event No Baseline',
    ]);

    $result = SuperAdminBudgetResetHelper::resetToDesign($event);

    expect($result['success'])->toBeFalse();
    expect($result['message'])->toContain('Tidak ditemukan data baseline Desain');
});

test('Super Admin actions visibility closures evaluate accurately for SUPER_ADMIN vs non-admin', function () {
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker Role Test']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Role Test',
    ]);

    // Case 1: Tidak ada baseline update_anggaran_program_kerja
    // Buat mock user SUPER_ADMIN
    $adminUser = Mockery::mock(User::class)->makePartial();
    $adminUser->id = 1;
    $adminUser->shouldReceive('hasRole')->with('SUPER_ADMIN')->andReturn(true);
    $adminUser->shouldReceive('hasRole')->withAnyArgs()->andReturnUsing(fn($role) => in_array('SUPER_ADMIN', (array) $role));
    $adminUser->shouldReceive('organizationIds')->andReturn([1]);

    // Buat mock user non-admin (PIC)
    $picUser = Mockery::mock(User::class)->makePartial();
    $picUser->id = 2;
    $picUser->shouldReceive('hasRole')->with('SUPER_ADMIN')->andReturn(false);
    $picUser->shouldReceive('hasRole')->withAnyArgs()->andReturnUsing(fn($role) => in_array('PIC', (array) $role));
    $picUser->shouldReceive('organizationIds')->andReturn([1]);

    // Instansiasi RelationManager
    $manager = new AnggaranProgramKerjaRelationManager();
    $manager->ownerRecord = $event;
    $manager->pageClass = ViewTanggalPelaksanaanKegiatan::class;

    $table = $manager->table(new Table($manager));

    $resetAction = $table->getAction('reset_to_design_budget');
    $forceSyncAction = $table->getAction('force_sync_baseline');
    $setAllNewAction = $table->getAction('set_all_as_new_planning_budget');

    expect($resetAction)->not->toBeNull();
    expect($forceSyncAction)->not->toBeNull();
    expect($setAllNewAction)->not->toBeNull();

    // 1. Saat PIC login
    auth()->setUser($picUser);
    expect($resetAction->isVisible())->toBeFalse();
    expect($forceSyncAction->isVisible())->toBeFalse();
    expect($setAllNewAction->isVisible())->toBeFalse();

    // 2. Saat SUPER_ADMIN login, tapi updateAnggaranProgramKerja belum ada
    auth()->setUser($adminUser);
    expect($forceSyncAction->isVisible())->toBeTrue();
    expect($setAllNewAction->isVisible())->toBeTrue();
    // reset_to_design_budget relies on updateAnggaranProgramKerja()->exists()
    expect($resetAction->isVisible())->toBeFalse();

    // 3. Setelah updateAnggaranProgramKerja dibuat
    UpdateAnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tgl_event' => $event->id,
        'id_item_anggaran' => 301,
        'harga_satuan' => 100000,
    ]);

    expect($resetAction->isVisible())->toBeTrue();
    expect($setAllNewAction->isVisible())->toBeTrue();
});

test('SuperAdminBudgetResetHelper::convertToNewPlanningBudget clears baseline snapshot and sets all lines as new planning budget (Design Rp 0)', function () {
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Convert Test',
        'status_approval' => \App\Enums\StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Kolaborasi Convert Test',
    ]);

    // Simulasikan kasus di mana ada baris anggaran aktif yang keliru ber-input_phase 'Desain'
    $apk1 = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 101,
        'q1_kuantitas' => 1,
        'harga_satuan' => 3180000,
        'total_budget_line' => 3180000,
        'input_phase' => 'Desain',
    ]);

    $apk2 = AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 102,
        'q1_kuantitas' => 1,
        'harga_satuan' => 4550000,
        'total_budget_line' => 4550000,
        'input_phase' => 'Desain',
    ]);

    // Dan ada snapshot keliru di update_anggaran_program_kerja
    UpdateAnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tgl_event' => $event->id,
        'id_anggaran_program_kerja' => $apk1->id,
        'id_item_anggaran' => 101,
        'q1_kuantitas' => 1,
        'harga_satuan' => 3180000,
        'total_budget_line' => 3180000,
    ]);

    UpdateAnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tgl_event' => $event->id,
        'id_anggaran_program_kerja' => $apk2->id,
        'id_item_anggaran' => 102,
        'q1_kuantitas' => 1,
        'harga_satuan' => 4550000,
        'total_budget_line' => 4550000,
    ]);

    expect(UpdateAnggaranProgramKerja::where('id_tgl_event', $event->id)->count())->toBe(2);

    // Jalankan convertToNewPlanningBudget
    $res = SuperAdminBudgetResetHelper::convertToNewPlanningBudget($event);

    expect($res['success'])->toBeTrue();

    // 1. Snapshot update_anggaran_program_kerja harus terhapus bersih (0 record)
    expect(UpdateAnggaranProgramKerja::where('id_tgl_event', $event->id)->count())->toBe(0);

    // 2. Seluruh anggaran aktif harus memiliki input_phase = 'Planning'
    $activeLines = AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $event->id)->get();
    expect($activeLines)->toHaveCount(2);
    foreach ($activeLines as $line) {
        expect($line->input_phase)->toBe('Planning');
    }

    // 3. getDesignBudget harus mengembalikan 0.0 dan getPlanningBudget mengembalikan total
    $event->refresh();
    expect(\App\Utils\Budget\BudgetPhaseCalculator::getDesignBudget($event))->toBe(0.0)
        ->and(\App\Utils\Budget\BudgetPhaseCalculator::getPlanningBudget($event, strictPlanning: false))->toBe(7730000.0);

    // 4. EventBudgetRuleHelper harus menandainya sebagai Budget line baru (Design: Rp 0)
    $rule = \App\Utils\Event\EventBudgetRuleHelper::checkBudgetRule($event);
    expect($rule['message'])->toBe('Budget line baru (Design: Rp 0)')
        ->and($rule['color'])->toBe('warning');
});

test('AnggaranProgramKerjaRelationManager table summarizer closure renders Design Rp 0 when no backup exists and all lines are Planning', function () {
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Summarizer Test',
        'status_approval' => \App\Enums\StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Summarizer Test',
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 101,
        'q1_kuantitas' => 1,
        'harga_satuan' => 2500000,
        'total_budget_line' => 2500000,
        'input_phase' => 'Planning',
    ]);

    $manager = new AnggaranProgramKerjaRelationManager();
    $manager->ownerRecord = $event;
    $manager->pageClass = ViewTanggalPelaksanaanKegiatan::class;

    $table = $manager->table(new Table($manager));
    $columns = $table->getColumns();

    $totalColumn = collect($columns)->first(fn($c) => $c->getName() === 'total_budget_line');
    expect($totalColumn)->not->toBeNull();

    $summarizers = $totalColumn->getSummarizers();
    expect($summarizers)->not->toBeEmpty();

    $summarizer = $summarizers[0];
    $closure = (new \ReflectionProperty($summarizer, 'using'))->getValue($summarizer);

    // Jalankan closure summarizer secara nyata dengan query builder
    $query = DB::table('anggaran_program_kerja')->where('id_tanggal_pelaksanaan_kegiatan', $event->id);
    $htmlResult = $closure->call($manager, $query);

    expect((string) $htmlResult)->toContain('Design: Rp 0')
        ->and((string) $htmlResult)->toContain('Planning Rp 2.500.000');
});

test('AnggaranProgramKerjaRelationManager view_design_budget_details_header action schema hides Cetak PDF button', function () {
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Header Action Test',
        'status_approval' => \App\Enums\StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Header Action Test',
    ]);

    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => 101,
        'q1_kuantitas' => 1,
        'harga_satuan' => 1500000,
        'total_budget_line' => 1500000,
        'input_phase' => 'Desain',
    ]);

    $manager = new AnggaranProgramKerjaRelationManager();
    $manager->ownerRecord = $event;
    $manager->pageClass = ViewTanggalPelaksanaanKegiatan::class;

    $table = $manager->table(new Table($manager));
    $headerActions = $table->getHeaderActions();

    $viewDesignAction = collect($headerActions)->first(fn($a) => $a instanceof \Filament\Actions\Action && $a->getName() === 'view_design_budget_details_header');
    expect($viewDesignAction)->not->toBeNull();

    $schemaClosure = (new \ReflectionProperty($viewDesignAction, 'schema'))->getValue($viewDesignAction);
    $components = $schemaClosure->call($manager);

    expect($components)->not->toBeEmpty();
    $html = (string) $components[0]->getContent();
    expect($html)->not->toContain('Cetak PDF')
        ->and($html)->not->toContain('submit/perencanaan/budget');
});

test('AnggaranProgramKerjaRelationManager has cetak_proposal header action pointing to submit.perencanaan.budget', function () {
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Cetak Action Test',
        'status_approval' => \App\Enums\StatusApproval::DIAPPROVE_PLH,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Cetak Action Test',
    ]);

    $manager = new AnggaranProgramKerjaRelationManager();
    $manager->ownerRecord = $event;
    $manager->pageClass = ViewTanggalPelaksanaanKegiatan::class;

    $table = $manager->table(new Table($manager));
    $headerActions = $table->getHeaderActions();

    $cetakAction = collect($headerActions)->first(fn($a) => $a instanceof \Filament\Actions\Action && $a->getName() === 'cetak_proposal');
    expect($cetakAction)->not->toBeNull();
    expect($cetakAction->getLabel())->toBe('Cetak Proposal');
    expect($cetakAction->getIcon())->toBe('heroicon-o-printer');
    expect($cetakAction->getColor())->toBe('primary');
    expect($cetakAction->shouldOpenUrlInNewTab())->toBeTrue();

    $urlClosure = (new \ReflectionProperty($cetakAction, 'url'))->getValue($cetakAction);
    $url = $urlClosure->call($manager);
    expect($url)->toContain('/submit/perencanaan/budget')
        ->and($url)->toContain('projectId=' . $proker->id)
        ->and($url)->toContain('eventId=' . $event->id);
});




