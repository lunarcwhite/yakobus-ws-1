# Audit paritas filter Dashboard Anggaran dan Cetak Rekap

- Tanggal: 2026-10-22 (Asia/Jakarta).
- Pemicu: permintaan pengguna membandingkan `/admin/dashboard-anggaran` dengan `/program-kerja/cetak-rekap`.
- Status: terverifikasi melalui kode; belum diverifikasi pada browser/runtime.
- Modul: Dashboard Budget, Monitoring Budget, Cetak Rekap Program Kerja, PDF dan Excel.

## Ringkasan eksekutif

Filter `selisih_budget` (Selisih Design vs Planning) tersedia pada form dashboard dan diterapkan pada query Monitoring Budget, tetapi tidak dibaca controller cetak rekap dan tidak tersedia pada form cetak. Tiga filter approval tersedia pada backend cetak namun hanya dipertahankan sebagai hidden input, sehingga belum dapat diubah langsung melalui form cetak.

## Identifikasi entitas dan cakupan

Audit konfigurasi filter dan aliran parameter, tanpa membaca atau mengubah record finansial. Tidak ada ID event, transaksi, atau unit spesifik yang menjadi objek audit.

| Filter dashboard | Parameter cetak | Hasil perbandingan |
|---|---|---|
| Tahun Pelajaran (`tahun_pelajaran`) | `tahun_ajaran` | Tersedia, cetak juga menyediakan Semua Tahun Ajaran |
| Unit/Division (`organization_id`) | `organization` | Tersedia; akses mengikuti konteks pengguna |
| Filter Kategori/Tipe Budget (`budget_filter`) | `budget_filter` | Tersedia dengan tujuh pilihan yang sama |
| Approved Executive Director (`only_approved_plh`) | `only_approved_plh`, `status_approval` | Backend tersedia; form memakai Status Approval dan hidden input apabila parameter toggle dikirim |
| Approved Planning (`strict_planning`) | `strict_planning` | Backend tersedia; hanya hidden input kondisional, belum ada kontrol pilihan |
| Approved Preparation (`approved_preparation`) | `approved_preparation` | Backend tersedia; hanya hidden input kondisional, belum ada kontrol pilihan |
| Approved Reporting (`approved_reporting`) | `approved_reporting` | Backend tersedia; hanya hidden input kondisional, belum ada kontrol pilihan |
| Hanya Event Berbudget (`only_budgeted`) | `only_budgeted` | Tersedia, tetapi default dashboard aktif dan cetak nonaktif |
| Selisih Design vs Planning (`selisih_budget`) | Tidak dibaca | Belum didukung form maupun controller cetak |

## Kronologi dan jejak audit

Pada sesi 2026-10-22 dilakukan pembacaan form dashboard, query Monitoring Budget, controller cetak, Blade cetak, pembangun tautan scorecard dan exporter Excel. Tidak dilakukan mutasi data atau pemeriksaan `activity_logs`; kronologi transaksi dan causer tidak relevan untuk perbandingan konfigurasi ini.

## Analisis akar perbedaan

1. [DashboardAnggaran](../../app/Filament/Pages/Anggaran/DashboardAnggaran.php) mendefinisikan sembilan kontrol filter.
2. [MonitoringBudget](../../app/Filament/Widgets/Anggaran/MonitoringBudget.php) menerapkan `selisih_budget` sebagai perbandingan subquery Design dan Planning pada level event. Filter ini tidak boleh dianggap otomatis memfilter seluruh kartu/grafik dashboard.
3. [CetakProgramKerjaController](../../app/Http/Controllers/Cetak/CetakProgramKerjaController.php) membaca tiga parameter approval dan menggunakannya pada kalkulasi fase terkait, tetapi tidak membaca `selisih_budget`.
4. [Form cetak](../../resources/views/cetak/rekap-program-kerja.blade.php) menyediakan tujuh select yang terlihat. Tiga approval fase dan `only_approved_plh` hanya menjadi hidden input ketika parameter terkait terdapat pada request.
5. `only_approved_plh` menentukan status default bila `status_approval` tidak dikirim; jika `status_approval` dikirim, nilai status eksplisit dipakai untuk query. Karena itu kontrol Status Approval merupakan padanan fungsional toggle Executive Director, bukan filter yang sepenuhnya hilang.
6. Default `only_budgeted` berbeda: dashboard `true`, controller cetak `false`. Label cetak menyebut project beranggaran, sedangkan implementasi juga mempertahankan project dengan event berbudget walaupun nilai fase terpilih nol.

## Penelusuran hilir

- Tombol PDF dan Excel memakai `FormData(filterForm)` untuk menyusun URL, termasuk hidden input yang ada.
- Preview, PDF, dan Excel menerima `$viewData` dari controller yang sama; [RekapProgramKerjaExport](../../app/Exports/RekapProgramKerjaExport.php) meneruskan data tersebut ke view Excel.
- [BudgetScorecardDetailHelper](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php) meneruskan unit, tahun, tipe budget, status, approval fase dan `only_budgeted` ke tautan cetak; tidak meneruskan `selisih_budget`.
- Dengan implementasi saat audit, menambahkan `selisih_budget` pada URL cetak saja tidak akan menyaring hasil controller.

## Rekomendasi tindakan

Jika penyamaan filter diminta, tambahkan kontrol terlihat untuk tiga approval fase dan dukungan `selisih_budget` dari form hingga query event, rekap project, ringkasan, PDF serta Excel. Tentukan keseragaman default `only_budgeted`. Pertahankan semantik status dan otorisasi unit yang berlaku. Tidak ada perubahan perilaku aplikasi dalam audit ini.

## Verifikasi dan keterbatasan

Analisis statis terhadap file sumber di atas. Semua tautan relatif laporan diperiksa keberadaannya dan `git diff --check` dijalankan. Tidak ada test aplikasi, browser, PDF atau Excel yang dieksekusi; hasil runtime dan isi dokumen keluaran belum diverifikasi. Perubahan hanya berupa dokumentasi audit dan indeks, sehingga suite aplikasi tidak diwajibkan oleh Bagian 1 AGENTS.md.
