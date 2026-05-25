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
        Schema::table('transfer_pencairan_anggaran', function (Blueprint $table) {
            $table->string('invoice_pembayaran')->nullable()->after('no_rekening');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transfer_pencairan_anggaran', function (Blueprint $table) {
            $table->dropColumn('invoice_pembayaran');
        });
    }
};
