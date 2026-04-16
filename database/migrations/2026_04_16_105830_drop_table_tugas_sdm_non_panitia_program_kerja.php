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
        Schema::dropIfExists('tugas_sdm_non_panitias');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('tugas_sdm_non_panitias', function (Blueprint $table) {
            $table->string('tugas');
        });
    }
};
