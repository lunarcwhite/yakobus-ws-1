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
        Schema::table('aktor_panitia_program_kerjas', function (Blueprint $table) {
            $table->foreign('id_panitia_program_kerja')->references('id')->on('panitia_program_kerjas')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_employee')->references('id')->on('employee')->onDelete('cascade')->onUpdate('cascade');    
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aktor_panitia_program_kerjas', function (Blueprint $table) {
            $table->dropForeign(['id_panitia_program_kerja']);
            $table->dropForeign(['id_employee']);
        });
    }
};
