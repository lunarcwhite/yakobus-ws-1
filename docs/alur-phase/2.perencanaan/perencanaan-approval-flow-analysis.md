# Analisa Flow Approval Perencanaan — Proposal & Perencanaan Berulang

> Analisa flow dua state machine independen pada fase Perencanaan berdasarkan [`alur_fase_perencanaan.md`](alur_fase_perencanaan.md), kode sumber aktual, dan referensi [`event_transition.md`](../event_transition.md) + [`lpj-approval-flow-analysis.md`](../5.pelaporan/lpj-approval-flow-analysis.md).

---

## 1. Gambaran Umum

Fase **Perencanaan** dijalankan oleh **dua state machine independen** yang bekerja secara berurutan:

```mermaid
flowchart LR
    A["Fase Desain<br/>✅ DIAPPROVE_PLH"] --> B["🔷 State Machine 1<br/>Approval Proposal<br/>(StatusApprovalProposal)<br/>per EVENT"]
    B --> C["🔶 State Machine 2<br/>Approval Perencanaan Berulang<br/>(StatusPerencanaan)<br/>per FREKUENSI"]
    C --> D["Fase Persiapan"]
    
    style A fill:#a5d6a7
    style B fill:#bbdefb
    style C fill:#ffe0b2
    style D fill:#e1bee7
```

| State Machine | Enum | Kolom | Model | Skala |
|---|---|---|---|---|
| **Approval Proposal** | `StatusApprovalProposal` | `approval_proposal.status_approved` | `ApprovalProposal` | Per event (blueprint) — approval budget |
| **Approval Perencanaan** | `StatusPerencanaan` | `tanggal_frekuensi_pelaksanaan_project.status_perencanaan` | `TanggalFrekuensiPelaksanaanProject` | Per frekuensi/tanggal pelaksanaan |

**Hubungan**: Approval Proposal harus terminal (`isReadyForPersiapan()`) sebelum Perencanaan Berulang bisa di-submit.

---

# BAGIAN A: Approval Proposal (`StatusApprovalProposal`)

## A1. State Machine Diagram

```mermaid
stateDiagram-v2
    [*] --> DIAJUKAN: PIC submit proposal
    
    DIAJUKAN --> DIAJUKAN_KE_FINANCE: KU approve (ada budget)
    DIAJUKAN --> DIAPPROVE_KEPALA_UNIT: KU approve (tanpa budget) + copyData
    DIAJUKAN --> DIREJECT_KEPALA_UNIT: KU reject
    DIAJUKAN --> DIAJUKAN_KE_FINANCE_OLEH_UNIT: Unit eskalasi SLA (ada budget)
    DIAJUKAN --> DIAPPROVE_UNIT: Unit eskalasi SLA (tanpa budget)
    
    DIAJUKAN_KE_FINANCE --> DIAPPROVE_FINANCE: Keuangan approve (≤5% baseline) + copyData
    DIAJUKAN_KE_FINANCE --> DIAJUKAN_KE_EXECUTIVE_DIRECTOR: Keuangan eskalasi (>5% baseline)
    DIAJUKAN_KE_FINANCE --> DIREJECT_FINANCE: Keuangan reject
    
    DIAJUKAN_KE_FINANCE_OLEH_UNIT --> DIAPPROVE_FINANCE: Keuangan approve + copyData
    DIAJUKAN_KE_FINANCE_OLEH_UNIT --> DIAJUKAN_KE_EXECUTIVE_DIRECTOR: Keuangan eskalasi
    DIAJUKAN_KE_FINANCE_OLEH_UNIT --> DIREJECT_FINANCE: Keuangan reject
    
    DIAJUKAN_KE_EXECUTIVE_DIRECTOR --> DIAJUKAN_KE_YAYASAN: PLH eskalasi ke Yayasan
    DIAJUKAN_KE_EXECUTIVE_DIRECTOR --> DIREJECT_EXECUTIVE_DIRECTOR: PLH reject
    
    DIAJUKAN_KE_YAYASAN --> DIAPPROVE_FINANCE: Yayasan approve + naikkan baseline + copyData
    DIAJUKAN_KE_YAYASAN --> DIREJECT_YAYASAN: Yayasan reject
    
    DIREJECT_KEPALA_UNIT --> DIAJUKAN: PIC resubmit
    DIREJECT_FINANCE --> DIAJUKAN: PIC resubmit
    DIREJECT_EXECUTIVE_DIRECTOR --> DIAJUKAN: PIC resubmit
    DIREJECT_YAYASAN --> DIAJUKAN: PIC resubmit
    
    DIAPPROVE_FINANCE --> [*]: Terminal (dengan budget)
    DIAPPROVE_KEPALA_UNIT --> [*]: Terminal (tanpa budget)
    DIAPPROVE_UNIT --> [*]: Terminal (tanpa budget, eskalasi)
```

## A2. Tabel Status (`StatusApprovalProposal` Enum)

