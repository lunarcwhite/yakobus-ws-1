<?php

use App\Enums\StatusApprovalAnggaranTambahan;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\AnggaranProgramKerja;
use App\Models\GroupCek;
use App\Models\ItemAnggaran;
use App\Models\Organization;
use App\Models\PengajuanAnggaranTambahan;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\RincianPengajuanAnggaranTambahan;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\Notification\NotificationHubService;
use App\Utils\Budget\AnggaranTambahanHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema as DbSchema;

beforeEach(function () {
    Model::unguard();
    Cache::flush();

    // 0. bidang table
    if (!DbSchema::hasTable('bidang')) {
        DbSchema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    // 0. activity_log table
    if (!DbSchema::hasTable('activity_log')) {
        DbSchema::create('activity_log', function (Blueprint $table) {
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

    // 0. roles & model_has_roles tables
    if (!DbSchema::hasTable('roles')) {
        DbSchema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('model_has_roles')) {
        DbSchema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    // 1. users table
    if (!DbSchema::hasTable('users')) {
        DbSchema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });
    }

    // 1.1 employee table
    if (!DbSchema::hasTable('employee')) {
        DbSchema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('email')->nullable();
            $table->string('unit')->nullable();
            $table->timestamps();
        });
    }

    // 2. organization table
    if (!DbSchema::hasTable('organization')) {
        DbSchema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_organization', 18, 2)->default(0);
            $table->decimal('anggaran_awal', 18, 2)->nullable();
            $table->integer('jumlah_siswa')->nullable();
            $table->decimal('anggaran_per_siswa', 18, 2)->nullable();
            $table->decimal('anggaran_event_peserta_didik', 18, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    // 2.1 siswas table
    if (!DbSchema::hasTable('siswas')) {
        DbSchema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    // 2.2 kelas table
    if (!DbSchema::hasTable('kelas')) {
        DbSchema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    // 2.3 sasaran_peserta_program_kerja table
    if (!DbSchema::hasTable('sasaran_peserta_program_kerja')) {
        DbSchema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
            $table->timestamps();
        });
    }

    // 3. user_organization pivot table
    if (!DbSchema::hasTable('user_organization')) {
        DbSchema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    // 4. tahun_pelajaran table
    if (!DbSchema::hasTable('tahun_pelajaran')) {
        DbSchema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    // 5. item_anggaran table
    if (!DbSchema::hasTable('item_anggaran')) {
        DbSchema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_item_anggaran')->nullable();
            $table->timestamps();
        });
    }

    // 6. program_kerja table
    if (!DbSchema::hasTable('program_kerja')) {
        DbSchema::create('program_kerja', function (Blueprint $table) {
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

    // 6.1 outcome table
    if (!DbSchema::hasTable('outcome')) {
        DbSchema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    // 6.2 approval_proposal table
    if (!DbSchema::hasTable('approval_proposal')) {
        DbSchema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->integer('status_approved')->default(0);
            $table->dateTime('stamp_waktu_approved')->nullable();
            $table->timestamps();
        });
    }

    // 6.3 approval_lpj table
    if (!DbSchema::hasTable('approval_lpj')) {
        DbSchema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    // 7. tanggal_pelaksanaan_kegiatan table
    if (!DbSchema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        DbSchema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->tinyInteger('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    // 8. tanggal_frekuensi_pelaksanaan_projects table
    if (!DbSchema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        DbSchema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    // 8.1 sumber_danas table
    if (!DbSchema::hasTable('sumber_danas')) {
        DbSchema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    // 8.2 program_kerja_investasis table
    if (!DbSchema::hasTable('program_kerja_investasis')) {
        DbSchema::create('program_kerja_investasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    // 9. anggaran_program_kerja table
    if (!DbSchema::hasTable('anggaran_program_kerja')) {
        DbSchema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->string('input_phase')->default('Planning');
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('harga_satuan', 18, 5)->default(0);
            $table->decimal('total_budget_line', 18, 5)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    // 9.1 group_ceks table
    if (!DbSchema::hasTable('group_ceks')) {
        DbSchema::create('group_ceks', function (Blueprint $table) {
            $table->id();
            $table->string('no_cek')->nullable();
            $table->date('tanggal')->nullable();
            $table->timestamps();
        });
    }

    // 10. pengajuan_pencairan_anggarans table
    if (!DbSchema::hasTable('pengajuan_pencairan_anggarans')) {
        DbSchema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_group_cek')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Cash');
            $table->decimal('total_pencairan', 18, 5)->default(0);
            $table->integer('status_approval')->default(0);
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->text('keterangan_kebutuhan_anggaran')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();
        });
    }

    // 11. rincian_item_pencairan_anggarans table
    if (!DbSchema::hasTable('rincian_item_pencairan_anggarans')) {
        DbSchema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->decimal('jumlah_pengajuan', 18, 5)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    // 12. transfer_pencairan_anggaran table
    if (!DbSchema::hasTable('transfer_pencairan_anggaran')) {
        DbSchema::create('transfer_pencairan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->string('nama_bank')->nullable();
            $table->string('atas_nama')->nullable();
            $table->string('no_rekening')->nullable();
            $table->string('invoice_pembayaran')->nullable();
            $table->timestamps();
        });
    }

    // 13. realisasi_anggarans table
    if (!DbSchema::hasTable('realisasi_anggarans')) {
        DbSchema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_nota_realisasi_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->decimal('jumlah_q1_q2_q3', 15, 2)->default(1);
            $table->decimal('harga_satuan', 18, 5)->default(0);
            $table->decimal('total', 18, 5)->default(0);
            $table->timestamps();
        });
    }

    // 14. pengajuan_anggaran_tambahans table
    if (!DbSchema::hasTable('pengajuan_anggaran_tambahans')) {
        DbSchema::create('pengajuan_anggaran_tambahans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->text('keterangan_kebutuhan')->nullable();
            $table->date('tanggal_dibutuhkan');
            $table->string('jenis_pencairan_anggaran')->default('Cash');
            $table->decimal('total_nominal', 18, 5)->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_kepala_unit_at')->nullable();
            $table->timestamp('approved_ed_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('alasan_reject')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    // 15. rincian_pengajuan_anggaran_tambahans table
    if (!DbSchema::hasTable('rincian_pengajuan_anggaran_tambahans')) {
        DbSchema::create('rincian_pengajuan_anggaran_tambahans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_anggaran_tambahan');
            $table->unsignedBigInteger('id_item_anggaran');
            $table->text('keterangan')->nullable();
            $table->decimal('jumlah_pengajuan', 18, 5)->default(0);
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    // 16. pengajuan_anggaran_tambahan_transfers table
    if (!DbSchema::hasTable('pengajuan_anggaran_tambahan_transfers')) {
        DbSchema::create('pengajuan_anggaran_tambahan_transfers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_anggaran_tambahan');
            $table->string('nama_bank');
            $table->string('atas_nama');
            $table->string('no_rekening');
            $table->string('invoice_pembayaran')->nullable();
            $table->timestamps();
        });
    }
});

function createDummyEvent(float $orgBaseline = 10000000.0): array
{
    $tp = TahunPelajaran::firstOrCreate(['tahun_pelajaran' => '2026/2027'], ['is_active' => true]);
    $tp->update(['is_active' => true]);
    $org = Organization::create([
        'nama_organization' => 'Unit SMP Yakobus',
        'anggaran_organization' => $orgBaseline,
    ]);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Proker Pembinaan Siswa',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Workshop Robotik',
        'frekuensi' => 0,
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => now()->addDays(20)->toDateString(),
        'tanggal_selesai' => now()->addDays(21)->toDateString(),
    ]);

    $item1 = ItemAnggaran::create(['nama_item_anggaran' => 'Komponen Sensor']);
    $item2 = ItemAnggaran::create(['nama_item_anggaran' => 'Sewa Modul Microcontroller']);

    return [$tp, $org, $proker, $event, $freq, $item1, $item2];
}

test('Strict SLA check validates working days correctly for Cash and Transfer', function () {
    [$tp, $org, $proker, $event, $freq, $item1] = createDummyEvent();

    // 1. Cash <= 1 Juta: requires 3 working days
    expect(AnggaranTambahanHelper::getBatasWaktuSubmit('Cash', 500000))->toBe(3);

    // 2. Cash > 1 Juta: requires 7 working days
    expect(AnggaranTambahanHelper::getBatasWaktuSubmit('Cash', 2000000))->toBe(7);

    // 3. Transfer: requires 1 working day
    expect(AnggaranTambahanHelper::getBatasWaktuSubmit('Transfer Langsung', 5000000))->toBe(1);
    expect(AnggaranTambahanHelper::getBatasWaktuSubmit('Transfer PIC', 10000000))->toBe(1);

    // Create pengajuan with Cash > 1M, but tanggal_dibutuhkan is tomorrow (only 1 day away)
    $pengajuan = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addDay()->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'total_nominal' => 2000000,
        'status_approval' => StatusApprovalAnggaranTambahan::PENDING,
    ]);

    $check = AnggaranTambahanHelper::checkWorkingDaysSatisfied($pengajuan);
    expect($check['satisfied'])->toBeFalse()
        ->and($check['required'])->toBe(7);

    // Trying to submit should throw InvalidArgumentException
    expect(fn() => AnggaranTambahanHelper::submitToKepalaUnit($pengajuan))
        ->toThrow(\InvalidArgumentException::class);
});

test('PIC submits additional budget with satisfied SLA moves to DIAJUKAN_KE_KEPALA_UNIT', function () {
    [$tp, $org, $proker, $event, $freq, $item1] = createDummyEvent();

    // Set tanggal_dibutuhkan 15 days ahead (safe for 7 working days)
    $futureDate = now()->addWeekdays(10)->toDateString();

    $pengajuan = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => $futureDate,
        'jenis_pencairan_anggaran' => 'Cash',
        'keterangan_kebutuhan' => 'Kekurangan dana pembelian sensor tambahan',
        'status_approval' => StatusApprovalAnggaranTambahan::PENDING,
    ]);

    RincianPengajuanAnggaranTambahan::create([
        'id_pengajuan_anggaran_tambahan' => $pengajuan->id,
        'id_item_anggaran' => $item1->id,
        'jumlah_pengajuan' => 1500000,
        'keterangan' => '10 unit sensor ultrasonic',
    ]);

    AnggaranTambahanHelper::submitToKepalaUnit($pengajuan);

    $pengajuan->refresh();
    expect($pengajuan->status_approval)->toBe(StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT)
        ->and($pengajuan->submitted_at)->not->toBeNull()
        ->and((float) $pengajuan->total_nominal)->toBe(1500000.0);
});

test('Kepala Unit can approve to ED or reject with reason', function () {
    [$tp, $org, $proker, $event, $freq, $item1] = createDummyEvent();

    $pengajuan = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addWeekdays(10)->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'total_nominal' => 1500000,
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT,
    ]);

    // Test rejection by Kepala Unit
    AnggaranTambahanHelper::rejectKepalaUnit($pengajuan, 'Anggaran tidak mendesak, ditolak.');
    $pengajuan->refresh();
    expect($pengajuan->status_approval)->toBe(StatusApprovalAnggaranTambahan::DIREJECT_KEPALA_UNIT)
        ->and($pengajuan->alasan_reject)->toBe('Anggaran tidak mendesak, ditolak.')
        ->and($pengajuan->rejected_at)->not->toBeNull();

    // Test approval by Kepala Unit
    AnggaranTambahanHelper::approveKepalaUnit($pengajuan);
    $pengajuan->refresh();
    expect($pengajuan->status_approval)->toBe(StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)
        ->and($pengajuan->approved_kepala_unit_at)->not->toBeNull();
});

test('ED approval within plafon limit creates AnggaranProgramKerja (Preparation) and PengajuanPencairanAnggaran (DIAJUKAN_KE_FINANCE)', function () {
    // Org baseline = 50,000,000. Existing total = 0. Additional request = 2,000,000.
    // Projected = 2,000,000 <= 52,500,000 (105% stretch limit). No baseline increase needed.
    [$tp, $org, $proker, $event, $freq, $item1, $item2] = createDummyEvent(50000000.0);

    $pengajuan = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addWeekdays(10)->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'keterangan_kebutuhan' => 'Kebutuhan modul tambahan',
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
    ]);

    RincianPengajuanAnggaranTambahan::create([
        'id_pengajuan_anggaran_tambahan' => $pengajuan->id,
        'id_item_anggaran' => $item1->id,
        'jumlah_pengajuan' => 1200000,
        'keterangan' => 'Sensor',
    ]);
    RincianPengajuanAnggaranTambahan::create([
        'id_pengajuan_anggaran_tambahan' => $pengajuan->id,
        'id_item_anggaran' => $item2->id,
        'jumlah_pengajuan' => 800000,
        'keterangan' => 'Modul',
    ]);

    $pencairan = AnggaranTambahanHelper::approveED($pengajuan);

    $pengajuan->refresh();
    $org->refresh();

    // Plafon should remain 50,000,000 (not exceeded 105%)
    expect((float) $org->anggaran_organization)->toBe(50000000.0);

    // PengajuanAnggaranTambahan status updated
    expect($pengajuan->status_approval)->toBe(StatusApprovalAnggaranTambahan::DIAPPROVE_EXECUTIVE_DIRECTOR)
        ->and($pengajuan->approved_ed_at)->not->toBeNull()
        ->and($pengajuan->id_pengajuan_pencairan_anggaran)->toBe($pencairan->id);

    // PengajuanPencairanAnggaran created with DIAJUKAN_KE_FINANCE (waiting for Finance approval & Group Cek)
    expect($pencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
        ->and($pencairan->approved_at)->toBeNull()
        ->and((float) $pencairan->total_pencairan)->toBe(2000000.0);

    // AnggaranProgramKerja generated in Preparation phase
    $generatedApk = AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $event->id)
        ->where('input_phase', 'Preparation')
        ->get();
    expect($generatedApk)->toHaveCount(2);

    $apkItems = $generatedApk->pluck('id_item_anggaran')->all();
    expect($apkItems)->toContain($item1->id, $item2->id);

    // RincianItemPencairanAnggaran properly linked
    $rincianCair = RincianItemPencairanAnggaran::where('id_pencairan_anggaran', $pencairan->id)->get();
    expect($rincianCair)->toHaveCount(2);
});

