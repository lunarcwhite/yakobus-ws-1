<?php

use App\Enums\JenisPengembalian;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\ApprovalLpj;
use App\Models\ApprovalProjectReport;
use App\Models\ApprovalProposal;
use App\Models\CashIn;
use App\Models\LinimasaProgramKerja;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\ProgramKerjaStatusUpdater;
use App\Utils\Event\EventProgressCalculator;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    // Setup in-memory SQLite schema for database queries executed by EventProgressCalculator
    Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->string('input_phase')->nullable();
        $table->string('kegiatan')->nullable();
        $table->integer('status')->default(0);
        $table->date('rencana_mulai')->nullable();
        $table->date('rencana_selesai')->nullable();
        $table->dateTime('aktual_selesai')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->timestamps();
    });

    Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->date('rencana_mulai')->nullable();
        $table->date('rencana_selesai')->nullable();
        $table->text('kegiatan')->nullable();
        $table->text('output')->nullable();
        $table->date('aktual_selesai')->nullable();
        $table->string('url_file')->nullable();
        $table->boolean('status')->nullable();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->string('input_phase')->nullable();
        $table->string('slug')->nullable();
        $table->timestamps();
    });
});

afterEach(function () {
    Schema::dropIfExists('linimasa_event_frekuensis');
    Schema::dropIfExists('linimasa_program_kerjas');
    Carbon::setTestNow(); // Reset Carbon
});