| Konstanta | Nilai | Label | Warna | Peran |
|---|---|---|---|---|
| `DIAJUKAN` | 0 | Submitted | info | PIC submit proposal ke Kepala Unit |
| `DIAPPROVE_FINANCE` | 1 | Approved by Finance | success | **Terminal utama** (dengan budget) |
| `DIAJUKAN_KE_FINANCE` | 2 | Submitted to Finance | info | KU teruskan ke Keuangan |
| `DIREJECT_KEPALA_UNIT` | 3 | Rejected by Head of Unit | danger | Ditolak KU |
| `DIREJECT_FINANCE` | 4 | Rejected by Finance | danger | Ditolak Keuangan |
| `DIAJUKAN_KE_FINANCE_OLEH_UNIT` | 5 | Submitted by Unit | info | Unit eskalasi (SLA 5 hari) |
| `DIAPPROVE_KEPALA_UNIT` | 6 | Approved by Head of Unit | success | **Terminal** (tanpa budget) |
| `DIAPPROVE_UNIT` | 7 | Approved by Unit | success | **Terminal** (tanpa budget, eskalasi) |
| `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` | 8 | Submitted to Executive Director | info | Keuangan eskalasi ke PLH |
| `DIREJECT_EXECUTIVE_DIRECTOR` | 9 | Rejected by Executive Director | danger | Ditolak PLH |
| `DIAJUKAN_KE_YAYASAN` | 10 | Submitted to Foundation | info | PLH eskalasi ke Yayasan |
| `DIREJECT_YAYASAN` | 11 | Rejected by Foundation | danger | Ditolak Yayasan |
| `DIAPPROVE_EXECUTIVE_DIRECTOR` | 12 | Approved by Executive Director | success | ⚠️ **Tidak dipakai** di alur event |

> **Catatan**: `DIAPPROVE_EXECUTIVE_DIRECTOR(12)` ada di enum tapi **tidak dipakai** di alur event — approve Yayasan menetapkan `DIAPPROVE_FINANCE` langsung. Case ini hanya digunakan di domain LPJ.

### Helper Methods

| Method | Return | Kegunaan |
|---|---|---|
| `pendingFinance()` | `[DIAJUKAN_KE_FINANCE, DIAJUKAN_KE_FINANCE_OLEH_UNIT]` | Query antrian Keuangan |
| `pendingED()` | `[DIAJUKAN_KE_EXECUTIVE_DIRECTOR]` | Query antrian PLH |
| `pendingYayasan()` | `[DIAJUKAN_KE_YAYASAN]` | Query antrian Yayasan |
| `rejected()` | `[DIREJECT_KEPALA_UNIT, DIREJECT_FINANCE, DIREJECT_ED, DIREJECT_YAYASAN]` | Semua status reject |
| `approvedOrAdvancedKU()` | 7 statuses | Sudah melewati KU |
| `readyForPersiapan()` | `[DIAPPROVE_KEPALA_UNIT, DIAPPROVE_UNIT, DIAPPROVE_FINANCE]` | **Gate** untuk submit perencanaan berulang |

---

## A3. Full Flow Diagram — Approval Proposal

```mermaid
flowchart TD
    START["🆕 PIC submit proposal<br/>(baru) → DIAJUKAN"] --> KU{"Kepala Unit<br/>Review"}
    
    KU -->|"✅ Approve<br/>(ada budget)"| KU_FINANCE["DIAJUKAN → DIAJUKAN_KE_FINANCE<br/>📌 stamp_diapprove_kepala_unit"]
    KU -->|"✅ Approve<br/>(tanpa budget)"| KU_APPROVE["DIAJUKAN → DIAPPROVE_KEPALA_UNIT<br/>📌 stamp_diapprove_kepala_unit<br/>🔄 copyDataToFirstFrekuensi"]
    KU -->|"❌ Reject"| KU_REJECT["DIAJUKAN → DIREJECT_KEPALA_UNIT"]
    
    KU_REJECT --> RESUBMIT{"PIC revisi<br/>& resubmit"}
    RESUBMIT --> START
    
    subgraph "SLA Eskalasi (5 hari kerja)"
        SLA["⏰ SLA terlampaui<br/>stamp_diajukan_ke_kepala_unit + 5 hari kerja"]
        SLA -->|"Ada budget"| UNIT_FINANCE["DIAJUKAN → DIAJUKAN_KE_FINANCE_OLEH_UNIT<br/>📌 stamp_diapprove_kepala_unit<br/>📌 stamp_waktu_under_review"]
        SLA -->|"Tanpa budget"| UNIT_APPROVE["DIAJUKAN → DIAPPROVE_UNIT<br/>📌 stamp_diapprove_kepala_unit<br/>📌 stamp_waktu_under_review<br/>🔄 copyDataToFirstFrekuensi"]
    end
    
    KU_FINANCE --> FIN{"Keuangan<br/>Review"}
    UNIT_FINANCE --> FIN
    
    FIN -->|"✅ Approve<br/>(≤5% baseline)"| FIN_APPROVE["→ DIAPPROVE_FINANCE<br/>📌 stamp_waktu_approved<br/>🔄 copyDataToFirstFrekuensi"]
    FIN -->|"⬆️ Eskalasi<br/>(>5% baseline)"| FIN_ESKALASI["→ DIAJUKAN_KE_EXECUTIVE_DIRECTOR<br/>📌 stamp_waktu_under_review"]
    FIN -->|"❌ Reject"| FIN_REJECT["→ DIREJECT_FINANCE"]
    
    FIN_REJECT --> RESUBMIT
    
    FIN_ESKALASI --> PLH{"PLH / ED<br/>Review"}
    PLH -->|"⬆️ Eskalasi"| PLH_ESKALASI["→ DIAJUKAN_KE_YAYASAN<br/>📌 stamp_waktu_under_review"]
    PLH -->|"❌ Reject"| PLH_REJECT["→ DIREJECT_EXECUTIVE_DIRECTOR"]
    
    PLH_REJECT --> RESUBMIT
    
    PLH_ESKALASI --> YAYASAN{"Yayasan<br/>Review"}
    YAYASAN -->|"✅ Approve"| YAYASAN_APPROVE["→ DIAPPROVE_FINANCE<br/>📌 stamp_waktu_approved<br/>💰 org.anggaran_organization += totalBudget<br/>🔄 copyDataToFirstFrekuensi"]
    YAYASAN -->|"❌ Reject"| YAYASAN_REJECT["→ DIREJECT_YAYASAN"]
    
    YAYASAN_REJECT --> RESUBMIT
    
    KU_APPROVE --> TERMINAL["✅ TERMINAL<br/>isReadyForPersiapan() = true<br/>→ Gate perencanaan berulang terbuka"]
    UNIT_APPROVE --> TERMINAL
    FIN_APPROVE --> TERMINAL
    YAYASAN_APPROVE --> TERMINAL
    
    style START fill:#e3f2fd
    style TERMINAL fill:#c8e6c9
    style KU_REJECT fill:#ffcdd2
    style FIN_REJECT fill:#ffcdd2
    style PLH_REJECT fill:#ffcdd2
    style YAYASAN_REJECT fill:#ffcdd2
```

