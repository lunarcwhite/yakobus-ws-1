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
        Schema::create('panduan_orang_tua', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization');
            $table->unsignedBigInteger('id_tahun_pelajaran');
            $table->string('nama_versi');
            $table->longText('konten_json');
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->foreign('id_organization')->references('id')->on('organization')->onDelete('cascade');
            $table->foreign('id_tahun_pelajaran')->references('id')->on('tahun_pelajaran')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('panduan_orang_tua');
    }
};
