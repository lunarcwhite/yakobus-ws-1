<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('honor_bina_prestasi_non_akademik', function (Blueprint $table) {
            if (Schema::hasColumn('honor_bina_prestasi_non_akademik', 'bp_kelas_id')) {
                $table->renameColumn('bp_kelas_id', 'bpn_kelas_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('honor_bina_prestasi_non_akademik', function (Blueprint $table) {
            if (Schema::hasColumn('honor_bina_prestasi_non_akademik', 'bpn_kelas_id')) {
                $table->renameColumn('bpn_kelas_id', 'bp_kelas_id');
            }
        });
    }
};