---

## A4. Detail Per Transisi

### A4.1 PIC Submit Proposal — `(baru) → DIAJUKAN`

| Aspek | Detail |
|---|---|
| **Role** | PIC / PIC_EVENT |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:653` (`submit_event`) |
| **Gate** | `TanggalPelaksanaanKegiatan::getSubmitBlockReason()` harus `null` |
| **Stamp** | `stamp_diajukan_ke_kepala_unit = now()` |
| **Side effect** | `copyPesertaToDateFrekuensi` (sync peserta ke frekuensi) |

**Submit Block Reasons** (`TanggalPelaksanaanKegiatan.php:242-272`):
1. Linimasa kosong
2. Ada linimasa dengan `rencana_mulai` / `rencana_selesai` / `id_employee` kosong
3. Ada linimasa `input_phase='Planning'` dengan `aktual_selesai` kosong (task Planning belum selesai)

### A4.2 PIC Resubmit — `rejected → DIAJUKAN`

| Aspek | Detail |
|---|---|
| **Role** | PIC / PIC_EVENT |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:727` (`resubmit_event`) |
| **Guard** | Status harus ∈ `rejected()` |
| **Stamp** | `stamp_diajukan_ke_kepala_unit = now()` |
| **Side effect** | `copyPesertaToDateFrekuensi` |

---

### A4.3 Kepala Unit Approve — `DIAJUKAN → DIAJUKAN_KE_FINANCE` / `DIAPPROVE_KEPALA_UNIT`

| Aspek | Detail |
|---|---|
| **Role** | KEPALA_UNIT |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:189`, `ApprovalProposalsTable.php:164` |
| **Branching** | Ada budget → `DIAJUKAN_KE_FINANCE`; Tanpa budget → `DIAPPROVE_KEPALA_UNIT` |
| **Stamp** | `stamp_diapprove_kepala_unit = now()` |
| **Side effect (tanpa budget)** | `copyDataToFirstFrekuensi` → frekuensi pertama langsung `APPROVED` |

### A4.4 Kepala Unit Reject — `DIAJUKAN → DIREJECT_KEPALA_UNIT`

| Aspek | Detail |
|---|---|
| **Role** | KEPALA_UNIT |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:222`, `ApprovalProposalsTable.php:185` |
| **Form** | `Textarea: catatan` (required) |
| **Side effect** | Membuat `RevisiEvent` (menyimpan catatan reject) |
| **Stamp** | ❌ Tidak menulis stamp |

---

### A4.5 Unit Eskalasi SLA — `DIAJUKAN → DIAJUKAN_KE_FINANCE_OLEH_UNIT` / `DIAPPROVE_UNIT`

| Aspek | Detail |
|---|---|
| **Role** | UNIT |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:322`, `ApprovalProposalsTable.php:252` |
| **Guard** | SLA 5 hari kerja dari `stamp_diajukan_ke_kepala_unit` terlampaui |
| **Branching** | Ada budget → `DIAJUKAN_KE_FINANCE_OLEH_UNIT`; Tanpa budget → `DIAPPROVE_UNIT` |
| **Stamp** | `stamp_diapprove_kepala_unit` + `stamp_waktu_under_review = now()` |
| **Side effect (tanpa budget)** | `copyDataToFirstFrekuensi` |

> **SLA**: 5 hari kerja (exclude weekend + `PenjadwalanHariLibur`). **Kosmetik** — tidak ada auto-reject. Action `submit_event_unit` visible hanya jika `now()->isAfter($deadline)`.

---

### A4.6 Keuangan Approve — `pendingFinance → DIAPPROVE_FINANCE`

| Aspek | Detail |
|---|---|
| **Role** | KEUANGAN |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:357`, `ApprovalEvent.php:246` |
| **Guard** | Unit budget ≤ 5% baseline (`UnitBudgetCalculationHelper::checkExceedsLimit`) |
| **Stamp** | `stamp_waktu_approved = now()` |
| **Side effect** | `copyDataToFirstFrekuensi` |

### A4.7 Keuangan Eskalasi — `pendingFinance → DIAJUKAN_KE_EXECUTIVE_DIRECTOR`

