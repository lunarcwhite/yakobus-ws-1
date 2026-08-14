<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_fee_bina_prestasi_akademik', function (Blueprint $table) {
            $table->id();
            $table->string('bp_id');
            $table->string('unit_id');
            $table->string('nama_kegiatan');
            $table->decimal('fee_pertemuan', 15, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['bp_id', 'unit_id']);
        });

        Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table) {
            $table->id();
            $table->string('monitoring_id')->unique();
            $table->string('bp_id');
            $table->string('bp_kelas_id')->nullable();
            $table->string('unit_api_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('pelatih_id')->nullable();
            $table->string('nama_pelatih')->nullable();
            $table->string('nama_kegiatan');
            $table->string('nama_kelas')->nullable();
            $table->date('tanggal_pertemuan');
            $table->string('bulan');
            $table->decimal('fee', 15, 2);
            $table->string('link_absensi')->nullable();
            $table->string('api_approval_status')->nullable();
            $table->text('catatan_reject_api')->nullable();
            $table->timestamps();
            $table->index(['pelatih_id', 'tanggal_pertemuan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('honor_bina_prestasi_akademik');
        Schema::dropIfExists('master_fee_bina_prestasi_akademik');
    }
};
