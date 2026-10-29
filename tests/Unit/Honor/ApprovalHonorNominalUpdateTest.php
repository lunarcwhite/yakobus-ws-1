<?php

use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Honor\ApprovalHonorKeuangan;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorEkskur;
use App\Models\HonorNonEkskur;
use App\Models\HonorPendalamanMateri;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\RekapHonorPerOrang;
use App\Models\TahunPelajaran;
use App\Models\User;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

test('honor modal switches records on the same Livewire component', function () {
    foreach (['role_has_permissions', 'model_has_permissions', 'model_has_roles', 'permissions', 'roles'] as $permissionTable) {
        Schema::dropIfExists($permissionTable);
    }
    (require database_path('migrations/2025_11_06_063800_create_permission_tables.php'))->up();
    Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Modal Admin', 'email' => 'modal-admin@test.com', 'password' => 'secret']);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);
    [$first, $second] = Model::withoutEvents(fn() => [
        PengajuanHonor::create([
            'nama_employee' => 'COACH FIRST', 'kegiatan' => 'FIRST EVENT', 'unit' => 'SMA',
            'bulan' => '8', 'tahun' => 2026, 'fee' => 110000, 'transport' => false,
            'total_amount' => 110000, 'source' => 'Non-Ekskur',
            'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        ]),
        PengajuanHonor::create([
            'nama_employee' => 'COACH SECOND', 'kegiatan' => 'SECOND EVENT', 'unit' => 'SD',
            'bulan' => '9', 'tahun' => 2026, 'fee' => 220000, 'transport' => true,
            'total_amount' => 280000, 'source' => 'Non-Ekskur',
            'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        ]),
    ]);
    $test = \Livewire\Livewire::test(ApprovalHonorKeuangan::class)
        ->mountTableAction('edit_nominal', $first)
        ->assertTableActionDataSet(['fee' => '110000', 'transport' => false])
        ->unmountTableAction()
        ->mountTableAction('edit_nominal', $second)
        ->assertTableActionDataSet(['fee' => '220000', 'transport' => true]);
    expect($test->instance()->getMountedAction()->getRecord()->getKey())->toBe($second->getKey());
    expect($test->instance()->getMountedAction()->getModalHeading())->toBe('Ubah Honor - COACH SECOND');
    $modalPartial = implode('', $test->effects['partials'] ?? []);
    expect($modalPartial)->toContain('Ubah Honor - COACH SECOND')
        ->not->toContain('Ubah Honor - COACH FIRST');
    $schema = $test->instance()->getSchema('mountedActionSchema0');
    $entries = collect($schema->getComponents())->keyBy(fn($component) => $component->getName());
    expect((float) $entries['total_saat_ini']->getState())->toBe(280000.0);
    $test->setTableActionData(['fee' => '330000', 'transport' => false])
        ->callMountedTableAction()
        ->assertHasNoErrors();
    expect((float) $second->fresh()->fee)->toBe(330000.0)
        ->and($second->fresh()->transport)->toBeFalse()
        ->and((float) $first->fresh()->fee)->toBe(110000.0);
    $test->mountTableAction('edit_nominal', $first)
        ->assertTableActionDataSet(['fee' => '110000', 'transport' => false])
        ->unmountTableAction()
        ->mountTableAction('edit_nominal', $second)
        ->assertTableActionDataSet(['fee' => '330000', 'transport' => false]);

    // Rendering another row must not rebind the already mounted modal's fields.
    $page = new ApprovalHonorKeuangan();
    $action = $page->table(Table::make($page))->getAction('edit_nominal');
    $firstAction = $action->getClone()->record($first);
    $secondAction = $action->getClone()->record($second);
    $firstSchema = $firstAction->getSchema(\Filament\Schemas\Schema::make($page)->model($first)->statePath('mountedActions.0.data'));
    $secondSchema = $secondAction->getSchema(\Filament\Schemas\Schema::make($page)->model($second)->statePath('mountedActions.1.data'));
    $firstAction->mount(['schema' => $firstSchema]);
    $secondAction->mount(['schema' => $secondSchema]);
    $firstEntries = collect($firstSchema->getComponents())->keyBy(fn($component) => $component->getName());
    expect((float) $firstEntries['total_saat_ini']->getState())->toBe(110000.0);
});

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('rincian_honor');
    Schema::dropIfExists('catatan_rincian_honor');
    Schema::dropIfExists('activity_log');
    Schema::dropIfExists('honor');
    Schema::dropIfExists('honor_bina_prestasi_akademik');
    Schema::dropIfExists('honor_bina_prestasi_non_akademik');
    Schema::dropIfExists('master_fee_bina_prestasi_akademik');
    Schema::dropIfExists('master_fee_bina_prestasi_non_akademik');
    Schema::dropIfExists('honor_pendalaman_materi');
    Schema::dropIfExists('master_fee_pendalaman_materi');
    Schema::dropIfExists('ekstrakurikulers');
    Schema::dropIfExists('outcome');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('siswas');
    Schema::dropIfExists('kelas');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('fee_transports');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');

    Schema::create('activity_log', function ($table) {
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

    Schema::create('siswas', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('kegiatan')->nullable();
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function ($table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('organization', function ($table) {
        $table->id();
        $table->string('nama_organization');
        $table->decimal('anggaran_awal', 15, 2)->default(0);
        $table->decimal('anggaran_organization', 15, 2)->default(0);
        $table->integer('jumlah_siswa')->default(0);
        $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
        $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
        $table->boolean('tampilkan_di_filter')->default(true);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('bidang', function ($table) {
        $table->id();
        $table->string('nama_bidang');
        $table->timestamps();
    });

    Schema::create('program_kerja', function ($table) {
        $table->id();
        $table->string('nama_program_kerja');
        $table->string('kode_program_kerja')->nullable();
        $table->string('status_input_project')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('outcome', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('deskripsi')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function ($table) {
        $table->id();
        $table->string('nama');
        $table->string('unit')->nullable();
        $table->boolean('is_eksternal')->default(false);
        $table->timestamps();
    });

    Schema::create('honor', function ($table) {
        $table->id();
        $table->string('bulan');
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('ekstrakurikuler')->nullable();
        $table->float('fee')->nullable();
        $table->string('link_absensi')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->string('monitoring_id')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->timestamps();
    });

    Schema::create('rincian_honor', function ($table) {
        $table->id();
        $table->string('bulan');
        $table->string('kegiatan')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->date('tanggal')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->float('jumlah_honor')->nullable();
        $table->string('keterangan')->nullable();
        $table->string('bukti')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_akademik', function ($table) {
        $table->id();
        $table->string('monitoring_id')->nullable();
        $table->string('bp_id')->nullable();
        $table->string('bp_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->string('bulan')->nullable();
        $table->float('fee')->nullable();
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->timestamps();
    });

    Schema::create('honor_pendalaman_materi', function ($table) {
        $table->id();
        $table->string('monitoring_id')->nullable();
        $table->string('pm_id')->nullable();
        $table->string('pm_kelas_id')->nullable();
        $table->string('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->string('bulan')->nullable();
        $table->float('fee')->nullable();
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function ($table) {
        $table->id();
        $table->string('bulan')->nullable();
        $table->unsignedInteger('tahun')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->double('total_amount', 15, 2)->default(0);
        $table->string('source')->nullable();
        $table->integer('status_approval')->default(0);
        $table->timestamp('submitted_at')->nullable();
        $table->timestamp('approved_ku_at')->nullable();
        $table->timestamp('approved_at')->nullable();
        $table->timestamp('rejected_at')->nullable();
        $table->text('catatan')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->string('tanggal')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->nullableMorphs('honorable');
        $table->timestamps();
    });

    Schema::create('rekap_honor_per_orangs', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('nama');
        $table->string('bulan');
        $table->unsignedInteger('tahun')->nullable();
        $table->double('total_honor', 15, 2)->default(0);
        $table->double('dibayarkan', 15, 2)->default(0);
        $table->date('tanggal_dibayarkan')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });

    Schema::create('fee_transports', function ($table) {
        $table->id();
        $table->double('jumlah', 15, 2)->default(60000);
        $table->timestamps();
    });

    \App\Models\FeeTransport::create(['jumlah' => 60000]);

    if (!Schema::hasTable('users')) {
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function ($table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    Role::firstOrCreate(['name' => 'SUPER_ADMIN']);
    Role::firstOrCreate(['name' => 'KEUANGAN']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT']);

    TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2027-06-30',
        'is_active' => true,
    ]);
});

test('updating fee on PengajuanHonor preserves dirty fee and synchronizes to HonorEkskur', function () {
    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Renang',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $ekskur = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Renang',
        'guru_pendukung_api' => 'PELATIH RENANG',
        'tanggal_pertemuan' => '2026-08-15',
        'fee' => 100000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
    ]);

    $pengajuan = $ekskur->pengajuanHonor;
    expect($pengajuan)->not->toBeNull()
        ->and((float) $pengajuan->fee)->toBe(100000.0)
        ->and((float) $pengajuan->total_amount)->toBe(100000.0);

    // Keuangan updates fee to 150000
    $pengajuan->update(['fee' => 150000.0]);

    $pengajuan->refresh();
    $ekskur->refresh();

    // Both should be updated to 150000 and total_amount should match
    expect((float) $pengajuan->fee)->toBe(150000.0)
        ->and((float) $pengajuan->total_amount)->toBe(150000.0)
        ->and((float) $ekskur->fee)->toBe(150000.0);
});

test('updating fee on Non-Ekskur PengajuanHonor synchronizes to HonorNonEkskur jumlah_honor and recalculates with transport', function () {
    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMP', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Kegiatan Retret',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    $tgl = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'kegiatan' => 'Sesi 1',
    ]);

    $nonEkskur = HonorNonEkskur::create([
        'bulan' => '8',
        'kegiatan' => 'Pendamping Retret',
        'id_tanggal_pelaksanaan_kegiatan' => $tgl->id,
        'nama_employee' => 'PEMATERI EKSTERNAL',
        'tanggal' => '2026-08-10',
        'jumlah_honor' => 200000.0,
    ]);

    $pengajuan = $nonEkskur->pengajuanHonor;
    expect($pengajuan)->not->toBeNull()
        ->and((float) $pengajuan->fee)->toBe(200000.0)
        ->and($pengajuan->transport)->toBeTrue() // external teacher has transport true by default
        ->and((float) $pengajuan->total_amount)->toBe(260000.0); // 200000 + 60000

    // Keuangan updates fee to 250000
    $pengajuan->update(['fee' => 250000.0]);

    $pengajuan->refresh();
    $nonEkskur->refresh();

    expect((float) $pengajuan->fee)->toBe(250000.0)
        ->and((float) $pengajuan->total_amount)->toBe(310000.0) // 250000 + 60000
        ->and((float) $nonEkskur->jumlah_honor)->toBe(250000.0);
});

test('updating fee on PengajuanHonor automatically recalculates RekapHonorPerOrang total_honor', function () {
    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'TK', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Lukis',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $ekskur = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Lukis',
        'guru_pendukung_api' => 'GURU LUKIS',
        'tanggal_pertemuan' => '2026-08-12',
        'fee' => 80000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
    ]);

    $rekap = RekapHonorPerOrang::create([
        'nama' => 'GURU LUKIS',
        'bulan' => '8',
        'tahun' => 2026,
        'total_honor' => 80000.0,
        'dibayarkan' => 0,
    ]);

    $pengajuan = $ekskur->pengajuanHonor;
    $pengajuan->update(['rekap_honor_per_orang_id' => $rekap->id]);

    $rekap->refresh();
    expect((float) $rekap->total_honor)->toBe(80000.0);

    // Keuangan updates fee
    $pengajuan->update(['fee' => 120000.0]);

    $rekap->refresh();
    expect((float) $rekap->total_honor)->toBe(120000.0);
});

test('ApprovalHonorKeuangan displays fee and transport and restricts the edit modal by role', function () {
    $keuanganUser = User::create(['name' => 'Finance Staff', 'email' => 'finance@test.com', 'password' => 'secret']);
    $keuanganUser->assignRole('KEUANGAN');

    $superAdminUser = User::create(['name' => 'Admin Staff', 'email' => 'admin@test.com', 'password' => 'secret']);
    $superAdminUser->assignRole('SUPER_ADMIN');

    $kepalaUnitUser = User::create(['name' => 'KU Staff', 'email' => 'ku@test.com', 'password' => 'secret']);
    $kepalaUnitUser->assignRole('KEPALA_UNIT');

    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    $tp = TahunPelajaran::first();
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Basket',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $ekskur = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Basket',
        'guru_pendukung_api' => 'COACH BASKET',
        'tanggal_pertemuan' => '2026-08-18',
        'fee' => 100000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
    ]);
    $record = $ekskur->pengajuanHonor;

    $page = new ApprovalHonorKeuangan();
    $table = $page->table(Table::make($page));
    $feeColumn = $table->getColumn('fee');
    $transportColumn = $table->getColumn('transport');

    // 1. As KEUANGAN
    Auth::login($keuanganUser);
    $feeColumn->record($record);
    $transportColumn->record($record);
    expect($feeColumn)->toBeInstanceOf(\Filament\Tables\Columns\TextColumn::class)
        ->and($transportColumn)->toBeInstanceOf(\Filament\Tables\Columns\CheckboxColumn::class)
        ->and($transportColumn->isDisabled())->toBeFalse()
        ->and($table->getAction('edit_nominal')->record($record)->isVisible())->toBeTrue();

    // 2. As SUPER_ADMIN
    Auth::login($superAdminUser);
    $feeColumn->record($record);
    $transportColumn->record($record);
    expect($table->getAction('edit_nominal')->record($record)->isVisible())->toBeTrue();

    // 3. As KEPALA_UNIT
    Auth::login($kepalaUnitUser);
    $feeColumn->record($record);
    $transportColumn->record($record);
    $action = $table->getAction('edit_nominal')->record($record);
    expect($action->isVisible())->toBeFalse();
    expect($transportColumn->isDisabled())->toBeTrue();
    expect(fn() => $action->call(['data' => ['fee' => '200000', 'transport' => true]]))
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    expect((float) $record->fresh()->fee)->toBe(100000.0);
});

test('ApprovalHonorKeuangan rejects a stale modal when the rekap has since been paid', function () {
    $keuanganUser = User::create(['name' => 'Finance Staff 2', 'email' => 'finance2@test.com', 'password' => 'secret']);
    $keuanganUser->assignRole('KEUANGAN');
    Auth::login($keuanganUser);

    $rekap = RekapHonorPerOrang::create([
        'nama' => 'COACH TARI',
        'bulan' => '8',
        'tahun' => 2026,
        'total_honor' => 150000.0,
        'dibayarkan' => 150000.0, // ALREADY PAID!
    ]);

    $org = Organization::create(['nama_organization' => 'SD', 'is_active' => true]);
    $tp = TahunPelajaran::first();
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Tari',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $ekskur = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Tari',
        'guru_pendukung_api' => 'COACH TARI',
        'tanggal_pertemuan' => '2026-08-19',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
    ]);
    $record = $ekskur->pengajuanHonor;
    $record->update(['rekap_honor_per_orang_id' => $rekap->id]);
    $record->update(['status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE]);

    $page = new ApprovalHonorKeuangan();
    $table = $page->table(new Table($page));
    $action = $table->getAction('edit_nominal')->record($record);
    expect($action->isVisible())->toBeFalse();
    expect($table->getColumn('transport')->record($record)->isDisabled())->toBeTrue();
    $rekap->update(['dibayarkan' => 0]);
    $record->unsetRelation('rekapHonorPerOrang');
    expect($action->isVisible())->toBeTrue();
    $rekap->update(['dibayarkan' => 150000]);
    expect(fn() => $action->call(['data' => ['fee' => '200000', 'transport' => true]]))
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    expect((float) $record->fresh()->fee)->toBe(150000.0)
        ->and($record->fresh()->transport)->toBeFalse();
});

test('ApprovalHonorKeuangan edit_nominal action updates fee and parent honorable', function () {
    $keuanganUser = User::create(['name' => 'Finance Staff 3', 'email' => 'finance3@test.com', 'password' => 'secret']);
    $keuanganUser->assignRole('KEUANGAN');
    Auth::login($keuanganUser);

    $org = Organization::create(['nama_organization' => 'SMP', 'is_active' => true]);
    $tp = TahunPelajaran::first();
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Robotik',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $ekskur = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Robotik',
        'guru_pendukung_api' => 'COACH ROBOTIK',
        'tanggal_pertemuan' => '2026-08-21',
        'fee' => 120000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
    ]);
    $record = $ekskur->pengajuanHonor;

    $page = new ApprovalHonorKeuangan();
    $table = $page->table(new Table($page));
    $editNominalAction = $table->getAction('edit_nominal');

    expect($editNominalAction)->not->toBeNull()
        ->and($editNominalAction->isVisible($record))->toBeTrue();

    // Call action with formatted string '175,000'
    $record->update(['status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT]);
    $rekap = RekapHonorPerOrang::create([
        'nama' => $record->nama_employee, 'bulan' => '8', 'tahun' => 2026,
        'total_honor' => 120000, 'dibayarkan' => 0,
    ]);
    $record->update(['rekap_honor_per_orang_id' => $rekap->id]);
    $schema = $editNominalAction->record($record)->getSchema(
        \Filament\Schemas\Schema::make($page)->model($record)->statePath('mountedActions.0.data')
    );
    $components = collect($schema->getComponents())->keyBy(fn($component) => $component->getName());
    expect($components['periode_honor']->getState())->toContain('2026')
        ->and((float) $components['total_saat_ini']->getState())->toBe(120000.0)
        ->and($components->has('transport'))->toBeTrue();
    $editNominalAction->mount(['schema' => $schema]);
    expect($components['transport']->getState())->toBeFalse();
    $record->fresh()->update(['transport' => true]);
    $editNominalAction->mount(['schema' => $schema]);
    expect($components['transport']->getState())->toBeTrue();
    $editNominalAction->record($record)->call(['data' => ['fee' => '175,000', 'transport' => true]]);

    $record->refresh();
    $ekskur->refresh();

    expect((float) $record->fee)->toBe(175000.0)
        ->and($record->transport)->toBeTrue()
        ->and((float) $record->total_amount)->toBe(235000.0)
        ->and((float) $rekap->fresh()->total_honor)->toBe(235000.0)
        ->and((float) $ekskur->fee)->toBe(175000.0);

    $params = ['format' => 'per-kegiatan', 'bulan' => '8', 'status' => 'all_active'];
    $this->get(route('honor.cetak-rekap', $params))->assertOk()
        ->assertViewHas('grandTotalHonor', 175000.0)
        ->assertViewHas('grandTotalTransport', 60000.0)
        ->assertViewHas('grandTotalAll', 235000.0);
    $this->get(route('honor.cetak-rekap', array_merge($params, ['cetak' => 'pdf'])))
        ->assertOk()->assertHeader('content-type', 'application/pdf');

    foreach (['-1', 'invalid', ''] as $invalidFee) {
        expect(fn() => $editNominalAction->call(['data' => ['fee' => $invalidFee, 'transport' => false]]))
            ->toThrow(\Illuminate\Validation\ValidationException::class);
    }
    expect((float) $record->fresh()->fee)->toBe(175000.0);

    $editNominalAction->call(['data' => ['fee' => '0', 'transport' => false]]);
    expect((float) $record->fresh()->total_amount)->toBe(0.0)
        ->and($record->fresh()->transport)->toBeFalse()
        ->and((float) $rekap->fresh()->total_honor)->toBe(0.0);

    $keuanganUser->assignRole('KEPALA_UNIT');
    session(['active_role' => 'KEPALA_UNIT']);
    expect(fn() => $editNominalAction->call(['data' => ['fee' => '1', 'transport' => false]]))
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    session()->forget('active_role');
    $record->update(['status_approval' => StatusApprovalProposal::DIAJUKAN]);
    expect(fn() => $editNominalAction->call(['data' => ['fee' => '1', 'transport' => false]]))
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    Auth::logout();
    expect(fn() => $editNominalAction->call(['data' => ['fee' => '1', 'transport' => false]]))
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    expect((float) $record->fresh()->fee)->toBe(0.0);
});
