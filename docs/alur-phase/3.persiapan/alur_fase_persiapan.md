# Alur Fase Persiapan (Preparation Phase Flow)

> Dokumentasi **produksi** fase Persiapan: ketiadaan *state machine* eksplisit untuk kelengkapan task (menggunakan kalkulasi progres dinamis), *state machine* `StatusApprovalPencairanAnggaran` untuk pencairan dana, manajemen Cash In, serta sinkronisasi pencairan.
>
> Pasangan:
> - [`alur_fase_perencanaan.md`](../2.perencanaan/alur_fase_perencanaan.md) = fase sebelumnya. Gate masuk Persiapan: Event/frekuensi memiliki `status_perencanaan = APPROVED`.
> - [`alur_pengajuan_anggaran_tambahan.md`](alur_pengajuan_anggaran_tambahan.md) = alur pengajuan anggaran tambahan non-proposal (approval Kepala Unit & ED, auto-sync LPJ).
> - [`event_transition.md`](../event_transition.md) = **konsumsi** skor fase (`getPersiapanScore`: progres linimasa fase 'Preparation').

## 1. Konteks

Berbeda dengan fase Desain dan Perencanaan, fase Persiapan **tidak memiliki tombol "Submit Fase"** maupun enum status spesifik untuk kelengkapan task. Kelengkapan persiapan dihitung secara dinamis dari penyelesaian tugas-tugas di `LinimasaProgramKerja` (fase `Preparation`).

Fokus utama fase ini terbagi tiga:
1. **Penyelesaian Task Persiapan**: PIC menyelesaikan check-list `LinimasaEventFrekuensi`.
2. **Pencairan Anggaran (Budget)**: PIC mengajukan pencairan (Cash/Transfer), Finance melakukan *approve* dan rekonsiliasi.
3. **Pengajuan Anggaran Tambahan**: Penambahan anggaran di luar pagu proposal awal via approval Kepala Unit dan Executive Director.

Sebelas file titik mulai:

| File | Peran dalam alur |
|---|---|
| `app/Utils/Event/EventProgressCalculator.php` | Kalkulasi dinamis skor Persiapan (`getPersiapanScore`) |
| `app/Filament/Pages/Event/TabelPersiapanEvent.php` | Entry point PIC (Tabel Event yang siap persiapan) |
| `app/Filament/Pages/Event/ListFrekuensiPersiapan.php` | List jadwal/frekuensi dari suatu event |
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPersiapan.php` | Hub penyelesaian kelengkapan persiapan (Read-only + 7 Relation Managers) |
| `app/Filament/Pages/Anggaran/PengajuanAnggaran.php` | Hub pengajuan pencairan (summary budget event) |
| `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewPencairan.php` | Form submit pengajuan pencairan anggaran oleh PIC |
| `app/Filament/Resources/PengajuanPencairanAnggarans/PengajuanPencairanAnggaranResource.php` | Antrian approval Finance atas pengajuan pencairan |
| `app/Filament/Resources/GroupCeks/GroupCekResource.php` | Pengelompokan pencairan Cash ke dalam Cek fisik |
| `app/Filament/Pages/Anggaran/PengambilanDana.php` | Pencatatan pengambilan uang Cash oleh PIC & *Cash In* sisa dana |
| `app/Filament/Pages/Anggaran/TransferPengajuan.php` | Pencatatan *Update Bank Sumber* & upload bukti bayar untuk Transfer |
| `app/Filament/Resources/ApprovalAnggaranTambahans/ApprovalAnggaranTambahanResource.php` | Antrian approval Kepala Unit & Executive Director untuk anggaran tambahan |

## 2. Diagram state machine `StatusApprovalPencairanAnggaran`

```mermaid
stateDiagram-v2
    [*] --> PENDING: Draft / Belum diajukan
    PENDING --> DIAJUKAN_KE_FINANCE: PIC submit pengajuan
    DIREJECT_FINANCE --> DIAJUKAN_KE_FINANCE: PIC resubmit
    DIAJUKAN_KE_FINANCE --> DIAPPROVE_FINANCE: Finance approve
    DIAJUKAN_KE_FINANCE --> DIREJECT_FINANCE: Finance reject
    DIAPPROVE_FINANCE --> [*]: Selesai (Dana bisa dicairkan/ditransfer)
