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
        Schema::create('bi_weekly_dates_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_penjadwalan')->nullable();
            $table->string('hari1')->nullable();
            $table->string('hari2')->nullable();

            $table->foreign('id_tgl_penjadwalan')
                ->references('id')
                ->on('pj_activities')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bi_weekly_dates_events');
    }
};
