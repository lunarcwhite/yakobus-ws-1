# Alur Pengajuan Anggaran Tambahan (Fase Persiapan)

> Dokumentasi resmi alur **Pengajuan Anggaran Tambahan**: mekanisme pengajuan penambahan anggaran di luar pagu/rincian proposal perencanaan awal yang terjadi pada **Fase Persiapan** (*Preparation Phase*). Alur ini memiliki jenjang persetujuan bertingkat hingga **Executive Director (ED)**, otomatisasi penyesuaian plafon unit bila melampaui toleransi stretch limit ($>105\%$), otomatisasi pembentukan pencairan dana berstatus `DIAPPROVE_FINANCE`, hingga sinkronisasi otomatis (*auto-sync*) ke realisasi belanja LPJ untuk transaksi bertipe transfer.

---

## 1. Konteks & Prinsip Bisnis

### Latar Belakang
Pada kondisi operasional lapangan tertentu, panitia atau PIC event sering kali menghadapi kenaikan harga tak terduga, kebutuhan logistik mendesak, atau komponen biaya baru yang belum dianggarkan pada proposal awal (*Fase Perencanaan*). 
Sebelum fitur ini dibuat, penambahan anggaran hanya bisa dilakukan dengan merevisi proposal perencanaan (yang sangat memakan waktu dan berisiko merusak histori perencanaan). 

Dengan modul **Pengajuan Anggaran Tambahan**:
1. **Fase Perencanaan Tetap Murni**: Proposal awal yang telah disetujui di Fase Perencanaan tidak diubah sedikit pun.
2. **Fleksibilitas Pemilihan Item**: PIC tidak terkunci pada budget line proposal lama, melainkan dapat memilih item pengeluaran langsung dari data master [`ItemAnggaran`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/ItemAnggaran.php).
3. **Wewenang Tingkat Tinggi**: Karena berada di luar proposal yang disepakati, persetujuan harus melalui verifikasi bertingkat: **Kepala Unit** kemudian disahkan oleh **Executive Director (ED / PLH)**.
4. **Otorisasi Tunggal Keuangan**: Persetujuan ED secara otomatis mengikat dan mengesahkan persetujuan Keuangan (`DIAPPROVE_FINANCE`), sehingga tim Finance/Kasir dapat langsung memproses pembayaran tanpa antrean persetujuan finance ulang.

---

### Tabel Perbandingan: Pencairan Reguler vs Anggaran Tambahan

| Parameter | Pencairan Reguler (Proposal) | Pengajuan Anggaran Tambahan |
|---|---|---|
| **Fase Siklus** | Fase Persiapan | Fase Persiapan |
| **Sumber Item Anggaran** | Rincian baris proposal perencanaan (`anggaran_program_kerjas` fase planning) | Dipilih langsung dari master [`ItemAnggaran`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/ItemAnggaran.php) |
| **Batasan Nominal** | Terbatas pada sisa alokasi proposal event | Bebas sesuai kebutuhan, namun mengurangi sisa pagu unit organisasi |
| **Alur Persetujuan** | PIC $\rightarrow$ Finance/Kasir (langsung verifikasi pencairan) | PIC $\rightarrow$ Kepala Unit $\rightarrow$ Executive Director (ED) |
| **Dampak Plafon Unit** | Sudah diperhitungkan sejak proposal disetujui | Jika total alokasi unit $>105\%$ baseline, otomatis menaikkan plafon baseline unit |
| **Status Hasil Approval** | `DIAPPROVE_FINANCE` oleh Finance | Dibuatkan pencairan berstatus `DIAPPROVE_FINANCE` otomatis oleh sistem saat ED Approve |
| **Lokasi Menu Form** | Tab *Pencairan Anggaran* pada halaman Event | Tab *Pengajuan Anggaran Tambahan* pada halaman Event |
| **Lokasi Menu Approval** | Menu *Approval Pencairan* / *Approval Event* | Menu khusus *Approval Anggaran Tambahan* |

---

## 2. Diagram Alur End-to-End

