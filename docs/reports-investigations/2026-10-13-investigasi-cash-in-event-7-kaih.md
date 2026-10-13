# Laporan Investigasi: Asal-Usul Data Cash In pada Event "7KAIH"

| Metadata | Keterangan |
|---|---|
| **Tanggal Audit** | 13 Oktober 2026 |
| **Kasus / Masalah** | Munculnya data *Cash In* pada event "7KAIH" padahal pengguna/PIC merasa tidak pernah melakukan *Cash In* |
| **Objek Audit** | Program Kerja ID `347` (*7KAIH Pemberian Makan Gizi Seimbang*) |
| **Unit Organisasi** | TK (Organisasi ID: `1`) |
| **Status Temuan** | **Terverifikasi (Selesai)** — Tercatat sebagai *Auto-Generated System Action* |
| **Auditor / Analis** | AI Agent Antigravity & Engineering Team |
| **Referensi Dokumen** | [`docs/alur-phase/5.pelaporan/alur_cash_in.md`](../alur-phase/5.pelaporan/alur_cash_in.md) |

---

## 1. Ringkasan Eksekutif (*Executive Summary*)

1. **Perasaan Pengguna Adalah Valid & Benar:**
   Pengguna/PIC unit TK (**`THERESIA ENIK MARWANTI`**) **memang benar tidak pernah menginput data di menu Cash In**. Tidak ditemukan riwayat input mandiri (*manual entry*) yang dibuat oleh pengguna/PIC pada modul Cash In.
2. **Pemicu Terbentuknya Data Cash In:**
   Dua record Cash In terbentuk **secara otomatis oleh sistem (*system automated hook*)** pada tanggal **19 September 2026 pukul 08:15:42 WIB** saat **Bagian Keuangan (`THERESIA EMIYATI`)** menyetujui (*Approve*) Laporan Pertanggungjawaban (LPJ) kegiatan tersebut di menu **Approval LPJ**.
3. **Penyebab Utama (*Root Cause*):**
   - Pengajuan pencairan anggaran tunai (Pencairan ID `#58`) diajukan sekaligus sebesar **Rp 3.937.500** untuk kebutuhan **3 bulan sekaligus** (*"Makan Bersama bulan 08, 09, 10 kegiatan 7 KAIH"*).
   - Pada saat LPJ bulan pertama (Agustus) diajukan dan disetujui Keuangan, dana yang baru ditarik fisik baru penarikan tahap 1 sebesar **Rp 1.277.500**, sedangkan realisasi belanja riilnya adalah **Rp 1.085.500**.
   - Sistem mendeteksi adanya:
     - **Sisa belanja LPJ**: Rp 1.277.500 - Rp 1.085.500 = **Rp 192.000** $\rightarrow$ di-generate menjadi **Cash In #26**.
     - **Sisa pencairan belum diambil**: Rp 3.937.500 - Rp 1.277.500 = **Rp 2.660.000** $\rightarrow$ di-generate menjadi **Cash In #27**.
   - Karena modal konfirmasi persetujuan Keuangan secara default menyalakan toggle *"Masukkan ke Cash In"*, sistem secara otomatis menerbitkan 2 bukti pengembalian kas (Cash In) tanpa disadari oleh PIC.

---

## 2. Rincian Objek & Entitas Data

### A. Program Kerja & Sesi Jadwal Pelaksanaan
- **ID Program Kerja:** `347`
- **Nama Program Kerja:** `7KAIH Pemberian Makan Gizi Seimbang`
- **Unit Pelaksana:** TK (`id_organization = 1`)
- **Tipe Frekuensi:** Bulanan (`StatusFrekuensi::Bulanan`)
- **Sesi Frekuensi Terdampak:** ID `#35966`
  - Periode: `2026-08-31` s/d `2026-08-31` (Sesi Bulan Agustus 2026)
  - ID Approval LPJ: `#32`

### B. Record Cash In yang Terbentuk di Database
Tabel `cash_ins`:

