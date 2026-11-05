# Audit penerapan filter Dashboard Anggaran pada chart

- Tanggal: 5 November 2026.
- Pemicu: pengguna meminta pemeriksaan apakah seluruh filter Dashboard Anggaran diterapkan pada widget chart.
- Status: audit selesai; temuan awal ditindaklanjuti dalam laporan perbaikan yang ditautkan di bawah.
- Cakupan: empat chart yang benar-benar didaftarkan di `DashboardAnggaran::getFooterWidgets()`.

> Tindak lanjut: pengguna menyetujui penerapan rekomendasi. Implementasi dan hasil verifikasi terbaru dicatat pada [laporan perbaikan filter chart](2026-11-05-perbaikan-filter-chart-dashboard-anggaran.md). Temuan di bawah adalah kondisi saat audit awal.

## Ringkasan eksekutif

Filter sudah diteruskan oleh Filament sebagai properti reaktif `pageFilters`. Masalah berada pada penerapan di masing-masing kalkulasi, bukan ketiadaan pengiriman filter dari halaman.

Selisih Design vs Planning tidak dipakai oleh keempat chart. Chart per fase/unit juga kehilangan filter approval project pada penambahan honor ekskur. Selain itu, donut memakai seluruh baris anggaran tanpa pengecualian event nonaktif sehingga dapat berbeda dari Planning berjalan. Semua temuan tersebut direproduksi dengan pemanggilan options widget asli pada database SQLite `:memory:` yang terisolasi; tidak memakai atau mengubah data produksi.

## Inventaris dan matriks filter

Empat chart aktif adalah [BudgetPhaseChartWidget](../../app/Filament/Widgets/Anggaran/BudgetPhaseChartWidget.php), [AnggaranPerBulanChart](../../app/Filament/Widgets/Anggaran/AnggaranPerBulanChart.php), [AnggaranPerKategoriChart](../../app/Filament/Widgets/Anggaran/AnggaranPerKategoriChart.php) dan [SumberDanaDonutChart](../../app/Filament/Widgets/Anggaran/SumberDanaDonutChart.php). `TopProjectsChart` dan `AnggaranPerUnitChart` tidak terdaftar pada halaman ini, sehingga tidak menjadi dasar klaim empat chart aktif.

| Filter halaman | Fase / unit | Bulanan | Kategori | Donut sumber dana |
|---|---|---|---|---|
| Tahun pelajaran | Diterapkan | Diterapkan | Diterapkan | Diterapkan |
| Unit / Division | Diterapkan | Diterapkan | Diterapkan | Diterapkan |
| Kategori / tipe budget | Diterapkan pada sumber operasional; honor memakai kontraknya sendiri | Sama | Sama | Diterapkan pada sumber operasional |
| Approved Executive Director | Parsial: event difilter, honor ekskur tambahan kehilangan parameter status project | Diterapkan pada sumber yang memiliki project | Sama | Diterapkan |
| Approved Planning | Diterapkan pada nilai Planning | Diterapkan pada series Planning; judul perlu diperjelas | Sama | Diterapkan |
| Approved Preparation | Diterapkan pada pencairan operasional | Sama | Sama | Tidak relevan: donut hanya alokasi Planning |
| Approved Reporting | Diterapkan pada Reporting / honor Reporting | Sama | Sama | Tidak relevan: donut hanya alokasi Planning |
| Hanya Event Berbudget | Diterapkan eksplisit pada query event | Tidak dibaca / diteruskan | Tidak dibaca / diteruskan | Tidak dibaca; basis query memang baris anggaran |
| Selisih Design vs Planning | Tidak diterapkan | Tidak diterapkan | Tidak diterapkan | Tidak diterapkan |

Catatan kontrak:

