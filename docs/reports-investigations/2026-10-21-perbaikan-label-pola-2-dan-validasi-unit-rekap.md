# Perbaikan label Pola 2, cakupan honor, dan validasi unit rekap

## 1. Metadata

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Pemicu: pengguna meminta status dokumentasi dirapikan, istilah Pola 2 diterapkan, dan penggantian unit tidak valid dihentikan.
- Acuan awal: commit `a7ad27cc`, branch `dev`, working tree bersih.
- Status: selesai untuk lingkup yang disetujui; full suite final 1.131 test dan 6.107 assertion lulus. Panduan Persekolahan tetap ditunda.
- Rujukan: [audit Pola 2](2026-10-20-laporan-audit-pola-2-label-definisi-angka.md), [audit Pola 4](2026-10-21-laporan-audit-pola-4-filter-cakupan-data.md), dan [backlog](2026-10-21-backlog-tindak-lanjut-pola-2-4-dashboard-finance.md).

## 2. Ringkasan

Status dokumentasi membedakan audit, implementasi, dan penerimaan hasil: API daftar kalender sudah ditindaklanjuti; Dashboard Finance versi pertama teruji tetapi redesain masih terbuka. Pola 2 belum selesai seluruhnya karena Panduan Persekolahan tetap ditunda.

Label kini menjelaskan cakupan data sebenarnya. Pengguna juga mengonfirmasi perubahan bisnis honor: Preparation mencakup seluruh pengajuan selain ditolak Finance, termasuk yang belum disetujui. Reporting tetap mengikuti Approved Reporting (default hanya Approved Finance). Pengguna memilih HTTP 403 untuk filter unit yang tidak tersedia/tidak berhak pada Rekap Latar Belakang, konsisten pada preview, PDF, dan Excel.

## 3. Entitas dan batas data

Data yang dibaca mencakup anggaran event, snapshot Design, rincian pencairan, pengambilan Cash, `pengajuan_honors`, `rincian_honor`, `honor` (model HonorEkskur), LPJ, Cash In, Defisit, dan organisasi pengguna. Tidak ada perubahan schema, transaksi produksi, atau state machine approval.

Kolom honor ditelusuri pada migration pembentukan rincian honor 25 Mei 2026, penambahan FK anggaran 2 Juni 2026, migrasi pengajuan honor polimorfik 4 Juni 2026, penambahan tahun 7 Juli 2026, serta perubahan rincian honor Juli dan presisi moneter September 2026. Query baru menggunakan agregator yang sudah ada; query scope status memakai `pengajuan_honors.status_approval`. Bukti migration repository bukan bukti schema produksi telah termigrasi.

## 4. Kronologi dan audit trail

1. Membaca ulang pedoman, laporan, kode, dan test; baseline utama lulus 85 test, 660 assertion.
2. Menemukan cakupan honor kedua fase sebelumnya dikendalikan Approved Reporting. Meminta keputusan pengguna sebelum mengubah cakupan.
3. Pengguna memilih semua pengajuan honor selain ditolak Finance untuk Preparation, serta HTTP 403 untuk filter unit tidak valid.
4. Menelusuri dampak hingga rincian sumber, chart, monitoring, peringatan budget, rekap honor, serta rekap project web/PDF/Excel.

Tidak membaca activity log atau database produksi; tidak ada atribusi pelaku atau penyebab transaksi historis. Semua nominal pembeda berasal dari fixture SQLite.

## 5. Akar masalah

- Label Planning selalu mengklaim terkunci walau Approved Planning nonaktif.
- Preparation disebut dana dicairkan meski mencakup pengajuan honor dan non-Cash belum membuktikan pembayaran.
- Reporting menyebut realisasi honor dan kepatuhan LPJ, padahal nominal honor adalah total pengajuan dan rasionya membandingkan uang.
- Honor event maupun non-event memakai cakupan status yang sama di kedua fase. Menyesuaikan satu kartu saja akan membuat total rincian/chart/rekap berbeda.
- Filter unit rekap latar belakang tidak valid diganti ke unit pertama/all sebelum query, sehingga hasil tidak lagi mengikuti pilihan pengguna.

## 6. Implementasi dan kanal hilir

