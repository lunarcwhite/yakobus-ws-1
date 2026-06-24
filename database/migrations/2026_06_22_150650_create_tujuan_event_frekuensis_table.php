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
        Schema::create('tujuan_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->string('target')->nullable();
            $table->text('tujuan_event')->nullable();
            $table->string('aktual')->nullable();
            $table->string('attachment')->nullable();
            $table->timestamps();

            $table->foreign('id_tgl_event_frekuensi')->references('id')->on('tanggal_frekuensi_pelaksanaan_projects')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tujuan_event_frekuensis');
    }
};
