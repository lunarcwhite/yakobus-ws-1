<?php

use App\Enums\JenisPengembalian;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\CashIns\Schemas\CashInForm;
use App\Filament\Resources\CashIns\Schemas\CashInInfolist;
use App\Filament\Resources\CashIns\Pages\ViewCashIn;
use App\Filament\Resources\Defisits\Schemas\DefisitForm;
use App\Filament\Resources\Defisits\Schemas\DefisitInfolist;
use App\Filament\Resources\Defisits\Pages\ViewDefisit;
use App\Models\ApprovalLpj;
use App\Models\ApprovalProposal;
use App\Models\BuktiPenerimaan;
use App\Models\BuktiPengeluaran;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TransferCashIn;
use App\Models\TransferDefisit;
use App\Utils\Budget\LpjBudgetHelper;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema as DbSchema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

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

    if (!DbSchema::hasTable('bidang')) {
        DbSchema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('rincian_item_pencairan_anggarans')) {
        DbSchema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->double('nominal_pencairan')->default(0);
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('organization')) {
        DbSchema::create('organization', function (Blueprint $table) {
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

    if (!DbSchema::hasTable('siswas')) {
        DbSchema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('kelas')) {
        DbSchema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('sasaran_peserta_program_kerja')) {
        DbSchema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('tahun_pelajaran')) {
        DbSchema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('employees')) {
        DbSchema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->timestamps();
        });
    }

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

    if (!DbSchema::hasTable('outcome')) {
        DbSchema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        DbSchema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->tinyInteger('frekuensi')->default(0);
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('bi_weekly_dates')) {
        DbSchema::create('bi_weekly_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->string('hari')->nullable();
            $table->string('hari1')->nullable();
            $table->string('hari2')->nullable();
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        DbSchema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->timestamp('lpj_submitted_at')->nullable();
            $table->timestamps();
        });
    }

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

    if (!DbSchema::hasTable('approval_lpj')) {
        DbSchema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('pengajuan_pencairan_anggarans')) {
        DbSchema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('jenis_pencairan_anggaran')->nullable();
            $table->string('keterangan_kebutuhan_anggaran')->nullable();
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->double('total_pencairan')->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('pengajuan_anggaran_diambil')) {
        DbSchema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_anggaran_yang_diambil')->default(0);
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('realisasi_anggarans')) {
        DbSchema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_kategori_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->double('q1_kuantitas')->default(1);
            $table->double('q2_frekuensi')->default(1);
            $table->double('q3_volume')->default(1);
            $table->double('jumlah_q1_q2_q3')->default(1);
            $table->double('harga_satuan')->default(0);
            $table->double('total')->default(0);
            $table->timestamps();
        });
    }

    if (DbSchema::hasTable('realisasi_anggarans') && !DbSchema::hasColumn('realisasi_anggarans', 'keterangan')) {
        DbSchema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->text('keterangan')->nullable();
        });
    }

    if (!DbSchema::hasTable('bukti_pengeluarans')) {
        DbSchema::create('bukti_pengeluarans', function (Blueprint $table) {
            $table->id();
            $table->string('no_bukti')->unique();
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('bukti_penerimaans')) {
        DbSchema::create('bukti_penerimaans', function (Blueprint $table) {
            $table->id();
            $table->string('no_bukti')->unique();
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('defisits')) {
        DbSchema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_defisit')->nullable();
            $table->tinyInteger('jenis_pembayaran')->nullable();
            $table->date('tanggal_pembayaran')->nullable();
            $table->unsignedBigInteger('id_bukti_pengeluaran')->nullable();
            $table->string('sumber_defisit')->default('lpj');
            $table->string('no_lpj')->nullable();
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('cash_ins')) {
        DbSchema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
            $table->unsignedSmallInteger('jenis_pengembalian')->default(JenisPengembalian::CASH->value);
            $table->date('tanggal_pengembalian')->nullable();
            $table->unsignedBigInteger('id_bukti_penerimaan')->nullable();
            $table->string('sumber_pengembalian')->default('lpj');
            $table->string('no_lpj')->nullable();
            $table->timestamps();
        });
    }

    if (!DbSchema::hasTable('transfer_cash_ins')) {
        DbSchema::create('transfer_cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_cash_in')->nullable();
            $table->string('nama_bank')->nullable();
            $table->string('atas_nama')->nullable();
            $table->string('rekening_tujuan')->nullable();
            $table->date('tanggal_transfer')->nullable();
            $table->string('bukti_transfer')->nullable();
            $table->timestamps();
        });
    }
});

test('it creates standalone defisit reimburse on an event without LPJ', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $org = Organization::create(['nama_organization' => 'SMP', 'anggaran_organization' => 100000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'nama_program_kerja' => 'Proker Standalone']);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Kegiatan Standalone']);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_sub_kegiatan' => 'Frekuensi Standalone',
    ]);

    // Tidak ada record ApprovalLpj sama sekali untuk frekuensi ini
    expect(ApprovalLpj::where('id_tgl_frekuensi', $frekuensi->id)->exists())->toBeFalse();

    // Buat Defisit mandiri bertipe reimburse > Rp 500.000 tunai
    $defisit = Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_defisit' => 600000,
        'jenis_pembayaran' => JenisPengembalian::CASH,
        'sumber_defisit' => 'reimburse',
    ]);

    expect($defisit->id)->not->toBeNull()
        ->and($defisit->sumber_defisit)->toBe('reimburse')
        ->and($defisit->no_lpj)->not->toBeNull()
        ->and($defisit->no_lpj)->toContain('/DEF-')
        ->and($defisit->id_bukti_pengeluaran)->not->toBeNull(); // Auto BuktiPengeluaran karena cash > 500k

    $bukti = BuktiPengeluaran::find($defisit->id_bukti_pengeluaran);
    expect($bukti)->not->toBeNull()
        ->and($bukti->no_bukti)->toContain('BKK/');

    $html = view('cetak.bukti-pengeluaran', ['record' => $bukti])->render();
    expect($html)->toContain('Cash')->not->toContain('TUNAI');
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a5', 'landscape')->output();
    expect($pdf)->toStartWith('%PDF-');
    $directory = storage_path('framework/testing/pola3');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    file_put_contents($directory . '/cash-pengeluaran.pdf', $pdf);
});

