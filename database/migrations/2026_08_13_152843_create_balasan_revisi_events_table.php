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
        Schema::create('balasan_revisi_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_revisi_event')->constrained('revisi_events')->onDelete('cascade');
            $table->text('catatan');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('balasan_revisi_events');
    }
};
