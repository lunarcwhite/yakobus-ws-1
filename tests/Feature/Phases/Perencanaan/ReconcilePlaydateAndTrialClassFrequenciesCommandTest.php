<?php

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusPerencanaan;
use App\Models\ApprovalLpj;
use App\Models\CashIn;
use App\Models\LinimasaEventFrekuensi;
use App\Models\PengajuanAnggaranTambahan;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\RealisasiAnggaran;
use App\Models\SasaranPesertaEventFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\Budget\PencairanLpjLockService;
use App\Utils\Budget\LpjBudgetHelper;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    config(['activitylog.enabled' => true]);

    foreach ([
        '0001_01_01_000000_create_users_table.php',
        '2025_11_06_063800_create_permission_tables.php',
    ] as $file) {
        (require database_path('migrations/'.$file))->up();
    }

    foreach ([
        '2025_12_21_174014_create_activity_log_table.php' => 'CreateActivityLogTable',
        '2025_12_21_174015_add_event_column_to_activity_log_table.php' => 'AddEventColumnToActivityLogTable',
        '2025_12_21_174016_add_batch_uuid_column_to_activity_log_table.php' => 'AddBatchUuidColumnToActivityLogTable',
    ] as $file => $class) {
        require_once database_path('migrations/'.$file);
        (new $class)->up();
    }

    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization')->nullable();
        $table->decimal('anggaran_organization', 18, 5)->default(0);
        $table->integer('jumlah_siswa')->default(0);
        $table->decimal('anggaran_per_siswa', 18, 5)->default(0);
        $table->decimal('anggaran_event_peserta_didik', 18, 5)->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::create('kelas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('nama')->nullable();
        $table->string('unit')->nullable();
        $table->timestamps();
    });

    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->string('nama_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->integer('status_approval')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_sub_kegiatan')->nullable();
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->integer('frekuensi')->nullable();
        $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
        $table->string('lokasi_kegiatan')->nullable();
        $table->integer('is_active')->default(1);
        $table->boolean('is_event_tambahan')->default(false);
        $table->timestamps();
    });

    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('lokasi_kegiatan')->nullable();
        $table->string('nama_sub_kegiatan')->nullable();
        $table->integer('status_perencanaan')->nullable();
        $table->integer('status_persiapan')->nullable();
        $table->timestamp('submitted_at')->nullable();
        $table->timestamp('pelaksanaan_submitted_at')->nullable();
        $table->timestamp('lpj_submitted_at')->nullable();
        $table->integer('is_active')->default(1);
        $table->string('bukti_kehadiran')->nullable();
        $table->timestamps();
    });

    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->integer('status_approved')->nullable();
        $table->dateTime('stamp_waktu_approved')->nullable();
        $table->timestamps();
    });

    Schema::create('approval_lpj', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi');
        $table->integer('status_lpj')->default(1);
        $table->integer('status_approved')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->integer('jumlah_peserta')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->unsignedBigInteger('id_satuan_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('sasaran_peserta_event_frekuensis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
        $table->integer('jumlah_peserta')->nullable();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->unsignedBigInteger('id_satuan_peserta')->nullable();
        $table->timestamps();
    });

    Schema::create('rincian_peserta_event_frekuensis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->timestamps();
    });

    Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->date('rencana_mulai')->nullable();
        $table->date('rencana_selesai')->nullable();
        $table->text('kegiatan')->nullable();
        $table->text('output')->nullable();
        $table->date('aktual_selesai')->nullable();
        $table->string('url_file')->nullable();
        $table->boolean('status')->nullable();
        $table->string('input_phase')->nullable();
        $table->string('slug')->nullable();
        $table->timestamps();
    });

    Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->date('rencana_mulai')->nullable();
        $table->date('rencana_selesai')->nullable();
        $table->text('kegiatan')->nullable();
        $table->text('output')->nullable();
        $table->date('aktual_selesai')->nullable();
        $table->string('url_file')->nullable();
        $table->boolean('status')->nullable();
        $table->string('input_phase')->nullable();
        $table->string('slug')->nullable();
        $table->timestamps();
    });

    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->unsignedBigInteger('id_sumber_dana')->nullable();
        $table->text('keterangan')->nullable();
        $table->integer('q1_kuantitas')->default(1);
        $table->integer('q2_frekuensi')->default(1);
        $table->integer('q3_volume')->default(1);
        $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
        $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
        $table->unsignedBigInteger('id_satuan_volume')->nullable();
        $table->decimal('harga_satuan', 18, 5)->default(0);
        $table->decimal('total_budget_line', 18, 5)->default(0);
        $table->string('input_phase')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_anggaran_tambahans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->text('keterangan_kebutuhan')->nullable();
        $table->date('tanggal_dibutuhkan');
        $table->string('jenis_pencairan_anggaran');
        $table->decimal('total_nominal', 18, 5)->default(0);
        $table->integer('status_approval')->default(0);
        $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->text('keterangan_kebutuhan_anggaran')->nullable();
        $table->date('tanggal_dibutuhkan')->nullable();
        $table->string('jenis_pencairan_anggaran')->default('Cash');
        $table->decimal('total_pencairan', 15, 2)->default(0);
        $table->integer('status_approval')->default(0);
        $table->timestamps();
    });

    Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_pencairan_anggaran');
        $table->unsignedBigInteger('id_anggaran')->nullable();
        $table->string('keterangan')->nullable();
        $table->decimal('jumlah_pengajuan', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran');
        $table->decimal('jumlah_anggaran_yang_diambil', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('realisasi_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_item_anggaran')->nullable();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->text('keterangan')->nullable();
        $table->integer('q1_kuantitas')->default(1);
        $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
        $table->integer('q2_frekuensi')->default(1);
        $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
        $table->integer('q3_volume')->default(1);
        $table->unsignedBigInteger('id_satuan_volume')->nullable();
        $table->integer('jumlah_q1_q2_q3')->default(1);
        $table->decimal('harga_satuan', 18, 5)->default(0);
        $table->decimal('total', 18, 5)->default(0);
        $table->timestamps();
    });

    Schema::create('cash_ins', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
        $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
        $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
        $table->string('sumber_pengembalian')->nullable();
        $table->timestamps();
    });

    Schema::create('defisits', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
        $table->decimal('jumlah_defisit', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('kegiatan_output_kuncis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_event')->nullable();
        $table->timestamps();
    });

    Schema::create('panitia_event_frekuensis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->timestamps();
    });

    Schema::create('panitia_event_frekuensi_persiapans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->timestamps();
    });

    Schema::create('aktor_panitia_frekuensi_persiapans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_panitia_frekuensi_persiapan')->nullable();
        $table->timestamps();
    });

    Schema::create('daftar_sdm_event_frekuensis', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->timestamps();
    });

    Schema::create('daftar_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->timestamps();
    });

    Schema::create('aktor_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_daftar_sdm_frekuensi_persiapan')->nullable();
        $table->timestamps();
    });

    Model::unguarded(function () {
        DB::table('tahun_pelajaran')->insert(['id' => 1, 'tahun_pelajaran' => '2026/2027', 'is_active' => 1]);
        DB::table('organization')->insert(['id' => 8, 'nama_organization' => 'MMP', 'is_active' => 1]);
        DB::table('program_kerja')->insert([
            'id' => 265,
            'nama_program_kerja' => 'Admission - School Event Pipeline',
            'id_tahun_pelajaran' => 1,
            'id_organization' => 8,
            'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
        ]);

        $picUser = User::withoutEvents(fn () => User::create([
            'name' => 'PIC MMP',
            'email' => 'pic-mmp@example.test',
            'password' => bcrypt('test'),
        ]));
        Role::create(['name' => 'PIC', 'guard_name' => 'web']);
        Role::create(['name' => 'PIC_EVENT', 'guard_name' => 'web']);
        Role::create(['name' => 'PIC_LINIMASA', 'guard_name' => 'web']);
        Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);

        DB::table('employee')->insert([
            'id' => 138,
            'user_id' => $picUser->id,
            'nama' => 'Oberto Widjaja',
            'unit' => 'MMP',
        ]);

        // Event 324: PlayDate Series TK (Bulanan)
        DB::table('tanggal_pelaksanaan_kegiatan')->insert([
            'id' => 324,
            'id_program_kerja' => 265,
            'id_employee' => 138,
            'nama_kegiatan' => 'PlayDate Series TK',
            'tanggal_mulai_kegiatan' => '2026-08-08',
            'tanggal_selesai_kegiatan' => '2026-08-08',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'frekuensi' => StatusFrekuensi::Bulanan->value,
            'pelaksanaan_termasuk_hari_weekend' => 1,
            'is_active' => 1,
        ]);
        DB::table('approval_proposal')->insert([
            'id_program_kerja' => 265,
            'id_tanggal_pelaksanaan_kegiatan' => 324,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
            'stamp_waktu_approved' => '2026-08-04 07:29:27',
        ]);
        DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert([
            'id' => 43852,
            'id_tanggal_pelaksanaan_kegiatan' => 324,
            'tanggal_mulai' => '2026-08-08',
            'tanggal_selesai' => '2026-08-08',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'id_employee' => 138,
            'lokasi_kegiatan' => 'Sekolah Santo Yakobus',
            'status_perencanaan' => StatusPerencanaan::APPROVED->value,
            'status_persiapan' => 1,
            'pelaksanaan_submitted_at' => '2026-08-12 10:35:30',
            'lpj_submitted_at' => '2026-09-02 11:44:03',
            'is_active' => 1,
        ]);
        DB::table('approval_lpj')->insert([
            'id' => 23,
            'id_tgl_frekuensi' => 43852,
            'status_lpj' => 1,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->value,
        ]);
        DB::table('sasaran_peserta_program_kerja')->insert([
            'id_tgl_event' => 324,
            'id_jenjang' => 62,
            'jumlah_peserta' => 60,
        ]);
        DB::table('kegiatan_output_kuncis')->insert(['id_tgl_event' => 324]);
        DB::table('anggaran_program_kerja')->insert([
            'id' => 9261,
            'id_program_kerja' => 265,
            'id_tanggal_pelaksanaan_kegiatan' => 324,
            'id_item_anggaran' => 74,
            'harga_satuan' => 500000,
            'total_budget_line' => 500000,
            'input_phase' => 'Preparation',
        ]);
        DB::table('pengajuan_pencairan_anggarans')->insert([
            ['id' => 85, 'id_tgl_frekuensi' => 43852, 'id_tanggal_pelaksanaan_kegiatan' => 324, 'jenis_pencairan_anggaran' => 'Cash', 'total_pencairan' => 500000, 'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value],
            ['id' => 307, 'id_tgl_frekuensi' => 43852, 'id_tanggal_pelaksanaan_kegiatan' => 324, 'jenis_pencairan_anggaran' => 'Transfer Langsung', 'total_pencairan' => 500000, 'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value],
        ]);
        DB::table('rincian_item_pencairan_anggarans')->insert([
            'id' => 670,
            'id_pencairan_anggaran' => 307,
            'id_anggaran' => 9261,
            'keterangan' => 'Perlengkapan PlayDate tambahan tanggal 14 November 2026',
            'jumlah_pengajuan' => 500000,
        ]);
        DB::table('pengajuan_anggaran_diambil')->insert([
            'id_pengajuan_pencairan_anggaran' => 85,
            'jumlah_anggaran_yang_diambil' => 500000,
        ]);
        DB::table('pengajuan_anggaran_tambahans')->insert([
            'id' => 2,
            'id_tanggal_pelaksanaan_kegiatan' => 324,
            'id_tgl_frekuensi' => 43852,
            'keterangan_kebutuhan' => 'PlayDate tambahan tanggal 14 November 2026',
            'tanggal_dibutuhkan' => '2026-10-26',
            'jenis_pencairan_anggaran' => 'Transfer Langsung',
            'total_nominal' => 500000,
            'status_approval' => 3,
            'id_pengajuan_pencairan_anggaran' => 307,
        ]);
        DB::table('realisasi_anggarans')->insert([
            ['id' => 230, 'id_item_anggaran' => 74, 'id_tgl_frekuensi' => 43852, 'id_pencairan_anggaran' => null, 'id_anggaran_program_kerja' => null, 'harga_satuan' => 497677, 'total' => 497677],
            ['id' => 589, 'id_item_anggaran' => 74, 'id_tgl_frekuensi' => 43852, 'id_pencairan_anggaran' => 307, 'id_anggaran_program_kerja' => 9261, 'harga_satuan' => 500000, 'total' => 500000],
        ]);
        DB::table('cash_ins')->insert([
            'id' => 20,
            'id_tanggal_frekuensi_pelaksanaan_project' => 43852,
            'id_pengajuan_pencairan_anggaran' => null,
            'jumlah_yang_dikembalikan' => 2323,
            'sumber_pengembalian' => 'lpj',
        ]);

        // Event 692: Trial Class SD (Harian)
        DB::table('tanggal_pelaksanaan_kegiatan')->insert([
            'id' => 692,
            'id_program_kerja' => 265,
            'id_employee' => 138,
            'nama_kegiatan' => 'Trial Class SD',
            'tanggal_mulai_kegiatan' => '2026-08-08',
            'tanggal_selesai_kegiatan' => '2026-08-08',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'frekuensi' => StatusFrekuensi::Harian->value,
            'pelaksanaan_termasuk_hari_weekend' => 1,
            'is_active' => 1,
        ]);
        DB::table('approval_proposal')->insert([
            'id_program_kerja' => 265,
            'id_tanggal_pelaksanaan_kegiatan' => 692,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
            'stamp_waktu_approved' => '2026-08-04 07:29:42',
        ]);
        DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert([
            'id' => 43854,
            'id_tanggal_pelaksanaan_kegiatan' => 692,
            'tanggal_mulai' => '2026-08-08',
            'tanggal_selesai' => '2026-08-08',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'id_employee' => 138,
            'status_perencanaan' => StatusPerencanaan::APPROVED->value,
            'status_persiapan' => 1,
            'pelaksanaan_submitted_at' => '2026-09-02 10:11:29',
            'lpj_submitted_at' => '2026-09-02 10:45:24',
            'is_active' => 1,
        ]);
        DB::table('approval_lpj')->insert([
            'id' => 22,
            'id_tgl_frekuensi' => 43854,
            'status_lpj' => 1,
            'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR->value,
        ]);
        DB::table('sasaran_peserta_program_kerja')->insert([
            'id_tgl_event' => 692,
            'id_jenjang' => 62,
            'jumlah_peserta' => 20,
        ]);
        DB::table('kegiatan_output_kuncis')->insert(['id_tgl_event' => 692]);
        DB::table('anggaran_program_kerja')->insert([
            'id' => 9262,
            'id_program_kerja' => 265,
            'id_tanggal_pelaksanaan_kegiatan' => 692,
            'id_item_anggaran' => 74,
            'harga_satuan' => 500000,
            'total_budget_line' => 500000,
            'input_phase' => 'Preparation',
        ]);
        DB::table('pengajuan_pencairan_anggarans')->insert([
            ['id' => 87, 'id_tgl_frekuensi' => 43854, 'id_tanggal_pelaksanaan_kegiatan' => 692, 'jenis_pencairan_anggaran' => 'Cash', 'total_pencairan' => 500000, 'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value],
            ['id' => 308, 'id_tgl_frekuensi' => 43854, 'id_tanggal_pelaksanaan_kegiatan' => 692, 'jenis_pencairan_anggaran' => 'Transfer Langsung', 'total_pencairan' => 500000, 'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value],
        ]);
        DB::table('rincian_item_pencairan_anggarans')->insert([
            'id' => 671,
            'id_pencairan_anggaran' => 308,
            'id_anggaran' => 9262,
            'keterangan' => 'Perlengkapan Trial Class tambahan tanggal 14 November 2026',
            'jumlah_pengajuan' => 500000,
        ]);
        DB::table('pengajuan_anggaran_diambil')->insert([
            'id_pengajuan_pencairan_anggaran' => 87,
            'jumlah_anggaran_yang_diambil' => 500000,
        ]);
        DB::table('pengajuan_anggaran_tambahans')->insert([
            'id' => 1,
            'id_tanggal_pelaksanaan_kegiatan' => 692,
            'id_tgl_frekuensi' => 43854,
            'keterangan_kebutuhan' => 'Trial Class tambahan tanggal 14 November 2026',
            'tanggal_dibutuhkan' => '2026-10-26',
            'jenis_pencairan_anggaran' => 'Transfer Langsung',
            'total_nominal' => 500000,
            'status_approval' => 3,
            'id_pengajuan_pencairan_anggaran' => 308,
        ]);
        DB::table('realisasi_anggarans')->insert([
            ['id' => 229, 'id_item_anggaran' => 74, 'id_tgl_frekuensi' => 43854, 'id_pencairan_anggaran' => null, 'id_anggaran_program_kerja' => null, 'harga_satuan' => 490404, 'total' => 490404],
            ['id' => 590, 'id_item_anggaran' => 74, 'id_tgl_frekuensi' => 43854, 'id_pencairan_anggaran' => 308, 'id_anggaran_program_kerja' => 9262, 'harga_satuan' => 500000, 'total' => 500000],
        ]);
        DB::table('cash_ins')->insert([
            'id' => 18,
            'id_tanggal_frekuensi_pelaksanaan_project' => 43854,
            'id_pengajuan_pencairan_anggaran' => null,
            'jumlah_yang_dikembalikan' => 9596,
            'sumber_pengembalian' => 'lpj',
        ]);

        foreach ([324, 692] as $eventId) {
            DB::table('linimasa_program_kerjas')->insert([
                [
                    'id_tanggal_pelaksanaan_kegiatan' => $eventId,
                    'id_employee' => 138,
                    'kegiatan' => 'Melengkapi data event (lokasi, output kunci, dll)',
                    'id_aktivitas_kunci' => null,
                    'input_phase' => 'Planning',
                    'status' => 1,
                    'aktual_selesai' => '2026-08-03',
                    'slug' => "{$eventId}/edit",
                ],
                [
                    'id_tanggal_pelaksanaan_kegiatan' => $eventId,
                    'id_employee' => 138,
                    'kegiatan' => 'Mempersiapkan kebutuhan dan konten Open School',
                    'id_aktivitas_kunci' => 1511,
                    'input_phase' => 'Preparation',
                    'status' => $eventId === 692 ? 1 : 0,
                    'aktual_selesai' => $eventId === 692 ? '2026-08-03' : null,
                    'slug' => null,
                ],
            ]);
        }

        $this->admin = User::withoutEvents(fn () => User::create([
            'name' => 'Admin Eksekutor',
            'email' => 'admin-reconcile@example.test',
            'password' => bcrypt('test'),
        ]));
        $this->admin->assignRole('SUPER_ADMIN');
    });
});

test('dry run leaves business records untouched and rejects invalid flags', function () {
    $beforeFreqs = DB::table('tanggal_frekuensi_pelaksanaan_projects')->orderBy('id')->get()->toJson();
    $beforeEvents = DB::table('tanggal_pelaksanaan_kegiatan')->orderBy('id')->get()->toJson();

    $code = Artisan::call('event:reconcile-playdate-trial-class', ['--dry-run' => true]);
    expect($code)->toBe(0, Artisan::output());

    expect(DB::table('tanggal_frekuensi_pelaksanaan_projects')->orderBy('id')->get()->toJson())->toBe($beforeFreqs);
    expect(DB::table('tanggal_pelaksanaan_kegiatan')->orderBy('id')->get()->toJson())->toBe($beforeEvents);
    expect(Activity::where('log_name', 'data_reconciliation')->count())->toBe(0);

    expect(Artisan::call('event:reconcile-playdate-trial-class'))->toBe(1);
    expect(Artisan::call('event:reconcile-playdate-trial-class', ['--dry-run' => true, '--apply' => true]))->toBe(1);
    expect(Artisan::call('event:reconcile-playdate-trial-class', ['--dry-run' => true, '--database' => 'wrong_db', '--plan' => 'p.json']))->toBe(1);
});

test('apply adds frequencies converts 692 to monthly relinks 14 nov budget and preserves august lpj integrity', function () {
    expect(Artisan::call('event:reconcile-playdate-trial-class', ['--dry-run' => true]))->toBe(0, Artisan::output());
    expect(Artisan::call('event:reconcile-playdate-trial-class', ['--apply' => true]))->toBe(0, Artisan::output());

    // 1. Both events are now Bulanan (3) with range 2026-08-08 .. 2027-04-10
    $event324 = TanggalPelaksanaanKegiatan::withoutGlobalScopes()->findOrFail(324);
    $event692 = TanggalPelaksanaanKegiatan::withoutGlobalScopes()->findOrFail(692);

    expect($event324->frekuensi)->toBe(StatusFrekuensi::Bulanan);
    expect($event324->tanggal_selesai_kegiatan)->toBe('2027-04-10');
    expect($event692->frekuensi)->toBe(StatusFrekuensi::Bulanan);
    expect($event692->tanggal_selesai_kegiatan)->toBe('2027-04-10');

    // 2. Each event has 4 frequencies: Aug 8, Nov 14, Feb 20, Apr 10
    foreach ([$event324, $event692] as $event) {
        $freqs = $event->tanggalFrekuensiPelaksanaanProject()->orderBy('tanggal_mulai')->get();
        expect($freqs->pluck('tanggal_mulai')->all())->toBe([
            '2026-08-08',
            '2026-11-14',
            '2027-02-20',
            '2027-04-10',
        ]);

        $nov = $freqs->firstWhere('tanggal_mulai', '2026-11-14');
        $feb = $freqs->firstWhere('tanggal_mulai', '2027-02-20');
        $apr = $freqs->firstWhere('tanggal_mulai', '2027-04-10');

        expect($nov->status_perencanaan)->toBe(StatusPerencanaan::APPROVED);
        expect($nov->lpj_submitted_at)->toBeNull();
        expect($nov->pelaksanaan_submitted_at)->toBeNull();
        expect($nov->isLpjSubmittedOrApproved())->toBeFalse();
        expect(PencairanLpjLockService::isFrequencyIdLocked($nov->id, $event->id))->toBeFalse();

        // Nov 14 has seeded Preparation & Pelaksanaan tasks (Update Output Kunci ready to fill)
        $prepTask = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $nov->id)
            ->where('kegiatan', 'Mempersiapkan kebutuhan dan konten Open School')
            ->sole();
        expect($prepTask->status)->toBe(0);
        expect($prepTask->aktual_selesai)->toBeNull();

        $outputTask = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $nov->id)
            ->where('kegiatan', 'Update Output Kunci')
            ->sole();
        expect($outputTask->status)->toBe(0);

        // Feb & Apr start as recurring draft and eligible for recurring planning
        expect($feb->status_perencanaan)->toBeNull();
        expect($apr->status_perencanaan)->toBeNull();
        expect($feb->isRecurringPerencanaanEligible())->toBeTrue();
        expect($apr->isRecurringPerencanaanEligible())->toBeTrue();

        // Target peserta copied to all 3 new frequencies
        expect(SasaranPesertaEventFrekuensi::where('id_tgl_event_frekuensi', $nov->id)->count())->toBe(1);
        expect(SasaranPesertaEventFrekuensi::where('id_tgl_event_frekuensi', $feb->id)->count())->toBe(1);
        expect(SasaranPesertaEventFrekuensi::where('id_tgl_event_frekuensi', $apr->id)->count())->toBe(1);

        expect(\Illuminate\Support\Carbon::executeWithLocale('id', fn () => DisplayJadwalPelaksanaan::fetch($event->fresh('tanggalFrekuensiPelaksanaanProject'))))
            ->toBe(['08 Agt 2026', '14 Nov 2026', '20 Feb 2027', '10 Apr 2027']);
    }

    // 3. Additional budget, disbursement, and auto-synced realization relinked to Nov 14
    $nov324 = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', 324)->where('tanggal_mulai', '2026-11-14')->sole();
    $nov692 = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', 692)->where('tanggal_mulai', '2026-11-14')->sole();

    expect((int) PengajuanAnggaranTambahan::findOrFail(2)->id_tgl_frekuensi)->toBe($nov324->id);
    expect((int) PengajuanPencairanAnggaran::findOrFail(307)->id_tgl_frekuensi)->toBe($nov324->id);
    expect((int) RealisasiAnggaran::findOrFail(589)->id_tgl_frekuensi)->toBe($nov324->id);

    expect((int) PengajuanAnggaranTambahan::findOrFail(1)->id_tgl_frekuensi)->toBe($nov692->id);
    expect((int) PengajuanPencairanAnggaran::findOrFail(308)->id_tgl_frekuensi)->toBe($nov692->id);
    expect((int) RealisasiAnggaran::findOrFail(590)->id_tgl_frekuensi)->toBe($nov692->id);

    // 4. August LPJ (43852 & 43854) and Nov 14 budget math stay balanced at Rp 500.000
    $aug324 = TanggalFrekuensiPelaksanaanProject::findOrFail(43852);
    $aug692 = TanggalFrekuensiPelaksanaanProject::findOrFail(43854);

    expect(LpjBudgetHelper::calculateTotalAnggaran($aug324))->toBe(500000.0);
    expect(LpjBudgetHelper::calculateSisaBudgetLPJ($aug324))->toBe(0.0);
    expect(LpjBudgetHelper::calculateDefisitLPJ($aug324))->toBe(0.0);
    expect($aug324->isLpjSubmittedOrApproved())->toBeTrue();

    expect(LpjBudgetHelper::calculateTotalAnggaran($aug692))->toBe(500000.0);
    expect(LpjBudgetHelper::calculateSisaBudgetLPJ($aug692))->toBe(0.0);
    expect(LpjBudgetHelper::calculateDefisitLPJ($aug692))->toBe(0.0);
    expect($aug692->isLpjSubmittedOrApproved())->toBeTrue();

    expect(LpjBudgetHelper::calculateTotalAnggaran($nov324))->toBe(500000.0);
    expect(LpjBudgetHelper::calculateSisaBudgetLPJ($nov324))->toBe(0.0);
    expect(LpjBudgetHelper::calculateTotalAnggaran($nov692))->toBe(500000.0);
    expect(LpjBudgetHelper::calculateSisaBudgetLPJ($nov692))->toBe(0.0);

    // 5. Idempotency: second apply does not create duplicate frequencies or journals
    expect(Artisan::call('event:reconcile-playdate-trial-class', ['--apply' => true]))->toBe(0, Artisan::output());
    expect(TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', 324)->count())->toBe(4);
    expect(TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', 692)->count())->toBe(4);
    expect(Activity::where('log_name', 'data_reconciliation')->count())->toBe(1);
});

test('apply rolls back cleanly when audit logging is disabled', function () {
    expect(Artisan::call('event:reconcile-playdate-trial-class', ['--dry-run' => true]))->toBe(0, Artisan::output());
    config(['activitylog.enabled' => false]);

    expect(Artisan::call('event:reconcile-playdate-trial-class', ['--apply' => true]))->toBe(1);
    expect(TanggalPelaksanaanKegiatan::withoutGlobalScopes()->findOrFail(692)->frekuensi)->toBe(StatusFrekuensi::Harian);
    expect(TanggalFrekuensiPelaksanaanProject::count())->toBe(2);
});
