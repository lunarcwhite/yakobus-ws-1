# Investigasi Notifikasi: Event Ziarah Muncul Terlambat & Event BKSN Nonaktif Masih Muncul

## 1. Header & Metadata

- **Tanggal Audit:** 2026-11-25
- **Pemicu / Pelapor:** Kepala Unit (approver nonaktif event), via inquiry chat
- **Status Temuan:** Analisis kode selesai / verifikasi data production menunggu
- **Modul Terdampak:** Pusat Notifikasi (`UnifiedNotificationCenter` + `NotificationHubService`), Event `TanggalPelaksanaanKegiatan`, Nonaktif Event
- **Kasus:**
  1. Event "Ziarah kelompok doa ke gua Maria dan yubileum St. Fransiskus Asisi ke beberapa Gereja di KAJ" (Project 01 Sep 2026 – 10 Okt 2026) baru muncul di notifikasi kemarin pagi (sekitar 24 Nov 2026).
  2. Event "Pendalaman Iman BKSN Guru dan Karyawan 3" + "Pendalaman Iman BKSN murid (4x, 1–30 Sep 2026)" yang sudah dinonaktifkan PIC dan sudah di-approve Kepala Unit, masih muncul di notifikasi.
- **Bukti Uji Lokal:** `tests/Unit/Notification/NotificationHubServiceTest.php` — 7 passed (27 assertions), termasuk test baru `DIAJUKAN_KE_PLH`.

## 2. Ringkasan Eksekutif

1. **Bukan delay transport 30 detik / 5 menit.** Cache internal 30 detik (`NotificationHubService.php:47`) dan scheduler SSO 5 menit (`routes/console.php:41-43`) tidak dapat menjelaskan keterlambatan 6 minggu (Sep/Okt → 24 Nov). Pola ini konsisten dengan **"baru diupdate, bukan baru dibuat"**: notifikasi adalah live-query yang diurutkan `updated_at`/`submitted_at`/`deadline` desc (`getItems():97-105`), bukan `start_date`. Event lama yang statusnya masih terbuka akan tenggelam di luar `take(15/10/50)`, lalu naik ke atas ketika ada mutasi kemarin pagi (resubmit, edit, submit pelaksanaan/LPJ, review note, approval).
2. **Event BKSN nonaktif masih muncul adalah perilaku yang diharapkan dalam 2 kondisi:** (a) kartu `Status Nonaktif Event` memang ditampilkan 7 hari ke PIC/PIC_EVENT setelah `updated_at` (`getReminderItems():1083-1116`); jika akun pelapor memakai mode "Semua Peran (Gabungan)" dan juga punya role PIC, kartu PIC ikut terlihat meski bertindak sebagai approver; (b) jika `updated_at` kesenggol lagi (balasan catatan nonaktif, edit), jendela 7 hari mundur lagi. Semua kategori lain sudah benar memfilter `is_active = NON_ACTIVE` via `whereDoesntHave(nonActiveEvent)`.
3. **Tidak ada perubahan kode pada investigasi ini.** Tindak lanjut membutuhkan data read-only production (ID event, `updated_at`, `is_active`, status approval, `active_role` pelapor, screenshot kategori kartu) dan konfirmasi PIC.

## 3. Identifikasi Data & Entitas Terdampak

| Objek | Keterangan dari laporan |
|---|---|
| Event 1 | Ziarah kelompok doa ke gua Maria + Yubileum St. Fransiskus Asisi ke beberapa Gereja di KAJ; Project 01 Sep 2026 – 10 Okt 2026 |
| Event 2 | Pendalaman Iman BKSN Guru dan Karyawan 3; Pendalaman Iman BKSN murid 4x, 1–30 Sep 2026; `is_active` diklaim NON_ACTIVE, sudah approve |
| Pelapor | Kepala Unit (punya hak approve nonaktif); peran lain belum dikonfirmasi (PIC? mode ALL?) |
| PIC Event | Dihubungi pelapor untuk konfirmasi (hasil konfirmasi belum masuk) |

Tabel/model yang menentukan tampil/tidak (fisik, sudah diverifikasi migration/cast):

