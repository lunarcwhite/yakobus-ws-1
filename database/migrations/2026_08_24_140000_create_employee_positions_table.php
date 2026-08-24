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
        if (!Schema::hasTable('employee_positions')) {
            Schema::create('employee_positions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_employee')->index();
                $table->unsignedBigInteger('ws4_position_id')->nullable()->index();
                $table->unsignedBigInteger('job_position_id')->nullable();
                $table->string('job_code')->nullable();
                $table->string('job_name')->nullable();
                $table->string('job_type')->nullable()->index();
                $table->unsignedBigInteger('job_level_id')->nullable();
                $table->string('job_level_name')->nullable();
                $table->unsignedBigInteger('school_year_id')->nullable();
                $table->string('school_year_name')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('branch_name')->nullable();
                $table->string('mpp_status')->nullable();
                $table->string('status')->default('Aktif');
                $table->string('definitive_status')->nullable();
                $table->string('direct_supervisor')->nullable();
                $table->string('appointment_base')->nullable();
                $table->string('sk_document_no')->nullable();
                $table->string('change_reason')->nullable();
                $table->integer('assignment_percentage')->default(100);
                $table->boolean('is_additional')->default(false)->index();
                $table->date('effective_start')->nullable();
                $table->date('effective_end')->nullable();
                $table->text('position_notes')->nullable();
                $table->timestamps();

                $table->foreign('id_employee')
                    ->references('id')
                    ->on('employee')
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_positions');
    }
};
