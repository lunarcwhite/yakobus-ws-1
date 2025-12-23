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
        Schema::create('pj_activities', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('id_program_kerja')->nullable()->index();
            $table->unsignedBigInteger('created_by')->nullable()->index();

            $table->string('nama')->nullable();
            $table->string('kategori')->index()->nullable();

            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pj_activities');
    }
};
