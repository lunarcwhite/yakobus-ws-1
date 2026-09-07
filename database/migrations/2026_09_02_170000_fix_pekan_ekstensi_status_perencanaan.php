<?php

use App\Enums\StatusPerencanaan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Frekuensi pertama Pekan Ekstensi Semester 1 (ID: 17434, Tanggal: 2026-07-13)
        // Proposal sudah approved (DIAPPROVE_FINANCE) sejak 2026-07-02, pelaksanaan disubmit 2026-07-29, LPJ disubmit 2026-07-29.
        // Status perencanaannya harus APPROVED (2).
        DB::table('tanggal_frekuensi_pelaksanaan_projects')
            ->where('id', 17434)
            ->update([
                'status_perencanaan' => StatusPerencanaan::APPROVED->value,
            ]);

        // 2. Frekuensi ke-2 s/d ke-5 Pekan Ekstensi Semester 1 (IDs: 17435, 17436, 17437, 17438)
        // Sebagai event Single-Tanggal (Harian), frekuensi ke 2-5 bukan perencanaan independen.
        // Bersihkan status_perencanaan, submitted_at, dan status_persiapan agar konsisten dengan event Harian lainnya.
        DB::table('tanggal_frekuensi_pelaksanaan_projects')
            ->whereIn('id', [17435, 17436, 17437, 17438])
            ->update([
                'status_perencanaan' => null,
                'submitted_at' => null,
                'status_persiapan' => null,
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No revert needed for one-time data correction
    }
};
