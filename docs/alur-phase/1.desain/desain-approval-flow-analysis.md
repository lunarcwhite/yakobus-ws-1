# Analisa Alur Approval Desain — ProgramKerja

> Analisa flow approval fase Desain berdasarkan [`alur_fase_desain.md`](alur_fase_desain.md), kode sumber aktual (`app/Models/ProgramKerja.php`, `app/Services/ProgramKerjaStatusUpdater.php`, `app/Enums/StatusApproval.php`), dan referensi [`lpj-approval-flow-analysis.md`](../5.pelaporan/lpj-approval-flow-analysis.md) + [`event_transition.md`](../event_transition.md).

---

## 1. Ringkasan Fase Desain

Fase **Desain** adalah fase pertama dari 5 fase lifecycle event (`Desain → Perencanaan → Persiapan → Pelaksanaan → Evaluasi`). Fase ini mengontrol approval project (ProgramKerja) melalui field `status_approval` sebelum project boleh masuk ke fase Perencanaan.

**Terminal gate**: `status_approval = DIAPPROVE_PLH` **DAN** data sinkronisasi lengkap → transisi ke fase Perencanaan.

---

## 2. State Machine — Desain Approval

### 2.1 Diagram State

```mermaid
stateDiagram-v2
    [*] --> PENDING: Project dibuat (default)
    
    PENDING --> DIAJUKAN: UNIT/PIC submit
    PENDING --> DIAJUKAN_KE_PLH: UNIT/PIC fast-track (GA1/GA2)
    
    DIAJUKAN --> DIAPPROVE_KEPALA_UNIT: Kepala Unit approve
    DIAJUKAN --> DIREJECT_KEPALA_UNIT: Kepala Unit reject
    
    DIAPPROVE_KEPALA_UNIT --> DIAJUKAN_KE_PLH: Kepala Unit ajukan ke PLH
    
    DIAJUKAN_KE_PLH --> DIAPPROVE_PLH: PLH approve
    DIAJUKAN_KE_PLH --> DIREJECT_PLH: PLH reject
    
    DIREJECT_KEPALA_UNIT --> DIAJUKAN: UNIT/PIC resubmit
    DIREJECT_PLH --> DIAJUKAN: UNIT/PIC resubmit (normal)
    DIREJECT_PLH --> DIAJUKAN_KE_PLH: UNIT/PIC resubmit (fast-track GA1/GA2)
    
    DIAPPROVE_PLH --> [*]: Terminal → Fase Perencanaan
```

### 2.2 Tabel Status (`StatusApproval` Enum)

| Konstanta | Nilai | Label | Warna | Peran dalam Flow |
|---|---|---|---|---|
| `PENDING` | 0 | Pending | gray | Draft awal, project belum diajukan |
| `DIAJUKAN` | 3 | Submitted | info | Diajukan ke Kepala Unit untuk review |
| `DIAPPROVE_KEPALA_UNIT` | 1 | Approved By Head Unit/Division | success | Disetujui Kepala Unit, menunggu diteruskan ke PLH |
| `DIREJECT_KEPALA_UNIT` | 2 | Rejected By Head Unit/Division | danger | Ditolak Kepala Unit, perlu revisi & resubmit |
| `DIAJUKAN_KE_PLH` | 4 | Submitted to Executive Director | info | Diteruskan ke PLH/Executive Director |
| `DIREJECT_PLH` | 5 | Rejected By Executive Director | danger | Ditolak PLH, perlu revisi & resubmit |
| `DIAPPROVE_PLH` | 6 | Approved By Executive Director | success | **Terminal** — project siap ke fase Perencanaan |

### 2.3 Transition Map (dari `ProgramKerjaStatusUpdater`)

