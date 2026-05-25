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
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('nis')->unique()->nullable();
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('nama_rombongan_belajar'); // Representing "Kelas" from Excel (e.g., X-1)
            
            // Relational fields
            $table->foreignId('id_organization')->constrained('organization');
            $table->foreignId('id_kelas')->constrained('kelas'); // Representing "Tingkat" from Excel
            $table->foreignId('id_employee')->nullable()->constrained('employee'); // Wali Kelas
            $table->foreignId('id_tahun_pelajaran')->constrained('tahun_pelajaran');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('siswas');
    }
};
