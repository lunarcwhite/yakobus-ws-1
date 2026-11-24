<?php

use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TahunPelajaran;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\PengajuanAnggaranDiterima;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\GroupCek;
use App\Models\BuktiPenerimaan;
use App\Models\CashIn;
use App\Models\KalenderAkademik;
use App\Models\PengajuanHonor;
use App\Models\User;
use App\Models\Employee;
use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Enums\JenisPengembalian;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->boolean('status_approved')->default(0);
    });
    // Setup SQLite In-Memory schema for models
    if (!Schema::hasTable('activity_log')) {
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

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
            $table->unique(['id_user', 'id_organization']);
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee_organization')) {
        Schema::create('employee_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });
    }

    if (!Schema::hasTable('peran')) {
        Schema::create('peran', function (Blueprint $table) {
            $table->id();
            $table->string('peran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->unsignedBigInteger('id_program_organization')->nullable();
            $table->unsignedBigInteger('id_kategori_outcome')->nullable();
            $table->unsignedBigInteger('id_tujuan_strategis')->nullable();
            $table->unsignedBigInteger('id_kategori_program_kerja')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->string('status')->nullable();
            $table->integer('status_approval')->default(StatusApproval::DIAPPROVE_PLH->value);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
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

    if (!Schema::hasTable('indikator_outcome')) {
        Schema::create('indikator_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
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

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_event')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->integer('status_persiapan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kalender_akademik')) {
        Schema::create('kalender_akademik', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('title')->nullable();
            $table->json('kategori_aktif')->nullable();
            $table->boolean('show_conflicts')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kalender_akademik_program_kerja')) {
        Schema::create('kalender_akademik_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kalender_akademik');
            $table->unsignedBigInteger('id_program_kerja');
            $table->string('custom_name')->nullable();
            $table->json('hidden_events')->nullable();
            $table->json('custom_child_names')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pj_holidays')) {
        Schema::create('pj_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date')->nullable();
            $table->string('description')->nullable();
            $table->string('holiday_type')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pj_foundation_days')) {
        Schema::create('pj_foundation_days', function (Blueprint $table) {
            $table->id();
            $table->date('foundation_date')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pj_categories')) {
        Schema::create('pj_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pj_activities')) {
        Schema::create('pj_activities', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->string('unit')->nullable();
            $table->string('kegiatan')->nullable();
            $table->integer('bulan')->nullable();
            $table->string('tanggal')->nullable();
            $table->decimal('fee', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->integer('status_approval')->default(StatusApprovalProposal::DIAPPROVE_FINANCE->value);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_group_cek')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->text('keterangan_kebutuhan_anggaran')->nullable();
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->integer('status_approval')->default(1);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_anggaran_diterima')) {
        Schema::create('pengajuan_anggaran_diterima', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->date('tanggal_cek')->nullable();
            $table->string('no_cek')->nullable();
            $table->string('no_kwitansi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_anggaran_diambil')) {
        Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->date('tanggal_diambil')->nullable();
            $table->string('nama_yang_mengambil')->nullable();
            $table->string('no_kwitansi')->nullable();
            $table->decimal('jumlah_anggaran_yang_diambil', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('group_ceks')) {
        Schema::create('group_ceks', function (Blueprint $table) {
            $table->id();
            $table->string('no_cek')->nullable();
            $table->date('tanggal')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bukti_penerimaans')) {
        Schema::create('bukti_penerimaans', function (Blueprint $table) {
            $table->id();
            $table->string('no_bukti')->nullable();
            $table->date('tanggal')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('cash_ins')) {
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_bukti_penerimaan')->nullable();
            $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
            $table->integer('jenis_pengembalian')->default(JenisPengembalian::CASH->value);
            $table->date('tanggal_pengembalian')->nullable();
            $table->string('no_lpj')->nullable();
            $table->string('sumber_pengembalian')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_darci')->nullable();
            $table->unsignedBigInteger('id_peran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('darci')) {
        Schema::create('darci', function (Blueprint $table) {
            $table->id();
            $table->string('nama_darci')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_program_kerja')) {
        Schema::create('aktor_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('peran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->decimal('nominal', 15, 2)->default(0);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta')) {
        Schema::create('sasaran_peserta', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->unsignedBigInteger('id_satuan_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('jenjang')) {
        Schema::create('jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang')->nullable();
            $table->string('nama_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_peserta')) {
        Schema::create('satuan_peserta', function (Blueprint $table) {
            $table->id();
            $table->string('nama_satuan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('daftar_materis')) {
        Schema::create('daftar_materis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('daftar_materi')) {
        Schema::create('daftar_materi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('panitia_program_kerjas')) {
        Schema::create('panitia_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('panitia_events')) {
        Schema::create('panitia_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('panitia_event')) {
        Schema::create('panitia_event', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_panitia_program_kerjas')) {
        Schema::create('aktor_panitia_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_event')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_panitia_program_kerja')) {
        Schema::create('aktor_panitia_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_event')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja_investasi')) {
        Schema::create('program_kerja_investasi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kepala_unit')) {
        Schema::create('kepala_unit', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('program_kerja_investasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->nullable();
            $table->string('nama_sumber_dana')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_program_kerjas')) {
        Schema::create('kategori_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_program_kerja')) {
        Schema::create('kategori_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_organization')) {
        Schema::create('program_organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_outcome')) {
        Schema::create('kategori_outcome', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_outcomes')) {
        Schema::create('kategori_outcomes', function (Blueprint $table) {
            $table->id();
            $table->string('kategori_outcome')->nullable();
            $table->unsignedBigInteger('id_statis')->nullable();
            $table->string('id_pj_categories')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tujuan_strategis')) {
        Schema::create('tujuan_strategis', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tujuan_strategis')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('item_anggaran')) {
        Schema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kategori_item_anggaran')->nullable();
            $table->string('nama_item_anggaran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_item_anggaran')) {
        Schema::create('kategori_item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori_item_anggaran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_kuantitas')) {
        Schema::create('satuan_kuantitas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_satuan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_frekuensi')) {
        Schema::create('satuan_frekuensi', function (Blueprint $table) {
            $table->id();
            $table->string('nama_satuan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_volume')) {
        Schema::create('satuan_volume', function (Blueprint $table) {
            $table->id();
            $table->string('nama_satuan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kebutuhan_event_persiapan')) {
        Schema::create('kebutuhan_event_persiapan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_kebutuhan_event_persiapan')) {
        Schema::create('rincian_kebutuhan_event_persiapan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kebutuhan_event_persiapan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rundown_persiapan')) {
        Schema::create('rundown_persiapan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rundown_event_persiapan')) {
        Schema::create('rundown_event_persiapan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_rundown_persiapan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('daftar_materi_persiapan')) {
        Schema::create('daftar_materi_persiapan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_rundown_event_persiapan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_kunci_frekuensi_kegiatans')) {
        Schema::create('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tujuan_event_frekuensis')) {
        Schema::create('tujuan_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->string('target')->nullable();
            $table->string('tujuan_event')->nullable();
            $table->string('aktual')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_event_frekuensis')) {
        Schema::create('sasaran_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->integer('jumlah_peserta')->nullable();
            $table->integer('realisasi_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_pesertas')) {
        Schema::create('rincian_pesertas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_panitia')) {
        Schema::create('aktor_panitia', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('nota_realisasi_anggarans')) {
        Schema::create('nota_realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_realisasi_anggaran')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kegiatan_output_kunci')) {
        Schema::create('kegiatan_output_kunci', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kegiatan_output_kuncis')) {
        Schema::create('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tujuan_event')) {
        Schema::create('tujuan_event', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tujuan_events')) {
        Schema::create('tujuan_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('target')->nullable();
            $table->string('tujuan_event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_program_kerja')) {
        Schema::create('linimasa_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_event_frekuensis')) {
        Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('kegiatan')->nullable();
            $table->string('input_phase')->nullable();
            $table->integer('status')->default(0);
            $table->string('aktual_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('karakter_spiritual_event')) {
        Schema::create('karakter_spiritual_event', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('daftar_sdm_non_panitia')) {
        Schema::create('daftar_sdm_non_panitia', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kebutuhan_event')) {
        Schema::create('kebutuhan_event', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rundown_tanggal')) {
        Schema::create('rundown_tanggal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->timestamps();
        });
    }


    if (!Schema::hasTable('output_kunci_frekuensi_kegiatan')) {
        Schema::create('output_kunci_frekuensi_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('output_kunci')->nullable();
            $table->string('aktual')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rundown_tanggal_frekuensi_persiapans')) {
        Schema::create('rundown_tanggal_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rundown_event_frekuensi_persiapans')) {
        Schema::create('rundown_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_rundown_persiapan')->nullable();
            $table->unsignedBigInteger('id_daftar_materi_persiapan')->nullable();
            $table->string('aktual_mulai')->nullable();
            $table->string('aktual_selesai')->nullable();
            $table->boolean('materi_tersampaikan')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('daftar_materi_event_frekuensi_persiapans')) {
        Schema::create('daftar_materi_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_peserta_event_frekuensis')) {
        Schema::create('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('kehadiran')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('panitia_event_frekuensi_persiapans')) {
        Schema::create('panitia_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('aktor_panitia_frekuensi_persiapans')) {
        Schema::create('aktor_panitia_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_frekuensi_persiapan')->nullable();
            $table->integer('kehadiran')->default(0);
            $table->timestamps();
        });
    }

    // Ensure roles exist
    Role::findOrCreate('SUPER_ADMIN');
    Role::findOrCreate('PLH');
    Role::findOrCreate('KEUANGAN');
    Role::findOrCreate('KEPALA_UNIT');
    Role::findOrCreate('UNIT');
    Role::findOrCreate('PIC');
});

describe('event budget PDF phase parity', function () {
    beforeEach(function () {
        Schema::table('sumber_danas', fn (Blueprint $table) => $table->renameColumn('nama_sumber_dana', 'sumber_dana'));
        Schema::table('item_anggaran', fn (Blueprint $table) => $table->renameColumn('id_kategori_item_anggaran', 'kategori_item_anggaran_id'));
        foreach (['satuan_kuantitas', 'satuan_frekuensi', 'satuan_volume'] as $unitTable) {
            Schema::table($unitTable, fn (Blueprint $table) => $table->renameColumn('nama_satuan', $unitTable));
        }
        Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        });
        foreach ([
            '2026_04_12_190334_create_karakter_spiritual_events_table.php',
            '2025_11_26_155715_create_daftar_s_d_m_bukan_panitias_table.php',
            '2026_04_01_203652_add_field_tanggal_pelaksanaan_kegiatan.php',
            '2026_04_17_133145_create_kebutuhan_events_table.php',
            '2026_04_23_132110_create_rundown_tanggals_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        // Minimal additional columns from the budget migrations (2025-11 through
        // 2026-04); SQLite verifies selection/rendering, not MySQL DDL behavior.
        foreach (['anggaran_program_kerja', 'update_anggaran_program_kerja'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                $blueprint->integer('q1_kuantitas')->nullable();
                $blueprint->integer('q2_frekuensi')->nullable();
                $blueprint->integer('q3_volume')->nullable();
                $blueprint->float('harga_satuan')->nullable();
                $blueprint->text('keterangan')->nullable();
                $blueprint->string('input_phase')->nullable()->default('Desain');
                if ($table === 'update_anggaran_program_kerja') {
                    $blueprint->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
                    $blueprint->unsignedBigInteger('id_item_anggaran')->nullable();
                    $blueprint->unsignedBigInteger('id_satuan_kuantitas')->nullable();
                    $blueprint->unsignedBigInteger('id_satuan_frekuensi')->nullable();
                    $blueprint->unsignedBigInteger('id_satuan_volume')->nullable();
                }
            });
        }
        $this->budgetUser = User::create(['name' => 'PDF Auditor', 'email' => 'pdf-auditor@test.com', 'password' => bcrypt('secret')]);
        $this->budgetUser->assignRole('SUPER_ADMIN');
        $org = Organization::create(['nama_organization' => 'SMA']);
        $this->budgetProject = ProgramKerja::create(['id_organization' => $org->id, 'nama_program_kerja' => 'Project Live-in']);
        $this->budgetEvent = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $this->budgetProject->id, 'nama_kegiatan' => 'Live-in']);
        $this->budgetLine = [
            'id_program_kerja' => $this->budgetProject->id,
            'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1,
            'harga_satuan' => 180638000, 'total_budget_line' => 180638000,
            'keterangan' => 'Design utama',
        ];
        $this->budgetParams = ['projectId' => $this->budgetProject->id, 'eventId' => $this->budgetEvent->id, 'phase' => 'design'];
        $this->actingAs($this->budgetUser);
        \Illuminate\Support\Facades\View::composer('perencanaan-project.submit-budget', function ($view) {
            $this->printedBudgetData = $view->getData();
        });
    });

    it('prints all Design snapshots and excludes Planning additions with complete snapshot metadata', function () {
        $db = \Illuminate\Support\Facades\DB::class;
        $activeId = $db::table('anggaran_program_kerja')->insertGetId([...$this->budgetLine,
            'id_tanggal_pelaksanaan_kegiatan' => $this->budgetEvent->id, 'keterangan' => 'Rincian berubah', 'total_budget_line' => 99]);
        $itemId = $db::table('item_anggaran')->insertGetId(['nama_item_anggaran' => 'Item Design']);
        $unitId = $db::table('satuan_kuantitas')->insertGetId(['satuan_kuantitas' => 'paket Design']);
        $sourceId = $db::table('sumber_danas')->insertGetId(['sumber_dana' => 'Dana Design']);
        $db::table('update_anggaran_program_kerja')->insert([...$this->budgetLine,
            'id_tgl_event' => $this->budgetEvent->id, 'id_anggaran_program_kerja' => $activeId,
            'id_item_anggaran' => $itemId, 'id_satuan_kuantitas' => $unitId, 'id_sumber_dana' => $sourceId]);
        $db::table('update_anggaran_program_kerja')->insert([...$this->budgetLine,
            'id_tgl_event' => $this->budgetEvent->id, 'id_anggaran_program_kerja' => null,
            'keterangan' => 'P3K snapshot tanpa pasangan', 'harga_satuan' => 461500, 'total_budget_line' => 461500]);
        $db::table('anggaran_program_kerja')->insert([...$this->budgetLine,
            'id_tanggal_pelaksanaan_kegiatan' => $this->budgetEvent->id, 'input_phase' => 'Planning',
            'keterangan' => 'Tambahan Planning', 'total_budget_line' => 10455000]);
        // A snapshot belonging to another event must never leak into this PDF.
        $other = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $this->budgetProject->id, 'nama_kegiatan' => 'Lain']);
        $db::table('update_anggaran_program_kerja')->insert([...$this->budgetLine, 'id_tgl_event' => $other->id]);

        $response = $this->get(route('submit.perencanaan.budget', $this->budgetParams))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        expect($response->getContent())->toStartWith('%PDF');
        $data = $this->printedBudgetData;
        expect($data['anggarans'])->toHaveCount(2)
            ->and((float) $data['anggarans']->sum('total_budget_line'))->toBe(181099500.0);
        $html = view('perencanaan-project.submit-budget', $data)->render();
        expect($html)->toContain('181.099.500', 'Item Design', 'paket Design', 'Dana Design', 'P3K snapshot tanpa pasangan')
            ->not->toContain('Tambahan Planning', 'Rincian berubah');
        $schema = \App\Utils\Event\EventBudgetDetailsHelper::getDesignBudgetDetailsSchema($this->budgetEvent);
        expect((string) $schema[0]->getContent())->toContain('181.099.500', 'P3K snapshot tanpa pasangan')
            ->not->toContain('Tambahan Planning');
        expect((float) $db::table('anggaran_program_kerja')->where('id', $activeId)->value('total_budget_line'))->toBe(99.0);
        $this->get(route('submit.perencanaan.budget', [...$this->budgetParams, 'phase' => 'planning']))->assertOk();
        expect((float) $this->printedBudgetData['anggarans']->sum('total_budget_line'))->toBe(10455099.0);
    });

    it('matches the modal before snapshots exist and preserves current phase printing', function (string $phase, float $expected) {
        foreach (['Desain' => 100, 'Planning' => 200, 'legacy' => 300] as $input => $amount) {
            \Illuminate\Support\Facades\DB::table('anggaran_program_kerja')->insert([...$this->budgetLine,
                'id_tanggal_pelaksanaan_kegiatan' => $this->budgetEvent->id,
                'input_phase' => $input === 'legacy' ? null : $input,
                'harga_satuan' => $amount, 'total_budget_line' => $amount]);
        }
        $this->get(route('submit.perencanaan.budget', [...$this->budgetParams, 'phase' => $phase]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        expect((float) $this->printedBudgetData['anggarans']->sum('total_budget_line'))->toBe($expected);
        if ($phase === 'design') {
            $schema = \App\Utils\Event\EventBudgetDetailsHelper::getDesignBudgetDetailsSchema($this->budgetEvent);
            expect((string) $schema[0]->getContent())->toContain('Rp 400');
        }
    })->with([['design', 400.0], ['planning', 600.0]]);

    it('rejects foreign unit and mismatched project event requests before rendering', function () {
        $this->budgetUser->syncRoles(['KEPALA_UNIT']);
        session(['active_role' => 'KEPALA_UNIT']);
        $this->get(route('submit.perencanaan.budget', $this->budgetParams))->assertNotFound();
        $this->budgetUser->syncRoles(['SUPER_ADMIN']);
        session(['active_role' => 'SUPER_ADMIN']);
        $other = ProgramKerja::create(['id_organization' => $this->budgetProject->id_organization, 'nama_program_kerja' => 'Other']);
        $this->get(route('submit.perencanaan.budget', [...$this->budgetParams, 'projectId' => $other->id]))->assertNotFound();
        expect(isset($this->printedBudgetData))->toBeFalse();
    });

    it('renders proposal status in header box only when not approved by finance and includes small print timestamp', function () {
        $db = \Illuminate\Support\Facades\DB::connection();

        // 1. Unapproved proposal (e.g. DIAJUKAN_KE_FINANCE)
        $proposalId = $db->table('approval_proposal')->insertGetId([
            'id_program_kerja' => $this->budgetProject->id,
            'id_tanggal_pelaksanaan_kegiatan' => $this->budgetEvent->id,
            'status_approved' => \App\Enums\StatusApprovalProposal::DIAJUKAN_KE_FINANCE->value,
        ]);
        $this->budgetEvent->unsetRelation('approvalProposal');

        $this->get(route('submit.perencanaan.budget', $this->budgetParams))->assertOk();
        $htmlUnapproved = view('perencanaan-project.submit-budget', $this->printedBudgetData)->render();

        expect($htmlUnapproved)->toContain('PROPOSAL EVENT (Submitted to Finance)')
            ->and($htmlUnapproved)->toContain('print-timestamp')
            ->and($htmlUnapproved)->toContain('Dicetak: ' . now()->format('d/m/Y'));

        // 2. Approved by Finance (DIAPPROVE_FINANCE) -> status in parentheses should disappear
        $db->table('approval_proposal')->where('id', $proposalId)->update([
            'status_approved' => \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        ]);
        $this->budgetEvent->unsetRelation('approvalProposal');

        $this->get(route('submit.perencanaan.budget', $this->budgetParams))->assertOk();
        $htmlApproved = view('perencanaan-project.submit-budget', $this->printedBudgetData)->render();

        expect($htmlApproved)->toContain('PROPOSAL EVENT')
            ->and($htmlApproved)->not->toContain('PROPOSAL EVENT (')
            ->and($htmlApproved)->toContain('print-timestamp')
            ->and($htmlApproved)->toContain('Dicetak: ' . now()->format('d/m/Y'));
    });
});

it('unauthenticated guest is redirected to login when accessing cetak and export endpoints', function () {
    $this->get('/cetak-anggaran/1')->assertRedirect(route('login'));
    $this->get('/cetak-kwitansi/1')->assertRedirect(route('login'));
    $this->get('/cetak-pengambilan-dana/1')->assertRedirect(route('login'));
    $this->get('/cetak-kebutuhan/1')->assertRedirect(route('login'));
    $this->get('/cetak-rundown/1')->assertRedirect(route('login'));
    $this->get('/cetak-peserta/1')->assertRedirect(route('login'));
    $this->get('/cetak-panitia/1')->assertRedirect(route('login'));
    $this->get('/cetak-sdm/1')->assertRedirect(route('login'));
    $this->get('/cetak-lpj/1')->assertRedirect(route('login'));
    $this->get('/cetak-project-report/1')->assertRedirect(route('login'));
    $this->get('/export-project-report-csv/1')->assertRedirect(route('login'));
    $this->get('/export-project-report-all-csv')->assertRedirect(route('login'));
    $this->get('/cetak-group-cek/1')->assertRedirect(route('login'));
    $this->get('/cetak-transfer-pengajuan/1')->assertRedirect(route('login'));
    $this->get('/cetak-bukti-penerimaan/1')->assertRedirect(route('login'));
    $this->get('/cetak-cash-in/1')->assertRedirect(route('login'));
    $this->get('/cetak-bukti-pengeluaran/1')->assertRedirect(route('login'));
    $this->get('/cetak-defisit/1')->assertRedirect(route('login'));
    $this->get('/program-kerja/cetak-rekap')->assertRedirect(route('login'));

    $this->get('/honor/cetak-rekap')->assertRedirect(route('login'));
    $this->get('/export/sebaran-fase-event')->assertRedirect(route('login'));
    $this->get('/export/program-kerja-all')->assertRedirect(route('login'));
    $this->get('/submit/perencanaan')->assertRedirect(route('login'));
    $this->get('/kalender-akademik/1/preview')->assertRedirect(route('login'));
});

it('prevents IDOR single record access across different units for non-super-admin', function () {
    $orgA = Organization::create(['nama_organization' => 'SD', 'nama_organization_full' => 'SD Santo Yakobus']);
    $orgB = Organization::create(['nama_organization' => 'SMP', 'nama_organization_full' => 'SMP Santo Yakobus']);
    $tahun = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);

    $userA = User::create([
        'name' => 'Kepala Unit SD',
        'email' => 'ku_sd@test.com',
        'password' => bcrypt('secret'),
    ]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    // Create ProgramKerja & Event for Unit B (SMP)
    $prokerB = ProgramKerja::create([
        'id_organization' => $orgB->id,
        'id_tahun_pelajaran' => $tahun->id,
        'nama_program_kerja' => 'Proker SMP Rahasia',
        'kode_program_kerja' => 'SMP-001',
    ]);

    $kegiatanB = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerB->id,
        'nama_kegiatan' => 'Kegiatan SMP',
    ]);

    $freqB = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatanB->id,
        'nama_event' => 'Event SMP',
    ]);

    $kalenderB = KalenderAkademik::create([
        'id_organization' => $orgB->id,
        'id_tahun_pelajaran' => $tahun->id,
        'title' => 'Kalender SMP',
    ]);

    // 1. User A cannot access Unit B's Cetak Anggaran
    $response = $this->actingAs($userA)->get("/cetak-anggaran/{$prokerB->id}");
    expect($response->status())->toBe(403);

    // 2. User A cannot access Unit B's Cetak Project Report
    $response = $this->actingAs($userA)->get("/cetak-project-report/{$prokerB->id}");
    expect(in_array($response->status(), [403, 404]))->toBeTrue();

    // 2b. User A cannot access Unit B's Export Project Report CSV
    $response = $this->actingAs($userA)->get("/export-project-report-csv/{$prokerB->id}");
    expect(in_array($response->status(), [403, 404]))->toBeTrue();

    // 3. User A cannot access Unit B's Cetak Kebutuhan
    $response = $this->actingAs($userA)->get("/cetak-kebutuhan/{$freqB->id}");
    expect($response->status())->toBe(404);

    // 4. User A cannot access Unit B's Cetak Rundown
    $response = $this->actingAs($userA)->get("/cetak-rundown/{$freqB->id}");
    expect($response->status())->toBe(404);

    // 5. User A cannot access Unit B's Cetak Peserta
    $response = $this->actingAs($userA)->get("/cetak-peserta/{$freqB->id}");
    expect($response->status())->toBe(404);

    // 6. User A cannot access Unit B's Cetak Panitia
    $response = $this->actingAs($userA)->get("/cetak-panitia/{$freqB->id}");
    expect($response->status())->toBe(404);

    // 7. User A cannot access Unit B's Cetak SDM
    $response = $this->actingAs($userA)->get("/cetak-sdm/{$freqB->id}");
    expect($response->status())->toBe(404);

    // 8. User A cannot access Unit B's Cetak LPJ
    $response = $this->actingAs($userA)->get("/cetak-lpj/{$freqB->id}");
    expect($response->status())->toBe(404);

    // 6. User A cannot access Unit B's Kalender Akademik Preview
    $response = $this->actingAs($userA)->get("/kalender-akademik/{$kalenderB->id}/preview");
    expect($response->status())->toBe(403);

    // 7. User A cannot access Unit B's Submit Perencanaan Preview
    $response = $this->actingAs($userA)->get("/submit/perencanaan?idProject={$prokerB->id}&idEvent={$kegiatanB->id}");
    expect($response->status())->toBe(404);
});

it('confines organization filter injection to users assigned organizations on rekap and export', function () {
    $orgA = Organization::create(['nama_organization' => 'SD', 'nama_organization_full' => 'SD Santo Yakobus']);
    $orgB = Organization::create(['nama_organization' => 'SMP', 'nama_organization_full' => 'SMP Santo Yakobus']);
    $tahun = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);

    $userA = User::create([
        'name' => 'Kepala Unit SD',
        'email' => 'ku_sd_filter@test.com',
        'password' => bcrypt('secret'),
    ]);
    $userA->assignRole('KEPALA_UNIT');
    $userA->organizations()->attach($orgA->id);

    // Proker for SD
    ProgramKerja::create([
        'id_organization' => $orgA->id,
        'id_tahun_pelajaran' => $tahun->id,
        'nama_program_kerja' => 'Proker SD Terlihat',
    ]);

    // Proker for SMP
    ProgramKerja::create([
        'id_organization' => $orgB->id,
        'id_tahun_pelajaran' => $tahun->id,
        'nama_program_kerja' => 'Proker SMP Tersembunyi',
    ]);

    // User A tries to inject ?organization=SMP_ID into cetak-rekap
    $response = $this->actingAs($userA)->get("/program-kerja/cetak-rekap?organization={$orgB->id}&selisih_budget=1");
    $response->assertForbidden();
    $response->assertDontSee('Proker SMP Tersembunyi');

    // A valid selection must continue to render the user's authorized unit.
    $response = $this->actingAs($userA)->get("/program-kerja/cetak-rekap?organization={$orgA->id}&only_budgeted=0");
    $response->assertOk();
    $response->assertSee('Proker SD Terlihat');
    $response->assertDontSee('Proker SMP Tersembunyi');

    // User A tries to inject ?organization=SMP_ID into cetak-rekap-latar-belakang
    $response = $this->actingAs($userA)->get("/program-kerja/cetak-rekap-latar-belakang?organization={$orgB->id}");
    $response->assertForbidden();
    $response->assertDontSee('Proker SMP Tersembunyi');

    $response = $this->actingAs($userA)->get("/program-kerja/cetak-rekap-latar-belakang?organization={$orgA->id}");
    $response->assertOk();
    $response->assertSee('Proker SD Terlihat');
    $response->assertDontSee('Proker SMP Tersembunyi');
});

it('rejects unavailable background rekap units consistently for preview pdf and excel', function (string $format) {
    $own = Organization::create(['nama_organization' => 'Unit Sah']);
    $other = Organization::create(['nama_organization' => 'Unit Lain']);
    $year = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
    $user = User::create(['name' => 'Kepala Unit Rekap', 'email' => 'unit_rekap@test.com', 'password' => bcrypt('secret')]);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($own->id);
    ProgramKerja::create(['id_organization' => $own->id, 'id_tahun_pelajaran' => $year->id, 'nama_program_kerja' => 'Project Sah']);
    $params = ['cetak' => $format, 'tahun_ajaran' => $year->id, 'status_approval' => 'all'];
    foreach ([$other->id, 999999, '', 'abc', $own->id . 'abc', 0, -1, [$own->id]] as $invalid) {
        $this->actingAs($user)->get(route('program-kerja.cetak-rekap-latar-belakang', array_merge($params, ['organization' => $invalid])))
            ->assertForbidden()->assertDontSee('Project Sah');
    }
    $response = $this->actingAs($user)->get(route('program-kerja.cetak-rekap-latar-belakang', array_merge($params, ['organization' => $own->id])));
    $response->assertOk();
    if ($format === 'pdf') {
        expect($response->getContent())->toStartWith('%PDF-');
    } elseif ($format === 'excel') {
        $response->assertDownload();
    } else {
        $response->assertSee('Project Sah');
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $options = (new \DOMXPath($document))->query('//select[@id="organization"]/option');
        $values = [];
        foreach ($options as $option) {
            $values[] = $option->getAttribute('value');
        }
        expect($values)->toBe(['all', (string) $own->id]);
    }
    $this->actingAs($user)->get(route('program-kerja.cetak-rekap-latar-belakang', $params))->assertOk();
    $this->actingAs($user)->get(route('program-kerja.cetak-rekap-latar-belakang', array_merge($params, ['organization' => 'all'])))->assertOk();
})->with(['', 'pdf', 'excel']);

it('super-admin can access records and previews across all organizations', function () {
    $orgA = Organization::create(['nama_organization' => 'SD', 'nama_organization_full' => 'SD Santo Yakobus']);
    $tahun = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);

    $superAdmin = User::create([
        'name' => 'Super Admin Cetak',
        'email' => 'sa_cetak@test.com',
        'password' => bcrypt('secret'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');

    $proker = ProgramKerja::create([
        'id_organization' => $orgA->id,
        'id_tahun_pelajaran' => $tahun->id,
        'nama_program_kerja' => 'Proker SD Super',
        'kode_program_kerja' => 'SD-SUPER',
    ]);

    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Kegiatan SD Super',
        'tanggal_mulai_kegiatan' => '2026-08-20',
        'tanggal_selesai_kegiatan' => '2026-08-20',
    ]);

    $kalender = KalenderAkademik::create([
        'id_organization' => $orgA->id,
        'id_tahun_pelajaran' => $tahun->id,
        'title' => 'Kalender SD Super',
    ]);

    // Super Admin can access Kalender Preview
    $this->actingAs($superAdmin)->get("/kalender-akademik/{$kalender->id}/preview")->assertOk();

    // Super Admin can access Submit Perencanaan
    $this->actingAs($superAdmin)->get("/submit/perencanaan?idProject={$proker->id}&idEvent={$kegiatan->id}")->assertOk();

    // Super Admin can access Cetak Rekap and see total budget summary
    $response = $this->actingAs($superAdmin)->get("/program-kerja/cetak-rekap");
    $response->assertOk();
    $response->assertSee('Preview Data');
    $response->assertSee('Total Budget Project');
    $response->assertSee('Sumber Bukan BOS');
    $response->assertSee('Dana BOS');
});

it('displays total budget information below preview data heading on cetak rekap', function () {
    $role = Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $user = User::create([
        'name' => 'Admin Budget',
        'email' => 'admin-budget@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole($role);

    $response = $this->actingAs($user)->get('/program-kerja/cetak-rekap');
    $response->assertOk();
    $response->assertSee('Preview Data');
    $response->assertSee('Total Budget Project');
    $response->assertSee('Sumber Bukan BOS');
    $response->assertSee('Dana BOS');
    $response->assertSee('budget-summary-container');
    $response->assertSee('card-total');
});

it('sanitizes filename and streams cetak lpj successfully when event name contains slashes', function () {
    $superAdmin = User::create([
        'name' => 'Super Admin LPJ',
        'email' => 'super_lpj@test.com',
        'password' => bcrypt('secret'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');

    $org = Organization::create([
        'nama_organization' => 'SMA',
        'nama_organization_full' => 'SMA Santo Yakobus',
    ]);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Proker SMA',
        'kode_program_kerja' => 'SMA-01',
    ]);

    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Kompetisi DBL Honda Basketball League 2026/2027',
        'tanggal_mulai_kegiatan' => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-10',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-10',
    ]);

    $response = $this->actingAs($superAdmin)->get("/cetak-lpj/{$freq->id}");
    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');

    $disposition = $response->headers->get('content-disposition');
    expect($disposition)->not->toBeNull();
    expect($disposition)->not->toContain('/');
    expect($disposition)->not->toContain('\\');
    expect($disposition)->toContain('LPJ-Event-Kompetisi-DBL-Honda-Basketball-League-2026-2027.pdf');
});

test('it streams cetak lpj successfully with sasaran peserta realization and jenjang breakdown', function () {
    $superAdmin = User::create([
        'name' => 'Super Admin Sasaran',
        'email' => 'superadmin_sasaran_lpj@test.com',
        'password' => bcrypt('password'),
    ]);
    $superAdmin->assignRole('SUPER_ADMIN');

    $org = Organization::create([
        'nama_organization' => 'Unit SMA Sasaran',
    ]);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Proker SMA Sasaran',
        'kode_program_kerja' => 'SMA-SASARAN-01',
    ]);

    $kegiatan = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event LPJ Sasaran Global',
        'tanggal_mulai_kegiatan' => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-10',
    ]);

    $freq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-10',
    ]);

    $jenjangSmp = \App\Models\Jenjang::create(['jenjang' => 'SMP']);
    $jenjangSma = \App\Models\Jenjang::create(['jenjang' => 'SMA']);

    \App\Models\SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $freq->id,
        'id_jenjang' => $jenjangSmp->id,
        'jumlah_peserta' => 50,
        'realisasi_peserta' => 48,
    ]);

    \App\Models\SasaranPesertaEventFrekuensi::create([
        'id_tgl_event_frekuensi' => $freq->id,
        'id_jenjang' => $jenjangSma->id,
        'jumlah_peserta' => 60,
        'realisasi_peserta' => 52,
    ]);

    $response = $this->actingAs($superAdmin)->get("/cetak-lpj/{$freq->id}");
    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
});


