<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Update table rincian_honor (Honor Non-Ekskur)
        if (Schema::hasTable('rincian_honor') && Schema::hasColumn('rincian_honor', 'nama_employee')) {
            DB::table('rincian_honor')
                ->whereNotNull('nama_employee')
                ->where('nama_employee', '!=', '')
                ->orderBy('id')
                ->chunkById(200, function ($rows) {
                    foreach ($rows as $row) {
                        $upperName = mb_strtoupper(trim($row->nama_employee), 'UTF-8');
                        if ($row->nama_employee !== $upperName) {
                            DB::table('rincian_honor')
                                ->where('id', $row->id)
                                ->update(['nama_employee' => $upperName]);
                        }
                    }
                });
        }

        // 2. Update table honor (Honor Ekskur)
        if (Schema::hasTable('honor') && Schema::hasColumn('honor', 'guru_pendukung_api')) {
            DB::table('honor')
                ->whereNotNull('guru_pendukung_api')
                ->where('guru_pendukung_api', '!=', '')
                ->orderBy('id')
                ->chunkById(200, function ($rows) {
                    foreach ($rows as $row) {
                        $upperName = mb_strtoupper(trim($row->guru_pendukung_api), 'UTF-8');
                        if ($row->guru_pendukung_api !== $upperName) {
                            DB::table('honor')
                                ->where('id', $row->id)
                                ->update(['guru_pendukung_api' => $upperName]);
                        }
                    }
                });
        }

        // 3. Update table honor_bina_prestasi_akademik
        if (Schema::hasTable('honor_bina_prestasi_akademik') && Schema::hasColumn('honor_bina_prestasi_akademik', 'nama_pelatih')) {
            DB::table('honor_bina_prestasi_akademik')
                ->whereNotNull('nama_pelatih')
                ->where('nama_pelatih', '!=', '')
                ->orderBy('id')
                ->chunkById(200, function ($rows) {
                    foreach ($rows as $row) {
                        $upperName = mb_strtoupper(trim($row->nama_pelatih), 'UTF-8');
                        if ($row->nama_pelatih !== $upperName) {
                            DB::table('honor_bina_prestasi_akademik')
                                ->where('id', $row->id)
                                ->update(['nama_pelatih' => $upperName]);
                        }
                    }
                });
        }

        // 4. Update table honor_bina_prestasi_non_akademik
        if (Schema::hasTable('honor_bina_prestasi_non_akademik') && Schema::hasColumn('honor_bina_prestasi_non_akademik', 'nama_pelatih')) {
            DB::table('honor_bina_prestasi_non_akademik')
                ->whereNotNull('nama_pelatih')
                ->where('nama_pelatih', '!=', '')
                ->orderBy('id')
                ->chunkById(200, function ($rows) {
                    foreach ($rows as $row) {
                        $upperName = mb_strtoupper(trim($row->nama_pelatih), 'UTF-8');
                        if ($row->nama_pelatih !== $upperName) {
                            DB::table('honor_bina_prestasi_non_akademik')
                                ->where('id', $row->id)
                                ->update(['nama_pelatih' => $upperName]);
                        }
                    }
                });
        }

        // 5. Update table pengajuan_honors
        if (Schema::hasTable('pengajuan_honors') && Schema::hasColumn('pengajuan_honors', 'nama_employee')) {
            DB::table('pengajuan_honors')
                ->whereNotNull('nama_employee')
                ->where('nama_employee', '!=', '')
                ->orderBy('id')
                ->chunkById(200, function ($rows) {
                    foreach ($rows as $row) {
                        $upperName = mb_strtoupper(trim($row->nama_employee), 'UTF-8');
                        if ($row->nama_employee !== $upperName) {
                            DB::table('pengajuan_honors')
                                ->where('id', $row->id)
                                ->update(['nama_employee' => $upperName]);
                        }
                    }
                });
        }

        // 6. Update table rekap_honor_per_orangs
        if (Schema::hasTable('rekap_honor_per_orangs') && Schema::hasColumn('rekap_honor_per_orangs', 'nama')) {
            DB::table('rekap_honor_per_orangs')
                ->whereNotNull('nama')
                ->where('nama', '!=', '')
                ->orderBy('id')
                ->chunkById(200, function ($rows) {
                    foreach ($rows as $row) {
                        $upperName = mb_strtoupper(trim($row->nama), 'UTF-8');
                        if ($row->nama !== $upperName) {
                            DB::table('rekap_honor_per_orangs')
                                ->where('id', $row->id)
                                ->update(['nama' => $upperName]);
                        }
                    }
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No destructive reverse needed for backfill data
    }
};
