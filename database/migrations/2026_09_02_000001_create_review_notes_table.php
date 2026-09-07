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
        Schema::create('review_notes', function (Blueprint $table) {
            $table->id();
            $table->morphs('notable'); // notable_type, notable_id
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('review_notes')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('section')->nullable()->index();
            $table->string('type')->default('revision_reject')->index();
            $table->string('status')->default('open')->index();
            $table->boolean('is_unread')->default(true)->index();
            $table->text('note');
            $table->json('attachments')->nullable();
            $table->foreignId('user_id')
                ->constrained('users')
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
        Schema::dropIfExists('review_notes');
    }
};
