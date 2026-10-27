# Perbaikan modal Monitoring Budget empat fase

## Metadata

- Tanggal: 27 Oktober 2026.
- Pemicu: pengguna menemukan LPJ 7 KAIH berbeda antara kolom Rp1.085.500 dan modal Rp2.263.500, kemudian meminta perbaikan empat fase serta penelusuran pemakai lain.
- Status: implementasi, regresi terarah dan full suite lulus; verifikasi interaksi browser nyata dibatasi alat.
- Modul: Dashboard Anggaran, Monitoring Budget, rincian Design/Planning/Preparation/Reporting dan ekspor rinciannya.
- Tidak ada mutasi transaksi, perubahan approval, migration, perubahan preferensi kolom atau reset filter tersimpan.

## Ringkasan eksekutif

Kolom Monitoring Budget telah memakai filter fase, tetapi modal generik lama hanya menerima record. Akibatnya Reporting menampilkan realisasi yang belum disetujui Finance, Design/Planning mengabaikan sumber dana, dan Preparation selalu memaksa approval Finance serta menonjolkan nilai setelah pengembalian yang berbeda dari kolom gross.

Monitoring kini menggunakan action khusus yang membaca filter terbaru pada saat modal dibuka. Rincian menggunakan query sumber bersama dengan agregat; totalnya diperiksa terhadap ekspresi asli kolom. Design/Planning dirinci per item RAB; Preparation/Reporting menurut frekuensi yang benar-benar terkait. Honor administratif dan pengajuan lintas periode tidak diduplikasi ke setiap tanggal. PDF/XLSX modal memakai builder dan filter yang sama.

## Entitas dan reproduksi lokal

Event **706**, project **347**, nama **7 KAIH: Pemberian Makan Gizi Seimbang**:

| Fase / cakupan | Total builder baru | Rincian |
|---|---:|---|
| Design, semua sumber | Rp11.900.000 | RAB awal tingkat event |
| Planning, Approved Planning nonaktif, semua sumber | Rp11.900.000 | RAB terkini tingkat event |
| Preparation, Approved Preparation aktif, semua sumber | Rp3.937.500 | Agustus Rp1.277.500; September Rp1.260.000; Oktober Rp1.400.000 |
| Reporting, Approved Reporting aktif | Rp1.085.500 | Frekuensi 35966 / 31 Agustus 2026, LPJ 32 Approved Executive Director |
| Reporting, Approved Reporting nonaktif | Rp2.263.500 | Agustus + frekuensi 35967 / 28 September 2026 Rp1.178.000, LPJ 56 Approved Head of Unit |

Skrip baca lokal memanggil builder untuk keempat fase dan memeriksa kolom fisik sembilan tabel sumber. Kueri tidak melakukan login persisten atau mengubah data. Pada Preparation nonapproved, pengajuan November dengan kontribusi nol masih dapat tampil sebagai baris nol; itu bukan pengambilan kas baru.

## Kronologi dan audit trail

1. Audit awal membuktikan enam realisasi tersimpan: Agustus Rp1.085.500 telah melewati Finance, September Rp1.178.000 baru disetujui Kepala Unit.
2. Inventaris pemakai helper/modal serta jalur cetak dilakukan sebelum mengubah kontrak.
3. Baseline 58 test / 627 assertion lulus.
4. Ditambahkan builder/filter/action khusus Monitoring, query item bersama, tampilan ter-scope dan ekspor rinciannya.
5. Regresi terarah 91 test / 850 assertion lulus.
6. Test akhir ekspor 16 test / 147 assertion lulus; full suite akhir **1.789 test / 10.685 assertion lulus**, 0 failure/error, durasi 1.508,06 detik.

Tidak ada mutasi bisnis yang membutuhkan histori `activity_log` baru; audit pelaku dan waktu approval historis tidak diulang. Riwayat awal kasus tersedia pada [laporan investigasi sumber Reporting](2026-10-27-investigasi-sumber-reporting-lpj-dashboard-budget.md).

## Akar masalah dan penyelesaian

