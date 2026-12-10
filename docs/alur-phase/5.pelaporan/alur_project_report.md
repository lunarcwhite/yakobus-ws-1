# Alur Project Report (Project Report Flow)

> Dokumentasi **produksi** alur Project Report: mekanisme penyusunan, pengajuan (*submit*), persetujuan berjenjang (*approval*), dan penolakan (*reject*) laporan proyek (Project Report) berdasarkan tingkat penyelesaian LPJ seluruh event dalam suatu Program Kerja.
>
> Pasangan:
> - [`alur_fase_pelaporan.md`](../5.pelaporan/alur_fase_pelaporan.md) = alur LPJ per-event/frekuensi. Project Report berada **di atas** level LPJ — ia merangkum seluruh event dalam satu Program Kerja.
> - [`event_transition.md`](../event_transition.md) = transisi fase event individual.

---

## 1. Konteks

**Project Report** adalah laporan final di level **Program Kerja** (`ProgramKerja`), bukan di level event/frekuensi. Ia merangkum:
- Indikator Outcome proyek
- Daftar event beserta status LPJ masing-masing
- Realisasi anggaran keseluruhan proyek
- Feedback & refleksi program kerja

Project Report hanya bisa di-submit setelah **seluruh kewajiban LPJ pada Program Kerja approved penuh** (`StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR`). Approval menggunakan enum `StatusApproval` (berbeda dari LPJ yang menggunakan `StatusApprovalProposal`).

### Perbedaan Kunci: Project Report vs LPJ

| Aspek | LPJ (Fase 5) | Project Report |
|---|---|---|
| **Level** | Per-frekuensi event (`TanggalFrekuensiPelaksanaanProject`) | Per-program kerja (`ProgramKerja`) |
| **Enum** | `StatusApprovalProposal` | `StatusApproval` |
| **Tabel Approval** | `approval_lpj` | `approval_project_report` |
| **Stage Approval** | 3 stage (Kepala Unit → Keuangan → PLH) | 2 stage (Kepala Unit → PLH) |
| **CashIn** | Ada rekonsiliasi sisa dana | Tidak ada |
| **Prasyarat** | `pelaksanaan_submitted_at` | Semua kewajiban LPJ final approved ED (hard gate di tombol submit) |

---

## 2. Diagram Alur End-to-End

```mermaid
flowchart TD
    subgraph PERSIAPAN["Prasyarat: LPJ Event"]
        LPJ["Semua LPJ frekuensi event<br/>DIAPPROVE_EXECUTIVE_DIRECTOR"]
    end

    subgraph PROJECT_REPORT["Alur Project Report"]
        PR_LIST["📋 ProjectReport Page<br/><small>Daftar ProgramKerja + status</small>"]
        PR_VIEW["📄 ViewProjectReport Page<br/><small>Detail project + relation managers</small>"]
        PR_SUBMIT["🚀 Submit Project Report<br/><small>PIC / PIC_EVENT / UNIT</small>"]
        PR_KU["👤 Kepala Unit Review"]
        PR_PLH["👔 PLH / ED Review"]
        PR_DONE["✅ Approved by ED"]
    end

    LPJ -.->|"Gate submit di ViewProjectReport<br/>(semua LPJ final approved ED)"| PR_VIEW
    PR_LIST -->|"Klik: Lihat Project Report"| PR_VIEW
    PR_VIEW --> PR_SUBMIT
    PR_SUBMIT --> PR_KU
    PR_KU -->|"Approve"| PR_PLH
    PR_KU -->|"Reject + catatan"| PR_SUBMIT
    PR_PLH -->|"Approve"| PR_DONE
    PR_PLH -->|"Reject + catatan"| PR_SUBMIT
```

---

## 3. State Machine Approval

State machine disimpan di tabel `approval_project_report` (kolom `status_approved`), menggunakan enum `StatusApproval`:

