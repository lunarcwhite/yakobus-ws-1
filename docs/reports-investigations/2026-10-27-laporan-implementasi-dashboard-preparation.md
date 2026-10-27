# Implementasi Dashboard Preparation

- Tanggal: 2026-10-27.
- Pemicu: pengguna meminta implementasi Dashboard Preparation terlebih dahulu.
- Status: selesai dan terverifikasi; seluruh pengujian wajib lulus.
- Cakupan: halaman baru, sumber perhitungan bersama, rincian, PDF dan Excel. Dashboard Anggaran lama serta Reporting terpisah belum dipindahkan pada tahap ini.

## Ringkasan eksekutif

Dashboard Preparation membandingkan Planning dengan seluruh pengajuan operasional dan honor. Pembayaran dipisahkan dari pengajuan dan status approval: cash berdasarkan pengambilan, transfer berdasarkan tanggal pembayaran dan honor berdasarkan Dibayarkan pada rekap bertanggal. Tidak ada filter BOS/investasi; investasi tetap diberi penanda. Seluruh kanal memakai satu dataset yang telah diotorisasi.

## Entitas dan bukti sumber

Schema fisik database lokal telah diperiksa pada project, investasi, event, frekuensi, anggaran, rincian pencairan, pengambilan cash, transfer, pengajuan honor, rekap honor, rincian honor dan honor ekskur. Migration penambahan/perubahan FK dibaca untuk memastikan hubungan pengajuan-frekuensi, rincian-anggaran, pengambilan-pengajuan, transfer-pengajuan dan pengajuan honor-rekap.

Pembacaan read-only database lokal dalam konteks akun Finance yang terlihat pada browser menghasilkan 284 kelompok dan 1.502 sumber pengajuan; Planning Rp5.325.291.940, pengajuan operasional Rp1.002.629.926, honor Rp244.845.000, Preparation Rp1.247.474.926, penerimaan Rp1.021.295.926. Ini bukti eksekusi, bukan audit kebenaran seluruh transaksi produksi.

## Kronologi dan audit trail

Tidak ada mutasi transaksi, pembayaran, approval atau activity log produksi. Pengujian memakai SQLite in-memory dan preview browser memakai SQLite fixture terisolasi dalam storage/framework/testing/dashboard-preparation. Sesi browser pengguna tidak diubah. Perubahan yang sudah ada di working tree sebelum pekerjaan ini dipertahankan.

## Analisis dan keputusan

Definisi Preparation lama bercampur antara pengambilan cash dan pengajuan non-cash/honor. Pengguna menetapkan definisi baru seluruh pengajuan dengan informasi pembayaran terpisah. Karena implementasi dilakukan bertahap, kalkulator lama tidak diubah sepihak. Dashboard baru mempunyai kontrak eksplisit; dashboard Reporting kelak perlu memakai kontrak Preparation yang sama.

Alokasi pembayaran rekap honor dilakukan sebelum filter unit agar satu unit tidak mengambil seluruh pembayaran rekap lintas unit. Nominal honor berasal dari pengajuan tersimpan; tidak menghitung ulang fee/transport dan tidak menganggap approval sebagai pembayaran. Total operasional harus cocok dengan rincian. Data wajib yang invalid menghentikan kalkulasi dan penerbitan dokumen.

Pengujian menemukan scope tahun aktif pada relasi dapat menghilangkan event historis untuk role unit. Halaman baru menurunkan event dari project terotorisasi dan mengawal PIC Event secara eksplisit, termasuk pada tahun historis. Uji browser menemukan lebar minimum form dan kolom modal menyebabkan halaman melebar/teks tersusun per huruf; grid dibatasi dan tabel modal diberi lebar baca minimum dengan scroll lokal.

## Solusi dan inventaris perubahan

Rincian aturan, formula, ACL, profil kolom, lifecycle dan diagram berada di [alur Dashboard Preparation](../alur-phase/dashboard_preparation.md).

- Halaman dan form filter baru: [DashboardPreparation](../../app/Filament/Pages/Anggaran/DashboardPreparation.php).
- Perhitungan dan sumber data: [PreparationBudgetReport](../../app/Services/Budget/PreparationBudgetReport.php).
- PDF/Excel: [controller](../../app/Http/Controllers/Cetak/CetakPreparationController.php), [exporter](../../app/Exports/PreparationBudgetExport.php), [template PDF](../../resources/views/pdf/dashboard-preparation.blade.php).
- Sumber angka: modal menampilkan ID pengajuan, item anggaran, event/frekuensi, pengambilan, tanggal pembayaran transfer dan rekap honor bertanggal.
- Excel mencakup Ringkasan, Sumber Preparation dan Sumber Planning; angka numerik dapat dijumlahkan.

## Verifikasi

- Baseline sebelum perubahan: 31 test, 221 assertion lulus (MonitoringBudgetTableTest, BudgetReconciliationTest, BudgetScorecardDashboardTest dan CetakProgramKerjaTest).
- Regresi final terkait: 131 test, 956 assertion lulus, termasuk 17 test dashboard baru. Pengujian dashboard setelah perubahan CSS terakhir juga lulus: 17 test, 105 assertion.
- PDF nyata: dua halaman fixture; teks total Rp1.600/Rp550, ID sumber dan pengecualian project di luar pencarian diperiksa dari file PDF. Halaman dirender dengan Poppler dan diperiksa visual.
- Excel nyata: dibaca ulang memakai PhpSpreadsheet; total sama dengan kalkulator, sel nominal bertipe numerik, sumber transaksi/rekap ada dan project yang tidak cocok filter tidak ikut.
- Browser fixture: tema terang/gelap, viewport 390px, lebar halaman sama dengan viewport, scroll tabel lokal, aksi kanan/sticky, rincian baris pertama/terakhir dan penelusuran pengambilan parsial diperiksa.
- Formatter Pint lulus pada enam file PHP baru. Full suite final: 1.754 test lulus, 10.416 assertion, 0 failure/error, durasi 739,02 detik.

## Batas tahap ini

Dashboard Reporting terpisah dan pengurangan widget pada Dashboard Anggaran lama belum dilakukan karena pengguna meminta mulai dari Preparation. Browser yang diuji memakai fixture, bukan autentikasi produksi; perhitungan read-only pada database lokal berhasil. Seluruh pengujian wajib lulus; commit mengikuti kebijakan auto-commit dengan staging terbatas pada pekerjaan ini.
