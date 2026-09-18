<?php

use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Honor\ApprovalHonorKeuangan;
use App\Models\Employee;
use App\Models\HonorEkskur;
use App\Models\HonorNonEkskur;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\RekapHonorPerOrang;
use App\Models\TahunPelajaran;
use App\Models\User;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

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
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('anggaran_program_kerja', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_pelaksanaan')->nullable();
        $table->decimal('total_budget_line', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('rekap_honor_per_orangs', function ($table) {
        $table->id();
        $table->integer('bulan');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->decimal('total_honor', 15, 2)->default(0);
        $table->decimal('dibayarkan', 15, 2)->default(0);
        $table->date('tanggal_dibayarkan')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });

    Schema::create('rincian_honor', function ($table) {
        $table->id();
        $table->integer('bulan');
        $table->string('kegiatan')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->date('tanggal')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->decimal('jumlah_honor', 15, 2)->default(0);
        $table->text('keterangan')->nullable();
        $table->string('bukti')->nullable();
        $table->timestamps();
    });

    Schema::create('catatan_rincian_honor', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_rincian_honor');
        $table->text('catatan');
        $table->unsignedBigInteger('created_by')->nullable();
        $table->timestamps();
    });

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

    Schema::create('outcome', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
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
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('bidang', function ($table) {
        $table->id();
        $table->string('nama_bidang')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function ($table) {
        $table->id();
        $table->string('nama');
        $table->string('unit')->nullable();
        $table->string('employee_id')->nullable();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function ($table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function ($table) {
        $table->id();
        $table->string('nama_program_kerja');
        $table->string('kode_program_kerja')->nullable();
        $table->string('status_input_project')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('ekstrakurikulers', function ($table) {
        $table->id();
        $table->string('nama');
        $table->timestamps();
    });

    Schema::create('fee_transports', function ($table) {
        $table->id();
        $table->decimal('jumlah', 15, 2)->default(60000);
        $table->timestamps();
    });

    Schema::create('honor', function ($table) {
        $table->id();
        $table->string('bulan');
        $table->string('ekstrakurikuler')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('monitoring_id')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->string('link_absensi')->nullable();
        $table->string('waktu_pertemuan')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function ($table) {
        $table->id();
        $table->morphs('honorable');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->string('jenis_pelatih')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->string('source')->nullable();
        $table->integer('bulan');
        $table->integer('tahun')->nullable();
        $table->date('tanggal')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->integer('status_approval')->default(0);
        $table->text('catatan')->nullable();
        $table->timestamp('submitted_at')->nullable();
        $table->timestamp('approved_ku_at')->nullable();
        $table->timestamp('approved_at')->nullable();
        $table->timestamp('rejected_at')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamps();
    });

    \App\Models\FeeTransport::create(['jumlah' => 60000]);

    TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2027-06-30',
        'is_active' => true,
    ]);
});

test('single record batal_approve resets status to DIAPPROVE_KEPALA_UNIT and unlinks rekap', function () {
    Http::fake();

    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMP', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Panitia Ujian',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    $tglKegiatan = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
    ]);

    $emp = Employee::create(['nama' => 'Guru NonEkskur', 'unit' => 'SMP']);

    $rekap = RekapHonorPerOrang::create([
        'bulan' => 8,
        'id_employee' => $emp->id,
        'nama' => $emp->nama,
        'id_organization' => $org->id,
        'total_honor' => 200000,
        'dibayarkan' => 0,
    ]);

    $rincian = HonorNonEkskur::create([
        'bulan' => 8,
        'kegiatan' => 'Panitia Ujian',
        'id_tanggal_pelaksanaan_kegiatan' => $tglKegiatan->id,
        'id_employee' => $emp->id,
        'tanggal' => '2026-08-15',
        'jumlah_honor' => 200000,
    ]);

    $pengajuan = $rincian->pengajuanHonor;
    $pengajuan->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
        'rekap_honor_per_orang_id' => $rekap->id,
    ]);

    $page = new ApprovalHonorKeuangan();
    $page->activeTab = 'Approved';
    $table = $page->table(new Table($page));
    $batalAction = $table->getAction('batal_approve');

    expect($batalAction->record($pengajuan)->isVisible())->toBeTrue();

    // Call batal_approve
    $batalAction->record($pengajuan)->call();

    $pengajuan->refresh();

    // Status is back to DIAPPROVE_KEPALA_UNIT, approved_at is null, rekap is unlinked
    expect($pengajuan->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($pengajuan->approved_at)->toBeNull()
        ->and($pengajuan->rekap_honor_per_orang_id)->toBeNull();

    // Empty unpaid rekap should be deleted
    expect(RekapHonorPerOrang::find($rekap->id))->toBeNull();
});

test('batal_approve recalculates remaining total_honor when rekap still has other pengajuan', function () {
    Http::fake();

    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMP', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Panitia Ujian',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    $tglKegiatan = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
    ]);

    $emp = Employee::create(['nama' => 'Guru Multi', 'unit' => 'SMP']);

    $rekap = RekapHonorPerOrang::create([
        'bulan' => 8,
        'id_employee' => $emp->id,
        'nama' => $emp->nama,
        'id_organization' => $org->id,
        'total_honor' => 350000,
        'dibayarkan' => 0,
    ]);

    $rincian1 = HonorNonEkskur::create([
        'bulan' => 8,
        'kegiatan' => 'Kegiatan 1',
        'id_tanggal_pelaksanaan_kegiatan' => $tglKegiatan->id,
        'id_employee' => $emp->id,
        'tanggal' => '2026-08-10',
        'jumlah_honor' => 150000,
    ]);
    $p1 = $rincian1->pengajuanHonor;
    $p1->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
        'rekap_honor_per_orang_id' => $rekap->id,
    ]);

    $rincian2 = HonorNonEkskur::create([
        'bulan' => 8,
        'kegiatan' => 'Kegiatan 2',
        'id_tanggal_pelaksanaan_kegiatan' => $tglKegiatan->id,
        'id_employee' => $emp->id,
        'tanggal' => '2026-08-15',
        'jumlah_honor' => 200000,
    ]);
    $p2 = $rincian2->pengajuanHonor;
    $p2->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
        'rekap_honor_per_orang_id' => $rekap->id,
    ]);

    $page = new ApprovalHonorKeuangan();
    $page->activeTab = 'Approved';
    $table = $page->table(new Table($page));
    $batalAction = $table->getAction('batal_approve');

    // Unapprove p1 only
    $batalAction->record($p1)->call();

    $p1->refresh();
    $p2->refresh();
    $rekap->refresh();

    // p1 unlinked and pending
    expect($p1->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($p1->rekap_honor_per_orang_id)->toBeNull();

    // p2 untouched
    expect($p2->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($p2->rekap_honor_per_orang_id)->toBe($rekap->id);

    // Rekap total_honor updated to remaining 200000
    expect((float) $rekap->total_honor)->toBe(200000.0);
});

