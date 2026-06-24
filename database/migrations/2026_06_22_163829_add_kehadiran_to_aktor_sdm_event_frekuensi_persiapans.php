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
        Schema::table('aktor_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->boolean('kehadiran')->default(false)->after('sumber');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aktor_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->dropColumn('kehadiran');
        });
    }
};
