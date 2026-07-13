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
        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->json('detail_pertemuan')->nullable()->after('nama_employee');
            $table->float('anggaran_per_pertemuan')->nullable()->after('detail_pertemuan');
            $table->date('tanggal')->nullable()->after('anggaran_per_pertemuan');
            $table->time('jam_mulai')->nullable()->after('tanggal');
            $table->time('jam_selesai')->nullable()->after('jam_mulai');
        });

        // Migrate existing data
        $records = DB::table('rincian_honor')->get();
        foreach ($records as $record) {
            if ($record->tanggal_mulai) {
                $detail = [
                    [
                        'tanggal' => $record->tanggal_mulai,
                        'jam_mulai' => '08:00',
                        'jam_selesai' => '10:00',
                    ]
                ];
                DB::table('rincian_honor')->where('id', $record->id)->update([
                    'tanggal' => $record->tanggal_mulai,
                    'anggaran_per_pertemuan' => $record->jumlah_honor,
                    'detail_pertemuan' => json_encode($detail),
                ]);
            }
        }

        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->dropColumn(['tanggal_mulai', 'tanggal_selesai']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->date('tanggal_mulai')->nullable()->after('nama_employee');
            $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
        });

        // Restore data if possible
        $records = DB::table('rincian_honor')->get();
        foreach ($records as $record) {
            if ($record->tanggal) {
                DB::table('rincian_honor')->where('id', $record->id)->update([
                    'tanggal_mulai' => $record->tanggal,
                    'tanggal_selesai' => $record->tanggal,
                ]);
            }
        }

        Schema::table('rincian_honor', function (Blueprint $table) {
            $table->dropColumn(['detail_pertemuan', 'anggaran_per_pertemuan', 'tanggal', 'jam_mulai', 'jam_selesai']);
        });
    }
};