```mermaid
stateDiagram-v2
    [*] --> DRAFT: ProgramKerja belum punya ApprovalProjectReport

    DRAFT --> DIAJUKAN: PIC Submit Project Report
    
    DIAJUKAN --> DIAJUKAN_KE_PLH: Kepala Unit Approve
    DIAJUKAN --> DIREJECT_KEPALA_UNIT: Kepala Unit Reject (+ Catatan)

    DIAJUKAN_KE_PLH --> DIAPPROVE_PLH: PLH / ED Approve (Terminal)
    DIAJUKAN_KE_PLH --> DIREJECT_PLH: PLH / ED Reject (+ Catatan)

    DIREJECT_KEPALA_UNIT --> DIAJUKAN: PIC Submit Ulang
    DIREJECT_PLH --> DIAJUKAN: PIC Submit Ulang

    DIAPPROVE_PLH --> [*]: Selesai (Project Report Final)
```

### Enum & Nilai Numerik

| Status | Enum Value | Label | Color |
|---|---|---|---|
| `PENDING` | 0 | Pending | gray |
| `DIAPPROVE_KEPALA_UNIT` | 1 | Approved By Head Unit/Division | success |
| `DIREJECT_KEPALA_UNIT` | 2 | Rejected By Head Unit/Division | danger |
| `DIAJUKAN` | 3 | Submitted | info |
| `DIAJUKAN_KE_PLH` | 4 | Submitted to Executive Director | info |
| `DIREJECT_PLH` | 5 | Rejected By Executive Director | danger |
| `DIAPPROVE_PLH` | 6 | Approved By Executive Director | success |

### Kolom Stamp pada `approval_project_report`

| Kolom | Diisi saat |
|---|---|
| `stamp_waktu_diajukan` | PIC submit / submit ulang |
| `stamp_waktu_under_review` | Kepala Unit approve → status `DIAJUKAN_KE_PLH` |
| `stamp_waktu_diapprove_kepala_unit` | Kepala Unit approve |
| `stamp_waktu_rejected_kepala_unit` | Kepala Unit reject |
| `stamp_waktu_diajukan_ke_plh` | Kepala Unit approve (sama waktu dengan approve KU) |
| `stamp_waktu_diapprove_plh` | PLH approve |
| `stamp_waktu_rejected_plh` | PLH reject |
| `stamp_waktu_approved` | PLH approve (terminal) |
| `catatan` | Diisi saat reject (alasan penolakan) |

---

## 4. Detail Tahapan

### A. Halaman Daftar Project Report

**File:** `app/Filament/Pages/ProgramKerja/ProjectReport.php`

Halaman ini menampilkan semua Program Kerja yang dapat diakses oleh user (via `QueryUtils::applyAccessControl`), dengan kolom:
- Nama project, tanggal mulai/selesai, PIC
- **Event Status**: Menghitung berapa event yang LPJ-nya sudah `DIAPPROVE_EXECUTIVE_DIRECTOR` vs total event
- **Project Report Status**: Status gabungan yang dihitung secara dinamis:

| Kondisi | Status yang Ditampilkan | Warna |
|---|---|---|
| `ApprovalProjectReport` ada + `status_report = 1` | Label dari `status_approved` (Submitted / Approved / Rejected) | Sesuai enum |
| Tidak ada event | `Tidak Ada Event` | gray |
| Tidak ada frekuensi/jadwal | `Belum Ada Jadwal` | gray |
| Belum ada LPJ yang di-submit | `Belum Mengajukan` | danger |
| Semua frekuensi LPJ approved | `Approved` | success |
| Sebagian approved | `Under Review (X/Y Approved)` | info |

### B. Halaman Detail & Submit: ViewProjectReport

**File:** `app/Filament/Resources/ProgramKerjas/Pages/ViewProjectReport.php`

Hub utama yang menampilkan data proyek lengkap melalui 6 Relation Manager:

| Tab / Relation Manager | Konten |
|---|---|
| `Informasi Project` (Infolist) | Data program kerja + catatan penolakan jika rejected |
| `IndikatorOutcomeRelationManager` | Indikator outcome proyek |
| `TanggalPelaksanaanKegiatanRelationManager` | Daftar event dalam proyek |
| `PelaksanaanEventRelationManager` | Status pelaksanaan per event |
| `AnggaranProgramKerjaRelationManager` | Anggaran proyek |
| `RealisasiAnggaranReportRelationManager` | Realisasi anggaran keseluruhan + surplus/defisit |
| `FeedbackRefleksiProgramKerjaRelationManager` | Feedback & refleksi program |

#### Header Actions (Tombol Aksi)

