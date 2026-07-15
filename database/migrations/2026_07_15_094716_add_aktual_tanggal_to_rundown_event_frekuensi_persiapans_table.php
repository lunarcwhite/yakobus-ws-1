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
        Schema::table('rundown_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->date('aktual_tanggal')->nullable()->after('lokasi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rundown_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->dropColumn('aktual_tanggal');
        });
    }
};
