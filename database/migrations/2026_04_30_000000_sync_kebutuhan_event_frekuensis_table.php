<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Schema::dropIfExists('rincian_kebutuhan_event_frekuensis');
        Schema::dropIfExists('kebutuhan_event_frekuensis');

        Schema::create('kebutuhan_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi');
            $table->string('penyedia_kebutuhan');
            $table->date('tanggal_mulai_dibutuhkan')->nullable();
            $table->timestamps();

            $table->foreign('id_tgl_frekuensi')->references('id')->on('tanggal_frekuensi_pelaksanaan_projects')->onDelete('cascade');
        });

        Schema::create('rincian_kebutuhan_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kebutuhan_event');
            $table->text('item_kebutuhan');
            $table->integer('jumlah')->default(1);
            $table->integer('durasi')->default(1);
            $table->timestamps();

            $table->foreign('id_kebutuhan_event')->references('id')->on('kebutuhan_event_frekuensis')->onDelete('cascade');
        });
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Schema::dropIfExists('rincian_kebutuhan_event_frekuensis');
        Schema::dropIfExists('kebutuhan_event_frekuensis');
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }
};