```
PENDING(0)               → [DIAJUKAN(3)]
DIAJUKAN(3)              → [DIAPPROVE_KEPALA_UNIT(1), DIREJECT_KEPALA_UNIT(2)]
DIAPPROVE_KEPALA_UNIT(1) → [DIAJUKAN_KE_PLH(4)]
DIAJUKAN_KE_PLH(4)       → [DIAPPROVE_PLH(6), DIREJECT_PLH(5)]
DIREJECT_KEPALA_UNIT(2)  → [DIAJUKAN(3)]
DIREJECT_PLH(5)          → [DIAJUKAN(3), DIAJUKAN_KE_PLH(4)]
DIAPPROVE_PLH(6)         → []  // terminal
```

> **Catatan:** Transisi `DIAJUKAN_KE_PLH → DIAJUKAN` **tidak diizinkan**. Sekali diteruskan ke PLH, tidak bisa ditarik kembali ke level Kepala Unit.

---

## 3. Flow Diagram — Full Approval Journey

```mermaid
flowchart TD
    A["🆕 UNIT/PIC membuat Project"] --> B{"Organisasi GA1/GA2?"}
    
    B -->|Ya| C["Fast-track: PENDING → DIAJUKAN_KE_PLH<br/>Phase: Diajukan Langsung ke PLH (ED)"]
    B -->|Tidak| D["Normal: PENDING → DIAJUKAN<br/>Phase: Diajukan<br/>📌 stamp: stamps_diajukan + SLA 5 hari kerja"]
    
    D --> E{"Kepala Unit Review"}
    E -->|✅ Approve| F["DIAJUKAN → DIAPPROVE_KEPALA_UNIT<br/>Phase: Approved<br/>📌 stamp: stamps_diapprove_kepala_unit"]
    E -->|❌ Reject| G["DIAJUKAN → DIREJECT_KEPALA_UNIT<br/>Phase: Rejected<br/>📝 Buat RevisiProgramKerja (status_revisi=1)"]
    
    F --> H["Kepala Unit teruskan ke PLH<br/>DIAPPROVE_KEPALA_UNIT → DIAJUKAN_KE_PLH<br/>Phase: Approved"]
    
    C --> I{"PLH / Executive Director Review"}
    H --> I
    
    I -->|✅ Approve| J["DIAJUKAN_KE_PLH → DIAPPROVE_PLH<br/>Phase: Approved<br/>📌 stamp: stamps_diapprove_plh"]
    I -->|❌ Reject| K["DIAJUKAN_KE_PLH → DIREJECT_PLH<br/>Phase: Rejected<br/>📝 Buat RevisiProgramKerja (status_revisi=2)"]
    
    G --> L{"UNIT/PIC revisi & resubmit"}
    K --> L
    
    L -->|Normal| D
    L -->|Fast-track GA1/GA2| C
    
    J --> M["✅ TERMINAL: DIAPPROVE_PLH<br/>→ Cek sinkronisasi data<br/>→ Transisi ke Fase Perencanaan"]
    
    style A fill:#e3f2fd
    style J fill:#c8e6c9
    style M fill:#a5d6a7
    style G fill:#ffcdd2
    style K fill:#ffcdd2
```

---

## 4. Detail Per Transisi

### 4.1 Submit Project — `PENDING → DIAJUKAN` / `DIAJUKAN_KE_PLH`

| Aspek | Detail |
|---|---|
| **Role** | UNIT / PIC |
| **Trigger** | `app/Filament/Actions/AjukanProgramKerjaAction.php` |
| **Prasyarat** | `isComplete()` = true (semua field wajib terisi), organisasi = user's org atau role PIC |
| **Guard** | `StatusApproval::showForEditable()` = `[PENDING, DIREJECT_KEPALA_UNIT, DIREJECT_PLH]` |
| **Fast-track** | Organisasi `GA1` / `GA2` → langsung `DIAJUKAN_KE_PLH`, skip Kepala Unit |
| **Side effects** | Catatan bentrok → `catatanProgramKerja`, dibungkus `DB::transaction` |
| **Stamp** | `stamps_diajukan` + `batas_waktu_diapprove` (SLA 5 hari kerja) — hanya untuk target `DIAJUKAN` |

