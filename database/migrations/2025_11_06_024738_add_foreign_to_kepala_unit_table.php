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
        Schema::table('kepala_unit', function (Blueprint $table) {
            $table->foreign('id_organization')
                ->references('id')
                ->on('organization')
                ->onUpdate('cascade')
                ->onDelete('restrict');
            $table->foreign('id_employee')
                ->references('id')
                ->on('employee')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kepala_unit', function (Blueprint $table) {
            $table->dropForeign(['id_organization']);
            $table->dropForeign(['id_employee']);
        });
    }
};
