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
        Schema::create('pengajuan_anggaran_transfer', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_transfer_pencairan_anggaran');
            $table->date('tanggal_pembayaran')->nullable();
            $table->string('bank_sumber')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_anggaran_transfer');
    }
};
