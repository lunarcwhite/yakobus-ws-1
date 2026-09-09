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
        Schema::table('pertemuan_honor', function (Blueprint $table) {
            $table->foreign('id_honor')->references('id')->on('honor')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pertemuan_honor')) {
            $foreignKeys = collect(Schema::getForeignKeys('pertemuan_honor'))->pluck('name')->all();
            if (in_array('pertemuan_honor_id_honor_foreign', $foreignKeys)) {
                Schema::table('pertemuan_honor', function (Blueprint $table) {
                    $table->dropForeign(['id_honor']);
                });
            }
        }
    }
};