test('batal_approve cascades across multi-coach session with monitoring_id', function () {
    config([
        'app.ws2_url' => 'http://localhost:4000/api',
        'app.ws2_api_key' => 'secret-ws2-key',
    ]);

    Http::fake([
        '*/ws1/laporan-kehadiran/approve*' => Http::response([
            'success' => true,
            'monitoring_id' => 'mon-unapprove-1',
            'message' => 'Status berhasil diselaraskan',
        ], 200),
    ]);

    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMA', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Ekskul Futsal',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $futsal1 = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Futsal',
        'guru_pendukung_api' => 'COACH 1',
        'tanggal_pertemuan' => '2026-08-20',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-unapprove-1',
        'pelatih_id' => 'PEL-FUT-1',
        'api_approval_status' => 'approve_finance',
    ]);
    $futsal1->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
    ]);

    $futsal2 = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Futsal',
        'guru_pendukung_api' => 'COACH 2',
        'tanggal_pertemuan' => '2026-08-20',
        'fee' => 150000.0,
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'monitoring_id' => 'mon-unapprove-1',
        'pelatih_id' => 'PEL-FUT-2',
        'api_approval_status' => 'approve_finance',
    ]);
    $futsal2->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
    ]);

    $page = new ApprovalHonorKeuangan();
    $page->activeTab = 'Approved';
    $table = $page->table(new Table($page));
    $batalAction = $table->getAction('batal_approve');

    // Call batal_approve on futsal1 only
    $batalAction->record($futsal1->pengajuanHonor)->call();

    $futsal1->refresh();
    $futsal2->refresh();

    // Both should be reset to DIAPPROVE_KEPALA_UNIT
    expect($futsal1->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($futsal1->pengajuanHonor->approved_at)->toBeNull()
        ->and($futsal1->api_approval_status)->toBe('pending')
        ->and($futsal2->pengajuanHonor->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($futsal2->pengajuanHonor->approved_at)->toBeNull()
        ->and($futsal2->api_approval_status)->toBe('pending');

    // WS-2 notified
    Http::assertSent(function ($request) {
        return $request['monitoring_id'] === 'mon-unapprove-1'
            && $request['status'] === 'pending';
    });
});