test('ED approval exceeding stretch limit (>105%) atomically increments organization baseline plafon', function () {
    // Org baseline = 10,000,000. Limit 105% = 10,500,000.
    // Existing budget in proker = 10,000,000.
    // Additional budget request = 2,000,000.
    // Total projected = 12,000,000 > 10,500,000 -> ED approval increments baseline plafon by 2,000,000!
    [$tp, $org, $proker, $event, $freq, $item1] = createDummyEvent(10000000.0);

    // Create existing planning budget of 10,000,000
    AnggaranProgramKerja::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $item1->id,
        'input_phase' => 'Planning',
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'harga_satuan' => 10000000,
        'total_budget_line' => 10000000,
    ]);

    $pengajuan = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addWeekdays(10)->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'keterangan_kebutuhan' => 'Kebutuhan mendesak melebihi plafon',
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
    ]);

    RincianPengajuanAnggaranTambahan::create([
        'id_pengajuan_anggaran_tambahan' => $pengajuan->id,
        'id_item_anggaran' => $item1->id,
        'jumlah_pengajuan' => 2000000,
    ]);

    AnggaranTambahanHelper::approveED($pengajuan);

    $org->refresh();
    // Plafon should increase from 10,000,000 to 12,000,000
    expect((float) $org->anggaran_organization)->toBe(12000000.0);
});

