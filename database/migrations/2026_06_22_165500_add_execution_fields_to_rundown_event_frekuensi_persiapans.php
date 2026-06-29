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
            $table->time('aktual_mulai')->nullable();
            $table->time('aktual_selesai')->nullable();
            $table->boolean('materi_tersampaikan')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rundown_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->dropColumn(['aktual_mulai', 'aktual_selesai', 'materi_tersampaikan']);
        });
    }
};
