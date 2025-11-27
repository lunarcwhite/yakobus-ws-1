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
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->dropColumn('id_satuan_kuantitas');
            $table->dropColumn('id_satuan_frekuensi');
            $table->dropColumn('id_satuan_volume');
        });
    }
};
