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
        Schema::create('rincian_kebutuhan_event', function (Blueprint $table) {
            $table->id();
            $table->string('item_kebutuhan')->nullable();
            $table->date('tanggal_mulai_dibutuhkan')->nullable();
            $table->date('tanggal_selesai_dibutuhkan')->nullable();
            $table->integer('jumlah')->nullable();
            $table->unsignedBigInteger('id_kebutuhan_event')->nullable();
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->unsignedBigInteger('id_klasifikasi_kebutuhan')->nullable();
            $table->timestamps();

            $table->foreign('id_kebutuhan_event')->references('id')->on('kebutuhan_event_frekuensis')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_satuan_kuantitas')->references('id')->on('satuan_kuantitas')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_klasifikasi_kebutuhan')->references('id')->on('klasifikasi_kebutuhans')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rincian_kebutuhan_event_frekuensis');
    }
};
