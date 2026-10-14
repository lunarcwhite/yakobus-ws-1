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
        Schema::table('sasaran_peserta_event_frekuensis', function (Blueprint $table) {
            $table->integer('realisasi_peserta')->nullable()->after('jumlah_peserta');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sasaran_peserta_event_frekuensis', function (Blueprint $table) {
            $table->dropColumn('realisasi_peserta');
        });
    }
};
