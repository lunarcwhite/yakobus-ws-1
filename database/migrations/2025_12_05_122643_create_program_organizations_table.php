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
        Schema::create('program_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });

        Schema::table('program_organization', function (Blueprint $table) {
            $table->foreign('id_program_kerja')->references('id')->on('program_kerja')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_organization')->references('id')->on('organization')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('program_organization');
    }
};
