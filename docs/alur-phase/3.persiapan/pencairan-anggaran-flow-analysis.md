# Analisa Flow Pengajuan Pencairan Anggaran

> Analisa flow pengajuan pencairan anggaran (budget disbursement) berdasarkan [`alur_fase_persiapan.md`](alur_fase_persiapan.md), kode sumber aktual, dan referensi [`budget_phase.md`](../budget_phase.md).

---

## 1. Gambaran Umum

Pencairan anggaran adalah proses **pengajuan dana** oleh PIC event ke bagian Keuangan untuk keperluan pelaksanaan event. Proses ini berjalan **independen** dari approval proposal dan approval perencanaan, namun memerlukan data budget event yang sudah ada.

```mermaid
flowchart LR
    A["Budget Event<br/>(AnggaranProgramKerja)"] --> B["PIC buat draft<br/>pencairan"]
    B --> C["PIC submit ke<br/>Keuangan"]
    C --> D["Keuangan<br/>approve/reject"]
    D -->|Cash| E["Pengambilan<br/>Dana"]
    D -->|Transfer| F["Transfer<br/>Pembayaran"]
    E --> G["Cash In<br/>(pengembalian sisa)"]
    
    style A fill:#e3f2fd
    style D fill:#bbdefb
    style E fill:#c8e6c9
    style F fill:#c8e6c9
    style G fill:#ffe0b2
```

---

## 2. State Machine — `StatusApprovalPencairanAnggaran`

### 2.1 Diagram State

```mermaid
stateDiagram-v2
    [*] --> PENDING: PIC buat draft
    
    PENDING --> DIAJUKAN_KE_FINANCE: PIC submit (gate: batas waktu)
    DIREJECT_FINANCE --> DIAJUKAN_KE_FINANCE: PIC edit & resubmit
    
    DIAJUKAN_KE_FINANCE --> DIAPPROVE_FINANCE: Keuangan approve
    DIAJUKAN_KE_FINANCE --> DIREJECT_FINANCE: Keuangan reject
    
    DIAPPROVE_FINANCE --> DIAJUKAN_KE_FINANCE: SUPER_ADMIN unapprove
    DIREJECT_FINANCE --> DIAJUKAN_KE_FINANCE: SUPER_ADMIN unapprove
    
    DIAPPROVE_FINANCE --> [*]: Terminal → Cash: pengambilan dana / Transfer: pembayaran
```

### 2.2 Tabel Status Enum

| Konstanta | Nilai | Label | Warna | Peran |
|---|---|---|---|---|
| `PENDING` | 0 | Draft | gray | PIC baru buat, belum submit |
| `DIAJUKAN_KE_FINANCE` | 1 | Submitted to Finance | info | Diajukan ke Keuangan |
| `DIAPPROVE_FINANCE` | 2 | Approved by Finance | success | **Terminal** — dana siap dicairkan |
| `DIREJECT_FINANCE` | 3 | Rejected by Finance | danger | Ditolak Keuangan |

### 2.3 Helper Methods

| Method | Return | Kegunaan |
|---|---|---|
| `canEdit()` | `[PENDING, DIREJECT_FINANCE]` | Status yang boleh diedit/submit |
| `isCanEdit()` | `bool` | Instance check |
| `getBatasWaktuSubmit($jenisOrRecord, $nominal = null)` | `int` | Batas hari kerja minimal: Transfer = **1 hari**, Cash: **> 1 jt = 7 hari**, **≤ 1 jt = 3 hari** |

---

## 3. Full Flow Diagram

