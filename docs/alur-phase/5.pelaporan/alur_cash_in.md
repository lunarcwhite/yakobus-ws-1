# Alur Penerimaan Cash In (Pengembalian Sisa Dana)

> Dokumentasi **produksi** alur *Cash In*: pencatatan penerimaan pengembalian dana ke bendahara/Keuangan atas sisa budget LPJ maupun sisa pencairan tunai yang tidak terpakai. Mencakup pembentukan otomatis saat approve LPJ oleh Keuangan, pembentukan manual dari menu Pengambilan Dana, auto-generate Bukti Penerimaan & nomor kwitansi, hingga pencatatan/kelola di modul Cash In serta page Transfer Cash In.
>
> Pasangan:
> - [`alur_defisit.md`](alur_defisit.md) = alur *Defisit* (kebalikan dari Cash In: pencatatan kas keluar & penggantian defisit saat realisasi LPJ melebihi budget cair).
> - [`alur_fase_pelaporan.md`](alur_fase_pelaporan.md) = alur fase Pelaporan & LPJ secara umum (tempat Cash In di-trigger saat approval Keuangan).
> - [`alur_fase_pelaksanaan.md`](../4.pelaksanaan/alur_fase_pelaksanaan.md) = fase sebelumnya (pencairan anggaran bermula di sini).
> - [`lpj-approval-flow-analysis.md`](lpj-approval-flow-analysis.md) = analisa alur persetujuan LPJ.

---

## 1. Konteks

*Cash In* adalah mekanisme **rekonsiliasi sisa dana (surplus)**: setiap event/kegiatan yang mendapatkan pencairan anggaran wajib mempertanggungjawabkannya melalui LPJ. Jika realisasi LPJ lebih kecil dari dana yang dicairkan (sisa budget / $\text{Realisasi} < \text{Budget Cair}$) atau ada dana tunai yang diapprove tetapi belum diambil fisik oleh PIC (sisa pencairan), maka sisa tersebut **dikembalikan** ke bendahara/Keuangan dalam bentuk Catat Cash In (kas masuk). Sebaliknya, jika realisasi lebih besar dari dana yang dicairkan ($\text{Realisasi} > \text{Budget Cair}$), alur berpindah ke modul [**Defisit**](alur_defisit.md) (kas keluar).


### Karakteristik Utama
- **Tiga sumber pembentukan:**
  1. **Otomatis saat Keuangan Approve LPJ** — via modal `SisaCashInSchema` & helper `LpjBudgetHelper::processSisaCashInOnApprove` (sumber: `'lpj'` & `'pencairan'`).
  2. **Manual dari menu Pengambilan Dana** — action **Cash In** per pengajuan pencairan (sumber: `'pencairan'`, menyertakan `id_pengajuan_pencairan_anggaran`).
  3. **Mandiri dari menu Cash In** — input bebas via `New Cash In` (`CreateCashIn`) tanpa menunggu LPJ di-submit/diapprove (sumber: `'manual'`, `'lpj'`, atau `'pencairan'`).
- **Auto-Hook model `CashIn`** (`saving`): membuat `BuktiPenerimaan` otomatis bila nominal > Rp 500.000 (berlaku baik untuk metode CASH maupun TRANSFER), dan meng-generate nomor kwitansi/No. LPJ.
- **Rollback otomatis** saat LPJ yang sudah diapprove Keuangan kemudian ditolak (oleh Keuangan/PLH), hanya menghapus Cash In otomatis LPJ (`sumber_pengembalian IN ('lpj', 'pencairan')` dan `id_pengajuan_pencairan_anggaran IS NULL`). Transaksi mandiri (`sumber_pengembalian = 'manual'`) dan transaksi dari Pengambilan Dana aman tersimpan.

---

## 2. Diagram Alur End-to-End

