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
        Schema::create('rundown_tanggal_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_original')->nullable();
            $table->date('tanggal')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->foreign('id_tgl_frekuensi', 'fk_rundown_tgl_frekuensi_persiapan')
                ->references('id')->on('tanggal_frekuensi_pelaksanaan_projects')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_original', 'fk_rundown_tgl_orig')
                ->references('id')->on('rundown_tanggal_frekuensis')
                ->nullOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rundown_tanggal_frekuensi_persiapans');
    }
};
