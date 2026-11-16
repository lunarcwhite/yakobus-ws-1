<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_honors', function (Blueprint $table): void {
            $table->boolean('is_alternate')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_honors', fn (Blueprint $table) => $table->dropColumn('is_alternate'));
    }
};
