# Alur Pengajuan & Approval Laporan Honor

> Dokumentasi **produksi** alur Laporan Honor: mekanisme pembuatan rincian honor, validasi sisa budget anggaran honor, pengajuan (*submit*), persetujuan berjenjang (Kepala Unit → Keuangan), hingga sinkronisasi rekap honor bulanan.
>
> Pasangan:
> - [`alur_project_report.md`](alur_project_report.md) = Alur pelaporan tingkat Program Kerja.
> - [`alur_fase_pelaporan.md`](alur_fase_pelaporan.md) = Alur pelaporan LPJ event umum.

---

## 1. Konteks

Fitur Laporan Honor digunakan oleh PIC event untuk mengajukan klaim honor berdasarkan absensi / kehadiran riil, yang dipotong langsung dari alokasi budget kategori **"Honorarium Kegiatan"**. Alur ini mencakup honor internal (*Non-Ekskur*) dan tarikan data eksternal (*Ekskur*, *Bina Prestasi Akademik*, *Bina Prestasi Non-Akademik*, *Pendalaman Materi*, dan *Bimbingan Khusus* via WS-2).

### Karakteristik Utama
- **Cascading Approval / Rejection Berbasis Sesi (`monitoring_id`)**: Bukti presensi kehadiran (*link absensi* / foto) melekat pada tingkat sesi pertemuan (`monitoring_id`). Jika sesi pertemuan dihadiri oleh lebih dari satu pelatih (*multi-coach*), aksi *Approve* atau *Reject* dari Keuangan pada salah satu baris pelatih akan secara otomatis **menerapkan persetujuan / penolakan serentak (*cascading*)** ke seluruh pelatih pada sesi tersebut, memanggil endpoint API WS-2 sebanyak **1 kali per-sesi**, serta secara otomatis menautkan masing-masing pelatih ke buku kas `RekapHonorPerOrang` miliknya sendiri. Honor *Non-Ekskur* tetap berdiri mandiri per-individu tanpa `monitoring_id` dan tanpa pemanggilan API eksternal.
- **Validasi Ketat Sisa Budget**: Sistem mencegah pembuatan rincian honor jika nominal melebihi sisa alokasi budget Honorarium di event tersebut.
- **Auto-Rekap (Grouping)**: Honor yang sudah disetujui Finance secara otomatis dikelompokkan ke dalam `RekapHonorPerOrang` berdasarkan Unit, Bulan, dan Pegawai.

### Perubahan nominal dan transport oleh Keuangan

Pada tabel **Approval Honor**, hanya kolom Honor yang menjadi tampilan nominal. Kolom Transport tetap berupa CheckboxColumn dengan aturan akses/pembayaran semula. Gunakan menu baris **Aksi → Ubah Honor** (nama internal `edit_nominal`) untuk membuka modal berisi pegawai, kegiatan, unit, periode, total saat ini, nominal honor dan pilihan transport. Saat modal dibuka, record dimuat ulang dan toggle transport diisi dari nilai tersimpan (aktif/nonaktif). Total saat ini adalah nilai tersimpan; total baru dihitung ketika **Simpan** ditekan menggunakan tarif transport yang berlaku pada model.

KEUANGAN dan SUPER_ADMIN memiliki wewenang lintas unit untuk operasi ini. Handler memeriksa ulang role aktif, mengambil ulang record server dalam transaksi, memastikan status masih Pending Keuangan, Approved Finance atau Rejected Finance, dan menolak perubahan jika rekap sudah dibayar sebagian maupun seluruhnya. Rekap yang dirujuk tetapi tidak ditemukan ditolak dengan exception, tanpa mengasumsikan belum dibayar. ID rekap dari form tidak diterima sebagai bukti otorisasi.

Nominal wajib numerik dan tidak negatif; pilihan transport wajib berupa boolean. Keduanya disimpan bersama melalui `PengajuanHonor::update()`, sehingga hook model tetap menghitung `total_amount`, memperbarui total rekap dan menyinkronkan nominal ke model sumber honor. Laporan HTML/PDF dan pembaca data lain tetap menggunakan nilai tersimpan yang sama. Perubahan honor ini berlaku pada individu yang dipilih; perilaku cascading approve/reject per sesi tetap mengikuti alurnya sendiri.

---

### Edit nominal pembayaran dan catatan rekap

Pada **Rekap Honor Per Orang**, nominal `dibayarkan` dan `catatan` ditampilkan sebagai kolom baca. Gunakan **Aksi → Ubah Pembayaran dan Catatan** untuk memperbarui keduanya lewat modal. Modal memuat ulang record terbaru; handler memeriksa kembali role aktif KEUANGAN/SUPER_ADMIN dan scope akses QueryUtils sebelum menyimpan. Edit Rekap lengkap tetap tersedia melalui action sebelumnya.

Kolom `tanggal_dibayarkan` tetap memakai `dateInput()` secara inline sesuai cakupan keputusan pengguna. Saat nominal pembayaran berubah, tanggal yang belum terisi diisi otomatis; mengosongkan nominal menghapus tanggal. Tanggal yang sudah ada dipertahankan, dan perubahan catatan saja tidak mengisi tanggal. Nilai nol tetap merupakan nominal sah dan dibedakan dari nominal kosong.

## 2. Diagram Alur End-to-End

```mermaid
flowchart TD
    subgraph CREATE["1. Pembuatan Laporan (PIC)"]
        HE["📋 HonorEvent Page<br/><small>List event ber-budget honor</small>"]
        VH["📄 ViewHonor Page<br/><small>Detail sisa budget & Relation Manager</small>"]
        RM["✍️ Isi Detail Pertemuan<br/><small>Tanggal, jam, keterangan, bukti</small>"]
        SUBMIT["🚀 Submit Honor<br/><small>Status: DIAJUKAN</small>"]
    end

    subgraph APPROVE_KU["2. Stage 1: Kepala Unit"]
        AKU_PAGE["👤 ApprovalHonorKepalaUnit<br/><small>Pending: DIAJUKAN</small>"]
        APP_KU["✅ Approve KU<br/><small>Status: DIAPPROVE_KEPALA_UNIT</small>"]
        REJ_KU["❌ Reject KU<br/><small>Status: DIREJECT_KEPALA_UNIT</small>"]
    end

    subgraph APPROVE_FIN["3. Stage 2: Keuangan"]
        TARIK["🔄 Sync Honor WS-2<br/><small>Ekskur + Binpres + PM</small>"]
        AFIN_PAGE["💳 ApprovalHonorKeuangan<br/><small>Pending: DIAPPROVE_KU</small>"]
        BULK_APP["☑️ Bulk Approve Terpilih<br/><small>Tab Pending</small>"]
        APP_FIN["✅ Approve Finance<br/><small>Status: DIAPPROVE_FINANCE</small>"]
        SYNC_WS2["🔁 Sync ke WS-2<br/><small>approve_finance / reject_finance</small>"]
        REJ_FIN["❌ Reject Finance<br/><small>Status: DIREJECT_FINANCE</small>"]
        REKAP_AUTO["🔗 Auto Create/Link<br/>RekapHonorPerOrang"]
        HUB_REKAP["🧷 Hubungkan ke Rekap<br/><small>Tab Belum Ter-Rekap</small>"]
    end

    subgraph REKAP["4. Rekapitulasi & Pembayaran"]
        REKAP_UNIT["📊 RekapHonorPerUnit<br/><small>Dashboard tabulasi total per Unit & Bulan</small>"]
    end

    HE -->|"Klik: Buat Laporan Honor"| VH
    VH --> RM
    RM --> SUBMIT
    SUBMIT --> AKU_PAGE
    AKU_PAGE --> APP_KU
    AKU_PAGE --> REJ_KU
    REJ_KU -.->|"Kembali jadi Draft"| RM
    APP_KU --> AFIN_PAGE
    TARIK --> AFIN_PAGE
    AFIN_PAGE --> APP_FIN
    AFIN_PAGE --> REJ_FIN
    AFIN_PAGE --> HUB_REKAP
    BULK_APP --> APP_FIN
    APP_FIN --> SYNC_WS2
    APP_FIN --> REKAP_AUTO
    HUB_REKAP --> REKAP_UNIT
    SYNC_WS2 -.->|"Ekskur + Bina Prestasi"| REKAP_AUTO
    REKAP_AUTO --> REKAP_UNIT
    REJ_FIN -.->|"Bisa direvisi/submit ulang"| RM
    REJ_FIN ==>|"Ekskur resubmitted di WS-2"| TARIK
```

