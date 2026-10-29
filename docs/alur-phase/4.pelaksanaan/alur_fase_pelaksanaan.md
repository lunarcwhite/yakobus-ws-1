# Alur Fase Pelaksanaan (Implementation and Monitoring Phase Flow)

> Dokumentasi **produksi** fase Pelaksanaan: mekanisme pelaporan realisasi (aktualisasi) event di lapangan, sinkronisasi otomatis penyelesaian *task* linimasa saat data diisi, serta *gate* pengajuan (submit) pelaksanaan untuk membuka akses ke fase LPJ (Laporan Pertanggungjawaban).
>
> Pasangan:
> - [`alur_fase_persiapan.md`](../3.persiapan/alur_fase_persiapan.md) = fase sebelumnya. Gate masuk Pelaksanaan: Persiapan tuntas 100% (skor 20) dan telah memasuki tanggal acara.
> - [`alur_fase_pelaporan.md`](../5.pelaporan/alur_fase_pelaporan.md) = fase selanjutnya. Gate masuk LPJ penuh: `pelaksanaan_submitted_at` terisi oleh PIC.

## 1. Konteks

Fase Pelaksanaan (*Implementation and Monitoring*) adalah tahap di mana PIC melaporkan kejadian faktual (realisasi/aktualisasi) pada saat *event* berlangsung. Berbeda dengan fase-fase sebelumnya yang memvalidasi *rencana*, fase ini memvalidasi *kenyataan* di lapangan.

Fokus pelaporan mencakup:
1. Capaian *Output* dan Tujuan Event (Target vs Aktual).
2. Kehadiran/Absensi nyata (Peserta, Panitia, SDM).
3. Realisasi jadwal acara (*Rundown* aktual).

Tujuh file titik mulai:

**Edit jam realisasi melalui modal:** pada tabel Realisasi Rundown, `aktual_mulai` dan `aktual_selesai` menjadi kolom baca. Gunakan **Aksi → Edit Realisasi** dan tekan **Simpan**. Handler memuat ulang owner/record, memeriksa ulang hak edit dan memastikan record berada pada relasi rundown owner yang sedang dibuka. Form menawarkan tanggal rencana saat tanggal aktual belum terisi; tanggal yang sengaja dikosongkan pengguna tetap kosong setelah disimpan. Pembaruan linimasa tetap dijalankan. Checkbox `materi_tersampaikan` di tabel tetap tersedia sesuai aturan semula; komponen tanggal dan alur salin target tidak dipindahkan oleh perubahan ini.

| File | Peran dalam alur |
|---|---|
| `app/Filament/Pages/Event/TabelPelaksanaanEvent.php` | *Entry point* awal PIC. Menampilkan daftar *event* yang sudah berstatus `readyForPersiapan()`. |
| `app/Filament/Pages/Event/ListFrekuensiPelaksanaan.php` | Menampilkan jadwal/frekuensi spesifik dari sebuah *event*. Action: "Catat pelaksanaan". |
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPelaksanaan.php` | Hub utama untuk melaporkan data pelaksanaan *event* (terdiri dari 7 *Relation Manager*). |
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/RealisasiRundownRelationManager.php` | Pelaporan jadwal aktual dan materi tersampaikan. |
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/Kehadiran*RelationManager.php` | (Peserta/Panitia/SDM) Modul absensi kehadiran. |
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/OutputKunciFrekuensiKegiatanRelationManager.php` | Pelaporan hasil nyata *output* kunci event. |
| `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/TujuanEventFrekuensiRelationManager.php` | Pelaporan ketercapaian tujuan event dan unggah dokumen bukti (attachment). Linimasa selesai saat attachment terunggah. |

## 2. Diagram State & Transisi Fase

Fase ini tidak menggunakan *enum state machine* untuk status, melainkan menggunakan pola **Cap (Timestamp)** pada kolom `pelaksanaan_submitted_at` di model `TanggalFrekuensiPelaksanaanProject`.

```mermaid
stateDiagram-v2
    [*] --> DRAFT_PELAKSANAAN: Event memasuki tanggal pelaksanaan
    DRAFT_PELAKSANAAN --> MENGISI_REALISASI: PIC mengupdate Relation Managers
    MENGISI_REALISASI --> SIAP_SUBMIT: Semua task 'Implementation and Monitoring' selesai
    SIAP_SUBMIT --> PELAKSANAAN_SUBMITTED: PIC klik "Submit Pelaksanaan Event"
    PELAKSANAAN_SUBMITTED --> [*]: Terminal fase Pelaksanaan → Gate masuk LPJ penuh
```

