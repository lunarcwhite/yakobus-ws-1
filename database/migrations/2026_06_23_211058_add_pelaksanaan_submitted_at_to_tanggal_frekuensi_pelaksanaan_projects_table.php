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
        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->timestamp('pelaksanaan_submitted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->dropColumn('pelaksanaan_submitted_at');
        });
    }
};
