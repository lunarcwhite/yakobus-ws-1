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
        Schema::table('approval_lpj', function (Blueprint $table) {
            $table->dateTime('stamp_waktu_executive_director')->nullable()->after('stamp_waktu_approved');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_lpj', function (Blueprint $table) {
            $table->dropColumn('stamp_waktu_executive_director');
        });
    }
};
