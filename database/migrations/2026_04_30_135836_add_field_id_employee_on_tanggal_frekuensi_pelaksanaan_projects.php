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
        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('lokasi_kegiatan')->nullable();

            $table->foreign('id_employee')->references('id')->on('employee')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->dropForeign([
                'id_employee'
            ]);

            $table->dropColumn([
                'id_employee',
                'lokasi_kegiatan'
            ]);
        });
    }
};
