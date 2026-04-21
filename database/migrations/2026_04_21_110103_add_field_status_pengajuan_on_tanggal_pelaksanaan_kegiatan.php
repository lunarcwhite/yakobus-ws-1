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
        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->timestamp('stamp_diapprove_keuangan')->nullable();
            $table->tinyInteger('status_approval_anggaran')->nullable();
            $table->tinyInteger('status_approval_event')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->dropColumn([
                'stamp_diapprove_keuangan',
                'status_approval_anggaran',
                'status_approval_event'
            ]);
        });
    }
};
