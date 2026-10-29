# Audit ulang keluhan Dashboard Budget

## 1. Metadata

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Pemicu: permintaan memeriksa apakah tiga keluhan pengguna sudah diperbaiki.
- Status: audit repository dan targeted test selesai; kebutuhan filter proposal dashboard belum terpenuhi.
- Cakupan: Dashboard Budget, total RKT Project, rekap cetak/PDF/Excel, tab Planning Project.
- Tidak ada perubahan kode aplikasi atau data produksi.

## 2. Ringkasan eksekutif

Keselarasan angka Design dan presisi maksimal dua desimal sudah memiliki implementasi dan regression test yang lulus. Keselarasan berlaku ketika fase, tahun, unit, status approval project dan cakupan sumber/kategori sama. Total RKT hanya menghitung non-BOS dan non-investasi; angka ini tidak mewakili seluruh sumber dana. Karena itu tuntutan satu ringkasan RKT yang sekaligus merinci seluruh sumber belum sepenuhnya terwakili oleh total tersebut.

Keluhan Planning masih relevan jika maksudnya hanya menghitung event yang telah memiliki proposal. Approved Planning dashboard memeriksa snapshot Design pada sumber dana terpilih atau pos baru Planning di project approved, bukan keberadaan/persetujuan proposal. Filter Proposal Disetujui yang sudah dibuat hanya mengatur daftar event tab Planning pada detail Project.

## 3. Entitas dan objek

Entitas terkait: program_kerja, tanggal_pelaksanaan_kegiatan, anggaran_program_kerja, update_anggaran_program_kerja, sumber_danas, approval_proposal dan organization. Tidak ada ID kasus, nominal pembanding, atau unit produksi yang diberikan. Verifikasi menggunakan fixture SQLite, bukan pemeriksaan database produksi atau deployment.

## 4. Kronologi dan audit trail

1. [Perbaikan 20 Oktober](2026-10-20-perbaikan-sinkronisasi-angka-anggaran.md) menyelaraskan sumber angka, Design RKT, filter rekap dan format desimal.
2. [Filter proposal 20 Oktober](2026-10-20-perbaikan-filter-proposal-tab-planning.md) menambahkan filter opsional khusus tab detail Project.
3. Audit ulang 21 Oktober membaca implementasi saat ini dan menjalankan 62 test terkait.

Tidak ada pembacaan activity log produksi; tidak ada kesimpulan mengenai pelaku, waktu transaksi, kondisi cache browser atau versi server pengguna.

## 5. Analisis akar masalah per keluhan

### 1 — Keselarasan Design, RKT dan ekspor

- [Description RKT](../../app/Filament/Resources/ProgramKerjas/Tables/ProgramKerjasTable.php) mengambil project dari getFilteredTableQuery(), lalu menjumlahkan desain dengan exclude_bos=true dan exclude_investasi=true. Labelnya menyatakan Design (SPP, non-investasi).
- [Dashboard](../../app/Filament/Pages/Anggaran/DashboardAnggaran.php) menyediakan enam pilihan filter BOS/investasi, default exclude_all, serta default project approved Executive Director.
- [Controller rekap](../../app/Http/Controllers/Cetak/CetakProgramKerjaController.php) memilih calculator sesuai budget_phase dan menerapkan filter sumber. Default budget_phase=all masuk jalur Planning; membandingkan dengan Design membutuhkan pilihan Design secara eksplisit.
- [Calculator](../../app/Utils/Budget/BudgetPhaseCalculator.php) mengambil Design dari snapshot sumber terkait, atau baris Design aktif apabila snapshot sumber tersebut belum ada.
- Non-BOS secara teknis mencakup sumber selain BOS dan sumber null; istilah SPP tidak membuktikan query membatasi sumber hanya ber-slug spp.

Putusan: perbaikan sinkronisasi tersedia dan skenario test lulus, tetapi klaim seluruh nominal produksi pasti sama belum dapat diberikan. Total RKT bukan total semua sumber. Samakan konteks sebelum menyimpulkan terjadi selisih; kebutuhan rincian semua sumber di ringkasan RKT merupakan tambahan cakupan.

