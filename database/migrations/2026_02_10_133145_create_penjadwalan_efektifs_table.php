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
        Schema::create('penjadwalan_efektif', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();

            $table->string('nama')->nullable();
            $table->string('kategori')->nullable();

            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penjadwalan_efektif');
    }
};
