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
        Schema::create('linimasa_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->date('rencana_mulai')->nullable();
            $table->date('rencana_selesai')->nullable();
            $table->text('kegiatan')->nullable();
            $table->text('output')->nullable();
            $table->date('aktual_selesai')->nullable();
            $table->string('url_file')->nullable();
            $table->boolean('status')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('input_phase')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();

            $table->foreign('id_aktivitas_kunci')->references('id')->on('aktivitas_kunci')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('id_employee')->references('id')->on('employee')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('id_tgl_frekuensi')->references('id')->on('tanggal_frekuensi_pelaksanaan_projects')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('linimasa_event_frekuensis');
    }
};
