# Investigasi Selisih Angka Honorarium pada Drill-down Scorecard Budget

> Pembaruan keputusan pengguna pada 20 Oktober 2026: basis honor diseragamkan menjadi **total pengajuan honor termasuk komponen tambahan** untuk scorecard, chart, rincian dan rekap. Laporan ini mempertahankan riwayat keputusan Opsi B sebelumnya; kontrak dan verifikasi terkini dicatat di [laporan perbaikan sinkronisasi](2026-10-20-perbaikan-sinkronisasi-angka-anggaran.md).

## 1. Metadata

| Item | Keterangan |
|---|---|
| Tanggal investigasi | 2026-10-20 |
| Pemicu | Pertanyaan pengguna: mengapa `Honorarium Disetujui` pada modal *Total Dana Dicairkan* berbeda dengan `Realisasi Honorarium` pada modal *Total Honor & Realisasi Budget* |
| Status | **Selesai — Opsi B diterapkan dan terverifikasi** |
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

**Keputusan perbaikan:** pengguna memilih **Opsi B**. Kedua kartu ringkasan kini dihitung dari satu sumber yang sama, yaitu `BudgetStat::getHonorSubmissionsTotal()` (pengajuan honor event + non-event yang disetujui). Pada data uji lokal, kedua modal sama-sama menampilkan **Rp 25.250.000**. Tabel kategori di bawah kartu tetap menampilkan alokasi fase pencairan/LPJ; subtitle modal kini menjelaskan perbedaan basis tersebut.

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

| Modal | Label | Sumber nilai (setelah Opsi B) |
|---|---|---|
| Total Dana Dicairkan (Preparation) | `Honorarium Disetujui` | `BudgetStat::getHonorSubmissionsTotal()` → pengajuan honor disetujui |
| Total Honor & Realisasi Budget (Reporting) | `Realisasi Honorarium` | `BudgetStat::getHonorSubmissionsTotal()` → pengajuan honor disetujui |

Sebelum perbaikan, preparation membaca kolom `persiapan` dan reporting membaca kolom `pelaporan` dari kategori `Honorarium Kegiatan` di `BudgetScorecardDetailHelper`. Nilai fase tersebut masih dapat dilihat pada tabel kategori, tetapi tidak lagi dipakai untuk kartu ringkasan honor.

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

### 8.1 Opsi A — Hitung eksak per budget line (rekomendasi jangka panjang)

- Ubah subquery pencairan/realisasi agar berkorelasi ke `anggaran_program_kerja.id`, bukan ke `tanggal_pelaksanaan_kegiatan.id`.
- Hapus distribusi `$porsi`; gunakan nilai subquery per line langsung.
- Hasil: kategori honor = transaksi honor sebenarnya + honor submissions; total event tetap sama.
- Tambahkan regression test yang memastikan transaksi operasional tidak "bocor" ke kategori honor.

### 8.2 Opsi B — Samakan metrik honor di kedua modal (dipilih)

- Hitung `Honorarium Disetujui` dan `Realisasi Honorarium` dari sumber honor submissions yang sama (PengajuanHonor/HonorNonEkskur/HonorEkskur/Binpres/PM).
- Kelebihan: kedua angka selalu sama dan mudah dipahami.
- Kekurangan: perbedaan fase pencairan vs LPJ tidak lagi terlihat.

### 8.3 Opsi C — Perjelas label tanpa mengubah logika

- Ganti label menjadi `Porsi Pencairan Kategori Honorarium` dan `Porsi Realisasi LPJ Kategori Honorarium`.
- Tambahkan catatan bahwa nilai kategori adalah alokasi proporsional, bukan transaksi honor murni.
- Cepat, tetapi tidak memperbaiki akurasi angka.

### 8.4 Keputusan & implementasi Opsi B (dipilih)

**Opsi B dipilih dan sudah diterapkan.** Perubahan yang dilakukan:

1. [`BudgetStat::getHonorSubmissionsTotal()`](../../app/Utils/Budget/BudgetStat.php#L1000) menghitung total pengajuan honor event (`HonorNonEkskur.jumlah_honor` yang `pengajuanHonor`-nya disetujui) ditambah honor non-event (Honor Ekskur, Bina Prestasi Akademik/Non-Akademik, Pendalaman Materi).
2. [`BudgetScorecardDetailHelper::getDetailData()`](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php#L73) menghitung nilai tersebut sekali, lalu meneruskannya ke `getDetailPreparation()` dan `getDetailReporting()`.
3. Kedua modal memakai nilai yang sama; label preparation `Honorarium Disetujui` dan reporting `Realisasi Honorarium` kini menampilkan angka identik.
4. Label `Pencairan Operasional` pada preparation diubah menjadi `Pencairan Non-Honor` agar sesuai dengan pengurangan honor submissions.
5. Subtitle kedua modal menjelaskan bahwa kartu honor memakai basis pengajuan honor disetujui, sementara tabel kategori tetap menampilkan alokasi fase pencairan/LPJ.

**Konsekuensi:** perbedaan fase pencairan vs LPJ untuk komponen honor tidak lagi terlihat pada kartu ringkasan. Jika kelak dibutuhkan angka honor eksak per budget line, Opsi A tetap dapat diterapkan sebagai penyempurnaan terpisah.

---

## 9. Verifikasi & Pengujian

1. **Reproduksi read-only sebelum perbaikan** pada data uji lokal: nilai `persiapan` Rp 63.816.367,41 dan `pelaporan` Rp 31.062.251,07 berhasil direproduksi.
2. **Verifikasi setelah Opsi B** pada data uji lokal: kedua modal sama-sama menampilkan **Rp 25.250.000**.
3. **Regression test baru** di [`tests/Feature/Scorecard/BudgetScorecardDashboardTest.php`](../../tests/Feature/Scorecard/BudgetScorecardDashboardTest.php): membuat event dengan honor submissions Rp 500.000, pencairan hanya pada line operasional Rp 400.000, dan tanpa realisasi LPJ; memastikan kedua kartu honor tetap Rp 500.000 (sebelum perbaikan, preparation akan menunjukkan Rp 700.000 karena alokasi proporsional).
4. **Sinkronisasi skema test**: kolom `id_anggaran_program_kerja` pada `realisasi_anggarans` ditambahkan ke skema SQLite test agar identik dengan produksi (migrasi `2026_09_25_110000`), karena relasi `RincianItemPencairanAnggaran` memicu sinkronisasi realisasi.
5. **Hasil test**:
   - Targeted: `php artisan test tests/Feature/Scorecard/BudgetScorecardDashboardTest.php tests/Unit/Scorecard/BudgetScorecardDetailHelperTest.php` — lulus.
   - Full suite: `php artisan test` — **1043 passed, 5481 assertions, 0 failure**.
6. **Regression test terkait**:
   - [`tests/Feature/Scorecard/BudgetScorecardDashboardTest.php`](../../tests/Feature/Scorecard/BudgetScorecardDashboardTest.php)
   - [`tests/Unit/Scorecard/BudgetScorecardDetailHelperTest.php`](../../tests/Unit/Scorecard/BudgetScorecardDetailHelperTest.php)
   - [`tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php`](../../tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php)
   - [`tests/Unit/Budget/`](../../tests/Unit/Budget/)

---

## 10. Rekomendasi

**Opsi B telah diterapkan** agar kedua kartu ringkasan honor konsisten. Untuk akurasi distribusi per kategori (bukan hanya kartu ringkasan), **Opsi A tetap direkomendasikan sebagai pengembangan lanjutan**: subquery pencairan/realisasi perlu dikorelasikan ke `anggaran_program_kerja.id`, bukan ke event, sehingga tabel kategori honor mencerminkan transaksi line honor yang sebenarnya.

**Status:** selesai untuk Opsi B; Opsi A menjadi backlog penyempurnaan.
