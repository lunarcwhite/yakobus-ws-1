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
        Schema::table('linimasa_program_kerjas', function (Blueprint $table) {
            $table->text('output')->nullable();
            $table->date('aktual_selesai')->nullable();
            $table->string('url_file')->nullable();
            $table->boolean('status')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();

            $table->foreign('id_tanggal_pelaksanaan_kegiatan')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('linimasa_program_kerjas', function (Blueprint $table) {
            $table->dropForeign([
                'id_tanggal_pelaksanaan_kegiatan'
            ]);
            $table->dropColumn([
                'output',
                'aktual_selesai',
                'url_file',
                'status',
                'id_tanggal_pelaksanaan_kegiatan'
            ]);
        });
    }
};
