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
        Schema::table('pengajuan_honor', function (Blueprint $table) {
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->onDelete('restrict')->onUpdate('cascade');
            $table->foreign('id_employee')->references('id')->on('employee')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_satuan_frekuensi')->references('id')->on('satuan_frekuensis')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pengajuan_honor')) {
            Schema::table('pengajuan_honor', function (Blueprint $table) {
                $table->dropForeign(['id_program_kerja']);
                $table->dropForeign(['id_employee']);
                $table->dropForeign(['id_satuan_frekuensi']);
            });
        }
    }
};
