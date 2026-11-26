# Investigasi Linimasa "Update kehadiran peserta" Hilang — Frekuensi 45005 (Parents Consultation Day)

## 1. Header & Metadata

| Field | Isi |
|---|---|
| Tanggal Audit | 2026-11-25 |
| Pelapor / Pemicu | Pengguna: "di-production kegiatan tersebut hilang" (lanjutan cek `TanggalFrekuensiPelaksanaanProject id=45005` → `LinimasaEventFrekuensi kegiatan=Update kehadiran peserta`) |
| Status Temuan | Terverifikasi parsial (dump lokal); akar penyebab di production belum bisa dipastikan tanpa `activity_logs` production |
| Modul Terdampak | Fase Pelaksanaan — `TanggalFrekuensiPelaksanaanProject`, `LinimasaEventFrekuensi`, `RincianPesertaEventFrekuensi`, `SasaranPesertaEventFrekuensi` |
| Unit / Event | `DC / Daycare (organizations.id=5)` — `Parents Consultation Day` (`tanggal_pelaksanaan_kegiatan.id=755`, `program_kerja.id=409`) |
| Snapshot Lokal | `DB prod_24_nov` (localhost): frekuensi `45005` masih punya tugas tersebut (`linimasa.id=6650`, `status=1`, `aktual=2026-11-23`) |

## 2. Ringkasan Eksekutif

Jawaban atas dua pertanyaan berurutan:

1. **Apakah `45005` punya kegiatan `Update kehadiran peserta`? Ya — di dump lokal ada 1 baris** (`id=6650`, fase `Implementation and Monitoring`, `status=1`).
2. **Apakah hapus rincian peserta otomatis menghapus kegiatan itu? Tidak.** Tidak ada observer, cascade FK, maupun pemanggilan `delete()` pada linimasa di alur hapus rincian/sasaran.
3. **Kenapa di production hilang?** Yang terbukti di kode saat ini: tugas `Update kehadiran peserta` **bisa dihapus manual** lewat tabel Linimasa (tombol Delete per baris + Bulk Delete). Proteksi hapus yang dulu mencakup 7 tugas default dipersempit pada commit `639c7bc2` menjadi hanya `Update Output Kunci`. Jadi skenario paling konsisten dengan "hanya 1 kegiatan yang hilang" adalah **hapus manual (sengaja/tidak sengaja)**, bukan efek samping hapus rincian. Skenario wipe-all + seed-ulang tanpa peserta (approve ulang / rollback / tarik ulang) akan menghapus *seluruh* linimasa, bukan 1 baris — tidak cocok kecuali 17 tugas lain di production juga hilang/dibuat ulang.

Batas verifikasi: sesi ini hanya membaca dump lokal `prod_24_nov` + kode. DB production aktif tidak diakses, sehingga pelaku/waktu hapus di production belum bisa dipastikan. Perlu cek `activity_logs` production untuk `subject_id=6650` / `subject_type=LinimasaEventFrekuensi`.

## 3. Identifikasi Data & Entitas Terdampak

Dump lokal `prod_24_nov` (dibaca read-only via model, `withoutGlobalScopes`):

- `tanggal_frekuensi_pelaksanaan_projects.id=45005`:
  - `id_tanggal_pelaksanaan_kegiatan=755`, `tanggal_mulai=2026-11-21`, `tanggal_selesai=2026-11-21`, `nama_sub_kegiatan=-`, `bukti_kehadiran=-`
- Induk `tanggal_pelaksanaan_kegiatan.id=755`:
  - `nama_kegiatan=Parents Consultation Day`, `nama_sub_kegiatan=-`, `id_program_kerja=409`, `2026-11-21 s/d 2026-11-21`
