# Alur Fase Pelaporan & LPJ (Reporting and Evaluation Phase Flow)

> Dokumentasi **produksi** fase Pelaporan & Evaluasi (LPJ): mekanisme penyusunan realisasi anggaran dan nota, otomatisasi sinkronisasi pencairan transfer, *state machine* approval LPJ berjenjang (Kepala Unit → Keuangan → PLH), perhitungan SLA 7 hari kerja, serta penanganan otomatis pengembalian sisa dana (*Cash In*) maupun penggantian defisit anggaran (*Defisit*).
>
> Pasangan:
> - [`alur_fase_pelaksanaan.md`](../4.pelaksanaan/alur_fase_pelaksanaan.md) = fase sebelumnya. Gate masuk LPJ: `pelaksanaan_submitted_at` diisi oleh PIC.
> - [`lpj-approval-flow-analysis.md`](lpj-approval-flow-analysis.md) = referensi analisa historis bug fix & penambahan stage PLH (snapshot per 2026-07-29, sudah diimplementasi).
> - [`alur_cash_in.md`](alur_cash_in.md) = rincian alur penerimaan *Cash In* (pengembalian sisa dana / surplus LPJ).
> - [`alur_defisit.md`](alur_defisit.md) = rincian alur *Defisit* & Bukti Pengeluaran Kas/Bank (penggantian kelebihan belanja / defisit LPJ).

---

## 1. Konteks

Fase Pelaporan & Evaluasi (*Reporting and Evaluation*) merupakan tahap akhir dalam siklus kegiatan/event. PIC mempertanggungjawabkan penggunaan anggaran yang telah dicairkan dan menyajikan realisasi keuangan beserta bukti fisik (nota/kwitansi).

Proses utama fase ini mencakup:
1. **Penyusunan Nota Realisasi & Item Realisasi**: Pengunggahan lampiran nota dan rincian kuantitas/harga item.
2. **Auto-Sync Transfer**: Pengajuan pencairan transfer yang sudah disetujui Finance otomatis masuk ke tabel realisasi.
3. **Pengajuan (Submission) LPJ**: Kunci submit yang mensyaratkan fase Pelaksanaan telah disubmit.
4. **Approval LPJ Berjenjang**: Persetujuan bertahap dari Kepala Unit, Keuangan, hingga Executive Director (PLH).
5. **Rekonsiliasi Sisa Dana (Cash In) & Defisit Anggaran**:
   - Jika $\text{Realisasi} < \text{Budget Cair}$, otomatisasi pengembalian sisa anggaran LPJ & sisa pencairan tunai yang belum diambil saat Keuangan melakukan *approve* ([`alur_cash_in.md`](alur_cash_in.md)).
   - Jika $\text{Realisasi} > \text{Budget Cair}$, otomatisasi pembentukan record penggantian defisit kas keluar beserta nomor kwitansi defisit dan bukti pengeluaran BKK ([`alur_defisit.md`](alur_defisit.md)).

Tujuh file titik mulai:

**Edit angka anggaran melalui modal:** empat kolom Q1/Q2/Q3/harga satuan pada Realisasi Budget ditampilkan sebagai kolom baca dan diubah melalui **Aksi → Ubah Realisasi**. Pada Penggunaan Anggaran, kuantitas/frekuensi/volume/harga satuan diubah melalui **Aksi → Ubah Penggunaan**. Kedua jalur memakai modal Edit yang sudah tersedia; perhitungan total tetap dilakukan oleh model. Hak edit dan keanggotaan record pada relasi owner diperiksa ulang sebelum simpan. Pada Realisasi Budget, guard fase LPJ tetap berlaku. Sesuai keputusan pengguna, izin modal Edit lama dipertahankan: nominal yang terhubung ke pencairan tetap dapat diubah lewat modal oleh pengguna yang berhak, walaupun dahulu kolom inline-nya dikunci. SelectColumn, checkbox dan kolom tanggal di luar cakupan tetap mengikuti alurnya semula. Pembaruan linimasa Submit LPJ tetap dijalankan setelah menyimpan realisasi.

