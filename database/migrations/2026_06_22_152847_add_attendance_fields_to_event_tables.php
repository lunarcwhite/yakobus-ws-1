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
        Schema::table('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->boolean('kehadiran')->default(false)->after('unit');
        });

        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->string('bukti_kehadiran')->nullable()->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->dropColumn('kehadiran');
        });

        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->dropColumn('bukti_kehadiran');
        });
    }
};