```

Catatan: Transisi ini khusus untuk pengajuan **Pencairan Anggaran** (bukan *approval* event-nya). Fase Persiapan secara keseluruhan bergantung pada penyelesaian task, bukan sekadar *approval* budget ini.

## 3. Enum `StatusApprovalPencairanAnggaran`

`app/Enums/StatusApprovalPencairanAnggaran.php` — `enum StatusApprovalPencairanAnggaran: int implements HasColor, HasLabel`.

| Konstanta | Nilai | Label | Warna |
|---|---|---|---|
| `PENDING` | 0 | Draft | gray |
| `DIAJUKAN_KE_FINANCE` | 1 | Submitted to Finance | info |
| `DIAPPROVE_FINANCE` | 2 | Approved by Finance | success |
| `DIREJECT_FINANCE` | 3 | Rejected by Finance | danger |

Helper:
- `canEdit()` → `[PENDING, DIREJECT_FINANCE]` (Status di mana PIC masih bisa mengedit *draft* pencairan).
- `getBatasWaktuSubmit($jenisOrRecord, $nominal = null)` → `Transfer=1` hari kerja; `Cash/Ambil Tunai`: `> Rp 1.000.000` = `7` hari kerja, `≤ Rp 1.000.000` = `3` hari kerja. Digunakan untuk peringatan dan validasi batas waktu submit sebelum tanggal dibutuhkan.

## 4. Mekanisme Penyelesaian Fase Persiapan (Progress Score)

Kalkulasi fase Persiapan **tidak berbasis status kolom tunggal**, melainkan *computed score* (Maksimal: 20) di `app/Utils/Event/EventProgressCalculator.php:61` (`getPersiapanScore`).

1. **Jalur Lama (Fallback/Migration)**: Bila kolom `status_persiapan !== null` (pada tabel `tanggal_frekuensi_pelaksanaan_projects`), otomatis mendapat skor penuh 20.
2. **Jalur Baru (Linimasa)**:
   - Mengambil semua task `LinimasaEventFrekuensi` (relasi dari frekuensi) yang memiliki `input_phase = 'Preparation'`.
   - Menghitung persentase: `(completedTasks / totalTasks) * 20`.
   - Event dinilai siap beralih ke 'Pelaksanaan' apabila skor Persiapan telah mencapai 20 (100% task selesai) & tanggal saat ini belum melewati tanggal selesai event.

Tidak ada *action* eksplisit `approve_persiapan`. Begitu PIC menandai semua *checklist* linimasa (Panitia, Materi, SDM, dll) selesai, sistem secara dinamis menganggap Persiapan telah tuntas.

## 5. Katalog transisi `StatusApprovalPencairanAnggaran`

| Dari → Ke | Role picu | Lokasi trigger (file/resource) | Side effect |
|---|---|---|---|
| (baru) → `PENDING` | PIC | Relation Manager di `ViewPencairan` (Create) | `clearBudgetCache` & sync realisasi |
| `PENDING` / `DIREJECT_FINANCE` → `DIAJUKAN_KE_FINANCE` | PIC | Relation Manager di `ViewPencairan` (Submit action) | `submitted_at=now()` |
| `DIAJUKAN_KE_FINANCE` → `DIAPPROVE_FINANCE` | KEUANGAN | `PengajuanPencairanAnggaranResource` (Approve action) | `approved_at=now()` |
| `DIAJUKAN_KE_FINANCE` → `DIREJECT_FINANCE` | KEUANGAN | `PengajuanPencairanAnggaranResource` (Reject action) | `rejected_at=now()` |

## 6. Model & Sinkronisasi Pencairan Anggaran

Model: `App\Models\PengajuanPencairanAnggaran` (`pengajuan_pencairan_anggarans`).

**Aturan Boot (Sinkronisasi & Cache):**
Terdapat *observer/booted callback* (`:92-103`) saat pencairan disimpan (`saved`) atau dihapus (`deleted`):
1. `clearBudgetCache()`: Otomatis menghapus cache paginasi & perhitungan Program Kerja (via `CacheStd::clearProgramKerjaCache`) agar sisa *budget* *real-time* di UI.
2. `LpjBudgetHelper::syncTransferToRealisasi($model)`: Menyelaraskan status transfer ke *Realisasi Anggaran*.

## 7. Eksekusi Pencairan: Cash vs Transfer

Setelah `DIAPPROVE_FINANCE`, eksekusi fisik uang dibedakan berdasar kolom `jenis_pencairan_anggaran`:

### Metode "Cash"
1. **Grouping Cek**: KEUANGAN dapat membuat grup pencairan via `GroupCekResource` (`Cek Cash`).
2. **Pengambilan Dana (`PengambilanDana.php`)**:
   - Menghitung "Sisa" = `total_pencairan` - (∑ `diambil` + ∑ `dikembalikan` via Cash In).
   - **Action `pengambilanDana`**: PIC lapor mengambil uang tunai secara fisik.
   - **Action `cashIn`**: PIC mengembalikan sisa uang tunai yang tidak terpakai (`sumber_pengembalian = 'pencairan'`). Membuat entri `CashIn` (bisa secara tunai atau ditransfer balik ke kasir/Yayasan).

### Metode "Transfer Langsung" / "Transfer PIC"
1. **Transfer Pengajuan (`TransferPengajuan.php`)**:
   - KEUANGAN melihat daftar rekening penerima (relasi `IfJenisPengajuanPencairanAnggaranIsTransfer`).
   - **Action `pembayaran`**: KEUANGAN memproses transfer dan mengupdate data `bank_sumber` dan `tanggal_pembayaran`.
   - **Action `lihat_invoice`**: Melihat bukti struk/tagihan (untuk *Transfer Langsung* ke vendor).
   - **Action `cetak`**: Cetak form bukti transfer.

## 8. Matriks role / level

| Resource / Page | Siapa yang melihat | Siapa pemicu transisi / aksi |
|---|---|---|
| `TabelPersiapanEvent`, `ListFrekuensiPersiapan`, `ViewPersiapan` | PIC Event (tergated `id_employee`) | PIC: Mengisi & menyelesaikan task Linimasa Persiapan |
| `PengajuanAnggaran`, `ViewPencairan` | PIC Event & MANAJEMEN | PIC: *Create*, edit *draft*, dan submit pencairan (`DIAJUKAN_KE_FINANCE`) |
| `PengajuanPencairanAnggaranResource` | KEUANGAN, SUPER_ADMIN, PLH | KEUANGAN: *Approve* / *Reject* pencairan PIC |
| `GroupCekResource` | KEUANGAN, SUPER_ADMIN, PLH | KEUANGAN: Mengelompokkan pencairan Cash |
| `PengambilanDana` | KEUANGAN, SUPER_ADMIN, PLH | KEUANGAN: *Update* pengambilan fisik tunai & *Cash In* sisa |
| `TransferPengajuan` | KEUANGAN, SUPER_ADMIN, PLH | KEUANGAN: *Update* Bank Sumber & tanggal transfer |

## 9. Caveats (Hal-hal yang perlu diperhatikan)

- **Tidak ada Transisi Status Persiapan Eksplisit**: Status Persiapan dinilai selesai jika *Progress Score* linimasa `Preparation` mencapai 100%. Jangan mencari tombol "Approve Persiapan" atau tabel "Approval Persiapan".
- **Penguncian Pengajuan Pencairan pasca Submit LPJ (`PencairanLpjLockService`)**: Jika LPJ untuk suatu frekuensi pelaksanaan telah disubmit (dan tidak sedang direject), form pengajuan pencairan reguler maupun anggaran tambahan memblokir pemilihan/submit untuk frekuensi tersebut. Pengajuan yang masih menunggu persetujuan (`DIAJUKAN_KE_FINANCE`, `DIAJUKAN_KE_KEPALA_UNIT`, `DIAJUKAN_KE_EXECUTIVE_DIRECTOR`) ditolak otomatis beserta catatan penolakan dan notifikasi ke Pusat Notifikasi, serta `syncTransferToRealisasi` tidak memodifikasi realisasi LPJ yang sudah disubmit.
- **Cache Invalidation Budget**: Pembaruan nominal pada pengajuan pencairan akan mentrigger `clearBudgetCache()` yang menghapus `ProgramKerjaCache` di Redis/File. Jika UI tidak terupdate, cek *queue* atau *cache driver*.
- **Cash In Sisa Pencairan vs LPJ**: Pengembalian uang (*Cash In*) pada fase ini terhubung langsung ke `pengajuan_pencairan_anggarans` (`sumber_pengembalian = 'pencairan'`). Berbeda dengan pengembalian *budget LPJ* (pasca event).
- **Pengajuan Honor Terpisah**: Pembayaran/Pencairan Honor tidak disatukan dalam form pengajuan *Cash/Transfer* reguler, melainkan via `rincianHonor` & `pengajuanHonor` pada menu/tab Laporan Honor secara mandiri.

## 10. Fitur Cetak Dokumen Persiapan (Format A4 Portrait)

Pada fase Persiapan, PIC dan manajemen dapat mencetak dokumen operasional event dengan format **A4 Portrait**. Terdapat modal dialog pilihan format kolom kehadiran sebelum dokumen dicetak:

| Dokumen Cetak | Action Header Relation Manager | Controller & Route | Opsi Format Kolom Kehadiran |
|---|---|---|---|
| **Daftar Peserta** | `RincianPesertaEventFrekuensiRelationManager` (`cetak_peserta`) | `CetakPesertaController` (`cetak.peserta`) | 1. **Tanpa Kolom Kehadiran**<br>2. **Kolom Ceklis Kehadiran** (Kotak centang/checklist presensi)<br>3. **Kolom Tanda Tangan / Paraf** (Baris tanda tangan bergantian) |
| **Susunan Panitia** | `PanitiaEventFrekuensiRelationManager` (`cetak_panitia`) | `CetakPanitiaController` (`cetak.panitia`) | 1. **Tanpa Kolom Kehadiran**<br>2. **Kolom Ceklis Kehadiran**<br>3. **Kolom Tanda Tangan / Paraf** |
| **Daftar SDM (Non-Panitia)** | `DaftarSDMEventFrekuensiRelationManager` (`cetak_sdm`) | `CetakSdmController` (`cetak.sdm`) | 1. **Tanpa Kolom Kehadiran**<br>2. **Kolom Ceklis Kehadiran**<br>3. **Kolom Tanda Tangan / Paraf** |
| **Daftar Kebutuhan** | `KebutuhanEventFrekuensiRelationManager` (`cetak_kebutuhan`) | `CetakKebutuhanController` (`cetak.kebutuhan`) | - |
| **Rundown Acara** | `RundownTanggalFrekuensiRelationManager` (`cetak_rundown`) | `CetakRundownController` (`cetak.rundown`) | - |

**Aturan Keamanan & Anti-IDOR:**
- Seluruh endpoint dilindungi middleware `['web', 'auth']`.
- Query record dibatasi dengan `QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja')` sehingga role non-admin (misal: `KEPALA_UNIT`, `PIC`) hanya dapat mencetak data milik unit organisasinya sendiri.

