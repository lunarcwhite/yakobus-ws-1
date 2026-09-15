# Alur Pengeluaran Defisit Anggaran LPJ & Bukti Pengeluaran Kas/Bank

> Dokumentasi **produksi** alur *Defisit*: pencatatan dan penggantian dana kas keluar (kas/bank) kepada PIC/Unit atas realisasi belanja LPJ yang melebihi total anggaran yang dicairkan (saldo defisit / minus). Mencakup pembentukan otomatis saat approve LPJ oleh Keuangan, auto-generate Bukti Pengeluaran (BKK) & nomor kwitansi defisit, integrasi transfer defisit, hingga modul kelola di Filament dan cetakan PDF resmi.
>
> Pasangan:
> - [`alur_cash_in.md`](alur_cash_in.md) = alur penerimaan *Cash In* (kebalikan dari Defisit: penerimaan pengembalian sisa dana / surplus LPJ).
> - [`alur_fase_pelaporan.md`](alur_fase_pelaporan.md) = alur fase Pelaporan & LPJ secara umum (tempat kalkulasi Defisit di-trigger saat approval Keuangan).
> - [`lpj-approval-flow-analysis.md`](lpj-approval-flow-analysis.md) = analisa flow approval LPJ berjenjang.

---

## 1. Konteks & Prinsip Bisnis

*Defisit Anggaran LPJ* adalah mekanisme **rekonsiliasi kelebihan belanja**: saat kegiatan/event telah selesai dan PIC menyusun LPJ, total realisasi pengeluaran riil di lapangan terkadang lebih besar daripada dana yang telah dicairkan oleh Keuangan ($\text{Total Realisasi} > \text{Budget Cair}$).

Dalam situasi tersebut, saldo LPJ bernilai **minus (defisit)**. Yayasan/Keuangan berkewajiban mengganti kelebihan belanja tersebut kepada PIC/Unit kegiatan.

### Perbandingan Karakteristik: Cash In (Surplus) vs Defisit (Minus)

| Aspek | Cash In (Pengembalian Sisa) | Defisit (Penggantian Kurang) |
|---|---|---|
| **Kondisi LPJ** | $\text{Total Realisasi} < \text{Budget Cair}$ (Surplus / Sisa Dana) | $\text{Total Realisasi} > \text{Budget Cair}$ (Minus / Defisit) |
| **Arus Kas** | **Kas Masuk** (PIC mengembalikan sisa dana ke Keuangan) | **Kas Keluar** (Keuangan mencairkan dana pengganti ke PIC) |
| **Dokumen Bukti Kas** | **Bukti Penerimaan Kas/Bank** (`BKM/{Ymd}/{seq:3}`) | **BUKTI PENGELUARAN KAS/BANK** (`BKK/{Ymd}/{seq:3}`) |
| **Pihak "Diterima Dari" di Kwitansi** | **PIC / Unit Event** (pembayar) | **YAYASAN SANTO YAKOBUS** (pembayar) |
| **Penanda Tangan Kwitansi** | **Yayasan Santo Yakobus / Bendahara** (penerima dana) | **PIC Event** (penerima dana pengganti) |
| **Format No. Kwitansi** | `{seq:3}/CI-{unit}/{schoolYear}/{romanMonth}/{year}` | `{seq:3}/DEF-{unit}/{schoolYear}/{romanMonth}/{year}` |
| **Threshold Auto Bukti** | CASH > Rp 500.000 auto Bukti Penerimaan | CASH > Rp 500.000 auto Bukti Pengeluaran |
| **Navigasi Filament** | `Penerimaan Budget` $\rightarrow$ **Cash In** | `Pengeluaran Budget` $\rightarrow$ **Defisit**, **Bukti Pengeluaran**, **Transfer Defisit** |

---


## 2. Diagram Alur End-to-End

