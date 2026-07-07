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
            $table->string('api_approval_status')->nullable()->after('monitoring_id');
            $table->text('catatan_reject_api')->nullable()->after('api_approval_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('honor', function (Blueprint $table) {
            $table->dropColumn(['api_approval_status', 'catatan_reject_api']);
        });
    }
};
