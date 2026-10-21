# Audit Awal Pola 6 — Loading Rincian Scorecard

## 1. Metadata

- Tanggal: 21 Oktober 2026.
- Pemicu: pengguna meminta melanjutkan P6-01, memeriksa kode terbaru dan menjelaskan temuan/usulan sebelum perubahan kode.
- Status: audit statis awal selesai; penyebab dominan dan waktu request belum terukur; belum ada perbaikan aplikasi.
- Acuan kode: branch `dev`, HEAD `92ff5dfa` saat pemeriksaan; working tree awal bersih.
- Cakupan: jalur modal scorecard utama dan Anggaran; inventarisasi pola pemanggilan pada Monitoring/Penjadwalan tanpa audit aturan JP.
- Batas: pekerjaan selesai dan ditunda pada backlog bagian 7–9 tetap berlaku. Tidak melanjutkan kalender, token/cache kalender, JP, sisa Pola 5, atau redesain Finance.

## 2. Ringkasan Eksekutif

Pembukaan modal menjalankan helper rincian langsung. Pembukaan ulang dapat mengulangi pekerjaan tersebut karena jalur modal tidak menyimpan hasil detail antar-request. Perilaku ini konsisten dengan ketentuan rincian live dalam AGENTS.md; ketiadaan cache sendiri bukan bukti bug.

Kandidat beban paling konkret adalah persiapan data bersama pada rincian Anggaran dan query tambahan per unit. Belum ada pengukuran request, durasi SQL, memori, ukuran respons atau render browser, sehingga audit ini tidak menetapkan bottleneck maupun menjanjikan percepatan.

## 3. Sumber dan Entitas