```mermaid
flowchart TD
    subgraph PIC["1. Tahap Pengajuan (PIC Event)"]
        A["Buka View Event (Fase Persiapan)<br/><small>Tab: Pengajuan Anggaran Tambahan</small>"]
        B["Klik Tambah Anggaran Tambahan<br/><small>Pilih Item Master, Tanggal Butuh, Metode</small>"]
        C{"Validasi SLA Hari Kerja<br/><small>Ambil Tunai <= 1M: 3 HK<br/>Ambil Tunai > 1M: 7 HK<br/>Transfer: 1 HK</small>"}
        D["Draft Pengajuan (PENDING)"]
        E["Aksi: Ajukan ke Kepala Unit"]
    end

    subgraph KU["2. Tahap Review Kepala Unit"]
        F["Menu: Approval Anggaran Tambahan<br/><small>Tab: Review Kepala Unit</small>"]
        G{"Keputusan Kepala Unit"}
        H["Tolak Pengajuan<br/><small>Input Alasan Penolakan</small>"]
        I["Setujui & Teruskan ke ED<br/><small>Status: DIAJUKAN_KE_EXECUTIVE_DIRECTOR</small>"]
    end

    subgraph ED["3. Tahap Persetujuan Final (Executive Director)"]
        J["Menu: Approval Anggaran Tambahan<br/><small>Tab: Review ED</small>"]
        K{"Keputusan ED"}
        L["Tolak Pengajuan<br/><small>Input Alasan Penolakan</small>"]
        M["Setujui Pengajuan (Approve ED)"]
    end

    subgraph AUTO["4. Otomatisasi Sistem (Database Transaction)"]
        N{"Total Anggaran Unit > 105% Baseline?"}
        O["Atomik Kenaikan Plafon Baseline<br/><small>anggaran_organization += totalNominal</small>"]
        P["Generate AnggaranProgramKerja<br/><small>input_phase = 'Preparation'</small>"]
        Q["Generate PengajuanPencairanAnggaran<br/><small>status = DIAPPROVE_FINANCE</small>"]
        R{"Tipe Pembayaran Transfer?"}
        S["Generate Child Data Transfer<br/><small>if_jenis_pengajuan_...is_transfers</small>"]
        T["Auto-Sync ke Realisasi LPJ<br/><small>LpjBudgetHelper::syncTransferToRealisasi</small>"]
    end

    subgraph FIN["5. Tahap Eksekusi Dana (Keuangan / Kasir)"]
        U["Kasir / Keuangan: Siap Cair Tunai<br/><small>Menu Pengambilan Dana</small>"]
        V["Finance: Siap Eksekusi Bank<br/><small>Menu Transfer Pengajuan</small>"]
    end

    A --> B
    B --> C
    C -->|Gagal SLA| B
    C -->|Lolos SLA| D
    D --> E
    E --> F
    F --> G
    G -->|Reject| H
    H -->|"Notifikasi Revisi ke PIC"| D
    G -->|Approve| I
    I --> J
    J --> K
    K -->|Reject| L
    L -->|"Notifikasi Revisi ke PIC"| D
    K -->|Approve| M

    M --> N
    N -->|Ya| O --> P
    N -->|Tidak| P
    P --> Q
    Q --> R
    R -->|Transfer| S --> T --> V
    R -->|Cash| U
```

---

## 3. Matriks Peran & Hak Akses (RBAC)