### 2 — Planning harus sudah memiliki proposal

- [BudgetStat](../../app/Utils/Budget/BudgetStat.php), getBudgetPhases(): tanpa strict_planning, semua nominal aktif yang lolos filter masuk Planning. Dengan strict_planning, nominal lolos jika event memiliki snapshot sumber terkait atau pos input_phase=Planning berada pada project approved.
- getPlanningBudget() dan getPlanningBudgetSubquery() dalam calculator menerapkan aturan serupa; tidak ada syarat approvalProposal.
- [Grafik bulanan](../../app/Filament/Widgets/Anggaran/AnggaranPerBulanChart.php) meneruskan strict_planning ke BudgetStat::getBudgetPhasesPerMonth(); jadi aturan tersebut memengaruhi grafik, bukan hanya kartu.
- Jika seluruh baris yang terlihat sudah memenuhi syarat snapshot/Planning, toggle dapat menghasilkan angka identik secara sah. Ini penjelasan dari kode, bukan reproduksi sesi pengguna.
- [Filter tab Planning](../../app/Filament/Components/Tabs/ProgramKerjaTabs.php) menggunakan status proposal final, tetapi tidak diteruskan ke kalkulasi dashboard/rekap.

Putusan: belum memenuhi permintaan literal hanya event yang punya proposal. Memiliki proposal, proposal disetujui, dan snapshot Design adalah tiga kriteria berbeda. Test strict planning saat ini membuktikan nominal bisa masuk melalui snapshot/pos Planning tanpa mensyaratkan proposal; kelulusan test itu bukan bukti kebutuhan baru ini terpenuhi.

### 3 — Maksimal dua desimal

[Formatter Rupiah](../../app/Utils/Formater/FormatAngkaJadiMataUang.php) membatasi default tampilan dua desimal dan menghapus nol akhir. Grafik fase, bulanan, kategori, dan sumber dana menggunakan Intl.NumberFormat dengan maximumFractionDigits: 2. [Exporter Excel](../../app/Exports/RekapProgramKerjaExport.php) memberi format #,##0.## pada kolom nominal. Nilai asli tetap disimpan penuh; formula bar Excel dapat memperlihatkan presisi asli.

Putusan: sudah diimplementasikan pada jalur yang diperiksa. Tidak ada pengujian interaksi browser/JavaScript pada audit ini.

## 6. Tindakan dan rekomendasi

Audit ini tidak mengubah aplikasi. Nomor 1 perlu dibandingkan menggunakan Design, unit/tahun/status project dan filter sumber yang sama. Nomor 3 tidak memerlukan pengulangan perbaikan berdasarkan bukti saat ini. Untuk nomor 2, tindak lanjut perlu menetapkan apakah kriteria yang diminta adalah proposal sudah ada, sudah diajukan, atau sudah disetujui, lalu menerapkannya konsisten ke kartu, grafik, monitoring, rincian dan rekap. Jangan menganggap filter tab Project telah menyelesaikan filter dashboard.

## 7. Verifikasi

Perintah yang dijalankan:

```text
php artisan test tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php tests/Feature/Scorecard/BudgetScorecardDashboardTest.php tests/Feature/Cetak/CetakProgramKerjaTest.php tests/Unit/Budget/PlanningProposalFilterTest.php tests/Unit/Budget/MonitoringBudgetTableTest.php --compact
```

Hasil: **62 passed, 451 assertions**, exit 0, 40,66 detik. Termasuk paritas beberapa fase/sumber, closure total RKT, file XLSX nyata yang dibaca ulang untuk nilai/format, output PDF nyata, serta closure filter proposal tab Project. PDF tidak dirender ulang secara visual pada audit ini. Tidak ada test aplikasi baru atau perubahan assertion. Full suite tidak dijalankan ulang karena perubahan hanya dokumentasi; hasil suite historis tidak dinyatakan sebagai run baru.

Review isi, pemeriksaan tautan lokal dan git diff --check dilakukan sebelum commit dokumentasi. Hasil ini tidak membuktikan server pengguna sudah menjalankan kode repository terbaru.