- `program_kerja.id=409`: `nama_program_kerja=Parents Consultation Day`, `id_organization=5`
- `organizations.id=5`: `nama_organization=DC`, `nama_organization_full=Daycare`
- Linimasa `id_tgl_frekuensi=45005`: **18 baris** (Planning 5, Design 1, Preparation 7, Reporting 1, Implementation 4 + 1 tambahan `Memberikan ruang...`).
- Target: `linimasa_event_frekuensis.id=6650 | Update kehadiran peserta | Implementation and Monitoring | status=1 | rencana 2026-10-21 s/d 2026-11-14 | aktual 2026-11-23`.
- Kondisi peserta lokal `45005`: `sasaranPeserta=1` (dengan `realisasi_peserta` terisi = 1), `rincianPeserta=1` (`kehadiran=0`), `bukti_kehadiran` kosong. Status `6650=1` konsisten dengan rumus `hasProof || hasRealisasi` (terpenuhi via realisasi sasaran, bukan via rincian ceklis).

Relasi kode (sudah verifikasi FK fisik via migration, bukan hanya `$fillable`):

- `TanggalFrekuensiPelaksanaanProject::linimasaProgramKerja()` → `hasMany(LinimasaEventFrekuensi, id_tgl_frekuensi, id)` (`app/Models/TanggalFrekuensiPelaksanaanProject.php`).
- `TanggalFrekuensiPelaksanaanProject::rincianPeserta()` → `hasMany(RincianPesertaEventFrekuensi, id_tgl_frekuensi)`; `::sasaranPeserta()` → `hasMany(SasaranPesertaEventFrekuensi, id_tgl_event_frekuensi)`.
- FK tabel `linimasa_event_frekuensis.id_tgl_frekuensi → tanggal_frekuensi_pelaksanaan_projects.id` = `cascadeOnUpdate + nullOnDelete` (`database/migrations/2026_05_03_192946_create_linimasa_event_frekuensis_table.php:30-32`). Artinya hapus parent membuat FK null, bukan menghapus balik; parent `45005` masih ada sehingga ini bukan penyebab.

## 4. Kronologi & Forensik Log Aktivitas

Rekonstruksi dari kode + dump lokal (bukan dari `activity_logs` production yang belum tersedia):

1. `2026-09-24`: 5 tugas Planning + 1 Design + 2 Preparation awal (`3901`, `3907`) diselesaikan (`aktual=2026-09-24`).
2. `2026-10-19 s/d 2026-11-23`: validasi Preparation (`3902-3906`), output/tujuan/rundown/kehadiran (`6647-6650`) diselesaikan. `6650 aktual=2026-11-23` — cocok dengan pengisian `realisasi_peserta` sasaran (bukan ceklis rincian, karena `rincian.kehadiran=0`).
3. Dump `prod_24_nov`: `6650` masih ada dan `status=1`.
4. Laporan pengguna (2026-11-25): di production tugas tersebut tidak ada. Tidak ada informasi tambahan tentang kapan dihapus, siapa pelaku, apakah 17 tugas lain masih ada, dan apakah sasaran/rincian di production masih ada.

Yang **tidak ditemukan** di kode:

- `RincianPesertaEventFrekuensi.php:7-31` dan `SasaranPesertaEventFrekuensi.php:7-36`: tidak ada `booted()` / observer hapus linimasa.
- Hapus rincian (`RincianPesertaEventFrekuensiRelationManager.php:511-521`, `DeleteAction`/`DeleteBulkAction` → `after(updateLinimasa)`) hanya memanggil `updateLinimasa():525-532` yang meng-`update(status=1)` kegiatan **`Membuat rincian daftar peserta`**, tidak menyentuh `Update kehadiran peserta`.
- `KehadiranPesertaRelationManager.php:273-302` (`updateLinimasa`, dipicu ceklis/input realisasi/salin target/check-all/upload bukti) memakai `updateOrCreate` untuk `Update kehadiran peserta` dengan `isCompleted = bukti || realisasi_sasaran`. Efek maksimalnya me-reset ke `status=0/aktual=null` bila bukti+realisasi kosong — tidak pernah `delete()`.
- `EventDataSyncHelper.php:522-592` (`seedPelaksanaanTasks`) hanya `create` bila `!in_array` (`:543`); tidak pernah menghapus. `getDefaultPelaksanaanTasks:443-464` mensyaratkan `sasaranPeserta()->exists() || rincianPeserta()->exists()` untuk *membuat baru* — bila keduanya kosong, generate ulang tidak akan membuat ulang tugas yang sudah dihapus manual.

