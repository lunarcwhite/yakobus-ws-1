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
        Schema::create('status_warna_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->string('status')->nullable();
            $table->string('makna')->nullable();
            $table->string('masuk_grid')->nullable();
            $table->string('dihitung_sebagai_hari_terdampak')->nullable();
            $table->string('contoh')->nullable();
            $table->string('cara_baca')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('status_warna_kegiatans');
    }
};
