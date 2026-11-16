<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('system_update_release_imports', function (Blueprint $table) {
            $table->id();
            $table->string('source_key');
            $table->unsignedInteger('source_version');
            $table->string('content_hash', 64);
            $table->foreignId('revision_id')->constrained('system_update_revisions')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['source_key', 'source_version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_update_release_imports');
    }
};
