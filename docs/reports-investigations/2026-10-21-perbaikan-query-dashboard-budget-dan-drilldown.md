# Perbaikan Query Dashboard Budget dan Drill-down (P6-Q1–Q3)

- **Tanggal:** 21 Oktober 2026
- **Pemicu:** dashboard lokal memerlukan lebih dari 10 detik; chart/tabel paling lambat dan modal lama muncul. Pengguna menyetujui implementasi urutan usulan pada laporan analisis.
- **Status:** Implementasi selesai; verifikasi regresi final dicatat di bagian 7.
- **Modul:** scope tahun bersama, Dashboard Anggaran, Monitoring Budget, rincian scorecard, kalkulator Cash In/Defisit.
- **Acuan:** [analisis dan baseline profil](2026-10-21-investigasi-query-dashboard-budget-dan-drilldown.md), [optimasi grafik/status loading sebelumnya](2026-10-21-perbaikan-pola-6-loading-dashboard-budget.md).

## 1. Ringkasan Eksekutif

Pengulangan pemeriksaan schema/tahun, kalkulasi fase setiap kolom, agregasi setiap grup/unit/event dan render statistik kartu saat membuka modal telah dikurangi. Pada fixture SQLite 30 event/10 unit, render tabel turun dari 3.070 menjadi 71 query; pembukaan modal Preparation pertama maupun ulang turun dari 785 menjadi 78 query. Isi rincian tetap dihitung dari data saat request berlangsung.

Angka tersebut mengukur jumlah query fixture, bukan waktu dashboard pada akun/data pengguna. Waktu tunggu lebih dari 10 detik belum dinyatakan selesai; pengukuran waterfall terautentikasi dengan konteks identik tetap diperlukan. Tidak mengubah server lokal, aturan bisnis, desain Finance, kalender, atau backlog yang selesai/ditunda.

## 2. Data dan Entitas

Tidak ada koreksi data produksi atau ID transaksi pengguna. Profil membandingkan fixture 1 event/1 unit, 10/1, 30/1 dan 30/10. Entitas terkait: tahun pelajaran, program kerja, event, tanggal frekuensi, anggaran/snapshot, linimasa, pengajuan pencairan/honor, Cash In dan Defisit.

Kolom dan FK query diverifikasi melalui migration tahun pelajaran (4 November 2025, penambahan is_active 20 Juli 2026), program kerja (7 November 2025), tanggal frekuensi (25 Februari 2026), Cash In (1 Juli 2026), Defisit (20 Agustus 2026), serta konversi nominal decimal(18,5) (28 September 2026). Jenis pengembalian/pembayaran nullable; nominal null tetap ikut count tetapi tidak menambah sum. Sumber event berasal dari cakupan filter/otorisasi yang sudah berlaku.

## 3. Kronologi dan Jejak Audit

1. Audit read-only sebelumnya mengisolasi query berulang dan antrean server lokal; hasil disimpan pada laporan analisis.
2. Baseline test terkait dijalankan sebelum modifikasi: 227 test/1.288 assertion lulus.
3. Implementasi mengikuti urutan Q1, Q2, Q3, lalu membandingkan ulang empat bentuk fixture dan action Livewire nyata.
4. Pengujian menemukan fixture cetak belum memiliki kolom jenis pembayaran yang tersedia pada migration asli. Fixture dilengkapi; assert hasil cetak tidak dilonggarkan. Invalidasi metadata setelah SQLite dropAllTables juga diuji.

Tidak ada mutasi bisnis pengguna dan tidak ada investigasi activity_logs transaksi pada pekerjaan performa ini.

## 4. Akar Masalah

- Global scope berulang kali meminta metadata kolom dan tahun aktif pada satu request.
- Kolom fase/status/warna menghitung fase record sama berulang; deskripsi grup melakukan agregasi terpisah setiap project.
- Modal ikut membangun statistik kartu ketika Filament menemukan schema, meskipun hanya rincian yang dibuka.
- Detail Design/Planning melakukan kalkulasi per event; rincian unit mengulang sum/count Cash In/Defisit setiap unit.

## 5. Implementasi