## 11. File Terkait

**Enum**
- `app/Enums/StatusApprovalPencairanAnggaran.php`
- `app/Enums/JenisPengembalian.php`

**Service / Util**
- `app/Utils/Event/EventProgressCalculator.php`
- `app/Utils/Budget/LpjBudgetHelper.php` (Pengelolaan *Cash In* dan sinkronisasi realisasi)
- `app/Utils/Cache/CacheStd.php`
- `app/Utils/Database/QueryUtils.php`

**Model**
- `app/Models/PengajuanPencairanAnggaran.php`, `app/Models/IfJenisPengajuanPencairanAnggaranIsTransfer.php`, `app/Models/PengajuanAnggaranDiambil.php`, `app/Models/GroupCek.php`, `app/Models/CashIn.php`
- `app/Models/RincianPesertaEventFrekuensi.php`, `app/Models/PanitiaEventFrekuensiPersiapan.php`, `app/Models/DaftarSDMEventFrekuensiPersiapan.php`

**Filament — Manajemen Kegiatan (Task & Relation Managers)**
- `app/Filament/Pages/Event/TabelPersiapanEvent.php`
- `app/Filament/Pages/Event/ListFrekuensiPersiapan.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPersiapan.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/RincianPesertaEventFrekuensiRelationManager.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/PanitiaEventFrekuensiRelationManager.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/DaftarSDMEventFrekuensiRelationManager.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/KebutuhanEventFrekuensiRelationManager.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/RundownTanggalFrekuensiRelationManager.php`