```mermaid
flowchart TD
    subgraph SRC_LPJ["1. Otomatis: Approve LPJ oleh Keuangan"]
        ALPJ["💳 ApprovalLpj / ViewLpj<br/><small>status: DIAPPROVE_KEPALA_UNIT</small>"]
        SISA_SCHEMA["🧾 Modal SisaCashInSchema<br/><small>Sisa Budget LPJ & Sisa Pencairan Belum Diambil</small>"]
        PROC_LPJ["⚙️ processSisaCashInOnApprove<br/><small>LpjBudgetHelper</small>"]
        ROLLBACK["↩️ rollbackSisaCashInOnReject<br/><small>hapus CashIn auto (id_pencairan IS NULL)</small>"]
    end

    subgraph SRC_DANA["2. Manual: Pengambilan Dana"]
        PENGAMBILAN["💵 PengambilanDana<br/><small>pencairan Cash DIAPPROVE_FINANCE</small>"]
        ACTION_CIN["🤑 Aksi Cash In<br/><small>modal jenis pengembalian</small>"]
        PROC_CIN["⚙️ processPencairanCashIn<br/><small>id_pengajuan_pencairan_anggaran diisi</small>"]
    end

    subgraph CORE["3. Pencatatan Cash In"]
        CASHIN["💰 CashIn (tabel cash_ins)<br/><small>sumber: lpj / pencairan</small>"]
        AUTO_BUKTI["🧾 Auto BuktiPenerimaan<br/><small>CASH / TRANSFER > Rp 500.000</small>"]
        AUTO_KWITANSI["🧾 Auto No. LPJ / Kwitansi<br/><small>KwitansiGenerator</small>"]
        TRANSFER_CHILD["🏦 Child TransferCashIn<br/><small>bila jenis = Transfer</small>"]
    end

    subgraph KELOLA["4. Kelola & Cetak"]
        RES_CASHIN["📋 CashInResource<br/><small>tabs, view/edit, bulk link bukti</small>"]
        PAGE_TRANSFER["📋 TransferCashIn page<br/><small>grouping transfer, update detail</small>"]
        CETAK["🖨️ Cetak Receipt<br/><small>route cetak.cash-in → PDF kwitansi</small>"]
    end

    ALPJ -->|"Approve (Keuangan)"| SISA_SCHEMA
    SISA_SCHEMA -->|"sisa > 0 + toggle on"| PROC_LPJ
    PROC_LPJ --> CASHIN
    CASHIN --> AUTO_BUKTI
    CASHIN --> AUTO_KWITANSI
    CASHIN -.->|"jenis = Transfer"| TRANSFER_CHILD
    ALPJ -.->|"Reject (Keuangan / PLH-ED)"| ROLLBACK
    ROLLBACK -.->|"hapus CashIn auto"| CASHIN

    SRC_DANA --> PENGAMBILAN
    PENGAMBILAN -->|"sisa > 0"| ACTION_CIN
    ACTION_CIN --> PROC_CIN
    PROC_CIN --> CASHIN

    CASHIN --> RES_CASHIN
    CASHIN --> PAGE_TRANSFER
    RES_CASHIN --> CETAK
    PAGE_TRANSFER --> CETAK
```

---

## 3. Detail Pembentukan Berdasarkan Sumber

### 3.1. Otomatis dari Approve LPJ oleh Keuangan

**Entry Point:** `app/Filament/Pages/Event/ApprovalLpj.php` (dan duplikat logika di `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php`).

Saat LPJ berstatus `DIAPPROVE_KEPALA_UNIT` dan **Keuangan** mengklik **Approve LPJ**, modal menampilkan opsi pemrosesan sisa uang melalui skema `app/Filament/Resources/ApprovalLpjs/Schemas/SisaCashInSchema.php`:

- Modal **hanya muncul** bila salah satu sisa > 0 (metode mengembalikan `[]` jika keduanya nol).
- **Section "Sisa Budget LPJ"**:
  - `sisa_budget = budget_cair − total realisasi LPJ − Σ CashIn returned (sumber='lpj')`.
  - Toggle `input_sisa_lpj_ke_cash_in` (default `true`) → "Masukkan sisa budget LPJ ke Cash In".
  - Select `jenis_pengembalian_sisa_lpj` (`JenisPengembalian`, default `CASH`), visible ketika toggle aktif.
- **Section "Sisa Pencairan Belum Diambil"**:
  - `sisa_pencairan = Σ (total_pencairan_Cash DIAPPROVE_FINANCE − Σ diambil) − Σ CashIn returned (sumber='pencairan')`.
  - Toggle `input_sisa_pencairan_ke_cash_in` (default `true`).
  - Select `jenis_pengembalian_sisa_pencairan` (default `CASH`).

