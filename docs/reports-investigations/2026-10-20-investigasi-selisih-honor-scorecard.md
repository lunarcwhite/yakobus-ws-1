# Investigasi Selisih Angka Honorarium pada Drill-down Scorecard Budget

## 1. Metadata

| Item | Keterangan |
|---|---|
| Tanggal investigasi | 2026-10-20 |
| Pemicu | Pertanyaan pengguna: mengapa `Honorarium Disetujui` pada modal *Total Dana Dicairkan* berbeda dengan `Realisasi Honorarium` pada modal *Total Honor & Realisasi Budget* |
| Status | **Temuan terverifikasi — menunggu keputusan perbaikan** |
| Modul | Dashboard Budget, Scorecard Budget, kategori `Honorarium Kegiatan` |
| Filter data uji | Tahun pelajaran aktif, semua unit, `exclude_all`, `only_approved_plh=true`, `strict_planning=false`, `approved_preparation=true`, `approved_reporting=true`, `only_budgeted=true` |

---

## 2. Ringkasan Eksekutif

Kedua angka **tidak berasal dari metrik honor yang sama**:

- `Honorarium Disetujui` mengambil kolom **`persiapan`** kategori `Honorarium Kegiatan`.
- `Realisasi Honorarium` mengambil kolom **`pelaporan`** kategori yang sama.

Perbedaan fase itu sendiri wajar: `persiapan` mengukur dana yang sudah dicairkan, sedangkan `pelaporan` mengukur realisasi yang sudah masuk LPJ disetujui. Namun investigasi menemukan masalah tambahan yang lebih serius: **kategori honor menerima alokasi proporsional dari pencairan/realisasi kategori lain**.