test('anti-double reimbursement: earlier standalone defisit reduces remaining deficit on LPJ approval', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $org = Organization::create(['nama_organization' => 'SMA', 'anggaran_organization' => 100000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'nama_program_kerja' => 'Proker Pentas']);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Pentas Seni']);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_sub_kegiatan' => 'Pentas Final',
    ]);

    // Dana cair awal: Rp 1.000.000 (Transfer)
    PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'id_tgl_frekuensi' => $frekuensi->id,
        'jenis_pencairan_anggaran' => 'Transfer PIC',
        'total_pencairan' => 1000000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ]);

    // PIC ditalangi dana pribadi & di-reimburse mandiri sebelum LPJ: Rp 300.000
    Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_defisit' => 300000,
        'jenis_pembayaran' => JenisPengembalian::TRANSFER,
        'sumber_defisit' => 'reimburse',
    ]);

    // Saat LPJ selesai, total realisasi belanja = Rp 1.500.000
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'harga_satuan' => 1500000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'total' => 1500000,
    ]);

    // Hitung defisit LPJ
    // Total Realisasi (1.500.000) - Total Anggaran Cair (1.000.000) - Defisit Telah Dibayar (300.000) = 200.000
    $sisaDefisit = LpjBudgetHelper::calculateDefisitLPJ($frekuensi);
    expect($sisaDefisit)->toBe(200000.0);
});

test('rollback on LPJ reject preserves standalone reimburse defisit', function () {
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create(['nama_sub_kegiatan' => 'Rollback Event']);

    // Defisit 1: Standalone reimburse sebelum LPJ
    $reimburseDefisit = Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_defisit' => 300000,
        'jenis_pembayaran' => JenisPengembalian::CASH,
        'sumber_defisit' => 'reimburse',
    ]);

    // Defisit 2: Defisit otomatis dari approval LPJ
    $lpjDefisit = Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_defisit' => 200000,
        'jenis_pembayaran' => JenisPengembalian::CASH,
        'sumber_defisit' => LpjBudgetHelper::SUMBER_DEFISIT, // 'lpj'
        'id_pengajuan_pencairan_anggaran' => null,
    ]);

    // Eksekusi rollback saat LPJ ditolak
    LpjBudgetHelper::rollbackDefisitOnReject($frekuensi);

    // Defisit LPJ harus terhapus, tetapi Defisit Reimburse mandiri tetap tersimpan
    expect(Defisit::find($lpjDefisit->id))->toBeNull()
        ->and(Defisit::find($reimburseDefisit->id))->not->toBeNull();
});

test('it creates standalone cash in on an event without LPJ and generates receipt', function () {
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create(['nama_sub_kegiatan' => 'Event Cash In']);

    // Buat Cash In mandiri bertipe manual sebelum LPJ > Rp 500.000 cash
    $cashIn = CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_yang_dikembalikan' => 750000,
        'jenis_pengembalian' => JenisPengembalian::CASH,
        'sumber_pengembalian' => 'manual',
    ]);

    expect($cashIn->id)->not->toBeNull()
        ->and($cashIn->sumber_pengembalian)->toBe('manual')
        ->and($cashIn->no_lpj)->not->toBeNull()
        ->and($cashIn->no_lpj)->toContain('/LPJ-')
        ->and($cashIn->id_bukti_penerimaan)->not->toBeNull();

    $bukti = BuktiPenerimaan::find($cashIn->id_bukti_penerimaan);
    expect($bukti)->not->toBeNull()
        ->and($bukti->no_bukti)->toContain('BKM/');
});

test('it auto-creates BuktiPenerimaan for Transfer CashIn > Rp 500.000 and renders TRANSFER in Diterima Dari', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $org = Organization::create(['nama_organization' => 'SMP', 'anggaran_organization' => 100000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'nama_program_kerja' => 'Proker Transfer CashIn']);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Transfer']);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_sub_kegiatan' => 'Frekuensi Transfer Cash In',
    ]);

    // Buat Cash In bertipe Transfer > Rp 500.000
    $cashInTransfer = CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_yang_dikembalikan' => 1200000,
        'jenis_pengembalian' => JenisPengembalian::TRANSFER,
        'sumber_pengembalian' => 'manual',
    ]);

    expect($cashInTransfer->id)->not->toBeNull()
        ->and($cashInTransfer->id_bukti_penerimaan)->not->toBeNull();

    $bukti = BuktiPenerimaan::find($cashInTransfer->id_bukti_penerimaan);
    expect($bukti)->not->toBeNull()
        ->and($bukti->no_bukti)->toContain('BKM/');

    // Render view cetak bukti penerimaan -> DITERIMA DARI harus TRANSFER
    $bukti->load(['cashIns.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization', 'cashIns.transferCashIn']);
    $html = view('cetak.bukti-penerimaan', ['record' => $bukti])->render();
    expect($html)->toContain('DITERIMA DARI')
        ->and($html)->toContain('TRANSFER');

    // Buat Cash In kedua bertipe Cash dan hubungkan ke bukti yang sama.
    $cashInCash = CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_yang_dikembalikan' => 300000,
        'jenis_pengembalian' => JenisPengembalian::CASH,
        'id_bukti_penerimaan' => $bukti->id,
        'sumber_pengembalian' => 'manual',
    ]);

    $bukti->refresh();
    $bukti->load(['cashIns.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization', 'cashIns.transferCashIn']);
    $htmlMixed = view('cetak.bukti-penerimaan', ['record' => $bukti])->render();
    expect($htmlMixed)->toContain('Cash/Transfer');
    expect($cashInCash->fresh()->jenis_pengembalian)->toBe(JenisPengembalian::CASH);
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($htmlMixed)->setPaper('a5', 'landscape')->output();
    expect($pdf)->toStartWith('%PDF-');
    $directory = storage_path('framework/testing/pola3');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    file_put_contents($directory . '/cash-transfer-penerimaan.pdf', $pdf);

    // Uji formatting recordTitle pada AssociateAction di BuktiPenerimaan
    $livewire = \Mockery::mock(\Filament\Tables\Contracts\HasTable::class);
    $table = \Filament\Tables\Table::make($livewire);
    $manager = new \App\Filament\Resources\BuktiPenerimaans\RelationManagers\CashInsRelationManager();
    $table = $manager->table($table);
    $headerActions = $table->getHeaderActions();
    $associateAction = collect($headerActions)->first(fn($a) => method_exists($a, 'getName') && $a->getName() === 'associate');
    expect($associateAction)->not->toBeNull();
    $title = $associateAction->getRecordTitle($cashInTransfer);
    expect($title)->toContain('【SMP】')
        ->and($title)->toContain('Event Transfer')
        ->and($title)->toContain('(Transfer)')
        ->and($title)->toContain('Rp 1.200.000');
});