Setelah submit approve (di `ApprovalLpj.php:380` / `ViewLpj.php:331`), helper **`LpjBudgetHelper::processSisaCashInOnApprove($frekuensi, $data)`** membuat record `CashIn`:

| `sumber_pengembalian` | `jumlah_yang_dikembalikan` | Keterangan |
|---|---|---|
| `'lpj'` | sisa budget LPJ | jika toggle `input_sisa_lpj_ke_cash_in` on & sisa > 0 |
| `'pencairan'` | sisa pencairan belum diambil | jika toggle `input_sisa_pencairan_ke_cash_in` on & sisa > 0 |

Kedua record diisi `id_tanggal_frekuensi_pelaksanaan_project = $frekuensi->id` dan `jenis_pengembalian` dari modal (CASH=1 / TRANSFER=2).

**Rollback saat Reject:** jika LPJ yang sudah diapprove Keuangan kemudian **direject** oleh PLH/ED (`DIREJECT_EXECUTIVE_DIRECTOR`) atau Keuangan sendiri (`DIREJECT_FINANCE`), sistem memanggil **`LpjBudgetHelper::rollbackSisaCashInOnReject($frekuensi)`** yang **menghapus** CashIn otomatis dengan kriteria:
- `sumber_pengembalian IN ('lpj','pencairan')` DAN `id_pengajuan_pencairan_anggaran IS NULL`.

Cash In yang dibuat manual dari `PengambilanDana` (punya `id_pengajuan_pencairan_anggaran`) **tidak terpengaruh**.

> **Catatan implementasi (terverifikasi):** `processSisaCashInOnApprove` **tidak** membuat child `TransferCashIn` — meskipun `jenis_pengembalian=TRANSFER`, hanya `CashIn::create` yang dieksekusi. Akibatnya CashIn transfer hasil approve otomatis tidak memiliki detail bank/rekening/bukti sampai dilengkapi secara manual via `CashInResource` (Edit) atau action `update_detail` pada page `TransferCashIn`. Berbeda dari `processPencairanCashIn` yang membuat child dalam transaksi. *(Lihat Caveat 6.)*

### 3.2. Manual dari Menu Pengambilan Dana

**Entry Point:** `app/Filament/Pages/Anggaran/PengambilanDana.php` (group navigasi "Approval Pengajuan").

Halaman menampilkan pengajuan pencairan anggaran ber-`jenis_pencairan_anggaran = 'Cash'` dengan `status_approval = DIAPPROVE_FINANCE`. Kolom penting:

- **Diambil** → `Σ jumlah_anggaran_yang_diambil` (tabel `pengajuan_anggaran_diambil`).
- **Dikembalikan** → `Σ jumlah_yang_dikembalikan` dari `cash_ins` dengan `sumber_pengembalian='pencairan'` dan `id_pengajuan_pencairan_anggaran` sesuai.
- **Sisa** → `total_pencairan − diambil − dikembalikan`.

Aksi **Cash In** (`Action::make('cashIn')`) tersedia per baris **jika sisa > 0**. Modal berisi:
- `sisa_info` (Placeholder nominal maksimum yang bisa dikembalikan),
- `jenis_pengembalian` (Select `JenisPengembalian`, default `CASH`),
- `tanggal_pengembalian` (default `now()`),
- bila `jenis=TRANSFER`: `nama_bank` (BCA/CIMB/Mandiri/Permata), `atas_nama`, `rekening_tujuan`, `tanggal_transfer`, `bukti_transfer` (FileUpload, directory `bukti-transfer-cash-in`).

Eksekusi dalam `DB::transaction`:
1. `LpjBudgetHelper::processPencairanCashIn($record, $data)` → menghitung `sisa = total_pencairan − Σ diambil − Σ returned` untuk satu pencairan; bila sisa ≤ 0 mengembalikan `null`; jika ada, `CashIn::create` dengan `id_pengajuan_pencairan_anggaran` terisi dan `sumber_pengembalian='pencairan'`.
2. Jika `jenis_pengembalian` = Transfer, buat child `TransferCashIn` (`id_cash_in`, bank, atas nama, rekening, tanggal, bukti).
3. Notifikasi: "Berhasil!" bila CashIn terbentuk; "Tidak ada sisa" (warning) bila `$cashIn` null.

### 3.3. Mandiri dari Menu Cash In (Standalone Entry Sebelum LPJ)

