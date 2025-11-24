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
        Schema::create('aktor_panitia_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_program_kerja');
            $table->unsignedBigInteger('id_employee');
            $table->string('sumber')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aktor_panitia_program_kerjas');
    }
};
