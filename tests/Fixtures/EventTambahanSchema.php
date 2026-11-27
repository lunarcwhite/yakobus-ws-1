<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/BudgetSyncSchema.php';

return function (): void {
    \Tests\Feature\Scorecard\createBudgetSyncSchema();
    Schema::table('approval_proposal', fn (Blueprint $t) => $t->foreign('id_tanggal_pelaksanaan_kegiatan')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnDelete());
    Schema::table('approval_proposal', fn (Blueprint $t) => $t->timestamps());
    Schema::table('kategori_item_anggaran', function (Blueprint $t) {
        $t->unsignedBigInteger('id_satuan_kuantitas')->nullable();
        $t->unsignedBigInteger('id_satuan_frekuensi')->nullable();
        $t->unsignedBigInteger('id_satuan_volume')->nullable();
        $t->float('max_perubahan_persen')->default(20);
    });
    Schema::table('item_anggaran', function (Blueprint $t) {
        $t->float('budget_item_anggaran')->default(0);
        $t->boolean('isEditable')->default(true);
        $t->string('satuan_item_anggaran')->nullable();
    });
    // Extend the shared fixture only with physical columns verified in migrations.
    Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $t) {
        $t->unsignedBigInteger('id_employee')->nullable();
        $t->unsignedBigInteger('id_status_warna_kegiatan')->nullable();
        $t->time('jam_mulai')->nullable();
        $t->time('jam_selesai')->nullable();
        $t->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
        $t->string('lokasi_kegiatan')->nullable();
    });
    Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $t) {
        $t->boolean('is_active')->default(true);
        $t->unsignedBigInteger('id_employee')->nullable();
        $t->time('jam_mulai')->nullable();
        $t->time('jam_selesai')->nullable();
        $t->string('lokasi_kegiatan')->nullable();
    });
    Schema::table('anggaran_program_kerja', function (Blueprint $t) {
        $t->bigInteger('id_satuan_kuantitas')->nullable();
        $t->bigInteger('id_satuan_frekuensi')->nullable();
        $t->bigInteger('id_satuan_volume')->nullable();
        $t->text('keterangan')->nullable();
    });
    Schema::table('sasaran_peserta_program_kerja', function (Blueprint $t) {
        $t->unsignedBigInteger('id_jenjang')->nullable();
        $t->unsignedBigInteger('id_satuan_peserta')->nullable();
    });
    foreach ([
        '2025_12_02_192734_create_linimasa_program_kerjas_table.php',
        '2026_04_19_193915_add_field_on_linimasa_program_kerja_table.php',
        '2026_04_20_000911_alter_table_linimasa_program_kerja.php',
        '2026_01_23_092656_add_column_budget_organisasi.php',
        '2026_04_24_153057_alter_table_approval_proposal.php',
        '2025_12_05_101048_create_pj_activities.php',
        '2026_02_10_133145_create_penjadwalan_efektifs_table.php',
        '2026_03_10_103940_create_penjadwalan_efektif_kelas_table.php',
        '2026_03_11_155138_add_status_column_to_penjadwalan_efektif_kelas_table.php',
        '2025_11_13_064748_create_satuan_kuantitas_table.php',
        '2025_11_13_064811_create_satuan_frekuensis_table.php',
        '2025_11_13_064829_create_satuan_volumes_table.php',
        '2025_11_17_065101_create_jenjangs_table.php',
        '2025_11_17_065102_create_satuan_pesertas_table.php',
        '2026_08_14_100002_create_employee_organization_table.php',
        '2026_11_12_130000_create_pengajuan_event_tambahan_tables.php',
    ] as $file) {
        (require database_path('migrations/'.$file))->up();
    }
    Schema::create('status_warna_kegiatans', function (Blueprint $t) {
        $t->id();
        $t->string('status');
        $t->timestamps();
    });
};
