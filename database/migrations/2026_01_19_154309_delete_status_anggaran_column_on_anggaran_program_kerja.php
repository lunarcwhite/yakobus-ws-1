<?php

use App\Models\StatusCatatan;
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
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->dropColumn([
                'jenis_pembayaran',
                'status_anggaran'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('anggaran_program_kerja', function (Blueprint $table) {
            $table->string('jenis_pembayaran', 100)->nullable();
            $table->char('status_anggaran', 1)->default(1);
        });
    }
};
