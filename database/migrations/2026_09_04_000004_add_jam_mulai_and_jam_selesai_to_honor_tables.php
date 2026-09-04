<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $tables = [
            'honor',
            'honor_bina_prestasi_akademik',
            'honor_bina_prestasi_non_akademik',
            'honor_pendalaman_materi',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    if (!Schema::hasColumn($table->getTable(), 'jam_mulai')) {
                        $table->time('jam_mulai')->nullable()->after('tanggal_pertemuan');
                    }
                    if (!Schema::hasColumn($table->getTable(), 'jam_selesai')) {
                        $table->time('jam_selesai')->nullable()->after('jam_mulai');
                    }
                });
            }
        }
    }

    public function down(): void
    {
        $tables = [
            'honor',
            'honor_bina_prestasi_akademik',
            'honor_bina_prestasi_non_akademik',
            'honor_pendalaman_materi',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    $columns = [];
                    if (Schema::hasColumn($table->getTable(), 'jam_mulai')) {
                        $columns[] = 'jam_mulai';
                    }
                    if (Schema::hasColumn($table->getTable(), 'jam_selesai')) {
                        $columns[] = 'jam_selesai';
                    }
                    if (!empty($columns)) {
                        $table->dropColumn($columns);
                    }
                });
            }
        }
    }
};
