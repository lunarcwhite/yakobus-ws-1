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
        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->string('lokasi_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->foreign('id_employee')->references('id')->on('employee')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->dropForeign([
                'id_employee'
            ]);
            $table->dropColumn([
                'lokasi_kegiatan',
                'id_employee'
            ]);
        });
    }
};
