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
        Schema::table('panitia_event_frekuensis', function (Blueprint $table) {
            $table->text('tugas')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('panitia_event_frekuensis', function (Blueprint $table) {
            $table->string('tugas')->nullable(false)->change();
        });
    }
};
