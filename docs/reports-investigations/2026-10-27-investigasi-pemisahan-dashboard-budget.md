# Kajian awal pemisahan dashboard budget

- Tanggal: 2026-10-27
- Pemicu: kebutuhan pengguna memisahkan Design/Planning, Planning/Preparation, Preparation/Reporting.
- Status: usulan desain; belum implementasi atau verifikasi runtime.
- Cakupan: dashboard anggaran, widget, drill-down, cetak PDF dan Excel.

## Ringkasan eksekutif

Pembagian tiga dashboard sesuai kebutuhan pengguna membantu membedakan alokasi, persiapan pencairan, dan pertanggungjawaban. Fase yang muncul pada dua dashboard harus menggunakan definisi dan dataset identik untuk konteks filter yang sama. Pemisahan perlu meliputi seluruh komponen, bukan hanya kartu ringkasan.

## Identifikasi entitas dan bukti kode

- `app/Filament/Pages/Anggaran/DashboardAnggaran.php`: mendaftarkan enam widget dan filter approval Planning, Preparation serta Reporting dalam satu halaman.
- `app/Filament/Widgets/Anggaran/BudgetStatsOverview.php`: empat fase, Cash In, defisit dan sisa tersedia. Preparation mencakup cash diambil, pengajuan non-cash dan honor; bukan bukti seluruh nominal sudah dibayar.
- `app/Filament/Widgets/Anggaran/MonitoringBudget.php`: query dan deskripsi grup project memuat keempat fase.
- `app/Utils/Budget/BudgetStat.php`: agregasi fase juga menggabungkan honor ekskur, Bina Prestasi dan Pendalaman Materi; inventaris harus mencakup komponen di luar baris anggaran event.
- `resources/views/filament/pages/anggaran/dashboard-anggaran.blade.php`: rekonsiliasi melalui BudgetReconciliation, perlu disesuaikan dengan konteks dashboard.
- `app/Http/Controllers/Cetak/CetakProgramKerjaController.php`: cetakRekap menggunakan viewData untuk PDF dan RekapProgramKerjaExport pada cabang cetak=excel. Kesamaan payload merupakan fondasi, belum bukti paritas dengan dashboard.

## Kronologi dan audit trail

Sesi ini membaca kode atas permintaan desain pengguna. Tidak memeriksa database transaksi atau activity_logs, tidak mengubah data dan tidak menyimpulkan adanya anomali transaksi tertentu.

## Analisis desain

Dashboard saat ini menggabungkan empat tahap yang berbeda makna. Preparation dan Reporting memuat komponen serta status yang tidak setara dengan Design dan Planning. Label pembayaran, pengajuan, persetujuan dan realisasi harus dibedakan secara eksplisit. Filter fase berjalan event harus dibedakan dari pasangan metrik dashboard: menampilkan fase budget tidak otomatis membatasi event ke fase berjalan tersebut.

## Usulan implementasi

| Halaman | Pasangan fase | Fokus |
|---|---|---|
| Dashboard Anggaran | Design dan Planning | Perubahan rencana terhadap pengajuan awal |
| Dashboard Preparation | Planning dan Preparation | Persiapan penggunaan anggaran terhadap rencana |
| Dashboard Reporting | Preparation dan Reporting | Pertanggungjawaban terhadap persiapan |

Gunakan profil halaman eksplisit untuk kartu, grafik, tabel dan filter, serta kalkulator bersama. Planning dan Preparation yang diulang pada dua halaman harus sama pada konteks filter identik. Pertahankan izin unit, tahun pelajaran, sumber dana dan status approval. Jangan menggandakan formula di halaman baru.

Setiap metrik perlu definisi, formula, komponen nominal, status yang dihitung, tanggal/periode yang digunakan, dan drill-down ke record sumber. Rincian honor di luar event harus dapat direkonsiliasi tersendiri. Cash In dan defisit diusulkan berada dalam rekonsiliasi Reporting; angka bersih harus dibedakan dari total kotor dan pembayaran tercatat. Makna selisih jangan otomatis disebut saldo kas atau penghematan.

Sediakan PDF/Excel sesuai profil halaman dengan filter data yang diteruskan otomatis. Metadata dokumen memuat pasangan fase, periode, unit dan approval. Total harus dapat direkonsiliasi ke rincian; komponen tambahan harus tampil eksplisit. Pilihan kolom layar tidak otomatis menjadi filter dataset ekspor.

## Hasil verifikasi dan rencana pengujian

Kajian statis saja; baseline, targeted, full suite, render browser, PDF dan XLSX belum dijalankan. Tidak ada perubahan perilaku aplikasi pada sesi ini. Saat implementasi, baseline relevan mencakup MonitoringBudgetTableTest, BudgetReconciliationTest, BudgetScorecardDashboardTest, ScorecardDashboardAnggaranSyncAuditTest dan CetakProgramKerjaTest. Tambahkan pengujian tiga halaman, closure nyata, isolasi unit, propagasi filter, kesamaan fase lintas halaman, rekonsiliasi komponen honor, serta hasil fisik PDF dan XLSX. Full suite wajib setelah perubahan aplikasi.