| File | Peran dalam alur |
|---|---|
| `app/Filament/Pages/Event/LpjEvent.php` | Navigasi utama PIC ("LPJ Event"). Menampilkan daftar event milik PIC. |
| `app/Filament/Pages/Event/ListFrekuensiLpj.php` | List jadwal/frekuensi event yang siap dibuatkan LPJ. Action: "Buat LPJ". |
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php` | Hub utama pengisian LPJ oleh PIC & aksi submit/approve/reject. |
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/NotaRealisasiAnggaranRelationManager.php` | Manajemen lampiran dokumen nota/kwitansi. |
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/RealisasiAnggaranRelationManager.php` | Rincian realisasi item anggaran, catatan revisi realisasi, dan ringkasan surplus/defisit. |
| `app/Filament/Pages/Event/ApprovalLpj.php` | Antrian approval LPJ untuk Kepala Unit, Keuangan, dan PLH/ED (dengan indikator SLA 7 hari). |
| `app/Filament/Resources/CashIns/CashInResource.php` & `Defisits/DefisitResource.php` | Modul pencatatan penerimaan pengembalian sisa (Cash In) dan penggantian dana kurang (Defisit). |

---

## 2. Diagram State Machine Approval LPJ

State machine approval LPJ disimpan pada tabel `approval_lpj` (kolom `status_approved`), menggunakan enum `StatusApprovalProposal`:

```mermaid
stateDiagram-v2
    [*] --> DIAJUKAN: PIC Submit LPJ (ViewLpj, DB::transaction)
    
    DIAJUKAN --> DIAPPROVE_KEPALA_UNIT: Kepala Unit Approve
    DIAJUKAN --> DIAPPROVE_EXECUTIVE_DIRECTOR: Kepala Unit Approve (skip-path: event tanpa budget)
    DIAJUKAN --> DIREJECT_KEPALA_UNIT: Kepala Unit Reject (+ Catatan)
    
    DIAPPROVE_KEPALA_UNIT --> DIAJUKAN_KE_EXECUTIVE_DIRECTOR: Keuangan Approve (+ buat CashIn jika sisa / buat Defisit jika minus)
    DIAPPROVE_KEPALA_UNIT --> DIREJECT_FINANCE: Keuangan Reject (+ Catatan & Rollback CashIn/Defisit)
    
    DIAJUKAN_KE_EXECUTIVE_DIRECTOR --> DIAPPROVE_EXECUTIVE_DIRECTOR: PLH / ED Approve (Terminal Approved)
    DIAJUKAN_KE_EXECUTIVE_DIRECTOR --> DIREJECT_EXECUTIVE_DIRECTOR: PLH / ED Reject (+ Catatan & Rollback CashIn/Defisit)

    DIREJECT_KEPALA_UNIT --> DIAJUKAN: PIC Submit Ulang LPJ
    DIREJECT_FINANCE --> DIAJUKAN: PIC Submit Ulang LPJ
    DIREJECT_EXECUTIVE_DIRECTOR --> DIAJUKAN: PIC Submit Ulang LPJ
    
    DIAPPROVE_EXECUTIVE_DIRECTOR --> [*]: Selesai (LPJ Final)
