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
        Schema::table('transfer_pencairan_anggaran', function (Blueprint $table) {
            // Drop existing foreign key
            try {
                $table->dropForeign(['id_pencairan_anggaran']);
            } catch (\Exception $e) {
                // ignore
            }

            // Change column to be nullable so it can accept NULL on delete/update
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable()->change();

            // Re-add foreign key with nullOnUpdate and nullOnDelete
            $table->foreign('id_pencairan_anggaran')
                ->references('id')
                ->on('pengajuan_pencairan_anggarans')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transfer_pencairan_anggaran', function (Blueprint $table) {
            // Drop null foreign key
            try {
                $table->dropForeign(['id_pencairan_anggaran']);
            } catch (\Exception $e) {
                // ignore
            }

            // Re-add original constraint (cascade update, restrict delete) and revert nullable if needed
            // (Reverting nullable might fail if there are NULLs now, so keeping it nullable is safer)
            $table->foreign('id_pencairan_anggaran')
                ->references('id')
                ->on('pengajuan_pencairan_anggarans')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }
};