```mermaid
flowchart LR
    subgraph ACTIONS["Header Actions di ViewProjectReport"]
        STATUS["🔵 Status Indicator<br/><small>Disabled badge</small>"]
        CETAK["🖨️ Cetak Project Report<br/><small>PDF, open new tab</small>"]
        SUBMIT["🚀 Submit / Submit Ulang<br/><small>Visible: PIC + draft/rejected</small>"]
        APPROVE["✅ Approve<br/><small>Visible: KU/PLH sesuai stage</small>"]
        REJECT["❌ Reject + Catatan<br/><small>Visible: KU/PLH sesuai stage</small>"]
        CANCEL["🗑️ Batalkan Submit<br/><small>Visible: SUPER_ADMIN only</small>"]
    end
```

### C. Submit Project Report

**Gate LPJ (hard gate):** Submit dan submit ulang hanya dapat dieksekusi bila seluruh kewajiban LPJ pada Program Kerja berstatus `StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR`. Status antara (`DIAJUKAN`, `DIAPPROVE_KEPALA_UNIT`, `DIAJUKAN_KE_EXECUTIVE_DIRECTOR`), status rejected, dan belum adanya record LPJ semuanya memblokir. Event beranggaran maupun tidak beranggaran memakai definisi final yang sama; pada event tidak beranggaran Kepala Unit memang langsung menetapkan status final tersebut. Evaluasi memakai `LpjBudgetHelper::evaluateProgramKerjaLpjCompletion()`:

- Event multi-tanggal (Bulanan, Bulan2, Kuartal): satu kewajiban per frekuensi.
- Event single-tanggal, termasuk `frekuensi = null`: satu kewajiban per event; lolos bila ada satu frekuensi pada event itu yang LPJ-nya final approved.
- Event tanpa frekuensi dan Program Kerja tanpa event tidak memenuhi gate.

Di UI tombol tetap terlihat bila aktor dan status Project Report memenuhi syarat, tetapi menjadi disabled dengan tooltip jumlah LPJ yang belum disetujui penuh. Handler action memeriksa ulang aktor, status approval, dan gate di server sebelum menulis data, sehingga pemanggilan langsung melewati UI tetap ditolak tanpa mutasi.

**Siapa:** PIC / PIC_EVENT / UNIT / SUPER_ADMIN / MANAJEMEN, atau aktor yang terdaftar sebagai PIC proyek via `ProgramKerjaPicPicker::getPicAktor()`.

**Kapan visible:**
- Belum ada `ApprovalProjectReport` → visible
- `status_report` belum diset → visible  
- Status = `PENDING`, `DIREJECT_KEPALA_UNIT`, atau `DIREJECT_PLH` → visible (submit ulang)

**Eksekusi (`ViewProjectReport.php:125-155`):**
- **Alur Reguler (PIC Sekolah / Unit)**:
  ```php
  ApprovalProjectReport::updateOrCreate(
      ['id_program_kerja' => $record->id],
      [
          'status_report' => 1,
          'status_approved' => StatusApproval::DIAJUKAN,
          'stamp_waktu_diajukan' => now(),
      ]
  );
  ```
- **Alur MANAJEMEN (`isManajemenProject()` / role MANAJEMEN)**:
  Melewati tahap review Kepala Unit dan langsung masuk ke antrean Direktur Pelaksana (PLH):
  ```php
  ApprovalProjectReport::updateOrCreate(
      ['id_program_kerja' => $record->id],
      [
          'status_report' => 1,
          'status_approved' => StatusApproval::DIAJUKAN_KE_PLH,
          'stamp_waktu_diajukan' => now(),
          'stamp_waktu_under_review' => now(),
          'stamp_waktu_diapprove_kepala_unit' => now(),
          'stamp_waktu_diajukan_ke_plh' => now(),
      ]
  );
  ```

### D. Approval Stage 1: Kepala Unit

**Siapa:** `KEPALA_UNIT` (harus `id_organization` sama dengan Program Kerja) atau `SUPER_ADMIN`.

**Kondisi visible:** `status_approved === StatusApproval::DIAJUKAN`

**Aksi Approve (`ViewProjectReport.php:171-178`):**
- `status_approved` → `DIAJUKAN_KE_PLH`
- `status_under_review` → `1`
- `stamp_waktu_under_review`, `stamp_waktu_diapprove_kepala_unit`, `stamp_waktu_diajukan_ke_plh` → `now()`