```mermaid
flowchart TD
    subgraph LPJ_PHASE["1. Evaluasi & Approval LPJ"]
        ALPJ["💳 ApprovalLpj / ViewLpj<br/><small>status: DIAPPROVE_KEPALA_UNIT</small>"]
        CALC_DEF["⚙️ LpjBudgetHelper::calculateDefisitLPJ<br/><small>Realisasi > Budget Cair</small>"]
        SCHEMA["🧾 Modal SisaCashInSchema<br/><small>Section: Defisit Anggaran LPJ</small>"]
        APPROVE_KEU["✅ Approve Keuangan<br/><small>processDefisitOnApprove</small>"]
        REJECT_KEU["❌ Reject Keuangan / PLH<br/><small>rollbackDefisitOnReject</small>"]
    end

    subgraph DEFISIT_CORE["2. Core Model & Lifecycle Hook"]
        DEF_RECORD["💸 Defisit Record (tabel defisits)<br/><small>jumlah_defisit, jenis_pembayaran, no_lpj</small>"]
        HOOK_KWITANSI["🧾 Auto Generator No. Kwitansi<br/><small>KwitansiGenerator::generateForDefisit</small>"]
        HOOK_BKK["🧾 Auto BuktiPengeluaran<br/><small>jika CASH & nominal > Rp 500.000</small>"]
        CHILD_TRANSFER["🏦 TransferDefisit (tabel transfer_defisits)<br/><small>jika jenis_pembayaran = TRANSFER</small>"]
    end

    subgraph FILAMENT_UI["3. Manajemen Filament & Cetakan"]
        DEF_RES["📋 DefisitResource<br/><small>5 Tabs, Action Cetak & Link Bukti</small>"]
        BKK_RES["📋 BuktiPengeluaranResource<br/><small>DefisitsRelationManager (Cash ≤ 500rb)</small>"]
        PAGE_TF["📋 TransferDefisit Page<br/><small>Kelola Detail Rekening & Bukti TF</small>"]
        PDF_KWITANSI["🖨️ Cetak Kwitansi Defisit<br/><small>A4 3-Rangkap (Diterima Dari: Yayasan)</small>"]
        PDF_BKK["🖨️ Cetak Bukti Kas Keluar<br/><small>A5 Landscape (BUKTI PENGELUARAN KAS/BANK)</small>"]
    end

    ALPJ --> CALC_DEF
    CALC_DEF -->|"defisit > 0"| SCHEMA
    SCHEMA -->|"toggle on + Submit"| APPROVE_KEU
    APPROVE_KEU --> DEF_RECORD
    DEF_RECORD --> HOOK_KWITANSI
    DEF_RECORD --> HOOK_BKK
    DEF_RECORD -.->|"jenis = TRANSFER"| CHILD_TRANSFER

    ALPJ -.->|"Reject pasca Keuangan"| REJECT_KEU
    REJECT_KEU -.->|"Hapus Defisit LPJ auto"| DEF_RECORD

    DEF_RECORD --> DEF_RES
    HOOK_BKK --> BKK_RES
    CHILD_TRANSFER --> PAGE_TF

    DEF_RES --> PDF_KWITANSI
    BKK_RES --> PDF_BKK
    PAGE_TF --> PDF_KWITANSI
```

---

## 3. Detail Pembentukan Defisit dari Approval LPJ

### 3.1. Formula Kalkulasi Defisit
File: `app/Utils/Budget/LpjBudgetHelper.php`

$$\text{calculateDefisitLPJ}(\$owner) = \max\left(0.0, \text{Total Realisasi LPJ} - \text{Budget Cair} - \sum \text{Defisit Paid}\right)$$

Di mana:
- $\text{Budget Cair} = \text{calculateTotalAnggaran}(\$owner)$ (total pencairan bertipe transfer approved + uang cash yang diambil fisik).
- $\text{Total Realisasi LPJ} = \sum \text{RealisasiAnggaran::total}$.
- $\sum \text{Defisit Paid} = \sum \text{Defisit::jumlah\_defisit}$ (mencakup defisit hasil approval LPJ maupun reimburse mandiri sebelum LPJ untuk mencegah *double reimbursement*).

