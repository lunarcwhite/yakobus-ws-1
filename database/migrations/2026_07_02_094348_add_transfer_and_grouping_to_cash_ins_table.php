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
        Schema::table('cash_ins', function (Blueprint $table) {
            $table->string('rekening_tujuan')->nullable();
            $table->date('tanggal_transfer')->nullable();
            $table->string('bukti_transfer')->nullable();
            $table->unsignedBigInteger('id_bukti_penerimaan')->nullable();

            $table->foreign('id_bukti_penerimaan', 'fk_cash_ins_bukti_penerimaan')
                ->references('id')
                ->on('bukti_penerimaans')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cash_ins', function (Blueprint $table) {
            $table->dropForeign('fk_cash_ins_bukti_penerimaan');
            $table->dropColumn(['rekening_tujuan', 'tanggal_transfer', 'bukti_transfer', 'id_bukti_penerimaan']);
        });
    }
};
