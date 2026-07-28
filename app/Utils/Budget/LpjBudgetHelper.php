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

    /**
     * Sinkronisasi pengajuan pencairan anggaran jenis Transfer yang sudah DIAPPROVE_FINANCE ke RealisasiAnggaran (LPJ).
     */
    public static function syncTransferToRealisasi(PengajuanPencairanAnggaran $pengajuan): void
    {
        $isTransfer = in_array($pengajuan->jenis_pencairan_anggaran, self::JENIS_TRANSFER);
        $isApproved = $pengajuan->status_approval === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE;

        // Jika bukan transfer atau tidak approved, hapus data realisasi yang pernah di-sync dari pengajuan ini
        if (!$isTransfer || !$isApproved) {
            RealisasiAnggaran::where('id_pencairan_anggaran', $pengajuan->id)->delete();
            return;
        }

        // Tentukan id_tgl_frekuensi sasaran
        $tglFrekuensiId = $pengajuan->id_tgl_frekuensi;
        if (!$tglFrekuensiId && $pengajuan->id_tanggal_pelaksanaan_kegiatan) {
            $tglFrekuensiId = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $pengajuan->id_tanggal_pelaksanaan_kegiatan)
                ->value('id');
        }

        if (!$tglFrekuensiId) {
            return;
        }

        $rincianItems = $pengajuan->rincianItemPencairanAnggaran()->with('anggaranProgramKerja')->get();

        if ($rincianItems->isEmpty()) {
            RealisasiAnggaran::where('id_pencairan_anggaran', $pengajuan->id)->delete();
            return;
        }

        $processedRealisasiIds = [];

        foreach ($rincianItems as $rincian) {
            $apk = $rincian->anggaranProgramKerja;
            if (!$apk || !$apk->id_item_anggaran) {
                continue;
            }

            $q1 = $apk->q1_kuantitas ?? 1;
            $q2 = $apk->q2_frekuensi ?? 1;
            $q3 = $apk->q3_volume ?? 1;
            $totalQty = ($q1 * $q2 * $q3) > 0 ? ($q1 * $q2 * $q3) : 1;

            $totalAmount = (float) $rincian->jumlah_pengajuan;
            $hargaSatuan = $totalAmount / $totalQty;
            $keterangan = $rincian->keterangan ?: ($apk->keterangan ?: $pengajuan->keterangan_kebutuhan_anggaran);

            // Cari atau buat RealisasiAnggaran untuk item & pencairan ini
            $realisasi = RealisasiAnggaran::firstOrNew([
                'id_pencairan_anggaran' => $pengajuan->id,
                'id_item_anggaran' => $apk->id_item_anggaran,
            ]);

            $realisasi->fill([
                'id_tgl_frekuensi' => $tglFrekuensiId,
                'keterangan' => $keterangan,
                'q1_kuantitas' => $q1,
                'id_satuan_kuantitas' => $apk->id_satuan_kuantitas,
                'q2_frekuensi' => $q2,
                'id_satuan_frekuensi' => $apk->id_satuan_frekuensi,
                'q3_volume' => $q3,
                'id_satuan_volume' => $apk->id_satuan_volume,
                'harga_satuan' => $hargaSatuan,
                'total' => $totalAmount,
            ]);

            $realisasi->save();
            $processedRealisasiIds[] = $realisasi->id;
        }

        // Hapus data realisasi dari pengajuan ini yang sudah tidak ada di rincian items
        RealisasiAnggaran::where('id_pencairan_anggaran', $pengajuan->id)
            ->whereNotIn('id', $processedRealisasiIds)
            ->delete();
    }

    /**
     * Sinkronisasi ulang seluruh pengajuan transfer yang sudah diapprove sebelumnya ke LPJ.
     */
    public static function syncAllExistingApprovedTransfers(): int
    {
        $approvedTransfers = PengajuanPencairanAnggaran::where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->whereIn('jenis_pencairan_anggaran', self::JENIS_TRANSFER)
            ->get();

        foreach ($approvedTransfers as $pencairan) {
            self::syncTransferToRealisasi($pencairan);
        }

        return $approvedTransfers->count();
    }
}
