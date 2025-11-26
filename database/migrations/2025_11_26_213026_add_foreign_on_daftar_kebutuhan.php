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
        Schema::table('daftar_kebutuhans', function (Blueprint $table) {
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_klasifikasi_kebutuhan')->references('id')->on('klasifikasi_kebutuhans')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_penyedia_kebutuhan')->references('id')->on('penyedia_kebutuhans')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_satuan_kuantitas')->references('id')->on('satuan_kuantitas')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daftar_kebutuhans', function (Blueprint $table) {
            $table->dropForeign(['id_program_kerja']);
            $table->dropForeign(['id_klasifikasi_kebutuhan']);
            $table->dropForeign(['id_penyedia_kebutuhan']);
            $table->dropForeign(['id_satuan_kuantitas']);
        });
    }
};