- `tanggal_pelaksanaan_kegiatan.is_active` (`StatusActiveEvent`: `ACTIVE=1`, `NEED_APPROVAL=2`, `NON_ACTIVE=0`; cast di `app/Models/TanggalPelaksanaanKegiatan.php:58`; kolom integer, migration program kerja `status_approval` integer contoh `2025_11_07_075524_create_program_kerjas_table.php:27`).
- `program_kerja.status_approval` (`StatusApproval`, cast `app/Models/ProgramKerja.php:72`).
- `approval_proposal.status_approved`, `tanggal_frekuensi_pelaksanaan_projects.status_perencanaan`, `pengajuan_pencairan_anggarans.status_approval`, `approval_lpj.status_approved`, `pengajuan_honors.status_approval`.
- `catatan_nonaktif_events` + `balasan_catatan_nonaktif_events` (penentu kartu 7 hari).
- `activity_logs` (untuk forensik `updated_at` kemarin pagi).

## 4. Kronologi & Forensik Log Aktivitas

Catatan: tanpa akses DB production, kronologi di bawah adalah kerangka verifikasi yang harus diisi via query read-only.

### Kasus 1 — Ziarah Sep–Okt muncul 24 Nov pagi

1. 01 Sep – 10 Okt 2026: rentang project (bukan penentu tampil; penentu tampil adalah `updated_at`/`submitted_at`/`deadline`).
2. 10 Okt 2026: event selesai → jika `pelaksanaan_submitted_at` terisi dan `lpj_submitted_at` null, kartu `reminder-lpj-{id}` mulai berlaku dengan `deadline = tanggal_selesai + 30 hari` (≈ 09 Nov 2026) (`NotificationHubService.php:990-1043`). Kartu ini tidak kedaluwarsa; status menjadi `Terlewat N hari`.
3. 24 Nov pagi: event naik ke atas drawer. Pemicu yang konsisten dengan kode:
   - `updated_at` (atau `submitted_at`/`approved_at`) record terkait berubah kemarin pagi, ATAU
   - `pelaksanaan_submitted_at` baru diisi kemarin sehingga syarat `whereNotNull('pelaksanaan_submitted_at')` baru terpenuhi, ATAU
   - kuartal aktif berganti sehingga event masuk `quartal-change-{id}` / `carryover` (`:1118-1187`), ATAU
   - proposal/perencanaan/pencairan/LPJ/honor yang statusnya masih terbuka (`DIAJUKAN`, `SUBMITTED`, `pendingFinance`, `DIAPPROVE_KU`, eskalasi ED/Yayasan) yang tadinya di luar `take(15)` naik karena `updated_at` bump.
4. Yang tidak cocok: cache 30 detik dan queue SSO 5 menit + backoff `[15,60,180]` (`PushSsoNotificationJob.php:18-25`) hanya menjelaskan menit, bukan minggu.

Query verifikasi (read-only, jangan ubah data):

```sql
SELECT id, nama_kegiatan, is_active, id_employee, updated_at
FROM tanggal_pelaksanaan_kegiatan
WHERE nama_kegiatan LIKE '%Ziarah%' OR nama_kegiatan LIKE '%Fransiskus%';

SELECT id, id_tanggal_pelaksanaan_kegiatan, status_approved, updated_at
FROM approval_proposal WHERE id_tanggal_pelaksanaan_kegiatan IN (...);

SELECT id, id_tanggal_pelaksanaan_kegiatan, id_employee, tanggal_selesai,
       pelaksanaan_submitted_at, lpj_submitted_at, updated_at
FROM tanggal_frekuensi_pelaksanaan_projects
WHERE id_tanggal_pelaksanaan_kegiatan IN (...);

SELECT causer_id, description, created_at
FROM activity_logs
WHERE subject_type LIKE '%TanggalPelaksanaanKegiatan%' AND subject_id IN (...)
  AND created_at BETWEEN '2026-11-23 00:00:00' AND '2026-11-24 12:00:00'
ORDER BY created_at DESC;
```

Tanyakan ke PIC: kemarin pagi apakah ada submit/edit/resubmit pelaksanaan, LPJ, proposal, pencairan, honor, atau balasan diskusi?

### Kasus 2 — BKSN nonaktif sudah di-approve tapi masih muncul

