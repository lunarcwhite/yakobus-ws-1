<?php

namespace App\Utils\Budget;

use App\Models\AnggaranProgramKerja;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Models\RealisasiAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\ProgramKerja;
use App\Enums\JenisPengembalian;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;

class LpjBudgetHelper
{
    // Konstanta untuk menghindari hardcoded string
    const JENIS_TRANSFER = ['Transfer Langsung', 'Transfer PIC'];
    const JENIS_CASH = 'Cash';
    const SUMBER_LPJ = 'lpj';
    const SUMBER_PENCAIRAN = 'pencairan';
    const SUMBER_MANUAL = 'manual';
    const SUMBER_DEFISIT = 'lpj';
    const SUMBER_DEFISIT_REIMBURSE = 'reimburse';

    /**
     * Helper untuk menentukan kolom filter dan ID yang sesuai berdasarkan tipe event (single-date vs multi-date).
     */
    private static function getBudgetFilter(TanggalFrekuensiPelaksanaanProject $owner): array
    {
        $parent = $owner->tanggalPelaksanaanKegiatan;
        $frekuensi = StatusFrekuensi::fromValue($parent?->frekuensi);

        if ($frekuensi?->isSingleTanggal()) {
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
        return array_sum(self::calculateAnggaranBreakdown($owner));
    }

    /**
     * Total anggaran satu program kerja untuk Project Report.
     * Event single-tanggal dihitung sekali per induk (filter budget-nya per induk),
     * event multi-tanggal dihitung per frekuensi/periode. Kunci dedup memakai
     * filter yang sama dengan getBudgetFilter().
     */
    public static function calculateTotalAnggaranProgramKerja(ProgramKerja $programKerja): float
    {
        $total = 0.0;
        $seen = [];

        $frequencies = $programKerja->tanggalFrekuensiPelaksanaanProject()
            ->with('tanggalPelaksanaanKegiatan')
            ->get();

        foreach ($frequencies as $frekuensi) {
            [$filterColumn, $filterId] = self::getBudgetFilter($frekuensi);
            $key = $filterColumn . ':' . $filterId;

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $total += self::calculateTotalAnggaran($frekuensi);
        }

        return $total;
    }

    /**
     * Evaluasi gate Project Report: seluruh kewajiban LPJ wajib approved penuh
     * (DIAPPROVE_EXECUTIVE_DIRECTOR). Event single-tanggal (termasuk frekuensi
     * null) = 1 kewajiban per event; multi-tanggal = 1 kewajiban per frekuensi.
     * Event tanpa frekuensi dan Program Kerja tanpa event tidak memenuhi gate.
     *
     * @return array{complete: bool, total: int, approved: int, blockers: array<int, array{event_id: mixed, event_name: mixed, pending: int}>}
     */
    public static function evaluateProgramKerjaLpjCompletion(ProgramKerja $programKerja): array
    {
        if (! $programKerja->relationLoaded('tanggalPelaksanaanKegiatan')) {
            $programKerja->load('tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.approvalLpj');
        }

        $total = 0;
        $approved = 0;
        $blockers = [];

        foreach ($programKerja->tanggalPelaksanaanKegiatan as $event) {
            $frequencies = $event->tanggalFrekuensiPelaksanaanProject;

            if ($frequencies->isEmpty()) {
                $total++;
                $blockers[] = ['event_id' => $event->id, 'event_name' => $event->nama_kegiatan, 'pending' => 1];
                continue;
            }

            if (StatusFrekuensi::isSingleTanggalValue($event->frekuensi)) {
                $total++;
                $isApproved = $frequencies->contains(
                    fn ($frekuensi) => $frekuensi->approvalLpj?->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR
                );

                if ($isApproved) {
                    $approved++;
                } else {
                    $blockers[] = ['event_id' => $event->id, 'event_name' => $event->nama_kegiatan, 'pending' => 1];
                }
                continue;
            }

            $pending = 0;
            foreach ($frequencies as $frekuensi) {
                $total++;
                if ($frekuensi->approvalLpj?->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR) {
                    $approved++;
                } else {
                    $pending++;
                }
            }

            if ($pending > 0) {
                $blockers[] = ['event_id' => $event->id, 'event_name' => $event->nama_kegiatan, 'pending' => $pending];
            }
        }

        return [
            'complete' => $blockers === [] && $total > 0,
            'total' => $total,
            'approved' => $approved,
            'blockers' => $blockers,
        ];
    }

    /** Cash diambil dan transfer disetujui sesuai kontrak total anggaran LPJ. */
    public static function calculateAnggaranBreakdown(TanggalFrekuensiPelaksanaanProject $owner): array
    {
        [$filterColumn, $filterId] = self::getBudgetFilter($owner);

        $transferTotal = (float) PengajuanPencairanAnggaran::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->where($filterColumn, $filterId)
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->whereIn('jenis_pencairan_anggaran', self::JENIS_TRANSFER)
            ->sum('total_pencairan');

        $diambilTotal = (float) PengajuanAnggaranDiambil::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->whereHas('pengajuanPencairanAnggaran', function ($q) use ($filterColumn, $filterId) {
                $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                    ->where($filterColumn, $filterId);
            })->sum('jumlah_anggaran_yang_diambil');

        return ['cash' => $diambilTotal, 'transfer' => $transferTotal];
    }

    /**
     * Hitung sisa budget LPJ (anggaran yang diapprove - realisasi).
     */
    public static function calculateSisaBudgetLPJ(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        $budget_cair = self::calculateTotalAnggaran($owner);

        $realisasiQuery = $owner->realisasiAnggaran();
        if ($realisasiQuery instanceof \Illuminate\Database\Eloquent\Relations\Relation || $realisasiQuery instanceof \Illuminate\Database\Eloquent\Builder) {
            $realisasiQuery = $realisasiQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
        }
        $total_lpj = (float) $realisasiQuery->sum('total');

        $cashInsQuery = $owner->cashIns();
        if ($cashInsQuery instanceof \Illuminate\Database\Eloquent\Relations\Relation || $cashInsQuery instanceof \Illuminate\Database\Eloquent\Builder) {
            $cashInsQuery = $cashInsQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
        }
        $total_returned = (float) $cashInsQuery->where('sumber_pengembalian', self::SUMBER_LPJ)->sum('jumlah_yang_dikembalikan');

        return max(0.0, $budget_cair - $total_lpj - $total_returned);
    }

    /**
     * Hitung nominal defisit anggaran LPJ (realisasi - anggaran yang diapprove).
     */
    public static function calculateDefisitLPJ(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        $budget_cair = self::calculateTotalAnggaran($owner);

        $realisasiQuery = $owner->realisasiAnggaran();
        if ($realisasiQuery instanceof \Illuminate\Database\Eloquent\Relations\Relation || $realisasiQuery instanceof \Illuminate\Database\Eloquent\Builder) {
            $realisasiQuery = $realisasiQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
        }
        $total_lpj = (float) $realisasiQuery->sum('total');

        $defisitsQuery = $owner->defisits();
        if ($defisitsQuery instanceof \Illuminate\Database\Eloquent\Relations\Relation || $defisitsQuery instanceof \Illuminate\Database\Eloquent\Builder) {
            $defisitsQuery = $defisitsQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
        }
        $total_defisit_paid = (float) $defisitsQuery->sum('jumlah_defisit');

        return max(0.0, $total_lpj - $budget_cair - $total_defisit_paid);
    }

    /**
     * Hitung sisa pencairan tunai (Cash) yang belum diambil/dicairkan PIC.
     */
    public static function calculateSisaPencairanBelumDiambil(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        [$filterColumn, $filterId] = self::getBudgetFilter($owner);

        $pencairans = PengajuanPencairanAnggaran::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->where($filterColumn, $filterId)
            ->where('jenis_pencairan_anggaran', self::JENIS_CASH)
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            ->get();

        $sisa_pencairan = 0.0;
        foreach ($pencairans as $pencairan) {
            $diambilQuery = $pencairan->pengajuanAnggaranDiambil();
            if ($diambilQuery instanceof \Illuminate\Database\Eloquent\Relations\Relation || $diambilQuery instanceof \Illuminate\Database\Eloquent\Builder) {
                $diambilQuery = $diambilQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
            }
            $diambil = (float) $diambilQuery->sum('jumlah_anggaran_yang_diambil');
            $sisa_pencairan += max(0.0, (float) $pencairan->total_pencairan - $diambil);
        }

        $cashInsQuery = $owner->cashIns();
        if ($cashInsQuery instanceof \Illuminate\Database\Eloquent\Relations\Relation || $cashInsQuery instanceof \Illuminate\Database\Eloquent\Builder) {
            $cashInsQuery = $cashInsQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
        }
        $total_returned = (float) $cashInsQuery->where('sumber_pengembalian', self::SUMBER_PENCAIRAN)->sum('jumlah_yang_dikembalikan');

        return max(0.0, $sisa_pencairan - $total_returned);
    }

    /**
     * Hitung sisa pencairan tunai (Cash) yang belum diambil, per pengajuan pencairan tunggal.
     * Returnable = total_pencairan − Σ diambil PIC − Σ CashIn pengembalian pencairan untuk pencairan ini.
     *
     * Dipakai page PengambilanDana untuk cash in sisa pencairan lebih awal (tanpa tunggu LPJ approved).
     */
    public static function calculateSisaPencairanBelumDiambilPerPencairan(PengajuanPencairanAnggaran $pencairan): float
    {
        $diambilQuery = $pencairan->pengajuanAnggaranDiambil();
        if ($diambilQuery instanceof \Illuminate\Database\Eloquent\Relations\Relation || $diambilQuery instanceof \Illuminate\Database\Eloquent\Builder) {
            $diambilQuery = $diambilQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
        }
        $diambil = (float) $diambilQuery->sum('jumlah_anggaran_yang_diambil');

        $returnedQuery = $pencairan->pengembalianCashIns();
        if ($returnedQuery instanceof \Illuminate\Database\Eloquent\Relations\Relation || $returnedQuery instanceof \Illuminate\Database\Eloquent\Builder) {
            $returnedQuery = $returnedQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
        }
        $returned = (float) $returnedQuery->sum('jumlah_yang_dikembalikan');

        // Akumulasikan juga CashIn sisa pencairan dari approval LPJ (yang tercatat pada frekuensi ini dengan FK pencairan null)
        if ($pencairan->id_tgl_frekuensi) {
            try {
                $returned += (float) CashIn::withoutGlobalScopes()
                    ->where('id_tanggal_frekuensi_pelaksanaan_project', $pencairan->id_tgl_frekuensi)
                    ->where('sumber_pengembalian', self::SUMBER_PENCAIRAN)
                    ->whereNull('id_pengajuan_pencairan_anggaran')
                    ->sum('jumlah_yang_dikembalikan');
            } catch (\Throwable $e) {
                // Table might not exist in isolated unit test environments
            }
        }

        return max(0.0, (float) $pencairan->total_pencairan - $diambil - $returned);
    }

    /**
     * Buat CashIn pengembalian sisa pencairan (sumber_pengembalian='pencairan') untuk satu pencairan.
     * Dipanggil dari action "Cash In" di page PengambilanDana.
     *
     * $data: jenis_pengembalian (int|JenisPengembalian), tanggal_pengembalian (date|string).
     * Return CashIn instance (supaya caller bisa buat TransferCashIn child bila transfer), atau null jika tidak ada sisa.
     */
    public static function processPencairanCashIn(PengajuanPencairanAnggaran $pencairan, array $data): ?CashIn
    {
        $sisa = self::calculateSisaPencairanBelumDiambilPerPencairan($pencairan);

        if ($sisa <= 0) {
            return null;
        }

        // Resolve id_tanggal_frekuensi_pelaksanaan_project (mirror syncTransferToRealisasi).
        $frekuensiId = $pencairan->id_tgl_frekuensi;
        if (!$frekuensiId && $pencairan->id_tanggal_pelaksanaan_kegiatan) {
            $frekuensiId = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $pencairan->id_tanggal_pelaksanaan_kegiatan)
                ->value('id');
        }

        if (!$frekuensiId) {
            return null;
        }

        return CashIn::create([
            'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensiId,
            'id_pengajuan_pencairan_anggaran' => $pencairan->id,
            'jumlah_yang_dikembalikan' => $sisa,
            'jenis_pengembalian' => $data['jenis_pengembalian'] ?? JenisPengembalian::CASH->value,
            'tanggal_pengembalian' => $data['tanggal_pengembalian'] ?? null,
            'sumber_pengembalian' => self::SUMBER_PENCAIRAN,
        ]);
    }