| Aspek | Detail |
|---|---|
| **Role** | KEUANGAN |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:384`, `ApprovalEvent.php:272` |
| **Guard** | Unit budget > 5% baseline |
| **Stamp** | `stamp_waktu_under_review = now()` |

### A4.8 Keuangan Reject — `pendingFinance → DIREJECT_FINANCE`

| Aspek | Detail |
|---|---|
| **Role** | KEUANGAN |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:540`, `ApprovalEvent.php:375` |
| **Form** | `Textarea: catatan` (required) |
| **Side effect** | Membuat `RevisiEvent` (menyimpan catatan reject) |

---

### A4.9 PLH Eskalasi ke Yayasan — `DIAJUKAN_KE_ED → DIAJUKAN_KE_YAYASAN`

| Aspek | Detail |
|---|---|
| **Role** | PLH |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:407`, `ApprovalEvent.php:291` |
| **Stamp** | `stamp_waktu_under_review = now()` |

### A4.10 PLH Reject — `DIAJUKAN_KE_ED → DIREJECT_EXECUTIVE_DIRECTOR`

| Aspek | Detail |
|---|---|
| **Role** | PLH |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:432`, `ApprovalEvent.php:362` |
| **Form** | `Textarea: catatan` (required) |
| **Side effect** | Membuat `RevisiEvent` (menyimpan catatan reject) |

---

### A4.11 Yayasan Approve — `DIAJUKAN_KE_YAYASAN → DIAPPROVE_FINANCE`

| Aspek | Detail |
|---|---|
| **Role** | YAYASAN |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:477`, `ApprovalEvent.php:338` |
| **Stamp** | `stamp_waktu_approved = now()` |
| **Side effect** | `org.anggaran_organization += totalBudget` (naikkan baseline) + `copyDataToFirstFrekuensi` |

### A4.12 Yayasan Reject — `DIAJUKAN_KE_YAYASAN → DIREJECT_YAYASAN`

| Aspek | Detail |
|---|---|
| **Role** | YAYASAN |
| **Trigger** | `ViewTanggalPelaksanaanKegiatan.php:516`, `ApprovalEvent.php:362` |
| **Form** | `Textarea: catatan` (required) |
| **Side effect** | Membuat `RevisiEvent` (menyimpan catatan reject) |

---

### A4.13 SUPER_ADMIN Cancel — `DIAPPROVE_FINANCE → DIREJECT_FINANCE`

| Aspek | Detail |
|---|---|
| **Role** | SUPER_ADMIN |
| **Trigger** | `ApprovalEvent.php:400` (`cancel_approval`) |
| **Side effect** | Reset `stamp_waktu_approved=null`; revert `org.anggaran_organization -= totalBudget` bila eskalasi; hapus data frekuensi Planning+Persiapan; reset `status_perencanaan=null` |

---

## A5. Aturan Budget — Branching Keuangan

```mermaid
flowchart TD
    CHECK["UnitBudgetCalculationHelper::checkExceedsLimit"] --> CALC["baseline = org.anggaran_organization<br/>total = getRealTotalBudget (excl. BOS)<br/>limit = baseline × 1.05"]
    CALC --> EXCEED{"total > limit<br/>(melebihi 5%<br/>baseline)?"}
    EXCEED -->|Tidak| APPROVE["Keuangan bisa APPROVE<br/>→ DIAPPROVE_FINANCE"]
    EXCEED -->|Ya| ESKALASI["Keuangan hanya bisa ESKALASI<br/>→ DIAJUKAN_KE_EXECUTIVE_DIRECTOR"]
    
    style APPROVE fill:#c8e6c9
    style ESKALASI fill:#fff9c4
