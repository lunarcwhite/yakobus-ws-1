<?php

namespace App\Console\Commands;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\AnggaranProgramKerja;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Cache\CacheStd;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SplitPengajuanPencairanSainsCommand extends Command
{
    protected $signature = 'budget:split-sains-pencairan {--dry-run : Jalankan simulasi tanpa mengubah database}';

    protected $description = 'Memecah pengajuan pencairan anggaran event Sains dan keterampilan menjadi Rp 500.000 per periode frekuensi dan menautkan seluruh data kwitansi pengambilan dana secara presisi';

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        $this->info("================================================================================");
        $this->info("  PROSES PEMECAHAN PENGAJUAN PENCAIRAN EVENT: SAINS DAN KETERAMPILAN (TPK 518)  ");
        $this->info("================================================================================");

        if ($isDryRun) {
            $this->warn("[DRY-RUN] Berjalan dalam mode simulasi, tidak ada perubahan yang disimpan ke database.");
        }

        // 1. Validasi TPK 518
        $tpk = TanggalPelaksanaanKegiatan::withoutGlobalScopes()->find(518);
        if (!$tpk) {
            $this->error("TPK ID 518 tidak ditemukan!");
            return 1;
        }

        // 2. Ambil 10 Periode Frekuensi Pertama (Sesuai 10 bulan TA 2026/2027)
        $tfpps = TanggalFrekuensiPelaksanaanProject::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 518)
            ->orderBy('tanggal_mulai', 'asc')
            ->take(10)
            ->get();

        if ($tfpps->count() < 10) {
            $this->error("Ditemukan kurang dari 10 TFPP untuk TPK 518 (hanya {$tfpps->count()})!");
            return 1;
        }

        // 3. Validasi Pengajuan Pencairan Awal (ID 46)
        $pencairan46 = PengajuanPencairanAnggaran::withoutGlobalScopes()->find(46);
        if (!$pencairan46) {
            $this->error("Pengajuan Pencairan ID 46 tidak ditemukan!");
            return 1;
        }

        // Cek idempotensi
        $existingCount = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', 518)
            ->count();

        if ($existingCount >= 10 && (float) $pencairan46->total_pencairan === 500000.0) {
            $this->warn("Pengajuan pencairan untuk TPK 518 sudah pernah dipecah sebelumnya ($existingCount pengajuan ditemukan).");
            return 0;
        }

        // Ambil rincian item anggaran
        $rincian77 = RincianItemPencairanAnggaran::withoutGlobalScopes()
            ->where('id_pencairan_anggaran', 46)
            ->first();

        $idAnggaran = $rincian77 ? $rincian77->id_anggaran : 3964;

        // Ambil seluruh pengambilan dana yang saat ini terhubung ke ID 46
        $existingDiambils = PengajuanAnggaranDiambil::withoutGlobalScopes()
            ->where('id_pengajuan_pencairan_anggaran', 46)
            ->orderBy('tanggal_diambil', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $this->line("Ditemukan:");
        $this->line("- Pencairan Induk ID 46 (Total: Rp " . number_format($pencairan46->total_pencairan, 0, ',', '.') . ")");
        $this->line("- Jumlah Pengambilan Dana Aktif Terhubung: " . $existingDiambils->count() . " kwitansi");
        foreach ($existingDiambils as $idx => $d) {
            $this->line("  * [" . ($idx + 1) . "] ID {$d->id} | Kwitansi: {$d->no_kwitansi} | Tgl: {$d->tanggal_diambil} | Rp " . number_format($d->jumlah_anggaran_yang_diambil, 0, ',', '.') . " | Pengambil: {$d->nama_yang_mengambil}");
        }

        // Konfigurasi 10 Bulan Pelaksanaan
        $periodeConfigs = [
            0 => ['nama_bulan' => 'Agustus 2026',    'tgl_butuh' => '2026-07-20'], // Periode 1 (Existing ID 46)
            1 => ['nama_bulan' => 'September 2026',  'tgl_butuh' => '2026-08-28'], // Periode 2 (Target Kwitansi 006)
            2 => ['nama_bulan' => 'Oktober 2026',    'tgl_butuh' => '2026-10-01'], // Periode 3 (Target Kwitansi 009)
            3 => ['nama_bulan' => 'November 2026',   'tgl_butuh' => '2026-11-01'], // Periode 4
            4 => ['nama_bulan' => 'Desember 2026',   'tgl_butuh' => '2026-12-01'], // Periode 5
            5 => ['nama_bulan' => 'Januari 2027',    'tgl_butuh' => '2027-01-02'], // Periode 6
            6 => ['nama_bulan' => 'Februari 2027',   'tgl_butuh' => '2027-02-01'], // Periode 7
            7 => ['nama_bulan' => 'Maret 2027',      'tgl_butuh' => '2027-03-01'], // Periode 8
            8 => ['nama_bulan' => 'April 2027',      'tgl_butuh' => '2027-04-01'], // Periode 9
            9 => ['nama_bulan' => 'Mei 2027',        'tgl_butuh' => '2027-05-01'], // Periode 10
        ];

        DB::beginTransaction();

        try {
            // STEP 1: Update Pencairan ID 46 untuk Periode 1 (Agustus 2026)
            $this->info("\n[1/3] Menyesuaikan Pengajuan ID 46 (Periode 1 - Agustus 2026)...");
            if (!$isDryRun) {
                $pencairan46->total_pencairan = 500000;
                $pencairan46->save();

                if ($rincian77) {
                    $rincian77->jumlah_pengajuan = 500000;
                    $rincian77->keterangan = "Perlengkapan untuk 5 kelas (Agustus 2026)";
                    $rincian77->save();
                }
            }
            $diambilPertama = $existingDiambils->first();
            $this->line("  ✓ Pengajuan ID 46 diset Rp 500.000");
            if ($diambilPertama) {
                $this->line("  ✓ Pengambilan pertama (ID {$diambilPertama->id} - {$diambilPertama->no_kwitansi}, Rp " . number_format($diambilPertama->jumlah_anggaran_yang_diambil, 0, ',', '.') . ") tetap tertaut di ID 46 -> Status: Lunas");
            }

            // STEP 2 & 3: Buat Pengajuan Periode 2 s/d 10 & Tautkan Pengambilan Dana Secara Urut
            $this->info("\n[2/3] Membuat Pengajuan Periode 2 s/d 10 & Menautkan Kwitansi Pengambilan Dana...");

            for ($i = 1; $i < 10; $i++) {
                $tfpp = $tfpps[$i];
                $cfg = $periodeConfigs[$i];
                $diambilTerkait = $existingDiambils->get($i);

                $tglButuh = $cfg['tgl_butuh'];
                if ($diambilTerkait && Carbon::parse($diambilTerkait->tanggal_diambil)->isBefore(Carbon::parse($tglButuh))) {
                    $tglButuh = $diambilTerkait->tanggal_diambil;
                }

                if (!$isDryRun) {
                    $newPencairan = PengajuanPencairanAnggaran::create([
                        'id_group_cek' => 10,
                        'id_tgl_frekuensi' => $tfpp->id,
                        'id_tanggal_pelaksanaan_kegiatan' => 518,
                        'keterangan_kebutuhan_anggaran' => 'Perlengkapan eksperimen kegiatan belajar mengajar',
                        'tanggal_dibutuhkan' => $tglButuh,
                        'jenis_pencairan_anggaran' => 'Cash',
                        'total_pencairan' => 500000,
                        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                        'submitted_at' => Carbon::parse('2026-07-14 10:37:50'),
                        'approved_at' => Carbon::parse('2026-07-14 13:57:17'),
                        'created_at' => Carbon::parse('2026-07-14 10:35:34'),
                        'updated_at' => now(),
                    ]);

                    RincianItemPencairanAnggaran::create([
                        'id_pencairan_anggaran' => $newPencairan->id,
                        'id_anggaran' => $idAnggaran,
                        'keterangan' => "Perlengkapan untuk 5 kelas ({$cfg['nama_bulan']})",
                        'jumlah_pengajuan' => 500000,
                    ]);

                    $statusMsg = "Belum Diambil (Sisa Rp 500.000)";
                    if ($diambilTerkait) {
                        $diambilTerkait->id_pengajuan_pencairan_anggaran = $newPencairan->id;
                        $diambilTerkait->save();
                        $statusMsg = "Ditautkan Kwitansi {$diambilTerkait->no_kwitansi} (Rp " . number_format($diambilTerkait->jumlah_anggaran_yang_diambil, 0, ',', '.') . ") -> Lunas";
                    }

                    $this->line("  ✓ Periode " . ($i + 1) . " ({$cfg['nama_bulan']}) -> Pencairan ID {$newPencairan->id} (TFPP {$tfpp->id}) Rp 500.000 | {$statusMsg}");
                } else {
                    $simMsg = $diambilTerkait ? "Kwitansi {$diambilTerkait->no_kwitansi} akan dialihkan ke periode ini (Lunas)" : "Belum Diambil (Sisa Rp 500.000)";
                    $this->line("  [Simulasi] Periode " . ($i + 1) . " ({$cfg['nama_bulan']}) -> TFPP {$tfpp->id} Rp 500.000 | {$simMsg}");
                }
            }

            if ($isDryRun) {
                DB::rollBack();
                $this->warn("\n[DRY-RUN] Simulasi selesai. Transaksi di-rollback, database tidak berubah.");
            } else {
                DB::commit();
                $this->info("\n BERHASIL! Seluruh 10 periode telah dibuat dan kwitansi telah ditautkan presisi ke database.");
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
