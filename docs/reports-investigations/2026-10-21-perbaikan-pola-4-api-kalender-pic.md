# Perbaikan Pola 4: cakupan API kalender dan filter jenjang PIC

> Tindak lanjut: [perbaikan rentang kalender P4-04](2026-10-21-perbaikan-pola-4-rentang-kalender.md) menerapkan irisan tanggal setelah persetujuan pengguna dan menaikkan namespace cache menjadi `pic_scope_v3_overlap`. Penjelasan `pic_scope_v2` dan belum diubahnya rentang tanggal di bawah merekam kondisi pada commit implementasi PIC.

## 1. Metadata

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Pemicu: klarifikasi pengguna setelah [audit Pola 4](2026-10-21-laporan-audit-pola-4-filter-cakupan-data.md).
- Persetujuan: pengguna mengizinkan implementasi setelah meminta pembacaan kondisi kode terkini.
- Acuan: commit `0f6a782a`, branch `dev`; working tree awal bersih.
- Status: implementasi API daftar event selesai; baseline, targeted test dan full suite final lulus.

## 2. Ringkasan eksekutif dan keputusan final

Pengguna menegaskan bahwa filter jenjang memang boleh menampilkan event lintas unit berdasarkan peserta. Karena itu usulan awal selalu mengiris filter dengan ACL unit tidak diterapkan. Tanpa filter kelas/jenjang, daftar mengikuti QueryUtils yang berlaku, termasuk undangan yang memang diizinkan untuk unit. Dengan filter kelas/jenjang pada akun organisasi pendidikan, cakupan dapat melintasi pemilik project sesuai peserta event.

PIC tetap mengikuti penugasannya, baik tanpa maupun dengan filter jenjang. Filter jenjang hanya mempersempit penugasan PIC. Undangan project untuk unit PIC tidak otomatis menambah penugasan personal. Peran gabungan dan fokus peran memakai hasAnyRole/QueryUtils yang sudah berlaku; hak UNIT/KEPALA_UNIT dan peran dengan wewenang lebih luas tidak ditimpa oleh keberadaan role PIC dalam mode gabungan.

## 3. Entitas, schema, dan kanal terdampak

| Jalur | Cakupan |
|---|---|
| [Controller API project](../../app/Http/Controllers/Api/PenjadwalanProjectApiController.php), getProject/buildBaseQuery | GET /api/project-activities: daftar occurrence, peserta, status warna dan metadata event untuk sistem penjadwalan eksternal. |
| getProjectByUnit/buildBaseQuery | GET /api/units/{unit_name}/projects memakai logika yang sama, lalu tetap membatasi pemilik project berdasarkan nama unit pada URL. |
| [QueryUtils](../../app/Utils/Database/QueryUtils.php) | Tidak diubah secara global. PIC project mengikuti aktor dengan peran PIC Project; PIC_EVENT mengikuti employee penanggung jawab event. |
| [Test API](../../tests/Feature/Api/PenjadwalanProjectApiStatusWarnaTest.php) | Fixture positif dan negatif, request HTTP nyata, serta pembacaan cache berulang. |

Kolom penugasan dibuktikan melalui migration `2025_11_07_080240_create_aktors_table.php`, FK `2025_11_07_084022`, serta `2025_12_01_140704_add_user_id_to_employee_table.php`: aktor.id_program_kerja/id_employee/id_peran dan employee.user_id. Kategori organisasi memakai enum KategoriOrganization. Relasi organisasi user memakai pivot user_organization; organization() adalah alias belongsToMany, bukan satu record.

Filter peserta tetap memakai sasaran_peserta_program_kerja.id_jenjang/id_tgl_event dan kelas.id_jenjang sesuai migration November 2025/Februari 2026. Tidak menambahkan kolom, mengganti foreign key, atau mengubah relasi global. Fixture tambahan penugasan memakai migration asli employee, user_id, peran dan aktor. Fixture API lama tetap minimal SQLite; tidak mengklaim seluruh constraint MySQL diuji.

## 4. Kronologi dan audit trail

1. Membaca ulang AGENTS.md, controller daftar terbaru, QueryUtils, organisasi user, enum, migration penugasan/peserta dan test API yang tersedia.
2. Baseline API status warna + role switcher: 14 test, 173 assertion lulus.
3. Menemukan pembacaan kategori dari relasi organization yang berupa koleksi; menggantinya dengan defaultOrganization(), kontrak organisasi tunggal yang sudah tersedia pada User.
4. Membatasi pengecualian ACL lintas unit agar tidak berlaku pada scope personal PIC/PIC_EVENT, dan mematikan tambahan undangan pada pemanggilan QueryUtils khusus role PIC personal. PIC_EVENT mempertahankan akses kolaborasi yang sudah berlaku.
5. Menambah 13 skenario request API, menjalankan targeted gabungan dan full suite.

Tidak ada akses atau perubahan data/activity_log produksi. Tidak ada atribusi kejadian historis kepada akun tertentu, migration baru, job/notifikasi, atau perubahan Google Docs.

## 5. Analisis perubahan

### Pembatasan personal