#### Validasi `isComplete()` (`app/Models/ProgramKerja.php:100-231`)

Data yang wajib lengkap sebelum submit:
- `nama_program_kerja`, `id_tahun_pelajaran`, `latar_belakang_kebutuhan_isu`, `latar_belakang_konteks`
- `tanggal_mulai_rentang_program` + `tanggal_selesai_rentang_program`
- `kriteria_sasaran_peserta`, `id_tujuan_strategis`, `id_kategori_outcome`
- Minimal 1 `Outcome` dengan `indikatorOutcome` dan `outputOutcome` terisi
- Minimal 1 `TanggalPelaksanaanKegiatan` dengan peserta terisi
- Ada RACI aktor dengan peran **PIC Project**
- Semua `FaseAktifitas` memiliki `FaseProgramKerja` + `AktivitasKunci` yang terisi
- Budget tidak melebihi `max_anggaran` (jika di-set)

---

### 4.2 Approve Kepala Unit — `DIAJUKAN → DIAPPROVE_KEPALA_UNIT`

| Aspek | Detail |
|---|---|
| **Role** | KEPALA_UNIT |
| **Trigger** | `app/Filament/Actions/ApproveProgramKerjaAction.php` (single), bulk via `ApprovalProgramKerjasTable` |
| **Entry point** | `ViewProgramKerja` header action, `ApprovalProgramKerjaResource` table action |
| **Phase** | `'Approved'` |
| **Stamp** | `stamps_diapprove_kepala_unit = now()` |

---

### 4.3 Reject Kepala Unit — `DIAJUKAN → DIREJECT_KEPALA_UNIT`

| Aspek | Detail |
|---|---|
| **Role** | KEPALA_UNIT |
| **Trigger** | `app/Filament/Resources/ProgramKerjas/Pages/RejectProgramKerja.php` (page) |
| **Entry point** | `ViewProgramKerja` action "Reject project" → redirect ke page reject |
| **Phase** | `'Rejected'` |
| **Side effects** | Buat `RevisiProgramKerja` via `BuatCatatanRevisi` (`status_revisi = 1`) |
| **Stamp** | ❌ Reject tidak menulis stamp |

---

### 4.4 Teruskan ke PLH — `DIAPPROVE_KEPALA_UNIT → DIAJUKAN_KE_PLH`

| Aspek | Detail |
|---|---|
| **Role** | KEPALA_UNIT |
| **Trigger** | `app/Filament/Pages/ProgramKerja/AjukanKePlh.php` (single + bulk) |
| **Phase** | `'Approved'` |
| **Stamp** | ❌ Tidak menulis stamp (bukan milestone stamp) |

---

### 4.5 PLH Approve — `DIAJUKAN_KE_PLH → DIAPPROVE_PLH`

| Aspek | Detail |
|---|---|
| **Role** | PLH |
| **Trigger** | `ViewProgramKerja.php` (single), `ApprovalProgramKerjasTable` (single+bulk), `CatatanExecutiveProgramKerja` (approve with notes), `ApprovalProgramKerjaPLHSTable` (mass per unit) |
| **Phase** | `'Approved'` (atau `null` untuk mass per unit) |
| **Stamp** | `stamps_diapprove_plh = now()` |
| **Catatan** | `CatatanExecutiveProgramKerja` bisa buat revisi via `BuatCatatanRevisi` saat approve |

---

### 4.6 PLH Reject — `DIAJUKAN_KE_PLH → DIREJECT_PLH`

| Aspek | Detail |
|---|---|
| **Role** | PLH |
| **Trigger** | `ViewProgramKerja.php` (single), `ApprovalProgramKerjasTable` (single+bulk), `CatatanExecutiveProgramKerja`, `ApprovalProgramKerjaPLHSTable` (mass per unit) |
| **Phase** | `'Rejected'` (atau `null` untuk mass) |
| **Side effects** | Mass reject via `ApprovalProgramKerjaPLHSTable`: `RevisiProgramKerja` (`bagian='catatan dari Executive Director'`, `status_revisi=2`) |
| **Stamp** | ❌ Reject tidak menulis stamp |

