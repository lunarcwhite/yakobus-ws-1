# Audit snapshot production: linimasa Agustus Forum Kurikulum

- Tanggal audit: 30 Oktober 2026.
- Pemicu: pengguna mengimpor backup production ke `db_prod_30_okt` dan mengarahkan konfigurasi aplikasi ke database tersebut untuk melanjutkan pemeriksaan laporan Bu Elvi.
- Status: approval dan perbedaan linimasa terkonfirmasi; rencana rekonsiliasi tersedia untuk ditinjau; belum ada koreksi data.
- Sumber bukti: database lokal hasil impor `db_prod_30_okt`, bukan koneksi langsung ke server production. Nama database aktif diperiksa pada bootstrap Laravel; audit dihentikan jika nama tidak sesuai.
- Lingkup: event induk 382, program kerja 35, Juli 19328 (13 Juli), Agustus 19329 (10 Agustus).
- Waktu di bawah mengikuti timestamp database/model yang ditampilkan, tanpa konversi zona waktu tambahan.

## Ringkasan eksekutif

Laporan bahwa Agustus sudah Approved benar pada snapshot production terbaru. Log 582895 mencatat perubahan Submitted menjadi Approved pada **30 Oktober 2026 08:23:37**, causer akun 17, nama akun `Head of Learning Improvement & Innovation`. Log ini membuktikan akun pelaku, bukan identitas manusia yang mengoperasikannya.

Approval tidak menyebabkan linimasa berubah: 21 record Agustus yang masih ada semuanya terakhir dibuat/diubah pada 26 Oktober, dan log linimasa terkait yang diperiksa berakhir 26 Oktober 15:18:47. Objek materi, kebutuhan dan rundown Persiapan justru dibuat saat approval 30 Oktober 08:23:36. Hasil ini konsisten dengan kode approval yang menyalurkan rencana ke Persiapan sambil mempertahankan linimasa frekuensi yang sudah ada. Data Agustus berasal dari jalur penarikan lama dan tidak pernah diperbaiki oleh perubahan fitur salinan berikutnya.

## Entitas dan kondisi terbaru

| Atribut | Juli 19328 | Agustus 19329 |
|---|---|---|
| Status perencanaan | Approved | Approved |
| Submitted perencanaan | null | 26 Oktober 2026 15:19:29 |
| Pelaksanaan submitted | 23 September 2026 14:53:54 | null |
| LPJ submitted | 26 Oktober 2026 08:42:54 | null |
| Planning / Preparation / Design | 4 / 11 / 1 | 4 / 14 / 1 |
| Implementation / Reporting | 4 / 2 | 1 / 1 |
| Total linimasa | 22 | 21 |
| Baris linimasa berisi path lampiran | 11 | 5 |

Lima baris Agustus berlampiran adalah **5134, 5135, 5140, 5143, 5151**. Isi/keberadaan berkas fisik belum diperiksa; audit membaca path lampiran, status dan aktual dalam database.

## Kronologi dan audit trail

- 26 Oktober 09:00: 24 log penciptaan linimasa Agustus.
- 26 Oktober 13:57: 24 log penciptaan lainnya, termasuk ID 5128–5151 yang menjadi dasar linimasa sekarang. Perubahan versi sebelum penarikan kedua harus dibaca dari log; penghapusan massal tidak selalu menghasilkan log per model.
- 26 Oktober 14:39–15:07: edit dan penghapusan tugas yang sudah dibahas dalam [investigasi awal](2026-10-27-investigasi-penarikan-juli-agustus-forum-kurikulum.md). Baris 5135 diubah eksplisit menjadi “Tugas Mandiri Terstruktur, ASKA belum”; baris evaluasi 5151 diubah tanggalnya secara eksplisit. Jangan menganggap perubahan tersebut aman untuk ditimpa.
- 26 Oktober 15:18: sepuluh tugas Preparation ditambahkan; total sekarang 21.
- 26 Oktober 15:19:29: log 544180, status perencanaan menjadi Submitted, akun 36.
- 30 Oktober 08:23:36: materi Persiapan ID 228 (`id_original=337`), kebutuhan Persiapan ID 165 (`id_original=200`), rundown Persiapan ID 213 (`id_original=286`) dibuat dari rencana Agustus yang sudah tersimpan.
- 30 Oktober 08:23:37: log 582895, status perencanaan menjadi Approved, akun 17.

Schema `activity_log` diperiksa secara read-only. Pencarian awal berdasarkan subject model linimasa dan referensi frekuensi 19329 di properties menemukan ID terkait; kemudian seluruh log subject ID tersebut dibaca kembali agar update yang tidak menyertakan parent ID pada properties tidak terlewat. Terdapat 76 log terkait, terakhir 26 Oktober 15:18:47. Tidak ditemukan mutasi linimasa pada approval dalam cakupan log tersebut. Path request/UI approval tidak terekam dalam bukti yang diperiksa.

## Akar masalah dan batas kesimpulan

