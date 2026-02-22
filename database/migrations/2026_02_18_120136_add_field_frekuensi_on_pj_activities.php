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
        Schema::table('pj_activities', function (Blueprint $table) {
            $table->tinyInteger('frekuensi')->nullable();
            $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pj_activities', function (Blueprint $table) {
            $table->dropColumn([
                'frekuensi',
                'pelaksanaan_termasuk_hari_weekend'
            ]);
        });
    }
};
