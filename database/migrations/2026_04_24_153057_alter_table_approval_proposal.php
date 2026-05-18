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
        Schema::table('approval_proposal', function (Blueprint $table) {
            $table->timestamp('stamp_diapprove_kepala_unit')->nullable();
            $table->timestamp('stamp_diajukan_ke_kepala_unit')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_proposal', function (Blueprint $table) {
            $table->dropColumn('stamp_diajukan_ke_kepala_unit');
            $table->dropColumn('stamp_diapprove_kepala_unit');
        });
    }
};
