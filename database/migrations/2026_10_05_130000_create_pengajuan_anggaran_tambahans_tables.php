<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('pengajuan_anggaran_tambahan_transfers');
        Schema::dropIfExists('rincian_pengajuan_anggaran_tambahans');
        Schema::dropIfExists('pengajuan_anggaran_tambahans');

        Schema::create('pengajuan_anggaran_tambahans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->text('keterangan_kebutuhan')->nullable();
            $table->date('tanggal_dibutuhkan');
            $table->string('jenis_pencairan_anggaran'); // Cash, Transfer Langsung, Transfer PIC
            $table->decimal('total_nominal', 18, 5)->default(0);
            $table->integer('status_approval')->default(0); // App\Enums\StatusApprovalAnggaranTambahan
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_kepala_unit_at')->nullable();
            $table->timestamp('approved_ed_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('alasan_reject')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('id_tanggal_pelaksanaan_kegiatan', 'fk_pat_kegiatan')
                ->references('id')
                ->on('tanggal_pelaksanaan_kegiatan')
                ->cascadeOnDelete();

            $table->foreign('id_tgl_frekuensi', 'fk_pat_frekuensi')
                ->references('id')
                ->on('tanggal_frekuensi_pelaksanaan_projects')
                ->nullOnDelete();

            $table->foreign('id_pengajuan_pencairan_anggaran', 'fk_pat_pencairan')
                ->references('id')
                ->on('pengajuan_pencairan_anggarans')
                ->nullOnDelete();

            $table->foreign('created_by', 'fk_pat_user')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });

        Schema::create('rincian_pengajuan_anggaran_tambahans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_anggaran_tambahan');
            $table->unsignedBigInteger('id_item_anggaran');
            $table->text('keterangan')->nullable();
            $table->decimal('jumlah_pengajuan', 18, 5)->default(0);
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->timestamps();

            $table->foreign('id_pengajuan_anggaran_tambahan', 'fk_rpat_parent')
                ->references('id')
                ->on('pengajuan_anggaran_tambahans')
                ->cascadeOnDelete();

            $table->foreign('id_item_anggaran', 'fk_rpat_item')
                ->references('id')
                ->on('item_anggaran')
                ->cascadeOnDelete();

            $table->foreign('id_anggaran_program_kerja', 'fk_rpat_apk')
                ->references('id')
                ->on('anggaran_program_kerja')
                ->nullOnDelete();
        });

        Schema::create('pengajuan_anggaran_tambahan_transfers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_anggaran_tambahan');
            $table->string('nama_bank');
            $table->string('atas_nama');
            $table->string('no_rekening');
            $table->string('invoice_pembayaran')->nullable();
            $table->timestamps();

            $table->foreign('id_pengajuan_anggaran_tambahan', 'fk_patt_parent')
                ->references('id')
                ->on('pengajuan_anggaran_tambahans')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_anggaran_tambahan_transfers');
        Schema::dropIfExists('rincian_pengajuan_anggaran_tambahans');
        Schema::dropIfExists('pengajuan_anggaran_tambahans');
    }
};
