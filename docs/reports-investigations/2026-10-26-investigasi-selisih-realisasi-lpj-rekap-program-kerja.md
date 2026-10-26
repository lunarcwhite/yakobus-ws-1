# Laporan Audit & Investigasi: Selisih Realisasi Anggaran LPJ dan Rekap Program Kerja

Dokumen ini berisi hasil audit forensik data transaksi finansial, analisis logika sistem, dan dokumentasi penyelesaian kasus selisih angka antara **Pelaporan LPJ Event** dengan **Cetak Rekap Program Kerja** (`budget_phase=realisasi`).

---

## 1. Metadata Laporan

- **Tanggal Audit**: 26 Oktober 2026
- **Status Temuan**: Terselesaikan & Terverifikasi 100% PASS
- **Modul Terkait**:
  - Pelaporan LPJ (`ViewLpj`, `ApprovalLpj`, `RealisasiAnggaran`)
  - Rekon & Rekap Finansial (`CetakProgramKerjaController`, `pdf.rekap-program-kerja`, `excel.rekap-program-kerja`)
  - Business Logic Helper (`BudgetPhaseCalculator`, `LpjBudgetHelper`, `EventBudgetDetailsHelper`)
- **Git Commit Perbaikan**: [`6b628a96`](../../app/Utils/Budget/BudgetPhaseCalculator.php)

---

## 2. Ringkasan Eksekutif (Executive Summary)

Pengguna melaporkan adanya anomali selisih angka pada event **"LOMBA HUT KEMRI 17 AGUSTUS"**:
- Pada halaman detail dan LPJ, total pencairan anggaran kotor adalah **Rp 23.300.000**, pengembalian sisa kas (Cash In) adalah **Rp 1.776.290**, sehingga **Total Preparation (Bersih)** dan total realisasi belanja adalah **Rp 21.523.710**.
- Namun saat mencetak/melihat Rekap Program Kerja dengan filter `budget_phase=realisasi`, angka Budget Project untuk event tersebut hanya tercatat **Rp 21.409.710** (terdapat selisih minus **Rp 114.000**).

**Kesimpulan Inti:**
Selisih **Rp 114.000** disebabkan oleh filter `whereIn('id_item_anggaran', ...)` pada method `BudgetPhaseCalculator::getRealisasiBudget` dan `getRealisasiBudgetSubquery`. Filter historis ini secara keliru mengeliminasi item belanja LPJ yang tidak tercantum dalam RAB Perencanaan awal (*unbudgeted item belanja lapangan*), yaitu pembelian **Air Mineral (3 dus × Rp 38.000 = Rp 114.000)** yang dibelanjakan dari sisa uang muka tunai (cash advance).

---

## 3. Identifikasi Entitas & Objek Audit

| Atribut | Nilai Database | Keterangan |
|---|---|---|
| **Program Kerja** | `id = 115` | *LOMBA & PERAYAAN HUT KEMRI 17 AGUSTUS UNTUK KARYAWAN* |
| **Unit Organisasi** | `id_organization = 9` | HR / SDM |
| **Tahun Pelajaran** | `id_tahun_pelajaran = 1` | 2026/2027 |
| **Event Pelaksanaan** | `id = 134` | *LOMBA HUT KEMRI 17 AGUSTUS* |
| **Frekuensi Pelaksanaan** | `id = 45032` | Periode frekuensi pelaksanaan tunggal (Single-Tanggal) |
| **Status LPJ** | `status_approved = 4` | `DIAPPROVE_FINANCE` (Disetujui Keuangan) |

---

## 4. Forensik Transaksi Finansial (Siklus Hulu ke Hilir)

