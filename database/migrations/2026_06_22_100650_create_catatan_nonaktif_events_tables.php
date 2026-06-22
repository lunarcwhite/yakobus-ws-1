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
        Schema::create('catatan_nonaktif_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->text('catatan');
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('id_tanggal_pelaksanaan_kegiatan', 'cne_tpk_foreign')
                ->references('id')
                ->on('tanggal_pelaksanaan_kegiatan')
                ->onDelete('cascade');

            $table->foreign('created_by', 'cne_user_foreign')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });

        Schema::create('balasan_catatan_nonaktif_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_catatan_nonaktif_event');
            $table->text('catatan');
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('id_catatan_nonaktif_event', 'bcne_cne_foreign')
                ->references('id')
                ->on('catatan_nonaktif_events')
                ->onDelete('cascade');

            $table->foreign('created_by', 'bcne_user_foreign')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('balasan_catatan_nonaktif_events');
        Schema::dropIfExists('catatan_nonaktif_events');
    }
};