```

| Aturan | Threshold | Efek |
|---|---|---|
| **5% baseline** | `total > baseline × 1.05` | Gate: Keuangan approve vs eskalasi |
| **20% budget change** | `sum(updated) vs sum(original)` | **Display only** — badge/kolom informasi, bukan gate |

---

## A6. Kolom Stamp — Model `ApprovalProposal`

| Stamp | Tipe | Ditulis Saat |
|---|---|---|
| `stamp_diajukan_ke_kepala_unit` | timestamp | PIC submit / resubmit (DIAJUKAN) |
| `stamp_diapprove_kepala_unit` | timestamp | KEPALA_UNIT approve / UNIT eskalasi |
| `stamp_waktu_under_review` | dateTime | UNIT eskalasi / KEUANGAN eskalasi / PLH eskalasi |
| `stamp_waktu_approved` | dateTime | KEUANGAN / YAYASAN approve (terminal budget) |

> **Caveat**: Inkonsistensi tipe — `stamp_diajukan_ke_kepala_unit` & `stamp_diapprove_kepala_unit` = `timestamp`, sedangkan `stamp_waktu_under_review` & `stamp_waktu_approved` = `dateTime`. Kolom `status_under_review` ada di `$fillable` tapi **tidak pernah ditulis**.

---

## A7. Sistem Catatan Reject (`RevisiEvent`)

Saat proposal ditolak pada tingkat manapun (Kepala Unit, Finance, ED, atau Yayasan), pengguna **diwajibkan** untuk memberikan catatan reject. Sistem catatan ini menggunakan skema terpisah agar mendukung diskusi/balasan (*thread reply*).

### A7.1 Struktur Tabel
1. **`revisi_events`**: Menyimpan catatan utama / alasan penolakan.
   - `id_approval_proposal`: Foreign key ke event terkait.
   - `keterangan_revisi`: Teks catatan reject.
   - `id_user`: User yang menolak.
   - `status_revisi`: Status terselesaikannya catatan.
2. **`balasan_revisi_events`**: Menyimpan balasan terhadap catatan utama.
   - `id_revisi_event`: Foreign key ke catatan utama.
   - `catatan`: Teks balasan.
   - `created_by`: User yang membalas.

### A7.2 Titik Interaksi UI
- **Saat Reject**: *Action* `reject_event` menampilkan *Textarea* "Catatan Reject". Begitu di-submit, proposal berubah status dan sebuah data `RevisiEvent` dibuat.
- **Melihat Catatan**:
  - Di halaman Tabel (`ApprovalProposalsTable` & `ApprovalEvent`), ada tombol **"Lihat Catatan"** (hanya muncul jika proposal memiliki data di `revisi_events`).
  - Di halaman Detail (`ViewTanggalPelaksanaanKegiatan`), ada komponen infolist *full-width* di bagian atas tab yang memuat **`EventRevisionSchema`**.
- **Membalas Catatan**: Melalui komponen `EventRevisionSchema`, *user* dapat mengeklik tombol **"Balas Catatan"** untuk memunculkan modal pengisian `balasan_revisi_events`.
- **Tambah Catatan Manual**: Jika reviewer ingin memberikan catatan tanpa menolak (reject), mereka bisa menggunakan aksi **"Tambah Catatan"** yang tersedia di halaman detail.

---

# BAGIAN B: Approval Perencanaan Berulang (`StatusPerencanaan`)

## B1. State Machine Diagram

```mermaid
stateDiagram-v2
    [*] --> null_state: Frekuensi dibuat
    
    null_state --> SUBMITTED: PIC submit perencanaan (gate isReadyForPersiapan)
    REJECTED --> SUBMITTED: PIC resubmit
    
    SUBMITTED --> APPROVED: Kepala Unit approve + copyPlanningToPreparation
    SUBMITTED --> REJECTED: Kepala Unit reject + revisiPerencanaan
    
    APPROVED --> [*]: Terminal → gate Perencanaan→Persiapan terbuka
    
    null_state --> APPROVED: Auto (copyDataToFirstFrekuensi saat approve proposal)
```

## B2. Tabel Status (`StatusPerencanaan` Enum)

| Konstanta | Nilai | Label | Warna |
|---|---|---|---|
| _(null)_ | — | Belum Diajukan | gray |
| `SUBMITTED` | 1 | Submitted | info |
| `APPROVED` | 2 | Approved | success |
| `REJECTED` | 3 | Rejected | danger |

## B3. Flow Diagram — Approval Perencanaan Berulang

```mermaid
flowchart TD
    A["Frekuensi pertama<br/>(auto APPROVED via copyDataToFirstFrekuensi)"] --> TERMINAL

    B["Frekuensi ke-2, ke-3, dst<br/>(multi-tanggal: Bulanan/Bulan2/Kuartal)"] --> GATE{"Gate:<br/>approvalProposal<br/>.isReadyForPersiapan()?"}
    
    GATE -->|Tidak| BLOCKED["⛔ Submit disabled<br/>Proposal belum approved"]
    GATE -->|Ya| SUBMIT["PIC submit perencanaan<br/>null/REJECTED → SUBMITTED<br/>📌 submitted_at = now()"]
    
    SUBMIT --> KU{"Kepala Unit<br/>Review"}
    KU -->|"✅ Approve"| APPROVE["SUBMITTED → APPROVED<br/>🔄 copyPlanningToPreparation"]
    KU -->|"❌ Reject"| REJECT["SUBMITTED → REJECTED<br/>📝 revisiPerencanaan.create()"]
    
    REJECT --> RESUBMIT["PIC revisi & resubmit"]
    RESUBMIT --> SUBMIT
    
    APPROVE --> TERMINAL["✅ TERMINAL: APPROVED<br/>→ Data persiapan disiapkan<br/>→ Skor Perencanaan = 20"]
    
    style A fill:#e8f5e9
    style TERMINAL fill:#c8e6c9
    style BLOCKED fill:#ffcdd2
    style REJECT fill:#ffcdd2