```

> **Cash In, Defisit & Rollback:** Terbentuk saat **Keuangan Approve** via modal `SisaCashInSchema` (jika ada sisa $\rightarrow$ `LpjBudgetHelper::processSisaCashInOnApprove`; jika ada defisit $\rightarrow$ `LpjBudgetHelper::processDefisitOnApprove`). Rollback otomatis dijalankan saat reject di stage mana pun pasca-KU melalui `rollbackSisaCashInOnReject` dan `rollbackDefisitOnReject`. Rincian alur Cash In ada di [`alur_cash_in.md`](alur_cash_in.md) dan alur Defisit di [`alur_defisit.md`](alur_defisit.md).


### Enum & Nilai Numerik

| Status | Enum Value | Penjelasan |
|---|---|---|
| `DIAJUKAN` | 0 | PIC submit LPJ |
| `DIREJECT_KEPALA_UNIT` | 3 | Kepala Unit menolak |
| `DIREJECT_FINANCE` | 4 | Keuangan menolak |
| `DIAPPROVE_KEPALA_UNIT` | 6 | Kepala Unit setuju |
| `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` | 8 | Keuangan setuju, eskalasi ke PLH |
| `DIREJECT_EXECUTIVE_DIRECTOR` | 9 | PLH menolak |
| `DIAPPROVE_EXECUTIVE_DIRECTOR` | 12 | PLH setuju (terminal sukses) |

> **Catatan**: `DIAPPROVE_FINANCE` (=1) **tidak dipakai** di flow LPJ. Nilai ini tetap digunakan di flow proposal/event lainnya. Keuangan approve di LPJ menulis `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` (=8).

---

## 3. Detail Tahapan Alur LPJ

### A. Pengisian Data Realisasi & Auto-Sync Transfer
1. **Nota Realisasi Anggaran (`NotaRealisasiAnggaranRelationManager.php`)**:
   - PIC mengunggah berkas foto/PDF nota atau kwitansi (`attachment`).
   - Setiap nota dapat dikaitkan dengan satu atau lebih *Kategori Item Budget*.
2. **Realisasi Anggaran (`RealisasiAnggaranRelationManager.php`)**:
   - PIC memasukkan rincian kuantitas ($Q_1$), frekuensi ($Q_2$), volume ($Q_3$), dan harga satuan ($H_{satuan}$).
   - **Auto-Sync Transfer (`LpjBudgetHelper::syncTransferToRealisasi`)**:
     - Setiap kali ada pengajuan pencairan anggaran bertipe **Transfer** (*Transfer Langsung* / *Transfer PIC*) yang disetujui Finance (`DIAPPROVE_FINANCE`), sistem secara otomatis memasukkan item rincian tersebut ke tabel `realisasi_anggaran`.
     - Item hasil sync ini diberi *badge* `"Auto Sync Transfer"` dan **terkunci** (`disabled`), tidak dapat diedit atau dihapus secara manual dari UI oleh PIC.
3. **Ringkasan Surplus / Defisit & Integrasi Honor**:
   - Pada bagian bawah tabel realisasi anggaran, sistem menampilkan perhitungan otomatis:
     $$\text{Selisih (Surplus/Defisit)} = \text{Total Budget Cair} - \text{Total Realisasi LPJ}$$
   - Jika bernilai $\ge 0$, ditampilkan dengan warna hijau (surplus/pas). Jika $< 0$, ditampilkan merah (defisit).
   - **Integrasi Honor (`LpjBudgetHelper`)**:
     Dalam perhitungan fase anggaran terpadu, total realisasi pelaporan dihitung mencakup belanja LPJ dan honor yang disetujui Finance:
     $$\text{Total Pelaporan} = \text{LpjBudgetHelper::calculateTotalPelaporan}(\$owner) = \sum \text{Realisasi LPJ} + \sum \text{Honor Approved}$$

---

### B. Pengajuan LPJ (Submission)
- **Gate Utama Validation**: Tombol **"Submit LPJ Event"** pada `ViewLpj.php` di-`disabled` dan divalidasi ketat melalui `$record->canSubmitLpj()`. Pengajuan LPJ mensyaratkan:
  1. **Fase Pelaksanaan Disubmit**: `pelaksanaan_submitted_at !== null`.
  2. **Kegiatan Linimasa Output Kunci (`Update Output Kunci`)**: Khusus kegiatan linimasa `'Update Output Kunci'` yang menjadi patokan utama — wajib telah aktual selesai (`status == 1` dan `aktual_selesai !== null`) dengan seluruh rincian nilai aktual output kunci terisi.
  > **Bypass Alur MANAJEMEN**: Untuk project manajemen (`isManajemenProject()`), kedua persyaratan di atas **di-bypass sepenuhnya** (`TanggalFrekuensiPelaksanaanProject::getLpjSubmitValidationDetails()`). Proyek dapat langsung di-submit tanpa melalui fase pelaksanaan maupun pelaporan output kunci.
- **UI Banner Checklist (`lpj-submit-checklist.blade.php`)**: Menampilkan kartu indikator visual interaktif di bagian atas halaman `ViewLpj.php`. Jika persyaratan belum terpenuhi, kartu berwarna kuning/amber akan merinci status kegiatan `'Update Output Kunci'` beserta tautan navigasi langsung ke tab Output Kunci di Pelaksanaan Event. Jika syarat terpenuhi, kartu berubah menjadi hijau (*Siap Submit*).
- **Peringatan Batas Waktu**: Jika `lpj_submitted_at` diisi melebihi **30 hari** setelah `tanggal_selesai` event, sistem akan menampilkan *warning badge*: `"⚠️ Warning: Batas waktu submit LPJ (30 hari setelah event selesai) telah terlewati."` (`ViewLpj.php:488-492`)
- **Eksekusi Submit (`ViewLpj.php`, dibungkus `DB::transaction`)**:
  - Mengubah `pelaksanaan_frekuensi.lpj_submitted_at = now()`.
  - **Penetapan Status Approval LPJ**:
    - Alur Reguler: `status_approved = StatusApprovalProposal::DIAJUKAN` (menunggu persetujuan Kepala Unit).
    - **Alur MANAJEMEN**: `status_approved = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT` (langsung melompat ke antrean Keuangan /*Submitted to Finance*, melewati Kepala Unit).
  - Membuat/memperbarui *task* linimasa `LinimasaEventFrekuensi` (untuk alur reguler):
    - `input_phase` = `'Reporting and Evaluation'`
    - `kegiatan` = `'Submit LPJ Event'`
    - `status` = `1` (Selesai), `aktual_selesai` = `now()`
- **Submit Ulang setelah Reject**: Jika LPJ direject di stage manapun, PIC dapat melihat `catatan` penolakan dan menekan tombol "Submit Ulang LPJ Event" yang akan men-reset status ke `DIAJUKAN` (atau `DIAPPROVE_KEPALA_UNIT` untuk Manajemen).
- **Hak Super Admin**: `SUPER_ADMIN` memiliki tombol `cancel_submit_lpj` untuk mereset submission dan menghapus rekor `approval_lpj` apabila terjadi kesalahan input (`ViewLpj.php:239-269`).

---

### C. Approval Berjenjang & SLA (7 Hari Kerja)

Persetujuan LPJ dilakukan di **dua entry point** (logika identik, menggunakan shared helper):
1. Halaman list: `ApprovalLpj.php` — tabel dengan tombol approve/reject per baris.
2. Halaman detail: `ViewLpj.php` — header action approve/reject.

| Stage Approval | Role | Kondisi Input | Status Target Approve | Status Target Reject | Stamp yang ditulis |
|---|---|---|---|---|---|
| **Stage 1: Kepala Unit** | `KEPALA_UNIT` | `status_approved == DIAJUKAN` | `DIAPPROVE_KEPALA_UNIT` | `DIREJECT_KEPALA_UNIT` | `stamp_waktu_under_review` |
| **Stage 2: Keuangan** | `KEUANGAN` | `status_approved == DIAPPROVE_KEPALA_UNIT` | `DIAJUKAN_KE_EXECUTIVE_DIRECTOR` | `DIREJECT_FINANCE` | `stamp_waktu_approved` |
| **Stage 3: Executive Director** | `PLH` | `status_approved == DIAJUKAN_KE_EXECUTIVE_DIRECTOR` | `DIAPPROVE_EXECUTIVE_DIRECTOR` | `DIREJECT_EXECUTIVE_DIRECTOR` | `stamp_waktu_executive_director` |

#### Skip-Path: Event Tanpa Budget

Jika `LpjBudgetHelper::calculateTotalAnggaran() === 0` (event tidak memiliki anggaran yang dicairkan), Kepala Unit approve langsung melompat ke terminal `DIAPPROVE_EXECUTIVE_DIRECTOR`, melewati stage Keuangan dan PLH. Stamp `stamp_waktu_under_review`, `stamp_waktu_approved`, dan `stamp_waktu_executive_director` diisi sekaligus.

#### Struktur Tab Antrian Approval (`ApprovalLpj.php`)

Antrean approval pada halaman `ApprovalLpj.php` terbagi berdasarkan peran pengguna (*role-aware*):
- **Role `KEUANGAN`**:
  - `Submitted to Finance`: antrean LPJ yang menunggu tindakan Keuangan (`DIAPPROVE_KEPALA_UNIT`).
  - `Eskalasi ED`: LPJ yang telah disetujui Keuangan dan menunggu approval PLH (`DIAJUKAN_KE_EXECUTIVE_DIRECTOR`).
  - `Approved`: LPJ yang telah tuntas disetujui final oleh Executive Director (`DIAPPROVE_EXECUTIVE_DIRECTOR`).
  - `Rejected`: LPJ yang ditolak Keuangan (`DIREJECT_FINANCE`).
- **Role `PLH`**:
  - `Eskalasi ED`: antrean LPJ yang menunggu tindakan Executive Director (`DIAJUKAN_KE_EXECUTIVE_DIRECTOR`).
  - `Approved`: LPJ yang telah tuntas disetujui final (`DIAPPROVE_EXECUTIVE_DIRECTOR`).
  - `Rejected`: LPJ yang ditolak Executive Director (`DIREJECT_EXECUTIVE_DIRECTOR`).
- **Role `KEPALA_UNIT` & Default (`SUPER_ADMIN` / Pengguna Lain)**:
  - `Submitted`: antrean LPJ baru dari PIC yang menunggu persetujuan Kepala Unit (`DIAJUKAN`).
  - `Submitted to Finance`: LPJ yang telah disetujui Kepala Unit dan saat ini sedang menunggu/diproses Keuangan (`DIAPPROVE_KEPALA_UNIT`).
  - `Eskalasi ED`: LPJ yang sedang dalam peninjauan Executive Director (`DIAJUKAN_KE_EXECUTIVE_DIRECTOR`).
  - `Approved`: LPJ yang telah selesai/final disetujui Executive Director (`DIAPPROVE_EXECUTIVE_DIRECTOR`).
  - `Rejected`: seluruh LPJ unit yang berstatus ditolak (`StatusApprovalProposal::rejected()`).

#### Perhitungan SLA Approval
- Setiap tahap approval dibatasi waktu **7 hari kerja** (dihitung oleh `ApprovalDeadlineHelper::getRemainingDaysText`).
- Hari libur dihitung dari tabel `PenjadwalanHariLibur` + exclude weekend.
- Jika waktu tersisa mendekati batas, badge indikator di tabel `ApprovalLpj` akan berubah warna (hijau → kuning → merah/terlewat).
- **SLA bersifat cosmetic**: Tidak ada enforcement otomatis (auto-reject / auto-escalation) saat batas waktu terlewat.

---

### D. Rekonsiliasi Sisa Dana (Cash In), Defisit Anggaran & Rollback

Mekanisme rekonsiliasi keuangan terpicu saat **Keuangan** menyetujui LPJ:

1. **Form Modal `SisaCashInSchema`** (`app/Filament/Resources/ApprovalLpjs/Schemas/SisaCashInSchema.php`):
   Saat Keuangan mengklik **Approve LPJ**, dialog modal menampilkan opsi pemrosesan sisa atau defisit uang:
   - **Sisa Budget LPJ (Surplus)**: Jika $\text{Budget Cair} > \text{Total Realisasi LPJ}$, sisa budget dihitung via `calculateSisaBudgetLPJ`.
   - **Sisa Pencairan Cash Belum Diambil**: Pengajuan dana tunai yang diapprove tapi belum diambil fisik oleh PIC.
   - **Defisit Anggaran LPJ (Minus)**: Jika $\text{Total Realisasi LPJ} > \text{Budget Cair}$, defisit dihitung via `calculateDefisitLPJ`. Section ini memuat toggle `input_defisit_ke_menu_defisit` dan opsi metode pembayaran (Cash / Transfer).

2. **Pembuatan Rekor `CashIn` & `Defisit`**:
   - Dipanggil dari `ViewLpj.php` dan `ApprovalLpj.php` via shared helper:
     - `LpjBudgetHelper::processSisaCashInOnApprove` $\rightarrow$ membuat record `CashIn` (`sumber_pengembalian = 'lpj'` atau `'pencairan'`).
     - `LpjBudgetHelper::processDefisitOnApprove` $\rightarrow$ membuat record `Defisit` (`sumber_defisit = 'lpj'`).

3. **Mekanisme Rollback saat Reject**:
   - Jika LPJ yang sudah diapprove Keuangan kemudian **direject** oleh Keuangan atau PLH/ED, sistem mengeksekusi:
     - `LpjBudgetHelper::rollbackSisaCashInOnReject($frekuensi)`
     - `LpjBudgetHelper::rollbackDefisitOnReject($frekuensi)`
   - Hanya menghapus data otomatis (`id_pengajuan_pencairan_anggaran IS NULL`), data manual tidak terpengaruh.

> **Lihat juga rincian lengkap:**
> - [`alur_cash_in.md`](alur_cash_in.md) — Alur penerimaan Cash In (pengembalian sisa dana / surplus LPJ).
> - [`alur_defisit.md`](alur_defisit.md) — Alur pengeluaran Defisit & Bukti Pengeluaran Kas/Bank (penggantian kelebihan belanja LPJ).

---

## 4. Matriks Role / Level

| Resource / Page | Role | Hak Akses & Aksi |
|---|---|---|
| `LpjEvent`, `ListFrekuensiLpj` | PIC Event | Melihat daftar event & membuka form pengisian LPJ |
| `ViewLpj` | PIC Event | Mengisi nota, rincian realisasi, dan men-submit LPJ |
| `ViewLpj` | SUPER_ADMIN | Membatalkan submit LPJ (`cancel_submit_lpj`), melihat seluruh data |
| `ApprovalLpj` / `ViewLpj` | KEPALA_UNIT | Persetujuan Stage 1 (*Approve* / *Reject* LPJ unitnya). Tab default: "Submitted" |
| `ApprovalLpj` / `ViewLpj` | KEUANGAN | Persetujuan Stage 2 (*Approve* + olah Cash-In / Defisit via `SisaCashInSchema` / *Reject* + Rollback). Tab default: "Submitted to Finance" |
| `ApprovalLpj` / `ViewLpj` | PLH (ED) | Persetujuan Stage 3 Final (*Approve* / *Reject* + Rollback CashIn/Defisit). Tab default: "Eskalasi ED" |
| `LpjEvent` / `ViewLpj` | MANAJEMEN | Mengisi nota & realisasi anggaran unitnya, submit LPJ langsung ke antrean Keuangan (`DIAPPROVE_KEPALA_UNIT`) dengan bypass pelaksanaan & output kunci. |
| `CashInResource` | KEUANGAN, SUPER_ADMIN | Mengelola pencatatan penerimaan pengembalian sisa dana (kas masuk) |
| `DefisitResource`, `BuktiPengeluaranResource` | KEUANGAN, SUPER_ADMIN | Mengelola pencatatan penggantian defisit & bukti pengeluaran (kas keluar) |
| `NotificationLpjApproval` (Livewire) | KEPALA_UNIT, KEUANGAN, PLH | Dropdown notifikasi pending LPJ di header |

---

## 5. Caveats (Hal-hal Penting)

1. **Locking Item Auto-Sync Transfer**: Item realisasi anggaran yang berasal dari pencairan transfer tidak boleh dihapus/diedit manual oleh PIC. Jika terjadi perubahan nominal, revisi harus dilakukan pada pengajuan pencairan atau via penyesuaian Keuangan.
2. **Keterikatan Gate Submit**: `pelaksanaan_submitted_at` adalah syarat mutlak untuk alur reguler. Khusus alur MANAJEMEN, syarat ini di-bypass penuh.
3. **Bypass Approval Kepala Unit pada MANAJEMEN**: Proyek manajemen tidak melewati stage Kepala Unit, melainkan langsung ke antrean Keuangan (`DIAPPROVE_KEPALA_UNIT`).
4. **Rollback Safety pada CashIn & Defisit**: `rollbackSisaCashInOnReject` dan `rollbackDefisitOnReject` hanya menghapus rekor otomatis (`id_pengajuan_pencairan_anggaran IS NULL`).
5. **Rekonsiliasi di Stage Keuangan**: Pembuatan CashIn dan Defisit dilakukan saat Keuangan approve (bukan PLH/ED). PLH/ED melakukan rollback jika reject.
6. **Duplikasi Entry Point**: Logika approve/reject ada di dua tempat (`ApprovalLpj.php` dan `ViewLpj.php`). Keduanya sudah menggunakan shared helper `LpjBudgetHelper` dan `SisaCashInSchema` untuk konsistensi.
7. **SLA Non-Enforced**: Deadline 7 hari kerja approval dan 30 hari submit hanya bersifat visual (badge/tooltip). Tidak ada scheduled command atau auto-reject.

---

## 6. File Terkait

**Filament Pages & Resources**
- `app/Filament/Pages/Event/LpjEvent.php`
- `app/Filament/Pages/Event/ListFrekuensiLpj.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php`
- `app/Filament/Pages/Event/ApprovalLpj.php`
- `app/Filament/Resources/CashIns/CashInResource.php`
- `app/Filament/Resources/Defisits/DefisitResource.php`
- `app/Filament/Resources/BuktiPengeluarans/BuktiPengeluaranResource.php`
- `app/Filament/Pages/Penerimaan/TransferDefisit.php`

**Relation Managers & Schemas**
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/NotaRealisasiAnggaranRelationManager.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/RealisasiAnggaranRelationManager.php`
- `app/Filament/Resources/ApprovalLpjs/Schemas/SisaCashInSchema.php`
- `app/Filament/Resources/BuktiPengeluarans/RelationManagers/DefisitsRelationManager.php`

