# Alur & Standar Arsitektur Unified Review Notes & Threading Engine

Dokumen ini mendokumentasikan standar arsitektur terpadu (*unified architecture*) untuk pengelolaan catatan verifikasi, catatan penolakan (*rejection notes*), catatan arahan/supervisi, dan balasan revisi (*threaded discussion*) di seluruh fase siklus hidup aplikasi Yakobus Web App.

---

## 1. Latar Belakang & Masalah Arsitektur Lama

Sebelum unifikasi ini, aplikasi memiliki lebih dari 8 variasi implementasi catatan dan penolakan yang terpisah-pisah:
1. `catatan_program_kerja` & `revisi_program_kerja` & `balasan_revisi_program_kerja` (Fase Desain)
2. `revisi_events` & `balasan_revisi_events` (Fase Perencanaan Proposal)
3. `catatan_anggarans` & `balasan_catatan_anggarans` (RAB Perencanaan)
4. `revisi_perencanaan` (Frekuensi Berulang)
5. `catatan_pengajuan_pencairan_anggarans` (Fase Persiapan Pencairan)
6. `catatan_rincian_honors` (Fase Persiapan Honor)
7. `catatan_nonaktif_events` & `balasan_catatan_nonaktif_events` (Penonaktifan Event)
8. `catatan_realisasis` & `balasan_catatan_realisasis` (Fase Realisasi LPJ)
9. Kolom teks langsung: `approval_lpj.catatan` & `pengajuan_honors.catatan`

Hal tersebut menimbulkan redundansi skema DDL database, ketidakkonsistenan penamaan kolom (`catatan` vs `keterangan_revisi`, `id_user` vs `created_by`), serta sulitnya melakukan audit trail riwayat revisi dan diskusinya.

---

## 2. Struktur Tabel Terpadu: `review_notes`

Sistem menggunakan model polimorfik swa-referensi (*polymorphic self-referencing table*):

```
review_notes
├── id: bigint (PK)
├── notable_type: string (Class model: ProgramKerja, ApprovalProposal, dll)
├── notable_id: unsignedBigInteger
├── parent_id: unsignedBigInteger (FK ke review_notes.id, null = root note, not null = balasan)
├── section: string (nullable, identifikasi seksi form seperti 'latar_belakang', 'anggaran', dll)
├── type: string ('revision_reject', 'supervisory_note', 'item_critique', 'deactivation_reason', 'general_note')
├── status: string ('open', 'resolved', 'archived')
├── is_unread: boolean (default: true)
├── note: text (isi pesan)
├── attachments: json (nullable, disiapkan untuk bukti dokumen/gambar)
├── user_id: unsignedBigInteger (FK ke users.id)
└── timestamps (created_at, updated_at)
```

---

## 3. Aturan Bisnis & Siklus Hidup Catatan

```mermaid
stateDiagram-v2
    [*] --> OPEN: Reviewer submit catatan / reject
    
    OPEN --> OPEN: PIC / Reviewer submit balasan (parent_id terisi)
    
    OPEN --> RESOLVED: Approver tandai selesai secara manual
    OPEN --> RESOLVED: Entitas diapprove oleh Approver (Auto-Resolve)
    
    RESOLVED --> [*]
```

### A. Tipe Catatan (`ReviewNoteType`)
- `REVISION_REJECT` (`revision_reject` / Merah): Catatan penolakan formal yang mewajibkan perbaikan sebelum diajukan ulang.
- `SUPERVISORY_NOTE` (`supervisory_note` / Kuning): Catatan arahan dari pejabat/pemeriksa (misal PLH/ED) tanpa menolak status.
- `ITEM_CRITIQUE` (`item_critique` / Biru): Catatan telaah spesifik pada baris rincian (misal butir anggaran atau nota realisasi).
- `DEACTIVATION_REASON` (`deactivation_reason` / Abu-abu): Alasan pengajuan atau penolakan nonaktif event.
- `GENERAL_NOTE` (`general_note` / Abu-abu): Catatan pengajuan atau informasi umum.

### B. Status Catatan (`ReviewNoteStatus`)
- `OPEN` (`open`): Catatan aktif yang membutuhkan respon atau perbaikan.
- `RESOLVED` (`resolved`): Catatan yang telah diselesaikan atau entitasnya telah disetujui.
- `ARCHIVED` (`archived`): Catatan arsip historis.

### C. Mekanisme Penyelesaian (*Auto-Resolve on Approval*)
1. **Resolusi Manual**: Approver dapat menandai catatan selesai via service `ReviewNoteService::resolveNote()`.
2. **Auto-Resolve saat Approve**: Ketika approver menyetujui entitas (misal Program Kerja diapprove Kepala Unit atau PLH), sistem secara otomatis mengeksekusi:
   ```php
   app(ReviewNoteService::class)->autoResolveOnApproval($notable);
   ```
   Seluruh catatan yang berstatus `OPEN` pada entitas tersebut otomatis bertransisi menjadi `RESOLVED`.

