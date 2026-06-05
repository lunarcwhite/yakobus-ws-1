<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Drop existing view rekap_honors
        DB::statement("DROP VIEW IF EXISTS rekap_honors");

        // 2. Create pengajuan_honors table
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('honorable_id');
            $table->string('honorable_type');
            $table->string('bulan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('unit')->nullable();
            $table->string('kegiatan')->nullable();
            $table->double('fee', 15, 2)->default(0);
            $table->boolean('transport')->default(0);
            $table->double('total_amount', 15, 2)->default(0);
            $table->unsignedTinyInteger('status_approval')->default(0);
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->text('catatan')->nullable();
            $table->string('source')->nullable();
            $table->timestamps();

            $table->index(['honorable_id', 'honorable_type']);
        });

        // 3. Drop columns from honor table (HonorEkskur)
        Schema::table('honor', function (Blueprint $table) {
            $table->dropColumn([
                'status_approval',
                'submitted_at',
                'approved_at',
                'rejected_at',
                'transport',
                'catatan',
            ]);
        });

        // 4. Drop columns from rincian_honor table (HonorNonEkskur)
        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->dropColumn([
                'status_approval',
                'submitted_at',
                'approved_at',
                'rejected_at',
                'transport',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->unsignedTinyInteger('status_approval')->default(0);
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->boolean('transport')->default(0);
        });

        Schema::table('honor', function (Blueprint $table) {
            $table->unsignedTinyInteger('status_approval')->default(0);
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->boolean('transport')->default(0);
            $table->text('catatan')->nullable();
        });

        Schema::dropIfExists('pengajuan_honors');
    }
};
