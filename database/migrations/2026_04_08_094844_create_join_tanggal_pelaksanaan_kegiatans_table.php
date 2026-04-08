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
        Schema::create('join_tanggal_pelaksanaan_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_event_1')->nullable();
            $table->unsignedBigInteger('id_event_2')->nullable();
            $table->string('nama_kegiatan');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('join_tanggal_pelaksanaan_kegiatans');
    }
};
