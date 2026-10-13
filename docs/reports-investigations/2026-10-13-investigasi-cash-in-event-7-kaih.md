# Laporan Investigasi: Asal-Usul Data Cash In pada Event "7KAIH"

| Metadata Laporan | Informasi |
|---|---|
| **Tanggal Audit** | 13 Oktober 2026 |
| **Kasus / Topik** | Klarifikasi kemunculan data *Cash In* pada event "7KAIH" tanpa input manual oleh pengguna |
| **Objek Audit** | Program Kerja ID `347` (*7KAIH Pemberian Makan Gizi Seimbang*) |
| **Unit Organisasi** | TK (Organisasi ID: `1`) |
| **Status Temuan** | **Terverifikasi (Selesai)** — Diterbitkan otomatis oleh sistem (*System Automated Trigger*) |
| **Auditor / Analis** | AI Agent Antigravity & Tim Pengembang |
| **Dokumen Terkait** | [`docs/alur-phase/5.pelaporan/alur_cash_in.md`](../alur-phase/5.pelaporan/alur_cash_in.md) |

---

## 1. Ringkasan Eksekutif (*Executive Summary*)

> [!NOTE]
> **Klarifikasi Utama untuk Pengguna:**
> Pengguna (PIC Unit TK, **`THERESIA ENIK MARWANTI`**) **benar tidak pernah melakukan input mandiri** di modul Cash In. Tidak terdapat riwayat pembuatan data manual oleh PIC pada basis data.

Data Cash In tersebut **terbentuk 100% otomatis oleh sistem** saat **Bagian Keuangan (`THERESIA EMIYATI`)** melakukan persetujuan (*Approve*) terhadap Laporan Pertanggungjawaban (LPJ) kegiatan pada tanggal **19 September 2026 pukul 08:15:42 WIB**.

### Dua Data Cash In yang Diterbitkan Sistem:

1. **Cash In #26**: **Rp 192.000** (`sumber_pengembalian = 'lpj'`, No LPJ: `004/LPJ-TK/2627/IX/2026`)
   * *Penyebab*: Sisa lebih dari kas fisik yang telah diambil terhadap total nota belanja LPJ Agustus.
2. **Cash In #27**: **Rp 2.660.000** (`sumber_pengembalian = 'pencairan'`, No LPJ: `005/LPJ-TK/2627/IX/2026`)
   * *Penyebab*: Alokasi dana pencairan tunai multi-bulan yang belum diambil fisik saat LPJ Agustus disetujui.

---

## 2. Rincian Objek & Entitas Data

### A. Program Kerja & Sesi Jadwal Pelaksanaan
* **ID Program Kerja:** `347`
* **Nama Program Kerja:** `7KAIH Pemberian Makan Gizi Seimbang`
* **Unit Pelaksana:** TK (`id_organization = 1`)
* **Tipe Frekuensi:** Bulanan (`StatusFrekuensi::Bulanan`)
* **Sesi Frekuensi Terdampak:** ID `#35966`
  * **Periode Pelaksanaan:** `2026-08-31` s/d `2026-08-31` (Sesi Bulan Agustus 2026)
  * **Approval LPJ Record:** ID `#32`

### B. Record Cash In di Tabel `cash_ins`

| ID | Waktu Pembuatan | Nominal | Sumber Rekonsiliasi | Tipe Kas | No. LPJ / Kwitansi | Bukti Penerimaan Terkait |
|:---:|:---:|:---:|:---:|:---:|:---:|:---|
| **#26** | 19-09-2026 08:15:42 | **Rp 192.000** | `lpj` (Sisa Belanja LPJ) | Cash | `004/LPJ-TK/2627/IX/2026` | Dihubungkan ke: *"SETOR BANK BCA YAYASAN 28/09"* (ID: 17) |
| **#27** | 19-09-2026 08:15:42 | **Rp 2.660.000** | `pencairan` (Sisa Cair Belum Diambil) | Cash | `005/LPJ-TK/2627/IX/2026` | Otomatis dibuatkan Bukti Penerimaan `#15` (> Rp 500.000) |

