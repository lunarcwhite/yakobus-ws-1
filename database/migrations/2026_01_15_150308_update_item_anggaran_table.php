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
        Schema::table('item_anggaran', function (Blueprint $table) {
            $table->string('satuan_item_anggaran')->nullable();
            $table->integer('volume_durasi')->nullable();
            $table->string(column: 'satuan_durasi')->nullable();
            $table->float('budget_item_anggaran')->nullable();
            $table->boolean('isEditable')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('item_anggaran', function (Blueprint $table) {
            $table->dropColumn([
                'satuan_item_anggaran',
                'volume_durasi',
                'satuan_durasi',
                'budget_item_anggaran',
                'isEditable'
            ]);
        });
    }
};
