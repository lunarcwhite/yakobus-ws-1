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
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->foreign('id_tanggal_pelaksanaan_kegiatan')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnDelete()->cascadeOnUpdate();

            $table->dropColumn([
                'status_proposal'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_proposal', function (Blueprint $table) {
            $table->dropForeign([
                'id_tanggal_pelaksanaan_kegiatan'
            ]);

            $table->dropColumn('id_tanggal_pelaksanaan_kegiatan');

            $table->boolean('status_proposal')->default(1);
        });
    }
};
