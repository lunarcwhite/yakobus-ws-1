<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_updates', function (Blueprint $table) {
            $table->id();
            $table->boolean('withdrawn')->default(false);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('system_update_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('system_update_id')->constrained('system_updates')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('status')->index();
            $table->string('title');
            $table->string('category');
            $table->string('module');
            $table->text('summary');
            $table->text('content');
            $table->boolean('important')->default(false);
            $table->boolean('all_roles')->default(false);
            $table->json('roles');
            $table->string('guide_key')->nullable();
            $table->string('feature_key')->nullable();
            $table->boolean('substantive')->default(true);
            $table->timestamp('publish_at');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['system_update_id', 'version']);
        });

        Schema::create('system_update_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('system_update_id')->constrained('system_updates')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('read_generation');
            $table->foreignId('revision_id')->constrained('system_update_revisions');
            $table->timestamp('read_at');
            $table->unique(['system_update_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_update_reads');
        Schema::dropIfExists('system_update_revisions');
        Schema::dropIfExists('system_updates');
    }
};