---

### 4.7 Resubmit setelah Reject

| Dari | Ke | Kondisi |
|---|---|---|
| `DIREJECT_KEPALA_UNIT` | `DIAJUKAN` | Selalu — resubmit normal |
| `DIREJECT_PLH` | `DIAJUKAN` | Non-fast-track org |
| `DIREJECT_PLH` | `DIAJUKAN_KE_PLH` | Fast-track GA1/GA2 — skip Kepala Unit lagi |

**Trigger**: `ProgramKerjasTable.php:589-608` (bulk resubmit)

---

## 5. Entry Points & Role Matrix

```mermaid
flowchart LR
    subgraph "UNIT / PIC"
        A1["ProgramKerjaResource<br/>(Create/Edit Project)"]
        A2["AjukanProgramKerjaAction<br/>(Submit)"]
        A3["ProgramKerjasTable<br/>(Resubmit setelah reject)"]
    end
    
    subgraph "KEPALA UNIT"
        B1["ApprovalProgramKerjaResource<br/>(Antrian approve/reject)"]
        B2["AjukanKePlh Page<br/>(Teruskan ke PLH)"]
        B3["ViewProgramKerja<br/>(Approve/Reject single)"]
    end
    
    subgraph "PLH / Executive Director"
        C1["ApprovalProgramKerjaResource<br/>(Approve/Reject single+bulk)"]
        C2["ApprovalProgramKerjaPLHResource<br/>(Mass approve/reject per unit)"]
        C3["ViewProgramKerja<br/>(Approve/Reject single)"]
        C4["CatatanExecutiveProgramKerja<br/>(Approve/Reject with notes)"]
    end
    
    subgraph "MANAJEMEN"
        D1["InputProjectManajemen<br/>(Bypass → langsung DIAPPROVE_PLH)"]
    end
```

| Resource / Page | Siapa Lihat | Transisi Yang Dipicu |
|---|---|---|
| `ProgramKerjaResource` | Semua (shield-gated) | UNIT: submit; KU: approve/reject; PLH: approve/reject PLH |
| `ApprovalProgramKerjaResource` | KEPALA_UNIT (`checkIfKepalaUnit`) + PLH | KU: approve→`DIAPPROVE_KU`, reject→`DIREJECT_KU`; PLH: approve/reject `DIAJUKAN_KE_PLH` |
| `AjukanKePlh` Page | KEPALA_UNIT (page shield) | KU: `DIAPPROVE_KU → DIAJUKAN_KE_PLH` |
| `ApprovalProgramKerjaPLHResource` | PLH / SUPER_ADMIN (shield) | PLH: mass approve/reject per unit |
| `AnggaranProgramKerjaResource` | Semua kecuali MANAJEMEN | **Tanpa transisi status** — hanya budget CRUD |
| `InputProjectManajemen` Page | MANAJEMEN (shield) | **Bypass**: langsung `DIAPPROVE_PLH` |

---

## 6. Kolom Database Terkait

### 6.1 Kolom pada tabel `program_kerja`

| Kolom | Tipe | Ditulis Saat | Keterangan |
|---|---|---|---|
| `status_approval` | integer, default 0 | Setiap transisi | Cast ke `StatusApproval` enum |
| `status_changed_by` | string, nullable | Setiap transisi | `'Unit'` / `'Kepala Unit'` / `'PLH'` |
| `status_phase` | string, nullable | Setiap transisi (jika `$phase !== null`) | `'Diajukan'` / `'Approved'` / `'Rejected'` / `'Diajukan Langsung ke PLH (ED)'` |
| `stamps_diajukan` | dateTime, nullable | Target `DIAJUKAN` | Timestamp submit |
| `stamps_diapprove_kepala_unit` | dateTime, nullable | Target `DIAPPROVE_KEPALA_UNIT` | Timestamp approve KU |
| `stamps_diapprove_plh` | dateTime, nullable | Target `DIAPPROVE_PLH` | Timestamp approve PLH (terminal) |
| `batas_waktu_diapprove` | dateTime, nullable | Target `DIAJUKAN` | SLA `now()->addWeekdays(5)` |