    /**
     * Proses pembuatan CashIn untuk sisa budget LPJ & sisa pencairan belum diambil
     * saat LPJ diapprove oleh KEUANGAN.
     *
     * $data berasal dari form modal SisaCashInSchema:
     * - input_sisa_lpj_ke_cash_in (bool)
     * - jenis_pengembalian_sisa_lpj (int|JenisPengembalian)
     * - input_sisa_pencairan_ke_cash_in (bool)
     * - jenis_pengembalian_sisa_pencairan (int|JenisPengembalian)
     */
    public static function processSisaCashInOnApprove(TanggalFrekuensiPelaksanaanProject $frekuensi, array $data): void
    {
        // Sisa budget LPJ -> CashIn (sumber_pengembalian = lpj)
        if (!empty($data['input_sisa_lpj_ke_cash_in'])) {
            $sisa_budget = self::calculateSisaBudgetLPJ($frekuensi);

            if ($sisa_budget > 0) {
                CashIn::create([
                    'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
                    'jumlah_yang_dikembalikan' => $sisa_budget,
                    'jenis_pengembalian' => $data['jenis_pengembalian_sisa_lpj'] ?? JenisPengembalian::CASH->value,
                    'sumber_pengembalian' => self::SUMBER_LPJ,
                ]);
            }
        }

        // Sisa pencairan belum diambil -> CashIn (sumber_pengembalian = pencairan)
        if (!empty($data['input_sisa_pencairan_ke_cash_in'])) {
            $sisa_pencairan = self::calculateSisaPencairanBelumDiambil($frekuensi);

            if ($sisa_pencairan > 0) {
                CashIn::create([
                    'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
                    'jumlah_yang_dikembalikan' => $sisa_pencairan,
                    'jenis_pengembalian' => $data['jenis_pengembalian_sisa_pencairan'] ?? JenisPengembalian::CASH->value,
                    'sumber_pengembalian' => self::SUMBER_PENCAIRAN,
                ]);
            }
        }
    }