```mermaid
flowchart TD
    START["🆕 PIC buat pengajuan pencairan<br/>Status: PENDING (Draft)<br/>• Pilih frekuensi pelaksanaan<br/>• Isi tanggal dibutuhkan<br/>• Pilih item budget + jumlah<br/>• Pilih jenis: Cash / Transfer Langsung"] 
    
    START --> EDIT{"PIC masih bisa<br/>edit / delete?"}
    EDIT -->|"status ∈ canEdit()<br/>(PENDING / DIREJECT)"| YES_EDIT["✅ Ya — bisa edit, delete, submit"]
    EDIT -->|"DIAJUKAN / DIAPPROVE"| NO_EDIT["❌ Tidak — read-only"]
    
    YES_EDIT --> GATE{"Gate Submit:<br/>Batas waktu<br/>tanggal_dibutuhkan?"}
    
    GATE -->|"Cash > 1jt: < 7 hari kerja<br/>Cash ≤ 1jt: < 3 hari kerja"| BLOCKED["⛔ Submit disabled<br/>Tanggal terlalu dekat"]
    GATE -->|"Transfer: < 1 hari kerja"| BLOCKED
    GATE -->|"✅ Cukup"| SUBMIT["PIC submit<br/>PENDING → DIAJUKAN_KE_FINANCE<br/>📌 submitted_at = now()"]
    
    SUBMIT --> KEU{"Keuangan<br/>Review"}
    
    KEU -->|"✅ Approve (Cash)"| APPROVE_CASH["→ DIAPPROVE_FINANCE<br/>📌 approved_at = now()<br/>🏦 Assign Group Cek (baru/existing)"]
    KEU -->|"✅ Approve (Transfer)"| APPROVE_TRANSFER["→ DIAPPROVE_FINANCE<br/>📌 approved_at = now()<br/>🏦 Set bank_sumber + tanggal_pembayaran"]
    KEU -->|"❌ Reject"| REJECT["→ DIREJECT_FINANCE<br/>📌 rejected_at = now()<br/>📝 catatanPengajuanPencairanAnggaran.create()"]
    
    REJECT --> RESUBMIT["PIC edit & resubmit<br/>DIREJECT → DIAJUKAN_KE_FINANCE"]
    
    APPROVE_CASH --> PENGAMBILAN["💰 Pengambilan Dana (Cash)<br/>PengambilanDana page<br/>• PIC ambil per batch<br/>• Track: Belum Diambil / Sebagian / Semua"]
    APPROVE_TRANSFER --> TRANSFER["🔄 Transfer Pembayaran<br/>TransferPengajuan page<br/>• Keuangan update bank sumber<br/>• Upload bukti transfer"]
    
    PENGAMBILAN --> CASHIN["💸 Cash In (pengembalian sisa)<br/>Sisa = total - diambil - dikembalikan<br/>Via PengambilanDana page action"]
    
    style START fill:#e3f2fd
    style APPROVE_CASH fill:#c8e6c9
    style APPROVE_TRANSFER fill:#c8e6c9
    style REJECT fill:#ffcdd2
    style BLOCKED fill:#ffcdd2
    style CASHIN fill:#ffe0b2
```

---

## 4. Detail Per Transisi

### 4.1 PIC Buat Draft — `PENDING`

| Aspek | Detail |
|---|---|
| **Role** | PIC / PIC_EVENT / MANAJEMEN (same org) |
| **Trigger** | `PengajuanPencairanAnggaranRelationManager` → CreateAction |
| **Entry point** | `ViewPencairan.php` (page view-pencairan di `TanggalPelaksanaanKegiatanResource`) |
| **Guard buat** | `totalBudget - totalDisbursed > 0` (sisa budget harus positif) |
| **Data input** | `id_tgl_frekuensi`, `tanggal_dibutuhkan`, `keterangan`, `rincianItemPencairanAnggaran[]` (item + jumlah), `jenis_pencairan_anggaran` (Cash/Transfer Langsung) |
| **Budget cap** | Per item: `jumlah_pengajuan ≤ SisaBudgetHelper::getSisaBudgetUmum()` (sisa budget per item anggaran) |

**Jika Transfer Langsung** → sub-form `ifJenisPengajuanPencairanAnggaranIsTransfer`:
- `nama_bank`, `atas_nama`, `no_rekening`, `invoice_pembayaran` (file upload)

### 4.2 PIC Submit — `PENDING/DIREJECT → DIAJUKAN_KE_FINANCE`

| Aspek | Detail |
|---|---|
| **Role** | PIC / PIC_EVENT (bukan readonly) |
| **Trigger** | `PengajuanPencairanAnggaranRelationManager.php:513-543` (`submit` action) |
| **Guard** | Status ∈ `canEdit()` **DAN** hari kerja sampai `tanggal_dibutuhkan` ≥ batas waktu |
| **Batas waktu** | Cash: ≥ 7 hari kerja (> 1 jt) atau ≥ 3 hari kerja (≤ 1 jt); Transfer: ≥ 1 hari kerja (dari today) |
| **Stamp** | `submitted_at = now()` |

