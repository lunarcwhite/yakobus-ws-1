<?php

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Filament\Actions\BulkUpdateBulanHonorAction;
use App\Models\Employee;
use App\Models\FeeTransport;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\HonorNonEkskur;
use App\Models\HonorPendalamanMateri;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\RekapHonorPerOrang;
use App\Models\TahunPelajaran;
use App\Services\Honor\HonorMonthBulkUpdater;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('honor_pendalaman_materi');
    Schema::dropIfExists('honor_bina_prestasi_akademik');
    Schema::dropIfExists('honor_bina_prestasi_non_akademik');
    Schema::dropIfExists('honor');
    Schema::dropIfExists('rincian_honor');
    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::dropIfExists('bidang');
    Schema::dropIfExists('program_kerja');
    Schema::dropIfExists('fee_transports');
    Schema::dropIfExists('tahun_pelajaran');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('organization');
    Schema::dropIfExists('activity_log');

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

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama');
        $table->string('unit')->nullable();
        $table->timestamps();
    });

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('tahun_pelajaran_id')->nullable();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->string('nama_program_kerja')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->string('status_approval')->nullable();
        $table->string('status_input_project')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->unsignedBigInteger('tahun_pelajaran_id')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::create('fee_transports', function (Blueprint $table) {
        $table->id();
        $table->decimal('jumlah', 15, 2)->default(60000);
        $table->timestamps();
    });

    Schema::create('honor', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('unit')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->string('ekstrakurikuler')->nullable();
        $table->string('bulan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->date('tanggal_pertemuan')->nullable();
        $table->timestamps();
    });

    Schema::create('rincian_honor', function (Blueprint $table) {
        $table->id();
        $table->string('bulan')->nullable();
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

    Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('bulan')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('honor_bina_prestasi_non_akademik', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('bulan')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('honor_pendalaman_materi', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('bulan')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->morphs('honorable');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->string('source')->nullable();
        $table->string('bulan')->nullable();
        $table->integer('tahun')->nullable();
        $table->string('tanggal')->nullable();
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

    Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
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

    $tp = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    \Illuminate\Support\Facades\DB::table('program_kerja')->insert([
        'id' => 1,
        'nama_program_kerja' => 'Proker Test Ekskul',
        'id_tahun_pelajaran' => $tp->id,
        'tahun_pelajaran_id' => $tp->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    \Illuminate\Support\Facades\DB::table('tanggal_pelaksanaan_kegiatan')->insert([
        'id' => 1,
        'id_program_kerja' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
});

test('HonorMonthBulkUpdater successfully moves pending records across all 5 honor models and syncs PengajuanHonor', function () {
    $org = Organization::create(['nama_organization' => 'SMP Yakobus']);
    $proker = ProgramKerja::first();

    // 1. HonorPendalamanMateri
    $pm = HonorPendalamanMateri::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Guru Matematika PM',
        'nama_kegiatan' => 'Pendalaman Materi UN',
        'tanggal_pertemuan' => '2026-08-15',
        'bulan' => 8,
        'fee' => 200000,
    ]);
    $pm->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    // 2. HonorBinaPrestasiAkademik
    $bpa = HonorBinaPrestasiAkademik::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Pelatih OSN Fisika',
        'nama_kegiatan' => 'Bina Prestasi Sains',
        'tanggal_pertemuan' => '2026-08-16',
        'bulan' => 8,
        'fee' => 250000,
    ]);
    $bpa->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAJUKAN,
    ]);

    // 3. HonorBinaPrestasiNonAkademik
    $bpna = HonorBinaPrestasiNonAkademik::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Pelatih Futsal',
        'nama_kegiatan' => 'Bina Prestasi Olahraga',
        'tanggal_pertemuan' => '2026-08-17',
        'bulan' => 8,
        'fee' => 175000,
    ]);
    $bpna->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    // 4. HonorEkskur
    $ekskur = HonorEkskur::create([
        'id_organization' => $org->id,
        'id_program_kerja' => $proker->id,
        'guru_pendukung_api' => 'Pelatih Robotik',
        'ekstrakurikuler' => 'Robotik',
        'tanggal_pertemuan' => '2026-08-18',
        'bulan' => 8,
        'fee' => 220000,
    ]);
    $ekskur->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    // 5. HonorNonEkskur
    $nonEkskur = HonorNonEkskur::create([
        'id_tanggal_pelaksanaan_kegiatan' => 1,
        'kegiatan' => 'Juri Lomba Puisi',
        'nama_employee' => 'Juri Tamu',
        'tanggal' => '2026-08-19',
        'bulan' => '8',
        'jumlah_honor' => 300000,
    ]);
    $nonEkskur->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAJUKAN,
    ]);

    $records = collect([$pm, $bpa, $bpna, $ekskur, $nonEkskur]);

    // Pindahkan seluruhnya ke Bulan September (9)
    $result = HonorMonthBulkUpdater::updateMonth($records, 9);

    expect($result['updated_count'])->toBe(5)
        ->and($result['skipped_count'])->toBe(0)
        ->and($result['total_count'])->toBe(5);

    // Verifikasi masing-masing record dan pengajuan_honors
    expect((int) $pm->fresh()->bulan)->toBe(9)
        ->and((string) $pm->pengajuanHonor->fresh()->bulan)->toBe('9')
        ->and($pm->pengajuanHonor->fresh()->tahun)->toBe(2026);

    expect((int) $bpa->fresh()->bulan)->toBe(9)
        ->and((string) $bpa->pengajuanHonor->fresh()->bulan)->toBe('9')
        ->and($bpa->pengajuanHonor->fresh()->tahun)->toBe(2026);

    expect((int) $bpna->fresh()->bulan)->toBe(9)
        ->and((string) $bpna->pengajuanHonor->fresh()->bulan)->toBe('9')
        ->and($bpna->pengajuanHonor->fresh()->tahun)->toBe(2026);

    expect((int) $ekskur->fresh()->bulan)->toBe(9)
        ->and((string) $ekskur->pengajuanHonor->fresh()->bulan)->toBe('9')
        ->and($ekskur->pengajuanHonor->fresh()->tahun)->toBe(2026);

    expect((int) $nonEkskur->fresh()->bulan)->toBe(9)
        ->and((string) $nonEkskur->pengajuanHonor->fresh()->bulan)->toBe('9')
        ->and($nonEkskur->pengajuanHonor->fresh()->tahun)->toBe(2026);
});