    /**
     * Proses pembuatan record Defisit untuk LPJ yang saldonya minus/defisit
     * saat LPJ diapprove oleh KEUANGAN.
     */
    public static function processDefisitOnApprove(TanggalFrekuensiPelaksanaanProject $frekuensi, array $data): void
    {
        if (!empty($data['input_defisit_ke_menu_defisit'])) {
            $defisit = self::calculateDefisitLPJ($frekuensi);

            if ($defisit > 0) {
                Defisit::create([
                    'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
                    'jumlah_defisit' => $defisit,
                    'jenis_pembayaran' => $data['jenis_pembayaran_defisit'] ?? JenisPengembalian::CASH->value,
                    'sumber_defisit' => self::SUMBER_DEFISIT,
                ]);
            }
        }
    }

    /**
     * Hapus record CashIn yang dibuat saat approval oleh Keuangan
     * jika LPJ kemudian direject (misal oleh PLH atau Keuangan sendiri).
     */
    public static function rollbackSisaCashInOnReject(TanggalFrekuensiPelaksanaanProject $frekuensi): void
    {
        // Hapus CashIn yang berelasi dengan LPJ ini yang belum di-link ke BuktiPenerimaan (atau hapus seluruh CashIn hasil LPJ & pencairan otomatis LPJ)
        $frekuensi->cashIns()
            ->whereIn('sumber_pengembalian', [self::SUMBER_LPJ, self::SUMBER_PENCAIRAN])
            ->whereNull('id_pengajuan_pencairan_anggaran') // khusus cash-in yang dibuat dari approval LPJ (bukan dari pengajuan pencairan individual di PengambilanDana)
            ->delete();
    }