### 4.3 Keuangan Approve — `DIAJUKAN_KE_FINANCE → DIAPPROVE_FINANCE`

| Aspek | Detail |
|---|---|
| **Role** | KEUANGAN |
| **Trigger (single)** | `PengajuanPencairanAnggaranRelationManager.php:544-560`, `PengajuanPencairanAnggaransTable.php:317-428`, `ViewPengajuanPencairanAnggaran.php:25-128` |
| **Trigger (bulk)** | `PengajuanPencairanAnggaransTable.php:506-567` (`bulkApprove` — hanya tab Cash) |
| **Stamp** | `approved_at = now()` |
| **Side effect (Cash)** | Assign `id_group_cek` → `GroupCek` (baru via `firstOrCreate` atau existing) |
| **Side effect (Transfer)** | Buat/update `PengajuanAnggaranTransfer` via `ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer()` → set `bank_sumber`, `tanggal_pembayaran` |

### 4.4 Keuangan Reject — `DIAJUKAN_KE_FINANCE → DIREJECT_FINANCE`

| Aspek | Detail |
|---|---|
| **Role** | KEUANGAN |
| **Trigger (single)** | `PengajuanPencairanAnggaranRelationManager.php:561-588`, `PengajuanPencairanAnggaransTable.php:429-455`, `ViewPengajuanPencairanAnggaran.php:129-155` |
| **Trigger (bulk)** | `PengajuanPencairanAnggaransTable.php:568-596` (`bulkReject`) |
| **Stamp** | `rejected_at = now()` |
| **Side effect** | `catatanPengajuanPencairanAnggaran()->create(catatan, created_by)` |

### 4.5 SUPER_ADMIN Unapprove — `DIAPPROVE/DIREJECT → DIAJUKAN_KE_FINANCE`

| Aspek | Detail |
|---|---|
| **Role** | SUPER_ADMIN |
| **Trigger** | `PengajuanPencairanAnggaransTable.php:467-488` (`unapprove` action) |
| **Guard** | Status ∈ `[DIAPPROVE_FINANCE, DIREJECT_FINANCE]` |
| **Side effect** | Reset `approved_at = null`, `rejected_at = null`, `id_group_cek = null` |

---

## 5. Jenis Pencairan — Branching

```mermaid
flowchart TD
    JENIS{"Jenis Pencairan<br/>Anggaran?"}
    
    JENIS -->|Cash| CASH["💵 Cash<br/>• PIC ambil dana tunai<br/>• Grouped per 'Group Cek' (no_cek + tanggal)<br/>• Track pengambilan per batch"]
    JENIS -->|"Transfer Langsung"| TRANSFER["🏦 Transfer Langsung<br/>• Langsung ke rekening vendor/pihak ketiga<br/>• Info: nama_bank, atas_nama, no_rekening<br/>• Invoice pembayaran (file)"]
    
    CASH --> CASH_APPROVE["Keuangan approve:<br/>• Buat/pilih Group Cek<br/>• No cek + tanggal cek"]
    TRANSFER --> TRANSFER_APPROVE["Keuangan approve:<br/>• Set bank sumber (BCA/CIMB/Mandiri/Permata)<br/>• Tanggal pembayaran"]
    
    CASH_APPROVE --> CASH_POST["Post-approval:<br/>PengambilanDana page<br/>• Track diambil/belum/sebagian<br/>• Cash In (pengembalian sisa)"]
    TRANSFER_APPROVE --> TRANSFER_POST["Post-approval:<br/>TransferPengajuan page<br/>• Upload bukti transfer<br/>• ApprovedPengajuan page"]
    
    style CASH fill:#fff9c4
    style TRANSFER fill:#e3f2fd
```

### 5.1 Post-Approval: Cash — Pengambilan Dana

Setelah approve Cash, alur dilanjutkan di **PengambilanDana** page:

| Aspek | Detail |
|---|---|
| **Page** | `app/Filament/Pages/Anggaran/PengambilanDana.php` |
| **Akses** | Shield-gated (KEUANGAN/SUPER_ADMIN) |
| **Tabs** | "Belum Diambil / Diambil Sebagian" \| "Diambil Semua" |
| **Model tracking** | `PengajuanAnggaranDiambil` (`jumlah_anggaran_yang_diambil`) |
| **Sisa formula** | `sisa = total_pencairan - Σ(diambil) - Σ(CashIn pengembalian)` |
| **Status** | Belum Diambil → Diambil Sebagian → Lunas/Selesai |
| **Actions** | `pengambilanDana` (link ke view), `cashIn` (pengembalian sisa) |

#### Cash In (Pengembalian Sisa Pencairan)

| Aspek | Detail |
|---|---|
| **Trigger** | `PengambilanDana.php:244-339` (`cashIn` action) |
| **Guard** | `sisa > 0` |
| **Model** | `CashIn` (via `LpjBudgetHelper::processPencairanCashIn`) |
| **Jenis** | Cash / Transfer (via `JenisPengembalian` enum) |
| **Side effect Transfer** | Buat `TransferCashIn` (nama_bank, atas_nama, rekening_tujuan, bukti_transfer) |

### 5.2 Post-Approval: Transfer — Transfer Pengajuan

| Aspek | Detail |
|---|---|
| **Page** | `app/Filament/Pages/Anggaran/TransferPengajuan.php` |
| **Akses** | Shield-gated |
| **Actions** | `lihat_invoice`, `cetak` (print), `pembayaran` (update bank sumber) — KEUANGAN/SUPER_ADMIN |
| **Model** | `PengajuanAnggaranTransfer` (via `IfJenisPengajuanPencairanAnggaranIsTransfer`) |

---

## 6. SLA Approval Keuangan — 7 Hari Kerja

| Aspek | Detail |
|---|---|
| **Hitung dari** | `submitted_at` |
| **Deadline** | 7 hari kerja (exclude weekend + `PenjadwalanHariLibur`) |
| **Tampilan** | Kolom "Sisa Hari Approval" di `PengajuanPencairanAnggaransTable` |
| **Warna** | Biru (>2 hari), Kuning (≤2 hari), Merah (terlewat), Hijau (approved), Merah (rejected) |
| **Eskalasi** | Label "Eskalasi ke Pelaksana Harian (ED)" — **kosmetik**, tidak auto-reject/escalate |
| **Holiday cache** | `Cache::remember('holiday_dates_array', 3600, ...)` |

---

## 7. Kolom Database — Model `PengajuanPencairanAnggaran`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_group_cek` | FK nullable | Group Cek (Cash only, diisi saat approve) |
| `id_tgl_frekuensi` | FK nullable | Frekuensi pelaksanaan |
| `id_tanggal_pelaksanaan_kegiatan` | FK | Event utama |
| `keterangan_kebutuhan_anggaran` | text | Keterangan kebutuhan |
| `tanggal_dibutuhkan` | date | Tanggal dana dibutuhkan |
| `jenis_pencairan_anggaran` | string | 'Cash' \| 'Transfer Langsung' \| 'Transfer PIC' |
| `total_pencairan` | decimal | Total nominal pencairan |
| `submitted_at` | datetime | Timestamp submit |
| `approved_at` | datetime | Timestamp approve |
| `rejected_at` | datetime | Timestamp reject |
| `status_approval` | int (enum) | Cast ke `StatusApprovalPencairanAnggaran` |

### Relasi

