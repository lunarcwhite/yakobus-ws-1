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
        Schema::dropIfExists('daftar_kebutuhans');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('daftar_kebutuhans', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }
};
