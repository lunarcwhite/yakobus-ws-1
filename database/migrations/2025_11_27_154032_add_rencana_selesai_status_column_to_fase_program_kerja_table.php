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
        Schema::table('fase_program_kerja', function (Blueprint $table) {
            $table->date('rencana_mulai')->nullable();
            $table->date('rencana_selesai')->nullable();
            $table->date('aktual_selesai')->nullable();
            $table->boolean('status')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fase_program_kerja', function (Blueprint $table) {
            $table->dropColumn([
                'rencana_mulai',
                'rencana_selesai',
                'aktual_selesai',
                'status'
            ]);
        });
    }
};