---

## 3. Jejak Forensik Aktivitas (*Audit Trail Timeline*)

Diagram berikut menggambarkan alur persetujuan faktual yang terekam pada audit log sistem:

```mermaid
sequenceDiagram
    autonumber
    actor PIC as PIC Unit (Theresia Enik)
    actor KU as Kepala Unit TK (Head of TK)
    actor KEU as Keuangan (Theresia Emiyati)
    actor PLH as PLH / ED (Chen Juliana)
    participant SYS as Sistem (LpjBudgetHelper)

    PIC->>KU: 16 Sep 14:27 - Submit LPJ awal (belum ada nota belanja)
    KU-->>PIC: 16 Sep 14:30 - Reject ("Masukan laporan realisasi anggaran")
    PIC->>SYS: 18 Sep 13:39 - Unggah 3 nota realisasi belanja (Rp 1.085.500)
    PIC->>KU: 18 Sep 14:12 - Ajukan ulang LPJ (Status: Submitted)
    KU->>KEU: 18 Sep 14:19 - Setujui LPJ (Status: Approved by Head of Unit)
    Note over KEU,SYS: 19 Sep 08:15 - Keuangan klik "Approve LPJ" di menu Approval LPJ
    KEU->>SYS: Konfirmasi modal SisaCashInSchema (Toggle ON secara default)
    SYS->>SYS: Otomatis generate Cash In #26 (Rp 192.000)
    SYS->>SYS: Otomatis generate Cash In #27 (Rp 2.660.000)
    SYS->>PLH: Eskalasi LPJ ke Executive Director
    PLH->>SYS: 21 Sep 10:05 - Setujui Final LPJ (Approved by Executive Director)
    Note over KEU,SYS: 25 Sep 07:38 - Penarikan fisik kas tahap 2 tetap dicatat (Rp 1.260.000)
```

### Rincian Catatan Audit Sistem (`activity_log`)

| Timestamp | Pelaku (*Causer*) | Peran Akun | Entitas Target | Aksi | Rincian Perubahan & Keterangan |
|---|---|---|---|:---:|---|
| **16-09-2026 14:27** | THERESIA ENIK MARWANTI | PIC Unit TK | `ApprovalLpj #32` | `created` | Mengajukan LPJ event 7 KAIH periode Agustus. |
| **16-09-2026 14:30** | Head of TK | Kepala Unit | `ApprovalLpj #32` | `updated` | LPJ ditolak: *"Masukan laporan realisasi anggaran ya Miss. Terima kasih"*. |
| **18-09-2026 14:12** | THERESIA ENIK MARWANTI | PIC Unit TK | `ApprovalLpj #32` | `updated` | Pengajuan ulang LPJ setelah melengkapi 3 rincian nota belanja. |
| **18-09-2026 14:19** | Head of TK | Kepala Unit | `ApprovalLpj #32` | `updated` | Menyetujui LPJ (`Status: Approved by Head of Unit`). |
| **19-09-2026 08:15:42** | **THERESIA EMIYATI** | **Keuangan** | `ApprovalLpj #32` | `updated` | **Menyetujui LPJ (`Status: Submitted to Executive Director`).** |
| **19-09-2026 08:15:42** | **THERESIA EMIYATI** | **Keuangan** | `CashIn #26` | **`created`** | **Sistem menerbitkan CashIn #26 (Rp 192.000, sumber: lpj).** |
| **19-09-2026 08:15:42** | **THERESIA EMIYATI** | **Keuangan** | `BuktiPenerimaan #15` | **`created`** | **Otomatis dibuat sistem karena nominal > Rp 500.000.** |
| **19-09-2026 08:15:42** | **THERESIA EMIYATI** | **Keuangan** | `CashIn #27` | **`created`** | **Sistem menerbitkan CashIn #27 (Rp 2.660.000, sumber: pencairan).** |
| **21-09-2026 10:05:12** | CHEN JULIANA | PLH / ED | `ApprovalLpj #32` | `updated` | Persetujuan tingkat akhir (`Status: Approved by Executive Director`). |
| **25-09-2026 07:38:32** | THERESIA EMIYATI | Keuangan | `PengajuanAnggaranDiambil #83` | `created` | Pengambilan fisik kas tahap kedua dicatat sebesar Rp 1.260.000. |
| **25-09-2026 10:47:57** | THERESIA EMIYATI | Keuangan | `CashIn #26` | `updated` | Menghubungkan CashIn #26 ke Bukti: *"SETOR BANK BCA YAYASAN 28/09"*. |