---

## 3. State Machine Approval Honor

Status approval menggunakan enum `StatusApprovalProposal` yang dikelola dalam tabel `pengajuan_honors` (kolom `status_approval`).

```mermaid
stateDiagram-v2
    [*] --> DRAFT: PIC buat rincian pertemuan

    DRAFT --> DIAJUKAN: PIC klik Submit (terkunci)
    
    DIAJUKAN --> DIAPPROVE_KEPALA_UNIT: Kepala Unit Approve
    DIAJUKAN --> DIREJECT_KEPALA_UNIT: Kepala Unit Reject (+ Catatan)
    
    DIREJECT_KEPALA_UNIT --> DRAFT: Sistem me-reset `submitted_at` = null (PIC bisa edit ulang)

    DIAPPROVE_KEPALA_UNIT --> DIAPPROVE_FINANCE: Keuangan Approve (Terminal) + Sync Rekap
    DIAPPROVE_KEPALA_UNIT --> DIREJECT_FINANCE: Keuangan Reject (+ Catatan)

    DIREJECT_FINANCE --> DRAFT: PIC submit ulang (bila diperlukan)
    DIREJECT_FINANCE --> DIAPPROVE_KEPALA_UNIT: Ekskur resubmitted di WS-2 + Tarik Data (kembali ke Pending Finance)

    DIAPPROVE_FINANCE --> [*]: Selesai (Masuk Rekap Pembayaran)
```