Yang **bisa menghapus** linimasa (semua diverifikasi ada di kode, tetapi semuanya wipe banyak/all, bukan 1 baris):

- `LinimasaEventFrekuensiRelationManager.php:391-403`: `DeleteAction` per baris + `DeleteBulkAction` toolbar. Keduanya hanya memproteksi `kegiatan === 'Update Output Kunci'`; `Update kehadiran peserta` **bisa dihapus manual**. Ini satu-satunya jalur yang bisa menghilangkan tepat 1 baris.
- `ApprovalEvent.php:523,608` (reject/cleansing proposal): `LinimasaEventFrekuensi::where(id_tgl_frekuensi)->delete()` untuk **seluruh frekuensi event** + reset `status_perencanaan`. Cocok bila 18 tugas hilang, tidak cocok bila hanya 1 hilang.
- `SuperAdminEventProposalRollbackHelper.php:116`: pola sama (rollback ke Perencanaan).
- `HasLoadAllDataAction.php:150` + `EventDataSyncHelper.php:92` (`copyDataToFirstFrekuensi`): hapus seluruh linimasa frekuensi pertama lalu salin ulang dari blueprint + `seedPelaksanaanTasks`. Bila dipicu setelah peserta dikosongkan, hasil salin ulang tidak berisi `Update kehadiran peserta`.
- `RecurringEventPlanCopy.php:157`: hapus linimasa non-Design pada target copy.

Riwayat proteksi hapus (relevan):

- Commit `639c7bc2` (`fix: restrict edit and delete action specifically for Update Output Kunci`, 2026-08-07): sebelumnya 7 tugas default diproteksi dari hapus (`Update Output Kunci`, `Update Hasil Tujuan Event`, `Update Absensi Peserta/Panitia/SDM`, `Update Realisasi Rundown`, `Submit LPJ Event`); setelah commit hanya `Update Output Kunci` yang diproteksi. Diff diverifikasi via `git show 639c7bc2`.

## 5. Analisis Akar Masalah (RCA)

- **Bukan hapus rincian.** Alur hapus rincian tidak memiliki edge ke `delete()` linimasa `Update kehadiran peserta`. Klaim "hapus rincian menyebabkan linimasa hilang" tidak didukung kode maupun skema.
- **Penyebab paling mungkin: hapus manual 1 baris** via tabel Linimasa (`DeleteAction`) atau seleksi bulk, oleh peran yang lolos `isReadOnly()` (PIC pemilik `id_employee` atau `SUPER_ADMIN`; `LinimasaEventFrekuensiRelationManager.php:53-60`). Proteksi saat ini tidak menahannya.
- **Penyebab alternatif (perlu data production untuk memastikan):** wipe-all lalu seed-ulang dalam kondisi peserta kosong (mis. approve ulang / cleansing / tarik ulang data setelah rincian+sasaran dihapus). Ini akan menghilangkan `Update kehadiran peserta` dari hasil generate karena syarat `hasPeserta` gagal, sementara 3 tugas inti (Output Kunci, Tujuan, Rundown) tetap dibuat. Bedanya dengan hapus manual: 17 tugas lain akan ikut terhapus lalu muncul kembali dengan `status=0`/tanggal rencana baru — bisa dibedakan dari `updated_at`/`aktual_selesai`.
- **Bukan FK cascade.** FK `nullOnDelete`, parent masih ada.

## 6. Solusi & Tindak Lanjut

Tanpa mengubah data production dari sesi ini. Usulan bertahap, perlu persetujuan pengguna sebelum eksekusi tulis:

