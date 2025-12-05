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
        // 1. Foreign keys for pj_activities
        Schema::table('pj_activities', function (Blueprint $table) {
            $table->foreign('kategori')
                ->references('id')
                ->on('pj_categories')
                ->cascadeOnDelete()->cascadeOnUpdate();

            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('created_by')->references('id')->on('organization')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // 2. Foreign keys for pj_activity_units
        Schema::table('pj_activity_units', function (Blueprint $table) {
            $table->foreign('activity_id')
                ->references('id')
                ->on('pj_activities')
                ->cascadeOnDelete()->cascadeOnUpdate();

            $table->foreign('unit_id')->references('id')->on('organization')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // 3. Foreign keys for pj_activity_approvals
        Schema::table('pj_activity_approvals', function (Blueprint $table) {
            $table->foreign('activity_id')
                ->references('id')
                ->on('pj_activities')
                ->cascadeOnDelete()->cascadeOnUpdate();

            $table->foreign('unit_id')->references('id')->on('organization')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pj_table_constraints');
    }
};
