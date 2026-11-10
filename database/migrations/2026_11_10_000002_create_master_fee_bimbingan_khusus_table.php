<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_fee_bimbingan_khusus', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('id_organization')->constrained('organization');
            $table->string('nama_kegiatan');
            $table->decimal('fee_pertemuan', 18, 5)->default(0);
            $table->decimal('fee_alternate', 18, 5)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_fee_bimbingan_khusus');
    }
};