- Honor Preparation tetap mencakup pengajuan selain ditolak Finance; toggle Approved Preparation memang hanya mengatur pencairan operasional. Tidak berubahnya honor Preparation saat toggle itu diubah bukan bukti filter rusak.
- Honor terpusat Bina Prestasi / Pendalaman Materi tidak mempunyai project sehingga approval Executive Director project tidak langsung berlaku. Temuan approval di bawah khusus honor ekskur yang mempunyai project.
- Hanya Event Berbudget bukan jaminan total chart berubah: event tanpa nominal tidak menyumbang nilai. Yang terbukti adalah jalur parameternya berbeda, bukan semua kondisi pasti menghasilkan selisih nominal.
- Ketujuh pilihan tipe budget dipetakan oleh `BudgetPhaseCalculator::determineExclusions()`. Audit statis dan test empat bagian mencakup propagasi dasar; ini bukan klaim bahwa seluruh kombinasi role, filter, sumber honor dan data produksi telah diuji secara exhaustif.

## Temuan 1 — Selisih Design vs Planning diabaikan chart

[MonitoringBudget](../../app/Filament/Widgets/Anggaran/MonitoringBudget.php) membaca `selisih_budget` dan membandingkan subquery Design dengan Planning. Tidak satu pun dari empat chart membaca filter itu. Bulanan/kategori hanya mengirim sebagian filter ke `BudgetStat`; helper tersebut juga tidak menerapkan `selisih_budget` pada dataset chart.

Simulasi memakai dua event: satu berbeda antara Design dan Planning, satu sama dengan Planning Rp700. Hasil options keempat chart identik ketika toggle nonaktif maupun aktif. Planning tetap **Rp1.700,12345**, sedangkan Monitoring berubah dari **2 event menjadi 1 event**.

Dampak: pengguna dapat melihat tabel terfilter tetapi grafik masih menghitung cakupan lebih luas. Bukan masalah cache: options diuji menggunakan instance widget baru dengan filter berbeda.

## Temuan 2 — Approval project hilang pada honor ekskur chart fase / unit

`BudgetPhaseChartWidget::buildBudgetOptions()` menerapkan `status_approval` pada query event, tetapi dua pemanggilan `BudgetStat::getNonEventHonorBudgetPhasesPerUnit()` tidak membawa parameter tersebut. Padahal `getResolvedHonorEkskurs()` mendukung dan memerlukan parameter itu untuk memfilter project.

Simulasi menambahkan project pending dengan pengajuan honor ekskur Approved Finance Rp300. Dengan Approved Executive Director aktif:

| Chart | Preparation dari honor project pending |
|---|---:|
| Fase / unit | Rp300 |
| Bulanan | Rp0 |
| Kategori | Rp0 |

Dampak: chart per unit dapat berbeda dari bulanan/kategori meskipun filter halaman sama. Persetujuan Finance honor tidak sama dengan persetujuan Executive Director project.

## Temuan 3 — Donut masih menghitung event nonaktif

Donut menjumlahkan `anggaran_program_kerja.total_budget_line` dari query join langsung. Tidak ada syarat `activePlanningEventIds()` yang dipakai kalkulasi Planning pada chart lainnya. Ini ketidaksamaan basis Planning, bukan toggle baru.

Simulasi menonaktifkan event dengan Planning Rp1.000,12345 dan menyisakan event aktif Rp700:

| Chart | Planning / alokasi sumber dana |
|---|---:|
| Fase / unit | Rp700 |
| Bulanan | Rp700 |
| Kategori | Rp700 |
| Donut sumber dana | Rp1.700,12345 |

## Temuan tambahan — Judul berubah basis saat Approved Planning aktif

`getHeading()` pada chart bulanan dan kategori memakai `$strictPlanning ? $phases->sum('desain') : $phases->sum('perencanaan')`. Dengan demikian judul Budget Overview beralih ke Design ketika Approved Planning aktif, sementara series Planning memang mengikuti approval proposal. Label judul tidak menjelaskan pergantian basis tersebut. Temuan ini berdasarkan pembacaan kode, bukan reproduksi nominal terpisah pada audit ini.

