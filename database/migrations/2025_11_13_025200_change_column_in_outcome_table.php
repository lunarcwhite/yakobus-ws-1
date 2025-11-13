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
        Schema::table('outcome', function (Blueprint $table) {

            $table->renameColumn('indikator_outcome', 'keterangan');
        });

        Schema::table('outcome', function (Blueprint $table) {

            $table->text('keterangan')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('outcome', function (Blueprint $table) {

            $table->string('keterangan')->change();
        });

        Schema::table('outcome', function (Blueprint $table) {
            $table->renameColumn('keterangan', 'indikator_outcome');
        });
    }
};