test('rollback on LPJ reject preserves standalone manual cash in', function () {
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create(['nama_sub_kegiatan' => 'Rollback Cash In']);

    // Cash In 1: Standalone manual sebelum LPJ
    $manualCashIn = CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_yang_dikembalikan' => 250000,
        'jenis_pengembalian' => JenisPengembalian::CASH,
        'sumber_pengembalian' => 'manual',
        'id_pengajuan_pencairan_anggaran' => null,
    ]);

    // Cash In 2: Otomatis saat LPJ approved
    $lpjCashIn = CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'jumlah_yang_dikembalikan' => 150000,
        'jenis_pengembalian' => JenisPengembalian::CASH,
        'sumber_pengembalian' => LpjBudgetHelper::SUMBER_LPJ, // 'lpj'
        'id_pengajuan_pencairan_anggaran' => null,
    ]);

    // Eksekusi rollback saat LPJ ditolak
    LpjBudgetHelper::rollbackSisaCashInOnReject($frekuensi);

    // Cash In LPJ harus terhapus, Cash In manual mandiri tetap tersimpan
    expect(CashIn::find($lpjCashIn->id))->toBeNull()
        ->and(CashIn::find($manualCashIn->id))->not->toBeNull();
});

class StandaloneTestLivewireComponent extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas
{
    use \Filament\Schemas\Concerns\InteractsWithSchemas;

    public function render()
    {
        return '<div></div>';
    }
}

test('filament reactive closures in DefisitForm and CashInForm execute without error', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $org = Organization::create(['nama_organization' => 'SD', 'anggaran_organization' => 50000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'nama_program_kerja' => 'Proker Form']);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Kegiatan Form']);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_sub_kegiatan' => 'Frekuensi Form',
    ]);

    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);

    // Berikan realisasi anggaran (cicil LPJ) agar event eligible muncul di dropdown Defisit & Cash In
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'total' => 0,
    ]);

    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'total_pencairan' => 1250000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
        'keterangan_kebutuhan_anggaran' => 'Pembelian ATK',
    ]);

    $livewire = new StandaloneTestLivewireComponent();

    // 1. Eksekusi closures di DefisitForm
    $defisitSchema = DefisitForm::configure(Schema::make($livewire)->model(Defisit::class));
    $defisitComponents = $defisitSchema->getComponents();
    $defisitSection = $defisitComponents[0];
    $defisitFields = $defisitSection->getDefaultChildComponents();

    $defisitProjectField = collect($defisitFields)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'id_tanggal_frekuensi_pelaksanaan_project');
    $defisitOptions = $defisitProjectField->getOptions();
    expect($defisitOptions)->toBeArray()->toHaveKey($frekuensi->id);

    $defisitLabel = $defisitProjectField->getOptionLabelFromRecord($frekuensi);
    expect($defisitLabel)->toContain('Kegiatan Form')
        ->and($defisitLabel)->toContain('Frekuensi Form')
        ->and($defisitLabel)->toContain('Defisit LPJ: Rp 0')
        ->and($defisitLabel)->toContain('【SD】');

    $defisitPencairanField = collect($defisitFields)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'id_pengajuan_pencairan_anggaran');
    $pencairanLabel = $defisitPencairanField->getOptionLabelFromRecord($pencairan);
    expect($pencairanLabel)->toContain('#' . $pencairan->id)
        ->and($pencairanLabel)->toContain('Rp 1.250.000')
        ->and($pencairanLabel)->toContain('Pembelian ATK');

    // 2. Eksekusi closures di CashInForm
    $cashInSchema = CashInForm::configure(Schema::make($livewire)->model(CashIn::class));
    $cashInComponents = $cashInSchema->getComponents();
    $cashInSection = $cashInComponents[0];
    $cashInFields = $cashInSection->getDefaultChildComponents();

    $cashInProjectField = collect($cashInFields)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'id_tanggal_frekuensi_pelaksanaan_project');
    $cashInOptions = $cashInProjectField->getOptions();
    expect($cashInOptions)->toBeArray()->toHaveKey($frekuensi->id);

    $cashInLabel = $cashInProjectField->getOptionLabelFromRecord($frekuensi);
    expect($cashInLabel)->toContain('Kegiatan Form')
        ->and($cashInLabel)->toContain('Frekuensi Form')
        ->and($cashInLabel)->toContain('Sisa LPJ:')
        ->and($cashInLabel)->toContain('【SD】');

    $cashInPencairanField = collect($cashInFields)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'id_pengajuan_pencairan_anggaran');
    $cashInPencairanLabel = $cashInPencairanField->getOptionLabelFromRecord($pencairan);
    expect($cashInPencairanLabel)->toContain('#' . $pencairan->id)
        ->and($cashInPencairanLabel)->toContain('Rp 1.250.000');

    // Cek Section Bukti Penerimaan di CashInForm (unifikasi dari Detail Cash untuk Cash & Transfer)
    $allCashInComponents = $cashInSchema->getComponents(withHidden: true);
    $buktiPenerimaanSection = $allCashInComponents[2];
    expect($buktiPenerimaanSection->getHeading())->toBe('Bukti Penerimaan');
    $buktiFields = $buktiPenerimaanSection->getDefaultChildComponents();
    $toggleAuto = collect($buktiFields)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'buat_bukti_penerimaan_otomatis');
    $idBuktiField = collect($buktiFields)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'id_bukti_penerimaan');
    expect($toggleAuto)->not->toBeNull()
        ->and($idBuktiField)->not->toBeNull();

    // 3. Eksekusi Summary Card
    $cardCashIn = \App\Utils\Budget\EventTargetPickerHelper::renderEventSummaryCard($frekuensi->id, 'cash_in');
    expect($cardCashIn)->not->toBeNull()
        ->and($cardCashIn->toHtml())->toContain('Kegiatan Form')
        ->and($cardCashIn->toHtml())->toContain('SD');

    $cardDefisit = \App\Utils\Budget\EventTargetPickerHelper::renderEventSummaryCard($frekuensi->id, 'defisit');
    expect($cardDefisit)->not->toBeNull()
        ->and($cardDefisit->toHtml())->toContain('Kegiatan Form')
        ->and($cardDefisit->toHtml())->toContain('SD')
        ->and($cardDefisit->toHtml())->toContain('Proposal:');
});