## 3. Mekanisme "Auto-Complete" Task Linimasa

Agar mempermudah PIC, fase ini menerapkan pola `updateOrCreate` pada *task* linimasa setiap kali ada *update* di *Relation Manager*. 
Fungsi `updateLinimasa()` yang tertanam di setiap *Relation Manager* pelaporan akan secara otomatis mengeksekusi ini:

1. Saat PIC mengisi realisasi (misal: "Edit Realisasi Rundown"), sistem menyimpan datanya.
2. *Relation Manager* memanggil fungsi internal `updateLinimasa()`.
3. Fungsi tersebut mencari atau membuat (*updateOrCreate*) rekor di tabel `LinimasaEventFrekuensi` dengan parameter:
   - `input_phase` = `'Implementation and Monitoring'`
   - `status` = `1` (Selesai)
   - `aktual_selesai` = `now()`
4. Memancarkan *event listener* `linimasaUpdated` ke halaman induk (`ViewPelaksanaan.php`) untuk me-*refresh* tampilan secara reaktif.

Pola ini **berbeda** dengan fase Perencanaan (di mana task di-seed di awal dan PIC harus mencentangnya), fase Pelaksanaan secara reaktif melengkapi *task* linimasa *on-the-fly* berdasarkan data form yang di-submit.

### Tombol Aksi: "Generate Linimasa Default Fase Pelaksanaan"

Untuk memandu PIC yang bingung mencari menu-menu fase pelaksanaan di tab atas karena acuan kerja mereka selalu berpusat pada tabel **Linimasa**, tersedia tombol aksi manual di header tabel `LinimasaEventFrekuensiRelationManager`:
- **Label**: *"Generate Linimasa Default Fase Pelaksanaan"* (`generate_pelaksanaan_tasks`).
- **Visibilitas**: Hanya muncul ketika PIC berada pada halaman `ViewPelaksanaan` (atau `ViewLpj`).
- **Perilaku Cerdas**:
  1. Meng-generate baris *task* default pelaksanaan yang belum dibuat dengan `status = 0` (belum selesai) dan URL `slug` navigasi yang langsung mengarahkan PIC ke tab/relation manager yang bersangkutan (contoh: `?relation=kehadiranPeserta`).
  2. Menyaring modul kondisional:
     - *"Presensi Peserta Event"* hanya dibuat jika kegiatan memiliki sasaran peserta atau rincian peserta.
     - *"Presensi Panitia Event"* hanya dibuat jika kegiatan memiliki panitia di fase persiapan atau pelaksanaan.
     - *"Presensi SDM Non-Panitia Event"* hanya dibuat jika kegiatan memiliki SDM eksternal/pengisi acara.
  3. **Idempoten & Auto-Detect**: Tidak menimpa tugas yang sudah pernah diselesaikan. Apabila data aktual di modul tersebut ternyata sudah diisi sebelumnya, task langsung ditandai `status = 1` dengan `aktual_selesai` yang sesuai.


## 4. Gate Pengajuan (Submit Pelaksanaan)

Tombol **"Submit Pelaksanaan Event"** (pada `ViewPelaksanaan.php:81-130`) diatur oleh *gate block reason* khusus:

- **Mengecek Data Linimasa**: Sistem melacak seluruh *task* di `LinimasaProgramKerja` yang bereputasi `input_phase = 'Implementation and Monitoring'`.
- **Aturan Block**: Tombol di-`disabled` apabila:
  1. Daftar *task* kosong (artinya PIC belum mengisi satupun *Relation Manager* pelaporan).
  2. Terdapat minimal 1 *task* dengan `status != 1` atau `aktual_selesai === null`.
- **Tooltip Dinamis**: Apabila diblokir, sistem menampilkan *tooltip*: `"Masih ada {count} tugas pelaksanaan yang belum selesai."`

## 5. Transisi Menuju LPJ

Sikap *system* terhadap fase pasca-pelaksanaan (LPJ) terikat pada kolom `pelaksanaan_submitted_at`:

### Dua Mode Akses LPJ

```mermaid
flowchart LR
    A["pelaksanaan_submitted_at === null"] -->|"Tombol kuning"| B["🟡 LPJ Event - Cicil<br/>Isi nota & foto<br/>Submit LPJ: DISABLED"]
    C["pelaksanaan_submitted_at !== null"] -->|"Tombol hijau"| D["🟢 LPJ Event<br/>Akses penuh<br/>Submit LPJ: ENABLED"]
```

