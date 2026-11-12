<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->boolean('is_event_tambahan')->default(false);
        });
        Schema::create('pengajuan_event_tambahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_program_kerja')->constrained('program_kerja')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unique('id_tanggal_pelaksanaan_kegiatan', 'event_tambahan_event_unique');
            $table->foreign('id_tanggal_pelaksanaan_kegiatan', 'event_tambahan_event_fk')->references('id')->on('tanggal_pelaksanaan_kegiatan')->nullOnDelete();
            $table->string('status')->index();
            $table->unsignedInteger('version')->default(1);
            $table->json('data_event');
            $table->boolean('tanpa_anggaran')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['id_program_kerja', 'status']);
        });

        Schema::create('pengajuan_event_tambahan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_event_tambahan_id');
            $table->foreign('pengajuan_event_tambahan_id', 'event_tambahan_budget_request_fk')->references('id')->on('pengajuan_event_tambahan')->restrictOnDelete();
            $table->foreignId('id_item_anggaran')->constrained('item_anggaran')->restrictOnDelete();
            $table->foreignId('id_sumber_dana')->nullable()->constrained('sumber_danas')->restrictOnDelete();
            $table->text('keterangan')->nullable();
            $table->integer('q1_kuantitas');
            $table->bigInteger('id_satuan_kuantitas')->nullable();
            $table->integer('q2_frekuensi');
            $table->bigInteger('id_satuan_frekuensi')->nullable();
            $table->integer('q3_volume');
            $table->bigInteger('id_satuan_volume')->nullable();
            $table->decimal('harga_satuan', 18, 5);
            $table->decimal('total_budget_line', 18, 5);
            $table->timestamps();
        });

        Schema::create('pengajuan_event_tambahan_riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_event_tambahan_id');
            $table->foreign('pengajuan_event_tambahan_id', 'event_tambahan_history_request_fk')->references('id')->on('pengajuan_event_tambahan')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('aksi');
            $table->string('status_sebelum')->nullable();
            $table->string('status_sesudah');
            $table->text('catatan')->nullable();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_event_tambahan_riwayat');
        Schema::dropIfExists('pengajuan_event_tambahan_anggaran');
        Schema::dropIfExists('pengajuan_event_tambahan');
        Schema::table('tanggal_pelaksanaan_kegiatan', fn (Blueprint $table) => $table->dropColumn('is_event_tambahan'));
    }
};
