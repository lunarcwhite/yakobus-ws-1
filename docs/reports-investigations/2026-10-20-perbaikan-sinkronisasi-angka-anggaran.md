# Perbaikan sinkronisasi angka anggaran

## 1. Metadata

- Tanggal: 20 Oktober 2026 (Asia/Jakarta).
- Pemicu: keluhan selisih scorecard, rincian, RKT Project, cetak dan Excel.
- Status: selesai dan terverifikasi pada test suite; nominal historis produksi belum direproduksi.
- Referensi: [audit awal](2026-10-20-laporan-audit-sinkronisasi-angka-anggaran.md).
- Cakupan: Dashboard Budget, modal sumber angka, chart fase, RKT Project, rekap web/PDF/Excel, formatter Rupiah.

## 2. Ringkasan eksekutif

Perbaikan menyamakan syarat Approved Planning berdasarkan snapshot Design, menjaga konteks unit Finance pada rekap, dan mengganti total RKT menjadi Design untuk project yang lolos filter tabel. Rincian sumber angka berasal dari dataset yang sama dengan scorecard, termasuk event dan honor tambahan.

Keputusan eksplisit pengguna: keyword **Design, Planning, Preparation, Reporting, Cash In, Executive Director**; total RKT mengacu **Design**; tampilan Rupiah **maksimal dua desimal**; honor mengacu **total pengajuan termasuk komponen tambahannya**. Pekerjaan ini tidak mengubah atau membulatkan data finansial yang tersimpan.

## 3. Entitas dan data terdampak

Tidak ada record produksi yang diubah. Nominal historis Rp660.493.992 versus Rp607.947.422 belum direproduksi terhadap produksi. Fixture SQLite in-memory mencakup project approved tanpa snapshot, snapshot SPP tanpa BOS, Finance dengan membership unit berbeda, Cash parsial, LPJ, lebih dari sepuluh event, tujuh belas transaksi Cash In, nominal rincian honor berbeda dari total pengajuan, dan nominal lima desimal.

Schema query ditelusuri melalui migration pembentuk anggaran/snapshot/pencairan/honor, rename snapshot menjadi `id_tgl_event` pada 26 April 2026, pivot `user_organization` pada 14 Agustus 2026, dan presisi moneter pada 28 September 2026. Ini membuktikan riwayat schema repository, bukan kondisi schema produksi berjalan.

## 4. Kronologi dan audit trail

1. Pengguna menyetujui audit lalu meminta perbaikan.
2. Baseline terkait lulus: 33 test, 298 assertion. Baseline formatter tambahan: 5 test, 34 assertion.
3. Pengguna menetapkan istilah, total RKT Design, presisi tampilan dan basis honor melalui klarifikasi chat.
4. Regression tests ditambahkan untuk jalur hitung, filter, pergantian peran, closure RKT dan file fisik export.

Tidak ada inspeksi activity_log produksi atau mutasi transaksi. Karena itu audit ini tidak mengklaim pelaku/timestamp penyebab selisih historis.

## 5. Akar masalah dan perbaikan

| Temuan | Perbaikan |
|---|---|
| Planning strict berbeda antara scorecard dan calculator/chart | Seluruh jalur memakai snapshot sesuai sumber dana, atau baris baru eksplisit Planning pada project approved untuk event awal tanpa anggaran; approval project saja tidak meloloskan baris Design |
| Unit Finance berubah ke unit pertama pada rekap | KEUANGAN masuk daftar lintas unit; parameter unit yang tidak tersedia/tidak berhak ditolak HTTP 403 |
| Event tanpa pencairan dibuang dari rekap Preparation | Filter memeriksa keberadaan event beranggaran; Planning dan sisa tetap menghitung event bernilai nol pada fase terpilih |
| Kolom sumber dana berlawanan tetap terisi | Total dan kolom SPP/BOS mengikuti filter sumber; sumber yang dikecualikan bernilai nol |
| Modal tidak menampilkan sumber total lengkap | Seluruh sumber fase tampil dari baris perhitungan scorecard; sumber Preparation menuju pencairan event |
| Cash In/Defisit terbatas lima belas transaksi | Seluruh transaksi ditampilkan pada daftar sumber |
| Total RKT memakai anggaran aktif dan cache lintas konteks | Total memakai Design untuk hasil filter tabel, tanpa cache total lama |
| Honor berbeda basis antar kanal | BudgetStat dan ringkasan honor memakai total pengajuan, sama dengan chart/rekap |
| Presisi nominal berbeda antar kanal | Formatter maksimal dua desimal; preview/PDF memakai formatter bersama; Excel mempertahankan nilai numerik asli dengan format tampilan dua desimal opsional |

Preparation Cash tetap dihitung dari `jumlah_pengajuan × dana_diambil / total_pencairan`. Honor tambahan di luar event ditampilkan terpisah per jenis dan bulan dengan tautan Rekap Honor. Sisa tetap memakai Planning dikurangi Preparation bersih setelah Cash In dan Defisit.

Jika penjumlahan kontribusi yang dibulatkan berbeda dari pembulatan total asli, tabel sumber menampilkan **Selisih pembulatan tampilan**. Baris ini bukan transaksi atau perubahan data. Presisi eksplisit formatter masih didukung; Excel tetap dapat dihitung pada nilai aslinya.

