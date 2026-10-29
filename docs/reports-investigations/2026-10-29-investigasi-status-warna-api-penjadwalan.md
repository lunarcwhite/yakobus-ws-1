# Investigasi pengecualian status warna pada API penjadwalan

- Tanggal: 2026-10-29
- Pemicu: permintaan pengguna agar event kuning dan abu-abu tidak diteruskan ke API.
- Status: selesai / terverifikasi; test API dan regresi penuh lulus.
- Modul: API penjadwalan terautentikasi dan project activities.

## Ringkasan eksekutif

`TanggalPelaksanaanKegiatan` menyimpan foreign key nullable `id_status_warna_kegiatan`, dengan relasi `statusWarnaKegiatan`. Sebelumnya API belum memiliki pembatasan wajib. Sesuai klarifikasi pengguna, API kalender terautentikasi sekarang hanya mengambil `MERAH - Blocking` dan `BIRU - Routine / Embedded / Academic Replacement`. Kuning, abu-abu, null, dan aktivitas tanpa relasi kegiatan dikecualikan.

## Entitas terdampak

- `tanggal_pelaksanaan_kegiatan.id_status_warna_kegiatan`: diverifikasi pada migration `2026_10_13_150000_add_id_status_warna_kegiatan_to_tanggal_pelaksanaan_kegiatan_table.php`.
- `status_warna_kegiatans.status`: diverifikasi pada migration `2026_10_13_140000_create_status_warna_kegiatans_table.php` dan `StatusWarnaKegiatanSeeder`.
- Jadwal project: `TanggalFrekuensiPelaksanaanProject` melalui induk kegiatan.
- Jadwal aktivitas: `TanggalFrekuensiPenjadwalanEvent` melalui `PenjadwalanAktivitas.tanggalPelaksanaanKegiatan`.

## Kronologi dan audit trail

Pemeriksaan dilakukan pada kode dan test lokal. Tidak ada pemeriksaan atau mutasi database produksi maupun log aktivitas pengguna. Tidak ada ID event produksi yang menjadi objek investigasi.

## Analisis akar masalah

`PenjadwalanProjectApiController::buildBaseQuery()` menyediakan parameter opsional `exclude_status_warna`, `hide_status_warna`, `exclude_id_status_warna`, `masuk_grid`, serta `show_abu_abu`. Tanpa parameter tersebut, event abu-abu tetap dikembalikan; test yang ada bahkan mengharapkan perilaku tersebut. Filter opsional belum memenuhi kebutuhan pengecualian wajib.

Jalur terautentikasi yang dicakup adalah daftar project/aktivitas, daftar per unit, detail event, dan penghitung konflik pada `PenjadwalanGlobalApiController`. Controller publik tidak diubah.

## Solusi dan keputusan pengguna

1. Pengguna memilih hanya merah/biru; status null ikut dikecualikan.
2. Pengguna membatasi cakupan pada aplikasi penjadwalan/kalender melalui API yang memerlukan autentikasi.
3. Scope lokal `TanggalPelaksanaanKegiatan::forSchedulingApi()` menggunakan relasi status dan nama status resmi dari seeder, tanpa asumsi ID numerik. Scope dipanggil eksplisit dari query controller terautentikasi, termasuk closure query penghitung konflik.
4. Parameter filter tidak dapat memasukkan kembali warna terlarang; detail event yang dikecualikan mengembalikan 404.
5. Namespace cache daftar diperbarui agar cache sebelum perubahan tidak dipakai. Cache aktivitas juga mengikuti versi cache project, sehingga perubahan warna induk langsung memengaruhi hasil daftar yang sudah tersimpan.
6. API publik, master status warna, API anggaran `/project/.../schedule`, tampilan web internal, PDF, Excel, serta endpoint mutasi tidak diubah. Tidak ada penambahan filter UI/cetak/ekspor; perubahan ini terbatas pada pembacaan API terautentikasi.
7. Spesifikasi OpenAPI diperbarui untuk menjelaskan pembatasan dan perilaku parameter lama `show_abu_abu`.

## Hasil verifikasi

Baseline sebelum perubahan kode aplikasi:

```text
php artisan test tests/Feature/Api/PenjadwalanProjectApiStatusWarnaTest.php tests/Feature/Api/PublicApiEndpointsTest.php --compact
Tests: 5 passed (68 assertions)
```

Test terarah setelah implementasi:

```text
php artisan test tests/Feature/Api/PenjadwalanProjectApiStatusWarnaTest.php tests/Feature/Api/ApiDocumentationTest.php --compact
Tests: 8 passed (136 assertions)
```

Skenario mencakup seluruh empat warna dan null, daftar/per-unit/detail, parameter yang berusaha memasukkan warna terlarang, eksekusi nyata closure filter penghitung konflik, perubahan warna setelah cache hangat, serta bukti API publik/anggaran tetap mengembalikan data sebelumnya. Regresi penuh dijalankan melalui `php artisan test --compact`, dengan log lokal di `storage/framework/testing/calendar-color-full-suite.log`.

Seluruh kelompok API setelah pembaruan dokumentasi: `php artisan test tests/Feature/Api --compact` lulus **45 test, 252 assertion**.

Regresi penuh: **1.055 test lulus, 5.672 assertion, 0 failure, 0 error** (450,54 detik). Sintaks OpenAPI juga diverifikasi melalui `Symfony\Component\Yaml\Yaml::parseFile()` dan valid sebagai OpenAPI 3.0.3. Eksekusi penuh memerlukan akses di luar sandbox karena subprocess PHPUnit tidak dapat membuka `vendor/autoload.php` di dalam sandbox.
