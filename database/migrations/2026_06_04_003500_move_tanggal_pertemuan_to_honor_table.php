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
            $table->text('tanggal_pertemuan')->nullable();
        });

        Schema::dropIfExists('pertemuan_honor');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('pertemuan_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_honor');
            $table->date('tanggal_pertemuan');
            $table->timestamps();
        });

        Schema::table('honor', function (Blueprint $table) {
            $table->dropColumn('tanggal_pertemuan');
        });
    }
};
