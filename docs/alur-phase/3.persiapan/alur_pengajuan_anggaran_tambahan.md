# Alur Pengajuan Anggaran Tambahan (Fase Persiapan)

> Dokumentasi resmi alur **Pengajuan Anggaran Tambahan**: mekanisme pengajuan penambahan anggaran di luar pagu/rincian proposal perencanaan awal yang terjadi pada **Fase Persiapan** (*Preparation Phase*). Alur ini memiliki jenjang persetujuan bertingkat hingga **Executive Director (ED)**, otomatisasi penyesuaian plafon unit bila melampaui toleransi stretch limit ($>105\%$), otomatisasi pembentukan antrean pencairan dana berstatus `DIAJUKAN_KE_FINANCE` pada tab khusus **"Anggaran Tambahan"**, penugasan nomor Cek (**Group Cek**) oleh Finance untuk tipe Cash, hingga sinkronisasi otomatis (*auto-sync*) ke realisasi belanja LPJ untuk transaksi bertipe transfer pasca persetujuan Finance.

---

## 1. Konteks & Prinsip Bisnis

### Latar Belakang
Pada kondisi operasional lapangan tertentu, panitia atau PIC event sering kali menghadapi kenaikan harga tak terduga, kebutuhan logistik mendesak, atau komponen biaya baru yang belum dianggarkan pada proposal awal (*Fase Perencanaan*). 
Sebelum fitur ini dibuat, penambahan anggaran hanya bisa dilakukan dengan merevisi proposal perencanaan (yang sangat memakan waktu dan berisiko merusak histori perencanaan). 

Dengan modul **Pengajuan Anggaran Tambahan**:
1. **Fase Perencanaan Tetap Murni**: Proposal awal yang telah disetujui di Fase Perencanaan tidak diubah sedikit pun.
2. **Fleksibilitas Pemilihan Item**: PIC tidak terkunci pada budget line proposal lama, melainkan dapat memilih item pengeluaran langsung dari data master [`ItemAnggaran`](../../../app/Models/ItemAnggaran.php).
3. **Wewenang Tingkat Tinggi**: Karena berada di luar proposal yang disepakati, persetujuan harus melalui verifikasi bertingkat: **Kepala Unit** kemudian disahkan oleh **Executive Director (ED / PLH)**.
4. **Verifikasi Keuangan & Tata Kelola Cek (Group Cek)**: Persetujuan ED menghasilkan record pencairan dengan status `DIAJUKAN_KE_FINANCE` yang terisolasi di tab khusus **"Anggaran Tambahan"** pada modul Pengajuan Pencairan. Tim Finance kemudian melakukan approval:
   - Jika **Cash**: Memasukkan pengajuan ke nomor lembar Cek (**Group Cek** — Buat Baru atau Pilih Existing) agar tertib administrasi perbankan sebelum dana diambil.
   - Jika **Transfer**: Mengisi Bank Sumber dan tanggal pembayaran, yang selanjutnya memicu auto-sync ke Realisasi LPJ.

---

### Tabel Perbandingan: Pencairan Reguler vs Anggaran Tambahan

