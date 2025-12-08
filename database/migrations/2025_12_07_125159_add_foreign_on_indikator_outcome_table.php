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
        Schema::table('indikator_outcomes', function (Blueprint $table) {
            $table->foreign('id_outcome')->references('id')->on('outcome')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('indikator_outcomes', function (Blueprint $table) {
            $table->dropForeign([
                'id_outcome'
            ]);
        });
    }
};