### 6.2 Tabel pendukung

| Tabel / Model | Fungsi |
|---|---|
| `RevisiProgramKerja` | Catatan revisi saat reject (via `BuatCatatanRevisi`) |
| `CatatanProgramKerja` | Catatan umum (bentrok jadwal, catatan ED) |

---

## 7. Pola Stamp & SLA

```mermaid
gantt
    title Timeline Stamp Approval Desain
    dateFormat YYYY-MM-DD
    
    section Submit
    stamps_diajukan + SLA 5 hari kerja    :milestone, m1, 2026-01-01, 0d
    
    section Kepala Unit
    stamps_diapprove_kepala_unit           :milestone, m2, 2026-01-03, 0d
    
    section PLH
    stamps_diapprove_plh (terminal)        :milestone, m3, 2026-01-06, 0d
```

**Konvensi naming stamp**: `stamps_` + verb-Indonesia + aktor (snake_case)
- **Hanya milestone approve/submit** yang dapat stamp
- **Reject tidak menulis stamp** — hanya flip status + buat `RevisiProgramKerja`

---

## 8. Jalur Khusus

### 8.1 Fast-track GA1/GA2
- Organisasi `GA1` / `GA2`: submit langsung `PENDING → DIAJUKAN_KE_PLH`
- Skip Kepala Unit sepenuhnya
- Resubmit setelah `DIREJECT_PLH` juga langsung ke `DIAJUKAN_KE_PLH`
- Logika: `AjukanProgramKerjaAction.php:134-138`

### 8.2 Bypass MANAJEMEN
- `InputProjectManajemen` membuat project langsung `DIAPPROVE_PLH`
- `status_phase = 'Planning'`, `status_input_project = Utama`
- Melewati seluruh pipeline approval

### 8.3 Reject + Revisi
- `BuatCatatanRevisi::execute` membuat `RevisiProgramKerja`
- `status_revisi = 1` (reject Kepala Unit) / `= 2` (reject PLH)
- `storeManualRevisi` (dari form `revisi[]`) + `storeAutoRevisi` (dari `revisi_issue_picker[]`)
- PLH bisa beri catatan saja tanpa ubah status (via `CatatanExecutiveProgramKerja` save)

---

## 9. Gate Transisi ke Fase Perencanaan

Setelah `DIAPPROVE_PLH` (terminal fase Desain), transisi ke fase Perencanaan **masih memerlukan**:

1. **`status_approval = DIAPPROVE_PLH`** (skor Desain = 10)
2. **Sinkronisasi data lengkap**: `LinimasaProgramKerja::whereNotNull('id_aktivitas_kunci')→exists()`
   - User harus klik "Tarik data linimasa event" di `LinimasaProgramKerjaRelationManager`
   - Ini meng-copy `AktivitasKunci` → `LinimasaProgramKerja` dan membuat task Planning hardcoded

Referensi: [`event_transition.md` §3.2](../event_transition.md)

---

## 10. Editabilitas Project

| Status | Editable? | Keterangan |
|---|---|---|
| `PENDING` | ✅ Ya | Draft, bebas edit |
| `DIREJECT_KEPALA_UNIT` | ✅ Ya | Revisi setelah reject KU |
| `DIREJECT_PLH` | ✅ Ya | Revisi setelah reject PLH |
| `DIAJUKAN` | ❌ Tidak | Terkunci, menunggu approve KU |
| `DIAPPROVE_KEPALA_UNIT` | ❌ Tidak | Terkunci, menunggu diteruskan ke PLH |
| `DIAJUKAN_KE_PLH` | ❌ Tidak | Terkunci, menunggu approve PLH |
| `DIAPPROVE_PLH` | ❌ Tidak | Terminal, sudah approved |