1. Bukti tanggal dan isi penarikan lama tetap konsisten dengan blueprint induk, bukan versi Juli yang telah diedit. Ini temuan historis pada [laporan 27 Oktober](2026-10-27-investigasi-penarikan-juli-agustus-forum-kurikulum.md), bukan akibat approval 30 Oktober.
2. Perbaikan [RecurringEventPlanCopy](../../app/Services/RecurringEventPlanCopy.php) memperbaiki penarikan baru dengan ID frekuensi eksplisit; tidak mempunyai backfill Agustus. Pengguna sebelumnya meminta data Agustus dibiarkan.
3. Baik [approval halaman detail](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewTanggalFrekuensiPelaksanaanProject.php) maupun [approval daftar](../../app/Filament/Pages/Event/ApprovalPerencanaan.php) menggunakan `preserveExistingTimeline` jika linimasa sudah ada. [EventDataSyncHelper](../../app/Utils/Event/EventDataSyncHelper.php) menyalurkan objek rencana ke Persiapan tetapi tidak mengganti linimasa dengan Juli pada mode ini.
4. Mempertahankan linimasa melindungi perubahan pengguna, tetapi juga mempertahankan kesalahan lama yang belum direkonsiliasi. Approved bukan jaminan bahwa salinan sudah sesuai sumber yang dimaksud.
5. Ketidaksamaan antarbulan tidak otomatis berarti seluruh perbedaan salah: ada edit khusus Agustus, tugas tambahan dan bukti aktual. Rekonsiliasi perlu menjaga maksud perubahan tersebut.

## Diff konkret per tugas

Pencocokan memakai `id_aktivitas_kunci` untuk tugas yang memilikinya, atau nama kegiatan yang sama untuk tugas tanpa aktivitas kunci. Tidak ditemukan pasangan ambigu pada data ini. Design dikeluarkan dari perbandingan salinan rencana. Terdapat **16 pasangan**: 4 tanpa perbedaan pada fields yang dibandingkan, 12 berbeda tanggal/isi. Lima tugas sumber tidak mempunyai pasangan; empat tugas tujuan merupakan tambahan/variasi Agustus.

Tanggal pembanding di bawah memakai **rencana Juli +28 hari**, sesuai selisih jadwal 13 Juli ke 10 Agustus dan kontrak fitur salinan. Ini acuan diff yang dapat ditinjau, bukan pernyataan bahwa setiap tanggal hasil pergeseran layak diterapkan tanpa review.

### Dua belas pasangan yang berbeda

| ID Juli → Agustus | Tugas | Rencana Agustus saat ini | Acuan Juli +28 hari | Catatan tindakan |
|---|---|---|---|---|
| 533 → 5130 | Membuat daftar materi | 11 Juli–30 November | 11 Juli–6 Agustus | Kandidat koreksi akhir rencana; tidak memiliki path lampiran pada baris ini |
| 537 → 5134 | Timeline pemantauan PP | 29 Juni–7 Agustus | 11 Juli–10 Agustus | Pertahankan lampiran/status/aktual Agustus; review tanggal |
| 538 → 5135 | Timeline mutu asesmen | 29 Juni–7 Agustus | 11 Juli–28 Agustus | Nama/output sudah diedit “ASKA belum”; jangan timpa edit dan lampiran |
| 539 → 5183 | Timeline mutu KSP V2 | 10 Juli–3 Agustus | 11 Juli–7 Agustus | Kandidat koreksi tanggal; status masih 0 |
| 540 → 5184 | Kirim timeline penyelesaian PP | 10 Juli–3 Agustus | 11 Juli–31 Agustus | Kandidat koreksi tanggal; status masih 0 |
| 541 → 5185 | Kirim timeline mutu asesmen | 10 Juli–3 Agustus | 11 Juli–6 Agustus | Kandidat koreksi tanggal; status masih 0 |
| 542 → 5186 | Kirim timeline mutu KSP V2 | 10 Juli–3 Agustus | 11 Juli–6 Agustus | Kandidat koreksi tanggal; status masih 0 |
| 543 → 5140 | Kirim jadwal pertemuan | 11 Juli–30 November | 11 Juli–6 Agustus | Pertahankan lampiran/status/aktual; review akhir rencana |
| 554 → 5151 | Evaluasi pertemuan | 10–24 Agustus | 10–17 Agustus | Tanggal/output Agustus diedit manual; jangan otomatis kembalikan ke versi Juli |
| 555 → 5177 | Rincian daftar peserta | 10 Juli–3 Agustus | 11 Juli–6 Agustus | Kandidat koreksi tanggal; status masih 0 |
| 556 → 5178 | Validasi panitia | 10 Juli–3 Agustus | 11 Juli–3 Agustus | Perbedaan awal rencana; status masih 0 |
| 560 → 5182 | Validasi rundown | 10 Juli–3 Agustus | 11 Juli–3 Agustus | Perbedaan awal rencana; status masih 0 |