1. **Akses Cicil LPJ (sebelum submit pelaksanaan)**: PIC tetap dapat mengakses halaman LPJ melalui tombol bertanda kuning **"LPJ Event (Cicil)"**. Ini mengizinkan PIC untuk mulai mengisi nota anggaran atau dokumentasi foto, tetapi *pengajuan resmi* LPJ diblokir — tombol "Submit LPJ Event" di-`disabled` (`ViewLpj.php:163`).
2. **Akses Penuh LPJ (setelah submit pelaksanaan)**: Setelah "Submit Pelaksanaan Event" diklik (`pelaksanaan_submitted_at` diisi nilai waktu saat ini), tombol berganti warna hijau menjadi **"LPJ Event"**. Pengajuan laporan resmi terbuka penuh.

### Skip-Path: Event Tanpa Budget

Saat Kepala Unit meng-approve LPJ event yang tidak memiliki budget anggaran (`calculateTotalAnggaran === 0`), sistem melakukan **fast-track** langsung ke terminal `DIAPPROVE_EXECUTIVE_DIRECTOR` — melewati stage Keuangan dan PLH sekaligus (`ViewLpj.php:308-322`).

## 6. Kolom Stamp & Model

Model utama yang digunakan: `App\Models\TanggalFrekuensiPelaksanaanProject`.

| Kolom | Tipe | Penjelasan |
|---|---|---|
| `pelaksanaan_submitted_at` | dateTime (nullable) | Diisi saat tombol *Submit Pelaksanaan Event* diklik PIC. Menjadi *gate* kelulusan fase ini dan *gate* masuk submit LPJ. |
| `aktual_tanggal`, `aktual_mulai`, `aktual_selesai` | Date / Time | (Tabel Rundown) Kolom pelaporan dari jadwal yang sebenarnya terjadi. |
| `aktual` | String / Text | (Tabel Output & Tujuan) Keterangan deskriptif pelaporan pencapaian target. |

### Fitur Pengisian Realisasi Rundown (UX Harian)

Untuk mengatasi kelelahan pengisian tanggal per baris pada rundown harian:
1. **Penyederhanaan Tabel (Opsi A)**: Tabel menampilkan jam aktual dan checklist materi; pengubahan jam dilakukan melalui modal Edit Realisasi. Indikator pergeseran tanggal otomatis muncul di kolom Aktivitas jika tanggal aktual berbeda dari rencana. Kolom `aktual_tanggal` tetap dapat diaktifkan melalui fitur toggle kolom tabel. Form modal menawarkan tanggal rencana ketika tanggal aktual belum terisi, tetapi tanggal yang sengaja dikosongkan tetap dihormati. Perubahan checklist materi di tabel tetap mengisi tanggal rencana bila tanggal aktual kosong.
2. **Batch Tanggal per Hari (Opsi B)**: Tersedia Header Action *"Set Tanggal Aktual per Hari"* untuk memindahkan seluruh sesi pada suatu hari rencana ke tanggal aktual baru hanya dengan sekali klik.
3. **Smart Autofill Target ke Realisasi (Opsi C)**: Tersedia Header Action *"Salin Target ke Realisasi"* dan Bulk Action *"Salin Target ke Aktual"* untuk menyalin jam dan tanggal target ke realisasi aktual bagi seluruh sesi atau hari tertentu secara instan.

### Fitur Pengisian Realisasi Peserta (Mode Rincian vs Mode Sasaran Global)

Aplikasi mendukung dua paradigma pelaporan kehadiran peserta:
1. **Mode A: Peserta Dirincikan (Detail Nama)**:
   - Digunakan jika PIC telah merincikan nama peserta di fase persiapan (`rincianPeserta`).
   - Tampilan menyediakan tabel nama individual lengkap dengan kolom ceklis kehadiran (`kehadiran`), tombol *"Check All"*, dan ringkasan persentase kehadiran per kategori/jenjang.
