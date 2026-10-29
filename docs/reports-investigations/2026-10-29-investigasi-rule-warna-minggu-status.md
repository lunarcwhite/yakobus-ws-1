# Investigasi aturan warna status minggu

- Tanggal: 2026-10-29
- Pemicu: pengguna meminta laporan aturan oranye/hijau sebelum menyesuaikan pemeriksaan event menjadi merah saja.
- Status: analisis kode selesai; belum ada perubahan perilaku aplikasi.
- Modul: API status minggu, JpCalculator, AcademicCalendar, tabel JP mingguan.

## Ringkasan eksekutif

Saat ini warna minggu belum menggunakan status warna kegiatan. Rumusnya adalah **oranye jika demand JP lebih besar daripada supply JP ATAU terdapat gangguan pembelajaran**. Hijau membutuhkan demand tidak melebihi supply DAN tidak ada gangguan. Pembatasan merah/biru pada API daftar event sebelumnya tidak otomatis berlaku di sini karena kalkulator mengambil kegiatan langsung dari database melalui query tersendiri.

## Entitas dan alur data

- Endpoint terautentikasi `GET /api/minggu-status/{idKelas}` pada [routes/api.php](../../routes/api.php).
- [JpApiController](../../app/Http/Controllers/Api/JpApiController.php) mendapatkan rentang akademik kelas, membaca parameter tanggal, membatasi tanggal pada rentang akademik, dan menolak rentang kosong/tidak valid dengan 422.
- [AcademicCalendar](../../app/Utils/Penjadwalan/AcademicCalendar.php) memakai tanggal minimum/maksimum jadwal efektif kelas yang aktif.
- [MingguStatus](../../app/Utils/Penjadwalan/MingguStatus.php) menghitung supply, demand, dan gangguan melalui [JpCalculator](../../app/Utils/Penjadwalan/JpCalculator.php).
- Data yang terlibat: kelas/jenjang, kategori dan priority program kerja, kegiatan, tanggal frekuensi, sasaran peserta, pengecualian/custom JP, jadwal efektif, hari libur/pondasi.
- [JpMingguanTableWidget](../../app/Filament/Widgets/Penjadwalan/JpMingguanTableWidget.php) memakai metode mingguan yang sama untuk indikator gangguan, tooltip rincian, supply, demand, dan kecukupan JP.

## Kronologi dan audit trail

Pemeriksaan dilakukan pada kode lokal setelah merge ke dev. Tidak ada akses database produksi, ID kegiatan aktual, maupun pemeriksaan/mutasi log aktivitas produksi. Pengguna meminta laporan terlebih dahulu; seluruh kode aplikasi dibiarkan tetap.

## Aturan yang berlaku

| Kondisi | Warna minggu API |
|---|---|
| Demand > supply, meskipun flag gangguan false | `orange` |
| Ada gangguan, meskipun demand = supply | `orange` |
| Demand <= supply dan tidak ada gangguan | `hijau` |

### Supply mingguan

Supply menjumlahkan JP kelas dari slot pelajaran efektif pada minggu tersebut (hari libur/pondasi yang masuk kalender efektif dikecualikan), durasi kegiatan priority 1 yang dikonversi dengan durasi per JP, dan custom JP untuk kegiatan priority 1 yang memiliki pengaturan pengecualian. Kegiatan normal harus aktif, memiliki peserta pada jenjang kelas, dan tidak memiliki pengecualian perhitungan JP. Query kegiatan juga memakai filter approval jika parameter/filter itu tersedia.

### Demand mingguan

Implementasi menghitung **demand = supply + total menit irisan occurrence priority 1 dengan occurrence priority 2/3/4 ÷ durasi per JP**, lalu membulatkan hasil menjadi dua desimal. Event aktif, peserta sesuai jenjang, dan pengaturan pengecualian turut disaring. Karena menit irisan ditambahkan ke supply, irisan yang menghasilkan kenaikan setelah pembulatan dapat membuat minggu oranye melalui cabang demand.

### Gangguan pembelajaran

Kalkulator memilih program priority 2/3/4 yang mempunyai kegiatan aktif, tidak dikecualikan dari hitungan JP, dan peserta sesuai jenjang. Occurrence kegiatan kemudian dibandingkan dengan rentang jam mulai–selesai pembelajaran efektif kelas pada tanggal mulai occurrence. Irisan harus **lebih dari nol menit**; hanya bersentuhan pada batas jam tidak dianggap beririsan. Satu occurrence yang beririsan sudah membuat flag gangguan true.

