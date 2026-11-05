# Perbaikan filter chart Dashboard Anggaran

- Tanggal: 5 November 2026.
- Pemicu: persetujuan pengguna untuk menerapkan rekomendasi [audit filter chart](2026-11-05-laporan-audit-filter-dashboard-anggaran-chart.md).
- Status: selesai; baseline, targeted dan full suite lulus. Batas verifikasi visual dicatat di bawah.
- Cakupan: Dashboard Anggaran, empat chart aktif, kartu, rincian kartu, Monitoring dan rekap project web/PDF/Excel.

## Ringkasan

Filter Selisih Design vs Planning kini memakai perbandingan event yang sama pada chart, kartu dan rincian, Monitoring, rekonsiliasi serta rekap. Honor ekskur tambahan per unit mengikuti approval project; donut memakai Planning event aktif dan approval proposal. Judul chart bulanan/kategori selalu menyebut serta menjumlahkan Planning atau Approved Planning, tanpa beralih ke Design.

Tidak ada perubahan tanggal, nominal tersimpan, schema, preferensi filter, role atau otorisasi. Persiapan/honor tetap mengikuti kontrak fase; filter Approved Preparation tidak diubah menjadi filter approval semua honor.

## Entitas dan kontrak scope

- Event: `tanggal_pelaksanaan_kegiatan.id`, terkait project melalui `id_program_kerja`.
- Planning: `anggaran_program_kerja.id_tanggal_pelaksanaan_kegiatan`, nominal `total_budget_line`.
- Design: snapshot `update_anggaran_program_kerja.id_tgl_event` atau baris Design aktif sesuai kontrak BOS/non-BOS yang sudah berlaku.
- Honor ekskur: `honor.id_program_kerja` dan pengajuan polimorfik `pengajuan_honors`.
- Honor terpusat: Bina Prestasi/Pendalaman Materi tanpa project, mengikuti unit dan periode pengajuan.

Filter Selisih membandingkan Design dengan Planning sesuai sumber dana dan toggle Approved Planning. Honor terpusat tidak mempunyai event untuk perbandingan sehingga tidak termasuk saat filter Selisih aktif; ini mengikuti kontrak rekap yang sudah ada. Honor ekskur tetap dihitung bila project-nya mempunyai event yang lolos perbandingan. Hanya Event Berbudget menyaring keberadaan baris anggaran event, termasuk snapshot, bukan mengubah semua honor rutin menjadi event atau menuntut setiap nominal positif.

## Kronologi dan bukti

- Audit awal mereproduksi empat chart yang mengabaikan filter selisih, Rp300 honor project pending yang masuk hanya pada chart per unit, serta donut Rp1.700,12345 ketika Planning aktif sebenarnya Rp700.
- Baseline dua file test terkait lulus: 49 test / 567 assertion.
- Kalkulasi dan propagasi filter diperbaiki; regresi existing sementara lulus 87 test / 885 assertion.
- Reproduksi menggunakan fixture SQLite terisolasi dan widget/helper asli. Tidak dilakukan mutasi database produksi atau pemeriksaan pelaku activity log; ID fixture bukan ID record pengguna.

## Akar masalah dan implementasi

1. [BudgetReconciliation::dashboardFilters](../../app/Utils/Budget/BudgetReconciliation.php) kini menormalisasi seluruh sembilan filter halaman. Chart bulanan/kategori dan donut memakai hasil normalisasi tersebut sehingga judul dan series mendapat scope sama.
2. [BudgetPhaseCalculator::applyFilters](../../app/Utils/Budget/BudgetPhaseCalculator.php) menerima opsi Selisih dan Approved Planning tambahan dengan default nonaktif untuk pemanggil lama. Perbandingan subquery beserta binding disatukan di sini; Monitoring dan controller rekap menggunakan implementasi yang sama.
3. [BudgetStat](../../app/Utils/Budget/BudgetStat.php) menerapkan seleksi event ke baris Planning maupun snapshot Design. Sumber honor ekskur mempertahankan scope project yang memiliki event terpilih; honor terpusat tidak dimasukkan ke perbandingan event. Pemuatan relasi tanggal Design melepaskan scope tahun aktif karena scope sumber sudah memilih tahun yang diminta; ini mencegah label tanggal snapshot hilang ketika memilih tahun nonaktif.
4. [BudgetPhaseChartWidget](../../app/Filament/Widgets/Anggaran/BudgetPhaseChartWidget.php) meneruskan status project serta filter selisih/Planning/keberadaan anggaran ke kedua agregasi honor tambahan. Rincian unit scorecard memakai propagasi yang sama.
5. [SumberDanaDonutChart](../../app/Filament/Widgets/Anggaran/SumberDanaDonutChart.php) memakai query anggaran terfilter dan `activePlanningEventIds()`, ditambah approval proposal saat diminta. Keterangan menjelaskan basis Planning event aktif; approval Preparation/Reporting tidak dipaksakan ke chart Planning.
6. [BudgetStatsOverview](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php) dan [BudgetScorecardDetailHelper](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php) meneruskan Selisih/Hanya Event Berbudget ke nominal fase, query event untuk rekonsiliasi kas, serta rincian unit. URL rekap kartu membawa `selisih_budget` bersama filter lain.
7. Judul bulanan/kategori sekarang `Budget Overview (Planning)` atau `Budget Overview (Approved Planning)`, dengan total `perencanaan` yang sama dengan series Planning. Helper text halaman menjelaskan cakupan event dan honor rutin.

