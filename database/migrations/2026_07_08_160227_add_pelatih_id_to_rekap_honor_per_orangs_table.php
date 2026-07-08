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
        Schema::table('rekap_honor_per_orangs', function (Blueprint $table) {
            $table->string('pelatih_id')->nullable()->after('id_employee');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rekap_honor_per_orangs', function (Blueprint $table) {
            $table->dropColumn('pelatih_id');
        });
    }
};
