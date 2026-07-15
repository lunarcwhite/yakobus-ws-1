<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Cari semua pengajuan pencairan anggaran yang id_tgl_frekuensi-nya masih null
        $records = DB::table('pengajuan_pencairan_anggarans')
            ->whereNull('id_tgl_frekuensi')
            ->whereNotNull('id_tanggal_pelaksanaan_kegiatan')
            ->get();

        foreach ($records as $record) {
            // Ambil detail tanggal/frekuensi pertama dari kegiatan tersebut
            $firstFrekuensi = DB::table('tanggal_frekuensi_pelaksanaan_projects')
                ->where('id_tanggal_pelaksanaan_kegiatan', $record->id_tanggal_pelaksanaan_kegiatan)
                ->first();

            if ($firstFrekuensi) {
                // Update id_tgl_frekuensi dengan ID yang ditemukan
                DB::table('pengajuan_pencairan_anggarans')
                    ->where('id', $record->id)
                    ->update([
                        'id_tgl_frekuensi' => $firstFrekuensi->id
                    ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak perlu rollback khusus untuk manipulasi data ini
    }
};