### 3.2. Form Input Mandiri (Standalone Entry Sebelum LPJ)
Pengguna/Keuangan dapat membuat record Defisit langsung melalui menu **Pengeluaran Budget $\rightarrow$ Defisit $\rightarrow$ New Defisit** tanpa harus menunggu LPJ diajukan atau disetujui:
- **Filtering Dropdown Event Berbasis Cicil LPJ (`EventTargetPickerHelper::modifyEventQuery(..., 'defisit')`):**
  - **Proposal Disetujui:** Hanya event yang proposal kegiatannya telah disetujui (`status_approved` approved oleh Finance atau Kepala Unit).
  - **Wajib Sudah Mencicil LPJ:** Hanya event yang **sudah mulai mencicil LPJ** (memiliki record `realisasiAnggaran` tercatat). Fitur cicil LPJ memungkinkan unit memasukkan bukti belanja pengeluaran secara bertahap sehingga Keuangan dapat mendeteksi kondisi saldo defisit lebih awal sebelum LPJ final diajukan.
  - **Single-Tanggal vs Multi-Tanggal:** Event Single-Tanggal dikelompokkan hanya ke record pertama (LIMIT 1) agar tidak muncul puluhan baris kembar untuk kegiatan rutin kontinu. Sementara event Multi-Tanggal menampilkan setiap periode frekuensinya secara mandiri.
- **Label Opsi & Summary Card:**
  - Label dropdown menampilkan informasi unit, judul kegiatan, periode, jadwal dinamis, serta status defisit dan total realisasi: `【Unit】 Nama Kegiatan  ▸  📅 Jadwal  ▸  Defisit LPJ: Rp ... (Realisasi: Rp ...)`.
  - Kartu ringkasan interaktif menampilkan badge *Cicil LPJ (X item)* jika LPJ belum diajukan namun telah memiliki item pengeluaran riil.
- **Opsi Sumber Defisit (`sumber_defisit`):**
  - `'reimburse'` $\rightarrow$ *Reimburse / Talangan Mandiri (Sebelum LPJ)*.
  - `'lpj'` $\rightarrow$ *Defisit Realisasi LPJ*.
- **Kaitan Pencairan Opsional:** Pengguna dapat menghubungkan ke pengajuan pencairan spesifik via `id_pengajuan_pencairan_anggaran`.
- **Proteksi Rollback:** Penolakan (*reject*) LPJ hanya menghapus record dengan `sumber_defisit = 'lpj'`, sehingga data reimburse mandiri (`'reimburse'`) tetap tersimpan aman.

### 3.3. Form Modal Approval LPJ (`SisaCashInSchema.php`)
Ketika Keuangan membuka modal *Approve LPJ* pada `ApprovalLpj.php` atau `ViewLpj.php`:
- Jika `calculateDefisitLPJ($record) > 0`, muncul section **"Defisit Anggaran LPJ"**:
  - Placeholder informasi nominal defisit yang belum diganti (contoh: `Rp 450.000`).
  - Toggle `input_defisit_ke_menu_defisit` (default `true`) $\rightarrow$ *"Masukkan defisit anggaran LPJ ke menu Defisit"*.
  - Select `jenis_pembayaran_defisit` (enum `JenisPengembalian`: `CASH` atau `TRANSFER`, default `CASH`), visible jika toggle aktif.

### 3.4. Eksekusi Pembentukan & Rollback
- **Saat Approve Keuangan:**
  Method `LpjBudgetHelper::processDefisitOnApprove($frekuensi, $data)` mengecek jika toggle aktif dan nominal defisit $> 0$, lalu mengeksekusi:
  ```php
  Defisit::create([
      'id_tanggal_frekuensi_pelaksanaan_project' => $frekuensi->id,
      'jumlah_defisit' => $defisit,
      'jenis_pembayaran' => $data['jenis_pembayaran_defisit'],
      'tanggal_pembayaran' => now(),
      'sumber_defisit' => LpjBudgetHelper::SUMBER_DEFISIT, // 'lpj'
  ]);
  ```
