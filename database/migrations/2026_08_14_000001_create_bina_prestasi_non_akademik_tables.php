<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('master_fee_bina_prestasi_non_akademik', function (Blueprint $t) {
            $t->id(); $t->string('bpn_id'); $t->string('unit_id'); $t->string('nama_kegiatan');
            $t->decimal('fee_pertemuan', 15, 2); $t->boolean('is_active')->default(true); $t->timestamps();
            $t->unique(['bpn_id', 'unit_id']);
        });
        Schema::create('honor_bina_prestasi_non_akademik', function (Blueprint $t) {
            $t->id(); $t->string('monitoring_id')->unique(); $t->string('bpn_id'); $t->string('unit_api_id')->nullable();
            $t->unsignedBigInteger('id_organization')->nullable(); $t->unsignedBigInteger('id_employee')->nullable();
            $t->string('pelatih_id')->nullable(); $t->string('nama_pelatih')->nullable(); $t->string('nama_kegiatan');
            $t->string('nama_kelas')->nullable(); $t->date('tanggal_pertemuan'); $t->string('bulan');
            $t->decimal('fee', 15, 2); $t->string('link_absensi')->nullable(); $t->string('api_approval_status')->nullable();
            $t->text('catatan_reject_api')->nullable(); $t->timestamps();
            $t->index(['pelatih_id', 'tanggal_pertemuan'], 'idx_honor_bpn_pelatih_tgl');
        });
    }
    public function down(): void { Schema::dropIfExists('honor_bina_prestasi_non_akademik'); Schema::dropIfExists('master_fee_bina_prestasi_non_akademik'); }
};