```

## B4. Detail Per Transisi

### B4.0 Penarikan & Pengubahan Data Perencanaan Berulang (Draft State)

Untuk event multi-tanggal berulang (seperti bulanan MGMP, rapat rutin, dsb.), sesi ke-2, ke-3, dst. diawali dalam kondisi draft (`status_perencanaan === null`).

1. **Penarikan Data Berulang (`Tarik Semua Data Event`)**:
   - PIC dapat memanfaatkan aksi `Tarik Semua Data Event` (`getLoadAllDataAction`) untuk menyalin data perencanaan dari periode sebelumnya (misal menyalin rundown, panitia, sarpras, materi dari Agustus ke September).
   - **Prinsip Utama**: Data yang ditarik adalah **DRAFT** dan **TETAP BISA DIUBAH / DIEDIT**. Pengguna **TIDAK DIKUNCI** dan memiliki kebebasan penuh untuk menyesuaikan materi, jam, PIC, rundown, atau sarpras sebelum mengajukan ke Kepala Unit.
2. **Titik Akses Opsi Ubah (`ActionGroup: Ubah Perencanaan`)**:
   - **Di Halaman Detail (`ViewTanggalFrekuensiPelaksanaanProject`)**: Terdapat header button `Ubah Perencanaan` berwarna kuning (*warning*) tepat sebelum tombol `Submit Perencanaan`. Menu dropdown ini mencakup:
     - *Ubah Tanggal & Waktu Pelaksanaan*
     - *Ubah Panitia*
     - *Ubah Daftar Materi*
     - *Ubah SDM Non Panitia*
     - *Ubah Kebutuhan / Sarpras*
     - *Ubah Rundown Acara*
   - **Di Tabel Monitoring (`TanggalFrekuensiPelaksanaanProjectsTable`)**: Tersedia tombol action baris `Ubah` (*ActionGroup*) di samping tombol `Lihat` saat data berstatus draft (`null`) atau `REJECTED`.
   - **Di Setiap Tab Infolist**: Masing-masing tab menyertakan tombol edit kontekstual (misal `edit_panitia`, `edit_materi`) yang reaktif secara live terhadap ketersediaan relasi record.
3. **Penyelesaian Jika Terlanjur Disubmit**:
   - Jika PIC terlanjur menekan `Submit Perencanaan` tanpa mengubah data yang ditarik, sistem mengunci form karena berpindah ke antrean Kepala Unit (`SUBMITTED`).
   - **Solusi**: Kepala Unit cukup melakukan **Reject** di menu `Approval Perencanaan` dengan catatan revisi. Status otomatis kembali menjadi `REJECTED`, dan tombol `Ubah Perencanaan` aktif kembali bagi PIC untuk melakukan perbaikan sebelum disubmit ulang.

### B4.1 Submit Perencanaan — `null/REJECTED → SUBMITTED`

| Aspek | Detail |
|---|---|
| **Role** | PIC / PIC_EVENT |
| **Trigger** | `ViewTanggalFrekuensiPelaksanaanProject.php:153` (`submit_perencanaan`) |
| **Gate** | `approvalProposal.status_approved.isReadyForPersiapan()` = true |
| **Side effect** | `submitted_at = now()` |
| **Visible** | `status_perencanaan === null \|\| REJECTED` |

### B4.2 Approve Perencanaan — `SUBMITTED → APPROVED`

| Aspek | Detail |
|---|---|
| **Role** | KEPALA_UNIT |
| **Trigger** | `ViewTanggalFrekuensiPelaksanaanProject.php:189` (`approve_perencanaan`) |
| **Side effect** | `copyPlanningToPreparation($record)` — copy relasi Planning → Persiapan + seed 6 task validasi Preparation |
| **Visible** | `KEPALA_UNIT && status_perencanaan === SUBMITTED` |

### B4.3 Reject Perencanaan — `SUBMITTED → REJECTED`

| Aspek | Detail |
|---|---|
| **Role** | KEPALA_UNIT |
| **Trigger** | `ViewTanggalFrekuensiPelaksanaanProject.php:213` (`reject_perencanaan`) |
| **Form** | `Textarea: keterangan_revisi` (required) |
| **Side effect** | `revisiPerencanaan()->create(keterangan_revisi, id_user)` |
| **Visible** | `KEPALA_UNIT && status_perencanaan === SUBMITTED` |

---

## B5. Frekuensi Pertama — Auto Approve

Saat proposal di-approve (oleh KEPALA_UNIT tanpa budget, KEUANGAN, atau YAYASAN), `EventDataSyncHelper::copyDataToFirstFrekuensi()` dipanggil dan **memaksa frekuensi pertama → `APPROVED`** secara otomatis:

```
copyDataToFirstFrekuensi():
  1. Copy relasi Planning event → frekuensi pertama
  2. Set status_perencanaan = APPROVED (bypass submit/approve manual)
  3. Panggil copyPlanningToPreparation() → seed data persiapan
```

Frekuensi **ke-2, ke-3, dst** (multi-tanggal) harus melalui alur manual: PIC submit → Kepala Unit approve/reject.

---

## B6. Editabilitas Per Frekuensi

| Status Perencanaan | Editable? | Keterangan |
|---|---|---|
| `null` | ✅ Ya | Belum diajukan, bebas edit |
| `REJECTED` | ✅ Ya | Revisi setelah reject |
| `SUBMITTED` | ❌ Tidak | Menunggu approve KU |
| `APPROVED` | ❌ Tidak | Terminal, data sudah di-copy ke persiapan |

---

# BAGIAN C: Hubungan Kedua State Machine

## C1. Diagram Alur Gabungan

```mermaid
flowchart TD
    DESAIN["✅ Fase Desain Selesai<br/>ProgramKerja.status_approval = DIAPPROVE_PLH<br/>+ isDataSyncComplete()"] 
    
    DESAIN --> SYNC["🔄 SyncLinimasa<br/>Seed 8 task Planning<br/>Copy AktivitasKunci → LinimasaProgramKerja"]
    
    SYNC --> PLANNING["📝 PIC lengkapi data planning<br/>(Edit sub-pages: Tujuan, Panitia, Materi, SDM, Kebutuhan, Rundown)<br/>Setiap save → mark task selesai"]
    
    PLANNING --> SUBMIT_PROPOSAL["📤 PIC submit proposal<br/>Gate: getSubmitBlockReason() = null<br/>→ ApprovalProposal = DIAJUKAN"]
    
    SUBMIT_PROPOSAL --> APPROVAL_PROPOSAL["🔷 Approval Proposal<br/>(5 level: KU → Keuangan → PLH → Yayasan)<br/>Terminal: isReadyForPersiapan()"]
    
    APPROVAL_PROPOSAL --> AUTO["🔄 Auto: copyDataToFirstFrekuensi<br/>Frekuensi pertama → APPROVED otomatis"]
    
    AUTO --> MULTI{"Event<br/>multi-tanggal?"}
    
    MULTI -->|"Single tanggal"| DONE["✅ Perencanaan selesai<br/>Skor = 20"]
    MULTI -->|"Multi tanggal<br/>(Bulanan/Bulan2/Kuartal)"| BERULANG["🔶 Perencanaan Berulang<br/>Frekuensi 2, 3, dst<br/>PIC submit → KU approve/reject"]
    
    BERULANG --> DONE
    
    DONE --> PERSIAPAN["➡️ Fase Persiapan"]
    
    style DESAIN fill:#a5d6a7
    style APPROVAL_PROPOSAL fill:#bbdefb
    style BERULANG fill:#ffe0b2
    style DONE fill:#c8e6c9
    style PERSIAPAN fill:#e1bee7