1. PIC mengajukan nonaktif (`is_active = NEED_APPROVAL`) dengan keterangan.
2. Kepala Unit approve → `is_active = NON_ACTIVE`, `updated_at` = waktu approve (`TanggalPelaksanaanKegiatan::updated:19-23` menaikkan `event_status_notification_revision` sehingga cache lama langsung basi — bagus).
3. Setelah approve, yang seharusnya terjadi per kode:
   - Semua approval/review/revision/reminder biasa **hilang** karena `whereDoesntHave(nonActiveEvent)` (`nonActiveEvent():1312-1315` = `where is_active = NON_ACTIVE`) dan kuartal `whereNull/!= NON_ACTIVE` (`:1128`).
   - Satu-satunya kartu yang boleh muncul: `deact-result-{id}` kategori `reminder`, **hanya** untuk `PIC/PIC_EVENT/SUPER_ADMIN` yang `id_employee`-nya cocok, dan **hanya** jika `updated_at >= now()-7 hari` (`:1082-1099`).
4. Jika pelapor melihat kartu tersebut, cek: apakah `session('active_role')` = `ALL` dan akun juga punya role PIC? Pada mode gabungan `hasRole('PIC')` tetap true (lihat `AGENTS.md` §8). Maka kartu PIC ikut tampil meski sedang berperan sebagai approver. Ini bukan bug data, melainkan konsekuensi mode gabungan.
5. Jika kartu yang muncul bukan `Status Nonaktif Event` melainkan kategori lain (approval/review/LPJ/honor), maka itu indikasi record terkait belum `NON_ACTIVE` (misal frekuensi anak masih ACTIVE, atau `is_active` hanya di induk?) atau `updated_at` kesenggol sehingga jendela 7 hari diperpanjang.

Query verifikasi:

```sql
SELECT id, nama_kegiatan, is_active, updated_at FROM tanggal_pelaksanaan_kegiatan WHERE nama_kegiatan LIKE '%BKSN%';
SELECT * FROM catatan_nonaktif_events WHERE id_tanggal_pelaksanaan_kegiatan IN (...) ORDER BY created_at DESC;
SELECT * FROM balasan_catatan_nonaktif_events WHERE id_catatan_nonaktif IN (...) ORDER BY created_at DESC;
```

Minta ke pelapor: screenshot kartu (kategori, `type_label`, subtitle, tanggal tampil "Kemarin/Hari ini"), dan nilai `active_role` saat melihat (pill topbar).

## 5. Analisis Akar Masalah (RCA)

### RCA-1: "Baru muncul kemarin pagi" ≠ delay pengiriman

- Pusat notifikasi bersifat **pull-on-read**, bukan inbox push (`AjukanProgramKerjaAction` hanya toast; `ProgramKerjaObserver`/`ProgramKerjaStatusUpdater` tidak memanggil notifikasi; berkas `UnifiedNotificationCenter.php`, `NotificationHubService.php`, dok `alur_unified_notification_center.md`).
- Urutan tampil `sortByDesc(timestamp)->take(50)` dengan `take(15/10/5)` per sub-query. `timestamp` = `updated_at`/`submitted_at`/`approved_at`/`deadline`, **bukan** `tanggal_mulai`. Event Sep–Okt yang tidak disentuh akan tenggelam; sekali disentuh kemarin, naik ke atas dan terasa "baru".
- Kandidat pemicu kemarin pagi untuk Ziarah (diurutkan dari paling mungkin): submit pelaksanaan, submit LPJ ditolak (masuk `rejected()` sehingga reminder LPJ tetap), resubmit proposal, submit perencanaan frekuensi (`SUBMITTED`), pengajuan pencairan ke finance, pengajuan honor, balasan review, atau edit tanggal oleh PIC/admin.
- Cache 30 detik dan scheduler SSO 5 menit bukan akar untuk jeda mingguan; keduanya hanya menjelaskan menit.

### RCA-2: BKSN nonaktif masih muncul

