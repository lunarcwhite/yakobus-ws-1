<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_ins', function (Blueprint $table) {
            $table->string('no_lpj')->nullable()->after('sumber_pengembalian');
        });
    }

    public function down(): void
    {
        Schema::table('cash_ins', function (Blueprint $table) {
            $table->dropColumn('no_lpj');
        });
    }
};
