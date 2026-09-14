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
        if (Schema::hasTable('pengajuan_honors')) {
            Schema::table('pengajuan_honors', function (Blueprint $table) {
                try {
                    $table->index(['status_approval', 'rekap_honor_per_orang_id'], 'idx_ph_status_rekap');
                } catch (\Throwable) {
                }

                try {
                    $table->index(['bulan', 'status_approval'], 'idx_ph_bulan_status');
                } catch (\Throwable) {
                }

                try {
                    $table->index('nama_employee', 'idx_ph_nama_employee');
                } catch (\Throwable) {
                }
            });
        }

        if (Schema::hasTable('honor')) {
            Schema::table('honor', function (Blueprint $table) {
                try {
                    $table->index('monitoring_id', 'idx_honor_monitoring_id');
                } catch (\Throwable) {
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pengajuan_honors')) {
            Schema::table('pengajuan_honors', function (Blueprint $table) {
                try {
                    $table->dropIndex('idx_ph_status_rekap');
                } catch (\Throwable) {
                }

                try {
                    $table->dropIndex('idx_ph_bulan_status');
                } catch (\Throwable) {
                }

                try {
                    $table->dropIndex('idx_ph_nama_employee');
                } catch (\Throwable) {
                }
            });
        }

        if (Schema::hasTable('honor')) {
            Schema::table('honor', function (Blueprint $table) {
                try {
                    $table->dropIndex('idx_honor_monitoring_id');
                } catch (\Throwable) {
                }
            });
        }
    }
};