> **Catatan:** `DIAPPROVE_FINANCE` belum bersifat sepenuhnya terminal dari sisi pelaporan — sebuah record yang sudah di-approve Finance tetapi belum ditautkan ke `RekapHonorPerOrang` (`rekap_honor_per_orang_id` masih null) masuk ke tab **"Belum Ter-Rekap"** hingga ditautkan, baik otomatis (saat Approve) maupun manual melalui aksi **Hubungkan ke Rekap**. Lihat [`C.1. Detail Operasional ApprovalHonorKeuangan`](#c1-detail-operasional-approvalhonorkeuangan).

### Kolom Stamp pada `pengajuan_honors`

| Kolom | Diisi saat | Efek / Keterangan |
|---|---|---|
| `submitted_at` | PIC Submit | Mengunci record dari editan PIC (tombol Edit/Delete hilang). |
| `approved_ku_at` | Kepala Unit Approve | Mengubah `bulan` laporan secara dinamis berdasarkan tanggal (cutoff tgl 13). |
| `approved_at` | Keuangan Approve | Memicu auto-link ke `RekapHonorPerOrang`. |
| `rejected_at` | KU / Keuangan Reject | |
| `catatan` | KU / Keuangan Reject | Menyimpan alasan penolakan. |

---

## 4. Detail Tahapan

### A. Pengajuan (PIC / PIC Event)

1. **`HonorEvent.php` (List Event)**
   - Menampilkan daftar event yang *sudah approved* (`readyForPersiapan()`).
   - Secara dinamis menghitung *Budget Honor* (dari RAB kategori Honor), *Honor Dilaporkan* (termasuk yang diajukan via menu pencairan umum), dan **Sisa Budget**.
   - Aksi: "Buat Laporan Honor" → Mengarah ke `ViewHonor.php`.

2. **`ViewHonor.php` & `HonorNonEkskurRelationManager.php`**
   - **Pembuatan (`CreateAction`)**: PIC memasukkan Bulan (default *target month*), Budget (RAB Honor), Nama Aktor, Tanggal & Jam, Bukti, dan Budget/Pertemuan. Sistem bisa *auto-generate* multi-record melalui field `Repeater` tanggal pertemuan (jumlah honor = jumlah tgl * budget per tgl).
   - **Validasi Sisa Budget**: Saat input `jumlah_honor`, sistem mengecek helper `SisaBudgetHelper::getSisaBudgetHonor()`. Jika melebihi sisa RAB, nilai dipaksa turun *(capped)* ke maksimal sisa budget.
   - **Duplikasi (`ReplicateAction`)**: Mempermudah input laporan serupa, dengan validasi ulang kecukupan budget.
   - **Submit**: Memeriksa *Deadline Cutoff* bulan. Jika sudah lewat (tgl 13), tooltip akan muncul dan mengingatkan limitasi. Submit mengisi `submitted_at` = `now()`.

### B. Approval Stage 1: Kepala Unit

**File:** `app/Filament/Pages/Honor/ApprovalHonorKepalaUnit.php`

- **Akses:** Role `KEPALA_UNIT`.
- **Query:** Hanya memuat data yang berada di unitnya (via `QueryUtils`) dengan status `DIAJUKAN` dan `submitted_at` terisi.
- **Approve:** Mengubah status jadi `DIAPPROVE_KEPALA_UNIT`, mengisi `approved_ku_at`. Otomatis me-reset `rejected_at`.
- **Reject:** Mengubah status jadi `DIREJECT_KEPALA_UNIT`. **Penting:** Sistem akan men-set `submitted_at = null`, sehingga laporan kembali menjadi *Draft* dan PIC dapat mengedit (tanpa harus membuat ulang dari nol). Catatan masuk ke tabel relasi `CatatanRincianHonor`.
- Mendukung fitur *Bulk Approve*.

### C. Approval Stage 2: Keuangan

**File:** `app/Filament/Pages/Honor/ApprovalHonorKeuangan.php`

> Detail operasional halaman, tab, aksi, integrasi WS-2, dan aturan impor data dijelaskan pada [C.1. Detail Operasional ApprovalHonorKeuangan](#c1-detail-operasional-approvalhonorkeuangan).

- **Akses:** Role `KEUANGAN`, `SUPER_ADMIN`, `PLH`.
- **Tab Layout:** 
  - *Pending* (`DIAPPROVE_KEPALA_UNIT`)
  - *Approved* (`DIAPPROVE_FINANCE` & terhubung rekap)
  - *Belum Ter-Rekap* (`DIAPPROVE_FINANCE` tapi `rekap_honor_per_orang_id` null)
  - *Rejected* (`DIREJECT_FINANCE`)
- **Sync Honor WS-2:** Tombol Keuangan untuk menarik seluruh data pending dari Ekskur, Bina Prestasi Akademik, dan Bina Prestasi Non-Akademik. Setiap sumber masuk ke model/tabel honor terpisah.
- **API balik ke WS-2:** Setelah Finance approve/reject, status dikirim ke endpoint sumber yang sesuai; Akademik dan BPN menggunakan `/ws1/laporan-kehadiran/approve-bp`.
- **Sync Transport:** Total honor otomatis ditambahkan transport fee statis (`total_amount = fee + transport`) jika opsi transport dicentang (hanya Keuangan yang bisa centang).

**Aksi Keuangan:**
1. **Approve:** 
   - Status menjadi `DIAPPROVE_FINANCE`.
   - Jika sumber eksternal (`Ekskur`, Akademik, atau BPN), melakukan HTTP *call* balik ke API WS-2 untuk sinkronisasi state.
   - **Auto-Rekap:** Sistem melakukan `firstOrCreate` ke tabel `rekap_honor_per_orangs` berdasarkan: `bulan`, `id_organization`, dan pengenal person (`id_employee` / `pelatih_id` / `nama`). Pengajuan honor lalu di-assign id rekap tersebut (`rekap_honor_per_orang_id`).
2. **Reject:** Status menjadi `DIREJECT_FINANCE`. Meminta alasan (catatan). (Bisa sinkron WS-2 juga).

### C.1. Detail Operasional ApprovalHonorKeuangan

> Rincian perilaku halaman `ApprovalHonorKeuangan` berdasarkan kode produksi: tab, kolom, aksi per-record, bulk action, header action, banner peringatan, sinkronisasi WS-2, dan aturan impor data ekskur.

#### C.1.a. Navigasi & Akses

| Aspek | Nilai |
|---|---|
| Label Navigasi | "Approval Honor" |
| Group Navigasi | "Approval Laporan" |
| Icon | `CheckBadge` (`heroicon`) |
| Sort | 1 |
| Akses (registrasi navigasi) | Role `KEUANGAN`, `SUPER_ADMIN`, `PLH` |
| Navigation Badge | Jumlah `PengajuanHonor` berstatus `DIAPPROVE_KEPALA_UNIT` (warna `info`) |
| Tab aktif default | `Pending` |

#### C.1.b. Tab & Kriteria Query

Halaman menggunakan **tab** (Livewire) yang diganti via `selectTab()`/`activeTab`. `updatedActiveTab()` **tidak** memanggil `resetTable()`: ia menyimpan filter aktif (`tableFilters`), me-*reboot* tabel, memulihkan filter, membersihkan seleksi, mereset halaman, lalu `flushCachedTableRecords()` — sesuai kebijakan *Anti-Filter Reset* (AGENTS.md §12). Implementasi: `app/Filament/Pages/Honor/ApprovalHonorKeuangan.php` baris 130–146.

| Tab | Icon | Warna Badge | Query (`status_approval`) |
|---|---|---|---|
| **Pending** | `heroicon-m-clock` | (default) | `DIAPPROVE_KEPALA_UNIT` |
| **Approved** | `heroicon-m-check-circle` | `success` | `DIAPPROVE_FINANCE` DAN `rekap_honor_per_orang_id` NOT NULL |
| **Belum Ter-Rekap** | `heroicon-m-exclamation-triangle` | `warning` | `DIAPPROVE_FINANCE` DAN `rekap_honor_per_orang_id` NULL |
| **Rejected** | `heroicon-m-x-circle` | `danger` | `DIREJECT_FINANCE` |

#### C.1.c. Kolom Tabel

| Kolom | Label | Perilaku Khusus |
|---|---|---|
| `bulan` | Bulan | Ditampilkan via `Bulan::fromInt()`; sortable |
| `unit` | Unit | Badge `info`; sortable |
| `nama_employee` | Nama Pegawai | Searchable; sortable |
| `kegiatan` | Kegiatan / Ekskul | Searchable; sortable. Untuk sumber `Ekskur` dengan `api_approval_status === 'resubmitted'`: *description* "🔄 Pengajuan Ulang (Tolak sebelumnya: …)" dan teks berwarna `warning` |
| `source` | Tipe | Badge: `Ekskur` = `warning`, lainnya = `primary`; sortable |
| `tanggal` | Tanggal | Rata tengah |
| `fee` | Honor | Format money IDR (`locale: id`); rata kanan; sortable |
| `transport` | Transport | `CheckboxColumn`; **disabled** untuk role selain `KEUANGAN` (hanya Keuangan yang dapat mencentang) |
| `total_amount` | Total | Money IDR, tebal, warna `success`; rata kanan; sortable. `transport` ditambahkan ke `fee` |
| `submitted_at` | Disubmit | Format `d M Y, H:i`; toggleable; sortable |
| `approved_ku_at` | Diapprove KU | Format `d M Y, H:i`; toggleable; sortable |
| `approved_at` | Diapprove Finance | Format `d M Y, H:i`; toggleable; sortable |
| `bukti` | Bukti Kehadiran / Absensi | Aksi link "Lihat Kehadiran / Absensi" (baru `-` bila kosong): Non-Ekskur → `Storage::url(honorable.bukti)`; Ekskur → `link_absensi` (jika bukan URL absah, diprefiks base URL WS-2). Dibuka di tab baru. |

#### C.1.d. Grouping & Filter

- **Grouping:** `Group::make('nama_employee')` (label "Nama"), collapsible, dijadikan *default group*.
- **Filter:**
  - `bulan` → opsi `Bulan::getOptions()`.
  - `unit` → opsi `Organization::yangDitampilkan()` (distinct `nama_organization`).

#### C.1.e. Record Actions (per baris)

| Aksi | Warna / Konfirmasi | Visibilitas | Perilaku & Cascading |
|---|---|---|---|
| **Approve** | `success` / Modal Konfirmasi | Tab `Pending` & `Rejected` + role `KEUANGAN`/`SUPER_ADMIN` | Menyetujui pengajuan honor (`DIAPPROVE_FINANCE`). Jika dari tab `Pending`, transisi dari `DIAPPROVE_KEPALA_UNIT` ke `DIAPPROVE_FINANCE`. Jika dari tab `Rejected`, transisi dari `DIREJECT_FINANCE` ke `DIAPPROVE_FINANCE`, membersihkan catatan reject, dan menetapkan `approved_at`. Jika pengajuan memiliki `monitoring_id` (Ekskur/Bina Prestasi/PM), modal menampilkan daftar pelatih pada sesi tersebut, dan persetujuan **otomatis mencakup seluruh saudara pelatih (*cascading*)** di sesi yang sama, memanggil endpoint WS-2 (`status = 'approve_finance'`) sebanyak 1 kali, dan menautkan setiap pelatih ke `RekapHonorPerOrang` masing-masing via `RekapHonorMatcher`. Untuk *Non-Ekskur*, persetujuan berlaku mandiri per-baris tanpa panggilan ke WS-2. |
| **Reject** | `danger` / Modal Form Catatan | Tab `Pending`, serta `Approved` & `Belum Ter-Rekap` (hanya jika belum dibayarkan, `dibayarkan <= 0`) + role `KEUANGAN`/`SUPER_ADMIN` | Menolak pengajuan honor (`DIREJECT_FINANCE`) dengan mewajibkan alasan penolakan (`catatan`). Jika sebelumnya sudah disetujui (tab Approved / Belum Ter-Rekap), kaitan ke rekapitulasi dilepas (`rekap_honor_per_orang_id = null`) dan rekapitulasi lama dihitung ulang atau dihapus (jika kosong dan belum dibayarkan). Jika pengajuan memiliki `monitoring_id`, penolakan **otomatis me-reject seluruh pelatih (*cascading*)** di sesi yang sama dengan catatan yang seragam, dan mengirim payload penolakan ke endpoint WS-2 (`status = 'reject_finance'`, `status_before`, `catatan_reject`) sebanyak 1 kali. Untuk *Non-Ekskur*, penolakan dicatat ke `CatatanRincianHonor` lokal. Jika honor sudah dicairkan (`dibayarkan > 0`), tombol otomatis tersembunyi demi keamanan integritas keuangan. |
| **Hubungkan ke Rekap** | `warning` / Modal Select | Tab `Belum Ter-Rekap` + role `KEUANGAN`/`SUPER_ADMIN` | Menautkan `PengajuanHonor` berstatus `DIAPPROVE_FINANCE` yang belum memiliki rekap ke salah satu `RekapHonorPerOrang` yang dipilih secara manual. |

**Auto-Rekap saat Approve (Cross-Unit & Cross-Source Matching)** — setelah status diubah menjadi `DIAPPROVE_FINANCE`, sistem memanggil `RekapHonorMatcher::findOrCreateForPengajuan($record)` untuk mencocokkan atau membuat entri `RekapHonorPerOrang` lintas unit organisasi dalam bulan yang sama:

1. `bulan` (int) → dari kolom `bulan`.
2. **Kunci Identitas Orang (Flexible Matching)**:
   - Mencari apakah sudah ada rekap pada bulan bersangkutan dengan **`nama` (UPPERCASE terstandarisasi) yang sama**, ATAU `id_employee` yang sama (jika ada), ATAU `pelatih_id` yang sama (jika ada).
   - Skema ini menyatukan honor Non-Ekskur (yang menggunakan `id_employee`) dan honor Ekskur/Bina Prestasi (yang menggunakan `pelatih_id`) atas nama orang yang sama ke dalam satu record rekapitulasi.
   - Kriteria `id_organization` **tidak membatasi pencocokan** — pengajuan dari unit yang berbeda (misal: SMP Rp 310.000 dan SMA Rp 620.000) otomatis digabungkan ke 1 rekap dengan total akumulasi (Rp 930.000).
   - Kolom **Unit** pada tabel Filament (`RekapHonorPerOrangResource`) dan format PDF *Per Individu* menampilkan seluruh unit terkait secara dinamis (contoh: `SMP, SMA`).
   - Jika record rekap ditemukan, sistem melakukan *auto-enrichment* pada field `id_employee` atau `pelatih_id` jika sebelumnya bernilai null.

Record baru diinisialisasi `total_honor = 0`, `dibayarkan = 0`, kemudian `pengajuan_honor.rekap_honor_per_orang_id` di-set ke `rekap` tersebut. (Agregat `total_honor` pada parent dihitung *realtime* via hook model `PengajuanHonor` — lihat section D.)

#### C.1.f. Bulk Action

| Aksi | Lokasi | Visibilitas | Fungsi |
|---|---|---|---|
| **Approve Terpilih** | Toolbar | Tab `Pending` & `Rejected` + role `KEUANGAN`/`SUPER_ADMIN` | Iterasi seluruh record terpilih: jika memiliki `monitoring_id`, sistem melakukan deduplikasi HTTP call ke WS-2 dan secara serentak menyetujui seluruh pelatih di sesi tersebut, lalu melakukan **Auto-Rekap** identik dengan Approve tunggal. |
| **Reject Terpilih** | Toolbar | Tab `Pending`, `Approved` & `Belum Ter-Rekap` + role `KEUANGAN`/`SUPER_ADMIN` | Menolak pengajuan honor record terpilih secara massal dengan mewajibkan alasan penolakan (`catatan`). Data yang belum dicairkan (`dibayarkan <= 0`) diubah ke `DIREJECT_FINANCE`, dilepas dari rekap, dan disinkronkan ke WS-2. Sementara data yang sudah dicairkan (`dibayarkan > 0`) otomatis dilewati demi keamanan integritas keuangan. |

#### C.1.g. Header Action: Sync Honor WS-2

- **Visibilitas:** role `KEUANGAN`/`SUPER_ADMIN`; ikon `heroicon-o-arrow-path`, warna `success`.
- **Modal berisi ketentuan** (dijelaskan persis pada UI):
  1. **Bulan Laporan Otomatis:** bulan & tahun laporan ditentukan dinamis berdasarkan tanggal persetujuan Kepala Unit (cutoff tanggal 13).
  2. **Keamanan Data:** honor yang sudah *Approved Finance* / *Rejected Finance* **tidak ditimpa/dihapus** saat penarikan ulang.
  3. **Pengajuan Ulang:** data yang sebelumnya Rejected Finance lalu diajukan ulang di WS-2 akan di-update otomatis dan dikembalikan ke tab **Pending**.
- **Form:** `Toggle: hanya_resubmitted` (default `false`).
- **Eksekusi:** memanggil `EkskurHonorImporter::import($data)` → membalikkan jumlah pertemuan tersinkron → menghapus cache `ws2_has_resubmitted_data` → notifikasi sukses → `resetTable()`.

#### C.1.h. Banner Resubmitted (Blade)

Di `resources/views/filament/pages/honor/approval-honor-keuangan.blade.php`:

- Dievaluasi secara asinkron via Livewire `wire:init="checkResubmittedStatus"` dan properti `$hasResubmitted` (menghindari blocking cURL pada siklus render awal tabel). Jika `$hasResubmitted` bernilai `true`, ditampilkan banner amber **"Ada Pengajuan Ulang (Resubmitted) di WS-2"** dengan tombol **"Tarik Data Pengajuan Ulang"**.
- Tombol memicu aksi `tarik_data_ekskur` dengan `hanya_resubmitted: true` (menarik hanya baris yang mengandung detail berstatus `resubmitted`).
- `hasResubmittedData()`: cache 600 detik; memanggil API WS-2 `/laporan-kehadiran-pelatih` untuk bulan aktif (`Bulan::getActiveDateFor()`) dan mengembalikan `true` bila ada detail `approval_status === 'resubmitted'`.

#### C.1.i. Sinkronisasi Balik ke WS-2 (`syncToWs2`)

- **Routing Endpoint Berdasarkan Sumber Data (HTTP POST, timeout 30 s):**
  - `HonorEkskur`: `{config(app.ws2_url)}/ws1/laporan-kehadiran/approve`
  - `HonorBinaPrestasiAkademik`: `{config(app.ws2_url)}/ws1/laporan-kehadiran/approve-bp`
  - `HonorBinaPrestasiNonAkademik`: `{config(app.ws2_url)}/ws1/laporan-kehadiran/approve-bpn`
  - `HonorPendalamanMateri`: `{config(app.ws2_url)}/ws1/laporan-kehadiran/approve-pm`
- **Header:** `Accept: application/json`, `X-API-Key: {config(app.ws2_api_key)}`.
- **Payload Resmi WS-2:**
  `monitoring_id` (ID sesi presensi pertemuan), `status_before` (default `pending`; dari `api_approval_status`), `status` (`approve_finance` / `reject_finance`), `catatan_reject` (saat penolakan).
- **Mekanisme Multi-Pelatih & Cascading Synchronization:**
  - Status presensi di WS-2 terikat pada unit sesi pertemuan (`monitoring_id`), di mana semua pelatih dalam satu sesi berbagi bukti kehadiran yang sama.
  - Saat Keuangan menyetujui atau menolak salah satu pelatih pada sesi tersebut di WS-1, aksi tersebut **mengalir (*cascade*) ke seluruh baris pelatih pada sesi yang sama**, mengirimkan 1 kali *request* ke API WS-2, dan secara individual menautkan setiap pelatih ke buku kas rekapitulasi masing-masing (`RekapHonorPerOrang`).
  - Pada aksi massal (*Bulk Action* `approve_selected`), sistem melakukan **deduplikasi request per `monitoring_id`** sehingga tidak terjadi duplikasi panggilan HTTP ke API WS-2.
- Jika respons non-sukses → `throw` → aksi **dibatalkan** dengan pesan "Gagal menyelaraskan status dengan WS-2".

#### C.1.j. Importer Eksternal

Alur impor penarikan data kehadiran pelatih ekskur & bina prestasi dari API WS-2:

1. **Panggil API:** GET `{ws2_url}/laporan-kehadiran-pelatih?bulan&tahun` (timeout 30 s). Jika `hanya_resubmitted`, baris difilter yang detail pertemuannya mengandung `approval_status === 'resubmitted'`. Jika hasil kosong → `0`.
2. **Resolusi ekskul lokal:** dicocokkan via `ekskur_api_id` (prioritas) atau `nama_ekskul` (case-insensitive, dibatasi unit bila ada). **Wajib punya `fee_pertemuan`** yang terisi, jika tidak → exception & import dibatalkan.
3. **Validasi Wajib Persetujuan Kepala Unit (`approved_kepala_unit_at`):** Seluruh sesi pertemuan pada payload `detail_pertemuan` **wajib** memiliki `approved_kepala_unit_at` yang terisi (tidak boleh `null`, kosong, atau tidak ada). Jika ditemukan sesi pertemuan yang belum disetujui Kepala Unit, **seluruh transaksi impor dibatalkan (abort/rollback)** dan sistem melempar `RuntimeException` yang ditampilkan sebagai notifikasi error ke pengguna. Berlaku seragam untuk seluruh modul sumber WS-2 (*Ekskur*, *Bina Prestasi Akademik*, *Bina Prestasi Non-Akademik*, dan *Pendalaman Materi*).
4. **Relasi person:** `Employee` dicari via `nama` (LIKE `guru_aktor_pendukung`) → `id_employee`; `pelatih_id` diambil dari payload `pelatih.id`.
5. **Penentuan bulan target:** bila `bulan` disertakan, hanya bulan tersebut; selain itu dikumpulkan unik dari `Bulan::getTargetMonthForDate(approved_kepala_unit_at)` tiap detail (berlaku juga untuk sinkronisasi Bina Prestasi Akademik).
6. **Deduplikasi & Kunci Komposit (`monitoring_id` + `pelatih_id`):**
   - `monitoring_id` adalah ID Sesi Presensi / Pertemuan yang dapat menaungi lebih dari 1 pelatih (*1-to-many*).
   - Pencocokan record lokal dilakukan secara komposit: **`monitoring_id` + `pelatih_id`** (atau nama pelatih).
   - **Pengecualian Proteksi (*Skip Approved*):** Record lokal yang sudah `DIAPPROVE_FINANCE` **dilewati (tidak ditimpa/diubah)** secara granular per individu pelatih.
   - Record lokal lain (misal status ditolak lalu diajukan ulang/resubmitted di WS-2) → *di-update* field pertemuannya, lalu **di-reset ke `DIAPPROVE_KEPALA_UNIT`** (kembali ke tab Pending Keuangan) dengan `submitted_at`, `approved_ku_at` diambil dari API, dan `approved_at`/`rejected_at` di-null-kan.
   - Record baru → di-create dengan `pengajuanHonor` diset langsung ke `DIAPPROVE_KEPALA_UNIT`.
6. **Aturan Transport & Self-Exclusion:** Maksimal **1 transport per pelatih per tanggal**. Evaluasi di database mengecualikan ID record itu sendiri (`where('id', '!=', $existingLocal->id)`) agar tidak salah mendeteksi diri sendiri sebagai entri ganda saat re-import.
7. **Cleanup Stale Records Terisolasi:** Record lokal berstatus `DIAPPROVE_KEPALA_UNIT` yang `monitoring_id`-nya tidak ada lagi di payload API WS-2 dihapus dengan aman secara ter-scope per pelatih / per id record terproses. Record yang sudah `DIAPPROVE_FINANCE` **kebal dari penghapusan**.
8. **Transaksi DB:** seluruh pemrosesan di-atom dalam `DB::beginTransaction/commit`; exception → `rollBack`. Mengembalikan jumlah pertemuan yang disinkronkan (`syncedCount`).

#### C.1.k. Penyimpanan & Penampilan Waktu Pertemuan (Jam Mulai & Jam Selesai)

Seluruh modul honor yang bersumber dari WS-2 (*Ekskur*, *Bina Prestasi Akademik*, *Bina Prestasi Non-Akademik*, dan *Pendalaman Materi*) memetakan dan menyimpan data waktu pertemuan dari payload `detail_pertemuan`:
- **Kolom Tabel Database**: `jam_mulai` (`time`, nullable) dan `jam_selesai` (`time`, nullable) pada tabel `honor`, `honor_bina_prestasi_akademik`, `honor_bina_prestasi_non_akademik`, dan `honor_pendalaman_materi`.
- **Accessor Seragam (`waktu_pertemuan`)**: Disediakan accessor seragam pada ke-4 model Eloquent yang memformat jam pertemuan menjadi string rentang (contoh: `"10:00 - 11:30"` atau `"08:00 - 09:30"`).
- **Penampilan pada Antarmuka**:
  - **Tabel Resource Super Admin**: Ditampilkan sebagai sub-deskripsi di bawah kolom Tanggal Pertemuan via `->description(fn($record) => $record->waktu_pertemuan)`.
  - **Tabel Approval Honor Keuangan (`ApprovalHonorKeuangan.php`)**: Ditampilkan sebagai sub-deskripsi di bawah kolom Tanggal via `->description(fn(PengajuanHonor $record) => $record->waktu_pertemuan)` dengan tooltip `Waktu: HH:MM - HH:MM`.
  - **Infolist View**: Ditampilkan format tanggal lengkap disertai jam dalam kurung pada entri `tanggal_pertemuan`.
  - **Modal Detail Approval Keuangan**: Ditampilkan dalam bentuk badge waktu `🕒 08:00 - 09:30` di samping tanggal pertemuan pada kartu Rincian Keuangan.
  - **Public API**: Atribut `jam_mulai`, `jam_selesai`, dan `waktu_pertemuan` disertakan pada JSON response endpoint `GET /api/public/{modul}/honor-pelatih`.

### D. Rekapitulasi & Pembayaran

#### D.1. Dashboard Rekapitulasi per Unit (`RekapHonorPerUnit.php`)

- Merupakan *dashboard* tabulasi evaluasi dan monitoring bagi Keuangan & PLH.
- Menampilkan total uang **In** (tanpa transport / internal), **Out** (dengan transport / eksternal), dan **Grand Total** dikelompokkan per **Bulan** dan **Unit**.
- **Cakupan Pra-Approval & Pasca-Approval**: Mengagregasi pengajuan `pengajuan_honors` berstatus `DIAPPROVE_KEPALA_UNIT` (*Pending Finance*) dan `DIAPPROVE_FINANCE` (*Approved Finance*), sehingga Keuangan dapat memantau estimasi total honor per unit **sebelum** menekan tombol Approve.
- **Klasifikasi IN / OUT**:
  - **IN** (*Internal*): `SUM(CASE WHEN pengajuan_honors.id_employee IS NOT NULL AND UPPER(TRIM(COALESCE(emp.employment_status, ''))) NOT IN ('PKS', 'PKH') THEN pengajuan_honors.total_amount ELSE 0 END)` — honor pegawai/guru internal yayasan.
  - **OUT** (*External*): `SUM(CASE WHEN pengajuan_honors.id_employee IS NULL OR UPPER(TRIM(COALESCE(emp.employment_status, ''))) IN ('PKS', 'PKH') THEN pengajuan_honors.total_amount ELSE 0 END)` — honor + uang transport pelatih/tenaga eksternal (termasuk bila terdaftar di tabel `employee` dengan ikatan kerja `PKS` atau `PKH` atau tidak menerima uang transport karena batasan 1x per hari).
  - **Total**: `SUM(total_amount)` = $In + Out$.
- **Pengurutan Kalender Akademik (Juli s/d Juni)**: Pengelompokan bulan dan sorting kolom bulan diurutkan secara tahun ajaran menggunakan ekspresi SQL:
  $$\text{CASE WHEN } (bulan + 0) \ge 7 \text{ THEN } (bulan + 0) - 6 \text{ ELSE } (bulan + 0) + 6 \text{ END ASC}$$
- **Filter Tahun Pelajaran Aktif**: Dilengkapi filter `tahun_pelajaran_id` dengan nilai *default* dari [`TahunPelajaran::getActive()`](../../../app/Models/TahunPelajaran.php). Subquery menyaring:
  - Bulan 7–12 (Juli–Desember) $\rightarrow$ `startYear` (tahun awal, misal 2026).
  - Bulan 1–6 (Januari–Juni) $\rightarrow$ `endYear` (tahun akhir, misal 2027).
- **Unpaginated Mode (`->paginated(false)`)**: Tabel dikonfigurasi tanpa paginasi datar agar seluruh baris agregasi unit dalam setiap bulan tampil utuh tanpa terpotong atau terbelah antar-halaman.

#### D.2. Rekapitulasi Per Orang (`RekapHonorPerOrangResource`)

- **Buku Kas Pembayaran Kasir**: Menyimpan entri pembayaran per orang per bulan lengkap dengan status pelunasan (`Belum Dibayar`, `Dibayar Sebagian`, `Lunas`, `Kelebihan Bayar`), nominal `dibayarkan`, dan `tanggal_dibayarkan`.
- **Penggabungan Lintas Unit & Lintas Sumber Data**: Satu baris rekap untuk orang yang sama dalam satu bulan, dengan akumulasi total honor dari semua unit terkait.
- **Kolom Dinamis**:
  - **Unit (`unit_list`)**: Menampilkan seluruh unit asal secara dinamis (contoh: `SMP, SMA`).
  - **IN / OUT**: Menampilkan badge kategori person:
    - **`IN`**: Pegawai/guru internal yayasan (`employment_status` bukan `PKS`/`PKH`).
    - **`OUT`**: Pelatih/tenaga eksternal (`pelatih_id`, `id_employee` null, atau `employment_status` bernilai `PKS`/`PKH`), terlepas dari apakah menerima transport atau tidak.
    - **`IN, OUT`**: Pegawai internal yang memiliki gabungan pengajuan internal dan pengajuan melatih luar dalam bulan yang sama.
- **Sorting Default**: Diurutkan secara alfabetis berdasarkan `nama` Ascending (`->defaultSort('nama', 'asc')`).
- **Filter**: Filter Nama, Bulan, Unit (multi-unit aware), IN / OUT, dan Status Pembayaran.
- **Fitur Merge Rekapitulasi (Penyatuan Record Akibat Typo/Perbedaan Penulisan Nama)**:
  - **Bulk Action (`Gabungkan Rekap Terpilih`)**: Pengguna peran `KEUANGAN` atau `SUPER_ADMIN` dapat mencentang 2 atau lebih baris rekapitulasi di tabel dan memilih rekap utama tujuan penggabungan.
  - **Row Action (`Gabungkan ke Rekap Lain`)**: Aksi per-baris pada rekap yang salah untuk langsung memilih rekap tujuan di periode bulan yang sama.
  - **Mekanisme Otomatis (`RekapHonorMerger`)**:
    - Memindahkan seluruh entri relasi `pengajuan_honors` ke rekap utama target dalam `DB::transaction`.
    - Auto-enrichment `id_employee`, `pelatih_id`, dan `id_organization` bila target masih kosong.
    - Mengakumulasikan pembayaran `dibayarkan` dan menggabungkan `catatan`.
    - Menghitung ulang `total_honor` target secara *real-time*.
    - Menghapus record duplikat lama dengan aman dan meng-invalidasi cache versi honor.
    - Menjamin proteksi lintas bulan (hanya record dalam bulan yang sama yang dapat digabungkan).

#### D.3. Cetak Laporan Rekap Honor (`CetakHonorController.php`)

- **Format Rekap**:
  1. **Per Individu**: Dikelompokkan per Nama Pegawai (UPPERCASE) + Bulan, menampilkan gabungan unit, kolom **IN / OUT**, rincian total honor, total transport, dan grand total.
  2. **Per Kegiatan**: Dikelompokkan per Event + Unit + Tanggal, menampilkan kolom **IN / OUT**, daftar penerima alfabetis, total fee, transport, dan grand total.
- **Default Filter Bulan Berdasarkan Cut-Off**: Parameter filter bulan secara default langsung mengarah ke bulan aktif berjalan sesuai perhitungan tanggal cutoff ([`Bulan::getTargetMonthForDate(now())`](../../../app/Enums/Bulan.php)).
- **Filter Status Approval (Pra-Approval Preview)**:
  - `all_active` (*Default*): Menampilkan data *Pending Keuangan* (`DIAPPROVE_KEPALA_UNIT`) dan *Approved Keuangan* (`DIAPPROVE_FINANCE`).
  - `approved_finance`: Hanya menampilkan data yang sudah disetujui Keuangan.
  - `pending_finance`: Hanya menampilkan pengajuan yang sedang menunggu persetujuan Keuangan.
- **Ekspor PDF Landscape**: Dilengkapi lembar pengesahan tanda tangan berlabel **`EXECUTIVE DIRECTOR`** dan header status laporan.

---

## 5. Integrasi Budget Phase & Guard Anti-Duplikasi

### 5.1 Penempatan Honor pada 5 Fase Anggaran
Honor yang telah berstatus `DIAPPROVE_FINANCE` dialokasikan ke dua fase sekaligus:
1. **Fase 3: Persiapan (Preparation)**:
   Tercatat sebagai dana keluar / pencairan riil yang dibayarkan ke pelatih/pegawai.
2. **Fase 5: Pelaporan (Reporting)**:
   Tercatat sebagai realisasi pertanggungjawaban final berbasis kehadiran/absensi riil tanpa memerlukan LPJ nota konvensional.

### 5.2 Resolusi Relasi Program Kerja untuk Ekskur
Karena `HonorEkskur` tidak berelasi ke `TanggalPelaksanaanKegiatan` (Event), alur pencocokan budget diarahkan langsung ke `ProgramKerja`:
- Jalur 1: `Ekstrakurikuler->id_program_kerja` (bila terisi langsung).
- Jalur 2 (*Fallback*): Pencocokan `id_organization` melalui model `ProkerIsEkskur`.

### 5.3 Guard Proteksi Over-Budget (`SisaBudgetHelper`)
- **`SisaBudgetHelper::getSisaBudgetHonorEkskur($prokerId)`**:
  Menghitung sisa plafon proker dengan memotong akumulasi Honor Ekskur terpakai dan pencairan umum pada pos terkait.
- **Form Resource Guard**: Input `fee` pada `HonorEkskurForm` divalidasi tidak boleh melebihi sisa budget proker.
- **Pencairan Umum Guard**: Pada `PengajuanPencairanAnggaranRelationManager`, opsi item budget dan nominal pengajuan divalidasi silang terhadap sisa budget honor yang berjalan.

### 5.4 Alokasi Transport Bentrok Tanggal Antar-Unit di BudgetStat (Adik Unit)
Pada perhitungan agregat anggaran dan dashboard statistik di [`BudgetStat.php`](../../../app/Utils/Budget/BudgetStat.php):
- Apabila seorang pelatih memiliki kehadiran di **beberapa unit berbeda pada tanggal yang sama**, biaya transport (1x per hari) dialokasikan ke budget **unit adik** (unit tingkat lebih rendah) dengan urutan hierarki:
  $$\text{TK / Daycare (Rank 1)} \prec \text{SD (Rank 2)} \prec \text{SMP (Rank 3)} \prec \text{SMA (Rank 4)}$$
- *Contoh:* Jika pelatih mengajar di TK dan SD pada tanggal yang sama, budget transport otomatis dibebankan ke pos anggaran **TK**, sedangkan **SD** hanya dibebankan biaya fee pertemuan.
- Logika ini diaplikasikan pada lapisan kalkulasi `BudgetStat::getHonorEkskurBudgetPhases` tanpa mengubah alur fisik record persetujuan Finance.

---

## 6. Sinkronisasi Tanggal Laporan (Cut-off)

Kolom `bulan` dan `tahun` pada `PengajuanHonor` **tidak statis**, melainkan dinamis bergantung pada kapan Kepala Unit melakukan *approve*.
Aturan `\App\Enums\Bulan::getTargetMonthForDate()` (Bulan Cut-off):
- Laporan yang diapprove Kepala Unit dari tanggal **14 bulan X** s.d. **13 bulan Y** akan masuk ke rekap pembayaran **Bulan Y**.
- *Fallback:* Jika belum diapprove KU, bulan mengikuti bulan input, atau tanggal eksekusi (tanggal acara).

---

## 7. Standardisasi Nama Huruf Kapital Semua (UPPERCASE)

Seluruh penulisan nama aktor, pelatih, dan pegawai pada ekosistem Laporan Honor **wajib menggunakan huruf kapital semua (*uppercase*)**:

| Lapisan Sistem | Komponen / File | Mekanisme & Penanganan |
|---|---|---|
| **Model Mutator** | `HonorNonEkskur` | Mutator `setNamaEmployeeAttribute`: `mb_strtoupper(trim($value), 'UTF-8')`. Pada hook `saved`, nama diteruskan dalam format kapital ke `PengajuanHonor`. |
| | `HonorEkskur` | Mutator `setGuruPendukungApiAttribute`: `mb_strtoupper(trim($value), 'UTF-8')`. Pada hook `saved`, nama diteruskan dalam format kapital ke `PengajuanHonor`. |
| | `HonorBinaPrestasiAkademik` & `HonorBinaPrestasiNonAkademik` | Mutator `setNamaPelatihAttribute`: `mb_strtoupper(trim($value), 'UTF-8')`. Pada hook `saved`, nama diteruskan dalam format kapital ke `PengajuanHonor`. |
| | `HonorPendalamanMateri` | Mutator `setNamaPelatihAttribute`: `mb_strtoupper(trim($value), 'UTF-8')`. Pada hook `saved`, nama diteruskan dalam format kapital ke `PengajuanHonor`. |
| | `PengajuanHonor` | Mutator `setNamaEmployeeAttribute` dan hook `saving` memastikan string tersimpan dalam huruf kapital. |
| | `RekapHonorPerOrang` | Mutator `setNamaAttribute`: `mb_strtoupper(trim($value), 'UTF-8')`. |
| **Form Input & UI** | `HonorNonEkskurForm` & `HonorNonEkskurRelationManager` | Pilihan employee dropdown memicu `afterStateUpdated` mengubah state ke kapital, dan input manual menggunakan `dehydrateStateUsing` ke kapital. |
| | `RekapHonorPerOrangForm` | Pilihan employee dropdown memicu `afterStateUpdated` mengubah state ke kapital, dan input manual menggunakan `dehydrateStateUsing` ke kapital. |
| **Rekapitulasi Finance** | `ApprovalHonorKeuangan` | Pencocokan dan pembuatan auto-rekap `firstOrCreate` (single & bulk approve) menyimpan field `'nama'` dalam huruf kapital. |
| **Cetak & Export** | `CetakHonorController` | Format *Per Individu* diurutkan berdasarkan `nama_employee` secara Ascending (`A -> Z`). Pada format *Per Kegiatan*, daftar penerima (`$penerimaList`) diurutkan secara alfabetis. |
| | `resources/views/pdf/rekap-honor.blade.php` | Kolom `nama_employee` dan `penerima_list` diformat `strtoupper(...)`. Lembar Persetujuan tanda tangan menggunakan jabatan **`EXECUTIVE DIRECTOR`**. |
| | `resources/views/cetak/rekap-honor.blade.php` | Kolom `nama_employee` dan `penerima_list` pada web preview diformat `strtoupper(...)`. |
| **Migrasi Data Production** | `2026_08_20_150000_capitalize_existing_honor_names.php` | Skrip data migration otomatis (`php artisan migrate`) untuk mengonversi data lama pada 6 tabel honor ke uppercase via `chunkById(200)`. |

---

## 7.1 Resolusi Nama Pelatih Majemuk & Eksternal (`CoachNameParser`)

**File Utama:** `app/Utils/Honor/CoachNameParser.php`  
**Command Remediasi Data:** `app/Console/Commands/FixMismatchedCoachHonorCommand.php` (`php artisan honor:fix-mismatched-coaches {--dry-run}`)

Pada data absensi yang ditarik dari WS-2 (*Ekskur*, *Bina Prestasi Akademik*, *Bina Prestasi Non-Akademik*, dan *Pendalaman Materi*), sering kali nama pelatih yang bertugas dikirim dalam format majemuk bersama nama vendor atau afiliasi tim. Contoh nyata:
- `"Bela Ardianti Simbolon - Tim Inovia Kosasih"`
- `"Maria Ika Anggraini - Tim Inovia Kosasih"`
- `"Coach Anton – Sanggar Merpati"`
- `"Budi Santoso (Pelatih Basket)"`

### A. Risiko False-Positive Substring Match
Sebelum perbaikan, pencocokan data pegawai ke tabel `employee` menggunakan logika substring longgar `stripos($guruNama, $e->nama) !== false`. Apabila nama vendor/tim mengandung nama salah satu pegawai yang terdaftar di master yayasan (misal pegawai bernama `"Inovia Kosasih"`), maka input pelatih eksternal seperti `"Maria Ika Anggraini - Tim Inovia Kosasih"` akan terdeteksi sebagai Inovia Kosasih, menimpa nama Maria Ika Anggraini, dan salah mengalirkan hak honornya ke rekening Inovia Kosasih.

### B. Mekanisme Resolusi Bertingkat (`CoachNameParser`)
Untuk mencegah false-positive tersebut, seluruh importer dan hook model honor menggunakan helper terpusat `CoachNameParser`:

1. **Pembersihan Nama Individu (`CoachNameParser::clean(?string $rawName): string`)**:
   - Memotong string pada delimiter tim/afiliasi umum: ` - `, ` – ` (en-dash), ` — ` (em-dash), dan tanda kurung buka `(`.
   - Mengembalikan nama individu pelatih yang bersih tanpa imbuhan tim (contoh: `"Bela Ardianti Simbolon"` dan `"Maria Ika Anggraini"`).
2. **Ekstraksi Nama Afiliasi Vendor (`CoachNameParser::extractAffiliation(?string $rawName): ?string`)**:
   - Mengekstrak nama tim di belakang tanda pemisah atau di dalam tanda kurung untuk keperluan log atau audit trail (contoh: `"Tim Inovia Kosasih"`).
3. **Pencocokan Pegawai Bertingkat (`CoachNameParser::findEmployee(...)`)**:
   - **Tingkat 1**: Pencocokan via `pelatih_id` terhadap `employee.employee_id`.
   - **Tingkat 2**: *Exact match* nama bersih (`cleanName`) terhadap `employee.nama` (case-insensitive & multibyte-safe).
   - **Tingkat 3**: *Exact match* string mentah (`rawName`) terhadap `employee.nama`.
   - **Tingkat 4**: *Substring match* **HANYA** dievaluasi terhadap nama bersih (`cleanName`), **BUKAN** terhadap `rawName`. Dengan demikian, nama tim seperti `"Inovia Kosasih"` tidak akan pernah mencocokkan pelatih eksternal Maria Ika Anggraini ke Inovia Kosasih.
   - Jika pelatih eksternal belum/tidak terdaftar di master pegawai, method mengembalikan `null` dengan aman (bukan false positive).
4. **Prinsip Audit Trail & Nama Rekap**:
   - String asli dari WS-2 (misal `"Maria Ika Anggraini - Tim Inovia Kosasih"`) **tetap dipertahankan** pada kolom fisik `guru_pendukung_api` / `nama_pelatih` sebagai jejak audit asal data API.
   - Kolom `nama_employee` pada `pengajuan_honors` dan kolom `nama` pada `rekap_honor_per_orangs` menggunakan nama bersih individu (contoh: `"MARIA IKA ANGGRAINI"`).
   - Di buku kas Keuangan (`RekapHonorPerOrang`), Maria Ika Anggraini tercatat sebagai baris tersendiri dengan status **OUT** (eksternal), sedangkan Bela Ardianti Simbolon dan Inovia Kosasih tetap memiliki akun masing-masing tanpa tercampur.

### C. Konsol Remediasi Data Historis
Untuk memperbaiki data masa lalu yang terlanjur terasosiasi salah sasaran ke Inovia Kosasih atau pelatih lain, disediakan perintah Artisan:
```bash
# Cek daftar data yang perlu diselaraskan tanpa mengubah database
php artisan honor:fix-mismatched-coaches --dry-run

# Eksekusi perbaikan database dan kalkulasi ulang rekapitulasi
php artisan honor:fix-mismatched-coaches
```
Perintah ini otomatis:
- Memeriksa ke-4 tabel honor (`honor`, `honor_bina_prestasi_akademik`, `honor_bina_prestasi_non_akademik`, `honor_pendalaman_materi`).
- Menyelaraskan `id_employee` ke ID yang benar atau `null`.
- Memperbarui `nama_employee` pada `pengajuan_honors`.
- Memindahkan relasi ke kartu `RekapHonorPerOrang` yang sesuai via `RekapHonorMatcher`.
- Menghitung ulang akumulasi `total_honor` pada rekap dan menghapus kartu rekap yang kosong.

---

## 7.2 Klasifikasi Pelatih: Internal vs Eksternal (IN / OUT) & Integrasi WS-2

Aplikasi menerapkan arsitektur terintegrasi (**Opsi B Terintegrasi**) untuk menentukan status **Internal (IN)** atau **Eksternal (OUT)** serta hak uang transport pelatih:

```
Payload Presensi WS-2 ──> 'pelatih.jenis' ('Internal'/'Eksternal')
                           │
                           ├──> Disimpan di Tabel Sumber (`honor`, `honor_bp...`, `honor_pm`)
                           │
                           └──> Diteruskan ke Kolom Terindeks `pengajuan_honors.jenis_pelatih`
                                 │
                                 ├──> RekapHonorPerOrang: getInOutAttribute()
                                 ├──> RekapHonorPerUnit: Aggregasi SQL in_amount & out_amount
                                 └──> CetakHonorController: Filter & grouping IN/OUT
```

### A. Format Payload Presensi WS-2
Payload dari WS-2 (*Ekskur*, *Bina Prestasi*, dan *Pendalaman Materi*) mengirimkan objek pelatih/guru dengan atribut `jenis` dan `transport`:
```json
"pelatih": {
  "id": "31a2f700-d7ca-4d94-83a0-8a212c7b30de",
  "nama_pelatih": "Yohanna Margaretha",
  "jenis": "Internal",
  "transport": false
}
```

### B. Hierarki Penentuan Status Internal vs Eksternal
1. **Prioritas Utama (Data WS-2)**:
   - Jika kolom `pengajuan_honors.jenis_pelatih` terisi:
     - `'Internal'` $\rightarrow$ **IN** (Internal Yayasan).
     - `'Eksternal'` $\rightarrow$ **OUT** (Eksternal).
2. **Fallback Otomatis (Data Master Pegawai Lokal)**:
   - Jika `jenis_pelatih` bernilai `null` (misalnya data historis atau kegiatan internal *Non-Ekskur*):
     - Jika `id_employee` kosong $\rightarrow$ **OUT**.
     - Jika `id_employee` terdaftar di tabel `employee`, evaluasi ikatan kerja:
       - Status ikatan kerja kontrak pihak luar: `employment_status IN ('PKS', 'PKH')` $\rightarrow$ **OUT**.
       - Status ikatan kerja yayasan lainnya $\rightarrow$ **IN**.
3. **Sentralisasi Logika pada Model `PengajuanHonor`**:
   - Disediakan method pembantu `$record->isEksternal(): bool` dan `$record->isInternal(): bool`.

### C. Hak Uang Transport
- Jika API WS-2 mengirimkan flag boolean eksplisit pada `pelatih.transport` / `guru.transport`, nilai tersebut **dihormati sepenuhnya**.
- Jika flag transport tidak dikirim oleh API (`null`), sistem menerapkan fallback cerdas:
  - Pelatih berstatus **Internal** tidak menerima transport (`transport = false`).
  - Pelatih berstatus **Eksternal** berhak menerima transport (`transport = true`, tetap tunduk pada aturan maksimal 1x per hari per tanggal di seluruh unit).

---

## 7.3 Cetak & Rekapitulasi Laporan Honor (Web Preview & PDF)

**Controller:** `app/Http/Controllers/Cetak/CetakHonorController.php`  
**Web View:** `resources/views/cetak/rekap-honor.blade.php` (`GET /honor/cetak-rekap`)  
**PDF View:** `resources/views/pdf/rekap-honor.blade.php` (`GET /honor/cetak-rekap?cetak=pdf`)  

Modul ini menyediakan sarana pratinjau interaktif berbasis web serta pencetakan dokumen resmi PDF rekapitulasi honor Yayasan Santo Yakobus (Landscape A4).

### Parameter Filter yang Didukung
1. **Format Rekap (`format`)**:
   - `per-kegiatan`: Mengelompokkan baris berdasarkan kegiatan, unit, dan tanggal. Menampilkan daftar penerima, jumlah orang, total honor, transport, dan grand total.
   - `per-individu`: Mengagregasi seluruh honor per pegawai/pelatih dalam satu baris (termasuk bila mengajar lintas unit), menampilkan daftar kegiatan, total honor, transport, dan grand total.
2. **Unit / Divisi (`organization`)**:
   - Pilihan unit organisasi spesifik atau `all` (dibatasi oleh RBAC; role non-manajerial hanya dapat melihat unit miliknya).
3. **Bulan (`bulan`)**:
   - Pilihan bulan cut-off pembayaran (1 s.d. 12) atau `all`.
4. **Status Approval (`status`)**:
   - `all_active`: Mengikutsertakan honor yang telah diapprove Kepala Unit (pending finance) dan yang sudah disetujui Finance.
   - `approved_finance`: Hanya menampilkan honor yang telah disetujui penuh oleh Keuangan.
   - `pending_finance`: Hanya menampilkan honor yang sedang menunggu persetujuan Keuangan.
5. **Kategori IN / OUT (`in_out`)**:
   - `all`: Menampilkan seluruh kategori (IN & OUT).
   - `IN`: Hanya pegawai/pelatih berstatus internal.
   - `OUT`: Hanya pegawai/pelatih berstatus eksternal.
6. **Tipe / Sumber Data (`source`)**:
   - `all`: Semua tipe/sumber kegiatan.
   - `Non-Ekskur`: Kegiatan internal unit / non-ekskur.
   - `Ekskur`: Ekstrakurikuler hasil integrasi WS-2.
   - `Bina Prestasi Akademik`: Pembinaan prestasi akademik hasil integrasi WS-2.
   - `Bina Prestasi Non-Akademik`: Pembinaan prestasi non-akademik hasil integrasi WS-2.
   - `Pendalaman Materi`: Pendalaman materi hasil integrasi WS-2.

---

## 8. Model & Relasi

### Pemilihan fee saat impor WS-2

Impor laporan Ekskur, Bina Prestasi Akademik, Bina Prestasi Non-Akademik, dan Pendalaman Materi menggunakan `pelatih.is_alternate` atau `guru.is_alternate` untuk Pendalaman Materi. Jika bernilai `true`, seluruh pertemuan orang tersebut memakai `fee_alternate` pada master kegiatan dan unit; jika `false` atau field tidak dikirim, digunakan `fee_pertemuan`. Nilai `is_alternate` di detail pertemuan tidak menggantikan nilai pelatih/guru. Fee alternate Rp0 tetap dipakai bila itulah nilai master; nilai alternate yang tidak tersedia atau flag non-boolean menyebabkan impor ditolak.

Fee terpilih disimpan pada honor per pertemuan dan disinkronkan ke `PengajuanHonor`, yang menghitung total beserta transport. Alur impor biasa dan fix data memakai aturan yang sama, dengan perlindungan status Finance dan pembayaran yang sudah berlaku. Perubahan master tidak otomatis mengubah honor yang sudah diimpor; nominal diperbarui mengikuti aturan saat data ditarik kembali.

Status pelatih/guru `is_alternate` disimpan pada pengajuan honor ketika laporan diproses. Pada Approval Honor Keuangan, nama ditampilkan dengan akhiran `(pengganti)` hanya untuk status `true`. Laporan lama yang statusnya belum tersimpan tetap tidak diberi label sampai diproses ulang sesuai perlindungan status dan pembayaran; nominal fee tidak digunakan untuk menebak status.

- **`HonorNonEkskur` (Tabel: `rincian_honor`)**: Riwayat data riil per-kegiatan internal (FK: `id_tanggal_pelaksanaan_kegiatan`, `id_anggaran_program_kerja`). Tidak menggunakan `monitoring_id`.
- **`HonorEkskur` (Tabel: `honor`)**: Riwayat kegiatan ekskul hasil tarikan eksternal WS-2 (FK: `id_program_kerja`, `id_organization`, `monitoring_id`, `pelatih_id`).
- **`HonorBinaPrestasiAkademik` & `HonorBinaPrestasiNonAkademik`**: Riwayat kegiatan bina prestasi hasil tarikan WS-2 (FK: `id_organization`, `monitoring_id`, `pelatih_id`).
- **`HonorPendalamanMateri` (Tabel: `honor_pendalaman_materi`)**: Riwayat kegiatan pengajar/guru Pendalaman Materi hasil tarikan WS-2 (FK: `id_organization`, `monitoring_id`, `pelatih_id`, `pm_id`, `pm_kelas_id`).
- **`MasterFeePendalamanMateri` (Tabel: `master_fee_pendalaman_materi`)**: Master tarif dan mata pelajaran/program Pendalaman Materi per unit organisasi hasil sinkronisasi dari WS-2 (`GET /master-pm`).
- **`HonorBimbinganKhusus` (Tabel: `honor_bimbingan_khusus`)**: Riwayat kegiatan guru Bimbingan Khusus hasil tarikan WS-2 (`GET /laporan-kehadiran-guru-binsus`; FK: `id_organization`, `monitoring_id`, `pelatih_id`, `binsus_id`, `binsus_kelas_id`). Halaman laporan `LaporanHonorBimbinganKhusus` menarik dan menyinkronkan data sumber ini; halaman ini tidak memiliki filter tahun ajaran.
- **`MasterFeeBimbinganKhusus` (Tabel: `master_fee_bimbingan_khusus`)**: Master tarif Bimbingan Khusus per `binsus_id` dan unit organisasi hasil sinkronisasi dari WS-2 (`GET /master-binsus`).
- **Karakteristik `monitoring_id`**: Berfungsi sebagai *Presensi ID / Sesi Pertemuan* (non-unique) yang dapat diasosiasikan ke beberapa baris pelatih sekaligus, diidentifikasi secara presisi melalui kombinasi `monitoring_id` + `pelatih_id`.
- **`ProkerIsEkskur`**: Jembatan penanda Program Kerja yang mengelola kegiatan ekstrakurikuler.
- **`Ekstrakurikuler`**: Master data ekskul lokal dengan rate `fee_pertemuan`.
- **`PengajuanHonor`**: Model *Polymorphic* sentral (`honorable_id`, `honorable_type`) yang mengelola *state machine* persetujuan, kalkulasi `total_amount`, dan stempel waktu *approval*.
- **`RekapHonorPerOrang`**: *Parent aggregator* untuk pengumpulan total pembayaran per-pegawai, per-unit, per-bulan.
- **`SisaBudgetHelper`**: Mesin kalkulasi guard saldo dan sisa pagu honor.
- **`LpjBudgetHelper`**: Mesin kalkulasi pelaporan dan integrasi honor fase persiapan & pelaporan.

---

## 9. Notifikasi & Alert Terkait

- **`NotificationRejectedHonor.php` (Livewire)**: Indikator *dropdown* (bel) di header khusus role `PIC_EVENT` bila ada laporan honor (Non-Ekskur) yang berstatus `DIREJECT_KEPALA_UNIT` atau `DIREJECT_FINANCE`. Klik notif → diarahkan ke halaman detail honor event terkait.
