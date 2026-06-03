<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->boolean('transport')->default(false)->after('jumlah_honor');
        });
    }

    public function down(): void
    {
        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->dropColumn('transport');
        });
    }
};