Pengguna/Keuangan dapat membuat record Cash In langsung melalui menu **Penerimaan Budget $\rightarrow$ Cash In $\rightarrow$ New Cash In** tanpa harus menunggu LPJ diajukan atau diapprove:
- **Filtering Dropdown Event Berbasis Cicil LPJ & Pencairan (`EventTargetPickerHelper::modifyEventQuery(..., 'cash_in')`):**
  - **Proposal Disetujui:** Hanya event yang proposal kegiatannya telah disetujui (`status_approved` approved oleh Finance atau Kepala Unit).
  - **Syarat Kelayakan:** Event harus **sudah mencicil LPJ** (memiliki record `realisasiAnggaran`) ATAU **sudah memiliki pencairan dana yang disetujui** (`pengajuanPencairanAnggaran` dengan status `DIAPPROVE_FINANCE` atau `DIAPPROVE_KEPALA_UNIT`). Hal ini memastikan pengembalian kas hanya dapat dilakukan pada event yang memang memegang dana pencairan atau sedang dalam proses pelaporan belanja.
  - **Single-Tanggal vs Multi-Tanggal:** Event Single-Tanggal dikelompokkan ke baris pertama (LIMIT 1) untuk menghindari duplikasi puluhan sesi harian/mingguan, sedangkan Multi-Tanggal menampilkan seluruh periode bulanan/kuartal secara lengkap.
- **Label Opsi & Summary Card:**
  - Label opsi menyertakan indikator sisa budget LPJ dan sisa pencairan jika ada: `【Unit】 Nama Kegiatan  ▸  📅 Jadwal  ▸  Sisa LPJ: Rp ... | Sisa Cair: Rp ...`.
  - Kartu ringkasan interaktif menampilkan KPI finansial lengkap (Budget Cair, Realisasi, Sisa Budget, Sisa Belum Diambil, Cash In Tercatat) dan badge status waktu serta badge *Cicil LPJ (X item)* jika LPJ belum selesai diajukan.
- **Opsi Sumber Pengembalian (`sumber_pengembalian`):**
  - `'manual'` $\rightarrow$ *Pengembalian Mandiri / Bebas (Sebelum LPJ)*.
  - `'lpj'` $\rightarrow$ *Sisa Budget LPJ*.
  - `'pencairan'` $\rightarrow$ *Sisa Pencairan Belum Diambil*.
- **Kaitan Pencairan Opsional:** Tersedia Select `id_pengajuan_pencairan_anggaran` yang difilter secara dinamis berdasarkan event yang dipilih jika pengembalian terkait pengajuan pencairan tertentu.
- **Proteksi Rollback:** Penolakan (*reject*) LPJ hanya menghapus record otomatis (`sumber_pengembalian IN ('lpj', 'pencairan')` dan `id_pengajuan_pencairan_anggaran IS NULL`). Record pengembalian mandiri (`'manual'`) tidak akan terhapus.

---

## 4. Model & Auto-Hook (`CashIn`)

**File:** `app/Models/CashIn.php` · Tabel `cash_ins`.

Kolom `$fillable`: `id_tanggal_frekuensi_pelaksanaan_project`, `id_pengajuan_pencairan_anggaran`, `jumlah_yang_dikembalikan`, `jenis_pengembalian`, `tanggal_pengembalian`, `id_bukti_penerimaan`, `sumber_pengembalian`, `no_lpj`.

**Relasi:**
- `belongsTo TanggalFrekuensiPelaksanaanProject` (`id_tanggal_frekuensi_pelaksanaan_project`) → event/kegiatan.
- `belongsTo PengajuanPencairanAnggaran` (`id_pengajuan_pencairan_anggaran`) → pengajuan pencairan asal (isi untuk CashIn manual dari Pengambilan Dana).
- `belongsTo BuktiPenerimaan` (`id_bukti_penerimaan`).
- `hasOne TransferCashIn` (`id_cash_in`).

**Cast:** `jenis_pengembalian` → `JenisPengembalian` enum.

**Enum `JenisPengembalian`** (`app/Enums/JenisPengembalian.php`):

| Case | Nilai | Label | Warna |
|---|---|---|---|
| `CASH` | 1 | Cash | `success` |
| `TRANSFER` | 2 | Transfer | `info` |

