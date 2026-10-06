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
        if (Schema::hasTable('tujuan_event_frekuensis')) {
            Schema::table('tujuan_event_frekuensis', function (Blueprint $table) {
                $table->text('target')->nullable()->change();
                $table->text('aktual')->nullable()->change();
            });
        }

        if (Schema::hasTable('tujuan_events')) {
            Schema::table('tujuan_events', function (Blueprint $table) {
                $table->text('target')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('tujuan_event_frekuensis')) {
            Schema::table('tujuan_event_frekuensis', function (Blueprint $table) {
                $table->string('target', 255)->nullable()->change();
                $table->string('aktual', 255)->nullable()->change();
            });
        }

        if (Schema::hasTable('tujuan_events')) {
            Schema::table('tujuan_events', function (Blueprint $table) {
                $table->string('target', 255)->nullable()->change();
            });
        }
    }
};
