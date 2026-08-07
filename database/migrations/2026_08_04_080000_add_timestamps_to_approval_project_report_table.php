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
        Schema::table('approval_project_report', function (Blueprint $table) {
            $table->dateTime('stamp_waktu_diajukan')->nullable();
            $table->dateTime('stamp_waktu_diapprove_kepala_unit')->nullable();
            $table->dateTime('stamp_waktu_rejected_kepala_unit')->nullable();
            $table->dateTime('stamp_waktu_diajukan_ke_plh')->nullable();
            $table->dateTime('stamp_waktu_diapprove_plh')->nullable();
            $table->dateTime('stamp_waktu_rejected_plh')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_project_report', function (Blueprint $table) {
            $table->dropColumn([
                'stamp_waktu_diajukan',
                'stamp_waktu_diapprove_kepala_unit',
                'stamp_waktu_rejected_kepala_unit',
                'stamp_waktu_diajukan_ke_plh',
                'stamp_waktu_diapprove_plh',
                'stamp_waktu_rejected_plh',
            ]);
        });
    }
};
