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
        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->dropColumn('satuan_kuantitas');
            $table->dropColumn('satuan_frekuensi');
            $table->dropColumn('satuan_volume');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->string('satuan_kuantitas');
            $table->string('satuan_frekuensi');
            $table->string('satuan_volume');
        });
    }
};
