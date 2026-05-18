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
        Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->unsignedBigInteger('id_group_cek')->nullable()->after('id');
            $table->foreign('id_group_cek')
                ->references('id')
                ->on('group_ceks')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->dropForeign(['id_group_cek']);
            $table->dropColumn('id_group_cek');
        });
    }
};
