# Penyamaan seluruh rencana linimasa Agustus dengan Juli

- Tanggal: 30 Oktober 2026.
- Pemicu: pengguna menegaskan linimasa Agustus harus mengikuti Juli karena sumber yang dipilih adalah Juli, bukan blueprint Desain.
- Event: Forum Pertemuan Bulanan dengan Tim Kurikulum Semester 1; induk 382, program 35; sumber Juli 19328, tujuan Agustus 19329.
- Status: implementasi v2 dan dry-run lokal selesai, regresi penuh lulus; belum apply bisnis lokal maupun production.

## Keputusan yang berlaku

Seluruh susunan dan isi rencana Juli menjadi acuan Agustus. Tidak ada pengecualian tugas KSP, edit nama/output Agustus, evaluasi, atau penjadwalan operasional sepihak. Ini menggantikan keputusan teknis koreksi terbatas pada [implementasi v1](2026-10-30-implementasi-rekonsiliasi-linimasa-forum-agustus.md).

Seluruh 22 tugas Juli, termasuk baris fase Design yang ada pada frekuensi Juli, dipakai sebagai sumber. Nama, output, fase, PIC dan aktivitas kunci mengikuti Juli. Tanggal nullable mengikuti sumber; tanggal yang terisi digeser +28 hari sesuai selisih jadwal 13 Juli → 10 Agustus. Tidak mengambil baris dari master Desain. Prefix slug frekuensi 19328 dipetakan ke 19329 sesuai kontrak fitur salinan; link induk tetap menunjuk event induk yang sama.

Status selesai, aktual dan lampiran merupakan pekerjaan Agustus, sehingga tidak disalin dari Juli. Approval Kepala Unit yang sudah ada tetap berlaku tanpa submit/persetujuan ulang.

## Akar masalah dan perubahan rencana

[Audit snapshot production](2026-10-30-audit-snapshot-prod-linimasa-agustus-forum-kurikulum.md) menemukan 21 baris Agustus yang berasal dari penarikan blueprint lama. Approval 30 Oktober 08:23:37 mempertahankan linimasa itu. Koreksi v1 masih memilih sebagian perbedaan untuk dipertahankan dan mengecualikan KSP; pengguna menegaskan bahwa pilihan tersebut tidak sesuai maksud penarikan Juli.

[Command](../../app/Console/Commands/ReconcileForumAugustTimeline.php) kini memakai `repair_key=forum-382-august-19329-v2` dan memvalidasi kesamaan seluruh rencana setelah transaksi:

| Tindakan pada snapshot awal | Rincian |
|---|---|
| Perbarui 17 pasangan lama | 531→5128, 532→5129, 533→5130, 534→5131, 535→5132, 536→5133, 537→5134, 538→5135, 539→5183, 540→5184, 541→5185, 542→5186, 543→5140, 554→5151, 555→5177, 556→5178, 560→5182 |
| Tambah 5 tugas Juli | 548 KSP, 1444 kehadiran peserta, 1445 realisasi rundown, 2732 output kunci, 5091 submit LPJ |
| Arsipkan 4 tugas khusus Agustus | 5143 pertemuan semester gasal, 5179 validasi materi, 5180 validasi SDM, 5181 validasi kebutuhan |
| Hasil aktif | 21 − 4 + 5 = **22 baris**, sama dengan seluruh sumber Juli |

KSP mengikuti rencana Juli +28 hari, menjadi 10 Agustus–7 Desember. Tiga tugas pelaksanaan mengikuti sumber +28 hari, menjadi 11 Juli–3 Agustus; tidak diganti menjadi tanggal event secara sepihak. Nama/output “ASKA belum” dan evaluasi Agustus juga diganti mengikuti sumber Juli, sedangkan bukti/status/aktual baris pasangannya tetap mewakili Agustus.

## Perlindungan bukti dan audit

ID 17 pasangan lama dipertahankan. Empat baris khusus Agustus dikeluarkan dari tabel aktif supaya susunannya sama dengan Juli. Seluruh atribut baris tersebut, termasuk status, aktual dan path bukti pertemuan ID 5143, disimpan pada properti `archived_timeline` jurnal wajib dan snapshot privat sebelum koreksi.

