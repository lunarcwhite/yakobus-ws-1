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
        Schema::table('daftar_sdm_bukan_panitias', function (Blueprint $table) {
            $table->dropForeign([
                'id_employee'
            ]);
            $table->dropColumn([
                'id_employee',
                'tugas'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daftar_sdm_bukan_panitias', function (Blueprint $table) {
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->foreign('id_employee')->references('id')->on('employee')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('tugas')->nullable();
        });
    }
};
