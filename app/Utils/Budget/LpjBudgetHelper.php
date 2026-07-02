<?php

namespace App\Utils\Budget;

use App\Models\AnggaranProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;

class LpjBudgetHelper
{
    /**
     * Hitung anggaran tersedia untuk frekuensi tertentu, 
     * yaitu total anggaran event dikurangi realisasi dari frekuensi lain.
     */
    public static function calculateAnggaranTersedia(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        $totalAnggaranEvent = (float) AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $owner->id_tanggal_pelaksanaan_kegiatan)
            ->sum('total_budget_line');

        $realisasiLain = (float) RealisasiAnggaran::whereHas('tanggalFrekuensi', function ($q) use ($owner) {
            $q->where('id_tanggal_pelaksanaan_kegiatan', $owner->id_tanggal_pelaksanaan_kegiatan)
              ->where('id', '!=', $owner->id);
        })->sum('total');

        return $totalAnggaranEvent - $realisasiLain;
    }

    /**
     * Hitung total anggaran yang diapprove untuk frekuensi tertentu.
     * Jika event bernilai isSingleTanggal, maka dihitung total keseluruhan pengajuan pencairan anggaran event tersebut.
     */
    public static function calculateTotalAnggaran(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        $parent = $owner->tanggalPelaksanaanKegiatan;

        if ($parent?->frekuensi?->isSingleTanggal()) {
            $transferTotal = (float) $parent->pengajuanPencairanAnggaran()
                ->where('status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                ->whereIn('jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC'])
                ->sum('total_pencairan');

            $diambilTotal = (float) \App\Models\PengajuanAnggaranDiambil::whereHas('pengajuanPencairanAnggaran', function ($q) use ($parent) {
                $q->where('id_tanggal_pelaksanaan_kegiatan', $parent->id);
            })->sum('jumlah_anggaran_yang_diambil');

            return $transferTotal + $diambilTotal;
        }

        $transferTotal = (float) \App\Models\PengajuanPencairanAnggaran::where('id_tgl_frekuensi', $owner->id)
            ->where('status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->whereIn('jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC'])
            ->sum('total_pencairan');

        $diambilTotal = (float) \App\Models\PengajuanAnggaranDiambil::whereHas('pengajuanPencairanAnggaran', function ($q) use ($owner) {
            $q->where('id_tgl_frekuensi', $owner->id);
        })->sum('jumlah_anggaran_yang_diambil');

        return $transferTotal + $diambilTotal;
    }

    /**
     * Hitung sisa budget LPJ (anggaran yang diapprove - realisasi).
     */
    public static function calculateSisaBudgetLPJ(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        $budget_cair = self::calculateTotalAnggaran($owner);
        $total_lpj = $owner->realisasiAnggaran()->sum('total');
        $total_returned = (float) $owner->cashIns()->where('sumber_pengembalian', 'lpj')->sum('jumlah_yang_dikembalikan');
        return max(0.0, $budget_cair - $total_lpj - $total_returned);
    }

    /**
     * Hitung sisa pencairan tunai (Cash) yang belum diambil/dicairkan PIC.
     */
    public static function calculateSisaPencairanBelumDiambil(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        $pencairans = \App\Models\PengajuanPencairanAnggaran::where('id_tgl_frekuensi', $owner->id)
            ->where('jenis_pencairan_anggaran', 'Cash')
            ->where('status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->get();

        $sisa_pencairan = 0.0;
        foreach ($pencairans as $pencairan) {
            $diambil = (float) $pencairan->pengajuanAnggaranDiambil()->sum('jumlah_anggaran_yang_diambil');
            $sisa_pencairan += max(0.0, (float) $pencairan->total_pencairan - $diambil);
        }

        $total_returned = (float) $owner->cashIns()->where('sumber_pengembalian', 'pencairan')->sum('jumlah_yang_dikembalikan');

        return max(0.0, $sisa_pencairan - $total_returned);
    }
}
