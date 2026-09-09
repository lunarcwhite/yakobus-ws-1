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
        if (Schema::hasTable('panitia_event_frekuensi_persiapans')) {
            Schema::table('panitia_event_frekuensi_persiapans', function (Blueprint $table) {
                $table->text('tugas')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('panitia_event_frekuensi_persiapans')) {
            Schema::table('panitia_event_frekuensi_persiapans', function (Blueprint $table) {
                $table->string('tugas', 255)->nullable()->change();
            });
        }
    }
};
