# Laporan Implementasi Dashboard Finance

- **Tanggal:** 21 Oktober 2026
- **Status:** Implementasi versi pertama selesai dan teruji; kebutuhan redesain masih terbuka karena hasil dinilai belum memuaskan oleh pengguna. Lihat [backlog tindak lanjut](2026-10-21-backlog-tindak-lanjut-pola-2-4-dashboard-finance.md).
- **Referensi:** `Catatan Target Sistem WS1`, konfirmasi bisnis di task dashboard Finance

## Ringkasan

Dashboard Finance baru menampilkan dua KPI pencairan, antrean LPJ berbudget yang menunggu Finance, dan monitoring event berbudget. Halaman dibatasi untuk role aktif `KEUANGAN`; tautan mengarah ke halaman proses yang sudah ada sehingga tidak menggandakan approval atau mutasi.

## Definisi yang Disepakati

- **Pengajuan Dicairkan Penuh (%):** pengajuan approved Finance yang seluruh nilai pencairannya sudah diterima dibanding semua pengajuan approved Finance bernilai positif.
- **Realisasi Pencairan (%):** nominal Cash yang tercatat di kwitansi ditambah nominal Transfer yang tanggal pembayarannya tercatat dibanding total pengajuan approved Finance bernilai positif.
- Cash parsial dihitung pada metrik nominal, bukan hitungan pengajuan penuh.
- Transfer diperlakukan sebagai dibayar saat Finance mencatat `tanggal_pembayaran` di `pengajuan_anggaran_transfer`.
- LPJ non-anggaran dikecualikan. Nilai LPJ mengikuti `LpjBudgetHelper::calculateTotalAnggaran()`. Evaluasi tenggat H+30 tetap memakai halaman Dashboard Evaluasi Kuartal.

## Sumber Data dan Batas Perubahan

KPI membaca `pengajuan_pencairan_anggarans`, `pengajuan_anggaran_diambil`, `transfer_pencairan_anggaran`, dan `pengajuan_anggaran_transfer`. Tabel monitoring menggunakan data project/event dan anggaran perencanaan tahun pelajaran aktif. Dashboard bersifat baca-saja; proposal, event, dan LPJ tetap diproses di halaman yang telah tersedia.

## Verifikasi

Baseline targeted tests lulus sebelum perubahan. Test baru `tests/Feature/Finance/DashboardKeuanganTest.php` lulus (4 test, 23 assertion), termasuk pembatasan role, rumus Cash/Transfer, simulasi unit, dan render kedua tabel Filament. Regresi LPJ, pencairan, dan evaluasi kuartal lulus (29 test, 161 assertion). Full suite lulus (1.123 test, 5.973 assertion; 4 proses paralel). Pint untuk 6 file PHP dan `git diff --check` lulus.

Perubahan tidak menambah ekspor atau cetak; halaman baru bersifat baca-saja dan menautkan pengguna ke alur proses existing.
