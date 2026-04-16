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
        Schema::dropIfExists('tugas_panitia_program_kerjas');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('tugas_panitia_program_kerjas', function (Blueprint $table) {
            $table->string('tugas');
        });
    }
};