Label RKT menjelaskan **Design (SPP, non-investasi)**. Untuk membandingkan dengan dashboard, samakan unit, tahun pelajaran dan status project. Label fase yang disentuh mengikuti keyword pengguna; nama enum, class, kolom dan parameter teknis tetap kompatibel.

Alias URL lama `budget_phase=realisasi` tetap diterima, tetapi label web/PDF/Excel menampilkan **Reporting**. Nama unit pada footer rekap mengikuti filter, bukan unit akun Finance yang sedang login.

## 6. Implementasi dan kanal hilir

- [Calculator](../../app/Utils/Budget/BudgetPhaseCalculator.php), [BudgetStat](../../app/Utils/Budget/BudgetStat.php), [detail helper](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php).
- [RKT Table](../../app/Filament/Resources/ProgramKerjas/Tables/ProgramKerjasTable.php), [controller rekap](../../app/Http/Controllers/Cetak/CetakProgramKerjaController.php).
- [Formatter](../../app/Utils/Formater/FormatAngkaJadiMataUang.php), [Excel exporter](../../app/Exports/RekapProgramKerjaExport.php).
- [Modal](../../resources/views/filament/widgets/anggaran/budget-scorecard-detail-modal.blade.php), [preview](../../resources/views/cetak/rekap-program-kerja.blade.php), [PDF](../../resources/views/pdf/rekap-program-kerja.blade.php), [Excel](../../resources/views/excel/rekap-program-kerja.blade.php).

Tidak ada endpoint baru, perubahan API, migration, atau script perbaikan transaksi. Otorisasi unit dan role tetap diperiksa pada server.

## 7. Verifikasi

- Targeted setelah koreksi aturan Planning: `php artisan test tests/Unit/Budget/UnbudgetedEventToPlanningBudgetTest.php tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php tests/Unit/Budget/MonitoringBudgetTableTest.php` lulus **38 test, 216 assertion**.
- Targeted cetak, rekonsiliasi dan tahun pelajaran: `php artisan test tests/Feature/Cetak/CetakProgramKerjaTest.php tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php tests/Feature/TahunPelajaran/PageFilterPrecedenceTest.php` lulus **37 test, 209 assertion**. Assertion lintas unit kini membuktikan HTTP 403, lalu HTTP 200 untuk unit yang sah; tidak lagi mengharapkan penggantian unit diam-diam.
- Targeted terakhir anti-IDOR dan rekonsiliasi: `php artisan test tests/Feature/Security/UrlAntiIdorAccessTest.php tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php` lulus **34 test, 256 assertion**, termasuk label Reporting untuk alias URL lama.
- **Full suite final:** `php artisan test --parallel --processes=4` lulus **1.074 test, 5.723 assertion, 0 failure, 0 error**, exit code 0; durasi 265,62 detik. Seluruh suite Unit dan Feature dijalankan dengan koneksi SQLite in-memory yang terisolasi per proses.
- Run serial sebelum pembaruan assertion anti-IDOR terakhir menyelesaikan 1.074 test: 1.073 lulus dan satu assertion masih mengharapkan penggantian unit diam-diam. Test tersebut diselaraskan ke HTTP 403 dan ditambah pemeriksaan akses unit sah; aturan aplikasi tidak dilonggarkan untuk meloloskan test.
- XLSX nyata dibaca kembali dengan PhpSpreadsheet untuk memeriksa nilai dan format angka.
- PDF nyata dibuat melalui controller; kedua halaman dirender ke PNG untuk memeriksa nominal, keterbacaan, unit filter dan tanda tangan Executive Director. Ekstraksi teks juga memverifikasi nilai `1.000,12` serta tidak adanya label unit akun Finance yang berbeda dari unit terpilih.
- Closure description RKT dieksekusi melalui Filament Table termasuk saat hasil filter kosong.
- Pemeriksaan sintaks PHP, review diff, seluruh tautan lokal dokumentasi, dan `git diff --check` lulus.
- Tidak ada klaim nominal historis produksi sudah dibuktikan.

## 8. Batas cakupan

Keluhan honor salah bulan, JP penjadwalan, dan keluhan UX/performa lainnya dalam dokumen sumber merupakan kasus terpisah. Pekerjaan ini menangani rekonsiliasi anggaran dan label pada jalur yang disentuh; tidak mengklaim seluruh label aplikasi sudah diganti.

**Status lanjutan 21 Oktober 2026:** pengguna menyatakan kasus honor salah bulan (contoh Natalya) seharusnya sudah selesai. Kasus tersebut dicatat selesai menurut informasi pengguna dan tidak menjadi investigasi aktif kecuali ada laporan baru. Ini bukan hasil perubahan kode atau verifikasi runtime baru; status JP penjadwalan tidak ikut ditutup.

**Keputusan JP penjadwalan, 21 Oktober 2026:** pengguna meminta kasus disimpan di backlog karena sedang menunggu aturan baru. Investigasi dan perubahan kalkulasi ditunda sampai aturan tersedia; kasus tidak ditandai selesai. Tidak ada perubahan aplikasi atau pengujian runtime pada pencatatan status ini.
