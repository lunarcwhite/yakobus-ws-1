<?php

namespace App\Services\Panduan;

use App\Filament\Pages\Anggaran\PengajuanAnggaran;
use App\Filament\Pages\Anggaran\PengambilanDana;
use App\Filament\Pages\Anggaran\TransferPengajuan;
use App\Filament\Resources\PengajuanPencairanAnggarans\Pages\ListPengajuanPencairanAnggarans;
use App\Filament\Resources\PengajuanPencairanAnggarans\Pages\ViewPengajuanPencairanAnggaran;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewPencairan;
use InvalidArgumentException;

/** Explicit operational guide coverage; this registry grants no permissions. */
class PageGuideRegistry
{
    public static function pages(): array
    {
        return [
            ...WorkflowGuideRegistry::pages(),
            PengajuanAnggaran::class => 'pencairan-event',
            ViewPencairan::class => 'pencairan-pengajuan',
            ListPengajuanPencairanAnggarans::class => 'pencairan-verifikasi',
            ViewPengajuanPencairanAnggaran::class => 'pencairan-detail',
            TransferPengajuan::class => 'pencairan-transfer',
            PengambilanDana::class => 'pencairan-cash',
        ];
    }

    public static function topicForPage(string $page): string
    {
        return self::pages()[$page]
            ?? throw new InvalidArgumentException("Halaman belum memiliki pemetaan panduan: {$page}");
    }

    public static function topics(): array
    {
        $definitions = [
            ...WorkflowGuideRegistry::definitions(),
            'pencairan-event' => [
                'title' => 'Memilih Event untuk Pengajuan Budget',
                'summary' => 'Temukan event, periksa sisa budget, lalu buka Buat Pengajuan.',
                'roles' => ['PIC_EVENT', 'MANAJEMEN'],
                'role_guidance' => [
                    'PIC_EVENT' => 'Cari event yang menjadi tanggung jawab Anda. Periksa Budget diajukan dan Sisa budget sebelum membuat pengajuan baru.',
                    'MANAJEMEN' => 'Periksa event dalam cakupan akses unit Anda. Halaman ini memuat event dengan proposal Approved Finance, bukan seluruh event.',
                ],
            ],
            'pencairan-pengajuan' => [
                'title' => 'Membuat dan Mengirim Pengajuan Pencairan',
                'summary' => 'Siapkan rincian budget, tanggal kebutuhan dan rekening; simpan lalu Submit.',
                'roles' => ['PIC_EVENT', 'KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC_EVENT' => 'Kerjakan pengajuan pada event yang menjadi tanggung jawab Anda. Draft perlu di-Submit agar masuk antrean Keuangan.',
                    'KEUANGAN' => 'Bedakan Draft / Rejected, Submitted dan Approved pada ringkasan. Gunakan antrean pencairan untuk proses verifikasi.',
                    'SUPER_ADMIN' => 'Bantuan mengikuti peran simulasi yang aktif. Mode gabungan menampilkan catatan untuk seluruh peran terkait yang dimiliki; izin tindakan tetap mengikuti sistem.',
                ],
            ],
            'pencairan-verifikasi' => [
                'title' => 'Memeriksa Antrean Pencairan',
                'summary' => 'Pilih antrean Transfer, Cash atau Anggaran Tambahan dan periksa pengajuan sebelum mengambil keputusan.',
                'roles' => ['KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Periksa jenis pencairan dan kelengkapan pengajuan. Persetujuan pengajuan berbeda dari pencatatan pengambilan tunai atau pembayaran transfer.',
                    'SUPER_ADMIN' => 'Periksa dalam konteks peran yang benar. Tombol dan tindakan yang tersedia tetap mengikuti izin serta status pengajuan.',
                ],
            ],
            'pencairan-detail' => [
                'title' => 'Detail, Persetujuan dan Tindak Lanjut Pencairan',
                'summary' => 'Baca rincian pengajuan, proses Approve atau Reject bila tersedia, lalu lanjutkan sesuai jenis pencairan.',
                'roles' => ['KEUANGAN', 'PIC_EVENT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Approve atau Reject hanya tersedia pada status dan hak akses yang sesuai. Untuk Cash, siapkan nomor cek; untuk transfer, periksa bank sumber dan tanggal pembayaran.',
                    'PIC_EVENT' => 'Gunakan detail untuk memantau status. Jika ditolak, baca catatan, perbaiki melalui pengajuan event lalu Submit kembali.',
                    'SUPER_ADMIN' => 'Gunakan simulasi peran untuk memeriksa tampilan yang sesuai. Catatan panduan tidak memberikan izin tambahan.',
                ],
            ],
            'pencairan-transfer' => [
                'title' => 'Mencatat Transfer Pengajuan',
                'summary' => 'Periksa rekening tujuan, invoice dan catatan pembayaran pengajuan transfer yang disetujui.',
                'roles' => ['KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan penerima dan rekening dengan dokumen pembayaran. Update bank sumber mencatat bank dan tanggal pembayaran; tindakan ini tidak menjalankan transfer bank.',
                    'SUPER_ADMIN' => 'Periksa catatan pembayaran pada konteks peran yang aktif. Cetakan mengikuti pengajuan yang dipilih, bukan seluruh baris hasil filter.',
                ],
            ],
            'pencairan-cash' => [
                'title' => 'Mencatat Pengambilan Dana Tunai',
                'summary' => 'Pantau sisa pencairan, buka data pengambilan dan cetak bukti sesuai transaksi.',
                'roles' => ['KEUANGAN', 'PIC_EVENT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Catat pengambilan sesuai penyerahan uang sebenarnya. Sisa memperhitungkan dana yang diambil dan pengembalian pencairan.',
                    'PIC_EVENT' => 'Koordinasikan pengambilan dengan Keuangan. Akses halaman dan kemampuan mencatat tetap mengikuti wewenang akun Anda.',
                    'SUPER_ADMIN' => 'Untuk memeriksa input pengambilan, gunakan konteks Keuangan sesuai izin aplikasi. Akses baca tidak otomatis memberi hak input.',
                ],
            ],
        ];

        $topics = [];
        foreach ($definitions as $key => $definition) {
            $topics[$key] = [
                'key' => $key,
                'category' => 'panduan-halaman',
                'badge' => 'Langkah Kerja',
                'icon' => 'heroicon-o-question-mark-circle',
                'file' => "../panduan-pengguna/{$key}.md",
                'audience' => 'operasional',
                'module' => 'Pencairan',
                'verified_at' => '28 Oktober 2026',
                'owner' => 'Pengelola Sistem · proses Keuangan',
                'related' => ['fase-persiapan', 'cash-in'],
                ...$definition,
            ];
        }

        return $topics;
    }
}
