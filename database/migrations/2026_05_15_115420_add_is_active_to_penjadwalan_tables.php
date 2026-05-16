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
        Schema::table('tanggal_frekuensi_penjadwalan_events', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });

        Schema::table('pj_activities', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });

        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });

        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_frekuensi_penjadwalan_events', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('pj_activities', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