| Parameter | Pencairan Reguler (Proposal) | Pengajuan Anggaran Tambahan |
|---|---|---|
| **Fase Siklus** | Fase Persiapan | Fase Persiapan |
| **Sumber Item Anggaran** | Rincian baris proposal perencanaan (`anggaran_program_kerjas` fase planning) | Dipilih langsung dari master [`ItemAnggaran`](../../../app/Models/ItemAnggaran.php) |
| **Batasan Nominal** | Terbatas pada sisa alokasi proposal event | Bebas sesuai kebutuhan, namun mengurangi sisa pagu unit organisasi |
| **Alur Persetujuan** | PIC $\rightarrow$ Finance (langsung verifikasi pencairan) | PIC $\rightarrow$ Kepala Unit $\rightarrow$ Executive Director (ED) $\rightarrow$ Finance |
| **Dampak Plafon Unit** | Sudah diperhitungkan sejak proposal disetujui | Jika total alokasi unit $>105\%$ baseline, otomatis menaikkan plafon baseline unit |
| **Status Hasil Approval ED** | *Tidak melewati approval ED* | Dibuatkan pencairan berstatus `DIAJUKAN_KE_FINANCE` di tab *Anggaran Tambahan* |
| **Persetujuan Finance & Group Cek** | Finance approve di tab Cash / Transfer | Finance approve di tab *Anggaran Tambahan* (Cash wajib pilih/buat Group Cek) |
| **Lokasi Menu Form** | Tab *Pencairan Anggaran* pada halaman Event | Tab *Pengajuan Anggaran Tambahan* pada halaman Event |
| **Lokasi Menu Approval** | Menu *Pengajuan Pencairan Anggaran* | Menu *Approval Anggaran Tambahan* (KU & ED) dilanjutkan ke *Pengajuan Pencairan Anggaran* (Finance) |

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

    subgraph AUTO["4. Otomatisasi Sistem Pasca Approval ED"]
        N{"Total Anggaran Unit > 105% Baseline?"}
        O["Atomik Kenaikan Plafon Baseline<br/><small>anggaran_organization += totalNominal</small>"]
        P["Generate AnggaranProgramKerja<br/><small>input_phase = 'Preparation'</small>"]
        Q["Generate PengajuanPencairanAnggaran<br/><small>status = DIAJUKAN_KE_FINANCE</small>"]
        R["Generate Child Data Transfer<br/><small>if_jenis_pengajuan_...is_transfers (jika transfer)</small>"]
    end

    subgraph FIN["5. Tahap Approval Finance & Grouping Cek"]
        S["Menu: Pengajuan Pencairan Anggaran<br/><small>Tab Khusus: Anggaran Tambahan</small>"]
        T{"Jenis Pencairan?"}
        U["Modal Opsi Group Cek<br/><small>Buat Baru / Pilih Cek Existing</small>"]
        V["Modal Bank Transfer<br/><small>Pilih Bank Sumber & Tanggal Bayar</small>"]
        W["Status: DIAPPROVE_FINANCE<br/><small>Tersimpan dengan id_group_cek</small>"]
        X["Status: DIAPPROVE_FINANCE<br/><small>Auto-Sync RealisasiAnggaran LPJ</small>"]
        Y["Kasir: Siap Pengambilan Dana Cek Tunai"]
        Z["Finance: Siap Eksekusi Bank"]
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
    R --> S
    S --> T
    T -->|Cash| U --> W --> Y
    T -->|Transfer| V --> X --> Z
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

Untuk menjamin kelancaran operasional kasir dan ketersediaan likuiditas bank yayasan, pengajuan anggaran tambahan menerapkan perhitungan hari kerja ketat via [`AnggaranTambahanHelper::validateTanggalDibutuhkan()`](../../../app/Utils/Budget/AnggaranTambahanHelper.php):

### Ketentuan Hari Kerja
* **Hari Kerja Aktif**: Senin sampai Jumat.
* **Hari Non-Kerja**: Sabtu dan Minggu diabaikan dari perhitungan.
* **Hari Libur Nasional**: Dihitung dan diabaikan secara dinamis melalui data master [`ApprovalDeadlineHelper::getHolidayDates()`](../../../app/Utils/Event/ApprovalDeadlineHelper.php) yang membaca model `PenjadwalanHariLibur`.

### Matriks Batas Waktu (Lead Time)
$$\text{Hari Kerja Tersedia} = \text{HitungHariKerja}(\text{Hari Ini}, \text{Tanggal Dibutuhkan})$$

| Metode Pencairan | Batasan Nominal | Minimal Hari Kerja |
|---|---|:---:|
| **Transfer** | Nominal Berapapun | **$\ge 1$ Hari Kerja** |
| **Cash (Ambil Tunai)** | $\le \text{Rp } 1.000.000$ | **$\ge 3$ Hari Kerja** |
| **Cash (Ambil Tunai)** | $> \text{Rp } 1.000.000$ | **$\ge 7$ Hari Kerja** |

