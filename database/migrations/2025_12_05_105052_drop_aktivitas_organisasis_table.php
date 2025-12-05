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
        Schema::dropIfExists('aktivitas_organisasi');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Schema::create('aktivitas_organisasi', function (Blueprint $table) {
        //     $table->id();
        //     $table->unsignedBigInteger('id_aktivitas');
        //     $table->unsignedBigInteger('id_organization');
        //     $table->timestamps();
        // });

        // Schema::table('aktivitas_organisasi', function (Blueprint $table) {
        //     $table->foreign('id_aktivitas')->references('id')->on('pj_activities')->cascadeOnDelete()->cascadeOnUpdate();
        //     $table->foreign('id_organization')->references('id')->on('organization')->cascadeOnDelete()->cascadeOnUpdate();
        // });
    }
};
