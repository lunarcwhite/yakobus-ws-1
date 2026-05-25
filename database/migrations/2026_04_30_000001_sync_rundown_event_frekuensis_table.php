<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Schema::dropIfExists('rundown_event_frekuensis');
        Schema::dropIfExists('rundown_tanggal_frekuensis');

        Schema::create('rundown_tanggal_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->nullable();
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->timestamps();

            $table->foreign('id_tgl_frekuensi')->references('id')->on('tanggal_frekuensi_pelaksanaan_projects')->onDelete('cascade');
        });

        Schema::create('rundown_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->unsignedBigInteger('id_daftar_materi')->nullable();
            $table->unsignedBigInteger('id_tanggal_rundown')->nullable();
            $table->text('aktivitas')->nullable();
            $table->string('PIC')->nullable();
            $table->string('lokasi')->nullable();
            $table->timestamps();

            $table->foreign('id_daftar_materi')->references('id')->on('daftar_materi_event_frekuensis')->onDelete('cascade');
            $table->foreign('id_tanggal_rundown')->references('id')->on('rundown_tanggal_frekuensis')->onDelete('cascade');
        });
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Schema::dropIfExists('rundown_event_frekuensis');
        Schema::dropIfExists('rundown_tanggal_frekuensis');
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }
};