| Relasi | Model Target | Tipe | Keterangan |
|---|---|---|---|
| `groupCek()` | `GroupCek` | belongsTo | Group cek untuk Cash |
| `tanggalFrekuensiPelaksanaanProject()` | `TanggalFrekuensiPelaksanaanProject` | belongsTo | Frekuensi event |
| `tanggalPelaksanaanKegiatan()` | `TanggalPelaksanaanKegiatan` | belongsTo | Event utama |
| `ifJenisPengajuanPencairanAnggaranIsTransfer()` | `IfJenisPengajuanPencairanAnggaranIsTransfer` | hasOne | Info transfer (bank, rekening, invoice) |
| `rincianItemPencairanAnggaran()` | `RincianItemPencairanAnggaran` | hasMany | Detail item budget yang dicairkan |
| `pengajuanAnggaranDiterima()` | `PengajuanAnggaranDiterima` | hasOne | Konfirmasi penerimaan |
| `pengajuanAnggaranDiambil()` | `PengajuanAnggaranDiambil` | hasMany | Track pengambilan per batch (Cash) |
| `pengembalianCashIns()` | `CashIn` | hasMany | Cash In pengembalian sisa (sumber='pencairan') |
| `catatanPengajuanPencairanAnggaran()` | `CatatanPengajuanPencairanAnggaran` | hasMany | Catatan reject/notes |
| `realisasiAnggaran()` | `RealisasiAnggaran` | hasMany | Realisasi terkait |

### Model Boot — Auto Sync

```php
// Setiap saved/deleted:
static::saved(function ($model) {
    $model->clearBudgetCache();                          // Invalidate cache budget per org
    LpjBudgetHelper::syncTransferToRealisasi($model);    // Auto-sync Transfer → Realisasi
});
```

---

## 8. Entry Points & Role Matrix

```mermaid
flowchart LR
    subgraph "PIC / PIC_EVENT"
        A1["ViewPencairan page<br/>(per event — CRUD draft)"]
        A2["PengajuanPencairanAnggaranRM<br/>(Create/Edit/Delete/Submit)"]
    end
    
    subgraph "KEUANGAN"
        B1["PengajuanPencairanAnggaranResource<br/>(List: Transfer/Cash/Approved/Rejected tabs)"]
        B2["PengajuanPencairanAnggaransTable<br/>(Approve/Reject single+bulk)"]
        B3["ApprovedPengajuan page<br/>(Cash/Transfer tabs, upload bukti)"]
        B4["PengambilanDana page<br/>(Track Cash diambil/sisa)"]
        B5["TransferPengajuan page<br/>(Update bank sumber, cetak)"]
    end
    
    subgraph "SUPER_ADMIN"
        C1["PengajuanPencairanAnggaransTable<br/>(Unapprove / Delete)"]
    end
    
    subgraph "PLH"
        D1["PengajuanPencairanAnggaranResource<br/>(View only)"]
    end
```

| Role | Akses | Transisi |
|---|---|---|
| **PIC / PIC_EVENT** | ViewPencairan, Create/Edit/Delete/Submit draft | `PENDING → DIAJUKAN_KE_FINANCE`; `DIREJECT → DIAJUKAN_KE_FINANCE` |
| **MANAJEMEN** | ViewPencairan (same org) | CRUD draft (same org) |
| **KEUANGAN** | PengajuanPencairanAnggaranResource, ApprovedPengajuan, PengambilanDana, TransferPengajuan | `DIAJUKAN_KE_FINANCE → DIAPPROVE_FINANCE / DIREJECT_FINANCE` |
| **PLH** | PengajuanPencairanAnggaranResource (view) | — |
| **SUPER_ADMIN** | Semua + Unapprove + Delete | `DIAPPROVE/DIREJECT → DIAJUKAN_KE_FINANCE` |

---

## 9. Editabilitas

| Status | Editable? | Submit? | Keterangan |
|---|---|---|---|
| `PENDING` (Draft) | ✅ Ya | ✅ Ya (jika gate batas waktu terpenuhi) | Bebas edit |
| `DIREJECT_FINANCE` | ✅ Ya | ✅ Ya (resubmit) | Perbaiki lalu submit ulang |
| `DIAJUKAN_KE_FINANCE` | ❌ Tidak | — | Menunggu Keuangan |
| `DIAPPROVE_FINANCE` | ❌ Tidak | — | Terminal, dana siap dicairkan |

---

## 10. Relasi ke Budget Dashboard & Guard Sisa Anggaran

Pencairan anggaran berkontribusi ke **fase Persiapan** di Dashboard Anggaran:

```
BudgetPhaseCalculator::getPersiapanBudget($event):
  SUM(rincian_item_pencairan_anggarans.jumlah_pengajuan)
  WHERE pengajuan_pencairan_anggarans.status_approval = DIAPPROVE_FINANCE
  (Untuk Cash: hanya proporsi yang sudah diambil via pengajuan_anggaran_diambil)
```

| Fase Budget | Sumber | Kolom |
|---|---|---|
| Desain | `update_anggaran_program_kerja` (fallback `anggaran_program_kerja`) | `total_budget_line` |
| Perencanaan | `anggaran_program_kerja` | `total_budget_line` |
| **Persiapan** | **`rincian_item_pencairan_anggarans`** + `pengajuan_honor` (DIAPPROVE_FINANCE) | **`jumlah_pengajuan`** / `total_amount` |
| Pelaporan | `realisasi_anggaran` + `pengajuan_honor` (DIAPPROVE_FINANCE) | `total` / `total_amount` |

### Guard Pengajuan Pencairan (`SisaBudgetHelper`)
- **Validasi Plafon Riil**: Pada `PengajuanPencairanAnggaranRelationManager`, pemilihan item budget memanggil `SisaBudgetHelper::getSisaBudgetUmum()`, yang secara otomatis menghitung sisa plafon setelah dikurangi pencairan berjalan dan klaim honorarium internal/ekskur.
- **Strict Input Validation**: Input `jumlah_pengajuan` divalidasi via *Closure Rule* agar tidak dapat melampaui sisa budget aktif.
- **Dynamic Header Guard**: Tombol `CreateAction` (Tambah Pengajuan) otomatis disembunyikan jika seluruh line anggaran event bernilai sisa $\le 0$.

---

## 11. Caveats

- **`Transfer PIC`** ada sebagai opsi di kode tapi **di-comment out** di form — hanya `Cash` dan `Transfer Langsung` aktif
- **SLA 7 hari kerja** di tabel Keuangan adalah **kosmetik** — tidak ada auto-reject atau auto-escalate
- **Batas waktu submit** (Cash: 7 hari kerja jika > 1 juta, 3 hari kerja jika ≤ 1 juta; Transfer: 1 hari kerja) menggunakan `getWorkingDaysCount()` — hitung hari kerja dari `now()` ke `tanggal_dibutuhkan`, bukan dari `submitted_at`
- **Bulk approve/reject** hanya tersedia di tab Cash pada `PengajuanPencairanAnggaransTable`
- **Group Cek** hanya untuk Cash — Transfer tidak punya konsep group
- `status_under_review` **tidak ada** di model pencairan (berbeda dari `ApprovalProposal`)
- Model boot `saved` dan `deleted` trigger `clearBudgetCache()` + `syncTransferToRealisasi()` — Transfer yang di-approve auto-sync ke `RealisasiAnggaran`
- PIC edit access di `PengajuanPencairanAnggaranRelationManager` dicek double: `(isPic && isPicForThisEvent) || (isManajemen && isSameOrganization)`

---

## 12. File Terkait (Index)

### Enum & Model
| File | Peran |
|---|---|
| `app/Enums/StatusApprovalPencairanAnggaran.php` | State machine pencairan (4 cases) |
| `app/Enums/JenisPengembalian.php` | Jenis pengembalian Cash In |
| `app/Models/PengajuanPencairanAnggaran.php` | Model utama pencairan |
| `app/Models/RincianItemPencairanAnggaran.php` | Detail item pencairan |
| `app/Models/IfJenisPengajuanPencairanAnggaranIsTransfer.php` | Info transfer (bank/rekening) |
| `app/Models/PengajuanAnggaranDiambil.php` | Track pengambilan Cash |
| `app/Models/PengajuanAnggaranDiterima.php` | Konfirmasi penerimaan |
| `app/Models/GroupCek.php` | Group cek (no_cek + tanggal) |
| `app/Models/CashIn.php` | Pengembalian sisa |
| `app/Models/TransferCashIn.php` | Detail transfer Cash In |
| `app/Models/CatatanPengajuanPencairanAnggaran.php` | Catatan reject |

### Filament — PIC Entry Points
| File | Peran |
|---|---|
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewPencairan.php` | Hub pencairan per event (info budget + RM) |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/PengajuanPencairanAnggaranRelationManager.php` | CRUD draft + submit/approve/reject per event |