test('dropdown in DefisitForm and CashInForm only shows events with approved proposal', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $org = Organization::create(['nama_organization' => 'SMA', 'anggaran_organization' => 50000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'nama_program_kerja' => 'Proker Proposal Filter']);

    // Event 1: Proposal Approved (Finance) -> Harus Muncul (memiliki RealisasiAnggaran / cicil LPJ)
    $kegiatanApproved = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Approved Finance']);
    $frekuensiApproved = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanApproved->id,
        'nama_sub_kegiatan' => 'Frekuensi Approved Finance',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanApproved->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensiApproved->id,
        'total' => 1000000,
    ]);

    // Event 2: Proposal Approved (Kepala Unit) -> Harus Muncul (memiliki RealisasiAnggaran / cicil LPJ)
    $kegiatanApprovedKU = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Approved KU']);
    $frekuensiApprovedKU = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanApprovedKU->id,
        'nama_sub_kegiatan' => 'Frekuensi Approved KU',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanApprovedKU->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
    ]);
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensiApprovedKU->id,
        'total' => 1000000,
    ]);

    // Event 3: Proposal Pending / Draft (DIAJUKAN) -> TIDAK Boleh Muncul (meski ada cicilan realisasi)
    $kegiatanPending = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Pending Proposal']);
    $frekuensiPending = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanPending->id,
        'nama_sub_kegiatan' => 'Frekuensi Pending',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanPending->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
    ]);
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensiPending->id,
        'total' => 500000,
    ]);

    // Event 4: Proposal Rejected (DIREJECT_FINANCE) -> TIDAK Boleh Muncul
    $kegiatanRejected = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Rejected Proposal']);
    $frekuensiRejected = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanRejected->id,
        'nama_sub_kegiatan' => 'Frekuensi Rejected',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanRejected->id,
        'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
    ]);

    // Event 5: Belum Ada Proposal -> TIDAK Boleh Muncul
    $kegiatanNoProposal = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event No Proposal']);
    $frekuensiNoProposal = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanNoProposal->id,
        'nama_sub_kegiatan' => 'Frekuensi No Proposal',
    ]);

    $livewire = new StandaloneTestLivewireComponent();

    // Verifikasi pada DefisitForm
    $defisitSchema = DefisitForm::configure(Schema::make($livewire)->model(Defisit::class));
    $defisitSection = $defisitSchema->getComponents()[0];
    $defisitProjectField = collect($defisitSection->getDefaultChildComponents())
        ->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'id_tanggal_frekuensi_pelaksanaan_project');
    $defisitOptions = $defisitProjectField->getOptions();

    expect($defisitOptions)->toHaveKey($frekuensiApproved->id)
        ->and($defisitOptions)->toHaveKey($frekuensiApprovedKU->id)
        ->and($defisitOptions)->not->toHaveKey($frekuensiPending->id)
        ->and($defisitOptions)->not->toHaveKey($frekuensiRejected->id)
        ->and($defisitOptions)->not->toHaveKey($frekuensiNoProposal->id);

    // Verifikasi pada CashInForm
    $cashInSchema = CashInForm::configure(Schema::make($livewire)->model(CashIn::class));
    $cashInSection = $cashInSchema->getComponents()[0];
    $cashInProjectField = collect($cashInSection->getDefaultChildComponents())
        ->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'id_tanggal_frekuensi_pelaksanaan_project');
    $cashInOptions = $cashInProjectField->getOptions();

    expect($cashInOptions)->toHaveKey($frekuensiApproved->id)
        ->and($cashInOptions)->toHaveKey($frekuensiApprovedKU->id)
        ->and($cashInOptions)->not->toHaveKey($frekuensiPending->id)
        ->and($cashInOptions)->not->toHaveKey($frekuensiRejected->id)
        ->and($cashInOptions)->not->toHaveKey($frekuensiNoProposal->id);
});

