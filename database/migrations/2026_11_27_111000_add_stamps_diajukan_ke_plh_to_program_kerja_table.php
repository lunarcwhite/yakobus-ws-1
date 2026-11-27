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
            if (! Schema::hasColumn('program_kerja', 'stamps_diajukan_ke_plh')) {
                $table->dateTime('stamps_diajukan_ke_plh')->nullable()->after('stamps_diapprove_kepala_unit');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_kerja', function (Blueprint $table) {
            if (Schema::hasColumn('program_kerja', 'stamps_diajukan_ke_plh')) {
                $table->dropColumn('stamps_diajukan_ke_plh');
            }
        });
    }
};
