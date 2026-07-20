<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel tracking export background (queue job).
     * Menyimpan status generate file export per user agar bisa auto-poll
     * dan di-download ulang selama file belum di-cleanup.
     */
    public function up(): void
    {
        Schema::create('exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->string('type')->default('jadwal_pelaksanaan');
            $table->string('file_name');
            $table->string('file_path')->nullable();
            $table->string('status')->default('pending'); // pending|completed|failed|notified
            $table->text('error')->nullable();
            $table->text('serialized_query')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['id_user', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exports');
    }
};
