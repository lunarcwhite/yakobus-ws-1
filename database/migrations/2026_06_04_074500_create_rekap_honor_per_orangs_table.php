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
        Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
            $table->id();
            $table->integer('bulan');
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama');
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->double('total_honor', 15, 2)->default(0);
            $table->double('dibayarkan', 15, 2)->nullable();
            $table->date('tanggal_dibayarkan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('id_employee')->references('id')->on('employee')->nullOnDelete();
            $table->foreign('id_organization')->references('id')->on('organization')->nullOnDelete();
        });

        Schema::table('pengajuan_honors', function (Blueprint $table) {
            $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable()->after('id');
            $table->foreign('rekap_honor_per_orang_id')->references('id')->on('rekap_honor_per_orangs')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_honors', function (Blueprint $table) {
            $table->dropForeign(['rekap_honor_per_orang_id']);
            $table->dropColumn('rekap_honor_per_orang_id');
        });

        Schema::dropIfExists('rekap_honor_per_orangs');
    }
};