**Hook `booted::saving`:**
1. **Auto BuktiPenerimaan:** jika `jenis_pengembalian` terisi (baik `CASH` maupun `TRANSFER`) DAN `jumlah_yang_dikembalikan > 500000` DAN `id_bukti_penerimaan` kosong → auto-create `BuktiPenerimaan`:
   - `tanggal = tanggal_pengembalian ?: now()`.
   - `keterangan = 'Otomatis dibuat untuk CashIn event dengan pengembalian > Rp 500.000'`.
   - Set `id_bukti_penerimaan` dengan id bukti baru.
   - **Tampilan Cetak Bukti Penerimaan (`cetak.bukti-penerimaan`):** label *"DITERIMA DARI"* secara otomatis menampilkan **`TUNAI`** jika transaksi tunai, **`TRANSFER`** jika transaksi transfer, atau **`TUNAI/TRANSFER`** jika dalam satu bukti penerimaan terdapat penggabungan transaksi kas dan transfer.
2. **Auto No. LPJ / Kwitansi:** jika `no_lpj` kosong → `\App\Utils\Kwitansi\KwitansiGenerator::generateForCashIn($model)` dengan format `{seq:3}/{LPJ-{UnitCode}}/{tahun_ajaran}/{bulan_romawi}/{tahun}` (urutan berikutnya dihitung dari CashIn yang sudah ada untuk unit & tahun ajaran).

---

## 5. Operasional `CashInResource`

**File:** `app/Filament/Resources/CashIns/CashInResource.php` + komponen (`Schemas/CashInForm`, `Schemas/CashInInfolist`, `Tables/CashInsTable`, `Pages/ListCashIns`, `Pages/CreateCashIn`, `Pages/EditCashIn`, `Pages/ViewCashIn`).

- **Navigasi:** group "Penerimaan Budget", icon `CurrencyDollar`, `pluralModelLabel` & `pluralLabel` = "Cash In".
- **Access Control:** seluruh query dibungkus `QueryUtils::applyAccessControl(..., 'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja')` — data dibatasi per unit organisasi user (dengan eager-load relasi terkait: program kerja/unit, `buktiPenerimaan`, `transferCashIn`).

### 5.1. Tab List (`ListCashIns`)

| Tab | Label | Query (`jenis_pengembalian`) |
|---|---|---|
| All | Semua | (semua) |
| Pending | Belum Diatur | `jenis_pengembalian IS NULL` |
| Cash | Cash | `CASH` |
| NoReceipt | Tanpa Bukti | `jenis_pengembalian IS NOT NULL` DAN `id_bukti_penerimaan IS NULL` (Cash maupun Transfer) |
| Transfer | Transfer | `TRANSFER` |

**Header Action:** `CreateAction` (input manual CashIn baru).

### 5.2. Kolom Tabel (`CashInsTable`)

| Kolom | Label | Perilaku Khusus |
|---|---|---|
| `programKerja.organization.nama_organization` | Unit | searchable; sortable |
| `nama_kegiatan` (via frekuensi) | Event | description = nama program kerja; searchable |
| `tanggal_pengembalian` | Tanggal Pengembalian | `TextInputColumn` type `date`; inline update; sortable |
| `jumlah_yang_dikembalikan` | Jumlah Yang Dikembalikan | money IDR, rata kanan, sortable |
| `jenis_pengembalian` | Jenis Pengembalian | `SelectColumn` (opsi `JenisPengembalian::class`); sortable |
| `buktiPenerimaan.no_bukti` | No. Bukti | placeholder `-`; searchable |
| `created_at` / `updated_at` | Dibuat / Diperbarui | dateTime `d M Y H:i`; toggleable (default hidden) |

### 5.3. Record Actions

| Aksi | Status | Fungsi |
|---|---|---|
| **View** / **Edit** | selalu | buka infolist / form |
| **Lihat Bukti Transfer** (`lihat_bukti`) | hanya bila `transferCashIn.bukti_transfer` | modal preview (image) + tombol **Download**; tanpa tombol submit |
| **Cetak Receipt** (`cetak`) | selalu | buka `route('cetak.cash-in', $record)` di tab baru → PDF kwitansi |

### 5.4. Bulk Action

- **Hubungkan ke Bukti Penerimaan** (`link_bukti_penerimaan`): pilih satu `id_bukti_penerimaan` (Select relasi `no_bukti`, searchable, bisa buat baru via create-option form) → update massal baris terpilih + notifikasi sukses.

