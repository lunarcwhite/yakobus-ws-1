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
        Schema::table('penjadwalan_efektif', function (Blueprint $table) {
            $table
                ->foreign('id_unit', 'penjadwalan_efektif_organization_foreign')
                ->references(['id'])->on('organization')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penjadwalan_efektif', function (Blueprint $table) {
            $table->dropForeign('penjadwalan_efektif_organization_foreign');
        });
    }
};
