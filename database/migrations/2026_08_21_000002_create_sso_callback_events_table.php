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
        Schema::create('sso_callback_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 100)->unique();
            $table->string('event_type', 50)->index(); // ACCOUNT_LINKED, ACCOUNT_UNLINKED, ACCOUNT_SYNCED
            $table->string('payload_hash', 64)->nullable();
            $table->string('status', 30)->default('RECEIVED')->index(); // RECEIVED, PROCESSING, PROCESSED, FAILED
            $table->text('error_message')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sso_callback_events');
    }
};