Empat pasangan Planning (531→5128, 532→5129, 534→5131, 535→5132) sesuai pada nama, output, fase, PIC dan tanggal geser yang dibandingkan. Status/aktual tidak disamakan dengan Juli karena harus mewakili pekerjaan Agustus.

### Lima tugas Juli tanpa pasangan di Agustus

| ID Juli | Tugas | Acuan rencana +28 hari | Catatan |
|---|---|---|---|
| 548 | Menyusun link pengumpulan KSP V2 substansi 2027/2028 | 10 Agustus–7 Desember | Tugas Juli telah diubah dari versi blueprint; perlu memastikan relevansi untuk Agustus |
| 1444 | Update kehadiran peserta | 11 Juli–3 Agustus | Hasil pergeseran mendahului event 10 Agustus; perlu review jadwal operasional |
| 1445 | Update realisasi rundown | 11 Juli–3 Agustus | Hasil pergeseran mendahului event; jangan menganggapnya tanggal aktual |
| 2732 | Update Output Kunci | 11 Juli–3 Agustus | Hasil pergeseran mendahului event; perlu review jadwal operasional |
| 5091 | Submit LPJ Event | 11–24 Agustus | Struktur tugas dapat diusulkan; jangan menyalin status selesai atau stamp LPJ Juli |

Daftar ini merupakan kandidat penambahan untuk ditinjau, bukan perintah otomatis menambahkan seluruhnya. Jika disetujui, tugas baru harus memakai status belum selesai, aktual kosong dan tanpa bukti Juli. Jangan melakukan deteksi sumber dengan fallback ke blueprint.

### Empat tugas khusus Agustus yang harus dipertahankan selama review

- 5143: Pertemuan bulanan tim kurikulum semester gasal, status selesai dan memiliki path lampiran Agustus.
- 5179: Validasi daftar materi event, status 0.
- 5180: Validasi daftar SDM non panitia, status 0.
- 5181: Validasi daftar kebutuhan, status 0.

Design ID 5133 juga masih ada dengan tanggal 24 Maret 2026. Bukan bagian dari salinan antarbulan; keputusan memperbaiki referensi Design perlu dipisahkan dari menyalin tugas operasional Juli. Tidak dihapus atau digeser pada audit ini.

## Rekomendasi rekonsiliasi

**Keputusan lanjutan pengguna:** persetujuan Kepala Unit yang sudah diberikan tetap berlaku, tanpa persetujuan ulang. Rekomendasi review/persetujuan ulang pada butir 3 di bawah merupakan usulan saat audit awal dan telah digantikan keputusan tersebut. Implementasi koreksi administratif, snapshot dan audit terpisah dijelaskan pada [laporan implementasi](2026-10-30-implementasi-rekonsiliasi-linimasa-forum-agustus.md); koreksi bisnis belum diterapkan.

1. Gunakan diff di atas sebagai daftar keputusan per baris. Hindari operasi “hapus seluruh linimasa lalu tarik ulang”. Pertahankan ID baris, lima path lampiran, status serta aktual Agustus yang sah, dan empat tugas khusus Agustus.
2. Koreksi fields rencana yang disetujui secara eksplisit. Jangan menimpa edit 5135/5151 hanya agar teks/tanggal sama dengan Juli. Penambahan lima kandidat tugas harus menilai relevansi dan jadwal; tiga tanggal hasil geser yang mendahului event perlu keputusan operasional.
3. Data ini sudah Approved. Perubahan substansial harus memiliki audit trail dan mekanisme review/persetujuan ulang yang disepakati; jangan diam-diam menganggap approval 30 Oktober berlaku untuk isi baru yang belum ditinjau. Aksi Reject yang ditemukan pada UI hanya tersedia untuk Submitted; jangan menjanjikan pembukaan Approved melalui aksi itu tanpa implementasi yang sah.
4. Sebelum penerapan, siapkan snapshot before/after dan pemeriksaan prasyarat terhadap record approved yang tepat agar perubahan baru sejak backup tidak tertimpa. Setelah penerapan lokal yang diotorisasi, periksa ulang objek Persiapan dan hasil cetak yang relevan. Tidak ada alasan untuk menyalin transaksi atau LPJ Juli.

## Verifikasi dan batasan

Audit menggunakan pembacaan Eloquent, introspeksi schema log dan pembandingan Collection dalam proses Laravel yang memeriksa nama database aktif. Tidak ada update/delete/insert bisnis, migration, seeder, action approval atau action salinan yang dijalankan. Tidak ada perubahan aplikasi/test sehingga suite aplikasi tidak dijalankan untuk laporan ini. Pemeriksaan dokumentasi meliputi tautan lokal dan `git diff --check`.

Audit ini membuktikan keadaan backup production yang diimpor, bukan perubahan production setelah waktu backup. File lampiran fisik belum divalidasi, PDF/Excel belum dirender ulang, dan belum ada script koreksi. Seluruh acuan koreksi di atas masih menunggu keputusan sebelum diterapkan.
