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
        Schema::create('ekstrakurikuler_ws4', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization');
            $table->unsignedBigInteger('extracurricular_id');
            $table->string('extracurricular_name');
            $table->integer('total_class');
            $table->integer('school_year_id');
            $table->timestamps();

            $table->foreign('id_organization')->references('id')->on('organization')->onUpdate('cascade')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ekstrakurikuler_ws4');
    }
};
