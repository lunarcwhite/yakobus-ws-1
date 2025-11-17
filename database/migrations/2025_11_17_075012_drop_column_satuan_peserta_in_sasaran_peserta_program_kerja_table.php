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
        Schema::table('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->dropColumn('satuan_peserta');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->string('satuan_peserta', 50);
        });
    }
};
