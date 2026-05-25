<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ekstrakurikulers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_program_kerja')
                ->nullable()
                ->constrained('program_kerja', 'id')
                ->nullOnDelete();

            // Kolom dari API master-ekskur
            $table->string('nama_ekskul')->nullable();
            $table->string('kategori')->nullable();
            $table->boolean('is_wajib')->nullable();
            $table->boolean('is_pilihan_1')->nullable();
            $table->boolean('is_pilihan_2')->nullable();
            $table->string('tempat_pelaksanaan')->nullable();
            $table->integer('kuota')->nullable();
            $table->integer('minimal_kuota')->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->nullable();

            // Kolom tambahan
            $table->float('fee_pertemuan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ekstrakurikulers');
    }
};
