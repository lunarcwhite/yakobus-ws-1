<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catatan_rincian_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_rincian_honor');
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->integer('status')->default(1);
            $table->timestamps();

            $table->foreign('id_rincian_honor', 'fk_catatan_rincian_honor_id')
                ->references('id')->on('rincian_honor')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('created_by')
                ->references('id')->on('users')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catatan_rincian_honors');
    }
};
