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
        Schema::create('mpp_teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization');
            $table->integer('school_year_id');
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->string('employee_name')->nullable();
            $table->unsignedBigInteger('job_position_id')->nullable();
            $table->string('job_position_name')->nullable();
            $table->boolean('is_vacant')->default(false);
            $table->string('employee_main_branch')->nullable();
            $table->unsignedBigInteger('employee_main_branch_id')->nullable();
            $table->json('mpp_structurals')->nullable();
            $table->json('mpp_pickets')->nullable();
            $table->json('mpp_non_teachers')->nullable();
            $table->timestamps();

            $table->foreign('id_organization')->references('id')->on('organization')->onUpdate('cascade')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mpp_teacher_assignments');
    }
};
