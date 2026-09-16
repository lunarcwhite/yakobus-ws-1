<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $honorTables = [
            'honor',
            'honor_bina_prestasi_akademik',
            'honor_bina_prestasi_non_akademik',
            'honor_pendalaman_materi',
        ];

        foreach ($honorTables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    if (!Schema::hasColumn($table->getTable(), 'jenis_pelatih')) {
                        $table->string('jenis_pelatih', 50)->nullable()->after('pelatih_id');
                    }
                });
            }
        }

        if (Schema::hasTable('pengajuan_honors')) {
            Schema::table('pengajuan_honors', function (Blueprint $table) {
                if (!Schema::hasColumn('pengajuan_honors', 'jenis_pelatih')) {
                    $table->string('jenis_pelatih', 50)->nullable()->after('nama_employee');
                    $table->index('jenis_pelatih');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengajuan_honors') && Schema::hasColumn('pengajuan_honors', 'jenis_pelatih')) {
            Schema::table('pengajuan_honors', function (Blueprint $table) {
                $table->dropIndex(['jenis_pelatih']);
                $table->dropColumn('jenis_pelatih');
            });
        }

        $honorTables = [
            'honor',
            'honor_bina_prestasi_akademik',
            'honor_bina_prestasi_non_akademik',
            'honor_pendalaman_materi',
        ];

        foreach ($honorTables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'jenis_pelatih')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropColumn('jenis_pelatih');
                });
            }
        }
    }
};