- **Saat Reject LPJ:**
  Jika LPJ ditolak oleh Keuangan atau PLH/ED, method `LpjBudgetHelper::rollbackDefisitOnReject($frekuensi)` menghapus record `Defisit` dengan kriteria `sumber_defisit = 'lpj'` dan `id_pengajuan_pencairan_anggaran IS NULL`. Record bertipe `'reimburse'` tidak terhapus.

---

## 4. Model & Lifecycle Hooks

### 4.1. Model `Defisit` (`app/Models/Defisit.php`)
- **Tabel:** `defisits`
- **Fillable:** `id_tanggal_frekuensi_pelaksanaan_project`, `id_pengajuan_pencairan_anggaran`, `jumlah_defisit`, `jenis_pembayaran`, `tanggal_pembayaran`, `id_bukti_pengeluaran`, `sumber_defisit`, `no_lpj`.
- **Relasi:**
  - `belongsTo TanggalFrekuensiPelaksanaanProject`
  - `belongsTo PengajuanPencairanAnggaran`
  - `belongsTo BuktiPengeluaran` (`id_bukti_pengeluaran`)
  - `hasOne TransferDefisit` (`id_defisit`)
- **Lifecycle Hook (`saving`):**
  1. **Auto No. Kwitansi:** Memanggil `KwitansiGenerator::generateForDefisit($model)` jika `no_lpj` masih kosong.
  2. **Auto Bukti Kas Keluar (> 500rb):** Jika `jenis_pembayaran == CASH` dan `jumlah_defisit > 500000` dan belum memiliki `id_bukti_pengeluaran`, sistem otomatis membuat record `BuktiPengeluaran` baru dan mengaitkannya.

### 4.2. Model `BuktiPengeluaran` (`app/Models/BuktiPengeluaran.php`)
- **Tabel:** `bukti_pengeluarans`
- **Fillable:** `no_bukti`, `tanggal`, `keterangan`.
- **Relasi:** `hasMany Defisit` (`id_bukti_pengeluaran`).
- **Lifecycle Hook (`creating`):**
  Auto-generate `no_bukti` sequential harian:
  $$\text{Format:} \quad \text{BKK}/Ymd/001 \quad (\text{contoh: } \text{BKK}/20260820/001)$$

### 4.3. Model `TransferDefisit` (`app/Models/TransferDefisit.php`)
- **Tabel:** `transfer_defisits`
- **Fillable:** `id_defisit`, `nama_bank`, `atas_nama`, `rekening_tujuan`, `tanggal_transfer`, `bukti_transfer`.
- **Lifecycle Hook (`updating` & `deleting`):**
  Auto-cleanup file attachment bukti transfer pada disk `public` ketika file diganti atau record dihapus.

---

## 5. Modul Filament & Tampilan UI

### 5.1. `DefisitResource` (`app/Filament/Resources/Defisits/DefisitResource.php`)
- Terletak pada Navigation Group **"Pengeluaran Budget"**, Navigation Sort **1**.
- Dilengkapi trait `HasRecordAccessControl` (`$accessControlRelation = 'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'`) untuk isolasi multi-organisasi / anti-IDOR.
- **5 Tabs di Halaman List (`ListDefisits.php`):**
  1. **Semua:** Seluruh record defisit.
  2. **Belum Diatur:** Defisit yang belum ditentukan jenis pembayarannya.
  3. **Cash:** Defisit tunai.
  4. **Tanpa Bukti Pengeluaran:** Defisit cash $\le$ Rp 500.000 yang belum digabungkan ke Bukti Pengeluaran.
  5. **Transfer:** Defisit yang dibayarkan via transfer bank.
- **Table Actions:**
  - `cetak_kwitansi`: Membuka tab cetak PDF kwitansi defisit (`route('cetak.defisit', $record)`).
  - `lihat_bukti_transfer` / `download_bukti_transfer`: Modal preview dan tombol download attachment bukti transfer.
  - `link_bukti_pengeluaran` (Bulk Action): Mengaitkan beberapa defisit cash kecil secara massal ke satu nomor `BuktiPengeluaran`.