**Aksi Reject (`ViewProjectReport.php:236-241`):**
- `status_approved` → `DIREJECT_KEPALA_UNIT`
- `stamp_waktu_rejected_kepala_unit` → `now()`
- `catatan` → diisi dari form textarea (wajib)

### E. Approval Stage 2: PLH / Executive Director

**Siapa:** `PLH` atau `SUPER_ADMIN`.

**Kondisi visible:** `status_approved === StatusApproval::DIAJUKAN_KE_PLH`

**Aksi Approve (`ViewProjectReport.php:184-189`):**
- `status_approved` → `DIAPPROVE_PLH` (terminal sukses)
- `stamp_waktu_approved`, `stamp_waktu_diapprove_plh` → `now()`

**Aksi Reject (`ViewProjectReport.php:247-252`):**
- `status_approved` → `DIREJECT_PLH`
- `stamp_waktu_rejected_plh` → `now()`
- `catatan` → diisi dari form textarea (wajib)

### F. Batalkan Submit (SUPER_ADMIN Only)

**Siapa:** `SUPER_ADMIN` saja.

**Kapan visible:** `ApprovalProjectReport` ada dan `status_report = 1` (sudah pernah submit).

**Aksi (`ViewProjectReport.php:275-279`):**
- Menghapus seluruh rekor `ApprovalProjectReport` → status kembali ke Draft.

---

## 5. Entry Point Kedua: ApprovalProjectReport Page

**File:** `app/Filament/Pages/ProgramKerja/ApprovalProjectReport.php`

Halaman tabel khusus approver dengan fitur:

### Tab per Role

| Role | Tab Default | Tab Tersedia |
|---|---|---|
| **KEPALA_UNIT** | Submitted | Submitted (`DIAJUKAN`), Approved (`DIAPPROVE_KU + DIAJUKAN_KE_PLH + DIAPPROVE_PLH`), Rejected (`DIREJECT_KU`) |
| **PLH** | Submitted to ED | Submitted to ED (`DIAJUKAN_KE_PLH`), Approved (`DIAPPROVE_PLH`), Rejected (`DIREJECT_PLH`) |
| **SUPER_ADMIN** | Submitted | Submitted (`DIAJUKAN + DIAJUKAN_KE_PLH`), Approved (`DIAPPROVE_PLH`), Rejected (`DIREJECT_KU + DIREJECT_PLH`) |

### Bulk Approve

`ApprovalProjectReport.php` mendukung **bulk approve** via toolbar action — approver dapat memilih beberapa Project Report sekaligus dan meng-approve massal. Logika sama dengan approve individual.

---

## 6. Notifikasi

### A. Notifikasi Diajukan (untuk Approver)

**File:** `app/Livewire/ProgramKerja/ProjectReportDiajukanNotification.php`

- **Target role:** `KEPALA_UNIT`, `PLH`, `SUPER_ADMIN`
- **Query:**
  - KEPALA_UNIT → report dengan `status_approved = DIAJUKAN` di unit-nya
  - PLH → report dengan `status_approved = DIAJUKAN_KE_PLH`
  - SUPER_ADMIN → kedua status di atas
- Klik redirect ke `view-project-report`

### B. Notifikasi Rejected (untuk PIC)

**File:** `app/Livewire/ProgramKerja/ProjectReportRejectedNotification.php`

- **Target role:** `PIC`, `PIC_EVENT`, `UNIT`
- **Query:** report dengan `status_approved IN (DIREJECT_KEPALA_UNIT, DIREJECT_PLH)`
- PIC melihat catatan penolakan dan dapat men-submit ulang

---

## 7. Matriks Role / Level

