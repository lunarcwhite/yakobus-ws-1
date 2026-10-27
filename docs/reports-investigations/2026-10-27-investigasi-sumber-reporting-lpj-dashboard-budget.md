# Investigasi sumber Reporting/LPJ Dashboard Budget

> Laporan ini merekam kondisi sebelum perbaikan. Implementasi lanjutan dan hasil verifikasinya tersedia pada [perbaikan modal Monitoring Budget empat fase](2026-10-27-perbaikan-modal-monitoring-budget-empat-fase.md).

- Tanggal: 27 Oktober 2026.
- Pemicu: permintaan pengguna menelusuri DashboardAnggaran, Monitoring Budget, cetak dan Excel.
- Status: audit kode; tidak mengubah logika aplikasi atau data.
- Cakupan: dashboard, monitoring per event, modal rincian, rekap project HTML/PDF/XLSX.

## Ringkasan eksekutif

Reporting bukan hanya belanja LPJ: nilainya adalah realisasi anggaran ditambah pengajuan honor sesuai filter approval. Kartu dashboard juga menambahkan honor non-event. Karena itu menjumlahkan kolom LPJ pada Monitoring Budget belum tentu menghasilkan kartu total Reporting yang sama.

Rekap cetak dengan fase Reporting memakai rumus event yang sama melalui helper, lalu menambahkan honor ekskur per project dan honor terpusat pada total. HTML, PDF dan Excel memakai dataset controller yang sama. Namun modal rincian Monitoring Budget tidak menerima filter dashboard dan dapat berbeda dari angka yang diklik.

## Entitas dan sumber angka

Tidak ada ID transaksi/unit tertentu yang diminta; audit ini menelusuri implementasi, bukan rekonsiliasi nominal database produksi.

| Komponen | Sumber | Nilai yang dijumlah |
|---|---|---|
| Realisasi LPJ event | `realisasi_anggarans` → `id_tgl_frekuensi` → `tanggal_frekuensi_pelaksanaan_projects` → event | `total` |
| Approval realisasi | `approval_lpj.id_tgl_frekuensi` | Membatasi frekuensi yang dihitung |
| Honor event | `pengajuan_honors`, morph `HonorNonEkskur` → `rincian_honor` → event dan baris anggaran | `total_amount` pengajuan |
| Honor non-event | Honor ekskur, Bina Prestasi, Pendalaman Materi melalui `BudgetStat` | Nominal menurut kalkulasi masing-masing helper |

## Alur dan rumus

1. [DashboardAnggaran](../../app/Filament/Pages/Anggaran/DashboardAnggaran.php) menyediakan filter dan mendaftarkan widget; halaman ini tidak menghitung LPJ sendiri.
2. [BudgetStatsOverview](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php) memanggil `BudgetStat::getBudgetPhasesPerCategory()` dan menjumlahkan `pelaporan`.
3. [BudgetStat](../../app/Utils/Budget/BudgetStat.php) mengambil realisasi per event, mendistribusikannya proporsional ke baris RAB untuk agregasi kategori/bulan, menambah honor event, kemudian menggabungkan honor ekskur dan honor terpusat. Kategori realisasi pada grafik mengikuti alokasi baris RAB, bukan selalu kategori nota aktual.
4. [MonitoringBudget](../../app/Filament/Widgets/Anggaran/MonitoringBudget.php) menggunakan `getRealisasiBudgetSubquery()` dan `getHonorBudgetSubquery()`. Kolom LPJ = `budget_realisasi + budget_honor`. Serapan LPJ = LPJ / Planning × 100%; ini bukan persentase jumlah dokumen LPJ selesai. Total grup project juga memakai kedua komponen event tersebut.
5. [BudgetPhaseCalculator](../../app/Utils/Budget/BudgetPhaseCalculator.php) menentukan sumber dan persetujuan. Reporting tidak menambah Cash In atau Defisit; keduanya dihitung terpisah untuk rekonsiliasi.

### Approved Reporting