Pengarsipan menghapus baris aktif memakai query database yang dibatasi ID dan frekuensi, secara sengaja tanpa memanggil hook `deleted` model yang akan menghapus file bukti secara permanen. Ini bukan penghapusan file: file tetap pada storage semula. Audit administratif eksplisit merekam perubahan tersebut dalam transaksi yang sama, selain observer global untuk update/create. Kegagalan jurnal membatalkan pembaruan, penambahan dan pengarsipan. Tidak ada pembuatan ulang Persiapan atau perubahan transaksi/LPJ.

Schema tabel, PK dan FK `id_tgl_frekuensi` diverifikasi melalui migration `2026_05_03_192946_create_linimasa_event_frekuensis_table.php`; tidak ditemukan FK masuk ke tabel linimasa pada pencarian migration. Tidak ada migration atau perubahan schema baru.

## Dua perintah yang digunakan

```powershell
php artisan event:reconcile-forum-august --dry-run
php artisan event:reconcile-forum-august --apply
```

Mode singkat membaca database konfigurasi aplikasi dan menyimpan rencana pada `storage/app/private/reconciliations/forum-19329-v2-<SHA256 nama database>.json`. Rencana v1 tetap tersimpan dan tidak dipakai oleh mode singkat v2. Rencana manual lama ditolak oleh pemeriksaan versi. Tidak perlu memasukkan hash atau ID akun; audit dicatat sebagai `console_system` tanpa mengatasnamakan pengguna aplikasi. Mode lanjutan dengan parameter manual tetap tersedia.

Guard tetap memeriksa event/program/PIC, jadwal, Approved, keaktifan, sumber Juli tepat 22 tugas, dan belum submitted Pelaksanaan/LPJ. Snapshot dan operasi harus cocok saat apply; tidak ada fallback ke blueprint atau pemilihan record pertama. Sesudah apply, seluruh kumpulan fields rencana Agustus wajib sama dengan transformasi Juli dan berjumlah 22, sementara sumber, induk, approval/stamp, objek rencana/Persiapan dan aktual/bukti baris pasangan harus tetap. Eksekusi ulang yang sama tidak menggandakan tugas atau jurnal.

Jika v1 sudah diterapkan, v2 hanya menerima snapshot yang persis sama dengan properti `after` jurnal v1. Empat tambahan v1 dipasangkan secara unik, diperbarui sesuai Juli, dan hanya KSP yang masih ditambahkan. Perubahan data setelah v1 atau komposisi lain ditolak untuk audit ulang; tidak ada penimpaan diam-diam.

## Hasil dry-run dan verifikasi

Dry-run v2 pada `db_prod_30_okt` berhasil dengan 26 operasi (17 update, 5 create, 4 archive), SHA256 `bb49755706d324a39028bfeaa6b2b7021c986f43bc2fc1bb941d58656a931ebf`. Tidak ada penulisan data bisnis. File snapshot privat tidak dimasukkan Git.

- Baseline command sebelum perubahan: 9 test / 77 assertion lulus.
- Targeted command dan salinan antarfrekuensi: 26 test / 185 assertion lulus.
- Test membandingkan seluruh fields rencana sumber/tujuan, termasuk KSP, Design, nama/output, tanggal dan slug; memeriksa approval/stamp, sumber Juli, objek Persiapan, status/aktual/lampiran baris pasangan, file bukti arsip, rollback, idempotensi, hash, drift, operator, sumber tidak lengkap dan upgrade v1.
- Kanal web dan fase memakai relasi `linimasaProgramKerja` yang sama. `pdf.project-report` memakai 22 baris aktif setelah koreksi; template asli dan file PDF DomPDF diuji. Arsip tidak ikut denominator. Cetakan rundown tetap memakai Persiapan yang tidak berubah. Tidak ada exporter Excel/API khusus linimasa pada inventaris sebelumnya; query keluaran tidak diubah.
- Full suite `php artisan test --compact --parallel --processes=4`: **2.076 test / 13.372 assertion lulus**, 0 failure/error, durasi 342,69 detik. Log lokal `storage/framework/testing/forum-match-july-full.log`. Tautan laporan dan `git diff --check` lulus.
- Pengujian apply memakai SQLite terisolasi. Browser dan lampiran production sesudah apply belum diperiksa karena belum ada apply bisnis.
