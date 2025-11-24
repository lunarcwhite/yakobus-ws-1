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
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bulan_pelaporan_lpj');
            $table->boolean('status_lpj')->default(1);
            $table->boolean('status_under_review')->default(0);
            $table->dateTime('stamp_waktu_under_review')->nullable();
            $table->boolean('status_approved')->default(0);
            $table->dateTime('stamp_waktu_approved')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_lpj');
    }
};
