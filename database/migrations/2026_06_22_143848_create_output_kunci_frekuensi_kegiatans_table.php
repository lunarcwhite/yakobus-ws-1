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
        Schema::create('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('target')->nullable();
            $table->text('output_kunci')->nullable();
            $table->string('attachment')->nullable();
            $table->string('aktual')->nullable();
            $table->timestamps();

            $table->foreign('id_tgl_frekuensi')->references('id')->on('tanggal_frekuensi_pelaksanaan_projects')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('output_kunci_frekuensi_kegiatans');
    }
};