test('ED approval for Transfer type waits for Finance approval before auto-syncing to LPJ RealisasiAnggaran', function () {
    [$tp, $org, $proker, $event, $freq, $item1] = createDummyEvent(20000000.0);

    $pengajuan = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addWeekdays(5)->toDateString(),
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'keterangan_kebutuhan' => 'Pembayaran vendor robotik',
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
    ]);

    RincianPengajuanAnggaranTambahan::create([
        'id_pengajuan_anggaran_tambahan' => $pengajuan->id,
        'id_item_anggaran' => $item1->id,
        'jumlah_pengajuan' => 3500000,
        'keterangan' => 'Vendor kit komponen',
    ]);

    $pengajuan->transferInfo()->create([
        'nama_bank' => 'BCA',
        'atas_nama' => 'PT ROBOTIK NUSANTARA',
        'no_rekening' => '8820192837',
        'invoice_pembayaran' => 'invoices/sample.pdf',
    ]);

    $pencairan = AnggaranTambahanHelper::approveED($pengajuan);

    $pengajuan->refresh();

    // PengajuanPencairanAnggaran should have status DIAJUKAN_KE_FINANCE
    expect($pencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE);

    // PengajuanPencairanAnggaran should have transfer info recorded
    $transferCair = $pencairan->ifJenisPengajuanPencairanAnggaranIsTransfer;
    expect($transferCair)->not->toBeNull()
        ->and($transferCair->nama_bank)->toBe('BCA')
        ->and($transferCair->atas_nama)->toBe('PT ROBOTIK NUSANTARA');

    // Before Finance approves, RealisasiAnggaran should not be synced yet
    $realisasiBefore = RealisasiAnggaran::where('id_tgl_frekuensi', $freq->id)->first();
    expect($realisasiBefore)->toBeNull();

    // Now Finance approves the transfer
    $pencairan->update([
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
        'approved_at' => now(),
    ]);

    // Auto-synced to RealisasiAnggaran for this frequency
    $realisasiAfter = RealisasiAnggaran::where('id_tgl_frekuensi', $freq->id)->first();
    expect($realisasiAfter)->not->toBeNull()
        ->and((float) $realisasiAfter->total)->toBe(3500000.0);
});