> [!WARNING]
> Tombol submit ke Kepala Unit akan **terkunci / menampilkan pesan validasi error** jika tanggal yang dipilih oleh PIC tidak memenuhi batas minimum hari kerja di atas **atau** jika LPJ untuk periode/frekuensi pelaksanaan target sudah disubmit (`isLpjSubmittedOrApproved()`).
>
> Jika LPJ untuk frekuensi terkait disubmit saat pengajuan anggaran tambahan (atau pencairan turunannya) masih menunggu persetujuan Kepala Unit, ED, atau Finance, sistem secara otomatis menolak pengajuan tersebut (`PencairanLpjLockService`) dan mengirim pemberitahuan ke Pusat Notifikasi pengaju/PIC. Upaya approval manual setelah LPJ disubmit juga akan ditolak otomatis.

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
   * Cache kalkulasi anggaran unit ([`UnitBudgetCalculationHelper`](../../../app/Utils/Budget/UnitBudgetCalculationHelper.php)) di-flush secara atomik agar tidak terjadi error batas defisit (*hard-limit block*).

---

## 6. Otomatisasi Generate Pencairan & Alur Approval Finance

Saat status pengajuan disetujui ED (`DIAPPROVE_EXECUTIVE_DIRECTOR`):

### 1. Pembentukan Baris Anggaran (`anggaran_program_kerjas`)
* Menghasilkan record anggaran baru dengan atribut:
  * `input_phase` = `'Preparation'` (sehingga proposal fase perencanaan tetap murni).
  * `keterangan` = `"[Anggaran Tambahan] " + keterangan_pic`.
  * `id_item_anggaran` = sesuai item master yang dipilih.

### 2. Pembentukan Antrean Pencairan Dana (`pengajuan_pencairan_anggarans`)
* Menghasilkan record pencairan dana dengan atribut:
  * `status_approval` = `DIAJUKAN_KE_FINANCE`.
  * Otomatis terisolasi dan tampil pada tab **"Anggaran Tambahan"** di menu *Pengajuan Pencairan Anggaran*.
  * Terhubung dengan rincian item pencairan (`rincian_item_pencairan_anggarans`) dan informasi transfer jika metode transfer.

### 3. Approval Finance & Tata Kelola Cek
* **Metode Cash**: Tim Finance menekan *Approve* di tab *Anggaran Tambahan*. Modal pilihan Group Cek muncul (*Buat Baru* atau *Pilih Existing*). Setelah disimpan, status menjadi `DIAPPROVE_FINANCE` dengan `id_group_cek` terisi dan siap dicairkan kasir di menu *Pengambilan Dana*.
* **Metode Transfer**: Tim Finance menginput data bank sumber dan tanggal pembayaran. Setelah berstatus `DIAPPROVE_FINANCE`, sistem memicu model hook `saved` yang memanggil `LpjBudgetHelper::syncTransferToRealisasi($pencairan)` sehingga belanja transfer otomatis terbukukan ke `RealisasiAnggaran` LPJ tanpa perlu input ulang.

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
* `status_approval`: Enum [`StatusApprovalAnggaranTambahan`](../../../app/Enums/StatusApprovalAnggaranTambahan.php).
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

Modul ini terhubung ke [`NotificationHubService`](../../../app/Services/Notification/NotificationHubService.php) dan [`UnifiedNotificationCenter`](../../../app/Livewire/Topbar/UnifiedNotificationCenter.php):

1. **Badge Counter Navigasi**: Menu sidebar menampilkan angka *badge* sesuai peran aktif:
   * Kepala Unit: Jumlah pengajuan berstatus `DIAJUKAN_KE_KEPALA_UNIT` di unitnya.
   * Executive Director: Jumlah pengajuan berstatus `DIAJUKAN_KE_EXECUTIVE_DIRECTOR`.
2. **Tab Approval (Lonceng Topbar)**:
   * Item alert kuning untuk Kepala Unit: *"Menunggu Approval KU"*.
   * Item alert merah untuk Executive Director: *"Eskalasi ke ED"*.
3. **Tab Revisi / Penolakan (Lonceng Topbar)**:
   * Muncul bagi PIC pengaju jika pengajuan ditolak oleh KU atau ED, menampilkan cuplikan alasan penolakan dan link langsung ke halaman event terkait.