- Aktif: realisasi hanya dari frekuensi yang memiliki approval LPJ berstatus `DIAPPROVE_FINANCE`, `DIAJUKAN_KE_EXECUTIVE_DIRECTOR`, atau `DIAPPROVE_EXECUTIVE_DIRECTOR`. Artinya tidak harus sudah final Executive Director.
- Aktif: honor event harus berstatus `DIAPPROVE_FINANCE`.
- Nonaktif: realisasi tidak dibatasi status approval LPJ; honor tetap mengecualikan `DIREJECT_FINANCE`. Jadi toggle nonaktif bukan berarti hanya LPJ disetujui.
- Filter BOS memeriksa sumber dana RAB melalui hubungan baris/item serta karakter event BOS murni. Mode semua sumber menerima realisasi tanpa mensyaratkan item tercantum dalam RAB awal; item tambahan dapat berkontribusi.

### Cakupan filter

Tahun pelajaran, unit/akses pengguna, status project Executive Director, sumber dana dan investasi menentukan himpunan sumber. `Approved Planning` mengatur Planning, bukan gerbang approval realisasi. Default dashboard: bukan BOS/bukan investasi, project Approved Executive Director, Approved Reporting aktif.

Monitoring memiliki filter `only_budgeted` dan `selisih_budget`; kedua parameter ini tidak diteruskan oleh pemanggilan agregat fase kartu `BudgetStatsOverview`. Kartu menggunakan basis baris RAB dan honor non-event, sedangkan monitoring berbasis event. Jangan menganggap semua filter tampilan tabel otomatis membatasi kartu total.

## Cetak dan Excel

[CetakProgramKerjaController::cetakRekap](../../app/Http/Controllers/Cetak/CetakProgramKerjaController.php) melayani route `program-kerja.cetak-rekap`.

- Pilih `budget_phase=reporting` atau alias `realisasi`; default halaman cetak adalah `planning`, sehingga membuka halaman tanpa memilih fase tidak membandingkan Reporting.
- Event: `getRealisasiBudgetTotal()` = `getRealisasiBudget()` + `getHonorBudget()`.
- Project: total event + honor ekskur project, bila cakupan sumber/jenis mengizinkan.
- Total akhir Reporting: subtotal project + `unitHonors` Bina Prestasi/PM. Bandingkan kartu dashboard dengan total akhir, bukan hanya subtotal project atau total monitoring event.
- Nama parameter unit/tahun di cetak adalah `organization`/`tahun_ajaran`, sedangkan dashboard `organization_id`/`tahun_pelajaran`; samakan nilainya dan filter status/sumber/approval saat membandingkan.
- Preview menggunakan [Blade cetak](../../resources/views/cetak/rekap-program-kerja.blade.php); PDF menggunakan [Blade PDF](../../resources/views/pdf/rekap-program-kerja.blade.php); Excel menggunakan [RekapProgramKerjaExport](../../app/Exports/RekapProgramKerjaExport.php) dan [Blade Excel](../../resources/views/excel/rekap-program-kerja.blade.php). Semua menerima `viewData` controller, termasuk `custom_total_budget` dan `unitHonors`.
- Tombol PDF/Excel membangun URL dari seluruh `FormData(filterForm)` lalu menambah `cetak=pdf/excel`. Filter cetak ikut diteruskan; tidak ada query ulang terpisah di exporter.

## Temuan perbedaan modal

[EventBudgetDetailsHelper::getReportingBudgetDetailsSchema](../../app/Utils/Event/EventBudgetDetailsHelper.php) hanya menerima record, bukan filter dashboard. Query realisasi mengambil seluruh frekuensi event tanpa menerapkan `approved_reporting` maupun pembatas BOS. Query honor selalu hanya Approved Finance. Dengan demikian modal dapat menampilkan realisasi belum approved saat kolom hanya approved, serta menghilangkan honor pending saat toggle Reporting nonaktif. Ini ketidaksamaan konfigurasi yang terlihat langsung dari kode; besar selisih aktual memerlukan record dan filter konkret.

## Kronologi dan audit trail

Penelusuran dilakukan dari filter dashboard → widget → helper → controller → template output. Tidak ada mutasi transaksi, sehingga tidak ada audit log perubahan data atau pelaku transaksi yang dianalisis. Timestamp historis aktivitas tidak diambil.

## Rekomendasi

### Pemeriksaan lanjutan Design dan Planning

Audit statis pada `MonitoringBudget`, `BudgetPhaseCalculator`, dan `EventBudgetDetailsHelper` memperlihatkan bahwa kedua action modal hanya menerima record dan tidak menerima konteks filter dashboard.

