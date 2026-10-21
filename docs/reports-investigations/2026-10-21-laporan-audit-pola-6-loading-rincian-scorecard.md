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

## 8. Pemeriksaan Lanjutan: Halaman Awal dan Pergantian Filter

### 8.1 Arahan dan cakupan

Pada sesi lanjutan 21 Oktober 2026, pengguna menjelaskan bahwa hampir semua rincian lambat, halaman Dashboard Budget lama sampai seluruh konten tampil, dan pergantian filter juga lambat. Pengguna menginginkan skeleton/spinner atau timer selama pemuatan. Pengguna meminta pemeriksaan terlebih dahulu. Bagian ini memperluas audit ke P6-02 pada Dashboard Budget tanpa implementasi aplikasi.

### 8.2 Alur pemuatan yang ditemukan

[DashboardAnggaran](../../app/Filament/Pages/Anggaran/DashboardAnggaran.php) memasang enam widget: kartu statistik, grafik per fase/unit, grafik bulanan, grafik kategori, donut sumber dana, dan tabel Monitoring Budget. Semua menerima `pageFilters` melalui implementasi Page Filament; properti tersebut memakai atribut `Reactive`. Sembilan kontrol filter memakai `live()`, sehingga setiap perubahan dapat memicu pembaruan komponen terkait, bukan hanya tabel.

[Blade halaman](../../resources/views/filament/pages/anggaran/dashboard-anggaran.blade.php) menghitung `BudgetReconciliation::summarize(...)` secara langsung saat render. [BudgetReconciliation](../../app/Utils/Budget/BudgetReconciliation.php) memuat alokasi lalu melakukan lookup event/project investasi/sumber dana. Pekerjaan ini berada di halaman induk, di luar lazy loading keenam widget. Status Plafon juga dihitung pada Blade jika unit dipilih. Besarnya waktu masing-masing belum diukur.

Widget mewarisi lazy loading bawaan (`CanBeLazy::$isLazy = true`) dan placeholder section Filament. Tidak ada override untuk menonaktifkannya pada enam widget yang diperiksa. Karena itu, waktu sampai halaman awal terlihat dan waktu sampai semua widget selesai harus dicatat terpisah. Tidak menyimpulkan seluruh widget dijalankan dalam satu request atau jumlah request tertentu tanpa trace browser.

### 8.3 Pengulangan kalkulasi grafik

Keempat grafik aktif mendefinisikan `rendering()` dan `updatedPageFilters()` yang memanggil `updateOptions()`. Pada vendor ApexChartWidget saat ini:

- `mount()` memanggil `getOptions()`.
- `updateOptions()` memanggil `getOptions()` untuk membandingkan, lalu memanggil lagi jika hasil berbeda.
- Blade vendor `widgets/apex-chart-widget.blade.php` memanggil `getOptions()` kembali untuk data grafik.
- [AnggaranPerBulanChart](../../app/Filament/Widgets/Anggaran/AnggaranPerBulanChart.php) menghitung `getBudgetPhasesPerMonth()` pada `getHeading()` dan `getOptions()` secara terpisah.
- [AnggaranPerKategoriChart](../../app/Filament/Widgets/Anggaran/AnggaranPerKategoriChart.php) mengulangi pola yang sama untuk `getBudgetPhasesPerCategory()`.
- Kedua wrapper agregasi pada [BudgetStat](../../app/Utils/Budget/BudgetStat.php) masing-masing memanggil `getBudgetPhases()`, bukan sekadar membaca hasil agregasi yang sudah tersimpan pada widget.

**Probe runtime terisolasi tanpa boot aplikasi atau koneksi database:** PHP membaca `vendor/autoload.php`, membuat subclass grafik dengan counter pada `getOptions()`, lalu memanggil hook secara langsung. Hasil: `updatedPageFilters()` dengan options berbeda memanggil getter **2 kali**; `rendering()` berikutnya dengan options sama memanggil getter **1 kali**. `dropdownOpen = true` digunakan agar probe tidak mengirim event Livewire.

Probe kedua memakai kelas `AnggaranPerBulanChart` asli, dengan alias Mockery hanya pada `BudgetStat` dan `BudgetPhaseCalculator`. `getBudgetPhasesPerMonth()` mengembalikan satu baris collection tetap dan menghitung jumlah panggilan. Urutan `mount()` → `rendering()` → getter judul → getter options (dua getter terakhir meniru pemanggilan di Blade vendor) menghasilkan **4 pemanggilan agregasi bulanan**. Kode metode grafik dijalankan, tetapi SQL dan render browser tidak dijalankan. Ini bukti pengulangan pada urutan tersebut, bukan jumlah query/request browser nyata atau tolok ukur kecepatan produksi.

**Batas lifecycle:** `pageFilters` adalah properti reaktif; kode Livewire `BaseReactive::hydrate()` mengisi properti lewat `setValue()`. Keberadaan `updatedPageFilters()` tidak membuktikan hook tersebut selalu terpanggil saat filter induk berubah. Jangan menjumlahkan dua hook itu menjadi klaim pasti jumlah eksekusi per pergantian filter sebelum ada trace Livewire nyata. Jalur `rendering()` dan getter Blade sendiri sudah menunjukkan pengulangan yang perlu diuji.

