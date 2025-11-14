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
        Schema::table('bulan_pelaporan_lpj', function (Blueprint $table) {
            $table->string('bulan_pelaporan')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bulan_pelaporan_lpj', function (Blueprint $table) {
            //
        });
    }
};
