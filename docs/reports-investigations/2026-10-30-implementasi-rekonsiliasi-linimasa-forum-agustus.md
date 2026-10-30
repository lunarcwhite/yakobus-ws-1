# Rekonsiliasi terbatas linimasa Forum Kurikulum Agustus

**Arsip implementasi v1:** pengguna kemudian menegaskan seluruh rencana Agustus harus mengikuti Juli. Pengecualian KSP/edit Agustus dan jadwal operasional pada laporan ini telah digantikan [rekonsiliasi penuh v2](2026-10-30-rekonsiliasi-penuh-linimasa-forum-agustus.md). Gunakan implementasi dan petunjuk v2 untuk penerapan baru.

- Tanggal: 30 Oktober 2026.
- Pemicu: penarikan Agustus dari Juli tidak mencakup rencana per frekuensi; pengguna meminta koreksi tanpa pekerjaan pembersihan PIC.
- Event: Forum Pertemuan Bulanan dengan Tim Kurikulum Semester 1, induk 382, program 35, PIC employee 24; Juli 19328 → Agustus 19329.
- Status: command dibuat; dry-run snapshot lokal `db_prod_30_okt` berhasil. Belum menerapkan koreksi bisnis lokal maupun production.

## Keputusan bisnis dan akar masalah

Penarikan lama memakai blueprint event induk. Perbaikan fitur salinan baru tidak memperbaiki data historis Agustus secara otomatis. [Audit snapshot production](2026-10-30-audit-snapshot-prod-linimasa-agustus-forum-kurikulum.md) mengonfirmasi Agustus sudah Approved pada 30 Oktober 08:23:37; approval mempertahankan linimasa yang sudah ada.

Pengguna secara eksplisit menetapkan persetujuan Kepala Unit tetap berlaku dan tidak perlu persetujuan ulang. Command tidak menjalankan submit, reject, approve atau regenerasi Persiapan. Koreksi administratif dicatat melalui audit terpisah.

## Rencana koreksi

[Command Artisan](../../app/Console/Commands/ReconcileForumAugustTimeline.php) khusus kasus ini, bukan migration/seeder dan bukan backfill seluruh event:

| Tindakan | Sasaran |
|---|---|
| Koreksi dua tanggal rencana sesuai Juli +28 hari | ID Agustus 5130, 5134, 5140, 5177, 5178, 5182, 5183, 5184, 5185, 5186 |
| Tambah tiga tugas pelaksanaan | Update kehadiran peserta, Update realisasi rundown, Update Output Kunci; 10 Agustus 2026 |
| Tambah tugas pelaporan | Submit LPJ Event; 11–24 Agustus 2026 |
| Pertahankan edit khusus | 5135 “ASKA belum”, 5151 evaluasi, serta tugas khusus 5143/5179/5180/5181 |
| Pertahankan Desain | 5133; bukan bagian koreksi antarbulan |
| Tidak ditambahkan | Tugas KSP Juli 548 yang sudah diubah menjadi substansi tahun ajaran 2027/2028; relevansinya untuk Agustus belum terbukti |

Tiga tugas pelaksanaan memakai tanggal event sesuai penjadwalan tugas operasional, karena tanggal Juli +28 hari justru berakhir sebelum event Agustus. Ini aturan eksplisit untuk tiga tugas tersebut, bukan fallback ketika sumber hilang. Tugas baru belum selesai, tanpa aktual atau bukti Juli. Seluruh baris lama mempertahankan ID, nama, output, PIC, status, aktual, URL lampiran dan slug; hanya sepuluh pasangan tanggal yang dikoreksi.

## Pengaman dan audit

1. Wajib tepat satu mode `--dry-run` / `--apply`. Mode singkat menggunakan database aktif dan nama rencana khusus database tersebut. Mode lanjutan menerima nama database eksplisit dan nama file tanpa direktori. Tidak menimpa rencana yang sudah ada.
2. Dry-run mengunci pembacaan dan menyimpan snapshot serta 14 operasi ke disk lokal privat. Tidak menulis data bisnis atau jurnal penerapan.
3. Mode singkat menghitung hash file otomatis dan mencatat alasan kasus yang tetap serta `execution_context=console_system`, tanpa mengatasnamakan akun aplikasi (`causer` kosong secara sengaja). Akses terminal server merupakan batas akses mode ini. Mode lanjutan tetap memerlukan hash eksplisit, akun SUPER_ADMIN asli dan alasan. Keduanya memerlukan audit aktif dan koneksi audit sama dengan koneksi bisnis.
4. Memeriksa identitas event/program/PIC, jadwal kedua frekuensi, Approved, keaktifan, komposisi tepat 21 baris tujuan, pasangan isi tugas dan tanggal lama, serta belum submitted Pelaksanaan/LPJ.
5. Seluruh snapshot harus sama persis dengan dry-run. Operasi dihitung ulang dari aturan tetap, sehingga perubahan isi file meskipun hash dihitung ulang tetap ditolak.
6. Update/create Eloquent berjalan dalam satu transaksi. Snapshot sesudahnya memastikan induk, approval/stamp, sumber Juli dan objek rencana/Persiapan tetap; hanya tanggal yang diizinkan dan empat tambahan boleh berubah.
7. Jurnal wajib `log_name=data_reconciliation`, `event=reconciled`, subject frekuensi 19329, berisi konteks eksekusi/operator, alasan, hash, before/after dan operasi. Kegagalan jurnal membatalkan semua koreksi.
8. Eksekusi ulang rencana yang sama setelah sukses tidak menambah baris/jurnal. Perubahan data setelah penerapan ditolak dan memerlukan audit ulang. Tidak ada fitur undo otomatis yang berisiko menimpa pekerjaan baru.

