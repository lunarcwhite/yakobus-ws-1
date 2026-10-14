<?php

namespace App\Console\Commands;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\BuktiPenerimaan;
use App\Models\CashIn;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\SisaBudgetHelper;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class Repair7KaihCashInAndSplitCommand extends Command
{
    protected $signature = 'budget:repair-7kaih-cashin-and-split {--dry-run : Jalankan simulasi tanpa mengubah database}';

    protected $description = 'Memperbaiki data Cash In keliru (#27) pada event 7KAIH (TPK 706) dan memecah pengajuan pencairan multi-bulan (#58 dan #287) ke masing-masing sesi frekuensi bulanan';

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        $this->info("================================================================================");
        $this->info("   PERBAIKAN CASH IN & PEMECAHAN PENCAIRAN EVENT 7KAIH (TPK 706) - UNIT TK       ");
        $this->info("================================================================================");

        if ($isDryRun) {
            $this->warn("[DRY-RUN] Berjalan dalam mode simulasi, tidak ada perubahan yang disimpan ke database.");
        }

        // 1. Validasi TPK 706
        $tpk = TanggalPelaksanaanKegiatan::withoutGlobalScopes()->find(706);
        if (!$tpk) {
            $this->error("TPK ID 706 tidak ditemukan!");
            return 1;
        }

        // Sesi Bulanan TPK 706
        $tfpps = TanggalFrekuensiPelaksanaanProject::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 706)
            ->orderBy('tanggal_mulai', 'asc')
            ->get()
            ->keyBy('id');

        $tfAgustus   = $tfpps->get(35966);
        $tfSeptember = $tfpps->get(35967);
        $tfOktober   = $tfpps->get(35968);
        $tfNovember  = $tfpps->get(35969);
        $tfDesember  = $tfpps->get(35970);
        $tfJanuari   = $tfpps->get(35971);

        if (!$tfAgustus || !$tfSeptember || !$tfOktober) {
            $this->error("Sesi frekuensi Agustus, September, atau Oktober tidak ditemukan!");
            return 1;
        }

        $pencairan58 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(58);
        if (!$pencairan58) {
            $this->error("Pengajuan Pencairan ID 58 tidak ditemukan!");
            return 1;
        }

        $cashIn27 = CashIn::withoutGlobalScopes()->find(27);

        // Cek idempotensi awal
        $isAlreadySplit58 = ((float) $pencairan58->total_pencairan === 1277500.0) && !$cashIn27;
        if ($isAlreadySplit58) {
            $this->warn("Data Pencairan #58 dan Cash In #27 sudah pernah diperbaiki sebelumnya.");
        }

        DB::beginTransaction();

        try {
            // STEP 1: Hapus Cash In #27 dan Bukti Penerimaan #15 jika ada
            $this->info("\n[1/3] Menangani Cash In #27 (Rp 2.660.000)...");
            if ($cashIn27) {
                $bpId = $cashIn27->id_bukti_penerimaan;
                if (!$isDryRun) {
                    $cashIn27->delete();
                    $this->line("  ✓ Cash In #27 berhasil dihapus.");

                    if ($bpId) {
                        $bp = BuktiPenerimaan::find($bpId);
                        if ($bp && $bp->cashIns()->count() === 0) {
                            $bp->delete();
                            $this->line("  ✓ Bukti Penerimaan #{$bpId} berhasil dihapus (karena hanya berisi Cash In #27).");
                        }
                    }
                } else {
                    $this->line("  [Simulasi] Cash In #27 (Rp 2.660.000) dan Bukti Penerimaan #{$bpId} akan dihapus.");
                }
            } else {
                $this->line("  ✓ Cash In #27 sudah tidak ada.");
                $bp15 = BuktiPenerimaan::find(15);
                if ($bp15 && $bp15->cashIns()->count() === 0) {
                    if (!$isDryRun) {
                        $bp15->delete();
                        $this->line("  ✓ Bukti Penerimaan #15 (orphan) berhasil dibersihkan.");
                    } else {
                        $this->line("  [Simulasi] Bukti Penerimaan #15 (orphan) akan dibersihkan.");
                    }
                }
            }

            // STEP 2: Pemecahan Pencairan #58 (Agustus, September, Oktober)
            $this->info("\n[2/3] Memproses Pemecahan Pencairan #58 (Agustus, September, Oktober)...");

            // Cek apakah pencairan September & Oktober sudah pernah dibuat
            $existingPencairanSep = PengajuanPencairanAnggaran::withoutGlobalScopes()
                ->where('id_tanggal_pelaksanaan_kegiatan', 706)
                ->where('id_tgl_frekuensi', 35967)
                ->first();

            $existingPencairanOkt = PengajuanPencairanAnggaran::withoutGlobalScopes()
                ->where('id_tanggal_pelaksanaan_kegiatan', 706)
                ->where('id_tgl_frekuensi', 35968)
                ->first();

            if (!$isAlreadySplit58 && !$existingPencairanSep) {
                // A. Sesuaikan Pencairan #58 untuk Agustus (Rp 1.277.500)
                if (!$isDryRun) {
                    $pencairan58->total_pencairan = 1277500;
                    $pencairan58->keterangan_kebutuhan_anggaran = "Makan Bersama bulan 08 kegiatan 7 KAIH";
                    $pencairan58->save();

                    $rincian105 = RincianItemPencairanAnggaran::withoutGlobalScopes()->where('id_pencairan_anggaran', 58)->first();
                    if ($rincian105) {
                        $rincian105->jumlah_pengajuan = 1277500;
                        $rincian105->keterangan = "Makan bersama 75 anak (Agustus 2026)";
                        $rincian105->save();
                    }
                }
                $this->line("  ✓ Pengajuan #58 disesuaikan menjadi Rp 1.277.500 untuk Periode Agustus (TF #35966).");

                // B. Buat Pencairan Periode September (TF #35967, Rp 1.260.000)
                if (!$isDryRun) {
                    $newPencairanSep = PengajuanPencairanAnggaran::create([
                        'id_group_cek' => $pencairan58->id_group_cek,
                        'id_tgl_frekuensi' => 35967,
                        'id_tanggal_pelaksanaan_kegiatan' => 706,
                        'keterangan_kebutuhan_anggaran' => "Makan Bersama bulan 09 kegiatan 7 KAIH",
                        'tanggal_dibutuhkan' => '2026-08-28',
                        'jenis_pencairan_anggaran' => 'Cash',
                        'total_pencairan' => 1260000,
                        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                        'submitted_at' => Carbon::parse('2026-07-14 07:40:12'),
                        'approved_at' => Carbon::parse('2026-07-20 06:38:46'),
                        'created_at' => Carbon::parse('2026-07-14 07:39:47'),
                        'updated_at' => now(),
                    ]);

                    RincianItemPencairanAnggaran::create([
                        'id_pencairan_anggaran' => $newPencairanSep->id,
                        'id_anggaran' => 7638,
                        'keterangan' => "Makan bersama 72 anak (September 2026)",
                        'jumlah_pengajuan' => 1260000,
                    ]);

                    // Pindahkan Kwitansi Pengambilan #83 (Rp 1.260.000) ke pencairan September ini
                    $diambil83 = PengajuanAnggaranDiambil::withoutGlobalScopes()->find(83);
                    if ($diambil83) {
                        $diambil83->id_pengajuan_pencairan_anggaran = $newPencairanSep->id;
                        $diambil83->save();
                        $this->line("  ✓ Kwitansi Pengambilan #83 (Rp 1.260.000) dialihkan ke Pencairan September ID #{$newPencairanSep->id}.");
                    }
                } else {
                    $this->line("  [Simulasi] Dibuat Pencairan September (TF #35967) Rp 1.260.000 & Kwitansi #83 dialihkan.");
                }

                // C. Buat Pencairan Periode Oktober (TF #35968, Rp 1.400.000)
                if (!$isDryRun) {
                    $newPencairanOkt = PengajuanPencairanAnggaran::create([
                        'id_group_cek' => $pencairan58->id_group_cek,
                        'id_tgl_frekuensi' => 35968,
                        'id_tanggal_pelaksanaan_kegiatan' => 706,
                        'keterangan_kebutuhan_anggaran' => "Makan Bersama bulan 10 kegiatan 7 KAIH",
                        'tanggal_dibutuhkan' => '2026-10-01',
                        'jenis_pencairan_anggaran' => 'Cash',
                        'total_pencairan' => 1400000,
                        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                        'submitted_at' => Carbon::parse('2026-07-14 07:40:12'),
                        'approved_at' => Carbon::parse('2026-07-20 06:38:46'),
                        'created_at' => Carbon::parse('2026-07-14 07:39:47'),
                        'updated_at' => now(),
                    ]);

                    RincianItemPencairanAnggaran::create([
                        'id_pencairan_anggaran' => $newPencairanOkt->id,
                        'id_anggaran' => 7638,
                        'keterangan' => "Makan bersama (Oktober 2026)",
                        'jumlah_pengajuan' => 1400000,
                    ]);
                    $this->line("  ✓ Pencairan Oktober ID #{$newPencairanOkt->id} (TF #35968) dibuat sebesar Rp 1.400.000.");
                } else {
                    $this->line("  [Simulasi] Dibuat Pencairan Oktober (TF #35968) Rp 1.400.000.");
                }
            } else {
                $this->line("  ✓ Pencairan September dan Oktober sudah ada.");
            }

            // STEP 3: Pemecahan Pencairan #287 (November, Desember, Januari) jika belum dipecah
            $this->info("\n[3/3] Memproses Pemecahan Pencairan #287 (November, Desember, Januari)...");
            $pencairan287 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(287);

            if ($pencairan287 && (float) $pencairan287->total_pencairan === 3885000.0) {
                $existingPencairanDes = PengajuanPencairanAnggaran::withoutGlobalScopes()
                    ->where('id_tanggal_pelaksanaan_kegiatan', 706)
                    ->where('id_tgl_frekuensi', 35970)
                    ->first();

                if (!$existingPencairanDes && $tfDesember && $tfJanuari) {
                    $nominalBulan = 1295000; // Rp 3.885.000 / 3

                    // A. Sesuaikan Pencairan #287 untuk November
                    if (!$isDryRun) {
                        $pencairan287->total_pencairan = $nominalBulan;
                        $pencairan287->keterangan_kebutuhan_anggaran = "Makan Bersama bulan 11 kegiatan 7 KAIH";
                        $pencairan287->save();

                        $rincian626 = RincianItemPencairanAnggaran::withoutGlobalScopes()->where('id_pencairan_anggaran', 287)->first();
                        if ($rincian626) {
                            $rincian626->jumlah_pengajuan = $nominalBulan;
                            $rincian626->keterangan = "Makan bersama 74 anak (November 2026)";
                            $rincian626->save();
                        }
                    }
                    $this->line("  ✓ Pengajuan #287 disesuaikan menjadi Rp " . number_format($nominalBulan, 0, ',', '.') . " untuk November (TF #35969).");

                    // B. Buat Pencairan Desember (TF #35970)
                    if (!$isDryRun) {
                        $newPencairanDes = PengajuanPencairanAnggaran::create([
                            'id_group_cek' => $pencairan287->id_group_cek,
                            'id_tgl_frekuensi' => 35970,
                            'id_tanggal_pelaksanaan_kegiatan' => 706,
                            'keterangan_kebutuhan_anggaran' => "Makan Bersama bulan 12 kegiatan 7 KAIH",
                            'tanggal_dibutuhkan' => '2026-12-01',
                            'jenis_pencairan_anggaran' => 'Cash',
                            'total_pencairan' => $nominalBulan,
                            'status_approval' => $pencairan287->status_approval,
                            'submitted_at' => $pencairan287->submitted_at,
                            'approved_at' => $pencairan287->approved_at,
                            'created_at' => $pencairan287->created_at,
                            'updated_at' => now(),
                        ]);

                        RincianItemPencairanAnggaran::create([
                            'id_pencairan_anggaran' => $newPencairanDes->id,
                            'id_anggaran' => 7638,
                            'keterangan' => "Makan bersama 74 anak (Desember 2026)",
                            'jumlah_pengajuan' => $nominalBulan,
                        ]);
                        $this->line("  ✓ Pencairan Desember ID #{$newPencairanDes->id} (TF #35970) dibuat sebesar Rp " . number_format($nominalBulan, 0, ',', '.') . ".");
                    } else {
                        $this->line("  [Simulasi] Dibuat Pencairan Desember (TF #35970) Rp " . number_format($nominalBulan, 0, ',', '.') . ".");
                    }

                    // C. Buat Pencairan Januari (TF #35971)
                    if (!$isDryRun) {
                        $newPencairanJan = PengajuanPencairanAnggaran::create([
                            'id_group_cek' => $pencairan287->id_group_cek,
                            'id_tgl_frekuensi' => 35971,
                            'id_tanggal_pelaksanaan_kegiatan' => 706,
                            'keterangan_kebutuhan_anggaran' => "Makan Bersama bulan 01 kegiatan 7 KAIH",
                            'tanggal_dibutuhkan' => '2027-01-02',
                            'jenis_pencairan_anggaran' => 'Cash',
                            'total_pencairan' => $nominalBulan,
                            'status_approval' => $pencairan287->status_approval,
                            'submitted_at' => $pencairan287->submitted_at,
                            'approved_at' => $pencairan287->approved_at,
                            'created_at' => $pencairan287->created_at,
                            'updated_at' => now(),
                        ]);

                        RincianItemPencairanAnggaran::create([
                            'id_pencairan_anggaran' => $newPencairanJan->id,
                            'id_anggaran' => 7638,
                            'keterangan' => "Makan bersama 74 anak (Januari 2027)",
                            'jumlah_pengajuan' => $nominalBulan,
                        ]);
                        $this->line("  ✓ Pencairan Januari ID #{$newPencairanJan->id} (TF #35971) dibuat sebesar Rp " . number_format($nominalBulan, 0, ',', '.') . ".");
                    } else {
                        $this->line("  [Simulasi] Dibuat Pencairan Januari (TF #35971) Rp " . number_format($nominalBulan, 0, ',', '.') . ".");
                    }
                }
            } else {
                $this->line("  ✓ Pencairan #287 sudah dalam keadaan terpisah atau tidak memerlukan pemecahan.");
            }

            if ($isDryRun) {
                DB::rollBack();
                $this->warn("\n[DRY-RUN] Simulasi selesai. Transaksi di-rollback, database tidak berubah.");
            } else {
                DB::commit();
                SisaBudgetHelper::clearRuntimeCache();
                $this->info("\n✅ BERHASIL! Seluruh data event 7KAIH telah diperbaiki dan disinkronkan ke database.");
            }

            return 0;

        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error("\n❌ TERJADI KESALAHAN: " . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }
    }
}
