<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('honor', function (Blueprint $table) {
            $table->string('link_absensi')->nullable()->after('catatan');
        });
    }

    public function down(): void
    {
        Schema::table('honor', function (Blueprint $table) {
            $table->dropColumn('link_absensi');
        });
    }
};