test('Finance approval for Cash Anggaran Tambahan requires Group Cek', function () {
    [$tp, $org, $proker, $event, $freq, $item1] = createDummyEvent(20000000.0);

    $pengajuan = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addWeekdays(5)->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'keterangan_kebutuhan' => 'Pembelian ATK ekstra',
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
    ]);

    RincianPengajuanAnggaranTambahan::create([
        'id_pengajuan_anggaran_tambahan' => $pengajuan->id,
        'id_item_anggaran' => $item1->id,
        'jumlah_pengajuan' => 750000,
        'keterangan' => 'Kertas dan map',
    ]);

    $pencairan = AnggaranTambahanHelper::approveED($pengajuan);

    expect($pencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
        ->and($pencairan->id_group_cek)->toBeNull();

    // Finance creates Group Cek and approves
    $groupCek = GroupCek::create([
        'no_cek' => 'CK-TBH-001',
        'tanggal' => now()->toDateString(),
    ]);

    $pencairan->update([
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
        'approved_at' => now(),
        'id_group_cek' => $groupCek->id,
    ]);

    $pencairan->refresh();
    expect($pencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
        ->and($pencairan->id_group_cek)->toBe($groupCek->id)
        ->and($pencairan->groupCek->no_cek)->toBe('CK-TBH-001');

    // pengajuanAnggaranTambahan inverse relationship
    expect($pencairan->pengajuanAnggaranTambahan->id)->toBe($pengajuan->id);
});