- Filter `NON_ACTIVE` sudah benar di semua jalur kecuali satu pengecualian yang disengaja: `deact-result` 7 hari untuk PIC.
- Blok `ProgramKerja Diajukan` (`NotificationHubService.php:122-129`, baru diperbaiki ke `whereIn(DIAJUKAN, DIAJUKAN_KE_PLH)`) tidak memfilter `is_active` karena `program_kerja` tidak punya kolom tersebut. Jika RKT induk BKSN masih `DIAJUKAN`, induk tetap muncul meski anak sudah nonaktif. Perlu cek apakah ini yang terlihat pelapor (judul = nama RKT, bukan nama event BKSN).
- Mode `Semua Peran` memperluas visibilitas kartu PIC ke approver. Perlu konfirmasi `active_role`.

### Bukan penyebab

- `Model::unguard`, SQLite vs MySQL, accessor vs kolom fisik: tidak relevan untuk keluhan ini; kolom `is_active`/`status_approval` terverifikasi fisik dan ter-cast enum.
- Fallback diam-diam: tidak ditemukan pada jalur ini; semua filter memakai status eksplisit.

## 6. Peta Navigasi Menu Sistem (untuk verifikasi pengguna)

1. Topbar → ikon lonceng → drawer **Pusat Notifikasi & Tindakan** → tab `Semua/Persetujuan/Catatan & Diskusi/Perlu Perbaikan/Pengingat`.
2. Klik kartu → deep-link: `ProgramKerjaResource view`, `TanggalPelaksanaanKegiatan view`, `TanggalFrekuensiPelaksanaanProject view-lpj`, `PengajuanPencairanAnggaran index`, `/admin/approval-honor-*`, `/admin/nonaktif-event`, `route('go.penjadwalan')`.
3. Untuk BKSN: buka event → tab nonaktif → cek `is_active`, `catatan_nonaktif`, `updated_at`; cocokkan dengan tanggal approve.
4. Untuk Ziarah: buka event → cek proposal, perencanaan frekuensi, pencairan, LPJ, honor, serta `activity_logs` kemarin pagi.

## 7. Solusi & Tindak Lanjut

### Tanpa perubahan kode (butuh jawaban pelapor/PIC)

1. Minta ID/event yang diklik dari drawer (URL berisi record ID), screenshot kategori + tanggal tampil, dan `active_role` saat itu.
2. Jalankan query read-only §4 di atas; pastikan tidak ada tulis ke production.
3. Konfirmasi PIC Ziarah: apa yang diubah/submit kemarin pagi (pelaksanaan/LPJ/proposal/pencairan/honor/diskusi)?
4. Konfirmasi BKSN: tanggal approve nonaktif, apakah dalam 7 hari terakhir, dan apakah pelapor juga punya role PIC / mode ALL.

### Usulan perbaikan kecil (menunggu persetujuan eksplisit, sesuai SOP anti-fallback)

- Jika terbukti kartu `deact-result` mengganggu approver bermulti-role, pertimbangkan filter tambahan: sembunyikan dari `KEPALA_UNIT` murni ketika `active_role` fokus approver, atau tampilkan label "Untuk PIC" yang lebih jelas. **Jangan terapkan diam-diam.**
- Jika terbukti RKT induk `DIAJUKAN` tetap muncul padahal semua anak `NON_ACTIVE`, diskusikan aturan bisnis: apakah induk harus ikut disembunyikan? Jangan tebak; butuh keputusan pengguna.
- Tidak disarankan menambah fallback (mis. auto-resolve, auto-hide semua) tanpa persetujuan.

## 8. Hasil Verifikasi & Bukti Pengujian

- `php artisan test tests/Unit/Notification/NotificationHubServiceTest.php` → 7 passed (27 assertions), termasuk agregasi `DIAJUKAN`, kategorisasi reject, reminder LPJ tanpa SQL error, dan cakupan `DIAJUKAN_KE_PLH` untuk PLH/SUPER_ADMIN (perbaikan 2026-11-25, commit `2b3d11b8`).
- Full suite terakhir sebelum investigasi: 2219 passed (14495 assertions). Tidak ada mutasi kode pada investigasi ini.
- Batas verifikasi: belum ada akses DB production, tanggal `updated_at` kemarin pagi belum dikonfirmasi, screenshot kartu belum diterima, konfirmasi PIC belum masuk. Klaim "delay" belum terbukti sebagai bug transport; hipotesis terkuat adalah "baru diupdate".
