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
        Schema::table('tugas_panitia_program_kerjas', function (Blueprint $table) {
            $table->foreign('id_panitia_program_kerja')->references('id')->on('panitia_program_kerjas')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('tugas_panitia_program_kerjas') && Schema::hasColumn('tugas_panitia_program_kerjas', 'id_panitia_program_kerja')) {
            Schema::table('tugas_panitia_program_kerjas', function (Blueprint $table) {
                try {
                    $table->dropForeign([
                        'id_panitia_program_kerja'
                    ]);
                } catch (\Throwable $e) {}
            });
        }
    }
};
