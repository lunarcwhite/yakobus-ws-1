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
        if (Schema::hasTable('rincian_kebutuhan_event_frekuensi_persiapans')) {
            Schema::table('rincian_kebutuhan_event_frekuensi_persiapans', function (Blueprint $table) {
                $table->text('item_kebutuhan')->nullable()->change();
            });
        }

        if (Schema::hasTable('rincian_kebutuhan_anggarans')) {
            Schema::table('rincian_kebutuhan_anggarans', function (Blueprint $table) {
                $table->text('item_kebutuhan')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('rincian_kebutuhan_event_frekuensi_persiapans')) {
            Schema::table('rincian_kebutuhan_event_frekuensi_persiapans', function (Blueprint $table) {
                $table->string('item_kebutuhan', 255)->nullable()->change();
            });
        }

        if (Schema::hasTable('rincian_kebutuhan_anggarans')) {
            Schema::table('rincian_kebutuhan_anggarans', function (Blueprint $table) {
                $table->string('item_kebutuhan', 255)->nullable()->change();
            });
        }
    }
};