| Fase | Kolom Monitoring | Modal | Risiko ketidaksamaan |
|---|---|---|---|
| Design | Snapshot `update_anggaran_program_kerja` bila ada dalam sumber dana terpilih; jika tidak, baris RAB non-Planning dalam sumber dana tersebut | Memilih seluruh snapshot bila ada snapshot event; jika tidak, seluruh RAB non-Planning | Modal tidak membatasi sumber dana; pemilihan snapshot bersifat seluruh event, sedangkan kalkulator per sumber dana |
| Planning | RAB terkini `anggaran_program_kerja`, filter sumber dana, event aktif; saat `strict_planning` aktif harus memenuhi approval proposal | Seluruh RAB terkini, dilengkapi perbandingan snapshot awal dan item yang dihapus | Tidak menerapkan sumber dana, gerbang Approved Planning, maupun aturan Planning event nonaktif |

Design dan Planning bersumber dari baris anggaran tingkat event, bukan realisasi transaksi per frekuensi. Karena itu perincian yang tepat adalah item RAB, kuantitas/frekuensi/volume, harga satuan dan sumber dana. Jangan membagi nominal ke tanggal frekuensi tanpa dasar alokasi tersimpan. Snapshot/perbandingan historis boleh ditampilkan, tetapi harus dibedakan dari total sesuai filter yang diklik.

Khusus Design campuran sumber dana, satu event dapat mempunyai snapshot hanya pada salah satu sumber. Kalkulator menilai keberadaan snapshot pada masing-masing sumber dan mode semua sumber menjumlahkan hasil BOS serta non-BOS. Modal yang hanya mengecek keberadaan snapshot event secara keseluruhan belum setara dengan kontrak ini. Ini temuan logika statis; belum direproduksi dengan record konkret pada pemeriksaan lanjutan.

Kedua modal juga membuat tautan cetak anggaran event dengan `projectId`, `eventId`, dan fase Design pada modal Design; tidak ada penerusan filter sumber dana dashboard pada konstruksi tautan tersebut. Tautan cetak detail event ini berbeda dari rekap project HTML/PDF/Excel yang telah ditelusuri sebelumnya; jangan mengklaim keduanya otomatis mempunyai cakupan yang sama.

Kesimpulan lintas fase: sediakan kontrak sumber/filter bersama untuk angka dan rincian. Design/Planning dirinci per item RAB; Preparation/Reporting dirinci per transaksi/frekuensi yang benar-benar terkait. Semua modal menampilkan total utama sesuai kolom, dan memisahkan angka historis atau rekonsiliasi dari total tersebut. Tidak ada implementasi, perubahan query aplikasi, atau uji runtime baru pada audit lanjutan ini.

### Pemeriksaan lanjutan Preparation Budget

Kolom Monitoring Budget menjumlahkan `budget_pencairan_persiapan + budget_honor_preparation` untuk satu event. Pencairan mengikuti `approved_preparation` dan filter sumber dana; honor memakai pengajuan selain ditolak Finance, tanpa mengikuti toggle Approved Reporting. Cash dihitung proporsional terhadap pengambilan aktual; non-Cash memakai nominal rincian pengajuan, sehingga tidak otomatis berarti sudah ditransfer.

Modal `getPreparationBudgetDetailsSchema()` tidak menerima filter dashboard: pencairan selalu Approved Finance, tidak memfilter sumber dana mengikuti dashboard, dan honor selain ditolak Finance. Selain perbedaan filter, angka utama modal adalah **Preparation Bersih** setelah dikurangi Cash In, sedangkan kolom memakai **Preparation Kotor** sebelum Cash In. Perbedaan makna ini perlu dibedakan dari kesalahan filter.

Usulan: tampilkan total sesuai kolom sebagai total utama, pengembalian dan nilai bersih sebagai rekonsiliasi terpisah. Teruskan filter, rincikan transaksi berdasarkan frekuensi bila FK tersedia, dan sediakan kelompok pengajuan tingkat event/multi-periode untuk pengajuan tanpa frekuensi khusus. Jangan menyalin atau menghitung ulang satu pengajuan lintas periode pada setiap frekuensi. Pemeriksaan ini statis; tidak ada perubahan aplikasi atau uji runtime baru.

