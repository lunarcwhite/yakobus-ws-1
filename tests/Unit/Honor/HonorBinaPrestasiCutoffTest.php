<?php

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorPendalamanMateri;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\TahunPelajaran;
use Carbon\Carbon;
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

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->string('nama_program_kerja')->nullable();
        $table->string('kode_program_kerja')->nullable();
        $table->string('status_approval')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('fee_transports', function (Blueprint $table) {
        $table->id();
        $table->decimal('jumlah', 15, 2)->default(60000);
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

    TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
});

test('PengajuanHonor sets bulan and tahun based on approved_ku_at cut-off (before cut-off -> previous month)', function () {
    $org = Organization::create(['nama_organization' => 'SMP Yakobus']);

    // Tanggal pertemuan 1 September 2026, tetapi diapprove KU 10 September 2026 (sebelum cut-off Sept)
    $bpna = HonorBinaPrestasiNonAkademik::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Coach Basket Non-Akademik',
        'nama_kegiatan' => 'Bina Prestasi Basket',
        'tanggal_pertemuan' => '2026-09-01',
        'bulan' => 8,
        'fee' => 175000,
    ]);

    $pengajuan = $bpna->pengajuanHonor;
    expect($pengajuan)->not->toBeNull();

    // Update approved_ku_at ke 10 September 2026 (sebelum cut-off tgl 11)
    $pengajuan->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        'approved_ku_at' => '2026-09-10 10:29:43',
    ]);

    $pengajuan->refresh();

    // Sesuai cut-off Opsi A: 10 September 2026 masuk ke bulan 8 (Agustus), BUKAN 9!
    expect($pengajuan->bulan)->toBe('8')
        ->and($pengajuan->tahun)->toBe(2026);
});

test('PengajuanHonor sets bulan and tahun based on approved_ku_at cut-off (after cut-off -> current month)', function () {
    $org = Organization::create(['nama_organization' => 'SMA Yakobus']);

    // Tanggal pertemuan 1 September 2026, diapprove KU 15 September 2026 (setelah cut-off Sept)
    $bpna = HonorBinaPrestasiNonAkademik::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Coach Futsal',
        'nama_kegiatan' => 'Bina Prestasi Futsal',
        'tanggal_pertemuan' => '2026-09-01',
        'bulan' => 9,
        'fee' => 175000,
    ]);

    $pengajuan = $bpna->pengajuanHonor;
    $pengajuan->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        'approved_ku_at' => '2026-09-15 14:00:00',
    ]);

    $pengajuan->refresh();

    // Sesuai cut-off Opsi A: 15 September 2026 masuk ke bulan 9 (September)
    expect($pengajuan->bulan)->toBe('9')
        ->and($pengajuan->tahun)->toBe(2026);
});

test('PengajuanHonor aborts with RuntimeException when approved_ku_at is missing for WS-2 honor and bulan is empty', function () {
    $org = Organization::create(['nama_organization' => 'SMP Yakobus']);

    $bpna = new HonorBinaPrestasiNonAkademik([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Coach Voli',
        'nama_kegiatan' => 'Bina Prestasi Voli',
        'tanggal_pertemuan' => '2026-09-04',
        'fee' => 175000,
    ]);
    $bpna->saveQuietly();

    // Coba simpan PengajuanHonor tanpa approved_ku_at dan tanpa bulan
    $pengajuan = new PengajuanHonor([
        'source' => 'Bina Prestasi Non-Akademik',
        'nama_employee' => 'COACH VOLI',
        'fee' => 175000,
        'honorable_type' => HonorBinaPrestasiNonAkademik::class,
        'honorable_id' => $bpna->id,
        'approved_ku_at' => null,
        'bulan' => null,
    ]);

    expect(fn() => $pengajuan->save())
        ->toThrow(\RuntimeException::class, 'Tanggal persetujuan Kepala Unit (approved_ku_at) tidak ditemukan atau belum disetujui');
});

test('PengajuanHonor does not override explicitly dirtied bulan during bulk update even if approved_ku_at is present', function () {
    $org = Organization::create(['nama_organization' => 'SMP Yakobus']);

    $bpa = HonorBinaPrestasiAkademik::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Guru Sains',
        'nama_kegiatan' => 'Bina Prestasi Sains',
        'tanggal_pertemuan' => '2026-09-01',
        'bulan' => 8,
        'fee' => 200000,
    ]);

    $pengajuan = $bpa->pengajuanHonor;
    $pengajuan->update([
        'approved_ku_at' => '2026-09-10 10:00:00', // cut-off resolves to 8
    ]);
    expect($pengajuan->fresh()->bulan)->toBe('8');

    // Pengguna melakukan update bulan manual/bulk ke bulan 9
    $pengajuan->bulan = '9';
    $pengajuan->save();

    expect($pengajuan->fresh()->bulan)->toBe('9')
        ->and($pengajuan->fresh()->tahun)->toBe(2026);
});

test('PengajuanHonor preserves updated bulan when finance approves and links to rekap', function () {
    $org = Organization::create(['nama_organization' => 'SMP Yakobus']);

    $bpa = HonorBinaPrestasiAkademik::create([
        'id_organization' => $org->id,
        'nama_pelatih' => 'Guru Sains',
        'nama_kegiatan' => 'Bina Prestasi Sains',
        'tanggal_pertemuan' => '2026-09-01',
        'bulan' => 8,
        'fee' => 200000,
    ]);

    $pengajuan = $bpa->pengajuanHonor;
    // 1. KU approve sebelum cut-off, menghasilkan bulan 8
    $pengajuan->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
        'approved_ku_at' => '2026-09-10 10:00:00',
    ]);
    expect($pengajuan->fresh()->bulan)->toBe('8');

    // 2. User mengupdate bulan ke bulan 9
    $pengajuan->bulan = '9';
    $pengajuan->save();
    expect($pengajuan->fresh()->bulan)->toBe('9');

    // 3. Finance melakukan approve (update non-bulan: status_approval & approved_at)
    $pengajuan->fresh()->update([
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'approved_at' => now(),
    ]);

    // Pastikan bulan TIDAK berbalik ke 8, melainkan tetap 9
    $freshPengajuan = $pengajuan->fresh();
    expect($freshPengajuan->bulan)->toBe('9')
        ->and((int) $bpa->fresh()->bulan)->toBe(9);

    // 4. Hubungkan ke RekapHonorPerOrang via Matcher
    $rekap = \App\Utils\Honor\RekapHonorMatcher::findOrCreateForPengajuan($freshPengajuan);
    expect($rekap)->not->toBeNull()
        ->and($rekap->bulan)->toBe(Bulan::September);
});