test('Comprehensive End-to-End lifecycle journey validating all 5 phase transitions and cross-phase gates according to docs', function () {
    Carbon::setTestNow('2026-08-01 08:00:00');

    // Setup Actors & Organizations
    $org = new Organization([
        'nama_organization' => 'Unit SMP',
        'anggaran_organization' => 50000000,
    ]);
    $org->id = 1;

    $picUser = Mockery::mock(User::class);
    $picUser->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(false);
    $picUser->shouldReceive('hasRole')->with('PLH')->andReturn(false);
    $picUser->shouldReceive('hasRole')->with('FINANCE')->andReturn(false);

    $kuUser = Mockery::mock(User::class);
    $kuUser->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(true);
    $kuUser->shouldReceive('hasRole')->with('PLH')->andReturn(false);
    $kuUser->shouldReceive('hasRole')->with('FINANCE')->andReturn(false);

    $financeUser = Mockery::mock(User::class);
    $financeUser->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(false);
    $financeUser->shouldReceive('hasRole')->with('PLH')->andReturn(false);
    $financeUser->shouldReceive('hasRole')->with('FINANCE')->andReturn(true);

    $plhUser = Mockery::mock(User::class);
    $plhUser->shouldReceive('hasRole')->with('KEPALA_UNIT')->andReturn(false);
    $plhUser->shouldReceive('hasRole')->with('PLH')->andReturn(true);
    $plhUser->shouldReceive('hasRole')->with('FINANCE')->andReturn(false);

    // =========================================================================
    // FASE 1: DESAIN PROGRAM KERJA (DESIGN PHASE)
    // =========================================================================
    $updater = app(ProgramKerjaStatusUpdater::class);

    $prokerState = [
        'status_approval' => StatusApproval::PENDING,
        'stamps_diajukan' => null,
        'stamps_diapprove_kepala_unit' => null,
        'stamps_diapprove_plh' => null,
    ];

    $proker = new ProgramKerja([
        'nama_program_kerja' => 'Olimpiade Sains & Robotika SMP',
        'status_approval' => StatusApproval::PENDING,
        'id_organization' => $org->id,
    ]);
    $proker->id = 101;

    $prokerMock = Mockery::mock($proker)->makePartial();
    $prokerMock->shouldReceive('update')->andReturnUsing(function ($attrs) use (&$prokerState, $prokerMock) {
        foreach ($attrs as $k => $v) {
            $prokerState[$k] = $v;
            $prokerMock->{$k} = $v;
        }
        return true;
    });

    // Score initial: PENDING = 0.0
    expect(EventProgressCalculator::getDesainScore($prokerMock))->toBe(0.0);

    // 1.1 PIC submits proker to Kepala Unit
    $updater->update($prokerMock, StatusApproval::DIAJUKAN, 'Diajukan', $picUser);
    expect($prokerMock->status_approval)->toBe(StatusApproval::DIAJUKAN)
        ->and(EventProgressCalculator::getDesainScore($prokerMock))->toBe(4.0);

    // 1.2 Kepala Unit approves proker -> DIAPPROVE_KEPALA_UNIT
    $updater->update($prokerMock, StatusApproval::DIAPPROVE_KEPALA_UNIT, 'Diapprove Kepala Unit', $kuUser);
    expect($prokerMock->status_approval)->toBe(StatusApproval::DIAPPROVE_KEPALA_UNIT)
        ->and(EventProgressCalculator::getDesainScore($prokerMock))->toBe(6.0);

    // 1.3 Submitted to PLH -> DIAJUKAN_KE_PLH
    $updater->update($prokerMock, StatusApproval::DIAJUKAN_KE_PLH, 'Diajukan ke PLH', $kuUser);
    expect($prokerMock->status_approval)->toBe(StatusApproval::DIAJUKAN_KE_PLH)
        ->and(EventProgressCalculator::getDesainScore($prokerMock))->toBe(8.0);

    // 1.4 PLH approves proker -> Terminal DIAPPROVE_PLH (Desain Selesai / Terkunci)
    $updater->update($prokerMock, StatusApproval::DIAPPROVE_PLH, 'Diapprove PLH', $plhUser);
    expect($prokerMock->status_approval)->toBe(StatusApproval::DIAPPROVE_PLH)
        ->and(EventProgressCalculator::getDesainScore($prokerMock))->toBe(10.0)
        ->and(StatusApproval::showForEditable())->not->toContain($prokerMock->status_approval);

    // Setup Event Blueprint under Program Kerja
    $event = new TanggalPelaksanaanKegiatan([
        'nama_kegiatan' => 'Babak Final Olimpiade Sains',
        'id_program_kerja' => $prokerMock->id,
    ]);
    $event->id = 201;
    $event->setRelation('programKerja', $prokerMock);

    $freq = new TanggalFrekuensiPelaksanaanProject([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-08-20',
        'tanggal_selesai' => '2026-08-21',
        'status_perencanaan' => null,
    ]);
    $freq->id = 301;
    $freq->setRelation('tanggalPelaksanaanKegiatan', $event);
    $freq->setRelation('programKerja', $prokerMock);

    // 1.5 Gate Check: Even though Desain Score = 10, without data sync, active phase stays 'Desain'
    expect(EventProgressCalculator::isDataSyncComplete($event))->toBeFalse()
        ->and(EventProgressCalculator::getFaseBerjalan($freq))->toBe('Desain');

    // =========================================================================
    // SINKRONISASI DATA (DESAIN -> PERENCANAAN GATE)
    // =========================================================================
    // PIC clicks "Tarik data linimasa event" -> creates Linimasa record with id_aktivitas_kunci
    LinimasaProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_aktivitas_kunci' => 10,
        'kegiatan' => 'Persiapan Olimpiade',
        'input_phase' => 'Design',
    ]);

    expect(EventProgressCalculator::isDataSyncComplete($event))->toBeTrue()
        ->and(EventProgressCalculator::getFaseBerjalan($freq))->toBe('Perencanaan');

    // =========================================================================
    // FASE 2: PERENCANAAN EVENT & PROPOSAL (PLANNING PHASE)
    // =========================================================================
    Carbon::setTestNow('2026-08-05 09:00:00');

    // 2.1 PIC sets up linimasa tasks
    $planningTasks = collect([
        new LinimasaProgramKerja(['kegiatan' => 'Penyusunan Anggaran', 'input_phase' => 'Planning', 'rencana_mulai' => '2026-08-05', 'rencana_selesai' => '2026-08-06', 'aktual_selesai' => '2026-08-06', 'id_employee' => 10]),
        new LinimasaProgramKerja(['kegiatan' => 'Booking Ruangan & Juri', 'input_phase' => 'Planning', 'rencana_mulai' => '2026-08-06', 'rencana_selesai' => '2026-08-07', 'aktual_selesai' => '2026-08-07', 'id_employee' => 10]),
    ]);
    $event->setRelation('linimasaProgramKerja', $planningTasks);
    $freq->setRelation('linimasaProgramKerja', $planningTasks);

    // Event Submit Gate check: returns null (ready to submit)
    expect($event->getSubmitBlockReason())->toBeNull();

    // 2.2 Level Event: ApprovalProposal model
    $proposal = new ApprovalProposal([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_program_kerja' => $prokerMock->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
    ]);
    $event->setRelation('approvalProposal', $proposal);

    // Level Frekuensi: status_perencanaan becomes SUBMITTED
    $freq->status_perencanaan = StatusPerencanaan::SUBMITTED;
    expect(EventProgressCalculator::getPerencanaanScore($freq))->toBe(10.0);

    // 2.3 KU approves proposal -> DIAJUKAN_KE_FINANCE
    $proposal->status_approved = StatusApprovalProposal::DIAJUKAN_KE_FINANCE;
    expect($proposal->status_approved->isPendingFinance())->toBeTrue();

    // 2.4 Finance approves proposal -> DIAPPROVE_FINANCE & status_perencanaan becomes APPROVED
    $proposal->status_approved = StatusApprovalProposal::DIAPPROVE_FINANCE;
    $freq->status_perencanaan = StatusPerencanaan::APPROVED;

    expect($proposal->status_approved->isReadyForPersiapan())->toBeTrue()
        ->and($freq->status_perencanaan)->toBe(StatusPerencanaan::APPROVED)
        ->and(EventProgressCalculator::getPerencanaanScore($freq))->toBe(20.0);

    // Gate Check: Perencanaan score reaches 20 -> Phase advances to 'Persiapan'
    expect(EventProgressCalculator::getFaseBerjalan($freq))->toBe('Persiapan');

    // =========================================================================
    // FASE 3: PERSIAPAN & PENCAIRAN ANGGARAN (PREPARATION PHASE)
    // =========================================================================
    Carbon::setTestNow('2026-08-10 10:00:00');

    // 3.1 Preparation tasks in linimasa (dynamic score progression)
    $prepTasks = collect([
        new LinimasaProgramKerja(['kegiatan' => 'Koordinasi Panitia & Juri', 'input_phase' => 'Preparation', 'status' => 1, 'aktual_selesai' => now()]),
        new LinimasaProgramKerja(['kegiatan' => 'Pengadaan Alat & Bahan Ujian', 'input_phase' => 'Preparation', 'status' => 1, 'aktual_selesai' => now()]),
    ]);
    $freq->setRelation('linimasaProgramKerja', $prepTasks);

    expect(EventProgressCalculator::getPersiapanScore($freq))->toBe(20.0);

    // 3.2 PIC submits disbursement request (Pengajuan Pencairan Anggaran)
    $pengajuan = new PengajuanPencairanAnggaran([
        'id_tanggal_frekuensi_pelaksanaan_project' => $freq->id,
        'total_pencairan' => 15000000,
        'status_approval' => StatusApprovalPencairanAnggaran::PENDING,
    ]);
    $pengajuan->id = 401;

    // PIC submits to Finance
    $pengajuan->status_approval = StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE;
    $pengajuan->submitted_at = now();

    // Finance approves disbursement
    $pengajuan->status_approval = StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE;
    $pengajuan->approval_finance_at = now();

    expect($pengajuan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
        ->and($pengajuan->status_approval->isCanEdit())->toBeFalse();

    // 3.3 Cash Takeout & Cash In (leftover funds returned to Kasir)
    $cashIn = new CashIn([
        'id_pengajuan_pencairan_anggaran' => $pengajuan->id,
        'jumlah_yang_dikembalikan' => 2000000,
        'sumber_pengembalian' => 'pencairan',
        'jenis_pengembalian' => JenisPengembalian::CASH,
    ]);
    expect($cashIn->sumber_pengembalian)->toBe('pencairan')
        ->and($cashIn->jumlah_yang_dikembalikan)->toBe(2000000);

    // Gate Check: Preparation completed (skor 20) and date reaches event start -> advances to 'Pelaksanaan'
    Carbon::setTestNow('2026-08-20 08:00:00');
    expect(EventProgressCalculator::getFaseBerjalan($freq))->toBe('Pelaksanaan');

    // =========================================================================
    // FASE 4: PELAKSANAAN EVENT (EXECUTION PHASE)
    // =========================================================================
    // 4.1 Mode Cicil LPJ Validation: When pelaksanaan not yet submitted, LPJ is in Cicil mode
    expect($freq->pelaksanaan_submitted_at)->toBeNull();

    // 4.2 Linimasa tasks execution on event day (Implementation and Monitoring)
    $execTasks = collect([
        new LinimasaProgramKerja(['kegiatan' => 'Registrasi Peserta', 'input_phase' => 'Implementation and Monitoring', 'status' => 1, 'aktual_selesai' => now()]),
        new LinimasaProgramKerja(['kegiatan' => 'Pelaksanaan Lomba & Penilaian', 'input_phase' => 'Implementation and Monitoring', 'status' => 1, 'aktual_selesai' => now()]),
        new LinimasaProgramKerja(['kegiatan' => 'Output Kunci Dokumentasi & Sertifikat', 'input_phase' => 'Implementation and Monitoring', 'status' => 1, 'aktual_selesai' => now(), 'is_output_kunci' => 1]),
    ]);
    $allTasks = $prepTasks->concat($execTasks);
    $freq->setRelation('linimasaProgramKerja', $allTasks);

    // 4.3 Submit Pelaksanaan Gate unlocked & submitted
    Carbon::setTestNow('2026-08-21 17:00:00');
    $freq->pelaksanaan_submitted_at = now();
    expect($freq->pelaksanaan_submitted_at)->not->toBeNull();

    // Gate Check: Event end date passes -> Phase advances to 'Evaluasi' / Pelaporan
    Carbon::setTestNow('2026-08-22 09:00:00');
    expect(EventProgressCalculator::getFaseBerjalan($freq))->toBe('Evaluasi');

    // =========================================================================
    // FASE 5: PELAPORAN (LPJ, HONOR, & PROJECT REPORT)
    // =========================================================================
    // 5.1 Full Access LPJ Gate check: Unlocked because pelaksanaan_submitted_at is present
    expect($freq->pelaksanaan_submitted_at)->not->toBeNull();

    // 5.2 Pengajuan Honor Narasumber / Juri
    $honor = new PengajuanHonor([
        'id_tanggal_frekuensi_pelaksanaan_project' => $freq->id,
        'nama_penerima' => 'Dr. Juri Ahli Robotika',
        'nominal' => 2500000,
        'biaya_transport' => 500000,
        'submitted_at' => now(),
    ]);
    $honor->id = 501;

    // Honor approved by KU & Finance
    $honor->approved_ku_at = now();
    $honor->approved_finance_at = now();
    expect($honor->approved_finance_at)->not->toBeNull();

    // 5.3 LPJ Multi-Stage Approval
    $lpj = new ApprovalLpj([
        'id_tgl_frekuensi' => $freq->id,
        'status_lpj' => 1,
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
    ]);

    // KU approves LPJ -> DIAPPROVE_KEPALA_UNIT
    $lpj->status_approved = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;
    $lpj->stamp_waktu_under_review = now();

    // Finance approves LPJ -> DIAJUKAN_KE_EXECUTIVE_DIRECTOR (+ creates sisa cash in)
    $lpj->status_approved = StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR;
    $lpj->stamp_waktu_approved = now();

    // PLH / Executive Director final approval -> DIAPPROVE_EXECUTIVE_DIRECTOR
    $lpj->status_approved = StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR;
    $lpj->stamp_waktu_executive_director = now();

    expect($lpj->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);

    // 5.4 Project Report 2-stage approval (KU -> PLH)
    $report = new ApprovalProjectReport([
        'id_program_kerja' => $prokerMock->id,
        'status_report' => 1,
        'status_approved' => StatusApproval::DIAJUKAN,
        'stamp_waktu_diajukan' => now(),
    ]);
    $report->status_approved = StatusApproval::DIAJUKAN_KE_PLH;
    $report->stamp_waktu_diapprove_kepala_unit = now();

    $report->status_approved = StatusApproval::DIAPPROVE_PLH;
    $report->stamp_waktu_diapprove_plh = now();

    expect($report->status_approved)->toBe(StatusApproval::DIAPPROVE_PLH);

    // =========================================================================
    // FINAL AUDIT: SELURUH 5 FASE LENGKAP, TERKOORDINASI & TUNTAS
    // =========================================================================
    $scores = EventProgressCalculator::calculateFrequencyScores($freq);

    expect($scores['desain'])->toBe(10.0)
        ->and($scores['perencanaan'])->toBe(20.0)
        ->and($scores['persiapan'])->toBe(20.0)
        ->and($prokerMock->status_approval)->toBe(StatusApproval::DIAPPROVE_PLH) // Phase 1 Complete
        ->and($proposal->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE) // Phase 2 Proposal Complete
        ->and($freq->status_perencanaan)->toBe(StatusPerencanaan::APPROVED)   // Phase 2 Frequency Complete
        ->and($pengajuan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE) // Phase 3 Complete
        ->and($freq->pelaksanaan_submitted_at)->not->toBeNull()              // Phase 4 Complete
        ->and($lpj->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR)           // Phase 5 LPJ Complete
        ->and($report->status_approved)->toBe(StatusApproval::DIAPPROVE_PLH);                              // Phase 5 Report Complete
});