1. **Pastikan cakupan di production** (read-only, via menu / query langsung di lingkungan prod):
   - Apakah 17 linimasa lain `45005` masih ada? (`LinimasaEventFrekuensi where id_tgl_frekuensi=45005 order by id`).
   - Apakah `sasaranPeserta` / `rincianPeserta` `45005` masih ada? (`counts` seperti verifikasi lokal).
   - Cek `activity_logs` / menu Log Aktivitas: filter `subject_type=LinimasaEventFrekuensi`, `subject_id=6650`, event `deleted`; catat `causer`, `created_at`, dan payload `properties.old`. Jika log tidak menyimpan pelaku (mis. bulk via `each->delete()` tetap memicu model event per baris, seharusnya tercatat), catat keterbatasannya.
2. **Restore data (bila disetujui):** jika `sasaran` atau `rincian` masih ada, klik `Generate Linimasa Default Fase Pelaksanaan` di halaman Pelaksanaan `45005` (atau `seedPelaksanaanTasks($record)`) akan membuat ulang `Update kehadiran peserta` tanpa mengubah 17 tugas lain (idempoten, `createdCount` hanya untuk yang hilang). Jika keduanya kosong di production, isi dulu 1 sasaran/rincian (atau unggah `bukti_kehadiran`), baru generate — jika tidak, syarat `hasPeserta` gagal dan generate tidak membuat tugas (ini perilaku yang disengaja, bukan bug; jangan bypass dengan fallback dummy).
3. **Hardening (perubahan kode, perlu baseline + targeted + full suite + auto-commit bila 100% pass):**
   - Opsi A (disarankan, mengembalikan intent sebelum `639c7bc2` dengan nama kegiatan baru): proteksi `EditAction`/`DeleteAction`/`DeleteBulkAction` untuk 6 tugas default pelaksanaan (`Update Output Kunci`, `Update Hasil Tujuan Event`, `Update realisasi rundown`, `Update kehadiran peserta`, `Update kehadiran panitia`, `Update kehadiran sdm`) seperti pola `reject()` yang sudah ada untuk Output Kunci. Pertahankan otorisasi server (bukan hanya `hidden()`).
   - Opsi B: bila penghapusan manual memang dibutuhkan operasional, tambahkan konfirmasi eksplisit + pencatatan alasan sebelum hapus tugas default, bukan proteksi total.
   - Pilihan A/B menunggu keputusan pengguna; jangan implementasi diam-diam.

## 7. Hasil Verifikasi & Bukti Pengujian

- Baca dump lokal: `PARENT id=45005`, `COUNT linimasa=18`, `EXACT_MATCH Update kehadiran peserta=1` (`id=6650`), `sasaran=1 (realisasi=1)`, `rincian=1 (hadir=0)`, `bukti=-`. Skrip cek sementara sudah dihapus (`check_*.php`).
- Verifikasi FK fisik: `2026_05_03_192946_create_linimasa_event_frekuensis_table.php:30-32` (`nullOnDelete`, bukan cascade delete).
- Verifikasi tidak ada auto-delete: grep `linimasaProgramKerja()->delete()` / `LinimasaEventFrekuensi::where(...)->delete()` hanya menemukan 5 lokasi wipe-all (daftar di §4); tidak ada di model/manager rincian/sasaran/kehadiran.
- Baseline test terkait (sebelum perubahan kode, sesuai Bagian 1.A):
  - `php artisan test tests/Unit/Phases/Pelaksanaan/GenerateLinimasaPelaksanaanButtonTest.php tests/Unit/Phases/Pelaksanaan/RealisasiSasaranPesertaTest.php` → **11 passed (51 assertions)**.
- Full suite regression + verifikasi cetak/ekspor belum dijalankan karena belum ada perubahan kode; wajib dijalankan bila Opsi A/B diambil.
- Batas: production tidak diakses; `activity_logs` production, pelaku/waktu hapus, dan kondisi 17 tugas lain belum terkonfirmasi. Laporan ini tidak mengklaim alsan hapus di production sudah terbukti — hanya menyempitkan ke 2 skenario dengan 1 skenario paling konsisten (hapus manual).