**Helpers & Models**
- `app/Utils/Budget/LpjBudgetHelper.php`
- `app/Utils/Kwitansi/KwitansiGenerator.php`
- `app/Utils/Event/ApprovalDeadlineHelper.php`
- `app/Models/ApprovalLpj.php`
- `app/Models/NotaRealisasiAnggaran.php`
- `app/Models/RealisasiAnggaran.php`
- `app/Models/CashIn.php`
- `app/Models/Defisit.php`
- `app/Models/BuktiPengeluaran.php`
- `app/Models/TransferDefisit.php`

**Livewire & Controller Cetak**
- `app/Livewire/Event/NotificationLpjApproval.php`
- `app/Http/Controllers/Cetak/CetakDokumenController.php`

**Dokumen Terkait**
- [`alur_fase_pelaksanaan.md`](../4.pelaksanaan/alur_fase_pelaksanaan.md) — Dokumentasi fase Pelaksanaan & gate `pelaksanaan_submitted_at`
- [`alur_laporan_honor.md`](alur_laporan_honor.md) — Dokumentasi alur Laporan Honorarium (Non-Ekskur, Ekskur, Bina Prestasi) & Rekapitulasi Pembayaran
- [`alur_cash_in.md`](alur_cash_in.md) — Dokumentasi penerimaan Cash In (pengembalian sisa dana)
- [`alur_defisit.md`](alur_defisit.md) — Dokumentasi pengeluaran Defisit & Bukti Pengeluaran Kas/Bank
- [`lpj-approval-flow-analysis.md`](lpj-approval-flow-analysis.md) — Snapshot analisa alur approval LPJ

