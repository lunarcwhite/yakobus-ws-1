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
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->integer('q1_kuantitas')->nullable()->change();
            $table->integer('q2_frekuensi')->nullable()->change();
            $table->integer('q3_volume')->nullable()->change();
            $table->integer('jumlah_q1_q2_q3')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->tinyInteger('q1_kuantitas')->nullable()->change();
            $table->tinyInteger('q2_frekuensi')->nullable()->change();
            $table->tinyInteger('q3_volume')->nullable()->change();
            $table->tinyInteger('jumlah_q1_q2_q3')->nullable()->change();
        });
    }
};