---

## 4. Analisis Akar Masalah (*Root Cause Analysis*)

### A. Mekanisme Otomatis pada Antarmuka Persetujuan Keuangan
Sesuai rancangan arsitektur pada dokumentasi produksi [`docs/alur-phase/5.pelaporan/alur_cash_in.md`](../alur-phase/5.pelaporan/alur_cash_in.md#31-otomatis-dari-approve-lpj-oleh-keuangan):

1. Saat pengguna dengan peran `KEUANGAN` membuka menu **Approval LPJ** (`app/Filament/Pages/Event/ApprovalLpj.php`) dan menekan tombol **"Approve LPJ"**, modal dialog `SisaCashInSchema` (`app/Filament/Components/Schema/SisaCashInSchema.php`) terbuka otomatis jika sistem mendeteksi selisih saldo:
   ```php
   // SisaCashInSchema.php
   Toggle::make('input_sisa_lpj_ke_cash_in')
       ->label('Masukkan sisa budget LPJ ke Cash In')
       ->default(true); // <--- DEFAULT AKTIF (ON)

   Toggle::make('input_sisa_pencairan_ke_cash_in')
       ->label('Masukkan sisa pencairan belum diambil ke Cash In')
       ->default(true); // <--- DEFAULT AKTIF (ON)
   ```
2. Ketika Keuangan menyetujui modal konfirmasi, helper `LpjBudgetHelper::processSisaCashInOnApprove` (`app/Utils/Budget/LpjBudgetHelper.php`) dipanggil secara otomatis dan mengeksekusi `CashIn::create(...)`.

---

### B. Rekonsiliasi Perhitungan Saldo (19 September 2026)

Berikut adalah rincian angka pembukuan saat tombol approve ditekan:

| Indikator Finansial | Rincian Transaksi | Nilai (Rp) | Keterangan |
|---|---|:---:|---|
| **Total Plafon Pencairan** | Pengajuan Pencairan ID `#58` | **3.937.500** | Diajukan untuk Makan Bersama bln 8, 9, 10 |
| **Penarikan Kas Fisik Tahap 1** | Diambil PIC pada 20 Ags 2026 | **1.277.500** | Kas fisik yang dipegang PIC |
| **Realisasi Belanja LPJ** | Total 3 Nota Belanja Agustus | **1.085.500** | Nota #339 (198rb), #340 (787.5rb), #341 (100rb) |

#### Hasil Evaluasi Formula Otomatis Sistem:

1. **Sisa Budget LPJ (Kelebihan Uang Kas di Tangan PIC):**
   * Formula: `Kas Diambil Fisik (Rp 1.277.500) - Realisasi Belanja (Rp 1.085.500)`
   * Hasil: **Rp 192.000**
   * Status: Diterbitkan otomatis sebagai **Cash In #26**

2. **Sisa Pencairan Belum Diambil Fisik:**
   * Formula: `Total Pencairan Disetujui (Rp 3.937.500) - Kas Diambil Fisik (Rp 1.277.500)`
   * Hasil: **Rp 2.660.000**
   * Status: Diterbitkan otomatis sebagai **Cash In #27**

---

### C. Analisis Kesenjangan Proses Bisnis (*Business Logic Gap*)

> [!WARNING]
> **Pencairan Multi-Bulan vs Siklus LPJ Bulanan:**
> 1. **Karakteristik Rutin Bulanan**: Kegiatan *7KAIH* merupakan program rutin bulanan (*Multi-Tanggal/Bulanan*), sehingga kewajiban LPJ diselesaikan per masing-masing bulan.
> 2. **Pencairan Digabung 3 Bulan**: Pengajuan kas `#58` diajukan sekaligus untuk 3 bulan (Agustus, September, Oktober) dalam satu transaksi.
> 3. **Salah Persepsi Sistem**: Saat LPJ bulan pertama (Agustus) diselesaikan, sistem mengasumsikan seluruh rangkaian kegiatan telah selesai, sehingga dana jatah September & Oktober yang belum diambil (**Rp 2.660.000**) otomatis dianggap sisa yang harus dikembalikan ke yayasan (Cash In).
> 4. **Fakta Lapangan**: Dana tersebut sebenarnya bukan sisa hangus. Terbukti pada tanggal **25 September 2026**, Keuangan tetap mencatat penarikan fisik kas tahap kedua sebesar **Rp 1.260.000** di menu *Pengambilan Dana*.

---

## 5. Peta Navigasi Menu Sistem Terkait

| Nama Menu | Grup Navigasi Sidebar | Hak Akses Utama | Fungsi pada Kasus Ini |
|---|---|---|---|
| **Cash In** | `Penerimaan Budget` | KEUANGAN, SUPER_ADMIN | Melihat daftar record Cash In ID `#26` dan `#27` serta bukti setoran kas. |
| **Approval LPJ** | `Approval Laporan` | KEUANGAN, KEPALA_UNIT, PLH | Halaman persetujuan LPJ oleh Keuangan yang memicu pop-up otomatis pembuatan Cash In. |
| **LPJ Event** / **View LPJ** | `Fase 5: Pelaporan (LPJ)` | PIC, KEPALA_UNIT | Halaman tempat PIC mengunggah nota belanja (total realisasi Rp 1.085.500). |
| **Pengambilan Dana** | `Approval Pengajuan` | KEUANGAN, SUPER_ADMIN | Halaman pencatatan penarikan fisik uang tunai (pencairan `#58`, penarikan tahap 1 dan tahap 2). |

---

## 6. Kesimpulan & Rekomendasi Solusi

### A. Untuk Pihak Pengguna / PIC Unit TK
* PIC tidak melakukan kesalahan operasional maupun kesalahan input data.
* PIC dapat diinformasikan bahwa data Cash In tersebut merupakan catatan rekonsiliasi otomatis saat LPJ disetujui oleh Bagian Keuangan.

### B. Untuk Bagian Keuangan (*Finance*)
* Saat menyetujui LPJ di masa mendatang, perhatikan rincian modal konfirmasi:
  * Jika pencairan mencakup kebutuhan beberapa bulan mendatang (belum selesai penuh), **matikan toggle** *"Masukkan sisa pencairan belum diambil ke Cash In"*.
  * Untuk **Cash In #27 (Rp 2.660.000)** yang sudah terlanjur tercatat di sistem, Keuangan dapat melakukan penyesuaian catatan pembukuan kas jika diperlukan.

### C. Rekomendasi Teknis untuk Tim Pengembang (*Engineering Team*)
1. **Pemisahan Pengajuan Pencairan per Periode Frekuensi:**
   Untuk kegiatan rutin berkala (Bulanan/Kuartalan), formulir pencairan disarankan membatasi penggabungan multi-periode ke dalam satu sesi frekuensi tunggal.
2. **Peringatan Dinamis pada Modal Persetujuan LPJ:**
   Pada komponen `SisaCashInSchema`, tambahkan pesan peringatan jika pencairan terkait memiliki keterangan multi-bulan atau sisa sesi frekuensi yang belum berjalan.
