<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('honor', function (Blueprint $table) {

            $table->dropForeign(['id_program_kerja']);
            $table->dropForeign(['id_employee']);

            $table->unsignedBigInteger('id_program_kerja')->nullable()->change();
            $table->unsignedBigInteger('id_employee')->nullable()->change();

            $table->foreign('id_program_kerja')
                ->references('id')
                ->on('program_kerja')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_employee')
                ->references('id')
                ->on('employee')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('honor', function (Blueprint $table) {

            $table->dropForeign(['id_program_kerja']);
            $table->dropForeign(['id_employee']);

            $table->unsignedBigInteger('id_program_kerja')->nullable(false)->change();
            $table->unsignedBigInteger('id_employee')->nullable(false)->change();

            $table->foreign('id_program_kerja')
                ->references('id')
                ->on('program_kerja')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_employee')
                ->references('id')
                ->on('employee')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }
};