| Fase | Akar perbedaan | Perbaikan |
|---|---|---|
| Design | Modal memilih snapshot seluruh event; kalkulator memilih per kelompok sumber | Pemilihan snapshot per BOS/non-BOS, termasuk item yang sudah dihapus |
| Planning | Modal tidak menerapkan sumber dana, status aktif dan gate proposal | RAB terkini mengikuti ketiga syarat; nol ditampilkan eksplisit jika tidak memenuhi |
| Preparation | Modal memaksa Approved Finance dan nilai bersih; kolom mengikuti toggle dan gross | Query pencairan mengikuti toggle/sumber; Cash proporsional; honor selain ditolak; total gross menjadi angka utama |
| Reporting | Modal memasukkan semua realisasi tanpa filter approval | Query baris yang sama dengan agregat; hanya frekuensi yang memenuhi approval/sumber masuk total |

Cash In dan Defisit berada pada bagian rekonsiliasi **seluruh sumber dana event**, di luar total fase. Tidak dilakukan alokasi sumber dana fiktif karena data pergerakan kas tidak selalu mempunyai pemetaan per item RAB. Nominal hilang/non-numerik atau rincian yang tidak sama dengan total kolom ditolak melalui exception, bukan diganti angka dummy.

### File implementasi

- [MonitoringBudget](../../app/Filament/Widgets/Anggaran/MonitoringBudget.php): empat action kolom memakai konteks filter terbaru; nama action dipertahankan.
- [EventBudgetDetailsHelper](../../app/Utils/Event/EventBudgetDetailsHelper.php): factory action Monitoring terpisah; method generik lama tetap tersedia.
- [MonitoringBudgetDetails](../../app/Services/Budget/MonitoringBudgetDetails.php): validasi, otorisasi ulang, sumber baris, grouping dan pemeriksaan total.
- [BudgetPhaseCalculator](../../app/Utils/Budget/BudgetPhaseCalculator.php): agregat honor, pencairan dan realisasi dibangun dari query item yang sama; ekspresi proporsi Cash dipusatkan. Aturan dan nilai agregat tetap.
- [Controller ekspor](../../app/Http/Controllers/Cetak/CetakMonitoringBudgetDetailsController.php) dan [exporter Excel](../../app/Exports/MonitoringBudgetDetailsExport.php): dataset builder yang sama, tanpa query alternatif.
- [Modal browser](../../resources/views/filament/widgets/anggaran/monitoring-budget-details.blade.php): Vanilla CSS ter-scope, CSS variables, tema terang/gelap dan scroll pada kontainer tabel.
- [Dokumen PDF/Excel](../../resources/views/budget/event-phase-document.blade.php), [baris rincian bersama](../../resources/views/budget/event-phase-rows.blade.php), [cakupan](../../resources/views/budget/event-phase-scope.blade.php) dan [rekonsiliasi](../../resources/views/budget/event-phase-reconciliation.blade.php).

## Inventaris hulu sampai hilir dan pemakai lain

| Pemakai / kanal | Hasil penelusuran dan tindakan |
|---|---|
| DashboardAnggaran → MonitoringBudget | Filter terbaru diteruskan melalui closure, record diambil ulang melalui ACL dan cakupan event |
| Approval Event | Memakai `getBudgetTableColumn()` → modal Planning generik; kontrak seluruh RAB event untuk proses approval tetap |
| Approval Proposal | `ApprovalProposalsTable` memakai kolom/helper Planning generik yang sama; tidak menerima filter dashboard |
| Approval LPJ | Memakai `getPreparationBudgetTableColumn()` dan `getLpjTableColumn()`; record dapat berupa ApprovalLpj/frekuensi, berbeda dari satu event agregat pada Monitoring |
| Relation Manager anggaran event | Memakai schema Design generik untuk riwayat; tetap tersedia tanpa filter Monitoring |
| Cetak budget event lama | `submit.perencanaan.budget` dipakai modal generik; tidak membawa filter sumber dana dan pemilihan Design lama tidak setara dengan kontrak per sumber. Monitoring tidak lagi mengarahkan ke keluaran ini, melainkan ekspor rincian baru yang sesuai filter |
| Kartu/scorecard/grafik | Tetap memakai agregat `BudgetStat`/`BudgetPhaseCalculator`; refactor query item tidak mengubah aturan total. Honor non-event tetap menjelaskan beda cakupan kartu dengan monitoring event |
| Rekap project HTML/PDF/XLSX | Tetap memakai `CetakProgramKerjaController` dan template rekap; pengujian sinkronisasi sumber/approval serta keluaran nyata tetap dijalankan |
| Dashboard Preparation terpisah | Menggunakan `PreparationBudgetReport`; kontrak seluruh pengajuan/pembayaran terpisah tidak diganti dengan kontrak Dashboard Anggaran lama |
| Endpoint rincian baru | `budget.event.details.export`, middleware auth, validasi fase/format/filter, ACL/unit/tahun/approval project diperiksa ulang untuk PDF maupun XLSX |

