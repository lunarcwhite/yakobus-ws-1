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
        Schema::table('kelas', function (Blueprint $table) {
            $table->tinyInteger('durasi_per_jp')->nullable();
            $table->integer('jumlah_jp_per_minggu')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->tinyInteger('durasi_per_jp')->nullable();
            $table->dropColumn('jumlah_jp_per_minggu');
        });
    }
};