| Page / Resource | Role | Hak Akses & Aksi |
|---|---|---|
| `ProjectReport` (list) | Semua (via `QueryUtils`) | Melihat daftar proyek + status. Klik → `ViewProjectReport` |
| `ProjectReport` (list) | KEPALA_UNIT, SUPER_ADMIN | Aksi baris "Ganti PIC Project" (hanya jika PIC proker bukan PIC event) |
| `ViewProjectReport` | PIC / PIC_EVENT / UNIT / MANAJEMEN | Submit / submit ulang Project Report, cetak PDF (khusus Manajemen: submit langsung melompat ke antrean PLH) |
| `ViewProjectReport` | KEPALA_UNIT, SUPER_ADMIN | Aksi header "Ganti PIC Project" (hanya jika PIC proker bukan PIC event) |
| `ViewProjectReport` | KEPALA_UNIT | Approve/Reject Stage 1 (unit sendiri) |
| `ViewProjectReport` | PLH | Approve/Reject Stage 2 (final) |
| `ViewProjectReport` | SUPER_ADMIN | Approve/Reject semua stage + batalkan submit |
| `ApprovalProjectReport` | KEPALA_UNIT | List + approve/reject Stage 1 (+ bulk approve) |
| `ApprovalProjectReport` | PLH | List + approve/reject Stage 2 (+ bulk approve) |
| `ApprovalProjectReport` | SUPER_ADMIN | List semua + approve/reject semua stage (+ bulk approve) |
| `ProjectReportDiajukanNotification` | KEPALA_UNIT, PLH, SUPER_ADMIN | Dropdown notifikasi pending di header |
| `ProjectReportRejectedNotification` | PIC, PIC_EVENT, UNIT | Dropdown notifikasi penolakan di header |

---

## 7.1. Penanganan Edge Case: Pengalihan PIC Project dari PIC Event (Reassign PIC)

Terdapat edge case di mana pegawai yang ditunjuk sebagai PIC Project saat perencanaan:
1. **Tidak menjadi PIC Event sama sekali** pada kegiatan-kegiatan di bawah project tersebut.
2. Telah **keluar dari yayasan / resign / non-aktif** saat project memasuki tahap penyusunan Project Report.

Kondisi ini menyebabkan `IndikatorOutcomeRelationManager` terkunci *read-only* bagi PIC Event dan Project Report tidak dapat diajukan secara resmi.

### Mekanisme Solusi (`ReassignProgramKerjaPicService`)

Aplikasi menyediakan aksi modal **"Ganti PIC Project"** pada tabel `ProjectReport` dan halaman `ViewProjectReport`:
- **Aturan Kemunculan (Visibility Guard)**:
  - Hanya dapat diakses oleh `SUPER_ADMIN` atau `KEPALA_UNIT` (untuk project milik unitnya / anti-IDOR).
  - **Hanya muncul apabila PIC Project saat ini tidak terdaftar sebagai salah satu PIC Event pada project tersebut sama sekali** (`canReassign`).
- **Opsi Pegawai Pengganti**:
  - Daftar pilihan dropdown pada modal dibatasi secara ketat **hanya bersumber dari daftar PIC Event (aktif)** pada kegiatan di project tersebut.
- **Eksekusi & Dampak Transisi**:
  1. Rekor `aktor` dengan `id_peran = PicProject::getId()` diperbarui ke `id_employee` PIC Event yang dipilih.
  2. Akun user pegawai baru otomatis dijamin memiliki role `'PIC'` via `CreateUserForEmployee`.
  3. Tombol aksi "Ganti PIC Project" **otomatis menghilang** karena PIC Project kini sudah merupakan salah satu PIC Event.
  4. PIC Event yang kini merangkap sebagai PIC Project memperoleh akses penuh untuk melengkapi Indikator Outcome (`aktual` dan `attachment`) serta melakukan *Submit Project Report*.

---

## 8. Caveats (Catatan Khusus)

1. **Prasyarat LPJ Final Approved (Hard Gate)**: Submit dan submit ulang Project Report diblokir sampai semua kewajiban LPJ final approved ED. Kolom `Event Status` pada halaman daftar tetap merupakan indikator visual terpisah dan tidak dipakai sebagai satu-satunya penentu pada tombol submit.
2. **Tidak Ada Stage Keuangan**: Approval Project Report hanya 2 stage (Kepala Unit → PLH), tidak melalui Keuangan. Ini karena rekonsiliasi keuangan sudah dilakukan di level LPJ per-event.
3. **Enum Berbeda**: Project Report menggunakan `StatusApproval` (ProgramKerja-level), bukan `StatusApprovalProposal` (LPJ-level). Perhatikan bahwa kedua enum memiliki case name yang sama tapi value berbeda.
4. **Tanpa DB::transaction**: Aksi submit dan approve di `ViewProjectReport.php` **tidak** dibungkus `DB::transaction` (hanya single write `updateOrCreate` / `update`, jadi risiko inkonsistensi rendah).
5. **Catatan Penolakan**: Section "Catatan Penolakan Report" ditampilkan di atas infolist `ViewProjectReport` saat status = `DIREJECT_KEPALA_UNIT` atau `DIREJECT_PLH`, sehingga PIC langsung melihat alasan penolakan saat membuka halaman.
6. **Cetak PDF**: Tombol "Cetak Project Report" selalu visible dan mengarah ke route `cetak.project-report`, membuka di tab baru.

