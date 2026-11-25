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
        Schema::create('sso_notification_pushes', function (Blueprint $table) {
            $table->id();
            $table->string('external_id', 150)->unique();
            $table->string('application_code', 50)->default('WS1');
            $table->string('notification_type', 30);
            $table->unsignedBigInteger('recipient_user_id')->nullable()->index();
            $table->string('payload_hash', 64);
            $table->string('status', 30)->default('PENDING')->index();
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('last_pushed_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->text('last_error')->nullable();
            $table->json('last_response')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sso_notification_pushes');
    }
};
