<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('honor_bimbingan_khusus', function (Blueprint $table) {
            $table->id();
            $table->string('monitoring_id')->nullable()->index();
            $table->string('binsus_id');
            $table->string('binsus_kelas_id')->nullable();
            $table->string('unit_api_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('pelatih_id')->nullable()->index();
            $table->string('nama_pelatih')->nullable();
            $table->string('jenis_pelatih')->nullable();
            $table->string('nama_kegiatan');
            $table->string('nama_kelas')->nullable();
            $table->date('tanggal_pertemuan')->nullable();
            $table->string('bulan')->nullable();
            $table->decimal('fee', 15, 2)->default(0);
            $table->string('link_absensi')->nullable();
            $table->string('api_approval_status')->nullable();
            $table->text('catatan_reject_api')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->timestamps();

            $table->foreign('id_organization')->references('id')->on('organization')->nullOnDelete();
            $table->foreign('id_employee')->references('id')->on('employee')->nullOnDelete();
            $table->index(['pelatih_id', 'tanggal_pertemuan'], 'idx_honor_binsus_pelatih_tgl');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('honor_bimbingan_khusus');
    }
};
