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
        Schema::create('revisi_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_approval_proposal')->constrained('approval_proposal')->onDelete('cascade');
            $table->text('keterangan_revisi');
            $table->foreignId('id_user')->constrained('users')->onDelete('cascade');
            $table->tinyInteger('status_revisi')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('revisi_events');
    }
};
