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
        if (!Schema::hasTable('employee_organization')) {
            Schema::create('employee_organization', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_employee');
                $table->unsignedBigInteger('id_organization');
                $table->timestamps();

                $table->unique(['id_employee', 'id_organization']);
                $table->foreign('id_employee')->references('id')->on('employee')->cascadeOnDelete();
                $table->foreign('id_organization')->references('id')->on('organization')->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_organization');
    }
};
