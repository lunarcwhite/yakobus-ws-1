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
        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->dateTime('tanggal_mulai_kegiatan')->change()->nullable();
            $table->dateTime('tanggal_selesai_kegiatan')->change()->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->date('tanggal_mulai_kegiatan')->change()->nullable();
            $table->date('tanggal_selesai_kegiatan')->change()->nullable();
        });
    }
};
