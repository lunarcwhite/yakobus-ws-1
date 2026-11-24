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
        DB::table('anggaran_program_kerja')
            ->whereNull('total_budget_line')
            ->update([
                'total_budget_line' => DB::raw('COALESCE(q1_kuantitas, 1) * COALESCE(q2_frekuensi, 1) * COALESCE(q3_volume, 1) * COALESCE(harga_satuan, 0)')
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: backfilled values should not be nulled out on rollback
    }
};