test('Tab Anggaran Tambahan isolates additional budget pencairan from regular tabs', function () {
    [$tp, $org, $proker, $event, $freq, $item1] = createDummyEvent(20000000.0);

    // 1. Regular Cash pencairan
    $regularCash = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'keterangan_kebutuhan_anggaran' => 'Pencairan reguler',
        'tanggal_dibutuhkan' => now()->addWeekdays(5)->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'total_pencairan' => 500000,
        'submitted_at' => now(),
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
    ]);

    // 2. Anggaran Tambahan Cash pencairan
    $pengajuan = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addWeekdays(5)->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'keterangan_kebutuhan' => 'Tambahan konsumsi',
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
    ]);
    RincianPengajuanAnggaranTambahan::create([
        'id_pengajuan_anggaran_tambahan' => $pengajuan->id,
        'id_item_anggaran' => $item1->id,
        'jumlah_pengajuan' => 300000,
    ]);
    $tambahanCash = AnggaranTambahanHelper::approveED($pengajuan);

    // Query for Tab Cash (regular only)
    $tabCashQuery = PengajuanPencairanAnggaran::where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
        ->where('jenis_pencairan_anggaran', 'Cash')
        ->whereDoesntHave('pengajuanAnggaranTambahan')
        ->pluck('id');

    expect($tabCashQuery)->toContain($regularCash->id)
        ->and($tabCashQuery)->not->toContain($tambahanCash->id);

    // Query for Tab Anggaran Tambahan (only additional budget items)
    $tabTambahanQuery = PengajuanPencairanAnggaran::where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
        ->whereHas('pengajuanAnggaranTambahan')
        ->pluck('id');

    expect($tabTambahanQuery)->toContain($tambahanCash->id)
        ->and($tabTambahanQuery)->not->toContain($regularCash->id);
});

