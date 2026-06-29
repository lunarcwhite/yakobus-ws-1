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
        Schema::create('catatan_realisasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_realisasi_anggaran');
            $table->text('catatan');
            $table->unsignedBigInteger('created_by');
            $table->tinyInteger('status')->default(1);
            $table->timestamps();

            $table->foreign('id_realisasi_anggaran')
                ->references('id')
                ->on('realisasi_anggarans')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('balasan_catatan_realisasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_catatan_realisasi');
            $table->text('catatan');
            $table->unsignedBigInteger('created_by');
            $table->tinyInteger('status')->default(1);
            $table->timestamps();

            $table->foreign('id_catatan_realisasi')
                ->references('id')
                ->on('catatan_realisasis')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('balasan_catatan_realisasis');
        Schema::dropIfExists('catatan_realisasis');
    }
};