---

## 4. Komponen UI & Notifikasi Topbar

1. **Komponen Infolist & Form (`UnifiedReviewThreadSchema`)**:
   - Menampilkan daftar catatan beserta riwayat balasannya menggunakan kartu berulir (*nested cards*).
   - Menggunakan Vanilla CSS murni dengan dukungan CSS Custom Properties (`--urn-*`) dan selector `.dark`.
   - Menyediakan header action terpadu untuk `Tambah Catatan` dan `Balas Catatan`.
2. **Notifikasi Topbar (`UnifiedReviewNotification`)**:
   - **Penyaringan Berbasis Multi-Tenant & Peran Pengguna (ACL Anti-IDOR)**:
     - **Isolasi Unit Organisasi**: Pengguna non-global (`KEPALA_UNIT`, `UNIT`, `PIC`, `PIC_EVENT`) hanya melihat catatan dan balasan yang terikat pada unit organisasinya (`$user->organizationIds()`). Pengguna dari TK tidak akan pernah melihat catatan dari SD, SMP, SMA, dst.
     - **Isolasi Berbasis PIC**: Pengguna dengan peran murni `PIC` atau `PIC_EVENT` hanya melihat catatan untuk proposal/proker/event di mana dirinya ditugaskan sebagai PIC (`user_id == Auth::id()`).
     - **Pemisahan Peran Approver vs Pelaksana**:
       - *Catatan Revisi Menunggu Respon (`pendingRevisions`)*: Hanya ditampilkan kepada pengguna pelaksana (`PIC`, `PIC_EVENT`, `UNIT`, `KEPALA_UNIT`) yang memang berkewajiban melakukan revisi. Approver murni (`PLH`, `KEUANGAN`, `YAYASAN`) tidak akan melihat tumpukan revisi unit di daftar ini.
       - *Balasan Baru (`unreadReplies`)*: Ditampilkan khusus kepada approver/reviewer yang membuat catatan tersebut ketika PIC telah memberikan tanggapan/balasan.
     - **Filter Tahun Pelajaran Aktif**: Secara otomatis membatasi catatan yang relevan dengan tahun pelajaran aktif saat ini (`TahunPelajaran::currentId()`).
   - Menyediakan aksi langsung: *"Lihat & Tanggapi"* (deep-link ke resource terkait) dan *"Tandai Dibaca"*.

---

## 5. Panduan Penggunaan pada Model Baru

Untuk mengaktifkan fitur review notes pada model Eloquent:
```php
use App\Traits\HasReviewNotes;

class TanggalPelaksanaanKegiatan extends Model
{
    use HasReviewNotes;
    
    // ...
}
```

Menambahkan catatan melalui service:
```php
app(ReviewNoteService::class)->createNote(
    notable: $event,
    note: 'Mohon sesuaikan jadwal pelaksanaan.',
    type: ReviewNoteType::REVISION_REJECT,
    section: 'Jadwal'
);
```

---

## 6. Strategi Migrasi Data Legacy ke Production

Untuk memastikan seluruh riwayat catatan dan balasan yang sudah ada di production tidak hilang (*zero data loss*) dan tidak membanjiri notifikasi pengguna secara keliru:

### A. Perintah Artisan Migrasi
Disediakan command artisan khusus yang aman dan transaksional:
```bash
# 1. Simulasi aman tanpa mengubah database (Dry-Run)
php artisan review-notes:migrate-legacy --dry-run

# 2. Eksekusi migrasi riwayat ke database production
php artisan review-notes:migrate-legacy
```

### B. Prinsip & Garansi Migrasi
1. **Idempoten (Aman Dijalankan Berulang Kali)**:
   - Setiap row dicek apakah sudah pernah dimigrasi berdasarkan kombinasi `notable_type`, `notable_id`, `created_at`, dan isi `note`. Data yang sudah ada otomatis dilewati (*skip*).
2. **Rekonstruksi Hirarki Thread**:
   - Catatan utama (*root note*) dimigrasi terlebih dahulu, kemudian balasan (*replies*) ditautkan ke ID catatan baru yang sesuai via `parent_id`.
3. **Inferensi Status Cerdas**:
   - Jika dokumen/proker terkait sudah berstatus disetujui (*approved*) saat migrasi berjalan, catatan riwayat otomatis diberi status `RESOLVED`.
   - Hal ini mencegah ratusan catatan lama yang sudah selesai muncul sebagai notifikasi aktif *pending* pada akun pengguna.
4. **Preservasi Timestamp & Pembuat Asli**:
   - Kolom `created_at`, `updated_at`, dan `user_id` dipertahankan persis sesuai data aslinya di tabel lama.