| Peran (Role) | Hak Akses & Aksi pada Modul |
|---|---|
| **PIC / Pengaju** | • Membuat draft pengajuan anggaran tambahan pada event yang ditugaskan.<br/>• Memilih rincian dari master `ItemAnggaran` dan mengunggah informasi transfer.<br/>• Melakukan aksi `Ajukan ke Kepala Unit` (jika memenuhi batas SLA).<br/>• Menerima notifikasi penolakan beserta alasan perbaikan jika ditolak. |
| **KEPALA_UNIT** | • Melihat daftar pengajuan yang masuk dari unit organisasinya (terisolasi via Anti-IDOR).<br/>• Menelaah kewajaran alasan dan nominal anggaran tambahan.<br/>• Melakukan aksi `Setujui & Teruskan ke ED` atau `Tolak` (wajib menyertakan alasan). |
| **EXECUTIVE_DIRECTOR (PLH)** | • Melihat daftar pengajuan yang telah lolos verifikasi Kepala Unit dari seluruh unit.<br/>• Memberikan keputusan final: `Setujui (Approve ED)` atau `Tolak`.<br/>• Otomatis mengeksekusi kenaikan plafon jika anggaran unit melampaui stretch limit. |
| **KEUANGAN** | • Memantau pencairan yang terbentuk dari anggaran tambahan yang telah disetujui ED.<br/>• Memproses pembayaran tunai di kasir atau pembayaran transfer bank di menu transfer. |
| **SUPER_ADMIN** | • Memiliki akses bypass penuh ke seluruh tab, aksi persetujuan, dan monitoring lintas unit. |

---

## 4. Aturan Validasi Ketat Batas Waktu Pengajuan (SLA Hari Kerja)

