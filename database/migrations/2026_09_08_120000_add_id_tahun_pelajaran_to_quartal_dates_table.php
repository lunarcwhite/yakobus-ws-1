<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quartal_dates', function (Blueprint $table) {
            $table->foreignId('id_tahun_pelajaran')
                ->nullable()
                ->after('id')
                ->constrained('tahun_pelajaran')
                ->cascadeOnDelete();
        });

        // Backfill existing quartal_dates if tahun_pelajaran exists
        if (Schema::hasTable('tahun_pelajaran')) {
            $activeTpId = DB::table('tahun_pelajaran')->where('is_active', true)->value('id')
                ?? DB::table('tahun_pelajaran')->latest('id')->value('id');

            if ($activeTpId) {
                DB::table('quartal_dates')
                    ->whereNull('id_tahun_pelajaran')
                    ->update(['id_tahun_pelajaran' => $activeTpId]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quartal_dates', function (Blueprint $table) {
            $table->dropForeign(['id_tahun_pelajaran']);
            $table->dropColumn('id_tahun_pelajaran');
        });
    }
};
