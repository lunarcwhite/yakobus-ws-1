<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->string('bulan')->nullable();
            $table->string('kegiatan');
            $table->foreignId('id_tanggal_pelaksanaan_kegiatan')
                ->nullable()
                ->constrained('tanggal_pelaksanaan_kegiatan')
                ->cascadeOnDelete()->nullable();
            $table->foreignId('id_employee')
                ->nullable()
                ->constrained('employee')
                ->cascadeOnDelete();
            $table->string('nama_employee')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->float('jumlah_honor')->nullable();
            $table->string('keterangan')->nullable()->nullable();
            $table->string('bukti')->nullable()->nullable();
            $table->unsignedTinyInteger('status_approval')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rincian_honor');
    }
};