```

## C2. Gate Summary

| Gate | Kondisi | Mengontrol |
|---|---|---|
| Masuk Perencanaan | `status_approval = DIAPPROVE_PLH` AND `isDataSyncComplete()` | Transisi Desain → Perencanaan |
| Submit Proposal | `getSubmitBlockReason() = null` (linimasa lengkap, task Planning selesai) | PIC bisa submit proposal |
| Submit Perencanaan Berulang | `approvalProposal.status_approved.isReadyForPersiapan()` | PIC bisa submit perencanaan per frekuensi |
| Perencanaan → Persiapan | `status_perencanaan = APPROVED` (rata-rata untuk multi) | Transisi ke fase berikutnya |
| Edit planning (PIC) | Proposal null OR `isRejected()` | Tombol edit visible |
| Keuangan approve vs eskalasi | `checkExceedsLimit()` ≤ 5% baseline | Keuangan approve atau harus eskalasi |

---

## C3. Entry Points & Role Matrix

| Role | Akses | Transisi Yang Dipicu |
|---|---|---|
| **PIC / PIC_EVENT** | Edit planning, submit/resubmit proposal & perencanaan | `(baru)/rejected → DIAJUKAN`; `null/REJECTED → SUBMITTED` |
| **KEPALA_UNIT** | `ApprovalProposalResource`, approve/reject proposal + perencanaan | `DIAJUKAN → DIAJUKAN_KE_FINANCE/DIAPPROVE_KU/DIREJECT_KU`; `SUBMITTED → APPROVED/REJECTED` |
| **UNIT** | Eskalasi SLA (5 hari kerja) | `DIAJUKAN → DIAJUKAN_KE_FINANCE_OLEH_UNIT/DIAPPROVE_UNIT` |
| **KEUANGAN** | `ApprovalEvent` page | `pendingFinance → DIAPPROVE_FINANCE/DIAJUKAN_KE_ED/DIREJECT_FINANCE` |
| **PLH** | `ApprovalEvent` page | `DIAJUKAN_KE_ED → DIAJUKAN_KE_YAYASAN/DIREJECT_ED` |
| **YAYASAN** | `ApprovalEvent` page | `DIAJUKAN_KE_YAYASAN → DIAPPROVE_FINANCE/DIREJECT_YAYASAN` |
| **MANAJEMEN** | Lihat saja (label kondisional) | — |
| **SUPER_ADMIN** | `ApprovalEvent` (semua tab) | `DIAPPROVE_FINANCE → DIREJECT_FINANCE` (cancel); `cleansing_data` |

---

## C4. Sinkronisasi Data

### `SyncLinimasa::execute` — Seed Data Planning
1. Ensure Employee punya User + role `PIC`/`PIC_EVENT`/`PIC_LINIMASA`
2. Sync `OutputOutcome` → `kegiatanOutputKunci`
3. Seed **8 task Planning** hardcoded (Melengkapi data event, Sinkronisasi budget, Membuat tujuan/materi/panitia/kebutuhan/rundown/SDM)
4. Sync `AktivitasKunci` → `LinimasaProgramKerja` (memenuhi `isDataSyncComplete()`)
5. Auto-complete task "Sinkronisasi budget" bila `updateAnggaranProgramKerja` ada

### `copyDataToFirstFrekuensi` — Approve → Auto Seed Frekuensi Pertama
1. Copy relasi Planning event → frekuensi pertama (materi, panitia, kebutuhan, rundown, SDM, linimasa)
2. Re-point FK via `$idMapping`
3. **Set `status_perencanaan = APPROVED`** di frekuensi pertama
4. Panggil `copyPlanningToPreparation`

### `copyPlanningToPreparation` — Seed Data Persiapan
1. Copy relasi Planning frekuensi → relasi `*Persiapan` (panitiaPersiapan, materiPersiapan, sdmPersiapan, kebutuhanPersiapan, rundownPersiapan) dengan `id_original` preserve
2. Seed **6 task validasi Preparation** di `LinimasaEventFrekuensi`
3. Clone `LinimasaProgramKerja` event fase Preparation

---

## C5. Mapping Task Linimasa Per Edit Sub-Page

| Edit Sub-Page | Relasi Diedit | Task Diselesaikan |
|---|---|---|
| `EditTanggalPelaksanaanKegiatan` | event + kegiatanOutputKunci | "Melengkapi data event" |
| `EditTujuanEvent` | tujuanEvent + karakterSpiritualEvent | "Membuat tujuan event" |
| `EditPanitiaEvent` | panitiaEvent + aktorPanitia | "Membuat daftar panitia" |
| `EditDaftarMateriEvent` | daftarMateri | "Membuat daftar materi event" |
| `EditSdmNonPanitiaEvent` | daftarSdmNonPanitia + aktor | "Membuat daftar SDM non panitia" |
| `EditDaftarKebutuhan` | kebutuhanEvent + rincian | "Membuat daftar kebutuhan" |
| `EditRundownEvent` | rundownTanggal + rundownEvent | "Membuat daftar rundown" |
| `EditPesertaEvent` | pesertaEvent | "Membuat daftar peserta" (pola `updateOrCreate`) |

---

## C6. Caveats

- `DIAPPROVE_EXECUTIVE_DIRECTOR(12)` ada di enum, **tidak dipakai** di alur event — hanya domain LPJ
- Inkonsistensi tipe stamp: `stamp_diajukan_ke_kepala_unit`/`stamp_diapprove_kepala_unit` = `timestamp`; `stamp_waktu_*` = `dateTime`
- `status_under_review` fillable tapi tidak pernah ditulis
- `TanggalFrekuensiPelaksanaanProject::linimasaProgramKerja()` return `LinimasaEventFrekuensi` (bukan `LinimasaProgramKerja`) — **naming trap**
- `copyDataToFirstFrekuensi` memaksa frekuensi pertama `APPROVED` — bypass submit/approve manual
- 6 Edit sub-page pakai `->update()` untuk mark task — no-op bila `SyncLinimasa` belum jalan; `EditPesertaEvent` pakai `updateOrCreate` (idempoten)
- Domain LPJ (`lpj-approval-flow-analysis.md`) pakai enum sama `StatusApprovalProposal`, SLA 7 hari, chain berbeda — **jangan tertukar**
- Aturan 20% budget = display only; 5% baseline = gate KEUANGAN approve-vs-eskalasi

---

## C7. File Terkait (Index)

### Enum
| File | Peran |
|---|---|
| `app/Enums/StatusApprovalProposal.php` | State machine proposal (13 cases) |
| `app/Enums/StatusPerencanaan.php` | State machine perencanaan (3 cases) |
| `app/Enums/FasePerencanaan.php` | Enum fase untuk catatan planning |
| `app/Enums/StatusFrekuensi.php` | Helper frekuensi event |

### Service & Util
| File | Peran |
|---|---|
| `app/Services/SyncLinimasa.php` | Seed task Planning + sync AktivitasKunci |
| `app/Services/CreateUserForEmployee.php` | Ensure Employee punya User + role |
| `app/Utils/Event/EventPlanningHelper.php` | Facade: catatan, canEdit, copy/sync delegasi |
| `app/Utils/Event/EventDataSyncHelper.php` | copyDataToFirstFrekuensi, copyPeserta, copyPlanningToPreparation |
| `app/Utils/Event/EventBudgetRuleHelper.php` | 20% budget change (display only) |
| `app/Utils/Event/EventScheduleConflictHelper.php` | Konflik jadwal event |
| `app/Utils/Event/ApprovalDeadlineHelper.php` | SLA 5 hari kerja |
| `app/Utils/Budget/UnitBudgetCalculationHelper.php` | 5% baseline gate |

### Model
| File | Peran |
|---|---|
| `app/Models/ApprovalProposal.php` | Approval proposal per event |
| `app/Models/TanggalPelaksanaanKegiatan.php` | Event blueprint + getSubmitBlockReason() |
| `app/Models/TanggalFrekuensiPelaksanaanProject.php` | Frekuensi + status_perencanaan |
| `app/Models/RevisiPerencanaan.php` | Catatan revisi perencanaan berulang |
| `app/Models/CatatanEvent.php` | Catatan per fase perencanaan |
| `app/Models/RevisiEvent.php` | Catatan revisi (reject) pada fase approval proposal event |
| `app/Models/BalasanRevisiEvent.php` | Balasan atas catatan reject approval proposal event |

### Filament Pages (Entry Points)
| File | Peran |
|---|---|
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php` | Hub approval proposal (semua transisi) |
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewTanggalFrekuensiPelaksanaanProject.php` | Approval perencanaan per frekuensi |
| `app/Filament/Pages/Event/ApprovalEvent.php` | Page KEUANGAN/PLH/YAYASAN |
| `app/Filament/Resources/ApprovalProposals/ApprovalProposalResource.php` | Resource KEPALA_UNIT |

### Filament Edit Sub-Pages
| File | Peran |
|---|---|
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditTanggalPelaksanaanKegiatan.php` | Edit event + cek konflik |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditTujuanEvent.php` | Edit tujuan |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditPanitiaEvent.php` | Edit panitia |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditDaftarMateriEvent.php` | Edit materi |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditSdmNonPanitiaEvent.php` | Edit SDM non panitia |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditDaftarKebutuhan.php` | Edit kebutuhan |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditRundownEvent.php` | Edit rundown |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditPesertaEvent.php` | Edit peserta |

### Dokumen Pasangan
| File | Peran |
|---|---|
| [`event_transition.md`](../event_transition.md) | Konsumsi skor fase + gate |
| [`alur_fase_desain.md`](../1.desain/alur_fase_desain.md) | Fase sebelumnya (DIAPPROVE_PLH) |
| [`lpj-approval-flow-analysis.md`](../5.pelaporan/lpj-approval-flow-analysis.md) | Domain LPJ (enum sama, chain berbeda) |
