<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return function (): void {
    $tables = [
        'tahun_pelajaran' => ['tahun_pelajaran:string', 'is_active:boolean'],
        'organization' => ['nama_organization:string', 'is_active:boolean'],
        'users' => ['name:string', 'email:string', 'password:string', 'email_verified_at:timestamp'],
        'roles' => ['name:string', 'guard_name:string'],
        'permissions' => ['name:string', 'guard_name:string'],
        'model_has_roles' => ['role_id:integer', 'model_type:string', 'model_id:integer'],
        'role_has_permissions' => ['role_id:integer', 'permission_id:integer'],
        'model_has_permissions' => ['permission_id:integer', 'model_type:string', 'model_id:integer'],
        'user_organization' => ['id_user:integer', 'id_organization:integer'],
        'program_kerja' => ['nama_program_kerja:string', 'id_tahun_pelajaran:integer', 'id_organization:integer', 'status_approval:integer', 'deleted_at:timestamp'],
        'program_kerja_investasis' => ['id_program_kerja:integer'],
        'tanggal_pelaksanaan_kegiatan' => ['id_program_kerja:integer', 'nama_kegiatan:string', 'is_active:integer', 'id_employee:integer'],
        'tanggal_frekuensi_pelaksanaan_projects' => ['id_tanggal_pelaksanaan_kegiatan:integer'],
        'anggaran_program_kerja' => ['id_program_kerja:integer', 'id_tanggal_pelaksanaan_kegiatan:integer', 'total_budget_line:decimal', 'keterangan:string', 'id_sumber_dana:integer'],
        'approval_proposal' => ['id_tanggal_pelaksanaan_kegiatan:integer', 'status_approved:integer'],
        'pengajuan_pencairan_anggarans' => ['id_tanggal_pelaksanaan_kegiatan:integer', 'id_tgl_frekuensi:integer', 'total_pencairan:decimal', 'status_approval:integer', 'jenis_pencairan_anggaran:string', 'keterangan_kebutuhan_anggaran:string'],
        'rincian_item_pencairan_anggarans' => ['id_pencairan_anggaran:integer', 'id_anggaran:integer', 'jumlah_pengajuan:decimal'],
        'pengajuan_anggaran_diambil' => ['id_pengajuan_pencairan_anggaran:integer', 'jumlah_anggaran_yang_diambil:decimal', 'tanggal_diambil:date'],
        'transfer_pencairan_anggaran' => ['id_pencairan_anggaran:integer'],
        'pengajuan_anggaran_transfer' => ['id_transfer_pencairan_anggaran:integer', 'tanggal_pembayaran:date'],
        'rincian_honor' => ['id_tanggal_pelaksanaan_kegiatan:integer'],
        'honor' => ['id_program_kerja:integer'],
        'pengajuan_honors' => ['rekap_honor_per_orang_id:integer', 'honorable_type:string', 'honorable_id:integer', 'id_organization:integer', 'bulan:string', 'tahun:integer', 'total_amount:decimal', 'status_approval:integer', 'nama_employee:string', 'kegiatan:string', 'source:string'],
        'rekap_honor_per_orangs' => ['dibayarkan:decimal', 'tanggal_dibayarkan:date'],
        'employee' => ['user_id:integer'],
        'aktor' => ['id_program_kerja:integer', 'id_employee:integer', 'id_peran:integer'],
        'peran' => ['peran:string', 'slug:string'],
    ];
    foreach ($tables as $name => $columns) {
        Schema::create($name, function (Blueprint $table) use ($columns) {
            $table->id();
            foreach ($columns as $column) {
                [$field, $type] = explode(':', $column);
                ($type === 'decimal' ? $table->decimal($field, 18, 5) : $table->{$type}($field))->nullable();
            }
            $table->timestamps();
        });
    }
    DB::table('tahun_pelajaran')->insert([
        ['id' => 1, 'tahun_pelajaran' => '2026/2027', 'is_active' => true],
        ['id' => 2, 'tahun_pelajaran' => '2025/2026', 'is_active' => false],
    ]);
    DB::table('organization')->insert([['id' => 1, 'nama_organization' => 'SD', 'is_active' => true], ['id' => 2, 'nama_organization' => 'SMP', 'is_active' => true]]);
    DB::table('users')->insert(['id' => 1, 'name' => 'Finance', 'email' => 'finance@example.test', 'password' => bcrypt('password')]);
    DB::table('roles')->insert([['id' => 1, 'name' => 'SUPER_ADMIN', 'guard_name' => 'web'], ['id' => 2, 'name' => 'KEPALA_UNIT', 'guard_name' => 'web'], ['id' => 3, 'name' => 'PIC_EVENT', 'guard_name' => 'web']]);
    DB::table('model_has_roles')->insert(['role_id' => 1, 'model_type' => \App\Models\User::class, 'model_id' => 1]);
    DB::table('user_organization')->insert(['id_user' => 1, 'id_organization' => 1]);
    DB::table('program_kerja')->insert([
        ['id' => 1, 'nama_program_kerja' => 'Project Investasi SD', 'id_tahun_pelajaran' => 1, 'id_organization' => 1, 'status_approval' => 6],
        ['id' => 2, 'nama_program_kerja' => 'Project Reguler SMP', 'id_tahun_pelajaran' => 1, 'id_organization' => 2, 'status_approval' => 6],
        ['id' => 3, 'nama_program_kerja' => 'Project Historis SD', 'id_tahun_pelajaran' => 2, 'id_organization' => 1, 'status_approval' => 6],
    ]);
    DB::table('program_kerja_investasis')->insert([['id_program_kerja' => 1], ['id_program_kerja' => 1]]);
    DB::table('tanggal_pelaksanaan_kegiatan')->insert([
        ['id' => 1, 'id_program_kerja' => 1, 'nama_kegiatan' => 'Event SD', 'is_active' => 1],
        ['id' => 2, 'id_program_kerja' => 2, 'nama_kegiatan' => 'Event SMP', 'is_active' => 1],
        ['id' => 3, 'id_program_kerja' => 3, 'nama_kegiatan' => 'Event Historis', 'is_active' => 1],
    ]);
    DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert(['id' => 1, 'id_tanggal_pelaksanaan_kegiatan' => 1]);
    DB::table('anggaran_program_kerja')->insert([
        ['id' => 1, 'id_program_kerja' => 1, 'id_tanggal_pelaksanaan_kegiatan' => 1, 'total_budget_line' => 1000, 'id_sumber_dana' => 2],
        ['id' => 2, 'id_program_kerja' => 2, 'id_tanggal_pelaksanaan_kegiatan' => 2, 'total_budget_line' => 2000, 'id_sumber_dana' => 1],
        ['id' => 3, 'id_program_kerja' => 3, 'id_tanggal_pelaksanaan_kegiatan' => 3, 'total_budget_line' => 3000, 'id_sumber_dana' => 1],
    ]);
    DB::table('approval_proposal')->insert(['id_tanggal_pelaksanaan_kegiatan' => 1, 'status_approved' => 1]);
    DB::table('pengajuan_pencairan_anggarans')->insert([
        ['id' => 1, 'id_tanggal_pelaksanaan_kegiatan' => 1, 'id_tgl_frekuensi' => 1, 'total_pencairan' => 600, 'status_approval' => 2, 'jenis_pencairan_anggaran' => 'Cash', 'keterangan_kebutuhan_anggaran' => 'Cash bertahap'],
        ['id' => 2, 'id_tanggal_pelaksanaan_kegiatan' => 1, 'id_tgl_frekuensi' => null, 'total_pencairan' => 300, 'status_approval' => 2, 'jenis_pencairan_anggaran' => 'Transfer PIC', 'keterangan_kebutuhan_anggaran' => 'Transfer belum dibayar'],
        ['id' => 3, 'id_tanggal_pelaksanaan_kegiatan' => 1, 'id_tgl_frekuensi' => null, 'total_pencairan' => 100, 'status_approval' => 3, 'jenis_pencairan_anggaran' => 'Transfer Langsung', 'keterangan_kebutuhan_anggaran' => 'Pengajuan ditolak'],
        ['id' => 4, 'id_tanggal_pelaksanaan_kegiatan' => 2, 'id_tgl_frekuensi' => null, 'total_pencairan' => 700, 'status_approval' => 1, 'jenis_pencairan_anggaran' => 'Transfer Langsung', 'keterangan_kebutuhan_anggaran' => 'Menunggu Finance'],
        ['id' => 5, 'id_tanggal_pelaksanaan_kegiatan' => 3, 'id_tgl_frekuensi' => null, 'total_pencairan' => 500, 'status_approval' => 0, 'jenis_pencairan_anggaran' => 'Cash', 'keterangan_kebutuhan_anggaran' => 'Historis Draft'],
    ]);
    foreach ([1 => [1, 600], 2 => [1, 300], 3 => [1, 100], 4 => [2, 700], 5 => [3, 500]] as $id => [$budget, $amount]) {
        DB::table('rincian_item_pencairan_anggarans')->insert(['id' => $id, 'id_pencairan_anggaran' => $id, 'id_anggaran' => $budget, 'jumlah_pengajuan' => $amount]);
    }
    DB::table('pengajuan_anggaran_diambil')->insert([
        ['id_pengajuan_pencairan_anggaran' => 1, 'jumlah_anggaran_yang_diambil' => 100, 'tanggal_diambil' => '2026-10-01'],
        ['id_pengajuan_pencairan_anggaran' => 1, 'jumlah_anggaran_yang_diambil' => 150, 'tanggal_diambil' => '2026-10-02'],
    ]);
    DB::table('transfer_pencairan_anggaran')->insert(['id' => 1, 'id_pencairan_anggaran' => 2]);
    DB::table('pengajuan_anggaran_transfer')->insert(['id_transfer_pencairan_anggaran' => 1, 'tanggal_pembayaran' => null]);
    DB::table('rincian_honor')->insert([['id' => 1, 'id_tanggal_pelaksanaan_kegiatan' => 1], ['id' => 2, 'id_tanggal_pelaksanaan_kegiatan' => 2]]);
    DB::table('rekap_honor_per_orangs')->insert(['id' => 1, 'dibayarkan' => 500, 'tanggal_dibayarkan' => '2026-10-03']);
    DB::table('pengajuan_honors')->insert([
        ['id' => 1, 'rekap_honor_per_orang_id' => 1, 'honorable_type' => \App\Models\HonorNonEkskur::class, 'honorable_id' => 1, 'id_organization' => 1, 'bulan' => '10', 'tahun' => 2026, 'total_amount' => 600, 'status_approval' => 2, 'nama_employee' => 'Guru Bersama', 'source' => 'Non-Ekskur'],
        ['id' => 2, 'rekap_honor_per_orang_id' => 1, 'honorable_type' => \App\Models\HonorNonEkskur::class, 'honorable_id' => 2, 'id_organization' => 2, 'bulan' => '10', 'tahun' => 2026, 'total_amount' => 400, 'status_approval' => 1, 'nama_employee' => 'Guru Bersama', 'source' => 'Non-Ekskur'],
    ]);
};