test('HonorMonthBulkUpdater skips records that are already approved by finance and paid on rekap', function () {
    $org = Organization::create(['nama_organization' => 'SMA Yakobus']);

    // Rekap sudah dibayarkan
    $rekapPaid = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'Guru Approved',
        'id_organization' => $org->id,
        'total_honor' => 150000,
        'dibayarkan' => 150000,
    ]);

    // Record 1: Belum approve finance (DIAPPROVE_KEPALA_UNIT) -> Harus terupdate
    $pending = HonorPendalamanMateri::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Guru Pending',
        'nama_kegiatan' => 'PM Fisika',
        'tanggal_pertemuan' => '2026-08-10',
        'bulan' => 8,
        'fee' => 150000,
    ]);
    $pending->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);

    // Record 2: Sudah approve finance (DIAPPROVE_FINANCE) dan sudah dibayarkan -> Harus dilewati
    $approved = HonorPendalamanMateri::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Guru Approved',
        'nama_kegiatan' => 'PM Kimia',
        'tanggal_pertemuan' => '2026-08-11',
        'bulan' => 8,
        'fee' => 150000,
    ]);
    $approved->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'rekap_honor_per_orang_id' => $rekapPaid->id,
    ]);

    $records = collect([$pending, $approved]);

    $result = HonorMonthBulkUpdater::updateMonth($records, 10);

    expect($result['updated_count'])->toBe(1)
        ->and($result['skipped_count'])->toBe(1)
        ->and($result['total_count'])->toBe(2);

    // Pending berhasil dipindahkan ke bulan 10
    expect((int) $pending->fresh()->bulan)->toBe(10)
        ->and((string) $pending->pengajuanHonor->fresh()->bulan)->toBe('10');

    // Approved tetap di bulan 8
    expect((int) $approved->fresh()->bulan)->toBe(8)
        ->and((string) $approved->pengajuanHonor->fresh()->bulan)->toBe('8');
});

test('HonorMonthBulkUpdater allows moving approved finance records if not yet paid and relinks to new rekap', function () {
    $org = Organization::create(['nama_organization' => 'SMA Yakobus']);

    // Rekap belum dibayarkan
    $rekapUnpaid = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'Guru Approved Unpaid',
        'id_organization' => $org->id,
        'total_honor' => 150000,
        'dibayarkan' => 0,
    ]);

    $approvedUnpaid = HonorPendalamanMateri::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Guru Approved Unpaid',
        'nama_kegiatan' => 'PM Biologi',
        'tanggal_pertemuan' => '2026-08-12',
        'bulan' => 8,
        'fee' => 150000,
    ]);
    $approvedUnpaid->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'rekap_honor_per_orang_id' => $rekapUnpaid->id,
    ]);

    $result = HonorMonthBulkUpdater::updateMonth(collect([$approvedUnpaid]), 10);

    expect($result['updated_count'])->toBe(1)
        ->and($result['skipped_count'])->toBe(0);

    $approvedUnpaid->refresh();
    expect((int) $approvedUnpaid->bulan)->toBe(10)
        ->and((string) $approvedUnpaid->pengajuanHonor->bulan)->toBe('10');

    // Relinked to new rekap at month 10
    $newRekap = $approvedUnpaid->pengajuanHonor->rekapHonorPerOrang;
    expect($newRekap)->not->toBeNull()
        ->and((int) $newRekap->bulan->value)->toBe(10);

    // Old rekap was deleted because 0 items left and unpaid
    expect(RekapHonorPerOrang::find($rekapUnpaid->id))->toBeNull();
});

