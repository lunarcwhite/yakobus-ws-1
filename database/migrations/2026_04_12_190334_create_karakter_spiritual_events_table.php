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
        Schema::create('karakter_spiritual_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_tujuan_karakter_spiritual')->nullable();
            $table->timestamps();

            $table->foreign('id_tgl_event')->references('id')->on('tanggal_pelaksanaan_kegiatan')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('id_tujuan_karakter_spiritual')->references('id')->on('tujuan_karakter_spirituals')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('karakter_spiritual_events');
    }
};
