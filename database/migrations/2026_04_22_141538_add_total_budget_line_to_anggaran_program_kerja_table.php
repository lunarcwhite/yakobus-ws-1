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
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->float('total_budget_line')->nullable()->after('harga_satuan');
        });

        // Clearance - calculate total_budget_line for existing records
        \Illuminate\Support\Facades\DB::table('anggaran_program_kerja')->orderBy('id')->chunk(100, function ($anggarans) {
            foreach ($anggarans as $anggaran) {
                $q1 = $anggaran->q1_kuantitas ?? 1;
                $q2 = $anggaran->q2_frekuensi ?? 1;
                $q3 = $anggaran->q3_volume ?? 1;
                $harga = $anggaran->harga_satuan ?? 0;

                \Illuminate\Support\Facades\DB::table('anggaran_program_kerja')
                    ->where('id', $anggaran->id)
                    ->update(['total_budget_line' => $q1 * $q2 * $q3 * $harga]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->dropColumn('total_budget_line');
        });
    }
};
