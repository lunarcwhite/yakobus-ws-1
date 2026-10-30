# Rekonsiliasi terbatas linimasa Forum Kurikulum Agustus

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

1. Wajib tepat satu mode `--dry-run` / `--apply`, nama database eksplisit, dan nama file rencana tanpa direktori. Tidak menimpa rencana yang sudah ada.
2. Dry-run mengunci pembacaan dan menyimpan snapshot serta 14 operasi ke disk lokal privat. Tidak menulis data bisnis atau jurnal penerapan.
3. Apply memerlukan hash SHA256 file, akun yang benar-benar memiliki role SUPER_ADMIN, alasan koreksi, audit aktif, dan koneksi audit sama dengan koneksi bisnis.
4. Memeriksa identitas event/program/PIC, jadwal kedua frekuensi, Approved, keaktifan, komposisi tepat 21 baris tujuan, pasangan isi tugas dan tanggal lama, serta belum submitted Pelaksanaan/LPJ.
5. Seluruh snapshot harus sama persis dengan dry-run. Operasi dihitung ulang dari aturan tetap, sehingga perubahan isi file meskipun hash dihitung ulang tetap ditolak.
6. Update/create Eloquent berjalan dalam satu transaksi. Snapshot sesudahnya memastikan induk, approval/stamp, sumber Juli dan objek rencana/Persiapan tetap; hanya tanggal yang diizinkan dan empat tambahan boleh berubah.
7. Jurnal wajib `log_name=data_reconciliation`, `event=reconciled`, subject frekuensi 19329, berisi operator, alasan, hash, before/after dan operasi. Kegagalan jurnal membatalkan semua koreksi.
8. Eksekusi ulang rencana yang sama setelah sukses tidak menambah baris/jurnal. Perubahan data setelah penerapan ditolak dan memerlukan audit ulang. Tidak ada fitur undo otomatis yang berisiko menimpa pekerjaan baru.

Snapshot privat berisi data bisnis; jangan dipublikasikan atau dimasukkan Git. Global observer tetap berlaku; command tidak menambahkan trait logging pada model. Audit administratif tidak mengubah identitas pemberi approval lama.

## Dry-run dan penerapan

```powershell
php artisan event:reconcile-forum-august --dry-run --database=db_prod_30_okt --plan=forum-19329-2026-10-30.json
```

Dry-run lokal menghasilkan 10 koreksi tanggal dan 4 penambahan, SHA256 `ca975ff88a284d5981b7e4679efd38e9f4ed56fb03c9338419c7c437852e5bfd`, tersimpan pada `storage/app/private/reconciliations/forum-19329-2026-10-30.json`.

Sesudah rencana konkret ditinjau, jalankan `event:reconcile-forum-august --apply` dengan `--database`, `--plan`, `--expect` hash tersebut, `--operator` ID SUPER_ADMIN pelaksana yang diverifikasi, dan `--reason` alasan minimal 10 karakter. Tidak ada ID operator default. Untuk production, buat dry-run baru pada database production dan tinjau file/hash baru; rencana lokal tidak boleh dipakai sebagai pengganti snapshot production terkini.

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

Pengujian apply menggunakan SQLite terisolasi. Database hasil impor hanya dibaca melalui dry-run; file lampiran production dan browser sesudah penerapan belum diperiksa karena koreksi belum diterapkan.
