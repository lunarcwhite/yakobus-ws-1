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
        Schema::table('honor', function (Blueprint $table) {
            $table->string('nama_program_api')->nullable();
            $table->string('guru_pendukung_api')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('honor', function (Blueprint $table) {
            $table->dropColumn('nama_program_api');
            $table->dropColumn('guru_pendukung_api');
            $table->dropColumn('id_organization');

        });
    }
};
