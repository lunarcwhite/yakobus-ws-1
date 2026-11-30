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
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RepairMisaJumperSiangCashInAndSplitCommand extends Command
{
    protected $signature = 'budget:repair-misa-jumper-siang-cashin-and-split {--dry-run : Jalankan simulasi tanpa mengubah database}';

    protected $description = 'Memperbaiki data Cash In keliru (#25) pada event Misa Jumat Pertama Smt 1 (siang) (TPK 340) dan memecah pencairan #184 (Rp 2.400.000) menjadi Rp 800.000 untuk September (TF #47120) dan Rp 1.600.000 untuk Desember (TF #47121)';

    private const EVENT_ID = 340;
    private const FREQ_SEP_ID = 47120;
    private const FREQ_DES_ID = 47121;
    private const PENCAIRAN_SEP_ID = 184;
    private const CASH_IN_ID = 25;
    private const BUKTI_PENERIMAAN_ID = 14;
    private const ANGGARAN_STIPENDIUM_ID = 8052;
    private const ANGGARAN_SNACK_ID = 8053;

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        $this->info('================================================================================');
        $this->info('  REKONSILIASI PENCAIRAN & CASH IN: MISA JUMAT PERTAMA SMT 1 (SIANG) (TPK 340) ');
        $this->info('================================================================================');

        if ($isDryRun) {
            $this->warn('[DRY-RUN] Berjalan dalam mode simulasi, tidak ada perubahan yang disimpan ke database.');
        }

        $tpk = TanggalPelaksanaanKegiatan::withoutGlobalScopes()->find(self::EVENT_ID);
        if (! $tpk) {
            $this->error('TPK ID 340 tidak ditemukan!');

            return 1;
        }

        $tfSeptember = TanggalFrekuensiPelaksanaanProject::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', self::EVENT_ID)
            ->find(self::FREQ_SEP_ID);
        $tfDesember = TanggalFrekuensiPelaksanaanProject::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', self::EVENT_ID)
            ->find(self::FREQ_DES_ID);

        if (! $tfSeptember || ! $tfDesember) {
            $this->error('Sesi frekuensi September (#47120) atau Desember (#47121) tidak ditemukan!');

            return 1;
        }

        $pencairan184 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(self::PENCAIRAN_SEP_ID);
        if (! $pencairan184) {
            $this->error('Pengajuan Pencairan ID 184 tidak ditemukan!');

            return 1;
        }

        $cashIn25 = CashIn::withoutGlobalScopes()->find(self::CASH_IN_ID);
        $existingPencairanDes = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', self::EVENT_ID)
            ->where('id_tgl_frekuensi', self::FREQ_DES_ID)
            ->first();

        $isAlreadyRepaired = ((float) $pencairan184->total_pencairan === 800000.0)
            && ! $cashIn25
            && $existingPencairanDes !== null;

        if ($isAlreadyRepaired) {
            $this->warn('Data Pencairan #184 dan Cash In #25 sudah dalam keadaan terekonsiliasi.');
        }

        DB::beginTransaction();

        try {
            // STEP 1: Hapus Cash In #25 (Rp 1.600.000) dan Bukti Penerimaan #14 jika orphan
            $this->info("\n[1/3] Menangani Cash In #25 (Rp 1.600.000) & Bukti Penerimaan #14...");
            if ($cashIn25) {
                $bpId = $cashIn25->id_bukti_penerimaan;
                if (! $isDryRun) {
                    $cashIn25->delete();
                    $this->line('  ✓ Cash In #25 berhasil dihapus.');

                    if ($bpId) {
                        $bp = BuktiPenerimaan::find($bpId);
                        if ($bp && $bp->cashIns()->count() === 0) {
                            $bp->delete();
                            $this->line("  ✓ Bukti Penerimaan #{$bpId} berhasil dihapus (orphan setelah Cash In #25 dihapus).");
                        }
                    }
                } else {
                    $this->line("  [Simulasi] Cash In #25 (Rp 1.600.000) dan Bukti Penerimaan #{$bpId} (jika orphan) akan dihapus.");
                }
            } else {
                $this->line('  ✓ Cash In #25 sudah tidak ada.');
                $bp14 = BuktiPenerimaan::find(self::BUKTI_PENERIMAAN_ID);
                if ($bp14 && $bp14->cashIns()->count() === 0) {
                    if (! $isDryRun) {
                        $bp14->delete();
                        $this->line('  ✓ Bukti Penerimaan #14 (orphan) berhasil dibersihkan.');
                    } else {
                        $this->line('  [Simulasi] Bukti Penerimaan #14 (orphan) akan dibersihkan.');
                    }
                }
            }

            // STEP 2: Sesuaikan Pencairan #184 untuk September (Rp 800.000)
            $this->info("\n[2/3] Menyesuaikan Pengajuan Pencairan #184 untuk September (TF #47120)...");
            if ((float) $pencairan184->total_pencairan !== 800000.0) {
                if (! $isDryRun) {
                    $rincians = RincianItemPencairanAnggaran::withoutGlobalScopes()
                        ->where('id_pencairan_anggaran', self::PENCAIRAN_SEP_ID)
                        ->orderBy('id', 'asc')
                        ->get();

                    $rincianStipendium = $rincians->firstWhere('id_anggaran', self::ANGGARAN_STIPENDIUM_ID) ?? $rincians->get(0);
                    $rincianSnack = $rincians->firstWhere('id_anggaran', self::ANGGARAN_SNACK_ID) ?? $rincians->get(1);

                    if ($rincianStipendium) {
                        $rincianStipendium->jumlah_pengajuan = 750000;
                        $rincianStipendium->keterangan = 'Stipendium Misa Jum-Per siang Sem. 1 (September 2026)';
                        $rincianStipendium->save();
                    }

                    if ($rincianSnack) {
                        $rincianSnack->jumlah_pengajuan = 50000;
                        $rincianSnack->keterangan = 'Snack Romo untuk Misa Jum-Per siang Sem. 1 (September 2026)';
                        $rincianSnack->save();
                    }

                    $pencairan184->refresh();
                    $pencairan184->total_pencairan = 800000;
                    $pencairan184->keterangan_kebutuhan_anggaran = 'Kebutuhan untuk Stipendium & Konsumsi/Snack Romo (September 2026).';
                    $pencairan184->save();
                }

                $this->line('  ✓ Pengajuan #184 disesuaikan menjadi Rp 800.000 (Stipendium Rp 750.000 + Snack Rp 50.000).');
            } else {
                $this->line('  ✓ Pengajuan #184 sudah bernilai Rp 800.000.');
            }

            $diambil58 = PengajuanAnggaranDiambil::withoutGlobalScopes()
                ->where('id_pengajuan_pencairan_anggaran', self::PENCAIRAN_SEP_ID)
                ->first();
            if ($diambil58) {
                $this->line("  ✓ Kwitansi #{$diambil58->id} ({$diambil58->no_kwitansi}, Rp ".number_format((float) $diambil58->jumlah_anggaran_yang_diambil, 0, ',', '.').') tetap tertaut pada #184 -> Lunas.');
            }

            // STEP 3: Buat Pencairan Baru untuk Desember (TF #47121, Rp 1.600.000, Approved - Belum Diambil di sistem)
            $this->info("\n[3/3] Membuat Pengajuan Pencairan Baru untuk Desember (TF #47121) sebesar Rp 1.600.000...");
            if (! $existingPencairanDes) {
                if (! $isDryRun) {
                    $newPencairanDes = PengajuanPencairanAnggaran::create([
                        'id_group_cek' => $pencairan184->id_group_cek,
                        'id_tgl_frekuensi' => self::FREQ_DES_ID,
                        'id_tanggal_pelaksanaan_kegiatan' => self::EVENT_ID,
                        'keterangan_kebutuhan_anggaran' => 'Kebutuhan untuk Stipendium & Konsumsi/Snack Romo Misa Jum-Per Sem. 1 (Desember Pagi & Siang 2026).',
                        'tanggal_dibutuhkan' => '2026-12-01',
                        'jenis_pencairan_anggaran' => $pencairan184->jenis_pencairan_anggaran ?? 'Cash',
                        'total_pencairan' => 1600000,
                        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                        'submitted_at' => $pencairan184->submitted_at,
                        'approved_at' => $pencairan184->approved_at,
                        'created_at' => $pencairan184->created_at,
                        'updated_at' => now(),
                    ]);

                    RincianItemPencairanAnggaran::create([
                        'id_pencairan_anggaran' => $newPencairanDes->id,
                        'id_anggaran' => self::ANGGARAN_STIPENDIUM_ID,
                        'keterangan' => 'Stipendium Misa Jum-Per Sem. 1 (Desember Pagi & Siang 2026)',
                        'jumlah_pengajuan' => 1500000,
                    ]);

                    RincianItemPencairanAnggaran::create([
                        'id_pencairan_anggaran' => $newPencairanDes->id,
                        'id_anggaran' => self::ANGGARAN_SNACK_ID,
                        'keterangan' => 'Snack Romo untuk Misa Jum-Per Sem. 1 (Desember Pagi & Siang 2026)',
                        'jumlah_pengajuan' => 100000,
                    ]);

                    $this->line("  ✓ Pencairan Desember ID #{$newPencairanDes->id} (TF #47121) dibuat sebesar Rp 1.600.000 (Status: Approved by Finance, siap dicatat di Pengambilan Dana).");
                } else {
                    $this->line('  [Simulasi] Akan dibuat Pencairan Desember (TF #47121) Rp 1.600.000 (Stipendium Rp 1.500.000 + Snack Rp 100.000, Status: Approved by Finance).');
                }
            } else {
                $this->line("  ✓ Pencairan Desember untuk TF #47121 sudah ada (ID #{$existingPencairanDes->id}).");
            }

            if ($isDryRun) {
                DB::rollBack();
                $this->warn("\n[DRY-RUN] Simulasi selesai. Transaksi di-rollback, database tidak berubah.");
            } else {
                DB::commit();
                SisaBudgetHelper::clearRuntimeCache();
                $this->info("\n✅ BERHASIL! Data event Misa Jumat Pertama Smt 1 (siang) telah direkonsiliasi.");
            }

            return 0;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error("\n❌ TERJADI KESALAHAN: ".$e->getMessage());

            return 1;
        }
    }
}
