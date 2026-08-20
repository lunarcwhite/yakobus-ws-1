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
        Schema::create('sso_linked_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('application_code', 50)->default('WS1');
            $table->string('linked_account_id', 100)->nullable()->index();
            $table->string('issuer')->nullable();
            $table->string('subject', 100)->nullable()->index();
            $table->string('sso_name')->nullable();
            $table->string('sso_email')->nullable()->index();
            $table->string('status', 30)->default('ACTIVE')->index(); // ACTIVE, UNLINKED, SUSPENDED, REVOKED
            $table->timestamp('linked_at')->nullable();
            $table->timestamp('unlinked_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['application_code', 'local_user_id', 'linked_account_id'], 'sso_user_app_link_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sso_linked_accounts');
    }
};