### 5.2. `BuktiPengeluaranResource` (`app/Filament/Resources/BuktiPengeluarans/BuktiPengeluaranResource.php`)
- Navigation Group **"Pengeluaran Budget"**, Navigation Sort **2**.
- Memuat daftar Bukti Pengeluaran Kas/Bank (`BKK`).
- **Table Actions:**
  - `cetak_bukti`: Mencetak dokumen A5 landscape *BUKTI PENGELUARAN KAS/BANK*.
- **Relation Manager (`DefisitsRelationManager.php`):**
  - Menampilkan daftar defisit yang terhubung dalam satu bukti kas keluar.
  - Action `Associate` terfilter khusus untuk defisit cash $\le$ Rp 500.000 yang belum memiliki bukti pengeluaran.

### 5.3. Halaman `TransferDefisit` (`app/Filament/Pages/Penerimaan/TransferDefisit.php`)
- Navigation Group **"Pengeluaran Budget"**, Navigation Sort **3**.
- Halaman dedicated untuk monitoring seluruh transfer defisit.
- Memiliki filter Unit Organisasi dan Bulan Transaksi.
- Action `update_detail` untuk melengkapi nomor rekening, nama bank, tanggal transfer, dan upload file bukti transfer.


---

## 6. Format Cetakan PDF & Keamanan

### 6.1. Template Kwitansi Defisit (`defisit-receipt.blade.php`)
- **Ukuran:** Kertas A4 (dibagi 3 rangkap: Lembar 1 Asli, Lembar 2 Keuangan, Lembar 3 Arsip).
- **Format Judul & Nomor:** `KWITANSI DEFISIT` — `{seq:3}/DEF-{unitCode}/{schoolYear}/{monthRoman}/{year}`.
- **Diterima Dari:** `YAYASAN SANTO YAKOBUS` (Yayasan bertindak sebagai pihak yang membayarkan penggantian defisit).
- **Tanda Tangan (Penerima):** `PIC Event (Employee)` yang menerima penggantian dana.

### 6.2. Template Bukti Pengeluaran Kas/Bank (`bukti-pengeluaran.blade.php`)
- **Ukuran:** Kertas A5 Landscape.
- **Header Cetakan:** `BUKTI PENGELUARAN KAS/BANK`.
- **Nomor Dokumen:** `BKK/{Ymd}/{seq:3}`.
- **Rincian:** Tabel nomor kwitansi defisit, nama event/kegiatan, dan subtotal nominal yang dibayarkan.

### 6.3. Proteksi IDOR & Route Middleware
- Endpoint:
  - `GET /cetak-defisit/{record}` $\rightarrow$ `CetakDokumenController::cetakDefisit`
  - `GET /cetak-bukti-pengeluaran/{record}` $\rightarrow$ `CetakDokumenController::cetakBuktiPengeluaran`
- Terlindungi middleware `['web', 'auth']`.
- Controller memvalidasi otorisasi kepemilikan unit organisasi (`$user->organizationIds()`) bagi user non-admin (`SUPER_ADMIN`, `PLH`, `KEUANGAN`, `YAYASAN` diizinkan bypass).

---

## 7. Rangkuman Testing & Validasi

| Kategori Test | File Pengujian | Hasil |
|---|---|---|
| **Unit Test Logika Budget** | `tests/Unit/Budget/LpjDefisitBudgetHelperTest.php` | **8 Passed** (Kalkulasi, Skenario $\le 0$, Rollback Reject, Auto Bukti BKK > 500rb, Format Kwitansi) |
| **Feature Test Keamanan & ACL** | `tests/Feature/Security/DefisitAccessControlTest.php` | **3 Passed** (Auth redirect, Cross-Unit IDOR 403 Forbidden, Authorized Unit/Keuangan 200 OK) |
| **Full Regression Check** | `php artisan test` | **182 Passed (918 assertions, 0 errors)** |