**Filament — Manajemen Pengajuan Anggaran (PIC)**
- `app/Filament/Pages/Anggaran/PengajuanAnggaran.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewPencairan.php`
- `app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/PengajuanPencairanAnggaranRelationManager.php`

**Filament — Approval & Eksekusi Anggaran (Finance)**
- `app/Filament/Resources/PengajuanPencairanAnggarans/PengajuanPencairanAnggaranResource.php`
- `app/Filament/Resources/GroupCeks/GroupCekResource.php`
- `app/Filament/Pages/Anggaran/PengambilanDana.php`
- `app/Filament/Pages/Anggaran/TransferPengajuan.php`

**Cetak PDF Persiapan Event (Format A4 Portrait)**
- `app/Http/Controllers/Cetak/CetakKebutuhanController.php` — `resources/views/pdf/kebutuhan.blade.php` (Daftar Kebutuhan)
- `app/Http/Controllers/Cetak/CetakRundownController.php` — `resources/views/pdf/rundown.blade.php` (Rundown Event)
- `app/Http/Controllers/Cetak/CetakPesertaController.php` — `resources/views/pdf/peserta.blade.php` (Daftar Peserta)
- `app/Http/Controllers/Cetak/CetakPanitiaController.php` — `resources/views/pdf/panitia.blade.php` (Susunan Panitia)
- `app/Http/Controllers/Cetak/CetakSdmController.php` — `resources/views/pdf/sdm.blade.php` (Daftar SDM Bukan Panitia)
