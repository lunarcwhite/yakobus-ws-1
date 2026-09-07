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
        Schema::create('proker_is_pendalaman_materis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->unique();
            $table->timestamps();

            $table->foreign('id_program_kerja')
                ->references('id')
                ->on('program_kerja')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proker_is_pendalaman_materis');
    }
};
