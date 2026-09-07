<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('master_fee_pendalaman_materi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('pm_id');
            $table->string('unit_id');
            $table->string('nama_kegiatan');
            $table->decimal('fee_pertemuan', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['pm_id', 'unit_id']);
            $table->foreign('id_organization')->references('id')->on('organization')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_fee_pendalaman_materi');
    }
};
