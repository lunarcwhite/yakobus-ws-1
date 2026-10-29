# Perbaikan P4-04: event yang beririsan dengan rentang kalender

## 1. Metadata

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Pemicu: pembahasan [P4-04 pada audit filter](2026-10-21-laporan-audit-pola-4-filter-cakupan-data.md).
- Keputusan pengguna: event 28 Oktober–3 November harus tetap tampil ketika kalender November dibuka.
- Status: selesai; targeted test dan full suite final lulus.
- Lingkup: daftar event API kalender eksternal, bukan editor Kalender Pendidikan atau perubahan tanggal event.

## 2. Ringkasan

Filter sebelumnya hanya mengambil occurrence yang tanggal mulainya masuk rentang. Kini occurrence diambil jika rentang tanggalnya beririsan dengan rentang request, termasuk batas awal/akhir. Event 28 Oktober–3 November tetap dikirim untuk request 1–30 November dengan tanggal aslinya; tanggal tidak dipotong atau diubah.

P4-04 semula merupakan temuan teknis tambahan audit, bukan permintaan eksplisit pada dokumen Google Docs atau penyebab keluhan historis yang sudah terbukti. Perubahan ini dilakukan setelah pengguna menetapkan perilaku yang diinginkan.

## 3. Entitas dan schema

- Tabel: `tanggal_frekuensi_pelaksanaan_projects` melalui model `TanggalFrekuensiPelaksanaanProject`.
- Kolom fisik `tanggal_mulai` dan `tanggal_selesai` bertipe date nullable dibuktikan pada migration `2026_02_25_131209_create_tanggal_frekuensi_pelaksanaan_projects_table.php`; FK induk ditambahkan pada `2026_02_25_131502`. Migration lanjutan yang menyentuh tabel ditelusuri; tidak ada rename/drop kedua kolom tanggal pada riwayat tersebut.
- Tidak menambahkan kolom, constraint, query relasi baru, atau migration. Tidak mengklaim kondisi schema produksi telah diperiksa.

## 4. Kronologi dan audit trail

1. Pengguna menutup P4-02 dan keluhan Rekap Honor Per Unit.
2. Dokumen sumber dibaca ulang: aturan lintas bulan belum eksplisit; contoh 28 Oktober–3 November berasal dari ilustrasi pembahasan, bukan transaksi produksi.
3. Pengguna menetapkan event yang masih berlangsung harus tetap tampil.
4. Baseline API kalender dan role switcher lulus 27 test, 225 assertion.
5. Filter bersama kedua daftar diperbaiki dan test HTTP/cache ditambahkan.

Tidak ada akses activity log/database produksi, mutasi jadwal, atau perubahan Google Docs. Tidak ada atribusi penyebab keluhan historis kepada akun tertentu.

## 5. Akar masalah dan aturan baru

[Controller kalender](../../app/Http/Controllers/Api/PenjadwalanProjectApiController.php), `buildBaseQuery()`, sebelumnya menggunakan `whereBetween(tanggal_mulai, ...)`. Akibatnya occurrence yang mulai sebelum request tetapi selesai di dalamnya dikeluarkan.

Aturan baru:

- Jika `start_date` dikirim: `tanggal_selesai >= start_date`.
- Jika `end_date` dikirim: `tanggal_mulai <= end_date`.
- Jika keduanya dikirim, kedua kondisi wajib terpenuhi. Batas tanggal inklusif.
- Jika tidak ada batas tanggal, perilaku daftar yang ada dipertahankan.
- Evaluasi pada setiap occurrence, bukan rentang induk yang dapat menaungi sesi-sesi terpisah.
- Tidak menambahkan tanggal pengganti untuk data null; ketika suatu batas memerlukan tanggal yang tidak tersedia, SQL tidak menganggapnya sebagai irisan yang terbukti.
- Pada batas awal saja, occurrence tetap wajib memiliki tanggal mulai agar tidak memperkenalkan pemetaan `Carbon::parse(null)` menjadi hari ini. Kasus tanggal mulai kosong disertakan pada test; tidak menebak tanggal pengganti.

## 6. Implementasi dan kanal hilir

- `GET /api/project-activities` dan `GET /api/units/{unit_name}/projects` memakai filter bersama tersebut.
- Namespace cache dua daftar menjadi `pic_scope_v3_overlap`, sehingga payload `pic_scope_v2` tidak dipakai setelah perubahan. Kontrak token/konteks role-unit-tahun P4-03 yang ditunda tidak dirombak.
- ACL unit/PIC, filter peserta, status warna, dan aktif/nonaktif dipertahankan. Filter tanggal mempersempit hasil scope yang sudah berlaku.
- Payload JSON tetap menggunakan `tanggalMulai`/`tanggalSelesai` asli. Konsumen eksternal menerima occurrence lintas bulan yang sebelumnya hilang dari hasil request.
- Tidak ada kanal PDF/Excel dari kedua endpoint JSON ini pada repository. Endpoint detail/edit, controller cetak, dan frontend kalender eksternal tidak diubah; tidak mengklaim tampilan deployment eksternal sudah diuji melalui browser.

## 7. Verifikasi

- Test HTTP pada [test kalender](../../tests/Feature/Api/PenjadwalanProjectApiStatusWarnaTest.php) mencakup kedua endpoint dengan batas lengkap, batas awal saja, dan batas akhir saja; event melintasi kedua sisi bulan, menaungi seluruh rentang, berada di dalam, menyentuh batas, dan satu hari. Event di luar rentang serta event unit lain tidak lolos. Dua sesi di luar November tidak dimasukkan hanya karena rentang induknya menaungi November.
- Test memeriksa tanggal payload asli, mengisi cache versi lama dengan daftar kosong, lalu memeriksa request baru dan cache hit yang sama. Eksekusi aplikasi dilakukan setelah memulihkan state mass assignment semula.
- Targeted final: `php artisan test tests/Feature/Api/PenjadwalanProjectApiStatusWarnaTest.php tests/Unit/Sso/RoleSwitcherContextTest.php --compact` lulus **33 test, 261 assertion**, exit code 0, durasi 28,17 detik. Log: `storage/framework/testing/pola4-overlap-targeted-final.log`.
- Full suite final: `php artisan test --parallel --processes=4 --compact` lulus **1.137 test, 6.143 assertion, 0 failure/error**, exit code 0, durasi 298,50 detik. Log: `storage/framework/testing/pola4-overlap-full-suite-final.log`. Empat proses merupakan paralelisasi test, bukan delegasi agent. Run sebelumnya dihentikan untuk menambahkan guard tanggal mulai null; hanya run final dipakai sebagai bukti regresi akhir.
- Run targeted sandbox sempat gagal membaca `vendor/autoload.php`; targeted dan full suite final dijalankan di luar sandbox dengan izin. Tidak memasang dependency baru. Sintaks kedua file PHP, review diff, tautan lokal dokumentasi, dan `git diff --check` lulus.
- Batas: fixture SQLite dan schema repository; bukan reproduksi data produksi, kompatibilitas seluruh constraint MySQL, atau pengujian visual frontend eksternal.