### Filament — Keuangan Entry Points
| File | Peran |
|---|---|
| `app/Filament/Resources/PengajuanPencairanAnggarans/PengajuanPencairanAnggaranResource.php` | Resource utama (nav KEUANGAN/SUPER_ADMIN/PLH) |
| `app/Filament/Resources/PengajuanPencairanAnggarans/Tables/PengajuanPencairanAnggaransTable.php` | Table approve/reject/unapprove + SLA + bulk |
| `app/Filament/Resources/PengajuanPencairanAnggarans/Pages/ListPengajuanPencairanAnggarans.php` | List tabs (Transfer/Cash/Approved/Rejected) |
| `app/Filament/Resources/PengajuanPencairanAnggarans/Pages/ViewPengajuanPencairanAnggaran.php` | View + approve/reject header actions |
| `app/Filament/Pages/Anggaran/ApprovedPengajuan.php` | Page approved (Cash/Transfer tabs) + upload bukti |
| `app/Filament/Pages/Anggaran/PengambilanDana.php` | Track Cash diambil/sisa + Cash In |
| `app/Filament/Pages/Anggaran/TransferPengajuan.php` | Transfer: update bank sumber, cetak, invoice |

### Filament — Group Cek
| File | Peran |
|---|---|
| `app/Filament/Resources/GroupCeks/RelationManagers/PengajuanPencairanAnggaranRelationManager.php` | Lihat pencairan per group cek |

### Util & Service
| File | Peran |
|---|---|
| `app/Utils/Budget/SisaBudgetHelper.php` | Hitung sisa budget per item |
| `app/Utils/Budget/LpjBudgetHelper.php` | `syncTransferToRealisasi`, `processPencairanCashIn` |
| `app/Utils/Budget/BudgetPhaseCalculator.php` | `getPersiapanBudget` (Persiapan = pencairan approved) |
| `app/Services/WhatsAppUrlGenerator.php` | Generate link WA ke PIC event |

### Livewire Notifications
| File | Peran |
|---|---|
| `app/Livewire/Anggaran/NotificationPencairanAnggaran.php` | Notifikasi pencairan |
| `app/Livewire/Anggaran/NotificationRejectedPencairan.php` | Notifikasi reject |
| `app/Livewire/Keuangan/KeuanganNotificationBanner.php` | Banner notifikasi keuangan |

### Koreksi tanggal pelaksanaan setelah approval

Pada tabel pencairan event, SUPER_ADMIN dapat mengoreksi pilihan periode pada pengajuan berstatus approved dengan alasan wajib. Server memeriksa ulang peran, kepemilikan event, status, periode asal dan tujuan, serta LPJ pada kedua periode. Sesuai keputusan pengguna 13 November 2026, pencairan Cash pada kegiatan multiperiode dapat berpindah dari LPJ asal yang sedang diproses sebelum approval final Finance; status LPJ tetap dan dasar anggaran LPJ asal serta tujuan berubah. LPJ tujuan yang disubmit/selesai, LPJ asal yang selesai, data LPJ yang tidak konsisten, pengembalian atau defisit yang terkait pengajuan maupun kedua periode menghentikan proses; realisasi dengan nota atau catatan juga menghentikannya. Pengajuan dan realisasi dikunci selama transaksi. Untuk kegiatan multiperiode, realisasi yang terhubung dipindahkan tanpa membangun ulang rinciannya; pada LPJ tunggal realisasi tetap pada periode LPJ pertama. Nominal dan status tidak diubah. Kegagalan pencatatan aktivitas membatalkan transaksi. Tidak ada perubahan data lingkungan pengguna oleh fitur sampai aksi dijalankan.

### Dokumen Pasangan

| File | Peran |
|---|---|
| [`budget_phase.md`](../budget_phase.md) | Budget phase calculator & dashboard |
| [`alur_fase_persiapan.md`](alur_fase_persiapan.md) | Konteks fase Persiapan (source doc) |
| [`alur_fase_perencanaan.md`](../2.perencanaan/alur_fase_perencanaan.md) | Fase sebelumnya (Perencanaan → gate masuk Persiapan) |
