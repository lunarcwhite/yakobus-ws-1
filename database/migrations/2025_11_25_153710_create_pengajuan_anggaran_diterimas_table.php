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
        Schema::create('pengajuan_anggaran_diterima', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran');
            $table->date('tanggal_cek')->nullable();
            $table->string('no_cek')->nullable();
            $table->string('no_kwitansi')->nullable();
            $table->boolean('print')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_anggaran_diterima');
    }
};