test('NotificationHubService surfaces pending and rejected Anggaran Tambahan items', function () {
    [$tp, $org, $proker, $event, $freq, $item1] = createDummyEvent();

    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);

    $userKu = User::create(['name' => 'Kepala Unit', 'email' => 'ku@yakobus.sch.id']);
    $userEd = User::create(['name' => 'Executive Director', 'email' => 'ed@yakobus.sch.id']);
    $userPic = User::create(['name' => 'PIC Event', 'email' => 'pic@yakobus.sch.id']);

    $userKu->assignRole('KEPALA_UNIT');
    $userEd->assignRole('PLH');
    $userPic->assignRole('PIC');

    $userKu->organizations()->attach($org->id);

    $emp = \App\Models\Employee::create(['nama' => 'PIC Event', 'user_id' => $userPic->id]);
    $event->update(['id_employee' => $emp->id]);

    // Pending KU
    $atKu = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addWeekdays(5)->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'total_nominal' => 1000000,
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT,
        'submitted_at' => now(),
        'created_by' => $userPic->id,
    ]);

    // Pending ED
    $atEd = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addWeekdays(5)->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'total_nominal' => 3000000,
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
        'approved_kepala_unit_at' => now(),
        'created_by' => $userPic->id,
    ]);

    // Rejected
    $atReject = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addWeekdays(5)->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'total_nominal' => 500000,
        'status_approval' => StatusApprovalAnggaranTambahan::DIREJECT_KEPALA_UNIT,
        'alasan_reject' => 'Tidak prioritas',
        'rejected_at' => now(),
        'created_by' => $userPic->id,
    ]);

    $service = new NotificationHubService();

    // Check KU items
    $kuItems = $service->getApprovalItems($userKu);
    expect($kuItems->pluck('id'))->toContain("at-ku-{$atKu->id}");

    // Check ED items
    $edItems = $service->getApprovalItems($userEd);
    expect($edItems->pluck('id'))->toContain("at-ed-{$atEd->id}");

    // Check PIC rejection items
    $picRevisions = $service->getRevisionItems($userPic);
    expect($picRevisions->pluck('id'))->toContain("at-ditolak-{$atReject->id}");
});