test('batal_approve is prevented and hidden if rekap already has dibayarkan > 0', function () {
    Http::fake();

    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMP', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Panitia Ujian',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    $tglKegiatan = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
    ]);

    $emp = Employee::create(['nama' => 'Guru Paid', 'unit' => 'SMP']);

    $rekap = RekapHonorPerOrang::create([
        'bulan' => 8,
        'id_employee' => $emp->id,
        'nama' => $emp->nama,
        'id_organization' => $org->id,
        'total_honor' => 500000,
        'dibayarkan' => 500000,
        'tanggal_dibayarkan' => '2026-08-30',
    ]);

    $rincian = HonorNonEkskur::create([
        'bulan' => 8,
        'kegiatan' => 'Kegiatan Sudah Dibayar',
        'id_tanggal_pelaksanaan_kegiatan' => $tglKegiatan->id,
        'id_employee' => $emp->id,
        'tanggal' => '2026-08-15',
        'jumlah_honor' => 500000,
    ]);

    $pengajuan = $rincian->pengajuanHonor;
    $pengajuan->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
        'rekap_honor_per_orang_id' => $rekap->id,
    ]);

    $page = new ApprovalHonorKeuangan();
    $page->activeTab = 'Approved';
    $table = $page->table(new Table($page));
    $batalAction = $table->getAction('batal_approve');

    // batal_approve action should NOT be visible because dibayarkan > 0
    expect($batalAction->record($pengajuan)->isVisible())->toBeFalse();

    // Even if called directly, it should not unapprove
    $batalAction->record($pengajuan)->call();

    $pengajuan->refresh();
    expect($pengajuan->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($pengajuan->rekap_honor_per_orang_id)->toBe($rekap->id);
});

