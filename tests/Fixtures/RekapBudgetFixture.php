<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/BudgetSyncSchema.php';

function rekapSummaryFixture(): array
{
    $f = \Tests\Feature\Scorecard\budgetSyncFixture();
    $second = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'tanggal_mulai' => '2026-09-28']);
    foreach ([$f['freq']->id => [12, 1085500], $second => [6, 1178000]] as $id => [$status, $amount]) {
        DB::table('approval_lpj')->insert(['id_tgl_frekuensi' => $id, 'status_approved' => $status]);
        DB::table('realisasi_anggarans')->insert(['id_tgl_frekuensi' => $id, 'id_item_anggaran' => $f['lines']['spp']->id_item_anggaran, 'total' => $amount]);
    }
    foreach (['Cash' => 600, 'Transfer Langsung' => 400] as $type => $amount) {
        $id = DB::table('pengajuan_pencairan_anggarans')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'id_tgl_frekuensi' => $f['freq']->id, 'jenis_pencairan_anggaran' => $type, 'status_approval' => 2, 'total_pencairan' => $amount]);
        DB::table('rincian_item_pencairan_anggarans')->insert(['id_pencairan_anggaran' => $id, 'id_anggaran' => $f['lines']['spp']->id, 'jumlah_pengajuan' => $amount]);
        if ($type === 'Cash') {
            DB::table('pengajuan_anggaran_diambil')->insert(['id_pengajuan_pencairan_anggaran' => $id, 'jumlah_anggaran_yang_diambil' => 300]);
        }
    }

    return $f;
}
