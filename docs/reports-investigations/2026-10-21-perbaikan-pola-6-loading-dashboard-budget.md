# Pola 6 — Optimasi Render Grafik dan Status Loading Dashboard Budget

## 1. Metadata

- Tanggal: 21 Oktober 2026.
- Pemicu: pengguna menyetujui implementasi prioritas pada [audit Pola 6](2026-10-21-laporan-audit-pola-6-loading-rincian-scorecard.md#8-pemeriksaan-lanjutan-halaman-awal-dan-pergantian-filter).
- Cakupan: empat grafik aktif Dashboard Budget, status pemuatan halaman/widget/filter/modal, dan pengukuran terisolasi.
- Status: implementasi prioritas selesai dan pengujian wajib lulus; profiling pada akun/data pengguna tetap tindak lanjut.
- Tidak melanjutkan kalender, aturan JP, P4-03, Panduan Persekolahan, sisa Pola 5 atau redesain Finance. Tidak ada perubahan data produksi.

## 2. Ringkasan

Grafik bulanan sebelumnya menghitung agregasi empat kali pada urutan mount, rendering, judul dan options Blade yang diperiksa. Empat grafik aktif kini memakai hasil options sekali selama lifecycle render widget; judul serta isi grafik bulanan/kategori juga memakai hasil agregasi yang sama. Hasil sementara berada pada properti PHP nonpublik dan dibuang antar-request, bukan cache data lintas request. Refresh Livewire tetap membaca perubahan database.

Dashboard memperoleh status “Memperbarui data…” dengan spinner, durasi berjalan dan pesan gagal. Status mengikuti commit Livewire di dalam halaman, termasuk widget turunan dan modal, serta event grafik selesai digambar. Placeholder lazy bawaan tetap digunakan untuk widget yang belum dimuat. Tidak ada persentase atau estimasi selesai buatan.

## 3. Objek dan Jejak Pemeriksaan

Objek aplikasi yang dipertahankan: event, project, unit, tahun pelajaran, approval proposal, sumber dana, honor, pencairan dan LPJ. Fixture menggunakan dua unit dan sumber SPP/BOS; tidak ada ID transaksi produksi.

Urutan sesi: baseline → implementasi cache lifecycle serta indikator → test baru → koreksi batas lifecycle → targeted seluruh Scorecard → full suite. Targeted awal menemukan satu regresi: getter yang dipanggil langsung setelah mutasi database mengembalikan data lama pada instance yang sama. Implementasi diperbaiki agar memoization hanya aktif setelah mount/hydrate Livewire, tanpa mengganti assert bisnis lama. Pemeriksaan langsung di luar lifecycle tetap menghitung ulang. Tidak membaca activity log produksi; tidak ada mutasi yang perlu direkonstruksi.

## 4. Perubahan Teknis

- [BudgetChartWidget](../../app/Filament/Widgets/Anggaran/BudgetChartWidget.php) menjadi basis empat grafik aktif. `getOptions()` menyimpan hasil selama render; `updateOptions()` menghitung sekali dan mempertahankan dispatch serta perilaku dropdown vendor. `hydrate()` mengosongkan hasil sebelumnya. Kunci mencakup filter lengkap, pengguna, peran aktif/simulasi, unit simulasi dan tahun sesi.
- [Grafik bulanan](../../app/Filament/Widgets/Anggaran/AnggaranPerBulanChart.php) dan [kategori](../../app/Filament/Widgets/Anggaran/AnggaranPerKategoriChart.php) memakai hasil collection bersama untuk judul dan series. [Grafik fase/unit](../../app/Filament/Widgets/Anggaran/BudgetPhaseChartWidget.php) dan [donut](../../app/Filament/Widgets/Anggaran/SumberDanaDonutChart.php) memakai cache options yang sama secara lifecycle. Query dan parameter perhitungan tetap seperti sebelumnya.
- Format tooltip yang sudah ada dipertahankan; tambahan callback ApexCharts `mounted`/`updated` memberi sinyal grafik siap ke status halaman. Vendor tidak diubah.
- [Halaman](../../resources/views/filament/pages/anggaran/dashboard-anggaran.blade.php), [status Blade](../../resources/views/filament/widgets/anggaran/budget-loading-status.blade.php) dan [JavaScript](../../public/js/budget-dashboard-loading.js) mengelola request yang sedang aktif. Penyelesaian request lama tidak mengakhiri request berikutnya. Respons gagal atau error runtime saat grafik ditunggu menghasilkan status gagal; error asli tidak disembunyikan. Listener halaman dibersihkan saat navigasi.
- CSS Vanilla memakai warna terang/gelap, layout fleksibel, preferensi reduced motion, serta status aksesibel dan `aria-busy`. Timer tidak diumumkan berulang ke pembaca layar.

Tidak menambahkan atau mengubah SQL, migration, foreign key, formula, dataset atau parameter cetak/ekspor. Kewajiban validasi schema untuk query baru tidak terpicu; test menggunakan schema fixture yang sudah ada dan tidak menambah kolom.

## 5. Pengukuran dan Batasnya

- Probe audit sebelum perubahan: empat pemanggilan agregasi bulanan pada urutan lifecycle yang disimulasikan, tanpa SQL.
- Test Livewire sesudah perubahan: options dibangun **sekali** pada mount/render/Blade nyata; `$refresh` berikutnya membangun sekali lagi dan memakai nilai data terbaru.
- Test database nyata pada SQLite fixture membuktikan getter judul tidak menambah query setelah options dibangun. Profil satu run targeted: grafik bulanan 167 query, SQL sekitar 16,58 ms dan mount/render/getter sekitar 96,39 ms; grafik kategori 167 query, SQL sekitar 14,74 ms dan sekitar 84,74 ms. Ini data fixture kecil dan satu pengamatan, bukan benchmark produksi. Artefak profil lokal `storage/framework/testing/pola6/*.json` dapat berubah saat test diulang.
- Belum ada perbandingan waktu request browser aplikasi dengan akun pengguna atau data produksi representatif. Aplikasi lokal membuka halaman login; tidak membuat akun atau mengambil kredensial. Tidak mengklaim penurunan durasi halaman sebesar persentase tertentu.
- Rekonsiliasi pada halaman induk dan kalkulasi detail/per-unit masih memakai implementasi sebelumnya. Biaya satu perhitungan budget juga masih besar jumlah query-nya pada fixture. Profil lebih lanjut dapat menentukan prioritas berikutnya; perbaikan ini tidak menutup seluruh P6-01/P6-02.

## 6. Hulu ke Hilir

Filter tetap `live()` dan tetap diteruskan ke widget. Konteks tahun, unit, approval serta kategori/sumber tidak diubah. Cache hanya membagi hasil yang sama di dalam render widget, sehingga summary/judul/series memakai input yang sama tanpa mengganti sumber angka.

Cetak PDF, Excel, API, tabel Monitoring Budget dan helper rincian tidak memakai basis grafik ini untuk menyimpan hasil. Tidak ada perubahan alur ekspor atau URL CTA. Targeted Scorecard tetap mengeksekusi test PDF/Excel nyata dan rekonsiliasi kartu/rincian/grafik/rekap pada fixture; ini regresi hilir yang relevan, bukan klaim pemeriksaan dokumen produksi.

## 7. Verifikasi

- Baseline: `php artisan test tests/Feature/Scorecard/BudgetScorecardDashboardTest.php tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php --compact` — **49 test, 460 assertion lulus**, 80,72 detik. Runner sandbox awal tidak dapat membaca `vendor/autoload.php`; perintah dijalankan ulang di luar sandbox.
- [Test basis grafik](../../tests/Feature/Scorecard/BudgetChartRequestCacheTest.php): lifecycle Livewire dan Blade nyata, pembacaan data baru antar-request, perubahan konteks filter/peran dan preservasi options JavaScript.
- [Test SQL/paritas](../../tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php): query judul/options tidak berulang, perubahan filter dan refresh setelah data berubah pada grafik bulanan/kategori.
- Targeted final seluruh `tests/Feature/Scorecard/`: **77 test, 555 assertion lulus**, 111,67 detik, termasuk regresi dan test output PDF/Excel.
- Full suite: `php artisan test --parallel --processes=4 --compact` — **1.160 test, 6.376 assertion, 0 failure/error**, 333,74 detik, empat proses. Log lokal: `storage/framework/testing/pola6-full-suite.log`.
- `node --test tests/Browser/budget-dashboard-loading.test.cjs`: **5 test lulus** — request bersamaan, respons lama/baru, urutan event grafik/server, respons gagal/retry, error runtime dan cleanup navigasi. `node --check public/js/budget-dashboard-loading.js` lulus.
- Browser fixture terisolasi: spinner/timer tampil saat perubahan filter, berhenti setelah selesai; pesan gagal tetap terlihat tanpa spinner menggantung; tema terang dan gelap lebar 390 piksel diperiksa. Fixture memakai markup/CSS status yang sama, Alpine dari distribusi Livewire lokal, serta hook request yang disimulasikan; bukan sesi Dashboard Budget terautentikasi. Console fixture tidak menunjukkan error. Screenshot lokal: `storage/framework/testing/pola6/loading-light.png`, `loading-dark-mobile.png`, `loading-failure.png`.
- Formatter Pint dijalankan pada tujuh file PHP terkait; `git diff --check` dan tautan lokal diperiksa sebelum commit.

## 8. Tindak Lanjut

Prioritas implementasi yang disetujui diterapkan tanpa membuka pekerjaan ditunda. P6-01/P6-02 tetap terbuka untuk pengukuran pada akun/filter/data pengguna, profiling rekonsiliasi halaman dan rincian/per-unit. Widget di bawah viewport yang belum dimuat tetap mengikuti lazy loading; status bersama melacak pekerjaan yang sedang aktif, bukan mengklaim semua widget di luar viewport sudah diambil. Indikator di HTML belum dapat terlihat sebelum respons HTML awal tiba.

## 9. Tindak Lanjut Keluhan Lokal Lebih dari 10 Detik

### Pemicu, objek dan kronologi

Pengguna melaporkan halaman Dashboard Budget pada perangkat lokal memerlukan lebih dari 10 detik sampai seluruh konten tampil, setelah implementasi prioritas. Angka ini laporan pengguna, bukan pengukuran browser oleh agent. Pemeriksaan berikut dilakukan read-only, tanpa mengubah server, konfigurasi, data atau aplikasi. Working tree awal bersih. Tidak membaca activity log dan tidak menyimpulkan mutasi transaksi.

### Bukti lokal

Snapshot perangkat menunjukkan AMD Ryzen 5 PRO 5650U, 12 logical processor, sekitar 15,3 GiB RAM terdeteksi sistem. Pada snapshot lanjutan CPU load 2% dan RAM bebas sekitar 3,8 GiB. Snapshot tersebut bukan sampel pada seluruh interval dashboard lambat; tidak membuktikan bahwa CPU, RAM atau disk tidak pernah menjadi batas.

Proses lokal terdeteksi memakai `artisan serve` dan PHP built-in server (`-S`). HTTP client tanpa cookie login mengukur:

| Target | Hasil | Waktu satu pengamatan |
| --- | --- | --- |
| `http://localhost:8000/admin/login` | HTTP 200, halaman login | 3.052 ms |
| `/admin/dashboard-anggaran` pada host yang sama | Mengikuti redirect, hasil akhir `/admin/login` | 5.537 ms |
| `http://127.0.0.1:8000/js/budget-dashboard-loading.js` | HTTP 200, aset statis | 13.994 ms |
| `/admin/login` pada 127.0.0.1, setelah aset | HTTP 200 | 1.080 ms |
| `/admin/login` pada 127.0.0.1, pengulangan | HTTP 200 | 890 ms |

Client membaca respons lengkap; waktunya mencakup koneksi, antrean, server dan transfer. Ini bukan TTFB murni, waktu SQL atau render browser. Pengamatan `localhost` dan `127.0.0.1` dilakukan berurutan, bukan eksperimen terkontrol untuk membandingkan host. Request dashboard tidak terautentikasi dan belum mengukur kalkulasi dashboard yang dilihat pengguna. Permintaan dari browser pengguna yang bersamaan tidak dipantau, sehingga waktu 14 detik pada aset statis tidak otomatis berarti file JavaScript lambat dieksekusi.

Lingkungan `.env` menunjukkan mode local/debug, cache dan session berbasis database, serta Pulse aktif. Xdebug tidak ada pada CLI PHP yang diperiksa; ini tidak memverifikasi konfigurasi semua SAPI. Konfigurasi tersebut dicatat sebagai konteks, bukan penyebab yang terbukti; tidak dinonaktifkan sepihak.

### Analisis dan tindak lanjut

Ada jeda yang sudah muncul pada HTTP sebelum rendering grafik. Menyalahkan kemampuan perangkat belum didukung bukti. Antrean server lokal menjadi kandidat penting karena bahkan aset statis sempat menunggu hampir 14 detik, sementara login berikutnya lebih cepat. [Dokumentasi resmi PHP](https://www.php.net/commandline.webserver) menyatakan built-in server memakai satu proses single-threaded dan request yang memblokir dapat menahan aplikasi; multiple workers tidak didukung pada Windows. Kode `ServeCommand` Laravel juga memakai satu worker secara default. Ini penjelasan mekanisme yang mungkin, bukan bukti pasti antrean pada pengamatan tersebut.

Pengguna kemudian mengonfirmasi filter muncul cepat, scorecard lebih lambat, dan chart/tabel paling lama; aplikasi dijalankan menggunakan `php artisan serve` dengan Laragon. Keterangan ini konsisten dengan biaya widget setelah halaman induk tampil dan kemungkinan antrean request. Laragon sebagai penyedia lingkungan PHP tidak mengganti server HTTP yang dipakai perintah `artisan serve`. Perlu rekam waterfall halaman dashboard terautentikasi untuk membedakan request widget, aset, waktu tunggu server, SQL dan render grafik. Pengamatan saat ini belum membuktikan kontribusi masing-masing.

Prioritas berikutnya: profil satu kalkulasi chart dan tabel yang paling lambat, kurangi query di dalam perhitungan itu, lalu evaluasi pola request widget berdasarkan waterfall. Fixture implementasi masih mencatat 167 query pada satu lifecycle grafik bulanan/kategori walaupun hitung ulang antargetter sudah dihilangkan. Angka fixture tidak boleh disamakan dengan jumlah query database lokal pengguna. Jangan mengubah server, menonaktifkan debug/monitoring atau menambah cache lintas request tanpa bukti dan cakupan yang jelas. Optimasi aplikasi tetap diperlukan meskipun kelak lingkungan server lokal dibandingkan.

### Verifikasi

Tidak ada perubahan aplikasi/test atau klaim benchmark produksi. Untuk tambahan dokumentasi ini, review isi, tautan lokal yang ditambah dan `git diff --check` dilakukan; full suite tidak diulang karena kode aplikasi tidak berubah. Hasil full suite implementasi pada bagian 7 tetap merupakan hasil run sebelumnya.
