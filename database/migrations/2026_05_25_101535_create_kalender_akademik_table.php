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
        Schema::create('kalender_akademik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_organization')->constrained('organization')->cascadeOnDelete();
            $table->foreignId('id_tahun_pelajaran')->constrained('tahun_pelajaran')->cascadeOnDelete();
            $table->string('nama_sekolah')->nullable();
            $table->string('yayasan')->nullable();
            $table->json('kategori_aktif')->nullable();
            $table->boolean('show_conflicts')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kalender_akademik');
    }
};
