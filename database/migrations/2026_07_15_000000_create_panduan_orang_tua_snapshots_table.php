<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('panduan_orang_tua_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('panduan_orang_tua_id')
                ->constrained('panduan_orang_tua')
                ->cascadeOnDelete();
            $table->longText('konten_json');
            $table->string('label');
            $table->string('tipe', 20)->default('manual');
            $table->timestamps();

            $table->index(['panduan_orang_tua_id', 'created_at'], 'po_snapshots_draft_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panduan_orang_tua_snapshots');
    }
};