- [Kartu budget](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php) dan [rincian](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php): Total Pencairan & Pengajuan Honor (Preparation); Planning menjelaskan filter aktif; Reporting menyebut pengajuan honor sesuai approval, bukan nota.
- Serapan Pencairan = Preparation / Planning; Serapan LPJ monitoring = Reporting / Planning (termasuk honor pengajuan). Rasio Reporting / Preparation membandingkan nominal, bukan jumlah LPJ selesai. Sisa dijelaskan beserta batas nol dan perbedaannya dari saldo kas.
- [BudgetStat](../../app/Utils/Budget/BudgetStat.php) memisahkan honor Preparation dan Reporting hingga bulan kontribusinya. Honor Ekskur memakai resolusi transport yang sama untuk masing-masing cakupan; record tanpa pengajuan tidak menyumbang total pengajuan.
- [Chart](../../app/Filament/Widgets/Anggaran/BudgetPhaseChartWidget.php), [monitoring](../../app/Filament/Widgets/Anggaran/MonitoringBudget.php), [peringatan budget](../../app/Filament/Widgets/Anggaran/BudgetHealthAlerts.php), serta rincian unit memakai total honor Preparation tersendiri. Formula LPJ/plafon operasional dan default helper approval tidak diubah.
- [Controller rekap project](../../app/Http/Controllers/Cetak/CetakProgramKerjaController.php) membawa cakupan yang sama ke preview/PDF/Excel, termasuk honor Ekskur per project, honor terpusat dan rekonsiliasi Preparation yang independen dari fase terpilih.
- [Rekap honor](../../app/Http/Controllers/Cetak/CetakHonorController.php) menyediakan filter eksplisit `not_rejected_finance` agar CTA Preparation tidak memakai filter lama yang hanya memuat sebagian status. Pilihan lama tetap memiliki arti semula.
- Rekap Latar Belakang menolak unit lintas akses, tidak tersedia, kosong eksplisit, format salah, dan array dengan HTTP 403. Parameter yang tidak dikirim tetap memakai pilihan default `all` yang sudah ada, dengan ACL tetap berlaku. Daftar role tidak diperluas.
- [Dropdown Rekap Latar Belakang](../../resources/views/cetak/rekap-program-kerja-latar-belakang.blade.php) memakai daftar organisasi yang diizinkan controller, termasuk untuk UNIT/KEPALA_UNIT. Pembacaan `user.id_organization` lama dan pemilihan record pertama dihapus agar form tidak mengirim unit kosong pada akun dengan pivot multi-unit. Nilai pilihan dan propagasi FormData ke URL PDF/Excel diperiksa.

Kalender, redesain Dashboard Finance, Panduan Persekolahan, perubahan rumus di luar persetujuan honor, dan perbaikan transaksi historis tidak dikerjakan.

## 7. Verifikasi

- Baseline utama: 85 test, 660 assertion; baseline honor/dashboard tambahan: 24 test, 171 assertion; baseline detail event: 7 test, 48 assertion.
- Targeted gabungan label/scorecard/cetak/anti-IDOR/helper: 119 test lulus, satu fixture Ekskur gagal karena model otomatis membuat pengajuan saat `saved` lalu fixture menambahkan pengajuan kedua. Fixture diperbaiki dengan `withoutEvents` terbatas saat membuat record Ekskur; eksekusi kode aplikasi tetap di luar callback. Uji ulang `php artisan test tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php --filter="pending ekskur" --compact` lulus 1 test, 8 assertion. Tidak melonggarkan aturan hitung atau assertion nilai yang diharapkan.
- Targeted final hulu filter: `php artisan test tests/Feature/Security/UrlAntiIdorAccessTest.php --compact` lulus **10 test, 154 assertion**, termasuk pemeriksaan DOM pilihan unit, request lintas unit, ID tidak tersedia, format salah/array, serta jalur web/PDF/Excel yang sah.
- **Full suite final:** `php artisan test --parallel --processes=4 --compact` lulus **1.131 test, 6.107 assertion, 0 failure/error**, exit code 0, durasi 294,37 detik. Log lokal: `storage/framework/testing/pola2-full-suite-final.log`. Paralelisasi hanya proses test. Run sebelumnya dihentikan sebelum selesai ketika perbaikan dropdown multi-unit ditemukan; bukan bukti regresi final.
- Beberapa run sandbox gagal membaca `vendor/autoload.php`; run di luar sandbox dengan izin digunakan untuk hasil pengujian. Tidak memasang dependency baru.
- XLSX nyata dibuka kembali dengan PhpSpreadsheet dan openpyxl. Footer total fixture Preparation = 670 dan Reporting = 335. Chart, sumber rincian, rincian unit dan controller rekap memuat nilai yang sama; monitoring event menampilkan 270 dan 135 karena honor terpusat terpisah dari event. Kasus Ekskur membuktikan 200 versus 100, dengan pengajuan ditolak dan record tanpa pengajuan dikeluarkan.
- Dua PDF nyata masing-masing dua halaman dibuat melalui controller. pypdf memverifikasi nilai/label; seluruh empat halaman dirender Poppler dan diperiksa: header, tabel, nominal, catatan, tanda tangan, dan judul Preparation yang panjang terbaca tanpa terpotong/bertumpuk. Poppler mengeluarkan peringatan font Symbol/ArialUnicode; teks yang diubah tetap terbaca pada hasil render.
- Sintaks seluruh PHP yang berubah, review diff, tautan lokal dokumentasi dan `git diff --check` lulus. Artefak pengujian tetap lokal pada `storage/framework/testing/pola2-labels/` dan tidak di-commit.
- Batas: SQLite tidak membuktikan kompatibilitas seluruh constraint MySQL; tidak ada reproduksi produksi, inspeksi browser penuh/light-dark, atau uji frontend kalender eksternal. Tidak ada klaim audit performa selesai.