test('HonorMonthBulkUpdater allows moving unapproved records that are linked to rekap and updates old rekap', function () {
    $org = Organization::create(['nama_organization' => 'SMP Yakobus']);

    // Buat rekapitulasi lama di Bulan 8
    $rekap = RekapHonorPerOrang::create([
        'bulan' => 8,
        'nama' => 'GURU CONTOH',
        'id_organization' => $org->id,
        'total_honor' => 300000,
        'dibayarkan' => 0,
    ]);

    // Item 1: Linked ke rekap, status DIAPPROVE_KEPALA_UNIT (belum approved finance)
    $item1 = HonorPendalamanMateri::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Guru Contoh',
        'nama_kegiatan' => 'PM Sesi 1',
        'tanggal_pertemuan' => '2026-08-01',
        'bulan' => 8,
        'fee' => 150000,
    ]);
    $item1->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        'rekap_honor_per_orang_id' => $rekap->id,
        'total_amount' => 150000,
    ]);

    // Item 2: Linked ke rekap, status DIAPPROVE_KEPALA_UNIT
    $item2 = HonorPendalamanMateri::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Guru Contoh',
        'nama_kegiatan' => 'PM Sesi 2',
        'tanggal_pertemuan' => '2026-08-02',
        'bulan' => 8,
        'fee' => 150000,
    ]);
    $item2->pengajuanHonor->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        'rekap_honor_per_orang_id' => $rekap->id,
        'total_amount' => 150000,
    ]);

    // Pindahkan hanya item 1 ke Bulan 9
    $result = HonorMonthBulkUpdater::updateMonth(collect([$item1]), 9);

    expect($result['updated_count'])->toBe(1)
        ->and($result['skipped_count'])->toBe(0);

    // Item 1 dilepas dari rekap lama dan berbulan 9
    $freshItem1 = $item1->fresh();
    expect((int) $freshItem1->bulan)->toBe(9)
        ->and((string) $freshItem1->pengajuanHonor->bulan)->toBe('9')
        ->and($freshItem1->pengajuanHonor->rekap_honor_per_orang_id)->toBeNull();

    // Rekap lama tetap ada karena masih memuat item 2, dan total_honor berkurang menjadi 150000
    $freshRekap = $rekap->fresh();
    expect($freshRekap)->not->toBeNull()
        ->and((float) $freshRekap->total_honor)->toBe(150000.0);

    // Pindahkan juga item 2 ke Bulan 9
    $result2 = HonorMonthBulkUpdater::updateMonth(collect([$item2]), 9);
    expect($result2['updated_count'])->toBe(1);

    // Rekap lama sekarang kosong (0 item) dan belum dibayarkan, sehingga otomatis dihapus
    expect(RekapHonorPerOrang::find($rekap->id))->toBeNull();
});

test('HonorMonthBulkUpdater throws InvalidArgumentException for invalid month', function () {
    expect(fn() => HonorMonthBulkUpdater::updateMonth(collect([]), 13))
        ->toThrow(\InvalidArgumentException::class, 'Bulan tujuan tidak valid: 13');

    expect(fn() => HonorMonthBulkUpdater::updateMonth(collect([]), 0))
        ->toThrow(\InvalidArgumentException::class, 'Bulan tujuan tidak valid: 0');
});

test('BulkUpdateBulanHonorAction configures action properties correctly', function () {
    $action = BulkUpdateBulanHonorAction::make();

    expect($action->getName())->toBe('bulk_update_bulan')
        ->and($action->getLabel())->toBe('Ubah Bulan')
        ->and($action->getColor())->toBe('warning')
        ->and($action->getModalHeading())->toBe('Ubah Periode Bulan Honor Terpilih');
});

test('HonorMonthBulkUpdater updated record preserves new month when approved by finance and linked to rekap', function () {
    $org = Organization::create(['nama_organization' => 'SMA Yakobus']);

    $ekskur = HonorEkskur::create([
        'bulan' => 8,
        'id_program_kerja' => 1,
        'id_organization' => $org->id,
        'unit' => 'SMA',
        'ekstrakurikuler' => 'Band',
        'guru_pendukung_api' => 'Coach Musik',
        'fee' => 150000,
    ]);

    $pengajuan = $ekskur->pengajuanHonor;
    // Set approved_ku_at (misal 10 September)
    $pengajuan->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        'approved_ku_at' => '2026-09-10 10:00:00',
    ]);
    expect($pengajuan->fresh()->bulan)->toBe('8');

    // Ubah bulan secara massal ke bulan 9
    HonorMonthBulkUpdater::updateMonth(collect([$ekskur]), 9);
    expect((int) $ekskur->fresh()->bulan)->toBe(9)
        ->and((string) $pengajuan->fresh()->bulan)->toBe('9');

    // Finance approve pengajuan
    $freshPengajuan = $pengajuan->fresh();
    $freshPengajuan->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
    ]);

    // Pastikan bulan tetap 9 di PengajuanHonor dan HonorEkskur
    expect($freshPengajuan->fresh()->bulan)->toBe('9')
        ->and((int) $ekskur->fresh()->bulan)->toBe(9);

    // Link ke rekap
    $rekap = \App\Utils\Honor\RekapHonorMatcher::findOrCreateForPengajuan($freshPengajuan->fresh());
    expect($rekap)->not->toBeNull()
        ->and($rekap->bulan)->toBe(Bulan::September);
});

