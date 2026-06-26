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
        Schema::create('penggunaan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->string('jenis_pembayaran')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->double('kuantitas')->nullable();
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->double('frekuensi')->default(1);
            $table->unsignedBigInteger('id_satuan_frekuensi')->default(1);
            $table->double('volume')->nullable();
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->double('harga_satuan')->nullable();
            $table->double('jumlah')->nullable();
            $table->timestamps();

            $table->foreign('id_tanggal_frekuensi_pelaksanaan_project', 'fk_penggunaan_anggaran_tgl_frek_proj')
                ->references('id')
                ->on('tanggal_frekuensi_pelaksanaan_projects')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_item_anggaran')
                ->references('id')
                ->on('item_anggaran')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_satuan_kuantitas')
                ->references('id')
                ->on('satuan_kuantitas')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_satuan_frekuensi')
                ->references('id')
                ->on('satuan_frekuensis')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_satuan_volume')
                ->references('id')
                ->on('satuan_volumes')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penggunaan_anggarans');
    }
};

