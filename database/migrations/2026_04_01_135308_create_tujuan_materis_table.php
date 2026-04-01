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
        Schema::create('tujuan_materis', function (Blueprint $table) {
            $table->id();
            $table->text('tujuan')->nullable();
            $table->string('karakter')->nullable();
            $table->text('indikator')->nullable();
            $table->unsignedBigInteger('id_daftar_materi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tujuan_materis');
    }
};