test('dropdown search in modifyEventQuery executes without relation error and filters correctly', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $org = Organization::create(['nama_organization' => 'SMP', 'anggaran_organization' => 50000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'nama_program_kerja' => 'Proker Search']);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Kegiatan Seminar']);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_sub_kegiatan' => 'Sesi Pagi',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);

    // Test search by unit name 'SMP'
    $results = \App\Utils\Budget\EventTargetPickerHelper::modifyEventQuery(TanggalFrekuensiPelaksanaanProject::query(), 'SMP')->get();
    expect($results)->toHaveCount(1)
        ->and($results->first()->id)->toBe($frekuensi->id);

    // Test search by sub activity name 'Sesi'
    $resultsSub = \App\Utils\Budget\EventTargetPickerHelper::modifyEventQuery(TanggalFrekuensiPelaksanaanProject::query(), 'Sesi')->get();
    expect($resultsSub)->toHaveCount(1)
        ->and($resultsSub->first()->id)->toBe($frekuensi->id);

    // Test search by non-matching query
    $resultsEmpty = \App\Utils\Budget\EventTargetPickerHelper::modifyEventQuery(TanggalFrekuensiPelaksanaanProject::query(), 'NonExistentXYZ')->get();
    expect($resultsEmpty)->toBeEmpty();
});

test('dropdown in modifyEventQuery groups Single-Tanggal events to 1 row and keeps all rows for Multi-Tanggal events', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $org = Organization::create(['nama_organization' => 'HR', 'anggaran_organization' => 50000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'nama_program_kerja' => 'Proker Olahraga']);

    // 1. Single-Tanggal: Mingguan (frekuensi = 2) dengan 3 baris frekuensi
    $kegiatanMingguan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Olahraga Bersama Karyawan Yayasan Santo Yakobus',
        'frekuensi' => \App\Enums\StatusFrekuensi::Mingguan->value,
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanMingguan->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);

    $mingguan1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanMingguan->id,
        'nama_sub_kegiatan' => 'Minggu 1',
        'tanggal_mulai' => '2026-08-07',
        'tanggal_selesai' => '2026-08-07',
    ]);
    $mingguan2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanMingguan->id,
        'nama_sub_kegiatan' => 'Minggu 2',
        'tanggal_mulai' => '2026-08-14',
        'tanggal_selesai' => '2026-08-14',
    ]);
    $mingguan3 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanMingguan->id,
        'nama_sub_kegiatan' => 'Minggu 3',
        'tanggal_mulai' => '2026-08-21',
        'tanggal_selesai' => '2026-08-21',
    ]);

    // 2. Multi-Tanggal: Bulanan (frekuensi = 3) dengan 2 baris frekuensi
    $kegiatanBulanan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Rapat Bulanan HR',
        'frekuensi' => \App\Enums\StatusFrekuensi::Bulanan->value,
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanBulanan->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);

    $bulanan1 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanBulanan->id,
        'nama_sub_kegiatan' => 'Periode Agustus',
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-31',
    ]);
    $bulanan2 = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanBulanan->id,
        'nama_sub_kegiatan' => 'Periode September',
        'tanggal_mulai' => '2026-09-01',
        'tanggal_selesai' => '2026-09-30',
    ]);

    // Query dropdown options
    $results = \App\Utils\Budget\EventTargetPickerHelper::modifyEventQuery(TanggalFrekuensiPelaksanaanProject::query())->get();

    // Pastikan event Mingguan HANYA muncul 1 kali (yaitu mingguan1 yang memiliki tanggal_mulai paling awal)
    $mingguanResults = $results->where('id_tanggal_pelaksanaan_kegiatan', $kegiatanMingguan->id);
    expect($mingguanResults)->toHaveCount(1)
        ->and($mingguanResults->first()->id)->toBe($mingguan1->id);

    // Pastikan event Bulanan muncul SELURUH periode (2 kali)
    $bulananResults = $results->where('id_tanggal_pelaksanaan_kegiatan', $kegiatanBulanan->id);
    expect($bulananResults)->toHaveCount(2)
        ->and($bulananResults->pluck('id')->all())->toContain($bulanan1->id, $bulanan2->id);

    // Format label opsi untuk Mingguan (Single-Tanggal)
    $mingguanRecord = $mingguanResults->first();
    $mingguanLabelDefisit = \App\Utils\Budget\EventTargetPickerHelper::formatOptionLabelForDefisit($mingguanRecord);
    expect($mingguanLabelDefisit)->toContain('【HR】')
        ->and($mingguanLabelDefisit)->toContain('Olahraga Bersama Karyawan Yayasan Santo Yakobus')
        ->and($mingguanLabelDefisit)->toContain('(Mingguan)')
        ->and($mingguanLabelDefisit)->toContain('07 Aug 2026 - 21 Aug 2026'); // Tanggal agregat seluruh rangkaian kegiatan

    // Format label opsi untuk Bulanan (Multi-Tanggal)
    $bulananRecord1 = $bulananResults->where('id', $bulanan1->id)->first();
    $bulananLabelDefisit = \App\Utils\Budget\EventTargetPickerHelper::formatOptionLabelForDefisit($bulananRecord1);
    expect($bulananLabelDefisit)->toContain('【HR】')
        ->and($bulananLabelDefisit)->toContain('Rapat Bulanan HR')
        ->and($bulananLabelDefisit)->toContain('[Periode Agustus]')
        ->and($bulananLabelDefisit)->toContain('(Bulanan)')
        ->and($bulananLabelDefisit)->toContain('01 Aug 2026 - 31 Aug 2026');
});