Definisi bucket: `showForEditable()` vs `hiddenForEditable()` di `app/Enums/StatusApproval.php:51-68`

---

## 11. Perbandingan dengan Flow LPJ

| Aspek | Desain (ProgramKerja) | LPJ (ApprovalLpj) |
|---|---|---|
| **Enum** | `StatusApproval` (7 cases, int 0-6) | `StatusApprovalProposal` (13+ cases) |
| **Model** | `ProgramKerja` (field `status_approval`) | `ApprovalLpj` (field `status_approved`) |
| **Service** | `ProgramKerjaStatusUpdater` (transition map + guard) | Inline logic di `ApprovalLpj.php` / `ViewLpj.php` |
| **Stamp convention** | `stamps_*` | `stamp_waktu_*` |
| **Stages** | UNIT → KU → PLH (3 level) | PIC → KU → Keuangan → PLH (4 level) |
| **Fast-track** | GA1/GA2 skip KU | Tidak ada |
| **SLA** | 5 hari kerja (cosmetic) | 7 hari kerja (cosmetic) |
| **CashIn** | Tidak ada | PLH approve buat CashIn |

---

## 12. File Terkait (Index)

### Enum & Service
| File | Peran |
|---|---|
| `app/Enums/StatusApproval.php` | Enum status + helper bucket |
| `app/Services/ProgramKerjaStatusUpdater.php` | Transition map + update/payload |
| `app/Services/BuatCatatanRevisi.php` | Pembuatan revisi saat reject |

### Model
| File | Peran |
|---|---|
| `app/Models/ProgramKerja.php` | Model utama, `$fillable` + `isComplete()` + `LogsActivity` |
| `app/Models/RevisiProgramKerja.php` | Catatan revisi |
| `app/Models/CatatanProgramKerja.php` | Catatan umum |

### Filament Actions
| File | Transisi |
|---|---|
| `app/Filament/Actions/AjukanProgramKerjaAction.php` | `PENDING → DIAJUKAN` / `DIAJUKAN_KE_PLH` |
| `app/Filament/Actions/ApproveProgramKerjaAction.php` | `DIAJUKAN → DIAPPROVE_KEPALA_UNIT` |

### Filament Pages
| File | Peran |
|---|---|
| `app/Filament/Resources/ProgramKerjas/Pages/ViewProgramKerja.php` | Hub approval actions (KU + PLH) |
| `app/Filament/Resources/ProgramKerjas/Pages/RejectProgramKerja.php` | Page reject oleh KU |
| `app/Filament/Resources/ProgramKerjas/Pages/CatatanExecutiveProgramKerja.php` | PLH catatan + approve/reject |
| `app/Filament/Pages/ProgramKerja/AjukanKePlh.php` | KU teruskan ke PLH |

### Filament Resources & Tables
| File | Peran |
|---|---|
| `app/Filament/Resources/ProgramKerjas/ProgramKerjaResource.php` | Hub CRUD + approval pages |
| `app/Filament/Resources/ApprovalProgramKerjas/ApprovalProgramKerjaResource.php` | Antrian approval KU + PLH |
| `app/Filament/Resources/ApprovalProgramKerjaPLHS/ApprovalProgramKerjaPLHResource.php` | PLH mass approve/reject per unit |

### Dokumen Pasangan
| File | Peran |
|---|---|
| [`event_transition.md`](../event_transition.md) | Konsumsi `status_approval` (skor + gate Desain→Perencanaan) |
| [`alur_fase_desain.md`](alur_fase_desain.md) | Dokumentasi produksi `status_approval` (state machine source) |
