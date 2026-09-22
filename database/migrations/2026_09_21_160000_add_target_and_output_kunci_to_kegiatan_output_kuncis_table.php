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
        Schema::table('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->string('target')->nullable()->after('id_output_outcome');
            $table->text('output_kunci')->nullable()->after('target');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->dropColumn(['target', 'output_kunci']);
        });
    }
};
