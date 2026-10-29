# Investigasi Query Dashboard Budget dan Drill-down

## 1. Metadata dan Batas Cakupan

- Tanggal: 21 Oktober 2026.
- Pemicu: pengguna meminta analisis prioritas berikutnya setelah [optimasi render grafik](2026-10-21-perbaikan-pola-6-loading-dashboard-budget.md), serta menegaskan drill-down modal lama sampai muncul.
- Status: profiling terisolasi selesai; usulan berikut menunggu pembahasan sebelum perubahan aplikasi.
- Kode yang diperiksa: branch `dev`, HEAD `dcd7c890`; working tree awal bersih.
- Cakupan: query internal grafik, Monitoring Budget, kartu dan modal Anggaran; pemeriksaan antrean HTTP lokal.
- Tidak membuka kembali kasus selesai atau ditunda pada [backlog bagian 7–9](2026-10-21-backlog-tindak-lanjut-pola-2-4-dashboard-finance.md#7-urutan-sesi-berikutnya). Tidak mengubah aplikasi, konfigurasi server atau database pengguna.

## 2. Ringkasan Eksekutif

Terdapat beban query berulang yang nyata di bawah optimasi antargetter grafik yang sudah selesai. Pada fixture kecil, render tabel 10 baris menjalankan 3.070 query, termasuk 2.381 query pemeriksaan schema. Pembukaan modal Preparation menjalankan 677 query pada satu unit dan 785 pada sepuluh unit; pembukaan ulang mengulang pekerjaan tersebut. Dalam request modal, widget kartu juga menghitung ulang statistik.

Prioritas berikutnya adalah mengurangi pemeriksaan schema/tahun aktif yang berulang, kalkulasi fase event per baris, serta pekerjaan rincian modal yang tidak dibutuhkan metrik. Data ini tidak membuktikan durasi 10 detik pada database pengguna atau besaran percepatan yang akan diperoleh. Antrean server lokal terbukti dapat menahan aset pada probe terpisah, tetapi belum diukur kontribusinya terhadap request dashboard terautentikasi.

## 3. Entitas, Metode dan Kronologi

Fixture memakai schema setup dari `ScorecardDashboardAnggaranSyncAuditTest.php`, SUPER_ADMIN, tahun 2026/2027, event sekali, dua baris budget per event (SPP/BOS), filter `exclude_all`, tahun eksplisit dan approval project aktif. Nilai budget sintetis; tidak membaca akun atau transaksi pengguna. Data honor/pencairan/LPJ tidak diperkaya menjadi skenario volume besar, sehingga hasil tidak mewakili biaya dataset finansial lengkap.

Empat bentuk fixture diperiksa: 1 event/1 unit, 10 event/1 unit, 30 event/1 unit, 30 event/10 unit. Setiap event tambahan memiliki project tersendiri. Request tabel menggunakan pagination bawaan; pada dataset 10 dan 30 event yang dirender tetap 10 baris. Jumlah query diukur lewat listener `QueryExecuted`, dengan pengelompokan SQL dan trace pemanggilan aplikasi. Kategori schema mencakup `sqlite_master`, `sqlite_schema` dan `pragma`. Waktu mencakup instrumentation dan pemanggilan dalam proses test, bukan cold boot server, network atau render browser.

Runner diagnostik sementara disimpan pada `storage/framework/testing/pola6/DeepProfileTest.php`, hasil per bentuk pada `deep-1-1.json`, `deep-10-1.json`, `deep-30-1.json`, `deep-30-10.json`; artefak lokal tidak di-commit. Exception pada tiap segmen dicatat eksplisit sebagai error diagnostik, bukan diubah menjadi hasil bisnis.

Profil awal tabel terhenti karena fixture sumber belum memuat tabel linimasa. Ini kekurangan fixture audit, bukan bukti error pada aplikasi pengguna. Fixture kemudian dilengkapi dengan migration asli create/alter `linimasa_program_kerjas` (Desember 2025, April/Mei 2026) dan create `linimasa_event_frekuensis` (3 Mei 2026). Tidak menambah kolom tebakan. Tabel linimasa kosong; constraint yang berasal dari migration tersebut dipertahankan oleh runner SQLite. Migration perbaikan data historis tidak dibutuhkan untuk tabel kosong. Run final seluruh segmen tidak memiliki error diagnostik.

Tidak ada kronologi mutasi produksi atau activity log yang direkonstruksi pada sesi ini.

## 4. Hasil Pengukuran

| Operasi | 1 event / 1 unit: query | 30 event / 1 unit: query | 30 event / 10 unit: query | Schema pada 30/10 | Waktu fixture 30/10 |
| --- | ---: | ---: | ---: | ---: | ---: |
| Grafik bulanan, mount/render Livewire | 159 | 159 | 159 | 112 | 48,49 ms |
| Query data tabel beserta eager load, tanpa render | 380 | 380 | 380 | 299 | 60,39 ms |
| Render tabel Livewire | 1.603 | 3.070 | 3.070 | 2.381 | 557,80 ms |
| Mount kartu statistik | 191 | 191 | 191 | 133 | 53,76 ms |
| Helper rincian Design | 553 | 959 | 1.067 | 657 | 193,65 ms |
| Helper rincian Preparation | 486 | 486 | 594 | 381 | 111,59 ms |
| Buka modal Preparation, request Livewire | 677 | 677 | 785 | 514 | 155,54 ms |
| Buka ulang modal Preparation | 677 | 677 | 785 | 514 | 161,39 ms |

Angka ini satu run diagnostik, bukan median benchmark. Untuk render tabel 30/10, total waktu SQL listener sekitar 93,57 ms; sisa waktu juga meliputi PHP, render dan instrumentation. Perbedaan SQLite/MySQL berarti jumlah operasi metadata dan latensinya tidak dapat dianggap identik. Jumlah 159 pada grafik tidak menggantikan hasil 167 pada laporan sebelumnya: konteks fixture, urutan pemanasan relasi dan pengukuran berbeda.

## 5. Analisis Akar Beban

### 5.1 Pemeriksaan schema dan resolusi tahun berulang

[TahunPelajaran::currentId()](../../app/Models/TahunPelajaran.php) memeriksa tabel tahun dan roles, lalu mengambil ID tahun aktif. [ActiveTahunPelajaranScope::apply()](../../app/Models/Scopes/ActiveTahunPelajaranScope.php) memanggilnya saat membangun query, serta memeriksa kolom tahun pada tabel terkait. Biaya ini kembali muncul pada banyak subquery dan relasi.

Dalam grafik bulanan, pemeriksaan keberadaan tabel tahun dan roles serta lookup ID tahun aktif masing-masing muncul 28 kali. Pada pembukaan modal Preparation untuk 10 unit masing-masing muncul 117 kali; pemeriksaan kolom `program_kerja` muncul 101 kali (dua query metadata per pemeriksaan pada SQLite). Ini pengulangan yang teramati, bukan dugaan dari jumlah event saja. Sekitar 78% query render tabel adalah query schema; penghematan potensial masih harus dibuktikan implementasi dan pengukuran berikutnya.

Usulan: resolusi konteks tahun dan metadata schema sekali dalam lingkup evaluasi/request yang tepat, dengan pemisahan koneksi/tabel, pengguna, peran dan override tahun. Jangan menambah cache global tanpa invalidasi; perubahan tahun, peran, simulasi, schema test atau data tahun aktif dalam proses yang sama harus tetap terbaca sesuai kontrak. Jika kolom hendak dideklarasikan eksplisit pada scope, verifikasi seluruh migration terlebih dahulu. Tidak menghilangkan guard schema begitu saja.

### 5.2 Fase event dihitung ulang saat render tabel

[MonitoringBudget](../../app/Filament/Widgets/Anggaran/MonitoringBudget.php) memanggil fase untuk kolom Fase Berjalan. [EventPhaseStatusCalculator](../../app/Utils/Event/EventPhaseStatusCalculator.php) menghitungnya lagi untuk label dan warna status. [EventProgressCalculator](../../app/Utils/Event/EventProgressCalculator.php) pada frekuensi single melakukan query representatif lewat method relasi, meskipun koleksi jadwal sudah dimuat; ia juga memeriksa linimasa dan status sinkronisasi.

Pada 10 baris tabel, query jadwal representatif, linimasa frekuensi dan pemeriksaan sinkronisasi masing-masing muncul 30 kali. Trace mengarah ke kolom fase, label status dan warna status. Total project pada deskripsi grup juga menjalankan query per project; cache instance yang ada sudah mencegah pengulangan untuk project yang sama, tetapi tidak menghilangkan satu query per grup.

Usulan: hitung fase sekali per record/siklus render, gunakan hasil itu untuk label/warna; muat data representatif/linimasa yang diperlukan secara batch; batch total grup project bila profil lanjutan membenarkan. Pertahankan aturan single/multi tanggal, urutan representatif, status sync dan approval. Jika cache diletakkan pada model, wajib mengikuti pedoman memoization Eloquent dan test setelah `save()`; opsi hasil sementara di widget/service dapat menghindari atribut SQL tambahan.

### 5.3 Modal menunggu rincian dan perhitungan ulang kartu

[BudgetStatsOverview](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php) menjalankan `BudgetScorecardDetailHelper::getDetailData()` pada closure `modalContent`. Pada run satu unit, helper Preparation memakai 486 query dan render statistik kartu 191; request modal memakai 677, konsisten dengan gabungan kedua pekerjaan. Dengan 10 unit, 594 + 191 = 785. Tidak ada bukti helper detail dievaluasi dua kali dalam satu klik pada jalur yang diukur.

Pembukaan pertama dan ulang memakai jumlah query sama. Optimasi lifecycle grafik sebelumnya tidak mencakup widget kartu/helper rincian ini. Browser harus menunggu respons yang memuat konten modal; jika request juga mengantre pada server, waktu sebelum modal terlihat dapat bertambah.

Usulan: hindari hitung ulang statistik kartu bila request hanya membuka/menutup rincian melalui jalur render parsial yang benar-benar didukung versi Filament/Livewire proyek; uji nama action, mounted arguments, otorisasi dan paritas UI. Bila dipilih modal shell yang tampil dahulu lalu memuat detail, tampilkan skeleton/status gagal dan tolak respons filter lama; ini perbaikan persepsi waktu, bukan pengganti optimasi query. Jangan mempertahankan data kartu/detail lintas request tanpa kontrak kesegaran yang disetujui.

### 5.4 Detail Design bertambah mengikuti event; breakdown bertambah mengikuti unit

[BudgetScorecardDetailHelper](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php) menyiapkan fase, total honor, daftar event, Cash In/Defisit dan unit sebelum memilih metrik. `getUnitsBreakdown()` memanggil agregasi total/Cash/Transfer dan count kembali untuk setiap unit: dari 1 ke 10 unit, Preparation bertambah 108 query pada fixture ini.

`getDetailDesign()` memuat seluruh event, lalu memanggil kalkulator Design, Planning dan picker PIC per event sebelum mengurutkan dan mengambil daftar 10. Pada 30 event, query exists snapshot, sum Design, sum Planning dan PIC masing-masing muncul 30 kali. Ini pemborosan sebelum pemilihan daftar; bukan izin mengganti informasi 10 besar atau memangkas daftar sumber angka lengkap yang sudah direkonsiliasi.

Usulan: sediakan dependensi per metrik, agregasikan Cash In/Defisit/count per unit secara batch dan gunakan hasil budget per event yang sama untuk ringkasan/daftar. Eager load PIC yang tepat dan batasi pekerjaan format daftar setelah pemilihan record yang benar. Pertahankan sorting, total, honor non-event, seluruh sumber rekonsiliasi dan URL cetak/ekspor.

## 6. Antrean Server Lokal dan Urutan Usulan

Probe read-only HTTP pada server pengguna tanpa autentikasi: aset `budget-dashboard-loading.js` sendiri selesai sekitar 53 ms. Ketika request login dimulai lalu aset diminta 50 ms kemudian menggunakan HTTP client yang sama, aset selesai pada sekitar 1.107 ms dari awal login; login sudah selesai ketika hasilnya dibaca pada 1.108 ms. Waktu aset pada pasangan tersebut sekitar 1.057 ms setelah pengiriman. Ini konsisten dengan aset menunggu pekerjaan server, tetapi satu pasangan bukan waterfall dashboard atau isolasi seluruh faktor koneksi. Tidak mengulang klaim durasi dashboard dari redirect login.

Implementasi Livewire lokal menandai lazy widget isolated secara default. Digabungkan dengan `artisan serve` yang telah terkonfirmasi, request widget terpisah dapat saling menunggu. Menggabungkan semua widget dalam satu request bukan solusi otomatis: bisa menahan semuanya dan tetap menghitung ulang data. Tidak mengubah server atau perilaku lazy pada sesi analisis.

Urutan implementasi yang diusulkan:

1. **P6-Q1: kurangi resolusi schema/tahun berulang**, dengan scope konteks dan invalidasi yang mempertahankan ACL/tahun.
2. **P6-Q2: fase dan total grup tabel dihitung sekali/batch**, karena render tabel paling banyak melakukan query pada fixture.
3. **P6-Q3: kurangi pekerjaan modal**, termasuk render ulang kartu, dependensi per metrik, batch per unit dan kalkulasi event Design. Modal shell cepat dapat dibahas terpisah jika dibutuhkan.
4. Rekam waterfall pada dashboard terautentikasi dan bandingkan sebelum/sesudah dengan unit, tahun, role/filter dan dataset sama; nilai lingkungan server setelah biaya aplikasi berkurang.

## 7. Verifikasi dan Kontrak Hilir

- Profil final: `php artisan test storage/framework/testing/pola6/DeepProfileTest.php --compact` — **4 skenario selesai, 24 assertion lulus**, 7,55 detik, tanpa error diagnostik final. Ini runner audit sementara dengan fixture SQLite, bukan penambahan test aplikasi permanen atau bukti full suite baru.
- Tidak mengubah file aplikasi/test tracked; hanya laporan dan status dokumentasi. Tidak menjalankan ulang full suite karena belum ada implementasi lanjutan. Hasil 1.160 test pada implementasi sebelumnya tetap hasil sesi sebelumnya.
- Untuk implementasi P6-Q1 yang menyentuh scope bersama, baseline/targeted/full suite wajib mencakup pergantian tahun, role aktif, simulasi, organisasi, anti-IDOR, null/ketiadaan schema sesuai kontrak serta perbedaan SQLite/MySQL. Test harus membuktikan hasil dan penurunan query, bukan hanya properti cache.
- Untuk P6-Q2/P6-Q3, eksekusi closure tabel dan action modal nyata, buka ulang/ganti filter, pertahankan nama/handler/URL aksi dan bandingkan output. Kalkulator bersama juga dipakai PDF/Excel/rekap; verifikasi file hasil render/ekspor nyata dan total, bukan hanya HTML dashboard.
- Review dokumentasi, tautan lokal dan `git diff --check` dilakukan sebelum commit. Kasus selesai/ditunda tetap tidak dibuka kembali.