---

## 6. Operasional Page `TransferCashIn`

**File:** `app/Filament/Pages/Penerimaan/TransferCashIn.php`

- Group "Penerimaan Budget", icon `PaperAirplane`, label "Transfer Cash In", sort 5.
- **Badge:** jumlah `CashIn` dengan `jenis_pengembalian = TRANSFER` yang memiliki `transferCashIn` (warna `success`, tooltip "Total cash in transfer").
- Query: access control + eager-load, **hanya** `jenis_pengembalian = TRANSFER`.
- **Grouping:** `tanggal_pengembalian` (default, collapseable) dan `transferCashIn.rekening_tujuan`.
- **Kolom:** Unit, Event (description = `nama_sub_kegiatan`), `tanggal_pengembalian` (TextInputColumn date), `jumlah_yang_dikembalikan` (money), `transferCashIn.nama_bank` + (description `rekening_tujuan - atas_nama`), `transferCashIn.tanggal_transfer` (date), `buktiPenerimaan.no_bukti` (No. Bukti Penerimaan).
- **Filter:** `organization` (unit) & `bulan` (`whereMonth('tanggal_pengembalian')`).
- **Record Actions:** **Lihat Bukti Transfer** (modal preview + download), **Cetak Receipt**, **Update Detail** (`update_detail`) — melengkapi detail transfer bila belum terisi.

---

## 7. Formulir & Infolist

### 7.1. `CashInForm` (`app/Filament/Resources/CashIns/Schemas/CashInForm.php`)

- **Section "Informasi Cash In / Pengembalian":**
  - `id_tanggal_frekuensi_pelaksanaan_project` — Select relasi `tanggalFrekuensiPelaksanaanProject` (label `nama_sub_kegiatan`), terbuka untuk seluruh event (tanpa restriksi approval LPJ); label opsi menampilkan `"{nama_kegiatan} - {nama_sub_kegiatan} (Sisa LPJ: Rp … | Sisa Pencairan Belum Diambil: Rp …)"` via `LpjBudgetHelper`.
  - `id_pengajuan_pencairan_anggaran` — Select relasi pencairan dana tunai/transfer (opsional), dinamis difilter per event yang dipilih.
  - `tanggal_pengembalian` — DatePicker (default `now()`, format `d M Y`), required.
  - `jumlah_yang_dikembalikan` — TextInput numeric, prefix `Rp`, mask `$money($input)`, strip `,`, `live(onBlur)`.
  - `jenis_pengembalian` — Select `JenisPengembalian`, required, `live`.
  - `sumber_pengembalian` — Select: `'manual' => 'Pengembalian Mandiri / Bebas (Sebelum LPJ)'`, `'lpj' => 'Sisa LPJ'`, `'pencairan' => 'Sisa Pencairan Belum Diambil'`, default `'manual'`.
- **Section "Detail Transfer"** (visible bila `jenis = TRANSFER`, `relationship('transferCashIn')`): `nama_bank` (BCA/CIMB/Mandiri/Permata), `atas_nama`, `rekening_tujuan`, `tanggal_transfer`, `bukti_transfer` (FileUpload disk `public`, directory `bukti-transfer`).
- **Section "Bukti Penerimaan"** (unifikasi logika/skema untuk metode `CASH` maupun `TRANSFER`, visible bila `jenis_pengembalian` terisi):
  - `buat_bukti_penerimaan_otomatis` (Toggle, default true, hanya visible bila `jumlah > 500000`).
  - `id_bukti_penerimaan` — Select relasi `no_bukti`, searchable/preload, helper "pilih bukti yang sudah ada untuk menggabungkan, atau buat baru"; **visible** bila `jumlah ≤ 500000` ATAU toggle otomatis off; **required** bila `jumlah ≤ 500000`.

### 7.2. `CashInInfolist` (`app/Filament/Resources/CashIns/Schemas/CashInInfolist.php`)

- "Detail Cash In / Pengembalian": `nama_sub_kegiatan`, `tanggal_pengembalian` (date), `jumlah_yang_dikembalikan` (money), `jenis_pengembalian` (badge).
- "Detail Transfer" (visible bila `TRANSFER`): `transferCashIn.nama_bank`, `.atas_nama`, `.rekening_tujuan`, `.tanggal_transfer`, `.bukti_transfer` (`ImageEntry` disk public).
- "Informasi Sistem": `created_at`, `updated_at`.