### A. Perencanaan Awal (Design & Planning Phase)
Pada tabel `anggaran_program_kerja` untuk event 134, dialokasikan 3 item belanja (seluruhnya bersumber dana `SPP / Uang Kegiatan`, `id_sumber_dana = 1`):
1. `id_item_anggaran = 47` (*Snack kegiatan siswa*): Rp 4.725.000
2. `id_item_anggaran = 50` (*Makan siang, malam siswa peserta lomba*): Rp 1.575.000
3. `id_item_anggaran = 53` (*Makan siang rapat kerja/ workshop - guru*): Rp 17.000.000
- **Total RAB Perencanaan**: **Rp 23.300.000**

### B. Pencairan Anggaran (Preparation Phase)
Dana dicairkan melalui 4 pengajuan pencairan anggaran yang disetujui Finance (`status_approval = DIAPPROVE_FINANCE`):
1. Transfer Langsung (Snack Paskib): **Rp 4.725.000**
2. Transfer Langsung (Konsumsi Geladi Bersih): **Rp 1.575.000**
3. Cash / Tunai (Konsumsi Siswa): **Rp 8.660.000** (diambil 100% di kasir)
4. Cash / Tunai (Konsumsi Karyawan dan Undangan): **Rp 8.340.000** (diambil 100% di kasir)
- **Total Dana Dicairkan**: **Rp 23.300.000**

### C. Realisasi Pengeluaran Lapangan (Reporting Phase / LPJ)
Pada saat pelaksanaan di lapangan dan penyusunan LPJ, panitia mencatat 11 baris pengeluaran riil pada tabel `realisasi_anggarans`:
- 2 baris transfer otomatis tersinkronisasi dari pencairan: **Rp 6.300.000**
- 9 baris pembelanjaan tunai riil: **Rp 15.223.710**
- Salah satu baris tunai adalah `id = 107`:
  - `id_item_anggaran = 49` (*Makan siang panitia siswa/ OSIS*)
  - Keterangan: *"Air Mineral"*
  - Volume: 3 Dus × Rp 38.000 = **Rp 114.000**
- **Total Pengeluaran Riil LPJ**: **Rp 21.523.710**

### D. Rekonsiliasi Saldo Kasir (Cash In / Sisa LPJ)
Sesuai formula pada `LpjBudgetHelper::calculateSisaBudgetLPJ`:
$$\text{Sisa Uang Muka} = \text{Dana Dicairkan (Rp 23.300.000)} - \text{Total Realisasi (Rp 21.523.710)} = \mathbf{\text{Rp 1.776.290}}$$
Panitia mengembalikan sisa uang kas tersebut ke kasir:
- **Tabel CashIn**: `id = 28`, `jumlah_yang_dikembalikan = 1776290`, `sumber_pengembalian = 'lpj'`, Bukti #10 per 15 September 2026.
- **Total Preparation (Bersih)**:
  $$\text{Pencairan Kotor (Rp 23.300.000)} - \text{CashIn (Rp 1.776.290)} = \mathbf{\text{Rp 21.523.710}}$$
- Angka bersih pencairan ini **sama persis** dengan total pengeluaran LPJ (**Rp 21.523.710**).

---

## 5. Analisis Akar Masalah (Root Cause Analysis)

Pada file [BudgetPhaseCalculator.php](../../app/Utils/Budget/BudgetPhaseCalculator.php):
Method `getRealisasiBudget()` dan `getRealisasiBudgetSubquery()` sebelumnya memfilter realisasi dengan subquery:
```php
$query->whereIn('id_item_anggaran', function ($q) use ($eventId, $excludeBos, $onlyBos) {
    $q->select('id_item_anggaran')
        ->from('anggaran_program_kerja')
        ->where('id_tanggal_pelaksanaan_kegiatan', $eventId);
    self::applyBosFilter($q, 'anggaran_program_kerja.id_sumber_dana', $excludeBos, $onlyBos);
});
```