Snapshot privat berisi data bisnis; jangan dipublikasikan atau dimasukkan Git. Global observer tetap berlaku; command tidak menambahkan trait logging pada model. Audit administratif tidak mengubah identitas pemberi approval lama.

## Dry-run dan penerapan

```powershell
php artisan event:reconcile-forum-august --dry-run
php artisan event:reconcile-forum-august --apply
```

Per 30 Oktober, dua perintah singkat di atas telah diimplementasikan setelah pengguna meminta pengoperasian lebih sederhana. Perintah pertama membaca konfigurasi database aplikasi, menampilkan nama database dan rencana, lalu menyimpan `storage/app/private/reconciliations/forum-19329-<SHA256 nama database>.json`. Perintah kedua memuat rencana database yang sama, menghitung hash untuk audit, memvalidasi ulang snapshot dan seluruh operasi sebelum menerapkan. Tidak ada pemilihan akun admin pertama, ID pengguna dummy, input hash manual atau prompt tambahan. Perintah apply tanpa rencana dihentikan; perubahan isi operasi atau data sejak dry-run tetap ditolak. File rencana yang sudah ada tidak ditimpa; penerapan ulang yang sama tetap idempoten.

Dry-run singkat lokal pada `db_prod_30_okt` berhasil menghasilkan 10 koreksi tanggal dan 4 penambahan, SHA256 `ca975ff88a284d5981b7e4679efd38e9f4ed56fb03c9338419c7c437852e5bfd`. Belum apply data bisnis lokal maupun production. Di server production jalankan dua perintah singkat pada konfigurasi production; jangan memindahkan file rencana lokal.

Mode lanjutan lama tetap tersedia dengan lima opsi `--database`, `--plan`, `--expect`, `--operator`, `--reason` untuk kebutuhan atribusi akun aplikasi eksplisit. Menyertakan salah satu opsi berarti memilih kontrak mode lanjutan; opsi wajib yang hilang tetap ditolak.

## Schema dan kanal hilir

Kolom linimasa mengikuti migration `2026_05_03_192946_create_linimasa_event_frekuensis_table.php`; FK frekuensi adalah `id_tgl_frekuensi`, bukan ID induk. Kolom frekuensi diperiksa terhadap migration awal dan penambahan PIC, status, is_active serta stamp Pelaksanaan/LPJ. Relasi rencana dan Persiapan memakai FK fisik yang diverifikasi dari migration terkait, termasuk lima migration tabel Persiapan 3–4 Mei. Query jurnal memakai schema Spatie activity log beserta migration event dan batch_uuid.

Aliran data: opsi CLI → pemeriksaan snapshot → update/create tabel frekuensi → relasi `linimasaProgramKerja` yang dibaca tabel linimasa halaman Perencanaan/Persiapan/Pelaksanaan/LPJ. Tidak ada cache snapshot UI yang ditulis command; halaman perlu dimuat ulang. `pdf.project-report` juga membaca relasi ini untuk rasio ketepatan waktu, sehingga denominator menjadi 25 dan tanggal pembanding berubah tanpa memalsukan aktual. Pengujian memakai template PDF asli dan renderer DomPDF. Cetakan rundown membaca objek Persiapan yang tidak diregenerasi. Tidak ditemukan exporter Excel atau endpoint API khusus tabel linimasa ini dalam penelusuran controller/exporter terkait; command tidak mengubah parameter keluaran.

## Verifikasi

- Baseline salinan per frekuensi dan command repair pembanding: 18 test / 123 assertion lulus.
- Targeted salinan per frekuensi + enam test command: 21 test / 135 assertion lulus.
- Targeted final command termasuk render PDF fisik: 7 test / 54 assertion lulus.
- Full suite `php artisan test --compact`: 2.072 test / 13.328 assertion lulus, 0 failure/error; durasi 1.870,55 detik. Log lokal: `storage/framework/testing/reconcile-forum-full-final.log`.
- Tautan baru pada laporan dan `git diff --check` lulus.
- Test mencakup preservasi approval/stamp, bukti fisik fixture, aktual, edit khusus, sumber Juli, Persiapan, idempotensi, hash/isi rencana, drift data, operator, audit nonaktif, rollback kegagalan audit dan penolakan sesudah submit Pelaksanaan.
- Penyederhanaan: baseline 7 test / 54 assertion lulus; targeted 9 test / 77 assertion lulus termasuk kedua perintah singkat, pengulangan dry-run tanpa menimpa rencana identik, audit sistem tanpa impersonasi, idempotensi, rencana yang diubah dan drift data. Render PDF fisik tetap diuji.
- Full suite penyederhanaan `php artisan test --compact --parallel --processes=4`: 2.074 test / 13.351 assertion lulus, 0 failure/error; durasi 353,36 detik. Log lokal: `storage/framework/testing/forum-simple-full-final.log`. Dry-run singkat lokal berhasil dibuat dan diulang dengan hash yang sama; apply bisnis belum dijalankan.

Pengujian apply menggunakan SQLite terisolasi. Database hasil impor hanya dibaca melalui dry-run; file lampiran production dan browser sesudah penerapan belum diperiksa karena koreksi belum diterapkan.
