<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Truncate existing data to prevent foreign key violation on schema change
        DB::table('exclude_project_from_calculate_jps')->truncate();

        try {
            Schema::table('exclude_project_from_calculate_jps', function (Blueprint $table) {
                $table->dropForeign(['id_program_kerja']);
            });
        } catch (\Exception $e) {
            // already dropped or doesn't exist
        }

        Schema::table('exclude_project_from_calculate_jps', function (Blueprint $table) {
            if (Schema::hasColumn('exclude_project_from_calculate_jps', 'id_program_kerja')) {
                $table->dropColumn('id_program_kerja');
            }

            // Add new column id_tanggal_pelaksanaan_kegiatan pointing to tanggal_pelaksanaan_kegiatan if not exists
            if (!Schema::hasColumn('exclude_project_from_calculate_jps', 'id_tanggal_pelaksanaan_kegiatan')) {
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->after('id');
                $table->foreign('id_tanggal_pelaksanaan_kegiatan', 'fk_exclude_project_tgl_pelaksanaan')
                    ->references('id')
                    ->on('tanggal_pelaksanaan_kegiatan')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
            }

            // Add new column custom_jp default 1 if not exists
            if (!Schema::hasColumn('exclude_project_from_calculate_jps', 'custom_jp')) {
                $table->integer('custom_jp')->default(1)->after('id_tanggal_pelaksanaan_kegiatan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exclude_project_from_calculate_jps', function (Blueprint $table) {
            // Drop new columns and foreign key
            $table->dropForeign('fk_exclude_project_tgl_pelaksanaan');
            $table->dropColumn(['id_tanggal_pelaksanaan_kegiatan', 'custom_jp']);

            // Re-add old column and foreign key
            $table->unsignedBigInteger('id_program_kerja')->after('id');
            $table->foreign('id_program_kerja')
                ->references('id')
                ->on('program_kerja')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }
};
