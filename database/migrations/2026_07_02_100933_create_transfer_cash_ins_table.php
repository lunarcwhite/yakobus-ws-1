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
        Schema::create('transfer_cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_cash_in')->unique();
            $table->string('rekening_tujuan');
            $table->date('tanggal_transfer');
            $table->string('bukti_transfer');
            $table->timestamps();

            $table->foreign('id_cash_in', 'fk_transfer_cash_ins_cash_in')
                ->references('id')
                ->on('cash_ins')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfer_cash_ins');
    }
};
