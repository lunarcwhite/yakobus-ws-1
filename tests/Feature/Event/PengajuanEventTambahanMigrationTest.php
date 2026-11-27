<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    foreach (['users', 'program_kerja', 'tanggal_pelaksanaan_kegiatan', 'item_anggaran', 'sumber_danas'] as $name) {
        Schema::create($name, fn (Blueprint $table) => $table->id());
    }
    (require database_path('migrations/2026_11_12_130000_create_pengajuan_event_tambahan_tables.php'))->up();
});

test('pengajuan without budget can retain audit history after soft deletion', function () {
    DB::table('users')->insert(['id' => 1]);
    DB::table('program_kerja')->insert(['id' => 1]);
    $id = DB::table('pengajuan_event_tambahan')->insertGetId([
        'id_program_kerja' => 1, 'created_by' => 1, 'status' => 'draf',
        'data_event' => json_encode(['nama_kegiatan' => 'Event tambahan']),
        'tanpa_anggaran' => true,
    ]);
    DB::table('pengajuan_event_tambahan_riwayat')->insert([
        'pengajuan_event_tambahan_id' => $id, 'actor_id' => 1, 'aksi' => 'hapus',
        'status_sesudah' => 'draf', 'version' => 1, 'snapshot' => '{}', 'created_at' => now(),
    ]);
    DB::table('pengajuan_event_tambahan')->where('id', $id)->update(['deleted_at' => now()]);

    expect(DB::table('pengajuan_event_tambahan_anggaran')->where('pengajuan_event_tambahan_id', $id)->count())->toBe(0)
        ->and(DB::table('pengajuan_event_tambahan_riwayat')->where('pengajuan_event_tambahan_id', $id)->count())->toBe(1)
        ->and(DB::table('pengajuan_event_tambahan')->where('id', $id)->value('deleted_at'))->not->toBeNull();
});

test('one operational event cannot be linked to two submissions', function () {
    DB::table('users')->insert(['id' => 1]);
    DB::table('program_kerja')->insert(['id' => 1]);
    DB::table('tanggal_pelaksanaan_kegiatan')->insert(['id' => 1]);
    $row = ['id_program_kerja' => 1, 'created_by' => 1, 'status' => 'disetujui', 'data_event' => '{}', 'id_tanggal_pelaksanaan_kegiatan' => 1];
    DB::table('pengajuan_event_tambahan')->insert($row);
    DB::table('pengajuan_event_tambahan')->insert($row);
})->throws(\Illuminate\Database\QueryException::class);

test('removing an event preserves its submission and audit history', function () {
    DB::statement('PRAGMA foreign_keys = ON');
    DB::table('users')->insert(['id' => 1]);
    DB::table('program_kerja')->insert(['id' => 1]);
    DB::table('tanggal_pelaksanaan_kegiatan')->insert(['id' => 1]);
    $id = DB::table('pengajuan_event_tambahan')->insertGetId([
        'id_program_kerja' => 1, 'created_by' => 1, 'status' => 'disetujui',
        'data_event' => '{"nama_kegiatan":"Event tambahan"}', 'id_tanggal_pelaksanaan_kegiatan' => 1,
    ]);
    DB::table('pengajuan_event_tambahan_riwayat')->insert([
        'pengajuan_event_tambahan_id' => $id, 'actor_id' => 1, 'aksi' => 'setujui',
        'status_sesudah' => 'disetujui', 'version' => 1, 'snapshot' => '{}', 'created_at' => now(),
    ]);
    DB::table('tanggal_pelaksanaan_kegiatan')->where('id', 1)->delete();

    expect(DB::table('pengajuan_event_tambahan')->where('id', $id)->value('id_tanggal_pelaksanaan_kegiatan'))->toBeNull()
        ->and(DB::table('pengajuan_event_tambahan_riwayat')->where('pengajuan_event_tambahan_id', $id)->count())->toBe(1);
});