[Dokumen sumber, tab pola keluhan](https://docs.google.com/document/d/1BaRnWkrlA57ri0Pbw1PbY-CrcV6mZ9y6qsFR0EfoDro/edit?tab=t.7nr8spn6ljek) dibaca melalui Google Drive. Pola 6 menyebut lambatnya kalender, detail scorecard dan penerapan filter sebagai keluhan berulang. [Backlog bagian 9](2026-10-21-backlog-tindak-lanjut-pola-2-4-dashboard-finance.md#9-pola-6--loading-lambat-berulang-prioritas-sesi-baru) mengarahkan P6-01 sebagai item pertama.

Objek yang ditelusuri: project, event, organisasi, rincian fase budget, honor, Cash In dan Defisit. Tidak ada ID transaksi atau akun produksi yang dipilih, tidak membaca activity log dan tidak mengubah data.

## 4. Kronologi Pemeriksaan

1. Membaca AGENTS.md dan backlog terbaru bagian 7–9 serta status penutupan.
2. Memeriksa action modal pada empat widget scorecard, helper utama/Anggaran, helper PIC, agregasi budget, Blade dan implementasi modal vendor.
3. Membaca sumber keluhan dan mencari test terkait.
4. Meminta contoh dashboard/kartu, peran, filter dan waktu tunggu melalui pertanyaan di chat untuk pengukuran berikutnya. Belum ada konteks reproduksi terkonfirmasi saat laporan disusun.

Tidak ada kronologi mutasi produksi yang disimpulkan dari audit kode ini.

## 5. Temuan dan Batas Kesimpulan

| Temuan pada kode saat ini | Bukti | Implikasi / batas |
| --- | --- | --- |
| Action modal memanggil helper langsung dalam `modalContent()` | [Widget utama](../../app/Filament/Widgets/Scorecard/ScorecardStatsWidget.php), [Anggaran](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php), [Monitoring](../../app/Filament/Widgets/Monitoring/MonitoringStatsOverview.php), [Penjadwalan](../../app/Filament/Widgets/Penjadwalan/PenjadwalanStatsOverview.php) | Hasil rincian tidak disimpan oleh jalur action antar-request; jumlah eksekusi aktual per klik perlu diukur. Keempat widget menonaktifkan polling berkala. |
| Pengecekan keberadaan konten modal tidak mengevaluasi closure | `vendor/filament/actions/src/Concerns/CanOpenModal.php`, `hasModalContent()` dan `getModalContent()`; Blade vendor `action-modal.blade.php` | Tidak ada bukti bahwa pengecekan modal menyebabkan helper dieksekusi dua kali. Jangan menyimpulkan request ganda tanpa trace. Vendor tidak diubah. |
| Helper Anggaran menyiapkan data lintas metrik sebelum `match ($key)` | [BudgetScorecardDetailHelper](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php): `getDetailData()` memanggil fase, total honor, daftar ID event, Cash In, Defisit dan breakdown unit | Ada peluang memisahkan dependensi per metrik; harus memeriksa semua field summary, kategori, unit, sumber dan CTA sebelum menghilangkan pekerjaan. |
| Breakdown unit memuat event dengan enam subquery nominal, lalu memanggil agregasi Cash In/Defisit dan count di dalam loop unit | Helper Anggaran: `getUnitsBreakdown()`; [BudgetPhaseCalculator](../../app/Utils/Budget/BudgetPhaseCalculator.php): `getTotalCashInForEvents()` dan `getTotalDefisitForEvents()` | Struktur pemanggilan tumbuh mengikuti jumlah unit. Ini kandidat pengelompokan agregasi secara batch, belum bukti bahwa bagian ini paling lambat. |
| Rincian Total Project memuat semua project lalu mengambil 10 untuk daftar, dan memanggil picker PIC per project terpilih | [ScorecardDetailHelper](../../app/Utils/Scorecard/ScorecardDetailHelper.php): `getDetailTotalProject()`; [ProgramKerjaPicPicker](../../app/Utils/Formater/ProgramKerjaPicPicker.php) | Seluruh project dipakai untuk summary/distribusi, jadi tidak boleh sekadar memberi SQL limit 10. Relasi aktor tidak dimuat pada query awal; picker dapat menambah query per project. |
| Kartu dan rincian memakai jalur hitung berbeda | [ScorecardCalculator](../../app/Utils/Scorecard/ScorecardCalculator.php) memakai cache 30 detik; rincian utama langsung menghitung. Widget Anggaran juga menghitung statistik saat render | Waktu helper saja belum mewakili total request pembuka modal. Statistik widget yang dirender kembali perlu ikut diukur. Cache statistik tidak otomatis mencakup detail. |

Ini audit struktur pemanggilan, bukan validasi schema database berjalan. Belum menulis atau mengubah query; validasi migration/schema wajib dilakukan sebelum implementasi optimasi query.

## 6. Usulan Tindakan

Usulan titik ukur awal bila belum ada contoh khusus: Dashboard Anggaran, kartu Preparation. Ini kandidat, bukan konfirmasi bahwa keluhan hanya terjadi pada kartu tersebut.

1. Dengan pengguna/peran aktif, unit, tahun dan seluruh filter yang sama, ukur pembukaan pertama serta setidaknya tiga pembukaan ulang. Catat request Livewire, jumlah eksekusi helper, waktu total server, SQL total/terlambat/berulang, waktu render, ukuran respons dan waktu sampai modal terlihat.
2. Pisahkan pengukuran helper rincian dari render statistik widget serta rendering Blade. Bedakan request duplikat dari query berulang dalam satu request.
3. Berdasarkan profil, prioritaskan agregasi Cash In/Defisit/count lintas unit secara batch dan pengurangan perhitungan yang tidak dibutuhkan metrik. Untuk Total Project, evaluasi eager loading PIC dan pemisahan summary dari daftar terbaru.
4. Pertahankan isi rincian, sumber angka, rumus, ACL, peran aktif dan semua filter. Jangan mengurangi daftar sumber atau menghapus breakdown demi performa. Tidak mengubah informasi 10 besar yang masih termasuk Pola 5 ditunda.
5. Jika trace membuktikan closure dievaluasi berulang dalam request yang sama, pertimbangkan memoization sebatas request. Cache lintas request memerlukan pembahasan kesegaran data, isolasi konteks dan invalidasi terlebih dahulu karena kontrak rincian saat ini live.

## 7. Kanal Hilir dan Rencana Verifikasi

Hulu: klik `mountAction` dan konteks sesi/filter halaman. Tengah: widget → helper rincian → kalkulator budget/query ACL. Hilir: summary, kategori, breakdown unit, sumber angka, link record dan CTA rekap/cetak honor/PDF. Helper Anggaran membangun parameter URL rekap project dan menyediakan data rekonsiliasi. Optimasi harus mempertahankan parameter dan total yang sudah diselaraskan pada pekerjaan sebelumnya.

Test rujukan: [ScorecardDashboardTest](../../tests/Feature/Scorecard/ScorecardDashboardTest.php), [BudgetScorecardDashboardTest](../../tests/Feature/Scorecard/BudgetScorecardDashboardTest.php), [ScorecardDashboardAnggaranSyncAuditTest](../../tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php), serta folder `tests/Unit/Scorecard/`. Test keberadaan action yang dibaca belum membuktikan performa pembukaan modal berulang; dibutuhkan pengujian action nyata dan perbandingan query/output pada konteks yang sama.

Tidak menjalankan baseline/targeted/full suite karena belum ada perubahan aplikasi/test. Tidak ada klaim test runtime lulus atau keluhan produksi berhasil direproduksi. Bila implementasi disetujui, jalankan baseline sebelum edit, test action nyata dan paritas hasil/filter/ACL, targeted test, full suite, serta verifikasi PDF/Excel nyata pada kanal terkait sesuai AGENTS.md. Untuk laporan ini, pemeriksaan terbatas pada review isi, tautan lokal dan `git diff --check`.