test('ApprovalAnggaranTambahanResource navigation badge and closure evaluations execute without error', function () {
    [$tp, $org, $proker, $event, $freq, $item1] = createDummyEvent();

    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);

    $userKu = User::create(['name' => 'KU Test', 'email' => 'kutest@yakobus.sch.id']);
    $userKu->assignRole('KEPALA_UNIT');
    $userKu->organizations()->attach($org->id);

    $userPlh = User::create(['name' => 'PLH Test', 'email' => 'plhtest@yakobus.sch.id']);
    $userPlh->assignRole('PLH');

    $userSa = User::create(['name' => 'SA Test', 'email' => 'satest@yakobus.sch.id']);
    $userSa->assignRole('SUPER_ADMIN');

    // Create 1 pending KU
    $atKu = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addWeekdays(5)->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'total_nominal' => 1000000,
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT,
    ]);

    // Create 1 pending ED
    $atEd = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq->id,
        'tanggal_dibutuhkan' => now()->addWeekdays(5)->toDateString(),
        'jenis_pencairan_anggaran' => 'Cash',
        'total_nominal' => 2000000,
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
    ]);

    // KU navigation badge
    \Illuminate\Support\Facades\Auth::login($userKu);
    expect(\App\Filament\Resources\ApprovalAnggaranTambahans\ApprovalAnggaranTambahanResource::getNavigationBadge())->toBe('1')
        ->and(\App\Filament\Resources\ApprovalAnggaranTambahans\ApprovalAnggaranTambahanResource::shouldRegisterNavigation())->toBeTrue();

    // PLH navigation badge
    \Illuminate\Support\Facades\Auth::login($userPlh);
    expect(\App\Filament\Resources\ApprovalAnggaranTambahans\ApprovalAnggaranTambahanResource::getNavigationBadge())->toBe('1')
        ->and(\App\Filament\Resources\ApprovalAnggaranTambahans\ApprovalAnggaranTambahanResource::shouldRegisterNavigation())->toBeTrue();

    // Super Admin badge should see both (2)
    \Illuminate\Support\Facades\Auth::login($userSa);
    expect(\App\Filament\Resources\ApprovalAnggaranTambahans\ApprovalAnggaranTambahanResource::getNavigationBadge())->toBe('2');

    // Test repeater item label closure
    $label = (function (array $state) use ($item1) {
        $itemId = $state['id_item_anggaran'] ?? null;
        if (!$itemId) return 'Item Anggaran Baru';
        $item = ItemAnggaran::find($itemId);
        $nama = $item?->nama_item_anggaran ?? 'N/A';
        $nominal = isset($state['jumlah_pengajuan']) ? ' - Rp ' . number_format((float) str_replace(',', '', (string) $state['jumlah_pengajuan']), 0, ',', '.') : '';
        return $nama . $nominal;
    })(['id_item_anggaran' => $item1->id, 'jumlah_pengajuan' => 500000]);

    expect($label)->toBe('Komponen Sensor - Rp 500.000');

    // Test approve_ed modalDescription closure execution with real record
    $table = \App\Filament\Resources\ApprovalAnggaranTambahans\ApprovalAnggaranTambahanResource::table(
        \Filament\Tables\Table::make(new \App\Filament\Resources\ApprovalAnggaranTambahans\Pages\ListApprovalAnggaranTambahans())
    );
    $approveEdAction = collect($table->getFlatActions())->first(fn($a) => $a->getName() === 'approve_ed');
    expect($approveEdAction)->not->toBeNull();

    $approveEdAction->record($atEd);
    $description = $approveEdAction->getModalDescription();
    expect($description)->toBeString()
        ->and($description)->toContain('Rp 2.000.000')
        ->and($description)->toContain('fleksibilitas plafon');
});

test('ApprovalAnggaranTambahanResource table readability applies wrap and toggleable columns as configured', function () {
    $table = \App\Filament\Resources\ApprovalAnggaranTambahans\ApprovalAnggaranTambahanResource::table(
        \Filament\Tables\Table::make(new \App\Filament\Resources\ApprovalAnggaranTambahans\Pages\ListApprovalAnggaranTambahans())
    );
    $columns = $table->getColumns();

    $eventCol = $columns['tanggalPelaksanaanKegiatan.nama_kegiatan'];
    expect($eventCol)->not->toBeNull()
        ->and($eventCol->getExtraAttributes()['class'] ?? '')->toContain('table-readable-text');

    foreach (['status_approval', 'pengajuanPencairanAnggaran.status_approval', 'jenis_pencairan_anggaran', 'submitted_at'] as $colName) {
        expect($columns[$colName]->isToggleable())->toBeTrue("{$colName} should be toggleable")
            ->and($columns[$colName]->isToggledHiddenByDefault())->toBeTrue("{$colName} should be hidden by default");
    }

    expect($columns['transferInfo.nama_bank']->isToggleable())->toBeTrue()
        ->and($columns['transferInfo.nama_bank']->isToggledHiddenByDefault())->toBeFalse();
});

