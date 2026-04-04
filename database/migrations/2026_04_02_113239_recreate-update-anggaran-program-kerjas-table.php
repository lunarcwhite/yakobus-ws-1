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
        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
            // 1. Drop the columns that are no longer in the fillable array
            $table->dropColumn([
                'jumlah_q1_q2_q3',
                'total',
                'jenis_pembayaran',
                'status_anggaran',
            ]);

            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable()->after('harga_satuan');
            $table->unsignedBigInteger('id_sumber_dana')->nullable()->after('id_tanggal_pelaksanaan_kegiatan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {

            $table->dropColumn([
                'id_tanggal_pelaksanaan_kegiatan',
                'id_sumber_dana',
            ]);

            $table->integer('jumlah_q1_q2_q3')->nullable();
            $table->decimal('total', 15, 2)->nullable();
            $table->string('jenis_pembayaran')->nullable();
            $table->string('status_anggaran')->nullable();
        });
    }
};