Jadwal frekuensi yang tersedia dipakai terlebih dahulu dan sesi nonaktif dilewati. Jika tidak tersedia, kalkulator menjalankan ekspansi dari jadwal/frekuensi induk sesuai implementasi yang ada. Tidak adanya jadwal efektif pada tanggal pemeriksaan membuat occurrence tersebut dilewati oleh pemeriksaan gangguan.

### Status warna event dan rentang minggu

Tidak ada filter `statusWarnaKegiatan`, `id_status_warna_kegiatan`, atau `forSchedulingApi()` di ketiga metode mingguan ini. Oleh karena itu merah, biru, kuning, abu-abu, dan null masih dapat berkontribusi apabila memenuhi syarat priority/aktivitas/peserta/jadwal di atas.

Perhitungan menggunakan batas `startOfWeek()` sampai `endOfWeek()` (Senin–Minggu pada konfigurasi yang dipakai), sedangkan respons menyajikan tanggal Senin–Jumat. Tidak ada daftar event penyebab atau angka supply/demand pada payload `MingguStatus`; payload mengirim tanggal, label minggu, dan warna.

## Temuan lanjutan dan batas analisis

1. Membatasi flag gangguan ke merah saja belum cukup: demand juga memiliki jalur irisan event yang dapat tetap mengubah warna minggu menjadi oranye.
2. Pada metode gangguan dan rincian gangguan, filter jenjang berada pada `whereHas` program, tetapi eager loading kegiatan hanya mengulangi syarat aktif/pengecualian. Dengan demikian kegiatan saudara dalam program yang sama berpotensi ikut dinilai meskipun peserta berbeda. Ini temuan statis; belum direproduksi dengan fixture database dalam sesi ini.
3. Pemeriksaan jam efektif memakai tanggal mulai occurrence; penanganan occurrence lintas hari perlu diuji tersendiri bila nanti diubah.
4. Cache mingguan menggunakan versi organisasi dan filter approval. Pembaruan nanti perlu memastikan perubahan status warna, termasuk bulk import yang menaikkan versi cache project, menginvalidasi perhitungan mingguan yang relevan.
5. Rincian gangguan/tooltip dan indikator widget perlu mengikuti definisi yang sama jika aturan baru diterapkan. Helper ini juga mempunyai pemakai hitungan JP tahunan/bulanan; perubahan global pada semua event berisiko memperluas cakupan di luar status minggu.

## Usulan tindak lanjut

Sesuai arah pengguna, gunakan merah sebagai kandidat pengganggu pada jalur gangguan serta sisi event pengganggu priority 2/3/4 pada demand. Event biru tetap dapat tampil di kalender terautentikasi, tetapi tidak menjadi alasan minggu oranye. Definisi supply/baseline priority 1 perlu dibedakan dari event pengganggu agar pembatasan merah tidak menghilangkan dasar jadwal belajar. Tetap pastikan event merah benar-benar beririsan dengan jadwal kelas; keberadaan merah saja tidak sama dengan gangguan.

Ini usulan implementasi lanjutan, belum diterapkan. Tidak ada perubahan API, widget, hitungan JP, maupun ekspor/cetak.

## Verifikasi

`php artisan test tests/Unit/JpCalculatorTest.php tests/Feature/Scorecard/PenjadwalanScorecardDashboardTest.php --compact` → **7 test lulus, 27 assertion**. Test yang ada mencakup filter approval dan presentasi indikator widget; pengujian widget memakai mock JpCalculator. Tidak ditemukan test langsung MingguStatus pada pencarian referensi test. Rumus/query mingguan pada laporan ini diverifikasi secara statis, belum melalui simulasi data produksi atau pengujian database khusus seluruh kombinasi warna.

Perubahan file sesi ini hanya dokumentasi; full suite aplikasi tidak dijalankan ulang. Tautan lokal dan whitespace diperiksa sebelum commit dokumentasi.

Tindak lanjut setelah pengguna menyetujui implementasi: lihat [implementasi status minggu merah](2026-10-29-investigasi-implementasi-status-minggu-merah.md). Uraian aturan di atas merekam kondisi sebelum perbaikan.