1. Saat rekonsiliasi, samakan fase Reporting, tahun, unit, status project, sumber dana dan Approved Reporting; pisahkan honor event, ekskur, Bina Prestasi/PM.
2. Selaraskan filter modal dengan kolom yang diklik jika dilanjutkan sebagai perbaikan. Tambahkan test yang membandingkan nominal modal dengan kolom untuk approved/nonapproved dan BOS/non-BOS.
3. Tegaskan cakupan kartu dibanding filter khusus monitoring; jangan menganggap perbedaan total otomatis kesalahan penjumlahan.

## Verifikasi kasus 7 KAIH: Pemberian Makan Gizi Seimbang

Pemeriksaan baca database lokal pada 27 Oktober 2026 menemukan event **706**, project **347**. Angka yang dilaporkan pengguna dapat direproduksi oleh subquery asli Monitoring Budget pada mode semua sumber dana:

| Periode / frekuensi | Realisasi ID dan nominal | Approval LPJ | Subtotal |
|---|---|---|---:|
| 31 Agustus 2026 / 35966 | 339: Rp198.000; 340: Rp787.500; 341: Rp100.000 | ID 32, status 12: Approved Executive Director | Rp1.085.500 |
| 28 September 2026 / 35967 | 499: Rp33.000; 500: Rp945.000; 501: Rp200.000 | ID 56, status 6: Approved Head of Unit | Rp1.178.000 |
| Semua realisasi | Enam baris di atas | Tanpa pembatas approval | Rp2.263.500 |

Tiga baris Agustus dibuat pada 18 September 2026 pukul 13:39:26, 13:49:39 dan 13:51:38 (timestamp database). Tiga baris September dibuat pada 16 Oktober 2026 pukul 15:23:58, 15:30:26 dan 15:31:55. Kolom `created_at` bukan bukti pelaku atau histori approval; audit activity log baru tidak dilakukan pada pemeriksaan lanjutan ini. Status di tabel adalah status tersimpan saat kueri.

Subquery `getRealisasiBudgetSubquery(false, false, true)` menghasilkan **1.085.500**; versi `approvedOnly=false` menghasilkan **2.263.500**. Selisih **1.178.000** tepat sama dengan realisasi September yang belum melewati Finance. Ini membuktikan sumber selisih approval, bukan pembulatan atau penjumlahan ganda. Modal mengambil semua frekuensi tanpa gerbang approval sehingga memasukkan September; angka kolom, scorecard dan cetak yang dilaporkan konsisten dengan mode Approved Reporting.

Catatan sumber dana: subquery `excludeBos=true` menghasilkan **0** pada data lokal event ini. Jadi Rp1.085.500 tidak direproduksi pada filter default non-BOS; perbandingan harus menggunakan cakupan sumber dana yang memuat event ini. Kueri helper scalar dengan objek event pada sesi CLI juga menghasilkan 0 dan tidak dipakai sebagai bukti paritas angka UI; verifikasi nominal di atas memakai subquery asli tabel, langsung pada event 706, serta rincian raw database.

Kesimpulan kasus: **modal tidak konsisten dengan filter Approved Reporting yang menghasilkan angka kolom**. Untuk cakupan approved, nilai pembandingnya Rp1.085.500; Rp2.263.500 adalah total input realisasi seluruh status. Tidak ada data atau status approval yang diubah. Perbaikan aplikasi belum dilakukan.

## Verifikasi

- `php artisan test tests/Unit/Budget/MonitoringBudgetTableTest.php tests/Feature/Cetak/CetakProgramKerjaTest.php tests/Unit/Event/EventBudgetDetailsHelperLpjTest.php --compact`: **21 lulus, 150 assertion**. Meliputi closure monitoring/modal, endpoint PDF Reporting, unduhan Excel dan konsistensi filter pada fixture.
- Pemeriksaan kode memastikan HTML/PDF/Excel memakai dataset yang sama. Test tidak membuktikan semua kombinasi filter atau kesamaan nominal database produksi.
- `php artisan test tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php --compact`: **47 lulus, 542 assertion**, termasuk paritas sumber/approval serta output PDF/XLSX nyata pada fixture. Total dua perintah: **68 test, 692 assertion lulus**.
- Tidak mengubah aplikasi; full suite aplikasi tidak diwajibkan untuk laporan audit. Browser nyata dan rekonsiliasi data produksi tidak dijalankan.