    /**
     * Hapus record Defisit yang dibuat saat approval oleh Keuangan
     * jika LPJ kemudian direject (misal oleh PLH atau Keuangan sendiri).
     */
    public static function rollbackDefisitOnReject(TanggalFrekuensiPelaksanaanProject $frekuensi): void
    {
        $frekuensi->defisits()
            ->where('sumber_defisit', self::SUMBER_DEFISIT)
            ->whereNull('id_pengajuan_pencairan_anggaran')
            ->delete();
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
            RealisasiAnggaran::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->where('id_pencairan_anggaran', $pengajuan->id)->delete();
            return;
        }

        // Tentukan id_tgl_frekuensi sasaran
        $tglFrekuensiId = $pengajuan->id_tgl_frekuensi;
        if (!$tglFrekuensiId && $pengajuan->id_tanggal_pelaksanaan_kegiatan) {
            $tglFrekuensiId = TanggalFrekuensiPelaksanaanProject::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->where('id_tanggal_pelaksanaan_kegiatan', $pengajuan->id_tanggal_pelaksanaan_kegiatan)
                ->value('id');
        }

        // Jika single-tanggal, pastikan selalu terikat ke record frekuensi pertama (entitas LPJ tunggal)
        $parent = $pengajuan->tanggalPelaksanaanKegiatan ?? $pengajuan->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan;
        $frekuensi = StatusFrekuensi::fromValue($parent?->frekuensi);
        if ($frekuensi?->isSingleTanggal() && $parent?->id) {
            $firstRecordId = TanggalFrekuensiPelaksanaanProject::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->where('id_tanggal_pelaksanaan_kegiatan', $parent->id)
                ->orderBy('tanggal_mulai', 'asc')
                ->orderBy('id', 'asc')
                ->value('id');
            if ($firstRecordId) {
                $tglFrekuensiId = $firstRecordId;
            }
        }

