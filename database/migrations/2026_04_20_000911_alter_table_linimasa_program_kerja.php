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
            $table->unsignedBigInteger('id_aktivitas_kunci')->nullable()->change();
            $table->string('input_phase')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('linimasa_program_kerjas', function (Blueprint $table) {
            $table->unsignedBigInteger('id_aktivitas_kunci')->change();
            $table->dropColumn('input_phase');
        });
    }
};
