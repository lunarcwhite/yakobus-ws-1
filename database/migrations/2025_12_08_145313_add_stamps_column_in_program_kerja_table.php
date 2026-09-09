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
        Schema::table('program_kerja', function (Blueprint $table) {
            $table->dateTime('stamps_diajukan')->nullable();
            $table->dateTime('stamps_diapprove_kepala_unit')->nullable();
            $table->dateTime('stamps_diapprove_plh')->nullable();
            $table->dateTime('batas_waktu_diapprove')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_kerja', function (Blueprint $table) {
            $cols = [];
            foreach (['stamps_diajukan', 'stamps_diapprove_kepala_unit', 'stamps_diapprove_plh', 'batas_waktu_diapprove'] as $col) {
                if (Schema::hasColumn('program_kerja', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
