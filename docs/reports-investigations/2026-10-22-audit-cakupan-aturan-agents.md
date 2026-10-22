# Audit cakupan aturan AGENTS.md terhadap perubahan terbaru

## Metadata

- Tanggal: 22 Oktober 2026, Asia/Jakarta.
- Pemicu: pengguna menanyakan pekerjaan yang sudah dibuat tetapi belum masuk AGENTS.md.
- Status: selesai; keenam aturan ditambahkan ke AGENTS.md atas instruksi pengguna.
- Lingkup: perbandingan AGENTS.md dengan implementasi/laporan terbaru 21–22 Oktober 2026, bukan audit seluruh riwayat repository.

## Ringkasan eksekutif

Pengelompokan header tabel sudah tercakup pada Bagian 5.B. Aksi per baris/sticky/popover juga sudah tercakup pada 5.A. Aturan berikut telah diterapkan tetapi belum dijelaskan eksplisit di AGENTS.md. Sebagian sudah memiliki payung umum seperti konsistensi hilir dan memoization; rincian bisnis atau batas teknisnya masih berada dalam dokumentasi modul/laporan.

## Identifikasi entitas dan kesenjangan awal

| Topik | Yang belum tercakup eksplisit | Bukti |
|---|---|---|
| Preparation dan pembayaran | Basis campuran Cash diambil proporsional, pengajuan non-Cash dan honor selain ditolak Finance; pembayaran operasional dipisah. Transfer tercatat memakai tanggal pembayaran Finance tanpa kewajiban bukti; bukan verifikasi mutasi bank. Bagian 7 saat ini masih menyederhanakannya menjadi Dana Dicairkan/Pencairan Disetujui + Honor Disetujui sehingga perlu diselaraskan. | [Laporan Preparation](2026-10-22-investigasi-judul-scorecard-preparation.md) |
| Approved Planning | strict_planning membatasi Planning pada event dengan proposal final readyForPersiapan(); toggle tidak mengubah fase lain dan harus konsisten di seluruh kanal. | [Laporan Approved Planning](2026-10-21-perbaikan-approved-planning-proposal.md) |
| Keselarasan sumber budget | Design berasal dari snapshot per BOS/non-BOS sesuai aturan sumber; Planning berasal dari anggaran aktif. SPP berarti seluruh non-BOS termasuk sumber null. Total memakai empat sel investasi/non-investasi × BOS/non-BOS agar irisan tidak dihitung ganda; ringkasan mengikuti query tabel terfilter/pencarian. | [Laporan keselarasan](2026-10-21-perbaikan-keselarasan-budget-lintas-halaman.md) |
| Optimasi query/cache | ReadQueryContext dibatasi request/koneksi/PDO dan memiliki invalidasi tulis/DDL/transaksi; kalkulasi record memakai WeakMap; rincian modal tidak perlu menghitung ulang kartu. Bagian 10.6 sudah memuat pedoman memoization model tetapi belum merujuk pola optimasi ini. | [Laporan optimasi query](2026-10-21-perbaikan-query-dashboard-budget-dan-drilldown.md) |
| Status loading dashboard | Satu hasil kalkulasi untuk judul/series per lifecycle; pelacakan request bersamaan, event grafik siap, error/retry dan cleanup navigasi. Selesai loading tidak berarti widget lazy di luar viewport telah dimuat. Hasil fixture tidak boleh diklaim sebagai waktu produksi. | [Laporan loading](2026-10-21-perbaikan-pola-6-loading-dashboard-budget.md) |
| Rentang kalender | Filter daftar API kalender memakai irisan tanggal inklusif per occurrence, bukan hanya tanggal mulai di dalam rentang; tanggal event asli dipertahankan dan tanggal null tidak diganti secara diam-diam. Bagian 6 menjelaskan format jadwal/grouping, belum aturan irisan API ini. | [Laporan kalender](2026-10-21-perbaikan-pola-4-rentang-kalender.md) |

## Kronologi dan jejak audit

Pemeriksaan read-only dilakukan pada log commit, AGENTS.md dan enam laporan implementasi terkait. Tidak ada akses atau mutasi data bisnis/aktivitas pengguna. Hasil diarsipkan dalam laporan ini sesuai Bagian 15; indeks laporan diperbarui.

## Analisis dan tindak lanjut

AGENTS.md sudah memiliki aturan lintas modul, tetapi belum seluruh keputusan terbaru dirujuk. Prioritas pertama ialah memperbaiki narasi Bagian 7 yang berpotensi menyesatkan perhitungan Preparation. Tambahan berikutnya sebaiknya berupa prinsip singkat dan tautan ke dokumentasi bisnis, bukan menyalin seluruh detail implementasi ke AGENTS.md. Temuan ini tidak berarti fitur belum dibuat atau test sebelumnya gagal. Belum dilakukan audit menyeluruh terhadap fitur lama lain, sehingga daftar ini bukan daftar lengkap seluruh repository.

## Verifikasi

Perubahan hanya laporan dan indeks. Review isi, pengecekan tautan lokal yang ditambahkan, dan git diff --check dilakukan. Suite aplikasi tidak diulang dan hasil runtime pada laporan terdahulu tidak diklaim sebagai pengujian baru. AGENTS.md tidak diubah pada audit ini.

## Penyelesaian

Atas instruksi pengguna, keenam aturan sudah dimasukkan ke [AGENTS.md](../../AGENTS.md): Bagian 6.F untuk irisan kalender API; Bagian 7.2 diperbarui untuk Preparation/pembayaran/rasio; Bagian 7.4–7.6 untuk Approved Planning, Design/Planning/sumber dan loading; Bagian 10.7 untuk query/cache dalam request. Tabel temuan di atas merekam kondisi sebelum pembaruan, bukan kesenjangan yang masih terbuka.

Pembaruan hanya dokumentasi dan tidak mengubah perilaku aplikasi. Tidak menambah contoh kode runtime. Isi dibandingkan dengan budget_phase.md, ReadQueryContext dan laporan implementasi terkait; tautan baru serta git diff --check diperiksa. Suite aplikasi tidak diulang untuk perubahan dokumentasi ini.
