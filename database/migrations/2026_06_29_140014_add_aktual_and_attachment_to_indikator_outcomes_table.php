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
        Schema::table('indikator_outcomes', function (Blueprint $table) {
            $table->text('aktual')->nullable()->after('indikator_outcome');
            $table->string('attachment')->nullable()->after('aktual');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('indikator_outcomes', function (Blueprint $table) {
            $table->dropColumn(['aktual', 'attachment']);
        });
    }
};