Untuk menjamin kelancaran operasional kasir dan ketersediaan likuiditas bank yayasan, pengajuan anggaran tambahan menerapkan perhitungan hari kerja ketat via [`AnggaranTambahanHelper::validateTanggalDibutuhkan()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Budget/AnggaranTambahanHelper.php):

### Ketentuan Hari Kerja
* **Hari Kerja Aktif**: Senin sampai Jumat.
* **Hari Non-Kerja**: Sabtu dan Minggu diabaikan dari perhitungan.
* **Hari Libur Nasional**: Dihitung dan diabaikan secara dinamis melalui data master [`HariLiburHelper`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/HariLiburHelper.php).

### Matriks Batas Waktu (Lead Time)
$$\text{Hari Kerja Tersedia} = \text{HitungHariKerja}(\text{Hari Ini}, \text{Tanggal Dibutuhkan})$$

| Metode Pencairan | Batasan Nominal | Minimal Hari Kerja |
|---|---|:---:|
| **Transfer** | Nominal Berapapun | **$\ge 1$ Hari Kerja** |
| **Cash (Ambil Tunai)** | $\le \text{Rp } 1.000.000$ | **$\ge 3$ Hari Kerja** |
| **Cash (Ambil Tunai)** | $> \text{Rp } 1.000.000$ | **$\ge 7$ Hari Kerja** |

> [!WARNING]
> Tombol submit ke Kepala Unit akan **terkunci / menampilkan pesan validasi error** jika tanggal yang dipilih oleh PIC tidak memenuhi batas minimum hari kerja di atas.

---

## 5. Logika Penyesuaian Plafon Unit (Plafon Guard)

Sesuai regulasi yayasan, anggaran unit memiliki baseline alokasi tahunan dengan batas toleransi kelonggaran (*stretch limit*) maksimal **$5\%$**:

$$\text{Batas Stretch Limit} = \text{Baseline Plafon Unit} \times 105\%$$

### Skenario Evaluasi saat ED Menyetujui:
1. **Dalam Batas Plafon ($\text{Total Anggaran Baru} \le \text{Batas Stretch}$)**:
   * Plafon unit tidak diubah.
   * Tambahan anggaran langsung mengurangi sisa alokasi unit berjalan.
2. **Melampaui Batas Plafon ($\text{Total Anggaran Baru} > \text{Batas Stretch}$)**:
   * Karena telah ditinjau dan disetujui langsung oleh Executive Director, sistem melakukan penyesuaian otomatis:
     $$\text{Baseline Plafon Baru} = \text{Baseline Plafon Lama} + \text{Nominal Anggaran Tambahan}$$
   * Cache kalkulasi anggaran unit ([`UnitBudgetCalculationHelper`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Budget/UnitBudgetCalculationHelper.php)) di-flush secara atomik agar tidak terjadi error batas defisit (*hard-limit block*).

---

## 6. Otomatisasi Generate Pencairan & Sinkronisasi LPJ

Saat status pengajuan menjadi `DIAPPROVE_EXECUTIVE_DIRECTOR`:

### 1. Pembentukan Baris Anggaran (`anggaran_program_kerjas`)
* Menghasilkan record anggaran baru dengan atribut:
  * `input_phase` = `'Preparation'` (sehingga proposal fase perencanaan tetap murni).
  * `keterangan` = `"[Anggaran Tambahan] " + keterangan_pic`.
  * `id_item_anggaran` = sesuai item master yang dipilih.

### 2. Pembentukan Pencairan Dana (`pengajuan_pencairan_anggarans`)
* Menghasilkan record pencairan dana dengan atribut:
  * `status_approval` = `DIAPPROVE_FINANCE` (karena approval ED otomatis mengesahkan approval finance).
  * Terhubung dengan rincian item pencairan (`rincian_item_pencairan_anggarans`).

### 3. Khusus Metode Transfer: Auto-Sync ke LPJ
* Menghasilkan entri detail rekening pada `if_jenis_pengajuan_pencairan_anggaran_is_transfers`.
* Sistem memanggil `LpjBudgetHelper::syncTransferToRealisasi($pencairan)`:
  * Rincian belanja transfer **langsung tercatat sebagai `RealisasiAnggaran`** pada modul LPJ kegiatan terkait.
  * PIC **tidak perlu lagi menginput ulang** nota/invoice transfer saat menyusun LPJ di akhir kegiatan.

---

## 7. Model Database & Struktur Tabel

Modul ini didukung oleh 3 tabel database utama:

### 1. `pengajuan_anggaran_tambahans`
Menyimpan header pengajuan anggaran tambahan.
* `id`: Primary key.
* `id_tanggal_pelaksanaan_kegiatan`: Foreign key ke event kegiatan.
* `id_tgl_frekuensi`: Foreign key ke sesi/periode jadwal kegiatan.
* `id_pengajuan_pencairan_anggaran`: Foreign key ke pencairan yang digenerate (nullable sebelum disetujui ED).
* `nomor_pengajuan`: Format otomatis `AT/{TAHUN}/{BULAN}/{ID}`.
* `status_approval`: Enum [`StatusApprovalAnggaranTambahan`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Enums/StatusApprovalAnggaranTambahan.php).
* `jenis_pencairan_anggaran`: `'Cash'` atau `'Transfer Langsung'`.
* `tanggal_dibutuhkan`: Tanggal dana harus siap.
* `total_nominal`: Akumulasi total nominal rincian item.
* `keterangan_kebutuhan`: Alasan pengajuan penambahan anggaran.
* `alasan_reject`: Catatan penolakan jika ditolak oleh KU atau ED.
* `created_by`: ID pengguna pengaju (PIC).
* `submitted_at`, `approved_kepala_unit_at`, `approved_ed_at`, `rejected_at`.

### 2. `rincian_pengajuan_anggaran_tambahans`
Menyimpan rincian item kebutuhan.
* `id_pengajuan_anggaran_tambahan`: FK ke header pengajuan.
* `id_item_anggaran`: FK ke master item anggaran yayasan.
* `id_anggaran_program_kerja`: FK ke baris anggaran proker yang dibentuk saat disetujui ED.
* `keterangan`: Spesifikasi kebutuhan/barang.
* `jumlah_pengajuan`: Nominal biaya pengajuan.

### 3. `pengajuan_anggaran_tambahan_transfers`
Menyimpan data rekening jika metode yang dipilih adalah Transfer.
* `id_pengajuan_anggaran_tambahan`: FK ke header pengajuan.
* `nama_bank`, `atas_nama`, `no_rekening`.
* `invoice_pembayaran`: Path file dokumen penagihan/invoice/rekening.

---

## 8. Panduan Penggunaan Antarmuka (User Manual)

### A. Untuk PIC Event (Pengajuan Anggaran Tambahan)
1. Masuk ke menu **Event** $\rightarrow$ buka event yang sedang berada di **Fase Persiapan**.
2. Masuk ke halaman **Detail / Pencairan Dana Event**.
3. Pilih tab **Pengajuan Anggaran Tambahan**.
4. Klik tombol **Tambah Anggaran Tambahan**.
5. Isi formulir:
   * **Tanggal Dibutuhkan**: Pilih tanggal sesuai batas SLA (sistem menampilkan panduan hari kerja secara live).
   * **Alasan Kebutuhan**: Jelaskan urgensi penambahan dana.
   * **Rincian Item Anggaran**: Pilih item dari Master Data Anggaran, isi keterangan dan nominal pengajuan.
   * **Metode Pencairan**:
     * Pilih **Cash** jika ingin mengambil fisik tunai di kasir.
     * Pilih **Transfer** jika pembayaran langsung ke rekening pihak ketiga/vendor (wajib melengkapi Nama Bank, Atas Nama, No Rekening, dan upload Invoice).
6. Simpan draft. Pada tabel daftar pengajuan, klik tombol aksi **Ajukan ke Kepala Unit**.

### B. Untuk Kepala Unit (Verifikasi Unit)
1. Buka menu **Approval Pengajuan** $\rightarrow$ **Approval Anggaran Tambahan**.
2. Tab default **Review Kepala Unit** akan menampilkan daftar pengajuan yang menanti verifikasi.
3. Klik aksi **Review & Tindakan** untuk melihat ringkasan event, rincian biaya, dan info transfer.
4. Pilih tindakan:
   * **Setujui & Teruskan ke ED**: Pengajuan diteruskan ke Executive Director.
   * **Tolak Pengajuan**: Masukkan alasan penolakan agar PIC dapat merevisi pengajuan.

### C. Untuk Executive Director (Persetujuan Final)
1. Buka menu **Approval Pengajuan** $\rightarrow$ **Approval Anggaran Tambahan**.
2. Pilih tab **Review ED** (atau buka langsung dari notifikasi lonceng topbar).
3. Telaah justifikasi anggaran dan total nominal.
4. Pilih tindakan:
   * **Setujui Pengajuan (Approve ED)**: Sistem otomatis memvalidasi plafon unit, membentuk baris anggaran baru, dan menerbitkan instruksi pencairan dana ke Keuangan.
   * **Tolak Pengajuan**: Pengajuan dibatalkan dan PIC mendapatkan notifikasi alasan penolakan.

### D. Untuk Tim Keuangan / Kasir (Pencairan Dana)
1. Pencairan yang bersumber dari anggaran tambahan otomatis masuk ke sistem:
   * **Jika Cash**: Masuk ke menu **Pengambilan Dana** dengan status *Approved*. Kasir menyerahkan dana tunai pada tanggal dibutuhkan.
   * **Jika Transfer**: Masuk ke menu **Transfer Pengajuan**. Finance melakukan transfer via internet banking dan mengunggah bukti transfer. Realisasi LPJ akan tersinkronisasi otomatis.

---

## 9. Integrasi Notifikasi Terpadu (Drawer Topbar)

Modul ini terhubung ke [`NotificationHubService`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Services/Notification/NotificationHubService.php) dan [`UnifiedNotificationCenter`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Livewire/Topbar/UnifiedNotificationCenter.php):

1. **Badge Counter Navigasi**: Menu sidebar menampilkan angka *badge* sesuai peran aktif:
   * Kepala Unit: Jumlah pengajuan berstatus `DIAJUKAN_KE_KEPALA_UNIT` di unitnya.
   * Executive Director: Jumlah pengajuan berstatus `DIAJUKAN_KE_EXECUTIVE_DIRECTOR`.
2. **Tab Approval (Lonceng Topbar)**:
   * Item alert kuning untuk Kepala Unit: *"Menunggu Approval KU"*.
   * Item alert merah untuk Executive Director: *"Eskalasi ke ED"*.
3. **Tab Revisi / Penolakan (Lonceng Topbar)**:
   * Muncul bagi PIC pengaju jika pengajuan ditolak oleh KU atau ED, menampilkan cuplikan alasan penolakan dan link langsung ke halaman event terkait.