        if (!$tglFrekuensiId) {
            return;
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')
            && \Illuminate\Support\Facades\Schema::hasColumn('tanggal_frekuensi_pelaksanaan_projects', 'lpj_submitted_at')) {
            $relations = ['tanggalPelaksanaanKegiatan'];
            if (\Illuminate\Support\Facades\Schema::hasTable('approval_lpj')) {
                $relations[] = 'approvalLpj';
            }

            $targetFrekuensi = TanggalFrekuensiPelaksanaanProject::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                ->with($relations)
                ->find($tglFrekuensiId);
            if ($targetFrekuensi?->isLpjSubmittedOrApproved()) {
                return;
            }
        }

        $rincianItems = $pengajuan->rincianItemPencairanAnggaran()->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->with('anggaranProgramKerja')->get();

        if ($rincianItems->isEmpty()) {
            RealisasiAnggaran::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)->where('id_pencairan_anggaran', $pengajuan->id)->delete();
            return;
        }

        $existingRealisasis = RealisasiAnggaran::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->where('id_pencairan_anggaran', $pengajuan->id)
            ->get();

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

            // Cari RealisasiAnggaran yang sudah ada (jangan sampai menimpa rincian lain yang punya id_item_anggaran sama)
            // 1. Coba cocokkan berdasarkan id_anggaran_program_kerja yang belum terpakai di siklus sync ini
            $realisasi = $existingRealisasis
                ->whereNotIn('id', $processedRealisasiIds)
                ->first(function ($r) use ($apk) {
                    return isset($r->id_anggaran_program_kerja) && $r->id_anggaran_program_kerja == $apk->id;
                });

            // 2. Jika tidak ditemukan, coba cocokkan berdasarkan id_item_anggaran dan keterangan yang sama
            if (!$realisasi) {
                $realisasi = $existingRealisasis
                    ->whereNotIn('id', $processedRealisasiIds)
                    ->first(function ($r) use ($apk, $keterangan) {
                        return $r->id_item_anggaran == $apk->id_item_anggaran && $r->keterangan === $keterangan;
                    });
            }

            // 3. Fallback jika masih belum ketemu: ambil realisasi dengan id_item_anggaran sama yang belum terpakai
            if (!$realisasi) {
                $realisasi = $existingRealisasis
                    ->whereNotIn('id', $processedRealisasiIds)
                    ->first(function ($r) use ($apk) {
                        return $r->id_item_anggaran == $apk->id_item_anggaran;
                    });
            }

            // 4. Jika tetap belum ada, buat record baru
            if (!$realisasi) {
                $realisasi = new RealisasiAnggaran();
                $realisasi->id_pencairan_anggaran = $pengajuan->id;
            }

            $realisasi->fill([
                'id_tgl_frekuensi' => $tglFrekuensiId,
                'id_pencairan_anggaran' => $pengajuan->id,
                'id_item_anggaran' => $apk->id_item_anggaran,
                'id_anggaran_program_kerja' => $apk->id,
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
        RealisasiAnggaran::withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
            ->where('id_pencairan_anggaran', $pengajuan->id)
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

    /**
     * Hitung total honor internal (Non-Ekskur) yang sudah diapprove Keuangan untuk frekuensi / event.
     */
    public static function calculateTotalHonor(TanggalFrekuensiPelaksanaanProject|\App\Models\TanggalPelaksanaanKegiatan $owner): float
    {
        $event = $owner instanceof TanggalFrekuensiPelaksanaanProject
            ? $owner->tanggalPelaksanaanKegiatan
            : $owner;

        if (!$event) {
            return 0.0;
        }

        return (float) \App\Models\PengajuanHonor::where('honorable_type', \App\Models\HonorNonEkskur::class)
            ->where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE)
            ->whereHasMorph('honorable', [\App\Models\HonorNonEkskur::class], function ($q) use ($event) {
                $q->where('id_tanggal_pelaksanaan_kegiatan', $event->id);
            })
            ->sum('total_amount');
    }

    /**
     * Hitung total honor ekskur yang sudah diapprove Keuangan untuk suatu Program Kerja.
     */
    public static function calculateTotalHonorEkskur(\App\Models\ProgramKerja|int $proker): float
    {
        $prokerId = $proker instanceof \App\Models\ProgramKerja ? $proker->id : $proker;
        if (!$prokerId) {
            return 0.0;
        }

        return (float) \App\Models\PengajuanHonor::where('honorable_type', \App\Models\HonorEkskur::class)
            ->where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_FINANCE)
            ->whereHasMorph('honorable', [\App\Models\HonorEkskur::class], function ($q) use ($prokerId) {
                $q->where('id_program_kerja', $prokerId);
            })
            ->sum('total_amount');
    }

    /**
     * Hitung total realisasi anggaran LPJ.
     */
    public static function calculateTotalRealisasi(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        $realisasiQuery = $owner->realisasiAnggaran();
        if ($realisasiQuery instanceof \Illuminate\Database\Eloquent\Relations\Relation || $realisasiQuery instanceof \Illuminate\Database\Eloquent\Builder) {
            $realisasiQuery = $realisasiQuery->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class);
        }
        return (float) $realisasiQuery->sum('total');
    }

    /**
     * Hitung total realisasi pelaporan (Realisasi LPJ + Honor yang diapprove).
     */
    public static function calculateTotalPelaporan(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        $realisasiLpj = static::calculateTotalRealisasi($owner);
        $honor = static::calculateTotalHonor($owner);
        return $realisasiLpj + $honor;
    }

    /**
     * Hitung total anggaran persiapan cair termasuk honor yang diapprove.
     */
    public static function calculateTotalAnggaranTermasukHonor(TanggalFrekuensiPelaksanaanProject $owner): float
    {
        return static::calculateTotalAnggaran($owner) + static::calculateTotalHonor($owner);
    }
}
