# Investigasi Selisih Honorarium: Cetak Rekap Honor vs Scorecard Budget

## 1. Metadata

| Item | Keterangan |
|---|---|
| Tanggal investigasi | 2026-10-20 |
| Pemicu | Pertanyaan pengguna: mengapa hasil `/honor/cetak-rekap?format=per-kegiatan&organization=all&bulan=all&status=all_active&in_out=all&source=all` berbeda dari angka honor pada Scorecard Budget |
| Status | **Selesai / Terimplementasi** |
| Modul | Cetak Rekap Honor, Scorecard Budget, komponen Honor Ekskur |
| Filter data uji | Tahun pelajaran aktif (ID 1 / 2026/2027), semua unit, semua bulan, `status=all_active`, `in_out=all`, `source=all`, `format=per-kegiatan` |
| Pengguna uji | Super Admin |

---

## 2. Ringkasan Eksekutif

Pada data uji lokal:

- **Cetak Rekap Honor `all_active`** = **Rp 230.575.000**
- **Cetak Rekap Honor `approved_finance`** = **Rp 105.280.000**
- **Scorecard Budget (`Honorarium Disetujui`)** = **Rp 25.250.000**

Ada dua penyebab utama:

1. **Perbedaan status.** `status=all_active` pada Cetak Rekap Honor sengaja mencakup **dua status**:
   - `DIAPPROVE_KEPALA_UNIT` (sudah disetujui Kepala Unit, masih menunggu Finance) = **Rp 125.295.000**;
   - `DIAPPROVE_FINANCE` (sudah disetujui Finance) = **Rp 105.280.000**.

   Scorecard hanya menghitung **`DIAPPROVE_FINANCE`**.

