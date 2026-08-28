<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Table honor_bina_prestasi_akademik
        $bpTable = null;
        if (Schema::hasTable('honor_bina_prestasi_akademik')) {
            $bpTable = 'honor_bina_prestasi_akademik';
        } elseif (Schema::hasTable('honor_bina_prestasi_academic')) {
            $bpTable = 'honor_bina_prestasi_academic';
        } elseif (Schema::hasTable('honor_bina_prestasi_academics')) {
            $bpTable = 'honor_bina_prestasi_academics';
        }

        if ($bpTable) {
            Schema::table($bpTable, function (Blueprint $table) {
                try {
                    $table->dropUnique(['monitoring_id']);
                } catch (\Throwable $e) {
                    // ignore if already non-unique or doesn't exist
                }

                try {
                    $table->index(['monitoring_id', 'pelatih_id'], 'idx_bp_monitoring_pelatih');
                } catch (\Throwable $e) {
                    // ignore if already exists
                }
            });
        }

        // 2. Table honor_bina_prestasi_non_akademik
        $bpnTable = null;
        if (Schema::hasTable('honor_bina_prestasi_non_akademik')) {
            $bpnTable = 'honor_bina_prestasi_non_akademik';
        } elseif (Schema::hasTable('honor_bina_prestasi_non_akademiks')) {
            $bpnTable = 'honor_bina_prestasi_non_akademiks';
        }

        if ($bpnTable) {
            Schema::table($bpnTable, function (Blueprint $table) {
                try {
                    $table->dropUnique(['monitoring_id']);
                } catch (\Throwable $e) {
                    // ignore if already non-unique or doesn't exist
                }

                try {
                    $table->index(['monitoring_id', 'pelatih_id'], 'idx_bpn_monitoring_pelatih');
                } catch (\Throwable $e) {
                    // ignore if already exists
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $bpTable = null;
        if (Schema::hasTable('honor_bina_prestasi_akademik')) {
            $bpTable = 'honor_bina_prestasi_akademik';
        } elseif (Schema::hasTable('honor_bina_prestasi_academic')) {
            $bpTable = 'honor_bina_prestasi_academic';
        } elseif (Schema::hasTable('honor_bina_prestasi_academics')) {
            $bpTable = 'honor_bina_prestasi_academics';
        }

        if ($bpTable) {
            Schema::table($bpTable, function (Blueprint $table) {
                try {
                    $table->dropIndex('idx_bp_monitoring_pelatih');
                } catch (\Throwable $e) {
                    // ignore
                }

                try {
                    $table->unique('monitoring_id');
                } catch (\Throwable $e) {
                    // ignore
                }
            });
        }

        $bpnTable = null;
        if (Schema::hasTable('honor_bina_prestasi_non_akademik')) {
            $bpnTable = 'honor_bina_prestasi_non_akademik';
        } elseif (Schema::hasTable('honor_bina_prestasi_non_akademiks')) {
            $bpnTable = 'honor_bina_prestasi_non_akademiks';
        }

        if ($bpnTable) {
            Schema::table($bpnTable, function (Blueprint $table) {
                try {
                    $table->dropIndex('idx_bpn_monitoring_pelatih');
                } catch (\Throwable $e) {
                    // ignore
                }

                try {
                    $table->unique('monitoring_id');
                } catch (\Throwable $e) {
                    // ignore
                }
            });
        }
    }
};