## Verifikasi schema

Nama kolom/FK ditelusuri dari migration, termasuk:

- Pembuatan project/event November 2025 dan FK `id_program_kerja` / `id_organization`.
- Penambahan `anggaran_program_kerja.id_tanggal_pelaksanaan_kegiatan` dan FK Januari 2026.
- Penambahan `total_budget_line` aktif dan snapshot April 2026.
- Rename FK snapshot menjadi `id_tgl_event` 26 April 2026, serta perubahan cascade FK 28 Mei 2026.
- Pembuatan `honor` dengan `id_program_kerja` dan tabel pengajuan honor polimorfik.
- Perubahan nominal menjadi decimal(18,5) 28 September 2026.

Tidak ada accessor yang ditambahkan sebagai kolom SQL atau asumsi FK baru. Query diuji terhadap schema fixture nyata; verifikasi ini bukan klaim bahwa migration baru dijalankan pada produksi.

## Hulu sampai hilir

```mermaid
flowchart TD
    A[Filter Dashboard] --> B[Scope event dan fase]
    B --> C[Chart dan judul]
    B --> D[Kartu dan rincian unit]
    B --> E[Monitoring Budget]
    D --> F[URL rekap membawa filter lengkap]
    F --> G[Rekap web]
    G --> H[PDF]
    G --> I[Excel numerik]
```

Filter bukan sekadar perubahan label: seleksi event diterapkan sebelum agregasi sumber. Snapshot dan seluruh nilai fase dipertahankan bagi event terpilih; tidak ada reset session atau pilihan kolom. Callback table Monitoring tetap dieksekusi nyata melalui instance tabel; nama/handler action, URL detail dan otorisasi server dipertahankan.

Endpoint detail Monitoring mempunyai validasi dan scoping sendiri; tidak diganti dengan scope longgar. Regresi Monitoring dan anti-IDOR ikut targeted/full suite. Header Export Event Tanpa Sumber Dana bukan chart atau rekap fase dan tidak diubah dalam pekerjaan ini. Tidak ada endpoint API baru.

## Test dan batas verifikasi

[BudgetChartFilterParityTest](../../tests/Feature/Scorecard/BudgetChartFilterParityTest.php) menguji:

- Perubahan filter Selisih aktif → nonaktif → aktif pada widget Livewire asli. Prop reaktif dihidrasi sebagai parameter parent, bukan dimutasi langsung dari browser.
- Paritas Planning chart/kartu/modal/unit/rekonsiliasi/rekap dan URL filter, XLSX dibuka kembali serta respons PDF nyata.
- Approval project pending untuk honor ekskur, dengan honor terpusat tetap dipertahankan saat Hanya Event Berbudget diubah.
- Event nonaktif, proposal pending/approved dan judul Approved Planning.
- Ketujuh pilihan sumber/investasi.
- Tahun nonaktif, unit pilihan, tanggal snapshot serta penolakan lintas unit bagi role unit.
- Honor ekskur project yang memiliki/tidak memiliki event berselisih dan keberadaan anggaran event, termasuk baris bernominal nol.

Targeted akhir lulus **160 test / 1.590 assertion**, exit 0, 84,26 detik. Perintah: `php artisan test --parallel --processes=8 --filter="BudgetChartFilterParityTest|ScorecardDashboardAnggaranSyncAuditTest|BudgetMonthlyCalendarPeriodTest|BudgetScorecardDashboardTest|BudgetScorecardDetailHelperTest|ScorecardDetailHelperTest|CetakProgramKerjaTest|UrlAntiIdorAccessTest|MonitoringBudgetTableTest|EventBudgetDetailsHelperLpjTest" --compact`. Log: `storage/framework/testing/chart-filter-fix-targeted-final.log`.

Full suite `php artisan test --parallel --processes=8 --compact` lulus **2.166 test / 14.414 assertion, 0 failure/error**, exit 0, 480,57 detik. Log: `storage/framework/testing/chart-filter-fix-full-suite.log`.

Lint semua PHP yang berubah, tautan dokumentasi baru dan `git diff --check` lulus. Artefak lokal berada pada `storage/framework/testing/chart-filter-fix/`; log pengujian memakai awalan `chart-filter-fix-`. Runner test di luar sandbox digunakan setelah jalur sandbox gagal membuka bootstrap yang tersedia. Percobaan targeted paralel dengan beberapa path ditolak runner; perintah diperbaiki menjadi filter nama class tanpa mengubah assertion.

Browser terautentikasi belum diperiksa secara visual. Layout PDF/Excel tidak berubah; verifikasi mencakup pembangkitan file dan nilai numerik Excel, bukan klaim inspeksi visual seluruh halaman PDF atau seluruh kombinasi data produksi.