2. **Bug pada komponen Honor Ekskur di Scorecard.** [`BudgetStat::getResolvedHonorEkskurs()`](../../app/Utils/Budget/BudgetStat.php#L505-L560) memeriksa keberadaan tabel **`honor_ekskurs`**, padahal model [`HonorEkskur`](../../app/Models/HonorEkskur.php#L9) memakai tabel **`honor`**. Pemeriksaan itu selalu bernilai `false`, sehingga method mengembalikan collection kosong dan **seluruh Honor Ekskur tidak pernah masuk ke Scorecard**.

Rekonsiliasi bersih:

```text
Scorecard approved finance (event + Binpres/PM)     Rp  25.250.000
+ Honor Ekskur yang hilang dari Scorecard            Rp  80.030.000
= Cetak Rekap Honor approved_finance                 Rp 105.280.000
+ Pending Finance (DIAPPROVE_KEPALA_UNIT)            Rp 125.295.000
= Cetak Rekap Honor all_active                       Rp 230.575.000
```

Dengan kata lain, **setelah bug Ekskur diperbaiki**, Scorecard akan sama dengan Cetak Rekap Honor jika report difilter `status=approved_finance`. Report `all_active` tetap lebih tinggi karena memang memasukkan pengajuan yang belum disetujui Finance.

---

## 3. Identifikasi Data & Entitas

### 3.1 Komponen Honor Ekskur

| Pemeriksaan | Hasil |
|---|---|
| `Schema::hasTable('honor_ekskurs')` | `false` |
| `Schema::hasTable('honor')` | `true` |
| `(new HonorEkskur)->getTable()` | `honor` |
| Baris tabel `honor` | 785 |
| Baris Honor Ekskur finance-approved (query langsung) | 382 |
| Hasil `getResolvedHonorEkskurs()` | **0 baris** |
| Total Ekskur finance-approved (report / simulasi resolusi) | **Rp 80.030.000** |

### 3.2 Rincian per sumber

| Sumber | Report all_active | Report approved_finance | Scorecard |
|---|---:|---:|---:|
| Non-Ekskur (event) | Rp 2.100.000 | Rp 1.200.000 | Rp 1.200.000 |
| Ekskur | Rp 175.250.000 | Rp 80.030.000 | **Rp 0** |
| Bina Prestasi Akademik | Rp 15.000.000 | Rp 3.600.000 | Rp 3.600.000 |
| Bina Prestasi Non-Akademik | Rp 7.350.000 | Rp 4.200.000 | Rp 4.200.000 |
| Pendalaman Materi | Rp 30.875.000 | Rp 16.250.000 | Rp 16.250.000 |
| **Total** | **Rp 230.575.000** | **Rp 105.280.000** | **Rp 25.250.000** |

Catatan: Scorecard event Non-Ekskur hanya Rp 1.200.000 karena dibatasi pada budget line yang lolos filter program/budget. Report memuat seluruh pengajuan Non-Ekskur aktif; pada dataset ini selisih Non-Ekskur all_active (Rp 2.100.000) berasal dari pengajuan yang belum disetujui Finance, bukan dari baris yang berbeda.

### 3.3 Rincian status

| Status | Jumlah baris | Fee | Total_amount |
|---|---:|---:|---:|
| `DIAPPROVE_FINANCE` | 554 | Rp 95.440.000 | Rp 105.280.000 |
| `DIAPPROVE_KEPALA_UNIT` | 618 | Rp 112.815.000 | Rp 125.295.000 |
| **All active** | **1.172** | **Rp 208.255.000** | **Rp 230.575.000** |

---

## 4. Kronologi & Forensik Query

Kasus ini bukan mutasi data. Tidak ada record yang berubah; perbedaan muncul karena dua halaman memakai **basis query dan status yang berbeda**.

### 4.1 Query Cetak Rekap Honor

[`CetakHonorController::cetakRekap()`](../../app/Http/Controllers/Cetak/CetakHonorController.php#L27-L250):

```php
if ($filterStatus === 'approved_finance') {
    $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE->value);
} elseif ($filterStatus === 'pending_finance') {
    $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value);
} else {
    // all_active: pending finance + approved finance
    $query->whereIn('status_approval', [
        StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
        StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
}
```

Total per kegiatan dihitung dari **`total_amount`**, yaitu `fee` + transport:

```php
'grand_total' => $group->sum('total_amount'),
```

[`PengajuanHonor::saving()`](../../app/Models/PengajuanHonor.php#L165-L174) menetapkan:

```php
$model->total_amount = ($model->fee) + ($model->transport ? $feeTransportVal : 0);
```

### 4.2 Query Scorecard

[`BudgetStat::getHonorSubmissionsTotal()`](../../app/Utils/Budget/BudgetStat.php#L1000-L1025) menghitung:

- honor event: `HonorNonEkskur.jumlah_honor` yang pengajuan honor-nya `DIAPPROVE_FINANCE`;
- honor non-event: hasil [`getNonEventHonorBudgetPhasesPerUnit()`](../../app/Utils/Budget/BudgetStat.php#L894-L957), yang di dalamnya memanggil `getResolvedHonorEkskurs()`.

Karena `getResolvedHonorEkskurs()` berhenti di pengecekan tabel yang salah, komponen Ekskur selalu kosong.

---

## 5. Analisis Akar Masalah (RCA)

### 5.1 `all_active` bukan "approved"

Label `all_active` mencakup pengajuan yang **sudah disetujui Kepala Unit tetapi belum disetujui Finance**. Ini bukan bug pada report; ini memang definisi filter defaultnya. Jika pengguna ingin membandingkan dengan Scorecard, gunakan `status=approved_finance`.

### 5.2 Bug tabel Honor Ekskur

[`BudgetStat::getResolvedHonorEkskurs()`](../../app/Utils/Budget/BudgetStat.php#L519-L521):

```php
if (!Schema::hasTable('honor_ekskurs') || !Schema::hasTable('pengajuan_honors')) {
    return collect();
}
```

Model [`HonorEkskur`](../../app/Models/HonorEkskur.php#L9):

```php
protected $table = 'honor';
```

Akibatnya:

- `Schema::hasTable('honor_ekskurs')` → `false`;
- method langsung `return collect()`;
- seluruh Honor Ekskur (Rp 80.030.000 finance-approved) hilang dari Scorecard, grafik kategori, dan perhitungan honor non-event.

Ini adalah **bug nyata**, bukan perbedaan definisi. Perbaikannya cukup mengarahkan pengecekan ke tabel yang benar, misalnya `Schema::hasTable((new HonorEkskur)->getTable())` atau `Schema::hasTable('honor')`.

### 5.3 Transport dan cakupan event

Report memakai `total_amount` (fee + transport) untuk semua sumber. Scorecard:

- event Non-Ekskur memakai `jumlah_honor` (fee saja);
- Ekskur/Binpres/PM memakai `calculated_amount`/`total_amount` (termasuk transport).

Pada dataset ini, 8 baris event Non-Ekskur memiliki `transport=0`, sehingga tidak ada selisih transport event. Namun secara umum, jika honor event memakai transport, report bisa lebih tinggi dari Scorecard meskipun statusnya sama.

### 5.4 Rekonsiliasi angka

```text
Event Non-Ekskur (approved finance)              Rp   1.200.000
Binpres Akademik (approved finance)              Rp   3.600.000
Binpres Non-Akademik (approved finance)          Rp   4.200.000
Pendalaman Materi (approved finance)             Rp  16.250.000
---------------------------------------------------------------
Subtotal Scorecard                               Rp  25.250.000
Honor Ekskur (approved finance, hilang)          Rp  80.030.000
---------------------------------------------------------------
Report approved_finance                          Rp 105.280.000
Pending Finance (KU approved)                    Rp 125.295.000
---------------------------------------------------------------
Report all_active                                Rp 230.575.000
```

---

## 6. Solusi & Tindakan

### Opsi A — Perbaiki bug Ekskur (direkomendasikan)

- Ubah pengecekan tabel di `getResolvedHonorEkskurs()` agar memakai tabel model yang benar (`honor`).
- Tambahkan regression test: Honor Ekskur finance-approved harus masuk ke `getHonorSubmissionsTotal()` dan ke kedua modal Scorecard.
- Verifikasi dampak hilir: kartu dashboard, grafik kategori/bulan, modal drill-down, dan laporan yang memakai `BudgetStat`.
- Setelah fix, Scorecard `Honorarium Disetujui` menjadi **Rp 105.280.000** dan sama dengan report `status=approved_finance`.

### Opsi B — Biarkan Scorecard, perjelas report

- Pertahankan Scorecard apa adanya.
- Ubah default report menjadi `approved_finance`, atau tampilkan badge/breakdown pending Finance secara eksplisit.
- Kelemahan: Scorecard tetap tidak memuat Honor Ekskur, sehingga bukan solusi akurasi.

### Opsi C — Selaraskan transport event

- Jika diperlukan, gunakan `total_amount` untuk honor event di Scorecard agar transport event ikut terhitung.
- Pada dataset ini tidak ada dampak karena transport event = 0; perbaikan ini bersifat pencegahan.

---

## 7. Verifikasi & Bukti

1. **Query langsung Honor Ekskur finance-approved**: 382 baris; total `total_amount` Rp 80.030.000; total `fee` Rp 70.550.000; transport teralokasi Rp 9.480.000.
2. **Simulasi resolusi transport Ekskur**: 382 grup bertanggal, 158 grup dengan transport; `calculated_amount` = **Rp 80.030.000** — sama dengan total report Ekskur.
3. **`getResolvedHonorEkskurs()`**: 0 baris (berhenti di `Schema::hasTable('honor_ekskurs')`).
4. **Scorecard**: event Rp 1.200.000 + Binpres/PM Rp 24.050.000 + Ekskur Rp 0 = Rp 25.250.000.
5. **Report**: all_active Rp 230.575.000; approved_finance Rp 105.280.000.
6. Dokumentasi tautan: **0 broken** (71 file / 363 link pada folder `docs/`, 73 file / 376 link untuk seluruh Markdown).

---

## 8. Rekomendasi & Status

**Rekomendasi utama:** perbaiki pengecekan tabel Honor Ekskur terlebih dahulu. Ini bug yang jelas dan menyebabkan Scorecard kehilangan Rp 80.030.000 honor yang sudah disetujui Finance.

Setelah bug diperbaiki:

- `status=approved_finance` → report dan Scorecard sama-sama **Rp 105.280.000**;
- `status=all_active` → report tetap **Rp 230.575.000** karena mencakup pending Finance Rp 125.295.000; perbedaan ini by design dan sebaiknya dijelaskan lewat label/badge.

**Status:** **Selesai / Terimplementasi.**

### 8.1 Tindak Lanjut Implementasi (2026-10-20)

1. **Perbaikan bug Honor Ekskur**
   - [`BudgetStat::getResolvedHonorEkskurs()`](../../app/Utils/Budget/BudgetStat.php#L505) sekarang memeriksa tabel fisik dari model `HonorEkskur` (`honor`), bukan tabel fiktif `honor_ekskurs`.
   - Regression test ditambahkan dengan skenario tabel `honor_ekskurs` tidak ada, memastikan Honor Ekskur finance-approved tetap masuk ke `getHonorSubmissionsTotal()` dan kedua modal Scorecard Budget.

2. **Tautan langsung ke Cetak Rekap Honor**
   - [`BudgetScorecardDetailHelper::honorPrintUrl()`](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php) menghasilkan URL `honor.cetak-rekap` dengan filter `format=per-kegiatan`, `organization` sesuai unit aktif, `bulan=all`, `status=approved_finance`, `in_out=all`, dan `source=all`.
   - Kartu KPI **Honorarium Disetujui** (Preparation) dan **Realisasi Honorarium** (Reporting) kini dapat diklik menuju halaman cetak.
   - Footer kedua modal juga menyediakan tombol **Buka Rekap Honor (Approved Finance)**.
   - Modal **Antrean Approval Finance** pada scorecard umum kini menautkan kartu **Pengajuan Honor** dan footer ke rekap honor dengan `status=pending_finance`.

3. **Verifikasi**
   - `php artisan test tests/Feature/Scorecard/BudgetScorecardDashboardTest.php tests/Unit/Scorecard/ScorecardDetailHelperTest.php` → lulus.
   - Regresi Budget/Honor/Scorecard → **284 test lulus**.
   - Full suite → **1044 test lulus, 5531 assertion, 0 failure**.
   - Setelah perbaikan, nilai honor Scorecard mengikuti basis `approved_finance`; report `all_active` tetap lebih tinggi karena memang memasukkan pengajuan yang masih menunggu Finance.
