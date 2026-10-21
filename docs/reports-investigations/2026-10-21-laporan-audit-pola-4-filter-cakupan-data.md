# Audit Pola 4: filter dan cakupan data

> Tindak lanjut terbaru: P4-06 (filter unit Rekap Latar Belakang) telah diperbaiki dengan penolakan HTTP 403 dan dropdown berbasis daftar unit yang diizinkan, atas persetujuan pengguna. Lihat [laporan perbaikan label dan validasi unit](2026-10-21-perbaikan-label-pola-2-dan-validasi-unit-rekap.md). Uraian temuan awal di bawah tetap menjadi riwayat; status API kalender dan menu mengikuti laporan lanjutan masing-masing.

## 1. Metadata

> Status lanjutan 21 Oktober 2026: pengguna juga mengonfirmasi keluhan Rekap Honor Per Unit yang hanya menampilkan SMA sudah selesai. Item ditutup tanpa perubahan kode atau pengujian runtime baru; kebutuhan reproduksi yang disebut dalam audit awal di bawah tidak lagi menjadi tindak lanjut aktif.

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Pemicu: permintaan audit Pola 4 dalam [Catatan Target Sistem WS1](https://docs.google.com/document/d/1BaRnWkrlA57ri0Pbw1PbY-CrcV6mZ9y6qsFR0EfoDro/edit), bagian Rekap Isu; sumber diperbarui 20 Oktober 2026.
- Acuan: HEAD `178004c5`, branch `dev`, setelah `06f686de`; working tree awal bersih.
- Status audit awal: audit statis selesai; temuan implementasi dan keputusan bisnis dipisahkan; tidak mengubah aplikasi, test, data produksi, atau Google Docs. Keputusan lanjutan dan implementasi menu dicatat di bawah serta dalam laporan terpisah.
- Pedoman: [AGENTS.md](../../AGENTS.md), [audit Pola 2](2026-10-20-laporan-audit-pola-2-label-definisi-angka.md), [audit Pola 3](2026-10-20-laporan-audit-pola-3-istilah-visual.md), [perbaikan istilah](2026-10-20-perbaikan-pola-3-istilah.md), dan [perbaikan warna/ikon](2026-10-20-perbaikan-pola-3-warna-ikon.md).

## 2. Ringkasan eksekutif

Masih ditemukan cabang kode yang membuat parameter filter menggantikan pembatasan akses: filter kelas melewati ACL project dan filter unit; parameter unit_name melewati pembatasan organisasi jadwal kelas. Daftar kelas/unit API juga belum mengikuti cakupan akun. Ini bukti ketidakkonsistenan pada sumber kode, bukan reproduksi kebocoran data produksi. Aturan event lintas unit perlu ditetapkan agar perbaikan tidak menghilangkan kegiatan yang memang diikuti murid unit tersebut.

Keluhan ekspor rekap project yang selalu memakai data default tidak lagi terbukti pada jalur terbaru: form mengirim parameter ke kedua format, controller membangun satu dataset untuk web/PDF/Excel, dan test terkait lulus. Keluhan Rekap Per Unit hanya SMA belum direproduksi; tidak ditemukan pembatas SMA pada query agregasi. Perbedaan antarperangkat belum dapat dijelaskan hanya dari kode backend, karena Kalender Akademik membuka aplikasi eksternal yang sumber frontend-nya tidak tersedia di repository ini.

## 3. Entitas dan peta kanal

| Kebutuhan sumber | Hulu → tengah → hilir yang diperiksa |
|---|---|
| Kalender PIC/unit/ED, kelas dan kolaborasi | Navigasi Kalender Akademik → redirect token → API daftar kelas/unit, project occurrences dan jadwal kelas → frontend eksternal. Jangan disamakan dengan editor Kalender Pendidikan lokal. |
| Export mengikuti filter | Form Cetak Rekap Project → CetakProgramKerjaController → preview, Dompdf, RekapProgramKerjaExport/Blade Excel. |
| Rekap Per Unit hanya SMA | Konteks catatan C5 nomor 39 adalah honor → RekapHonorPerUnit → subquery pengajuan_honors, filter tahun, unit, sumber dan approval. |
| Relevansi PIC/Finance | DashboardPenjadwalan/Shield, navigasi panel, halaman Kalender Pendidikan, endpoint cetak latar belakang. |

Tidak ada ID record, transaksi, unit produksi, activity_log, maupun akun Bu Emi yang diakses. Wawanhati Personal/CCD dan SMA kelas XI tanggal 23–27 November 2026 adalah kasus historis dalam dokumen, bukan fixture yang berhasil direproduksi di sesi ini.

## 4. Kronologi dan audit trail

1. Membaca AGENTS.md serta laporan audit/perbaikan Pola 2–3 dan filter Planning.
2. Memastikan HEAD `178004c5` memuat tindak lanjut warna/ikon setelah `06f686de`; bagian selesai tidak dibuka ulang.
3. Membaca Google Docs melalui konektor Drive, termasuk empat kelompok Pola 4 dan konteks Rekap Per Unit pada C5.
4. Menelusuri request, ACL, cache, role, redirect kalender, dataset cetak dan test terkait.
5. Menjalankan tiga file test yang sudah tersedia: 23 test, 189 assertion lulus.

Tidak tersedia kronologi mutasi produksi bertimestamp atau identitas pelaku. Audit ini tidak mengatribusikan keluhan kepada kesalahan pengguna atau cache perangkat tertentu.

## 5. Temuan dan analisis akar masalah

### P4-01 — Filter kelas melewati cakupan akses dan filter unit (prioritas tinggi)

[PenjadwalanProjectApiController](../../app/Http/Controllers/Api/PenjadwalanProjectApiController.php), `buildBaseQuery()`, menetapkan `bypassAccessControl = isPendidikan && hasKelasFilter`. Pada cabang tersebut, `QueryUtils::applyAccessControl()` dan filter `id_unit` sama-sama tidak dieksekusi. Maka user organisasi pendidikan dengan parameter `kelas` dapat memperoleh himpunan berbeda dari user ED untuk pilihan unit/kelas yang tampak sama. Pemilihan kelas juga tidak divalidasi terhadap organisasi yang boleh diakses akun.

Sebaliknya, saat bypass tidak berlaku, [QueryUtils](../../app/Utils/Database/QueryUtils.php) dengan `withColaboration: true` menambahkan OR untuk approval undangan pada level project. Tanpa filter peserta event, seluruh child project yang memenuhi kondisi lain dapat ikut masuk meskipun peserta child tersebut bukan unit penerima undangan. Ini menjelaskan jalur potensial keluhan project ditag lalu semua event ikut tampil. Tidak membuktikan semua event kolaborasi salah.

**Tindak lanjut:** ACL wajib selalu berlaku; filter harus mempersempit himpunan yang diizinkan. Tetapkan dahulu apakah kalender unit mencakup event milik unit, event yang diikuti murid unit, atau gabungan keduanya, termasuk kegiatan nonmurid dan undangan resmi. Jangan sekadar menghapus bypass tanpa mempertahankan kebutuhan lintas unit yang sah.

### P4-02 — Opsi dan data jadwal kelas memakai batas akun berbeda (prioritas tinggi)

**Status lanjutan, 21 Oktober 2026:** pengguna mengonfirmasi item ini sudah selesai. Ditutup dari backlog tanpa perubahan kode atau pengujian runtime baru; uraian berikut merupakan temuan audit awal, bukan pekerjaan yang perlu dilanjutkan otomatis.

[PenjadwalanGlobalApiController](../../app/Http/Controllers/Api/PenjadwalanGlobalApiController.php), `getKelas()`, hanya memfilter organisasi jika parameter `id_organization` dikirim; tanpa parameter mengembalikan seluruh kelas. `getUnits()` juga tidak menerapkan scope akun. Karena itu opsi lintas unit pada PIC masih dimungkinkan oleh API, terlepas dari apakah frontend menyembunyikannya.

[PenjadwalanKelasApiController](../../app/Http/Controllers/Api/PenjadwalanKelasApiController.php), `getPenjadwalanKelas()`, menggunakan `if unit_name ... elseif pembatasan akun`. Menambahkan `unit_name` membuat cabang pembatasan organisasi tidak dijalankan. Parameter unit seharusnya menjadi irisan dengan akses akun. Endpoint berada dalam auth:sanctum, tetapi autentikasi tidak otomatis memberi otorisasi lintas unit.

**Bukti schema pendukung:** migration pembuatan `kelas` dan FK Februari 2026 menetapkan `id_organization`; migration `2026_02_11_072902` dan `2026_02_11_073009` menetapkan `id_jenjang` beserta FK. Sasaran peserta memakai `id_jenjang` dan `id_tgl_event` sesuai migration November 2025/Februari 2026, bukan FK yang ditebak dari nama relasi. Tidak ada query atau schema yang diubah dalam audit.

### P4-03 — Konteks kalender/token/cache belum memiliki kontrak yang sama (risiko terkonfirmasi secara statis)

[UtilityController](../../app/Http/Controllers/Web/UtilityController.php), `goToPenjadwalan()`, mengirim token ke `app.penjadwalanroute`; URL default terdapat di [config app](../../config/app.php). Role aktif, simulasi organisasi dan tahun pelajaran panel tidak dikirim sebagai kontrak eksplisit. API login/current-user mengembalikan `getRoleNames()->first()`, bukan representasi mode gabungan atau role aktif. Request bearer dari aplikasi eksternal belum terbukti membawa sesi panel.

Cache daftar project pada `getProject()`/`getProjectByUnit()` memuat versi data, user ID dan request, tetapi tidak role aktif, simulasi organisasi atau tahun pelajaran efektif. Query memakai ACL berbasis sesi dan global scope tahun; konteks implisit yang berubah dengan request sama berpotensi memakai hasil cache lama. [TahunPelajaranSwitcher](../../app/Livewire/Topbar/TahunPelajaranSwitcher.php) mengganti sesi dan redirect, tanpa invalidasi cache project pada handler tersebut. Ini risiko desain, belum bukti penyebab kasus tablet/laptop.

**Tindak lanjut:** sepakati apakah kalender eksternal mengikuti konteks panel atau memiliki pilihan konteks sendiri; kemudian samakan identitas konteks untuk request, otorisasi dan cache. Reproduksi perangkat harus merekam user, role, unit, kelas, tahun, rentang, toggle, parameter HTTP dan versi deployment. Jangan memutuskan penyebabnya cache browser tanpa bukti.

### P4-04 — Filter rentang mengambil tanggal mulai saja (temuan tambahan)

**Keputusan lanjutan 21 Oktober 2026:** pengguna menetapkan event yang masih berlangsung harus tetap tampil pada rentang kalender yang dibuka. Implementasi dan hasil verifikasi dicatat dalam [laporan P4-04](2026-10-21-perbaikan-pola-4-rentang-kalender.md); uraian berikut merupakan kondisi audit awal.

`buildBaseQuery()` pada API project memakai `whereBetween(tanggal_mulai, ...)`. Event yang dimulai sebelum rentang dan masih berlangsung di dalamnya tidak terambil. Bila kontrak kalender adalah semua event yang beririsan dengan rentang, logika ini tidak memenuhi kontrak tersebut. Pastikan frontend benar-benar mengirim batas viewport sebelum menyatakan ini penyebab event hilang. Untuk event berbentuk sesi terpisah, tiap occurrence tetap dinilai tersendiri.

### P4-05 — Matriks menu PIC/Finance belum diterapkan eksplisit

[DashboardPenjadwalan](../../app/Filament/Pages/Penjadwalan/DashboardPenjadwalan.php) memakai HasPageShield, tetapi tidak memiliki penolakan PIC eksplisit; opsi organisasi justru memasukkan PIC/PIC_EVENT ke daftar pemilih semua unit. Akses aktual tetap bergantung permission Shield yang tidak diperiksa pada database produksi.

[AdminPanelProvider](../../app/Providers/Filament/AdminPanelProvider.php) menyediakan navigasi Kalender Akademik tanpa pembatasan role dan Cetak Rekap Latar Belakang hanya mengecualikan PIC, sehingga Finance masih memenuhi kondisi tampil. [Kalender Pendidikan](../../app/Filament/Pages/Penjadwalan/KalenderAkademik.php) juga belum menetapkan allowlist role eksplisit. Jangan menyamakan kebutuhan menyederhanakan menu dengan mencabut hak akses endpoint; keputusan keduanya perlu dicatat terpisah, termasuk mode gabungan dan PIC_EVENT.

### P4-06 — Filter unit tidak sah diganti diam-diam pada rekap latar belakang

`cetakRekapLatarBelakang()` pada [controller rekap](../../app/Http/Controllers/Cetak/CetakProgramKerjaController.php) mengganti organisasi yang tidak ada di pilihan dengan organisasi pertama atau all. ACL query tetap dipanggil; ini bukan bukti otomatis akses lintas unit. Namun hasil dapat berbeda dari filter yang diminta tanpa penolakan eksplisit, bertentangan dengan kebijakan zero-fallback. Berlaku pada jalur preview/PDF/Excel yang memakai resolusi filter tersebut. Usulkan penolakan parameter tidak valid sesuai kontrak, tanpa menambah fallback baru.

### Belum terbukti masih bermasalah / sudah tersedia

- **Ekspor Cetak Rekap Project:** `getExportUrl()` menyalin FormData, menambahkan cetak; controller memberi viewData yang sama ke web/PDF/Excel. Test paritas dan akses organisasi lulus. Tidak perlu mengimplementasikan ulang sinkronisasi fase/filter hasil Pola 1. Ini tidak membuktikan setiap tombol ekspor pada seluruh aplikasi sudah benar.
- **Rekap Honor Per Unit hanya SMA:** subquery mengelompokkan bulan/tahun/unit, tanpa pembatas SMA atau limit satu unit; tabel tidak dipaginasi. Test agregasi/filter yang tersedia lulus, tetapi tidak mereproduksi kasus C5 pada tabel aktif dengan fixture SMA+SMP dan semua kombinasi tahun/status. Periksa juga irisan global scope tahun PengajuanHonor dan filter tahun tabel sebelum mengubah query. Diperlukan data kasus/filter untuk RCA definitif.
- **PIC hanya melihat pembelajaran efektif:** jalur project mempunyai ACL PIC berbasis aktor, sedangkan jadwal kelas menghimpun organisasi pengguna dan project PIC. Perbedaan himpunan ini terbukti; kosongnya data project akun historis belum terbukti. Jangan otomatis memperluas PIC ke semua project unit tanpa keputusan.

## 6. Keputusan bisnis sebelum implementasi

1. **Cakupan kalender:** usulan kalender unit menampilkan event milik unit dan event lintas unit yang relevan pada peserta event, bukan semua child project undangan. Bagaimana memperlakukan undangan resmi nonmurid/tanpa jenjang? Untuk PIC, apakah semua kalender unit boleh dibaca atau hanya project/event tanggung jawabnya?
2. **Arti kombinasi filter:** usulan unit menunjuk unit peserta pada kalender murid, kelas mempersempit peserta, dan ACL tetap wajib. Jika unit dimaksudkan sebagai pemilik project, perlu filter pemilik tersendiri agar project CCD dengan peserta SMA tetap dapat ditemukan. Tetapkan pula rentang tanggal sebagai irisan atau tanggal mulai saja.
3. **Konteks aplikasi eksternal:** mengikuti role/unit/tahun panel atau memilih konteks sendiri? Keduanya harus memiliki validasi server dan cache yang mencerminkan konteks efektif.
4. **Menu dan hak akses:** konfirmasi dashboard penjadwalan dihilangkan untuk PIC saja atau juga PIC_EVENT; Finance cukup proposal, event beranggaran, LPJ berarti menu disembunyikan atau endpoint juga ditolak? Untuk user multi-role, usulan pembatasan mengikuti role aktif; mode gabungan tetap menghormati hak role lain. Kalender Pendidikan dan Kalender Akademik eksternal harus diputuskan sebagai dua menu berbeda.

Tidak ada keputusan baru di atas yang diterapkan. Perbaikan ACL/filter yang disepakati nantinya harus mencakup request langsung, role berubah, simulasi unit, parameter lintas unit, cache hit/miss, filter gabungan serta kasus pengguna berhak. Cakupan kalender peserta lintas unit harus dibuktikan dengan fixture positif dan negatif, bukan hanya jumlah record.

### Keputusan lanjutan pengguna (menggantikan usulan audit awal)

- Kalender unit yang dimaksud adalah API ke sistem penjadwalan eksternal, bukan editor Kalender Pendidikan. Cakupan awal mengikuti QueryUtils: unit melihat event unit sendiri dan PIC melihat event yang menjadi tanggung jawabnya. Saat filter jenjang aktif, data mengikuti filter aktif. Tidak mengadopsi usulan gabungan peserta lintas unit secara otomatis.
- Pengguna menyatakan nomor 2 sudah jelas. Setiap perubahan terkait kalender tetap harus dikonfirmasikan terlebih dahulu; belum ada izin mengubah API/filter dalam tindak lanjut menu ini. Aturan tanggal mulai versus overlap tidak boleh dianggap sudah disetujui untuk diubah.
- Nomor 3, konteks token/cache, ditunda. Ini temuan teknis dari audit, bukan permintaan eksplisit dokumen. Penyebab keluhan antarperangkat belum terbukti; jangan memperlakukannya sebagai kebutuhan bisnis yang harus diputuskan sekarang.
- Pembatasan PIC/Finance hanya menyembunyikan menu; hak akses URL langsung tidak dicabut. Kondisi PIC_EVENT dipertahankan. Usulan dashboard Finance baru belum menjadi spesifikasi implementasi.
- Pengguna secara eksplisit menyetujui menyembunyikan menu Kalender Pendidikan untuk role Finance; ini izin terbatas navigasi, bukan perubahan API kalender.
- Tindak lanjut navigasi dicatat pada [laporan perbaikan menu Pola 4](2026-10-21-perbaikan-pola-4-menu-pic-finance.md). Temuan API/filter lainnya belum ditandai selesai.

### Klarifikasi final dan izin API kalender

Pengguna kemudian menegaskan bahwa filter jenjang boleh menampilkan event lintas unit berdasarkan peserta, sedangkan PIC tetap hanya melihat event penugasannya. Dengan demikian bypass batas pemilik unit saat jenjang aktif bukan otomatis bug; usulan audit awal untuk selalu mengiris dengan ACL unit digantikan keputusan ini. Pengguna mengizinkan implementasi setelah membaca kode terbaru. Tindak lanjut daftar event dicatat pada [laporan API kalender PIC](2026-10-21-perbaikan-pola-4-api-kalender-pic.md). Nomor 3 token/cache konteks tetap ditunda; perubahan rentang tanggal, opsi kelas dan endpoint lain tidak otomatis ikut disetujui.

## 7. Pemisahan Pola 2–3

- **Pola 2:** label Planning/Preparation/Reporting, Serapan Pencairan versus Serapan LPJ, keyword sumber dana, definisi sisa/rasio masih mengikuti keputusan terdahulu. Filter opsional proposal tab Planning dan penjelasan Design snapshot/Planning terkini sudah diterapkan; tidak diulang. Panduan Persekolahan tetap ditunda.
- **Pola 3:** lima istilah/Executive Director selesai pada `06f686de`; warning penambahan pagu dan information-circle keterisian selesai pada `178004c5`. Tidak meminta keputusan warna/ikon lagi. Keluhan tanggal merah historis tetap bukan bukti kesalahan filter Pola 4.
- **Pola 4:** membahas record mana yang boleh/harus masuk, komposisi filter, konteks akun dan propagasi parameter. Tidak mengubah formula finansial atau aturan approval.

## 8. Verifikasi dan batas kesimpulan

Perintah yang dijalankan:

`php artisan test tests/Feature/Api/PenjadwalanProjectApiStatusWarnaTest.php tests/Feature/Cetak/CetakProgramKerjaTest.php tests/Unit/Honor/RekapHonorPerUnitTest.php --compact`

Hasil: **23 passed, 189 assertions**, exit code 0, durasi 29,58 detik. Test cetak mengeksekusi keluaran PDF/Excel dan paritas filter; test API terutama memeriksa status warna, bukan seluruh kontrak ACL yang menjadi temuan audit. Test honor belum merupakan reproduksi keluhan produksi. Tidak ada penambahan test atau perubahan assert.

Tidak menjalankan full suite karena perubahan hanya dokumentasi. Tidak mengklaim seluruh aplikasi, frontend eksternal, kompatibilitas MySQL, cache lintas sesi, perangkat pengguna atau PDF historis telah diverifikasi. Pemeriksaan dokumen mencakup tautan lokal, review isi dan git diff --check; sumber Google Docs berhasil dibaca. Implementasi ditunda sampai keputusan bisnis yang belum ditetapkan dikonfirmasi.