Penyebabnya, [`BudgetStat::getBudgetPhases()`](../../app/Utils/Budget/BudgetStat.php#L359-L418) mengambil total pencairan/realisasi **per event**, lalu membagikannya ke seluruh budget line berdasarkan porsi `total_budget_line` — bukan berdasarkan nominal transaksi pada masing-masing budget line. Akibatnya angka kategori `Honorarium Kegiatan` bukan murni transaksi honor.

Pada data uji lokal, selisih **Rp 32.754.116,34** terurai menjadi:

1. **Rp 31.565.446,92** — selisih fase riil: pencairan langsung pada budget line honor ada, realisasi LPJ langsung pada budget line honor nol.
2. **+ Rp 7.000.920,49** — pencairan kategori lain yang ikut dialokasikan ke kategori honor.
3. **− Rp 5.812.251,07** — realisasi kategori lain yang ikut dialokasikan ke kategori honor.

---

## 3. Identifikasi Entitas & Objek Audit

| Entitas | Nilai |
|---|---|
| Kategori honor | `Honorarium Kegiatan` (ID 1) |
| Event dalam filter | 367 event |
| Budget line kategori honor | 276 line |
| Total planning kategori honor | Rp 1.278.910.000 |
| Approved honor submissions (event + Bina Prestasi/Pendalaman Materi) | Rp 25.250.000 |
| Honor Ekskur pada dataset uji | Rp 0 |
| Pencairan langsung pada budget line honor | Rp 31.565.446,92 |
| Realisasi LPJ langsung pada budget line honor | Rp 0 |

Tidak ada anomali transaksi atau log audit pada kasus ini. Selisih murni berasal dari **definisi metrik dan formula alokasi**.

---

## 4. Kronologi & Forensik

Kasus ini bukan mutasi data, melainkan perbedaan hasil kalkulasi saat modal dibuka. Tidak ada record yang berubah; kedua modal memanggil helper yang sama dengan filter yang sama, tetapi membaca kolom fase yang berbeda.

---

## 5. Analisis Akar Masalah (RCA)

### 5.1 Dua label, dua fase

| Modal | Label | Sumber nilai |
|---|---|---|
| Total Dana Dicairkan (Preparation) | `Honorarium Disetujui` | [`BudgetScorecardDetailHelper.php:619`](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php#L619) → `persiapan` |
| Total Honor & Realisasi Budget (Reporting) | `Realisasi Honorarium` | [`BudgetScorecardDetailHelper.php:732`](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php#L732) → `pelaporan` |

### 5.2 Alokasi proporsional event-level

[`BudgetStat::getBudgetPhases()`](../../app/Utils/Budget/BudgetStat.php#L359-L418) menghitung:

```php
$porsi = (float) $line->total_budget_line / $eventSub['total_planning'];
$persiapanSql = ($eventSub['persiapan'] ?? 0) * $porsi;
$realisasiSql = ($eventSub['realisasi'] ?? 0) * $porsi;

'persiapan' => $persiapanSql + $eventMonthApprovedHonor,
'pelaporan' => $eventMonthApprovedHonor + $realisasiSql,
```

Subquery [`getPersiapanBudgetSubquery()`](../../app/Utils/Budget/BudgetPhaseCalculator.php#L261-L295) dan [`getRealisasiBudgetSubquery()`](../../app/Utils/Budget/BudgetPhaseCalculator.php#L438-L467) ber-scope **per event**, bukan per budget line. Karena itu:

- budget line honor menerima porsi dari total pencairan event, termasuk pencairan line operasional;
- budget line honor menerima porsi dari total realisasi event, termasuk realisasi line operasional;
- angka kategori honor menjadi **alokasi**, bukan penjumlahan transaksi honor yang sebenarnya.

### 5.3 Bukti data uji

| Komponen | Nilai |
|---|---:|
| Approved honor submissions (sama di kedua fase) | Rp 25.250.000 |
| `persiapan` kategori honor (sistem) | Rp 63.816.367,41 |
| `pelaporan` kategori honor (sistem) | Rp 31.062.251,07 |
| Alokasi pencairan (`persiapan` − submissions) | Rp 38.566.367,41 |
| Alokasi realisasi (`pelaporan` − submissions) | Rp 5.812.251,07 |
| Pencairan langsung line honor | Rp 31.565.446,92 |
| Realisasi langsung line honor | Rp 0 |
| **Selisih terlihat** | **Rp 32.754.116,34** |

Rekonsiliasi selisih:

```text
Selisih fase riil                         Rp 31.565.446,92
Over-allocation pencairan                 Rp  7.000.920,49
Over-allocation realisasi                -Rp  5.812.251,07
---------------------------------------------------------
Net selisih                               Rp 32.754.116,34
```

### 5.4 Mengapa honor submissions tidak menyelamatkan angka

`HonorNonEkskur`, honor ekskur, serta Bina Prestasi/Pendalaman Materi ditambahkan ke **kedua** fase dengan nilai yang sama. Komponen ini saling menghapus dalam selisih. Yang tersisa adalah perbedaan antara alokasi pencairan dan alokasi realisasi pada budget line honor.

---

## 6. Peta Navigasi Menu

1. Buka **Dashboard Budget**.
2. Klik kartu **Total Dana Dicairkan (Preparation)** → lihat `Honorarium Disetujui`.
3. Klik kartu **Total Honor dan Realisasi Budget (Reporting)** → lihat `Realisasi Honorarium`.

---

## 7. Dampak Hulu–Hilir

`BudgetStat::getBudgetPhasesPerCategory()` dan `getBudgetPhasesPerMonth()` dipakai oleh:

- [`BudgetStatsOverview`](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php#L71) — kartu dashboard;
- [`BudgetScorecardDetailHelper`](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php#L54) — seluruh modal drill-down;
- [`ScorecardCalculator`](../../app/Utils/Scorecard/ScorecardCalculator.php#L115) — metrik scorecard;
- [`ScorecardDetailHelper`](../../app/Utils/Scorecard/ScorecardDetailHelper.php#L251) — modal scorecard lain;
- [`AnggaranPerKategoriChart`](../../app/Filament/Widgets/Anggaran/AnggaranPerKategoriChart.php#L70) dan [`AnggaranPerBulanChart`](../../app/Filament/Widgets/Anggaran/AnggaranPerBulanChart.php#L69) — grafik kategori/bulan.

Perbaikan pada alokasi kategori harus memverifikasi kartu, modal, grafik, serta ekspor/cetak yang memakai helper terkait. Total global seharusnya tidak berubah jika penjumlahan per line sama dengan total per event; yang berubah adalah distribusi per kategori.

---

## 8. Opsi Perbaikan

### Opsi A — Hitung eksak per budget line (direkomendasikan)

- Ubah subquery pencairan/realisasi agar berkorelasi ke `anggaran_program_kerja.id`, bukan ke `tanggal_pelaksanaan_kegiatan.id`.
- Hapus distribusi `$porsi`; gunakan nilai subquery per line langsung.
- Hasil: kategori honor = transaksi honor sebenarnya + honor submissions; total event tetap sama.
- Tambahkan regression test yang memastikan transaksi operasional tidak "bocor" ke kategori honor.

### Opsi B — Samakan metrik honor di kedua modal

- Hitung `Honorarium Disetujui` dan `Realisasi Honorarium` dari sumber honor submissions yang sama (PengajuanHonor/HonorNonEkskur/HonorEkskur/Binpres/PM).
- Kelebihan: kedua angka selalu sama dan mudah dipahami.
- Kekurangan: perbedaan fase pencairan vs LPJ tidak lagi terlihat.

### Opsi C — Perjelas label tanpa mengubah logika

- Ganti label menjadi `Porsi Pencairan Kategori Honorarium` dan `Porsi Realisasi LPJ Kategori Honorarium`.
- Tambahkan catatan bahwa nilai kategori adalah alokasi proporsional, bukan transaksi honor murni.
- Cepat, tetapi tidak memperbaiki akurasi angka.

---

## 9. Verifikasi & Rencana Pengujian

1. **Reproduksi read-only** pada data uji lokal: nilai `persiapan` Rp 63.816.367,41 dan `pelaporan` Rp 31.062.251,07 berhasil direproduksi.
2. **Test yang perlu ditambahkan** (jika Opsi A dipilih):
   - Dua kategori (Honor dan Operasional) dengan pencairan/realisasi hanya pada line operasional → kategori honor harus **Rp 0**, bukan menerima alokasi.
   - Pencairan/realisasi hanya pada line honor → kategori honor harus sama dengan nominal transaksi line honor.
   - Jumlah seluruh kategori harus sama dengan total pencairan/realisasi event (tidak ada double counting).
3. **Regression test terkait**:
   - [`tests/Feature/Scorecard/BudgetScorecardDashboardTest.php`](../../tests/Feature/Scorecard/BudgetScorecardDashboardTest.php)
   - [`tests/Unit/Scorecard/BudgetScorecardDetailHelperTest.php`](../../tests/Unit/Scorecard/BudgetScorecardDetailHelperTest.php)
   - [`tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php`](../../tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php)
   - [`tests/Unit/Budget/`](../../tests/Unit/Budget/)

---

## 10. Rekomendasi

Gunakan **Opsi A** agar angka kategori pada dashboard dan modal mencerminkan transaksi budget line yang sebenarnya. Opsi B/C dapat diterapkan sebagai penyempurnaan label setelah akurasi alokasi diperbaiki.

**Status:** menunggu keputusan pengguna sebelum perubahan kode dilakukan.