- **Q1:** [ReadQueryContext](../../app/Utils/Database/ReadQueryContext.php) menyimpan metadata dan resolusi tahun hanya dalam konteks request/koneksi/PDO. Pemeriksaan role dan override sesi tetap dilakukan setiap pemanggilan. Query tulis menghapus nilai, DDL menghapus metadata, commit/rollback menghapus keduanya; pergantian objek request membatasi umur cache. SQLite penghapusan catalog ikut menginvalidasi metadata. Binding dan listener berada di [AppServiceProvider](../../app/Providers/AppServiceProvider.php).
- **Q2:** [MonitoringBudget](../../app/Filament/Widgets/Anggaran/MonitoringBudget.php) memakai WeakMap per record untuk fase sehingga tidak menambahkan atribut pada model. Label dan warna menerima fase yang sama. Total project pada halaman tabel diambil bersama dengan subquery budget yang sudah ada; perubahan konteks filter/peran/tahun mereset hasil widget.
- **Q3:** [BudgetStatsOverview](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php) menunda pembangunan schema kartu dan memakai partial action-modals Filament saat membuka rincian. [BudgetScorecardDetailHelper](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php) memuat dependensi sesuai metrik, memakai subquery budget per event/eager loading PIC dan batch arus kas. [BudgetPhaseCalculator](../../app/Utils/Budget/BudgetPhaseCalculator.php) menggabungkan total/Cash/Transfer dalam satu agregasi dan menyediakan breakdown per event untuk seluruh unit.

Tidak ada cache rincian lintas request atau batas data baru. Sorting/top 10, seluruh sumber rekonsiliasi, cakupan honor, filter BOS/investasi/proposal, ACL dan URL aksi mempertahankan kontrak sebelumnya. Modal masih menunggu respons rincian; shell modal instan belum ditambahkan.

## 6. Perbandingan Profil

Metode sama dengan runner diagnostik pada laporan analisis, SQLite fixture dan actual Livewire render/action. Runner lokal berada pada direktori testing yang diabaikan Git; hasil bukan benchmark MySQL/Laragon pengguna.

| Jalur, 30 event/10 unit | Sebelum | Sesudah |
| --- | ---: | ---: |
| Grafik bulanan, Livewire | 159 | 32 |
| Monitoring Budget, Livewire | 3.070 | 71 |
| Detail Design, helper | 1.067 | 72 |
| Detail Preparation, helper | 594 | 71 |
| Modal Preparation, pembukaan pertama | 785 | 78 |
| Modal Preparation, pembukaan ulang | 785 | 78 |

Empat skenario profil selesai dengan 24 assertion. Pada fixture 1 event/1 unit, tabel 1.603 → 44 dan modal 677 → 78 query. Penurunan jumlah query terbukti pada fixture; durasi nyata dipengaruhi ukuran data, database, render dan antrean artisan serve.

## 7. Verifikasi dan Kanal Hilir

- Baseline: 227 test, 1.288 assertion lulus.
- Targeted final: `php artisan test tests/Feature/Database/ReadQueryContextTest.php tests/Feature/Cetak/CetakProgramKerjaTest.php tests/Feature/Scorecard tests/Unit/Budget/MonitoringBudgetTableTest.php --compact` — **97 test, 703 assertion lulus**.
- JavaScript loading: `node --test tests/Browser/budget-dashboard-loading.test.cjs` — **5 test lulus**.
- Full suite final: `php artisan test --parallel --processes=4 --compact` — **1.167 test, 6.429 assertion lulus, 0 failure/error**, 124,53 detik.
- Test baru mengeksekusi closure fase/label/warna, memeriksa model tetap dapat disimpan, invalidasi DDL/tulis/rollback/request, total nominal pecahan/null, action modal parsial, pembukaan ulang serta ACL SUPER_ADMIN/KEPALA_UNIT.
- Kanal hulu: filter halaman, tahun aktif, role/simulasi dan unit tetap masuk melalui resolver/query semula. Kanal web: kartu, grafik, tabel dan modal diuji Livewire. Kalkulator bersama ditelusuri melalui test cetak rekap yang menjalankan HTML preview, PDF dan ekspor Excel serta membandingkan filter/total. Full suite mencakup keamanan, API, laporan dan cetakan lain. Tidak menambahkan endpoint atau parameter ekspor.
- Keterbatasan: belum menjalankan dashboard terautentikasi pada data pengguna atau benchmark MySQL. Lanjutkan pengukuran kondisi lokal setelah pengguna mencoba versi ini; jangan menyatakan semua keluhan P6-01/P6-02 tertutup.