Tabel [MonitoringBudget](../../app/Filament/Widgets/Anggaran/MonitoringBudget.php) menambah delapan subquery nominal pada query record, serta menghitung total project untuk deskripsi grup. Terdapat cache total per ID project dalam instance widget, sehingga tidak tepat menyatakan setiap baris selalu menghitung ulang total project. Optimasi tabel hanya diprioritaskan bila profil menunjukkan biaya material; tidak mengubah presentasi aksi tabel yang sudah selesai.

### 8.4 Indikator loading saat ini

- Placeholder section Filament tersedia untuk pemuatan widget pertama; ini bukan status keseluruhan halaman atau timer.
- Vendor ApexCharts menampilkan indikator pada cabang `readyToLoad = false`. Default defer loading plugin adalah false; `mount()` menetapkan ready menjadi true. Indikator cabang tersebut tidak mencakup refresh filter pada grafik yang sudah siap.
- Blade halaman dan Blade kartu statistik tidak menyediakan status global khusus pergantian filter atau timer. Indikator bawaan tabel/kontrol tidak membuktikan semua grafik dan kartu sudah selesai memperbarui.
- Skeleton pada widget tidak dapat terlihat sebelum respons HTML pertama tiba. Jika request induk lambat karena ringkasan rekonsiliasi, penambahan skeleton widget saja tidak mengurangi waktu tunggu sebelum halaman tampil.

### 8.5 Usulan perubahan konkret untuk dibahas

1. **Prioritas pertama: hilangkan hitung ulang dalam satu siklus widget.** Jadikan judul dan options grafik memakai hasil agregasi yang sama, dan hasil options yang sudah dihitung tidak dihitung ulang oleh perbandingan/update/render. Batasi penyimpanan pada request/siklus render dan konteks filter lengkap; data baru tetap dihitung pada request berikutnya. Tidak mengedit vendor, tidak mengubah rumus dan tidak menambahkan cache lintas request secara otomatis.
2. **Ukur pekerjaan halaman induk dan keenam widget secara terpisah.** Catat waktu HTML pertama, waktu sampai semua widget siap, query total/duplikat dan render. Uji filter satu kali serta perubahan cepat beruntun. Rekonsiliasi boleh dipertimbangkan untuk pemuatan terpisah bila profil membuktikan ia menahan respons awal; angka dan penjelasannya tetap dipertahankan.
3. **Tambahkan feedback pemuatan yang mencakup child widget.** Teks “Memperbarui data…” dengan spinner dan durasi berjalan, status lokal per widget, serta `aria-busy`/status aksesibel. Status global baru selesai setelah seluruh pekerjaan filter terbaru selesai, termasuk pembaruan grafik di browser; jangan hanya mengikuti berakhirnya request induk. Respons gagal harus menghentikan spinner dan menampilkan kegagalan. Jangan membuat persentase/estimasi selesai tanpa progres nyata. Styling kustom mengikuti Vanilla CSS terang/gelap.
4. **Pertahankan perubahan filter langsung.** Tidak mengganti alur menjadi tombol Terapkan tanpa keputusan pengguna. Jika perubahan cepat menimbulkan antrean request, nilai batching/debounce berdasarkan trace dan pastikan hasil lama tidak menimpa filter terakhir.
5. **Lanjut optimasi rincian dan per-unit berdasarkan profil** pada bagian 5–6. Perubahan ini tetap satu cakupan performa Dashboard Budget, tanpa melanjutkan pekerjaan ditunda.

Usulan nomor 1 paling jelas didukung bukti kode dan probe, tetapi belum ada klaim besaran peningkatan. Sebelum implementasi, uji lifecycle Livewire sebenarnya, invalidasi per filter, paritas heading/options/rincian, isolasi peran/unit/tahun, dan jalur PDF/Excel yang menggunakan kalkulator bersama. Belum ada perubahan aplikasi, query SQL, test atau vendor pada pemeriksaan lanjutan ini.

### 8.6 Verifikasi sesi lanjutan

Perintah `php artisan test tests/Feature/Scorecard/BudgetScorecardDashboardTest.php tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php --compact` selesai dengan **49 test lulus, 460 assertion, 0 failure/error**, durasi runner 84,23 detik. Test yang sudah ada mencakup keselarasan statistik/rincian/chart, simulasi unit, filter approval/sumber dan output PDF/Excel nyata pada fixture test. Ini pemeriksaan kondisi awal, bukan benchmark browser atau validasi perbaikan performa. Durasi runner tidak dipakai untuk menyimpulkan waktu request pengguna.

Catatan bagian 7 tentang belum menjalankan test berlaku pada pemeriksaan awal sebelum perluasan sesi ini. Full suite tidak dijalankan pada sesi lanjutan karena perubahan hanya dokumentasi; belum ada implementasi aplikasi/test. Probe inline tidak membuat file kode. Tautan lokal laporan, review diff dan `git diff --check` diperiksa sebelum commit dokumentasi. Pengukuran SQL dan request browser dengan data representatif tetap belum dilakukan.
