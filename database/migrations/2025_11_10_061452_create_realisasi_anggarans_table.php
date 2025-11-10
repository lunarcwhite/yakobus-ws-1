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
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('id_item_anggaran');
            $table->unsignedBigInteger('id_bulan_pelaporan_lpj');
            $table->text('keterangan')->nullable();
            $table->integer('q1_kuantitas')->nullable();
            $table->string('satuan_kuantitas', 255)->nullable();
            $table->integer('q2_frekuensi')->nullable();
            $table->string('satuan_frekuensi', 255)->nullable();
            $table->integer('q3_volume')->nullable();
            $table->string('satuan_volume', 255)->nullable();
            $table->integer('jumlah_q1_q2_q3')->nullable();
            $table->float('harga_satuan')->nullable();
            $table->float('total')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('realisasi_anggarans');
    }
};
