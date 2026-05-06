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
        Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->dropForeign(['id_program_kerja']); // Drop foreign key first if it exists
            $table->dropColumn(['id_program_kerja', 'jumlah_pengajuan_pencairan_anggaran']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->decimal('jumlah_pengajuan_pencairan_anggaran', 15, 2)->default(0);

            $table->foreign('id_program_kerja')
                ->references('id')
                ->on('program_kerja')
                ->onDelete('cascade');
        });
    }
};
