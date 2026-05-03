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
        Schema::create('aktor_panitia_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_frekuensi_persiapan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('sumber')->nullable();
            $table->timestamps();

            $table->foreign('id_panitia_frekuensi_persiapan', 'fk_aktor_panitia_persiapan')
                ->references('id')->on('panitia_event_frekuensi_persiapans')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_employee')->references('id')->on('employee')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aktor_panitia_frekuensi_persiapans');
    }
};
