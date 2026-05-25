<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->string('bulan');
            $table->string('kegiatan');
            $table->foreignId('id_tanggal_pelaksanaan_kegiatan')
                ->constrained('tanggal_pelaksanaan_kegiatan')
                ->cascadeOnDelete();
            $table->foreignId('id_employee')
                ->constrained('employee')
                ->cascadeOnDelete();
            $table->string('nama_employee');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->float('jumlah_honor');
            $table->string('keterangan')->nullable();
            $table->string('bukti')->nullable();
            $table->unsignedTinyInteger('status_approval')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rincian_honor');
    }
};
