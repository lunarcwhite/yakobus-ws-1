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
        Schema::table('honor', function (Blueprint $table) {
            $table->unsignedTinyInteger('status_approval')->default(0)->after('id_organization');
            $table->timestamp('submitted_at')->nullable()->after('status_approval');
            $table->timestamp('approved_at')->nullable()->after('submitted_at');
            $table->timestamp('rejected_at')->nullable()->after('approved_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('honor', function (Blueprint $table) {
            $table->dropColumn(['status_approval', 'submitted_at', 'approved_at', 'rejected_at']);
        });
    }
};