---

## 8. Role / Akses

| Resource / Page | Role | Hak Akses |
|---|---|---|
| `CashInResource` | `KEUANGAN`, `SUPER_ADMIN` | Kelola pencatatan penerimaan pengembalian dana (CRUD, bulk link bukti, cetak) |
| `TransferCashIn` (page) | sesuai access control unit (pola `QueryUtils`) | Memantau & melengkapi cash-in transfer |

> Pendukung: `SisaCashInSchema` dan approve/reject LPJ dibuka untuk role `KEPALA_UNIT`, `KEUANGAN`, `PLH (ED)` sesuai matriks `alur_fase_pelaporan.md`.

---

## 9. Caveats (Hal-hal Penting)

1. **CashIn dibuat pada stage Keuangan** (bukan PLH). Ini berbeda dari rencana awal di `lpj-approval-flow-analysis.md` yang memperkirakan pembuatan CashIn dipindah ke PLH/ED.
2. **Rollback Safety:** `rollbackSisaCashInOnReject` hanya menghapus CashIn otomatis dari approval LPJ (`sumber_pengembalian IN ('lpj', 'pencairan')` DAN `id_pengajuan_pencairan_anggaran IS NULL`). CashIn mandiri (`sumber_pengembalian = 'manual'`) dan CashIn dari `PengambilanDana` (yang mengisi `id_pengajuan_pencairan_anggaran`) aman dan tidak terpengaruh saat LPJ direject.
3. **Auto Bukti > Rp 500.000 (CASH & TRANSFER):** nominal pengembalian di atas Rp 500.000 otomatis dibuatkan `BuktiPenerimaan` (berlaku baik untuk `CASH` maupun `TRANSFER`). Pada cetakan Bukti Penerimaan (`cetak.bukti-penerimaan`), baris *Diterima Dari* tercetak `TUNAI` untuk cash atau `TRANSFER` untuk transfer. Untuk nominal ≤ Rp 500.000, bukti penerimaan dapat dipilih/dibuat manual via form atau dihubungkan via menu Bukti Penerimaan / Bulk Action.
4. **Duplikasi Entry Point approve/reject** LPJ (`ApprovalLpj.php` & `ViewLpj.php`) — keduanya menggunakan shared helper `LpjBudgetHelper` dan `SisaCashInSchema` (DRY) agar perilaku konsisten.
5. **Cetak Receipt** memakai route `cetak.cash-in` (`CetakDokumenController`) → menghasilkan PDF kwitansi.
6. **CashIn Transfer dari Approve LPJ tanpa child `TransferCashIn`:** `processSisaCashInOnApprove` hanya membuat `CashIn` (walau `jenis_pengembalian = TRANSFER`); detail bank/rekening/bukti harus dilengkapi manual melalui `CashInResource` Edit atau action `update_detail` di page `TransferCashIn`. Sebaliknya, `processPencairanCashIn` (Pengambilan Dana) membuat child dalam transaksi.

---

## 10. File Terkait

**Filament Pages & Resources**
- `app/Filament/Resources/CashIns/CashInResource.php`
- `app/Filament/Resources/CashIns/Pages/ListCashIns.php`, `CreateCashIn.php`, `EditCashIn.php`, `ViewCashIn.php`
- `app/Filament/Pages/Penerimaan/TransferCashIn.php`
- `app/Filament/Pages/Anggaran/PengambilanDana.php`
- `app/Filament/Pages/Event/ApprovalLpj.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php`

**Schemas & Form**
- `app/Filament/Resources/CashIns/Schemas/CashInForm.php`
- `app/Filament/Resources/CashIns/Schemas/CashInInfolist.php`
- `app/Filament/Resources/CashIns/Tables/CashInsTable.php`
- `app/Filament/Resources/ApprovalLpjs/Schemas/SisaCashInSchema.php`

**Helpers & Models**
- `app/Utils/Budget/LpjBudgetHelper.php`
- `app/Utils/Kwitansi/KwitansiGenerator.php`
- `app/Http/Controllers/Cetak/CetakDokumenController.php`
- `app/Models/CashIn.php`
- `app/Enums/JenisPengembalian.php`