test('enum helpers on StatusFrekuensi, StatusApprovalPencairanAnggaran, and JenisPengembalian behave correctly', function () {
    // 1. StatusFrekuensi
    expect(\App\Enums\StatusFrekuensi::Bulanan->isMultiTanggal())->toBeTrue()
        ->and(\App\Enums\StatusFrekuensi::Bulan2->isMultiTanggal())->toBeTrue()
        ->and(\App\Enums\StatusFrekuensi::Kuartal->isMultiTanggal())->toBeTrue()
        ->and(\App\Enums\StatusFrekuensi::Sekali->isSingleTanggal())->toBeTrue()
        ->and(\App\Enums\StatusFrekuensi::Harian->isSingleTanggal())->toBeTrue()
        ->and(\App\Enums\StatusFrekuensi::Mingguan->isSingleTanggal())->toBeTrue()
        ->and(\App\Enums\StatusFrekuensi::BiWeekly->isSingleTanggal())->toBeTrue()
        ->and(\App\Enums\StatusFrekuensi::DuaMingguan->isSingleTanggal())->toBeTrue();

    expect(\App\Enums\StatusFrekuensi::multiTanggalValues())->toEqual([3, 5, 6])
        ->and(\App\Enums\StatusFrekuensi::singleTanggalValues())->toEqual([0, 1, 2, 4, 7]);

    expect(\App\Enums\StatusFrekuensi::fromValue(3))->toBe(\App\Enums\StatusFrekuensi::Bulanan)
        ->and(\App\Enums\StatusFrekuensi::fromValue(\App\Enums\StatusFrekuensi::Bulanan))->toBe(\App\Enums\StatusFrekuensi::Bulanan)
        ->and(\App\Enums\StatusFrekuensi::fromValue(null))->toBeNull()
        ->and(\App\Enums\StatusFrekuensi::Bulanan->getColor())->toBe('success')
        ->and(\App\Enums\StatusFrekuensi::Harian->getColor())->toBe('info')
        ->and(\App\Enums\StatusFrekuensi::Sekali->getColor())->toBe('gray');

    // 2. StatusApprovalPencairanAnggaran
    expect(StatusApprovalPencairanAnggaran::approvedCases())->toEqual([StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE])
        ->and(StatusApprovalPencairanAnggaran::approvedValues())->toEqual([StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value])
        ->and(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->isApproved())->toBeTrue()
        ->and(StatusApprovalPencairanAnggaran::PENDING->isApproved())->toBeFalse()
        ->and(StatusApprovalPencairanAnggaran::fromValue(2))->toBe(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
        ->and(StatusApprovalPencairanAnggaran::fromValue(null))->toBeNull();

    // 3. JenisPengembalian
    expect(JenisPengembalian::CASH->isCash())->toBeTrue()
        ->and(JenisPengembalian::CASH->isTransfer())->toBeFalse()
        ->and(JenisPengembalian::TRANSFER->isTransfer())->toBeTrue()
        ->and(JenisPengembalian::TRANSFER->isCash())->toBeFalse()
        ->and(JenisPengembalian::fromValue(1))->toBe(JenisPengembalian::CASH)
        ->and(JenisPengembalian::fromValue('2'))->toBe(JenisPengembalian::TRANSFER)
        ->and(JenisPengembalian::fromValue(null))->toBeNull();

    // 4. StatusApprovalProposal
    expect(StatusApprovalProposal::approvedCases())->toContain(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and(StatusApprovalProposal::DIAPPROVE_FINANCE->isApproved())->toBeTrue()
        ->and(StatusApprovalProposal::DIAJUKAN->isApproved())->toBeFalse()
        ->and(StatusApprovalProposal::fromValue(1))->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE)
        ->and(StatusApprovalProposal::fromValue(null))->toBeNull();
});

test('dropdown filtering for defisit requires cicil lpj, and cash_in allows cicil lpj or approved pencairan', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $org = Organization::create(['nama_organization' => 'SMP', 'anggaran_organization' => 50000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'nama_program_kerja' => 'Proker Cicil LPJ']);

    // Event A: Hanya Proposal Approved, BELUM ada pencairan & BELUM ada realisasi (Belum cicil LPJ)
    $kegiatanA = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Kosong Belum Cicil']);
    $frekuensiA = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanA->id,
        'nama_sub_kegiatan' => 'Frekuensi A',
        'tanggal_mulai' => '2026-09-01',
        'tanggal_selesai' => '2026-09-01',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanA->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);

    // Event B: Proposal Approved + SUDAH mencicil LPJ (memiliki RealisasiAnggaran)
    $kegiatanB = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Sudah Mencicil LPJ']);
    $frekuensiB = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanB->id,
        'nama_sub_kegiatan' => 'Frekuensi B',
        'tanggal_mulai' => '2026-09-02',
        'tanggal_selesai' => '2026-09-02',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanB->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);
    RealisasiAnggaran::create([
        'id_tgl_frekuensi' => $frekuensiB->id,
        'keterangan' => 'Belanja Spanduk & Konsumsi (Cicil LPJ)',
        'q1_kuantitas' => 1,
        'harga_satuan' => 1500000,
        'total' => 1500000,
    ]);

    // Event C: Proposal Approved + Memiliki Pencairan Approved (tapi belum mencicil realisasi)
    $kegiatanC = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Event Ada Pencairan Belum Cicil']);
    $frekuensiC = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanC->id,
        'nama_sub_kegiatan' => 'Frekuensi C',
        'tanggal_mulai' => '2026-09-03',
        'tanggal_selesai' => '2026-09-03',
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanC->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);
    PengajuanPencairanAnggaran::create([
        'id_tgl_frekuensi' => $frekuensiC->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanC->id,
        'total_pencairan' => 5000000,
        'jenis_pencairan_anggaran' => 'Cash',
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);

    // 1. Uji Dropdown Defisit: HANYA Event B yang sudah mencicil LPJ yang muncul
    $defisitDropdown = \App\Utils\Budget\EventTargetPickerHelper::modifyEventQuery(
        TanggalFrekuensiPelaksanaanProject::query(),
        null,
        'defisit'
    )->get();

    expect($defisitDropdown->pluck('id')->all())->toContain($frekuensiB->id)
        ->and($defisitDropdown->pluck('id')->all())->not->toContain($frekuensiA->id)
        ->and($defisitDropdown->pluck('id')->all())->not->toContain($frekuensiC->id);

    // 2. Uji Dropdown Cash In: Event B (cicil LPJ) dan Event C (ada pencairan cair) HARUS muncul, Event A TIDAK muncul
    $cashInDropdown = \App\Utils\Budget\EventTargetPickerHelper::modifyEventQuery(
        TanggalFrekuensiPelaksanaanProject::query(),
        null,
        'cash_in'
    )->get();

    expect($cashInDropdown->pluck('id')->all())->toContain($frekuensiB->id)
        ->and($cashInDropdown->pluck('id')->all())->toContain($frekuensiC->id)
        ->and($cashInDropdown->pluck('id')->all())->not->toContain($frekuensiA->id);

    // 3. Uji Summary Card badge pada Event B yang mencicil LPJ
    $cardB = \App\Utils\Budget\EventTargetPickerHelper::renderEventSummaryCard($frekuensiB->id, 'defisit');
    expect($cardB->toHtml())->toContain('Cicil LPJ (1 item)')
        ->and($cardB->toHtml())->toContain('Realisasi LPJ');
});