---

## 9. Rollback One-Off Submit Lama

Submit Project Report yang terlanjur masuk sebelum gate berlaku dirollback menjadi belum submit melalui artisan command [`RollbackIncompleteProjectReportSubmitsCommand`](../../../app/Console/Commands/RollbackIncompleteProjectReportSubmitsCommand.php):

```bash
php artisan project-report:rollback-incomplete-lpj-submits                 # dry-run (default)
php artisan project-report:rollback-incomplete-lpj-submits --execute       # eksekusi rollback
php artisan project-report:rollback-incomplete-lpj-submits --execute --id={programKerjaId}
php artisan project-report:rollback-incomplete-lpj-submits --csv=path.csv  # daftar kandidat dan hasil
```

- Kandidat: `status_report = 1` dengan status `PENDING`, `DIAJUKAN`, `DIAPPROVE_KEPALA_UNIT`, `DIAJUKAN_KE_PLH`, atau `DIAPPROVE_PLH`, dan gate LPJ belum lengkap pada saat execute.
- Rollback menghapus baris `ApprovalProjectReport` (sama seperti Batalkan Submit), sehingga status kembali Draft/belum submit dan submit ulang tetap dikawal gate.
- Record rejected **tidak** dihapus agar catatan penolakan tetap terlihat PIC; submit ulangnya diblokir oleh gate sampai LPJ lengkap.
- Record dengan gate lengkap tidak disentuh. Eksekusi memeriksa ulang status dan gate per record di dalam transaksi, sehingga perubahan di antara dry-run dan execute dilewati dengan aman. Command idempotent.
- Cetak PDF existing tidak diperiksa dari status approval; rollback tidak mengubah isi dokumen yang sudah terlanjur dicetak.

## 10. File Terkait

**Filament Pages**
- `app/Filament/Pages/ProgramKerja/ProjectReport.php` — List utama ProgramKerja + status
- `app/Filament/Pages/ProgramKerja/ApprovalProjectReport.php` — Antrian approval (Kepala Unit / PLH)
- `app/Filament/Resources/ProgramKerjas/Pages/ViewProjectReport.php` — Detail + submit + approve/reject

**Relation Managers**
- `app/Filament/Resources/ProgramKerjas/RelationManagers/IndikatorOutcomeRelationManager.php`
- `app/Filament/Resources/ProgramKerjas/RelationManagers/TanggalPelaksanaanKegiatanRelationManager.php`
- `app/Filament/Resources/ProgramKerjas/RelationManagers/PelaksanaanEventRelationManager.php`
- `app/Filament/Resources/ProgramKerjas/RelationManagers/AnggaranProgramKerjaRelationManager.php`
- `app/Filament/Resources/ProgramKerjas/RelationManagers/RealisasiAnggaranReportRelationManager.php`
- `app/Filament/Resources/ProgramKerjas/RelationManagers/FeedbackRefleksiProgramKerjaRelationManager.php`

**Gate & Rollback**
- `app/Utils/Budget/LpjBudgetHelper.php` — `evaluateProgramKerjaLpjCompletion()` (gate LPJ final approved)
- `app/Console/Commands/RollbackIncompleteProjectReportSubmitsCommand.php` — rollback one-off submit lama (dry-run default)

**Models & Enums**
- `app/Models/ProgramKerja.php` — relasi `approvalProjectReport()` (hasOne)
- `app/Models/ApprovalProjectReport.php` — tabel `approval_project_report`
- `app/Enums/StatusApproval.php` — enum 7 status (PENDING → DIAPPROVE_PLH)

**Livewire Notifications**
- `app/Livewire/ProgramKerja/ProjectReportDiajukanNotification.php` — notifikasi untuk approver
- `app/Livewire/ProgramKerja/ProjectReportRejectedNotification.php` — notifikasi rejected untuk PIC

**Cetak**
- Route: `cetak.project-report` → `CetakProjectReportController`
