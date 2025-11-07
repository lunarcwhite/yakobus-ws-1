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
        Schema::table('aktor', function (Blueprint $table) {
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->cascadeOnDelete();
            $table->foreign('id_employee')->references('id')->on('employee')->cascadeOnDelete();
            $table->foreign('id_darci')->references('id')->on('darci')->cascadeOnDelete();
            $table->foreign('id_peran')->references('id')->on('peran')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aktor', function (Blueprint $table) {
            $table->dropForeign(['id_program_kerja']);
            $table->dropForeign(['id_employee']);
            $table->dropForeign(['id_darci']);
            $table->dropForeign(['id_peran']);
        });
    }
};