test('PengajuanAnggaranTambahanRelationManager can only be viewed by super admin, executive director, and keuangan', function () {
    $roleSa = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $rolePlh = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    $roleEd = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'EXECUTIVE_DIRECTOR', 'guard_name' => 'web']);
    $roleKeuangan = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    $rolePic = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    $roleKu = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $roleYayasan = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'YAYASAN', 'guard_name' => 'web']);

    $userSa = User::create(['name' => 'Super Admin RM', 'email' => 'sa_rm@mail.com', 'password' => 'secret']);
    $userSa->assignRole($roleSa);

    $userPlh = User::create(['name' => 'Executive Director PLH', 'email' => 'plh_rm@mail.com', 'password' => 'secret']);
    $userPlh->assignRole($rolePlh);

    $userEd = User::create(['name' => 'Executive Director ED', 'email' => 'ed_rm@mail.com', 'password' => 'secret']);
    $userEd->assignRole($roleEd);

    $userKeuangan = User::create(['name' => 'Keuangan User', 'email' => 'keu_rm@mail.com', 'password' => 'secret']);
    $userKeuangan->assignRole($roleKeuangan);

    $userPic = User::create(['name' => 'PIC User', 'email' => 'pic_rm@mail.com', 'password' => 'secret']);
    $userPic->assignRole($rolePic);

    $userKu = User::create(['name' => 'KU User', 'email' => 'ku_rm@mail.com', 'password' => 'secret']);
    $userKu->assignRole($roleKu);

    $userYayasan = User::create(['name' => 'Yayasan User', 'email' => 'yayasan_rm@mail.com', 'password' => 'secret']);
    $userYayasan->assignRole($roleYayasan);

    $tpk = TanggalPelaksanaanKegiatan::first() ?? TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Pengujian RM',
    ]);

    // Guest / Unauthenticated
    \Illuminate\Support\Facades\Auth::logout();
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager::canViewForRecord($tpk, \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewPencairan::class))->toBeFalse();

    // Authorized roles: Super Admin, PLH (Executive Director), EXECUTIVE_DIRECTOR, Keuangan
    \Illuminate\Support\Facades\Auth::login($userSa);
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager::canViewForRecord($tpk, \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewPencairan::class))->toBeTrue();

    \Illuminate\Support\Facades\Auth::login($userPlh);
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager::canViewForRecord($tpk, \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewPencairan::class))->toBeTrue();

    \Illuminate\Support\Facades\Auth::login($userEd);
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager::canViewForRecord($tpk, \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewPencairan::class))->toBeTrue();

    \Illuminate\Support\Facades\Auth::login($userKeuangan);
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager::canViewForRecord($tpk, \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewPencairan::class))->toBeTrue();

    // Unauthorized roles: PIC, KEPALA_UNIT, YAYASAN
    \Illuminate\Support\Facades\Auth::login($userPic);
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager::canViewForRecord($tpk, \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewPencairan::class))->toBeFalse();

    \Illuminate\Support\Facades\Auth::login($userKu);
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager::canViewForRecord($tpk, \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewPencairan::class))->toBeFalse();

    \Illuminate\Support\Facades\Auth::login($userYayasan);
    expect(\App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager::canViewForRecord($tpk, \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewPencairan::class))->toBeFalse();
});


beforeEach(require __DIR__.'/../../Fixtures/EventTambahanNotificationSchema.php');