test('batal_approve_selected bulk action processes unpaid and skips paid records', function () {
    Http::fake();

    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMP', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Panitia Ujian',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    $tglKegiatan = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
    ]);

    $emp1 = Employee::create(['nama' => 'Guru Belum Dibayar', 'unit' => 'SMP']);
    $emp2 = Employee::create(['nama' => 'Guru Sudah Dibayar', 'unit' => 'SMP']);

    $rekapUnpaid = RekapHonorPerOrang::create([
        'bulan' => 8,
        'id_employee' => $emp1->id,
        'nama' => $emp1->nama,
        'id_organization' => $org->id,
        'total_honor' => 150000,
        'dibayarkan' => 0,
    ]);

    $rekapPaid = RekapHonorPerOrang::create([
        'bulan' => 8,
        'id_employee' => $emp2->id,
        'nama' => $emp2->nama,
        'id_organization' => $org->id,
        'total_honor' => 300000,
        'dibayarkan' => 300000,
    ]);

    $rincianUnpaid = HonorNonEkskur::create([
        'bulan' => 8,
        'kegiatan' => 'Event A',
        'id_tanggal_pelaksanaan_kegiatan' => $tglKegiatan->id,
        'id_employee' => $emp1->id,
        'tanggal' => '2026-08-10',
        'jumlah_honor' => 150000,
    ]);
    $pUnpaid = $rincianUnpaid->pengajuanHonor;
    $pUnpaid->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
        'rekap_honor_per_orang_id' => $rekapUnpaid->id,
    ]);

    $rincianPaid = HonorNonEkskur::create([
        'bulan' => 8,
        'kegiatan' => 'Event B',
        'id_tanggal_pelaksanaan_kegiatan' => $tglKegiatan->id,
        'id_employee' => $emp2->id,
        'tanggal' => '2026-08-10',
        'jumlah_honor' => 300000,
    ]);
    $pPaid = $rincianPaid->pengajuanHonor;
    $pPaid->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
        'rekap_honor_per_orang_id' => $rekapPaid->id,
    ]);

    $page = new ApprovalHonorKeuangan();
    $page->activeTab = 'Approved';
    $table = $page->table(new Table($page));
    $bulkGroup = $table->getBulkAction('batal_approve_selected');

    $bulkGroup->call(['records' => collect([$pUnpaid, $pPaid])]);

    $pUnpaid->refresh();
    $pPaid->refresh();

    // Unpaid record should be reverted to Pending
    expect($pUnpaid->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
        ->and($pUnpaid->rekap_honor_per_orang_id)->toBeNull();

    // Paid record should be skipped and remain Approved
    expect($pPaid->status_approval)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and($pPaid->rekap_honor_per_orang_id)->toBe($rekapPaid->id);
});

test('batal_approve action visibility is correct per tab and paid status', function () {
    $tp = TahunPelajaran::first();
    $org = Organization::create(['nama_organization' => 'SMP', 'is_active' => true]);
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Panitia Ujian',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    $tglKegiatan = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
    ]);

    $emp = Employee::create(['nama' => 'Guru Tab', 'unit' => 'SMP']);

    $rekap = RekapHonorPerOrang::create([
        'bulan' => 8,
        'id_employee' => $emp->id,
        'nama' => $emp->nama,
        'id_organization' => $org->id,
        'total_honor' => 150000,
        'dibayarkan' => 0,
    ]);

    $rincian = HonorNonEkskur::create([
        'bulan' => 8,
        'kegiatan' => 'Event Tab',
        'id_tanggal_pelaksanaan_kegiatan' => $tglKegiatan->id,
        'id_employee' => $emp->id,
        'tanggal' => '2026-08-10',
        'jumlah_honor' => 150000,
    ]);
    $pengajuan = $rincian->pengajuanHonor;
    $pengajuan->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
        'rekap_honor_per_orang_id' => $rekap->id,
    ]);

    $page = new ApprovalHonorKeuangan();

    // 1. Pending tab: batal_approve should be hidden
    $page->activeTab = 'Pending';
    $table = $page->table(new Table($page));
    expect($table->getAction('batal_approve')->record($pengajuan)->isVisible())->toBeFalse();

    // 2. Approved tab with unpaid rekap: batal_approve should be visible
    $page->activeTab = 'Approved';
    expect($table->getAction('batal_approve')->record($pengajuan)->isVisible())->toBeTrue();

    // 3. Belum Ter-Rekap tab: batal_approve should be visible
    $page->activeTab = 'Belum Ter-Rekap';
    expect($table->getAction('batal_approve')->record($pengajuan)->isVisible())->toBeTrue();

    // 4. If rekap becomes paid, on Approved tab it should become hidden
    $rekap->update(['dibayarkan' => 150000]);
    $pengajuan->refresh();
    $page->activeTab = 'Approved';
    expect($table->getAction('batal_approve')->record($pengajuan)->isVisible())->toBeFalse();
});