Scope personal terdeteksi dari PIC/PIC_EVENT aktif tanpa role UNIT/KEPALA_UNIT, Purchasing atau wewenang lintas unit yang memang memperluas akses pada QueryUtils. Pada scope ini, bypass untuk jenjang tidak berlaku. Tambahan withColaboration dinonaktifkan untuk role PIC personal; PIC_EVENT mempertahankan undangan unit yang sebelumnya diizinkan oleh QueryUtils. Relasi aktor/employee tetap ditangani helper yang sama; tidak membuat definisi penugasan paralel.

PIC_EVENT tetap memakai definisi penugasan event dari QueryUtils; tidak ada perubahan menu atau peran tersimpan. Filter id_unit, bila dikirim pada jalur personal, tetap mempersempit pemilik project seperti sebelumnya. Maka event lintas unit yang ditugaskan pada PIC tetap muncul ketika jenjang cocok dan tidak ada filter pemilik yang mengecualikannya.

### Cakupan unit dengan jenjang

Kategori pendidikan kini dibaca melalui defaultOrganization() yang mengembalikan model tunggal, bukan properti kategori pada koleksi organization. Jalur jenjang lintas unit yang telah dikonfirmasi pengguna dapat dievaluasi secara benar. Pada jalur tersebut id_unit tidak membatasi pemilik project, sehingga event CCD dengan peserta SD dapat muncul untuk pilihan kelas SD. Child event peserta jenjang lain tetap dikeluarkan.

### Cache hasil lama

Namespace dua daftar dinaikkan menjadi pic_scope_v2 agar payload hasil implementasi lama tidak dipakai setelah perubahan otorisasi. Test mengisi key lama dengan payload yang tidak boleh terlihat, lalu memeriksa hasil baru dan cache hit yang sama. Ini invalidasi hasil implementasi lama, bukan pengerjaan nomor 3 yang ditunda: token, sesi role/unit/tahun antar aplikasi, TTL dan kontrak cache konteks tidak dirombak.

### Hulu ke hilir dan batas perubahan

Parameter kelas tetap dipetakan melalui jenjang peserta pada occurrence; payload JSON dan format status warna tetap. Kedua endpoint daftar diuji karena sama-sama mengonsumsi buildBaseQuery. Tidak ada PDF/Excel dari dua endpoint JSON ini di repository. Controller cetak, scorecard, jadwal kelas, API detail/mutasi event dan frontend eksternal tidak diubah. Tidak mengklaim endpoint detail/mutasi sudah diaudit atau diperbaiki hanya dari keberhasilan daftar.

Tidak mengubah rentang tanggal menjadi overlap, pilihan kelas/unit, Panduan Persekolahan, formula anggaran, atau warna/ikon. Masalah token/cache konteks tetap ditunda. Kondisi visual deployment sistem penjadwalan eksternal tidak direproduksi pada browser.

## 6. Verifikasi

- Baseline: `php artisan test tests/Feature/Api/PenjadwalanProjectApiStatusWarnaTest.php tests/Unit/Sso/RoleSwitcherContextTest.php --compact` → 14 test, 173 assertion lulus.
- Targeted final: `php artisan test tests/Feature/Api/PenjadwalanProjectApiStatusWarnaTest.php tests/Unit/Sso/RoleSwitcherContextTest.php tests/Feature/Navigation/Pola4MenuVisibilityTest.php --compact` → **39 test, 291 assertion lulus**, exit code 0.
- Tiga belas skenario tambahan: unit tanpa jenjang, unit dengan peserta lintas pemilik, endpoint unit bernama, PIC tanpa jenjang, PIC dengan jenjang dan id_unit, penugasan PIC lintas unit tanpa filter pemilik, larangan menembus irisan unit pada endpoint bernama, PIC bertugas pada endpoint unit bernama, PIC_EVENT, kolaborasi PIC_EVENT yang tetap berlaku, mode gabungan UNIT+PIC, fokus PIC dan fokus UNIT. Setiap skenario memeriksa nama record yang harus masuk/keluar, mengabaikan cache legacy, lalu memeriksa respons berulang.
- Test tambahan mengeksekusi aplikasi di luar state unguarded fixture. Setup lama kini menyimpan dan memulihkan state mass assignment semula pada tearDown, termasuk bila test gagal; tidak selalu memaksa reguard ke nilai yang tidak diketahui.
- Full suite final: `php artisan test --parallel --processes=4 --compact` → **1.119 test, 5.950 assertion lulus**, exit code 0, durasi 141,41 detik. Log: `storage/framework/testing/pola4-calendar/full-suite-final-v2.log`. Run dilakukan di luar sandbox melalui izin karena run full suite sebelumnya pada pekerjaan menu terhalang pembacaan file Excel/unduhan dalam sandbox. Run terdahulu sebelum penyesuaian terakhir PIC_EVENT juga lulus (1.117 test, 5.942 assertion), tetapi hanya run final setelah kode stabil yang menjadi bukti regresi akhir. Paralelisasi hanya proses test, bukan delegasi agent.
- Sintaks kedua file PHP dan git diff --check lulus. Tautan lokal laporan diperiksa sebelum commit. Tidak ada klaim kompatibilitas engine MySQL atau reproduksi produksi.
