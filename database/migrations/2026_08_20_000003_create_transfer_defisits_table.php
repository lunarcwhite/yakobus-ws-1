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
        Schema::create('transfer_defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_defisit')->unique();
            $table->string('nama_bank')->nullable();
            $table->string('atas_nama')->nullable();
            $table->string('rekening_tujuan')->nullable();
            $table->date('tanggal_transfer')->nullable();
            $table->string('bukti_transfer')->nullable();
            $table->timestamps();

            $table->foreign('id_defisit', 'fk_transfer_defisits_defisit')
                ->references('id')
                ->on('defisits')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfer_defisits');
    }
};
