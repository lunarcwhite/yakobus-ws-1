<?php

namespace App\Utils\Budget;

use App\Models\AnggaranProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\PengajuanAnggaranDiambil;
use App\Enums\StatusApprovalPencairanAnggaran;

class LpjBudgetHelper
{
    // Konstanta untuk menghindari hardcoded string
    const JENIS_TRANSFER = ['Transfer Langsung', 'Transfer PIC'];
    const JENIS_CASH = 'Cash';
    const SUMBER_LPJ = 'lpj';
    const SUMBER_PENCAIRAN = 'pencairan';

    /**
     * Helper untuk menentukan kolom filter dan ID yang sesuai berdasarkan tipe event (single-date vs multi-date).
     */
    private static function getBudgetFilter(TanggalFrekuensiPelaksanaanProject $owner): array
    {
        $parent = $owner->tanggalPelaksanaanKegiatan;

        if ($parent?->frekuensi?->isSingleTanggal()) {
            return ['id_tanggal_pelaksanaan_kegiatan', $parent->id];
        }

        return ['id_tgl_frekuensi', $owner->id];
    }

    /**
     * Hitung total anggaran yang diapprove untuk frekuensi tertentu.
     * Jika event bernilai isSingleTanggal, maka dihitung total keseluruhan pengajuan pencairan anggaran event tersebut.
     */
    public static function calculateTotalAnggaran(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        [$filterColumn, $filterId] = self::getBudgetFilter($owner);

        $transferTotal = (float) PengajuanPencairanAnggaran::where($filterColumn, $filterId)
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->whereIn('jenis_pencairan_anggaran', self::JENIS_TRANSFER)
            ->sum('total_pencairan');

        $diambilTotal = (float) PengajuanAnggaranDiambil::whereHas('pengajuanPencairanAnggaran', function ($q) use ($filterColumn, $filterId) {
            $q->where($filterColumn, $filterId);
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
        $total_returned = (float) $owner->cashIns()->where('sumber_pengembalian', self::SUMBER_LPJ)->sum('jumlah_yang_dikembalikan');
        return max(0.0, $budget_cair - $total_lpj - $total_returned);
    }

    /**
     * Hitung sisa pencairan tunai (Cash) yang belum diambil/dicairkan PIC.
     */
    public static function calculateSisaPencairanBelumDiambil(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        [$filterColumn, $filterId] = self::getBudgetFilter($owner);

        $pencairans = PengajuanPencairanAnggaran::where($filterColumn, $filterId)
            ->where('jenis_pencairan_anggaran', self::JENIS_CASH)
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->get();

        $sisa_pencairan = 0.0;
        foreach ($pencairans as $pencairan) {
            $diambil = (float) $pencairan->pengajuanAnggaranDiambil()->sum('jumlah_anggaran_yang_diambil');
            $sisa_pencairan += max(0.0, (float) $pencairan->total_pencairan - $diambil);
        }

        $total_returned = (float) $owner->cashIns()->where('sumber_pengembalian', self::SUMBER_PENCAIRAN)->sum('jumlah_yang_dikembalikan');

        return max(0.0, $sisa_pencairan - $total_returned);
    }
}