test('event search in CashInForm and DefisitForm finds events with empty sub-activity by activity name, organization, or Indonesian month name', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $org = Organization::create(['nama_organization' => 'TK', 'anggaran_organization' => 50000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'nama_program_kerja' => 'Proker TK']);
    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Sains dan keterampilan',
        'frekuensi' => \App\Enums\StatusFrekuensi::Bulanan->value,
    ]);
    ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);

    // Sub kegiatan nama is empty (just like real event in DB)
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_sub_kegiatan' => '',
        'tanggal_mulai' => '2026-09-07',
        'tanggal_selesai' => '2026-09-07',
    ]);

    PengajuanPencairanAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'total_pencairan' => 500000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);

    $livewire = new StandaloneTestLivewireComponent();
    $cashInSchema = CashInForm::configure(Schema::make($livewire)->model(CashIn::class));
    $cashInFields = $cashInSchema->getComponents()[0]->getDefaultChildComponents();
    $selectField = collect($cashInFields)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'id_tanggal_frekuensi_pelaksanaan_project');

    // 1. Search by activity name 'sains' -> must return the event even though nama_sub_kegiatan is empty
    $searchSains = $selectField->getSearchResults('sains');
    expect($searchSains)->toHaveKey($frekuensi->id);

    // 2. Search by unit name 'TK'
    $searchTK = $selectField->getSearchResults('TK');
    expect($searchTK)->toHaveKey($frekuensi->id);

    // 3. Search by Indonesian month 'september'
    $searchBulan = $selectField->getSearchResults('september');
    expect($searchBulan)->toHaveKey($frekuensi->id);

    // 4. Verify optionsLimit is set to 300
    expect($selectField->getOptionsLimit())->toBe(300);
});

