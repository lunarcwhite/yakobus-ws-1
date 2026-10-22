# Audit paritas filter Dashboard Anggaran dan Cetak Rekap

- Tanggal: 2026-10-22 (Asia/Jakarta).
- Pemicu: permintaan pengguna membandingkan `/admin/dashboard-anggaran` dengan `/program-kerja/cetak-rekap`.
- Status: implementasi selesai; targeted dan full suite lulus. Browser aplikasi membutuhkan login.
- Modul: Dashboard Budget, Monitoring Budget, Cetak Rekap Program Kerja, PDF dan Excel.

## Ringkasan eksekutif

Pada audit awal, filter `selisih_budget` (Selisih Design vs Planning) belum dibaca controller cetak rekap. Tiga filter approval hanya dipertahankan sebagai hidden input. Atas instruksi implementasi pengguna, keempat filter sekarang tersedia sebagai select pada form cetak; default `only_budgeted` disamakan menjadi aktif.

## Implementasi setelah audit

- Query event cetak menggunakan perbandingan subquery Design/Planning yang sama dengan Monitoring Budget, dengan sumber dana dan Approved Planning aktif. Project tanpa event cocok dikeluarkan; event lain dalam project yang sama tidak ikut dihitung.
- ID event hasil filter dipakai untuk cash-in/defisit, pembayaran operasional dan rekonsiliasi sumber. Preview, PDF dan Excel memakai dataset yang sama.
- Honor rutin non-event dikecualikan ketika filter selisih aktif karena tidak memiliki pasangan Design/Planning event; honor ekskur mempertahankan kontrak level project terpilih. Penjelasan cakupan ditambahkan pada form, PDF dan Excel.
- Hidden input approval fase diganti select; hidden `only_approved_plh` dihapus agar Status Approval eksplisit menjadi satu kontrol status project pada form. Parameter toggle lama tetap dibaca controller saat URL masuk tidak menyediakan status eksplisit.
- Styling form memakai Vanilla CSS, variabel warna, selector `.dark` dan grid responsif.
- Dokumentasi [fase budget](../alur-phase/budget_phase.md#61-filter-cetak-rekap-program-kerja) diselaraskan. Matriks dan analisis berikut merekam kondisi audit awal sebelum implementasi.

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

## Tindakan perbaikan

Kontrol terlihat, filter selisih, default berbudget dan keluaran hilir telah diimplementasikan sebagaimana uraian di atas. Filter selisih pada kartu/grafik dashboard tidak diperluas: cakupan dashboard tetap Monitoring Budget. Tidak ada perubahan schema, transaksi atau status approval.

## Verifikasi dan keterbatasan

Baseline gabungan cetak dan scorecard: 66 test/586 assertion lulus sebelum perubahan. Sandbox semula tidak dapat membuka `vendor/autoload.php`; pengujian berhasil setelah dijalankan dengan akses dependensi di luar sandbox. Dua test regresi baru memeriksa form/default, nilai pilihan, event saudara, sumber BOS/non-BOS, pengaruh Approved Planning, cash-in, rekonsiliasi, serta file XLSX/PDF dari endpoint sebenarnya. Test akses lama diperjelas dengan `only_budgeted=0` saat fixture tidak memiliki anggaran, mempertahankan assertion akses unit asli; percobaan lintas unit juga menyertakan `selisih_budget=1`.

Verifikasi schema untuk query pembanding: migration event 2025-11-07, FK `anggaran_program_kerja.id_tanggal_pelaksanaan_kegiatan` 2026-01-23, rename snapshot menjadi `id_tgl_event` 2026-04-26, perubahan FK cascade 2026-05-28, kolom `input_phase` 2026-04-15 dan perubahan nominal decimal(18,5) 2026-09-28. Subquery menggunakan helper yang sama dengan Monitoring Budget. Test runtime memakai SQLite; kondisi database MySQL yang berjalan tidak diklaim telah diinspeksi.

Hasil pengujian:

- `php artisan test tests/Feature/Cetak/CetakProgramKerjaTest.php tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php tests/Feature/Scorecard/BudgetScorecardDashboardTest.php tests/Feature/Security/UrlAntiIdorAccessTest.php --compact`: 78 test/807 assertion lulus. Dua test akses pada awal targeted masih mengasumsikan default tanpa filter berbudget; parameter eksplisit `only_budgeted=0` mempertahankan pengujian project tanpa anggaran dan assertion otorisasi yang sama.
- `php artisan test --compact`: **1.185 test/6.653 assertion lulus, 0 failure/error**, durasi 1.082,62 detik. Full suite mencakup assertion tambahan untuk pemilihan event saat Approved Planning aktif dan pengembalian honor rutin saat filter selisih dimatikan.
- Log tersimpan pada `storage/framework/testing/filter-parity-baseline.log`, `filter-parity-targeted.log`, dan `filter-parity-full-suite.log` (artefak lokal, tidak di-commit).
- PDF endpoint nyata: `storage/framework/testing/budget-sync/recap-difference.pdf`, dua halaman dirender dengan Poppler dan diperiksa secara visual; teks diverifikasi memakai pypdf. Project cocok, keterangan filter dan nominal Rp 1.000,12 tersedia; project yang tidak cocok tidak tercetak. XLSX endpoint nyata `recap-difference.xlsx` dibaca kembali dengan PhpSpreadsheet, membuktikan nominal numerik 1000.12345 dan penghilangan project lain.
- `php -l` untuk controller dan file test scorecard serta `git diff --check` lulus; tautan relatif laporan valid.

Halaman browser aplikasi mengarah ke login; pemeriksaan interaktif pada data aplikasi dan tema/layar sempit belum terverifikasi. Navigasi browser ke fixture HTML lokal diblokir kebijakan protokol browser dan tidak dilanjutkan melalui workaround; struktur form diverifikasi melalui DOM pada test HTTP. Tidak ada klaim verifikasi browser terautentikasi atau database MySQL yang berjalan.