## Kronologi dan audit trail

- Halaman, registrasi widget, binding `pageFilters`, options dan helper ditelusuri dari kode repository saat audit.
- Lima test regresi yang sudah ada dijalankan untuk approval Planning, pengajuan honor pending, empat bagian alokasi dan lifecycle pembaruan chart.
- Reproduksi terisolasi kemudian memanggil `getOptions()` widget asli dan query Monitoring. Sebelum membuat schema, script memastikan connection `sqlite` dan database `:memory:`; audit berhenti jika syarat itu tidak terpenuhi.
- Tidak dilakukan investigasi pelaku input, query activity log produksi atau koreksi data. ID fixture tidak menunjukkan record pengguna sebenarnya.

## Saluran hilir dan batas audit

- Hulu: sembilan field halaman → `Page::getWidgetsSchemaComponents()` → `#[Reactive] pageFilters` → kalkulasi widget.
- Tengah: chart per unit memakai query event + subquery + honor tambahan; bulanan/kategori memakai `BudgetStat`; donut memakai query baris anggaran terpisah. Perbedaan jalur tersebut menjelaskan ketidakkonsistenan.
- Hilir: opsi chart, judul, Monitoring Budget serta rekap web/PDF/Excel yang diuji oleh regresi existing. Chart tidak memiliki tombol ekspor Apex sendiri (`toolbar` dimatikan pada bar chart).
- Rekap controller mempunyai jalur scope sendiri; test existing yang dipilih memverifikasi Approved Planning dan keluaran XLSX/PDF. Kelulusan itu tidak membuktikan filter selisih otomatis berlaku pada chart, dan tidak menghapus temuan reproduksi.
- Export Event Tanpa Sumber Dana pada header dashboard mempunyai query mandiri dan tidak memakai seluruh filter dashboard; tindakan tersebut bukan widget chart dan tidak diperbaiki pada audit ini.
- Browser terautentikasi tidak diuji secara visual; hasil dinamis berasal dari options/query asli dengan fixture, bukan interaksi manual pada akun produksi.

## Verifikasi dan bukti

- `php artisan test tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php --filter="approved planning toggle|budget charts reuse|four allocation buckets|preparation includes pending" --compact`: **5 PASS, 143 assertion**, exit 0. Log lokal: `storage/framework/testing/dashboard-chart-filter-existing-tests.log`.
- Script audit lokal: `storage/framework/testing/dashboard-chart-filter-audit.php`, dijalankan memakai PHP; hasil tersimpan pada `dashboard-chart-filter-audit.json` di direktori yang sama. Kedua artefak berada di direktori testing yang diabaikan Git.
- Tidak ada perubahan aplikasi atau file test; perubahan versi hanya laporan ini dan indeks. Full suite aplikasi tidak dijalankan ulang untuk audit/dokumentasi ini. Hasil full suite pada perubahan sebelumnya tidak digunakan sebagai bukti bahwa temuan filter ini sudah diperbaiki.
- Pemeriksaan dokumentasi: tautan baru dan `git diff --check` diverifikasi sebelum commit.

## Rekomendasi perbaikan

1. Samakan scope event terfilter untuk chart, kartu, Monitoring dan rekap. `selisih_budget` harus benar-benar menyaring event, bukan hanya memperbarui state halaman.
2. Teruskan status approval project ke honor ekskur tambahan per unit. Pertahankan aturan khusus honor terpusat yang tidak mempunyai project.
3. Samakan basis donut dengan Planning berjalan, termasuk event nonaktif dan Approved Planning.
4. Jelaskan cakupan Hanya Event Berbudget dan basis total judul; jangan menambah fallback atau menghapus honor non-event secara sepihak ketika menerapkan filter selisih.
5. Tambahkan test regresi untuk ketiga reproduksi di atas, perubahan filter pada widget Livewire asli dan paritas scope rekap PDF/Excel sebelum menyatakan perbaikan selesai.