| ID | Tanggal Dibuat | Nominal | Sumber Pengembalian | Jenis | No. LPJ / Kwitansi | Bukti Penerimaan |
|---|---|---|---|---|---|---|
| **#26** | 19-09-2026 08:15:42 | **Rp 192.000** | `lpj` (Sisa Belanja LPJ) | Cash | `004/LPJ-TK/2627/IX/2026` | Terhubung: *"SETOR BANK BCA YAYASAN 28/09"* (ID: 17) |
| **#27** | 19-09-2026 08:15:42 | **Rp 2.660.000** | `pencairan` (Sisa Cair Belum Diambil) | Cash | `005/LPJ-TK/2627/IX/2026` | Auto-Generate: Bukti Penerimaan `#15` |

---

## 3. Jejak Forensik Aktivitas (*Audit Trail Timeline*)

Berdasarkan tabel log universal sistem (`activity_log`), berikut adalah urutan peristiwa faktual:

```mermaid
sequenceDiagram
    autonumber
    actor PIC as PIC Unit (Theresia Enik)
    actor KU as Kepala Unit TK (Head of TK)
    actor KEU as Keuangan (Theresia Emiyati)
    actor PLH as PLH / ED (Chen Juliana)
    participant SYS as Sistem (LpjBudgetHelper)

    PIC->>KU: 16 Sep 14:27 - Submit LPJ Awal
    KU-->>PIC: 16 Sep 14:30 - Reject ("Masukan laporan realisasi anggaran")
    PIC->>SYS: 18 Sep 13:39 - Unggah 3 nota realisasi (Rp 1.085.500)
    PIC->>KU: 18 Sep 14:12 - Resubmit LPJ (Status: Submitted)
    KU->>KEU: 18 Sep 14:19 - Approve LPJ (Status: Approved by Head of Unit)
    Note over KEU,SYS: 19 Sep 08:15 - Keuangan klik "Approve LPJ" di menu Approval LPJ
    KEU->>SYS: Konfirmasi modal SisaCashInSchema (Toggle ON)
    SYS->>SYS: Generate Cash In #26 (Rp 192.000)
    SYS->>SYS: Generate Cash In #27 (Rp 2.660.000)
    SYS->>PLH: Eskalasi LPJ ke Executive Director
    PLH->>SYS: 21 Sep 10:05 - Approve Final LPJ
```

### Tabel Rincian Log Sistem

| Waktu Log | Pelaku (*Causer*) | Peran Akun | Entitas Target | Peristiwa (*Event*) | Keterangan & Payload |
|---|---|---|---|---|---|
| **16-09-2026 14:27** | THERESIA ENIK MARWANTI | PIC Unit TK | `ApprovalLpj #32` | `created` | Mengajukan LPJ event 7 KAIH periode Agustus. |
| **16-09-2026 14:30** | Head of TK | Kepala Unit | `ApprovalLpj #32` | `updated` | LPJ ditolak: *"Masukan laporan realisasi anggaran ya Miss. Terima kasih"*. |
| **18-09-2026 14:12** | THERESIA ENIK MARWANTI | PIC Unit TK | `ApprovalLpj #32` | `updated` | Pengajuan ulang LPJ setelah menambahkan rincian nota. |
| **18-09-2026 14:19** | Head of TK | Kepala Unit | `ApprovalLpj #32` | `updated` | Menyetujui LPJ (`StatusApproved: Approved by Head of Unit`). |
| **19-09-2026 08:15:42** | **THERESIA EMIYATI** | **Keuangan** | `ApprovalLpj #32` | `updated` | **Menyetujui LPJ (`Submitted to Executive Director`).** |
| **19-09-2026 08:15:42** | **THERESIA EMIYATI** | **Keuangan** | `CashIn #26` | **`created`** | **Sistem membuat CashIn #26 (Rp 192.000, sumber: lpj).** |
| **19-09-2026 08:15:42** | **THERESIA EMIYATI** | **Keuangan** | `BuktiPenerimaan #15` | **`created`** | **Auto-create bukti penerimaan karena nominal > Rp 500.000.** |
| **19-09-2026 08:15:42** | **THERESIA EMIYATI** | **Keuangan** | `CashIn #27` | **`created`** | **Sistem membuat CashIn #27 (Rp 2.660.000, sumber: pencairan).** |
| **21-09-2026 10:05:12** | CHEN JULIANA | PLH / ED | `ApprovalLpj #32` | `updated` | Persetujuan final (`Approved by Executive Director`). |
| **25-09-2026 07:38:32** | THERESIA EMIYATI | Keuangan | `PengajuanAnggaranDiambil #83` | `created` | Pengambilan fisik kas tahap kedua dicatat sebesar Rp 1.260.000. |
| **25-09-2026 10:47:57** | THERESIA EMIYATI | Keuangan | `CashIn #26` | `updated` | Menghubungkan CashIn #26 ke Bukti: *"SETOR BANK BCA YAYASAN 28/09"*. |

