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
        Schema::table('program_kerja_investasis', function (Blueprint $table) {
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_kerja_investasis', function (Blueprint $table) {
            $table->dropForeign([
                'id_program_kerja'
            ]);
        });
    }
};
