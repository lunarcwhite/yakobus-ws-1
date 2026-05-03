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
        Schema::create('rundown_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_rundown_persiapan')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->unsignedBigInteger('id_daftar_materi_persiapan')->nullable();
            $table->text('aktivitas')->nullable();
            $table->string('PIC')->nullable();
            $table->string('lokasi')->nullable();
            $table->timestamps();

            $table->foreign('id_tanggal_rundown_persiapan', 'fk_rundown_event_persiapan_tgl')
                ->references('id')->on('rundown_tanggal_frekuensi_persiapans')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_daftar_materi_persiapan', 'fk_rundown_event_persiapan_mat')
                ->references('id')->on('daftar_materi_event_frekuensi_persiapans')
                ->nullOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rundown_event_frekuensi_persiapans');
    }
};