2. **Mode B: Peserta Tidak Dirincikan (Sistem Sasaran Global)**:
   - Digunakan untuk kegiatan berskala massal/umum di mana peserta tidak dirincikan nama-per-nama di persiapan (`rincianPeserta` kosong, tetapi `sasaranPeserta` ada).
   - Tampilan `KehadiranPesertaRelationManager` menampilkan tabel *Rekap Target & Realisasi Peserta* berbasis jenjang sasaran dengan kolom: *Jenjang Sasaran*, *Target Peserta*, *Realisasi Kehadiran*, dan *Persentase*.
   - **Header Action "Input Realisasi Peserta"**: Modal form dinamis untuk mengisi angka kehadiran aktual (`realisasi_peserta` pada model `SasaranPesertaEventFrekuensi` / tabel `sasaran_peserta_event_frekuensis`) per target jenjang.
   - **Header Action "Salin Target ke Realisasi"**: Aksi instan untuk menyalin target perencanaan ke realisasi jika seluruh target hadir 100%.
   - **Auto-Complete Linimasa**: Mengisi realisasi sasaran peserta otomatis menyelesaikan task linimasa *"Update kehadiran peserta"* (`status = 1`, `aktual_selesai = now()`), sama halnya seperti mengunggah bukti kehadiran (`bukti_kehadiran`).
   - **Integrasi Cetak LPJ, Project Report & Monitoring**: Pada cetak LPJ Event (`CetakLpjController`), laporan evaluasi akhir (`project-report.blade.php`), widget monitoring progres indikator, dan export CSV (`ProjectReportCsvExportService`), jika rincian nama kosong, sistem otomatis menghitung rasio kehadiran dari agregasi target (`jumlah_peserta`) dan realisasi (`realisasi_peserta`) di `sasaranPeserta` lengkap dengan rincian per jenjang sasaran.

## 7. Matriks Role / Level

| Role / Akses | Navigasi / Tindakan |
|---|---|
| **PIC / PIC_EVENT** | Dapat membuka modul `Pelaksanaan Project`, mengedit *Relation Managers* (mengisi absensi, rundown), dan memicu *Submit Pelaksanaan*. |
| **KEPALA_UNIT / UNIT** | (Jika tergabung sebagai PIC) dapat mengedit. Jika tidak, bertindak secara pasif (tidak ada layer *approval* dari Kepala Unit di fase implementasi teknis ini). |
| **SUPER_ADMIN** | Dapat mem-bypass `isReadOnly()` pada *Relation Managers* (baris `43`) untuk mengedit/memperbaiki *typo* realisasi pelaksanaan tanpa harus menjadi PIC. |

## 8. Caveats (Catatan Khusus)

- **Tidak Ada Approval:** Fase ini murni merupakan penuangan *record* lapangan oleh PIC. Berbeda dengan Desain, Perencanaan, dan Budgeting, sistem **tidak meminta approval** KEPALA_UNIT atau FINANCE untuk validitas absensi atau laporan output saat ini (validasi akan dilakukan di ranah LPJ secara komprehensif).
- **Auto-Sync Task:** *Developer* harus berhati-hati jika ingin menambah modul pelaporan pelaksanaan baru; pastikan *Relation Manager* modul baru memanggil `updateLinimasa()` agar *task tracker* berjalan sinkron dengan *gate* submit.
- **Batasan Akses Edit:** Semua *Relation Manager* pelaporan di `ViewPelaksanaan` memberlakukan kondisi `isReadOnly() = true` kecuali ID *logged user* cocok dengan `id_employee` dari *owner record* (atau memiliki role `SUPER_ADMIN`).
- **Tidak Ada Rollback PIC:** Setelah PIC menekan "Submit Pelaksanaan Event", tidak ada tombol untuk membatalkannya (berbeda dengan LPJ yang memiliki `cancel_submit_lpj` untuk SUPER_ADMIN). Jika terjadi kesalahan, diperlukan intervensi manual database.

## 9. File Terkait

**Titik Mulai Filament (Pages & Relation Managers)**
- `app/Filament/Pages/Event/TabelPelaksanaanEvent.php`
- `app/Filament/Pages/Event/ListFrekuensiPelaksanaan.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPelaksanaan.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/RealisasiRundownRelationManager.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/KehadiranPesertaRelationManager.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/KehadiranPanitiaRelationManager.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/KehadiranSdmRelationManager.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/OutputKunciFrekuensiKegiatanRelationManager.php`
- `app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/TujuanEventFrekuensiRelationManager.php`

**Model**
- `app/Models/TanggalFrekuensiPelaksanaanProject.php`
- `app/Models/LinimasaEventFrekuensi.php`

**Fase Selanjutnya**
- [`alur_fase_pelaporan.md`](../5.pelaporan/alur_fase_pelaporan.md) — Dokumentasi lengkap fase LPJ
- [`lpj-approval-flow-analysis.md`](../5.pelaporan/lpj-approval-flow-analysis.md) — Analisa historis bug fix & penambahan stage PLH
