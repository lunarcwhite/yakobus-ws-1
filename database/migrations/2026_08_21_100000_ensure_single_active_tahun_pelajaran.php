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
        if (!Schema::hasTable('tahun_pelajaran') || !Schema::hasColumn('tahun_pelajaran', 'is_active')) {
            return;
        }

        $latestActiveId = DB::table('tahun_pelajaran')
            ->where('is_active', true)
            ->orderBy('id', 'desc')
            ->value('id');

        if (!$latestActiveId) {
            $latestActiveId = DB::table('tahun_pelajaran')
                ->orderBy('id', 'desc')
                ->value('id');
        }

        if ($latestActiveId) {
            // Set single active: active ID is 1, all others 0
            DB::table('tahun_pelajaran')
                ->where('id', '!=', $latestActiveId)
                ->update(['is_active' => false]);

            DB::table('tahun_pelajaran')
                ->where('id', $latestActiveId)
                ->update(['is_active' => true]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No reverse necessary
    }
};
