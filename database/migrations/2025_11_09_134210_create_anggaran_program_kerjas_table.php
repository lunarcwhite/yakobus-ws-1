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
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('id_item_anggaran');
            $table->text('keterangan')->nullable();
            $table->tinyInteger('q1_kuantitas')->nullable();
            $table->string('satuan_kuantitas', 255)->nullable();
            $table->tinyInteger('q2_frekuensi')->nullable();
            $table->string('satuan_frekuensi', 255)->nullable();
            $table->tinyInteger('q3_volume')->nullable();
            $table->string('satuan_volume', 255)->nullable();
            $table->tinyInteger('jumlah_q1_q2_q3')->nullable();
            $table->float('total')->nullable();
            $table->float('harga_satuan')->nullable();
            $table->string('jenis_pembayaran', 100)->nullable();
            $table->char('status_anggaran', 1)->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('anggaran_program_kerja');
    }
};