test('CashInInfolist and DefisitInfolist closures execute and enrich view details properly', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $org = Organization::create(['nama_organization' => 'TK', 'anggaran_organization' => 50000000]);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'nama_program_kerja' => 'Proker Edukasi']);
    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Sains dan keterampilan',
        'frekuensi' => \App\Enums\StatusFrekuensi::Bulanan->value,
    ]);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_sub_kegiatan' => 'Eksperimen Air',
        'tanggal_mulai' => '2026-09-07',
        'tanggal_selesai' => '2026-09-07',
        'lpj_submitted_at' => now(),
    ]);

    $approvalLpj = ApprovalLpj::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
    ]);

    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tgl_frekuensi' => $frekuensi->id,
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'total_pencairan' => 1000000,
        'tanggal_dibutuhkan' => '2026-09-05',
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
        'keterangan_kebutuhan_anggaran' => 'Bahan peraga',
    ]);

    $buktiPenerimaan = BuktiPenerimaan::create([
        'no_bukti' => 'BKM/20260907/001',
        'tanggal' => '2026-09-07',
        'keterangan' => 'Penerimaan sisa belanja',
    ]);

    $buktiPengeluaran = BuktiPengeluaran::create([
        'no_bukti' => 'BKK/20260907/001',
        'tanggal' => '2026-09-07',
        'keterangan' => 'Penggantian defisit belanja',
    ]);

    $cashIn = CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'id_pengajuan_pencairan_anggaran' => $pencairan->id,
        'id_bukti_penerimaan' => $buktiPenerimaan->id,
        'jumlah_yang_dikembalikan' => 250000,
        'jenis_pengembalian' => JenisPengembalian::TRANSFER,
        'tanggal_pengembalian' => '2026-09-08',
        'sumber_pengembalian' => 'lpj',
        'no_lpj' => '001/CIN-TK/2627/IX/2026',
    ]);

    $transferCashIn = TransferCashIn::create([
        'id_cash_in' => $cashIn->id,
        'nama_bank' => 'BCA',
        'atas_nama' => 'Bendahara TK',
        'rekening_tujuan' => '1234567890',
        'tanggal_transfer' => '2026-09-08',
    ]);

    $defisit = Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'id_pengajuan_pencairan_anggaran' => $pencairan->id,
        'id_bukti_pengeluaran' => $buktiPengeluaran->id,
        'jumlah_defisit' => 114995,
        'jenis_pembayaran' => JenisPengembalian::CASH,
        'tanggal_pembayaran' => '2026-09-10',
        'sumber_defisit' => 'lpj',
        'no_lpj' => '001/DEF-TK/2627/IX/2026',
    ]);

    $livewire = new StandaloneTestLivewireComponent();

    // 1. Test CashInInfolist closures
    $cashInSchema = CashInInfolist::configure(Schema::make($livewire)->record($cashIn));
    $cashInSections = $cashInSchema->getComponents();
    expect($cashInSections)->toHaveCount(6);

    // Section 1: Detail Cash In
    $sec1Entries = $cashInSections[0]->getDefaultChildComponents();
    foreach ($sec1Entries as $e) {
        $e->container($cashInSchema);
    }
    $projectEntry = collect($sec1Entries)->first(fn($e) => method_exists($e, 'getName') && $e->getName() === 'project_kegiatan');
    $projectText = $projectEntry->getState();
    expect($projectText)->toContain('【TK】')
        ->and($projectText)->toContain('Sains dan keterampilan')
        ->and($projectText)->toContain('Eksperimen Air');

    $nominalEntry = collect($sec1Entries)->first(fn($e) => method_exists($e, 'getName') && $e->getName() === 'jumlah_yang_dikembalikan');
    expect((float) $nominalEntry->getState())->toBe(250000.0);

    // Section 2: Info Kegiatan & Program Kerja
    $sec2Entries = $cashInSections[1]->getDefaultChildComponents();
    foreach ($sec2Entries as $e) {
        $e->container($cashInSchema);
    }
    $jadwalEntry = collect($sec2Entries)->first(fn($e) => method_exists($e, 'getName') && $e->getName() === 'jadwal_pelaksanaan');
    $jadwalText = $jadwalEntry->getState();
    expect($jadwalText)->toContain('07 Sep 2026');

    $lpjEntry = collect($sec2Entries)->first(fn($e) => method_exists($e, 'getName') && $e->getName() === 'status_lpj');
    $lpjText = $lpjEntry->getState();
    expect($lpjText)->toBe(StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->getLabel());

    // Section 3: Bukti Penerimaan (BKM)
    $sec3 = $cashInSections[2];
    $sec3Visible = $sec3->isVisible();
    if (is_callable($sec3Visible)) {
        $sec3Visible = $sec3Visible($cashIn);
    }
    expect($sec3Visible)->toBeTrue();

    // Section 4: Pencairan Terkait
    $sec4 = $cashInSections[3];
    $sec4Visible = $sec4->isVisible();
    if (is_callable($sec4Visible)) {
        $sec4Visible = $sec4Visible($cashIn);
    }
    expect($sec4Visible)->toBeTrue();

    // Section 5: Transfer Detail
    $sec5 = $cashInSections[4];
    $sec5Visible = $sec5->isVisible();
    if (is_callable($sec5Visible)) {
        $sec5Visible = $sec5Visible($cashIn);
    }
    expect($sec5Visible)->toBeTrue();

    // 2. Test DefisitInfolist closures (Defisit jenis_pembayaran CASH hides Detail Transfer section -> 5 sections)
    $defisitSchema = DefisitInfolist::configure(Schema::make($livewire)->record($defisit));
    $defisitSections = $defisitSchema->getComponents();
    expect($defisitSections)->toHaveCount(5);

    $defSec1Entries = $defisitSections[0]->getDefaultChildComponents();
    foreach ($defSec1Entries as $e) {
        $e->container($defisitSchema);
    }
    $defProjectEntry = collect($defSec1Entries)->first(fn($e) => method_exists($e, 'getName') && $e->getName() === 'project_kegiatan');
    $defProjectText = $defProjectEntry->getState();
    expect($defProjectText)->toContain('Sains dan keterampilan');

    $defJumlahEntry = collect($defSec1Entries)->first(fn($e) => method_exists($e, 'getName') && $e->getName() === 'jumlah_defisit');
    expect((float) $defJumlahEntry->getState())->toBe(114995.0);

    // Section 3: Bukti Pengeluaran (BKK)
    $defSec3 = $defisitSections[2];
    $defSec3Visible = $defSec3->isVisible();
    if (is_callable($defSec3Visible)) {
        $defSec3Visible = $defSec3Visible($defisit);
    }
    expect($defSec3Visible)->toBeTrue();
});

test('ViewCashIn and ViewDefisit have proper header actions for print and LPJ view', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $org = Organization::create(['nama_organization' => 'TK']);
    $proker = ProgramKerja::create(['id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id, 'nama_program_kerja' => 'Proker View']);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Kegiatan View']);
    $frekuensi = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'nama_sub_kegiatan' => 'Sesi View',
    ]);

    $buktiPenerimaan = BuktiPenerimaan::create(['no_bukti' => 'BKM-TEST-1', 'tanggal' => now()]);
    $buktiPengeluaran = BuktiPengeluaran::create(['no_bukti' => 'BKK-TEST-1', 'tanggal' => now()]);

    $cashIn = CashIn::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'id_bukti_penerimaan' => $buktiPenerimaan->id,
        'jumlah_yang_dikembalikan' => 100000,
        'jenis_pengembalian' => JenisPengembalian::CASH,
    ]);

    $defisit = Defisit::create([
        'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
        'id_bukti_pengeluaran' => $buktiPengeluaran->id,
        'jumlah_defisit' => 50000,
        'jenis_pembayaran' => JenisPengembalian::CASH,
    ]);

    $viewCashIn = new ViewCashIn();
    $viewCashIn->record = $cashIn;
    $refCashIn = new \ReflectionMethod($viewCashIn, 'getHeaderActions');
    $refCashIn->setAccessible(true);
    $cashInActions = $refCashIn->invoke($viewCashIn);

    $actionNames = collect($cashInActions)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->map(fn ($a) => $a->getName())->all();
    expect($actionNames)->toContain('edit')
        ->and($actionNames)->toContain('cetak')
        ->and($actionNames)->toContain('cetak_bkm')
        ->and($actionNames)->toContain('view_lpj');

    $viewDefisit = new ViewDefisit();
    $viewDefisit->record = $defisit;
    $refDefisit = new \ReflectionMethod($viewDefisit, 'getHeaderActions');
    $refDefisit->setAccessible(true);
    $defisitActions = $refDefisit->invoke($viewDefisit);

    $defActionNames = collect($defisitActions)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->map(fn ($a) => $a->getName())->all();
    expect($defActionNames)->toContain('edit')
        ->and($defActionNames)->toContain('cetak')
        ->and($defActionNames)->toContain('cetak_bkk')
        ->and($defActionNames)->toContain('view_lpj');
});

