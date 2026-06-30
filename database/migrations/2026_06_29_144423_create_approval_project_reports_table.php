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
        Schema::create('approval_project_report', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->boolean('status_report')->default(1);
            $table->boolean('status_under_review')->default(0);
            $table->dateTime('stamp_waktu_under_review')->nullable();
            $table->integer('status_approved')->default(0);
            $table->dateTime('stamp_waktu_approved')->nullable();
            $table->timestamps();

            $table->foreign('id_program_kerja')
                ->references('id')
                ->on('program_kerja')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_project_report');
    }
};
