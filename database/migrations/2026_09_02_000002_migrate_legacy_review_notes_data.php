<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('review_notes')) {
            // Jalankan migrasi data riwayat secara otomatis saat php artisan migrate
            Artisan::call('review-notes:migrate-legacy', [
                '--force' => true,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data riwayat tidak dihapus secara destruktif saat rollback
    }
};