### Kelemahan Logika:
1. `id_item_anggaran` adalah jenis akun belanja (contoh: snack, makan siang, air mineral), **bukan** representasi sumber dana (BOS/SPP).
2. Ketika panitia di lapangan membelanjakan sisa uang muka kas untuk item kebutuhan operasional sah yang jenis akunnya belum diplot dalam RAB perencanaan awal (dalam hal ini `id_item_anggaran = 49` untuk Air Mineral), baris belanja tersebut diabaikan (*dropped*) oleh klausa `whereIn('id_item_anggaran', select from anggaran_program_kerja)`.
3. Akibatnya, kalkulasi realisasi untuk Rekap Program Kerja menghasilkan:
   $$\text{Rp 21.523.710} - \text{Rp 114.000} = \mathbf{\text{Rp 21.409.710}}$$

---

## 6. Tindakan Korektif (Refactoring Logic)

Pada file [app/Utils/Budget/BudgetPhaseCalculator.php](../../app/Utils/Budget/BudgetPhaseCalculator.php):
1. **Mode `show_all` (`!$excludeBos && !$onlyBos`)**:
   Menghapus pembatasan `whereIn('id_item_anggaran', ...)` sehingga seluruh realisasi belanja event yang telah disetujui Finance dihitung utuh tanpa pemotongan sepihak.
2. **Mode Pemisahan Sumber Dana (`only_bos` dan `exclude_bos`)**:
   Mengaitkan realisasi belanja LPJ ke sumber dana melalui:
   - Relasi langsung `id_anggaran_program_kerja` (jika terikat ke baris RAB tertentu), atau
   - Relasi item BOS pada event, atau
   - Memeriksa sumber dana murni event (karena struktur event bersifat homogen per sumber dana).
   Dengan demikian, event SPP yang memiliki item LPJ unbudgeted tetap diakui 100% sebagai realisasi SPP dan tidak masuk ke BOS.

---

## 7. Verifikasi & Pengujian

### A. Pengujian Targeted (Unit & Feature)
1. Menambahkan unit test komprehensif pada [tests/Unit/Scorecard/BudgetScorecardDetailHelperTest.php](../../tests/Unit/Scorecard/BudgetScorecardDetailHelperTest.php):
   - `it('calculates realisasi budget accurately for items not present in initial planning and respects source filters')`
   - Memverifikasi mode `show_all`, `exclude_bos` (SPP), dan `only_bos` baik pada eksekusi runtime method PHP maupun SQL subquery `addSelect()`.
   - **Hasil**: 12 passed (137 assertions).
2. Memverifikasi pengujian audit sinkronisasi:
   - `ScorecardDashboardAnggaranSyncAuditTest`: 43 passed (496 assertions).
   - `Tests\Unit\Budget\*`: 87 passed (516 assertions).

### B. Evaluasi Runtime Hulu ke Hilir
Pemeriksaan langsung pada endpoint:
`http://localhost:8000/program-kerja/cetak-rekap?organization=9&tahun_ajaran=1&status_approval=6&budget_filter=show_all&investasi=all&budget_phase=realisasi&only_budgeted=1&strict_planning=0&approved_preparation=1&approved_reporting=1&selisih_budget=0`
- **Sebelum Perbaikan**: Custom Total Budget Proker 115 = **Rp 21.409.710**
- **Setelah Perbaikan**: Custom Total Budget Proker 115 = **Rp 21.523.710** (SPP: Rp 21.523.710, BOS: Rp 0, Selisih: Rp 0).
- Format View Web, cetak PDF (`pdf.rekap-program-kerja`), dan ekspor data kini selaras 100% dengan LPJ.

### C. Full Suite Regression Check
- `php artisan test` dijalankan penuh:
  **1.712 passed, 10.026 assertions (0 failures, 0 errors)**.

---

## 8. Kesimpulan & Penutup

Dengan refactoring ini, seluruh pencatatan pengeluaran riil pada fase pelaporan (LPJ) terakui secara akurat di seluruh modul pelaporan dan rekapitulasi program kerja tanpa terjadi pemotongan nominal akibat perbedaan master item belanja antara masa perencanaan dan masa pelaksanaan di lapangan.
