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
        Schema::create('rincian_kebutuhan_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kebutuhan_event_persiapan')->nullable();
            $table->string('item_kebutuhan')->nullable();
            $table->integer('jumlah')->default(0);
            $table->integer('durasi')->default(0);
            $table->boolean('status_kesiapan')->default(0);
            $table->timestamps();

            $table->foreign('id_kebutuhan_event_persiapan', 'fk_rincian_kebutuhan_persiapan')
                ->references('id')->on('kebutuhan_event_frekuensi_persiapans')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rincian_kebutuhan_event_frekuensi_persiapans');
    }
};
