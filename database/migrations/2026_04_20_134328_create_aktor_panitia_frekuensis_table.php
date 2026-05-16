<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use phpDocumentor\Reflection\Types\Nullable;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('aktor_panitia_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_panitia_frekuensi_event')->nullable();
            $table->string('sumber')->nullable();
            $table->timestamps();

            $table->foreign('id_employee')->references('id')->on('employee')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_panitia_frekuensi_event')->references('id')->on('panitia_event_frekuensis')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aktor_panitia_frekuensis');
    }
};