**Temuan pemakai lain yang perlu diketahui:** label bersih/gross pada modal Preparation generik dan pemilihan snapshot cetak budget event lama masih merupakan kontrak lama. Keduanya tidak diubah secara global karena halaman approval tidak mempunyai filter dashboard dan dapat memakai record frekuensi tertentu. Perbaikan sesi ini menjamin konsistensi empat kolom Monitoring beserta keluaran rinciannya; bukan klaim bahwa semua dokumen resmi lain memiliki definisi total identik.

Tidak ada endpoint API baru. Nama action, sifat read-only dan ACL server dipertahankan. Rincian transaksi, tautan lampiran nota, pengelompokan frekuensi dan rekonsiliasi disajikan tanpa memodifikasi data asal.

## Verifikasi dan batas klaim

- **Baseline:** 58 test / 627 assertion lulus pada MonitoringBudgetTableTest, EventBudgetDetailsHelperLpjTest dan ScorecardDashboardAnggaranSyncAuditTest.
- **Regresi terarah:** 91 test / 850 assertion lulus pada tiga file baseline, MonitoringBudgetDetailsTest, MonitoringBudgetDetailsAccessTest, UnbudgetedEventToPlanningBudgetTest dan CetakProgramKerjaTest.
- Test baru mengeksekusi action modal dari konfigurasi tabel asli, membandingkan total dengan state kolom, berpindah sumber/approval pada action yang sama, menguji snapshot campuran/deleted, gate Planning, Cash parsial, honor pending/rejected serta PDF/XLSX nyata.
- Test akses menolak pengguna tanpa login, injeksi event lintas unit dan simulasi unit lain. Filter dan otorisasi bukan hanya visibilitas UI.
- Keluaran PDF empat fase telah dihasilkan; PDF Reporting dirender ke PNG untuk pemeriksaan visual. Excel dibuka dengan PhpSpreadsheet dan sel total dipastikan numerik sesuai nominal builder.
- Setelah perapian pemisahan judul kelompok PDF dan format harga satuan, 16 test baru diulang: **147 assertion lulus**. Pengujian juga memastikan nama item `=1+1` tetap literal teks pada XLSX dan sel total tetap numerik. Exporter membatasi interpretasi formula teks tanpa mengubah nominal.
- Perubahan fixture hanya memindahkan schema/seed baseline ke file bersama. Perbandingan otomatis dengan versi Git awal memastikan isi schema/seed identik; assertion bisnis test lama tidak diubah.
- **Browser nyata belum terverifikasi:** browser internal timeout ke localhost; upaya Chrome lokal dihentikan oleh alat karena URL tidak dapat dipastikan dengan cukup yakin untuk menegakkan kebijakan. Tidak dilakukan retry UI setelah penghentian tersebut. Klaim light/dark/narrow saat ini berdasarkan CSS dan render fixture, bukan hasil interaksi browser.
- Runner sandbox sempat gagal membuka bootstrap, Pint diblokir izin tulis dan akses MySQL diblokir socket; perintah terkait dijalankan ulang melalui izin eksekusi yang sesuai. Tidak ada kegagalan lingkungan yang dinyatakan lulus secara sepihak.
- **Full suite akhir:** `php artisan test --compact` — **1.789 passed / 10.685 assertions**, exit code 0, durasi 1.508,06 detik. Dua run sebelumnya dihentikan sebelum selesai untuk penyesuaian akhir PDF dan pengujian literal teks Excel; hasil keduanya tidak dipakai sebagai bukti kelulusan full suite.
- Pemeriksaan format Pint untuk lima file baru, `git diff --check`, whitespace file baru dan tautan dokumentasi lulus. Perubahan pengguna yang sudah ada tidak ikut di-stage untuk commit perbaikan ini.