---

## 4. Analisis Akar Masalah (*Root Cause Analysis*)

### A. Mekanisme Otomatis pada Antarmuka Persetujuan Keuangan
Sesuai rancangan arsitektur pada [`docs/alur-phase/5.pelaporan/alur_cash_in.md`](../alur-phase/5.pelaporan/alur_cash_in.md#31-otomatis-dari-approve-lpj-oleh-keuangan):
1. Ketika akun dengan role `KEUANGAN` menekan tombol aksi **"Approve LPJ"** pada halaman [`ApprovalLpj.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Pages/Event/ApprovalLpj.php#L374-L380), sistem memanggil skema modal [`SisaCashInSchema`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Components/Schema/SisaCashInSchema.php):
   ```php
   // SisaCashInSchema.php:
   Toggle::make('input_sisa_lpj_ke_cash_in')
       ->label('Masukkan sisa budget LPJ ke Cash In')
       ->default(true); // <--- DEFAULT AKTIF

   Toggle::make('input_sisa_pencairan_ke_cash_in')
       ->label('Masukkan sisa pencairan belum diambil ke Cash In')
       ->default(true); // <--- DEFAULT AKTIF
   ```
2. Ketika Keuangan menyetujui modal tersebut, metode [`LpjBudgetHelper::processSisaCashInOnApprove`](file:///d:/Gawe/Yakobus web apps/yakobus-workspace-one/app/Utils/Budget/LpjBudgetHelper.php#L210-L239) otomatis dijalankan dan mengeksekusi `CashIn::create(...)`.

### B. Rumus Kalkulasi Angka
Perhitungan saldo saat tombol approve ditekan pada tanggal 19 September 2026:

1. **Komponen Pengeluaran Realisasi LPJ:**
   - Nota 1 (ID `#339`): Rp 198.000 (*Tambahan diluar menu yaitu bumbu dan kerupuk*)
   - Nota 2 (ID `#340`): Rp 787.500
   - Nota 3 (ID `#341`): Rp 100.000
   - **Total Realisasi:** **Rp 1.085.500**

2. **Komponen Pencairan Dana Tunai (Pencairan ID `#58`):**
   - Total Plafon Disetujui: **Rp 3.937.500**
   - Kas Fisik Diambil Tahap 1 (20 Agustus 2026): **Rp 1.277.500**
   - Kas Fisik yang Belum Diambil per 19 September 2026:
     $$\text{Rp } 3.937.500 - \text{Rp } 1.277.500 = \mathbf{Rp\ 2.660.000}$$

3. **Hasil Evaluasi Sistem:**
   - **Sisa Budget LPJ:** $\text{Rp } 1.277.500 - \text{Rp } 1.085.500 = \mathbf{Rp\ 192.000}$ $\rightarrow$ Dibuat menjadi **Cash In #26**.
   - **Sisa Pencairan Belum Diambil:** $\text{Rp } 3.937.500 - \text{Rp } 1.277.500 = \mathbf{Rp\ 2.660.000}$ $\rightarrow$ Dibuat menjadi **Cash In #27**.

### C. Masalah Proses Bisnis: Pencairan Multi-Bulan vs Siklus LPJ Bulanan
- Kegiatan *7KAIH* berfrekuensi **Bulanan**, yang berarti setiap bulan wajib membuat LPJ masing-masing.
- Namun, unit mengajukan **pencairan anggaran kas (Pencairan #58) sekaligus untuk 3 bulan (Agustus, September, Oktober)** dalam 1 pengajuan.
- Ketika LPJ bulan Agustus diselesaikan, sisa dana Rp 2.660.000 sebenarnya **bukan sisa uang yang hangus/harus dikembalikan ke yayasan**, melainkan **jatah dana untuk bulan September dan Oktober yang memang belum diambil secara fisik**.
- Karena toggle modal Keuangan bernilai *default true*, sistem menganggap seluruh dana yang belum diambil tersebut telah selesai dan dikembalikan ke kas yayasan (Cash In).
- Terbukti, pada tanggal **25 September 2026**, Keuangan tetap mencatat penarikan kas fisik tahap kedua sebesar **Rp 1.260.000** di menu *Pengambilan Dana*.

---

## 5. Peta Navigasi Menu Sistem Terkait

Berikut panduan menu Filament untuk memverifikasi transaksi-transaksi tersebut:

| Halaman / Menu | Grup Sidebar | Peran Pengguna | Kegunaan Verifikasi |
|---|---|---|---|
| **Cash In** | `Penerimaan Budget` | KEUANGAN, SUPER_ADMIN | Melihat daftar record Cash In ID `#26` dan `#27` beserta bukti setorannya. |
| **Approval LPJ** | `Approval Laporan` | KEUANGAN, KEPALA_UNIT, PLH | Halaman tempat Keuangan melakukan review dan approval LPJ (yang memicu pop-up otomatis). |
| **LPJ Event** / **View LPJ** | `Fase 5: Pelaporan (LPJ)` | PIC, KEPALA_UNIT | Halaman tempat PIC unit TK mengunggah nota realisasi belanja Rp 1.085.500. |
| **Pengambilan Dana** | `Approval Pengajuan` | KEUANGAN, SUPER_ADMIN | Halaman pencatatan pengambilan kas fisik (melihat pencairan `#58`, pengambilan tahap 1 Rp 1.277.500 dan tahap 2 Rp 1.260.000). |

---

## 6. Kesimpulan & Rekomendasi Solusi

### A. Untuk Pihak Pengguna / PIC Unit TK
- Pengguna (PIC) **tidak melakukan kesalahan sistem apapun**; data Cash In bukan akibat salah klik atau salah input oleh PIC.
- PIC dapat dijelaskan bahwa record Cash In tersebut adalah mekanisme rekonsiliasi otomatis saat LPJ Agustus disetujui oleh Bagian Keuangan.

### B. Untuk Bagian Keuangan (*Finance*)
- Saat melakukan **Approve LPJ**, perhatikan rincian pada modal popup:
  - Jika suatu pengajuan pencairan mencakup kebutuhan beberapa bulan ke depan (belum selesai seluruhnya), **matikan toggle** *"Masukkan sisa pencairan belum diambil ke Cash In"* agar sisa alokasi bulan berikutnya tidak otomatis tercatat sebagai uang kembali.
  - Untuk record **Cash In #27 (Rp 2.660.000)** yang sudah terlanjur terbentuk, Keuangan dapat melakukan penyesuaian/pembatalan manual jika saldo kas pembukuan riil tidak sesuai dengan catatan kas masuk.

### C. Rekomendasi Teknis untuk Pengembang (*Engineering Improvements*)
1. **Pemisahan Pengajuan Pencairan per Periode Frekuensi:**
   Untuk kegiatan rutin berkala (Bulanan/Kuartalan), sistem sebaiknya membatasi atau memberikan peringatan jika pencairan kas diajukan menggabungkan multi-periode ke dalam satu sesi frekuensi tunggal.
2. **Peningkatan UX Modal Approval LPJ:**
   Jika pada suatu kegiatan masih terdapat sisa pencairan yang terikat dengan bulan-bulan mendatang, berikan indikator peringatan (*warning alert*) pada modal [`SisaCashInSchema`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Components/Schema/SisaCashInSchema.php) bahwa sisa pencairan belum tentu merupakan sisa akhir kegiatan.
