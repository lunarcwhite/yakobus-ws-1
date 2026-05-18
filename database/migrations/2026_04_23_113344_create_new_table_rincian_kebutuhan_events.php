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
        Schema::create('rincian_kebutuhan_events', function (Blueprint $table) {
            $table->id();
            $table->text('item_kebutuhan')->nullable();
            $table->integer('durasi')->nullable();
            $table->integer('jumlah')->nullable();
            $table->unsignedBigInteger('id_kebutuhan_event')->nullable();
            $table->timestamps();

            $table->foreign('id_kebutuhan_event')->references('id')->on('kebutuhan_events')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rincian_kebutuhan_events');
    }
};
