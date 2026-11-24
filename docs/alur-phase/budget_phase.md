# Dokumentasi Budget Phase — Dashboard Anggaran

## Fase pada cetak rekap project (28 Oktober 2026)

Filter Fase Budget di `/program-kerja/cetak-rekap` hanya menyediakan **Design, Planning, Preparation, dan Reporting**. Endpoint HTML, PDF dan Excel menolak `budget_phase=execution` serta nilai fase tidak dikenal dengan HTTP 422; parameter tidak dialihkan diam-diam ke fase lain. Alias lama `realisasi` tetap berarti Reporting dan `all` tetap mengikuti Planning sesuai kontrak sebelumnya. Tanpa parameter fase, default tetap Planning.

Metrik budget Execution sudah dihentikan pada kanal rekap ini. Helper Execution internal dan fase operasional Pelaksanaan beserta tugas serta gate menuju LPJ tetap dipertahankan. Rincian audit dan perbaikan: [opsi Execution cetak rekap](../reports-investigations/2026-10-28-investigasi-opsi-execution-cetak-rekap.md).

## Rincian Monitoring Budget sesuai filter (27 Oktober 2026)

Filter **Hanya event dengan selisih Design dan Planning** berada pada tabel Monitoring Budget dan awalnya nonaktif. Saat aktif, hanya baris event dengan nominal berbeda yang ditampilkan; perbandingan mengikuti sumber dana dan Approved Planning pada dashboard. Kartu dan grafik dashboard tidak dibatasi oleh filter tabel ini. Ringkasan grup project tetap mencakup semua event project sesuai filter sumber, termasuk event tanpa selisih. Rincian event serta tautan PDF/Excel rincian membawa pilihan filter tabel. Filter selisih pada form cetak rekap tetap terpisah dan dapat dipilih secara mandiri.

Keempat kolom fase pada Monitoring Budget membuka rincian melalui `EventBudgetDetailsHelper::getMonitoringDetailsAction()`. Filter dibaca saat modal dievaluasi, bukan disalin ketika tabel dibuat. `MonitoringBudgetDetails` memeriksa ulang akses event, unit, tahun, approval project dan filter sumber/tipe; total rincian diperiksa terhadap ekspresi subquery kolom yang sama.

- **Design:** snapshot dipilih per kelompok BOS/non-BOS; kelompok tanpa snapshot memakai pos Design aktif sesuai kontrak yang berlaku. Pos snapshot yang telah dihapus dari Planning tetap tercakup. Rincian per item RAB tingkat event.
- **Planning:** RAB terkini, event aktif dan syarat proposal ketika Approved Planning aktif. Rincian per item RAB tingkat event, bukan alokasi tanggal buatan.
- **Preparation:** Cash proporsional pengambilan + nominal rincian non-Cash + pengajuan honor selain ditolak Finance. Approved Preparation hanya membatasi pencairan operasional. Transaksi ber-FK frekuensi dikelompokkan per tanggal; pengajuan tanpa FK frekuensi tetap pada kelompok tingkat event/lintas periode. Honor hanya dihitung sekali pada bulan administratif pengajuan.
- **Reporting:** realisasi dan pengajuan honor mengikuti Approved Reporting serta sumber dana. Rincian per frekuensi menampilkan status LPJ; honor bulanan tampil terpisah karena tidak memiliki FK frekuensi.

Total utama modal adalah **total fase sesuai filter**, sama dengan angka yang diklik. Cash In/Defisit tampil sebagai rekonsiliasi terpisah dengan cakupan seluruh sumber dana event dan tidak mengubah total fase tersebut. Tautan lampiran nota tetap tersedia.

Modal memiliki keluaran PDF dan Excel melalui route `budget.event.details.export`. Keduanya memakai builder/dataset yang sama dengan modal dan membawa filter lengkap. Endpoint terautentikasi memeriksa ulang akses terhadap event; ID URL bukan bukti otorisasi. PDF memakai tabel/blok dan warna cetak eksplisit; Excel mempertahankan nominal numerik. Rekap project, cetak dokumen resmi dan dashboard Preparation terpisah tetap mengikuti kontraknya sendiri.

Helper lama masih digunakan oleh Approval Event, Approval Proposal, Approval LPJ, dan riwayat Design pada Relation Manager anggaran. Kontrak helper tanpa konteks filter tidak diubah secara global. Temuan dan batas verifikasi dicatat dalam [laporan perbaikan modal Monitoring Budget](../reports-investigations/2026-10-27-perbaikan-modal-monitoring-budget-empat-fase.md).

## Planning berjalan dan riwayat event nonaktif (27 Oktober 2026)

Planning berjalan mengecualikan event berstatus Non Active untuk seluruh role, termasuk role lintas unit. Aturan berlaku pada kalkulator fase, agregasi dashboard, kolom Planning project serta rekap PDF/Excel. Nilai anggaran tersimpan dan snapshot Design tetap dipertahankan. Approved Planning tetap mengikuti persetujuan proposal; approval project adalah filter yang berbeda.

Ringkasan menampilkan catatan terpisah di bawah tiga kartu agar kartu Design, Planning dan Approved Planning tetap ringkas. Catatan menyebut jumlah event nonaktif, nominal di luar Planning dan total sebelum pengecualian. Perbandingan antarhalaman harus menggunakan tahun, unit, approval project/proposal serta sumber dana/investasi yang sama.

Widget terakhir Dashboard Anggaran adalah **Event Nonaktif — Riwayat Anggaran**, setelah Monitoring Budget. Dataset mengikuti cakupan rekonsiliasi dashboard dan hanya memuat event dengan nominal Planning nonaktif tersimpan. Kolom utama: event/ID, project/unit, nominal dan aksi Rincian Anggaran; status menjadi kolom pilihan. Pagination tidak mengubah total. Modal menampilkan ID baris anggaran, item/keterangan, sumber dana dan nominal untuk penelusuran. Aksi memeriksa ulang cakupan akses server. PDF dan Excel rekap mencantumkan riwayat nonaktif secara terpisah dari Planning berjalan.

> **Dibuat:** 2026-07-17
> **Terakhir diperbarui:** 2026-10-22 (Pemisahan pengajuan Preparation dan pembayaran operasional tercatat)
> **Cakupan:** [BudgetPhaseCalculator.php](../../app/Utils/Budget/BudgetPhaseCalculator.php), [BudgetStat.php](../../app/Utils/Budget/BudgetStat.php), [EventBudgetDetailsHelper.php](../../app/Utils/Event/EventBudgetDetailsHelper.php), dan widget di [DashboardAnggaran.php](../../app/Filament/Pages/Anggaran/DashboardAnggaran.php)

---

> **Dashboard Preparation terpisah (2026-10-27):** kontrak baru seluruh pengajuan dan penerimaan dijelaskan di [Dashboard Preparation](dashboard_preparation.md). Definisi dashboard lama pada dokumen ini tetap berlaku selama pemisahan bertahap.

## Periode grafik Budget Overview (5 November 2026)

### Keseragaman filter dashboard

Seluruh chart mengikuti filter tahun, unit, approval project, sumber dana/investasi serta seleksi event yang sama. Selisih Design vs Planning membandingkan nilai per event sesuai sumber dana dan Approved Planning; scope itu juga diterapkan pada kartu, rincian unit, rekonsiliasi dan rekap web/PDF/Excel. Honor terpusat tanpa project berada di luar perbandingan event tersebut; honor ekskur mengikuti approval project dan hanya ikut bila project memiliki event yang lolos filter selisih. Hanya Event Berbudget menyaring keberadaan anggaran event, sementara honor rutin tetap mengikuti kontraknya sendiri.

Donut sumber dana memakai Planning event aktif dan mengikuti approval proposal jika Approved Planning aktif. Judul Budget Overview selalu menyebut basis **Planning** atau **Approved Planning**, tidak berpindah ke Design. Tahun pilihan yang berbeda dari tahun aktif tetap memakai tanggal snapshot sumber. Rincian implementasi dan verifikasi: [perbaikan filter chart](../reports-investigations/2026-11-05-perbaikan-filter-chart-dashboard-anggaran.md).

### Bulan dan tahun kalender

Grafik bulanan memisahkan **bulan dan tahun kalender asli**, lalu mengurutkannya kronologis. Filter tahun pelajaran tetap mengikuti cakupan project; kegiatan persiapan sebelum Juli atau sesudah Juni tidak dibuang. Label bertanda `*` menunjukkan bulan di luar Juli–Juni tahun pelajaran yang dipilih, untuk ditinjau tanpa mengubah tanggal secara otomatis.

Design, Planning dan pencairan operasional Preparation memakai bulan tanggal mulai event. Honor memakai bulan dan tahun administrasi pengajuan; tahun kosong tampil eksplisit sebagai **tahun belum diisi**, terpisah dari tahun yang diketahui. Grafik ini bukan arus kas berdasarkan tanggal pembayaran. Total fase, filter dan kontrak rekap PDF/Excel dipertahankan. Rincian investigasi: [periode Budget Overview](../reports-investigations/2026-11-05-investigasi-periode-budget-overview.md).

## 1. Overview: 5 Fase Budget

Sistem anggaran terbagi menjadi **5 fase** dengan sumber data berbeda:

```
Desain ──► Perencanaan ──► Persiapan ──► Pelaksanaan ──► Pelaporan
(Design)   (Planning)    (Preparation)  (Execution)    (Reporting)
```

| # | Fase | Nama Indonesia | Sumber Data Utama | Kolom Di-sum |
|---|------|----------------|-------------------|-------------|
| 1 | **Desain** | Design | `update_anggaran_program_kerja` (backup) → fallback `anggaran_program_kerja` | `total_budget_line` |
| 2 | **Perencanaan** | Planning | `anggaran_program_kerja` (data aktif) | `total_budget_line` |
| 3 | **Persiapan** | Preparation | Pencairan sesuai filter Approved Preparation (Cash proporsional pengambilan) + `pengajuan_honors` Non-Ekskur, Ekskur, Bina Prestasi dan Pendalaman Materi selain `DIREJECT_FINANCE` | `jumlah_pengajuan` (Cash proporsional) + `total_amount` honor |
| — | **Honor** | Honor | `pengajuan_honors`: Preparation mencakup seluruh pengajuan selain ditolak Finance; Reporting hanya Approved Finance saat Approved Reporting aktif, selain ditolak saat filter itu nonaktif | Basis nominal tetap total pengajuan, bukan realisasi nota; besar Preparation dan Reporting dapat berbeda |
| 4 | ~~**Pelaksanaan**~~ | ~~Execution~~ | `penggunaan_anggaran` via `tanggal_frekuensi_pelaksanaan_projects` (sudah tidak ditampilkan di Dashboard, digantikan Realisasi di LPJ) | `jumlah` |
| 5 | **Pelaporan** | Reporting | `realisasi_anggaran` via `tanggal_frekuensi_pelaksanaan_projects` + `pengajuan_honor` (Non-Ekskur & Ekskur `DIAPPROVE_FINANCE`) | `total` + `total_amount` honor |

### Relasi Antar Tabel

```
ProgramKerja (Project)
  │
  ├── ProkerIsEkskur (Penanda Project Ekstrakurikuler)
  │     └── Ekstrakurikuler ──► HonorEkskur (Honor Pelatih WS-2) ──► PengajuanHonor
  │
  └── TanggalPelaksanaanKegiatan (Event)
        │
        ├── AnggaranProgramKerja (Budget Line aktif; input_phase: 'Desain'/'Perencanaan')
        │     │
        │     ├── UpdateAnggaranProgramKerja (Backup fase Desain; FK: id_tgl_event)
        │     └── HonorNonEkskur (Honor Panitia Internal) ──► PengajuanHonor
        │
        ├── PengajuanPencairanAnggaran (Pengajuan pencairan)
        │     └── RincianItemPencairanAnggaran (Rincian item yang dicairkan)
        │
        └── TanggalFrekuensiPelaksanaanProject (Frekuensi/occurrence event)
              ├── PenggunaanAnggaran (Realisasi penggunaan — fase Pelaksanaan)
              └── RealisasiAnggaran (Realisasi LPJ — fase Pelaporan)
```

---

## 2. BudgetPhaseCalculator — API Reference

**File:** [app/Utils/Budget/BudgetPhaseCalculator.php](../../app/Utils/Budget/BudgetPhaseCalculator.php)

### 2.1 Aturan Umum BOS Filter

Semua method menerima parameter `$excludeBos` (default: `true`) dan `$onlyBos` (default: `false`):

| Parameter | Pola SQL |
|-----------|----------|
| `excludeBos=true` | `WHERE (id_sumber_dana IS NULL OR id_sumber_dana NOT IN (SELECT id FROM sumber_danas WHERE slug='bos'))` |
| `onlyBos=true` | `WHERE id_sumber_dana IN (SELECT id FROM sumber_danas WHERE slug='bos')` |

> **IMPORTANT:** Pola `excludeBos` secara eksplisit mengikutsertakan baris dengan `id_sumber_dana = NULL`. Ini adalah aturan standar — setiap penyimpangan dari pola ini adalah bug.

### 2.2 `getDesignBudget($event, $excludeBos, $onlyBos)`

**Aturan:** Cek snapshot (`update_anggaran_program_kerja`) per event dan kelompok sumber **BOS/non-BOS**.
- **Jika ada snapshot untuk kelompok sumber tersebut:** SUM `total_budget_line` snapshot, termasuk pos yang dihapus saat Planning. Kategori dan sumber mengikuti snapshot asli.
- **Jika kelompok sumber tersebut belum disnapshot:** SUM pos Design aktif (`input_phase` bukan `Planning`, termasuk null) pada kelompok sumber tersebut.
- **Semua sumber:** Design non-BOS + Design BOS. Snapshot non-BOS tidak boleh menyembunyikan Design BOS yang belum disnapshot, atau sebaliknya. Calculator PHP, subquery SQL, BudgetStat dan BudgetItemCounter memakai aturan yang sama.

**Digunakan oleh:** Widget yang perlu mengetahui "original design budget" sebelum diubah di fase perencanaan.

### 2.2.1 Rekonsiliasi sumber dan kategori project

SPP berarti **seluruh non-BOS**, termasuk donasi/sumber lain dan sumber yang belum diisi. Investasi adalah kategori project, bukan sumber dana. `BudgetReconciliation` membagi Design dan Planning menjadi empat bagian yang tidak beririsan:

| Kategori project | SPP / non-BOS | BOS |
|---|---:|---:|
| Non-investasi | A | B |
| Investasi | C | D |

Total = A + B + C + D. Total sumber BOS = B + D; total investasi = C + D. Keduanya tidak boleh dijumlahkan lagi menjadi grand total karena D akan terhitung dua kali. Link kategori investasi yang duplikat tidak menggandakan nominal: kategorisasi memakai keberadaan relasi, bukan join yang melipatgandakan baris anggaran.

Ringkasan RKT, Budget Project dan antrean approval menampilkan Design serta Planning dari project pada hasil filter/pencarian tabel. Ringkasan dashboard, modal dan rekap mengikuti filter masing-masing. Bandingkan fase, tahun, unit, status approval project dan sumber/kategori yang sama; antrean approval dengan subset project berbeda tidak harus memiliki total yang sama dengan semua project approved pada dashboard.

`only_bos` tetap berarti B dan `only_investasi` tetap berarti C, kini dilabeli eksplisit. Pilihan `only_bos_investasi` menampilkan D; `show_all` memuat A–D. Cetak rekap normal dan investasi menamai fase bawaan sebagai Planning; alias URL lama `budget_phase=all` dinormalisasi ke Planning karena sebelumnya juga menghitung anggaran aktif. Cetak detail Project memakai Planning semua sumber dan diberi label demikian.

Excel menyimpan angka numerik asli; format tampilan maksimal dua desimal. Jika penjumlahan empat sel yang ditampilkan berbeda dari pembulatan total, browser/PDF menampilkan selisih pembulatan. Ini keterangan tampilan, bukan transaksi tambahan atau perubahan nominal tersimpan.

### 2.3 `getPlanningBudget($event, $excludeBos, $strictPlanning, $onlyBos)`

**Aturan:** Selalu dari `anggaran_program_kerja` (tabel aktif).
- **Jika `strictPlanning=false`:** SUM semua `total_budget_line`
- **Jika `strictPlanning=true` (Approved Planning aktif):** SUM anggaran aktif hanya untuk event dengan proposal pada status final `StatusApprovalProposal::readyForPersiapan()`: `DIAPPROVE_FINANCE`, `DIAPPROVE_KEPALA_UNIT`, atau `DIAPPROVE_UNIT`, sesuai jalur approval yang sudah berlaku. Proposal belum ada, masih diajukan/dieskalasi, atau ditolak tidak berkontribusi pada Planning. Snapshot Design dan approval project bukan pengganti approval proposal. Status Executive Director pada jalur eskalasi belum termasuk status siap Persiapan; tidak menambah status baru secara sepihak.
- Toggle nonaktif tetap menghitung seluruh Planning sesuai filter, tanpa syarat proposal. Filter tahun, unit, approval project dan sumber dana tetap berlaku terpisah. Aturan yang sama dipakai kartu, grafik fase/bulanan/kategori/sumber dana, monitoring, rincian dan rekap web/PDF/Excel. Toggle hanya menyaring nominal Planning; Design, Preparation dan Reporting tetap mengikuti aturan masing-masing. Event tanpa proposal approved dapat tetap tampil pada monitoring dengan Planning nol untuk mempertahankan informasi fase lain.

**Digunakan oleh:** Widget monitoring yang perlu membedakan "planning yang sudah di-approve" vs "semua planning".

**Kontrak rekonsiliasi (20 Oktober 2026):** total RKT memakai **Design** untuk project hasil filter tabel (SPP, non-investasi). Honor scorecard, rincian, chart dan rekap mengacu pada **total pengajuan honor**, termasuk komponen tambahan, sesuai filter persetujuan honor. Preparation mempertahankan filter approval pencairan yang independen dari filter approval honor/Reporting. Detail angka menyediakan seluruh event dan tambahan honor pembentuk total. Nominal tampil maksimal dua desimal; data tersimpan dan nilai numerik Excel tetap presisi. Lihat [laporan perbaikan](../reports-investigations/2026-10-20-perbaikan-sinkronisasi-angka-anggaran.md).

**Keputusan 21 Oktober 2026 menggantikan kesamaan cakupan honor antar fase:** Preparation memuat semua pengajuan honor selain ditolak Finance, termasuk yang menunggu persetujuan. Reporting mengikuti Approved Reporting; default hanya Approved Finance. Toggle Approved Preparation hanya mengatur pencairan operasional. Aturan ini berlaku pada kartu, sumber rincian, chart, monitoring, serta rekap web/PDF/Excel. Helper operasional LPJ/plafon yang menghitung honor approved tidak diubah.

**Label dan rasio:** Serapan Pencairan = Preparation / Planning × 100%; Serapan LPJ pada monitoring = Reporting / Planning × 100% (Reporting mencakup pengajuan honor). Rasio Reporting / Preparation membandingkan nominal, bukan jumlah LPJ selesai. Hasil di atas 100% berarti pembilang melebihi penyebut. Sisa dashboard = maksimum nol dari Planning dikurangi maksimum nol dari (Preparation − Cash In + Defisit), bukan saldo kas. Sisa alokasi di rincian Planning/per kategori belum memasukkan Cash In/Defisit.

**Pemisahan pengajuan dan pembayaran (22 Oktober 2026):** Kartu memakai judul **Total Cash Diambil & Pengajuan Non-Cash/Honor (Preparation)**. Total fase tetap mengikuti aturan di atas, sehingga bukan total pembayaran selesai. Dua informasi tambahan menggunakan `BudgetPhaseCalculator::getRecordedDisbursements()` dan tampil konsisten pada kartu, modal, rekap web, PDF dan Excel:

- **Cash Sudah Diambil (Non-Honor):** rincian item operasional Approved Finance dikalikan proporsi jumlah pengambilan terhadap total pencairan.
- **Sudah Ditransfer (Catatan Finance, Non-Honor):** rincian item Transfer PIC/Langsung Approved Finance dengan catatan `pengajuan_anggaran_transfer.tanggal_pembayaran` terisi melalui `transfer_pencairan_anggaran`. Sesuai keputusan pengguna, unggah bukti transfer tidak diwajibkan untuk metrik ini. Ini catatan administratif Finance, bukan verifikasi mutasi bank.

Kedua angka membawa cakupan event/unit/tahun/approval project/sumber dana yang sama. Toggle Approved Preparation hanya mengubah total fase; angka pembayaran tetap mensyaratkan Approved Finance. Pengajuan honor tidak dihitung sebagai pembayaran dan tidak dijumlahkan kembali dengan total Preparation.

### 2.4 `getExecutionBudget($event, $excludeBos, $onlyBos)`

> **Status per 2026-07-30:** Method dan subquery-nya TIDAK lagi digunakan di widget Dashboard Anggaran karena alur penggunaan anggaran sudah digantikan oleh Realisasi di LPJ. Method tetap dipertahankan di `BudgetPhaseCalculator` untuk backward compatibility query internal (`BudgetStat::getBudgetPhases()`). Lihat ponytail comment di source code.

**Aturan:** SUM `jumlah` dari `penggunaan_anggaran` yang terkait dengan event melalui:
```
TanggalPelaksanaanKegiatan → TanggalFrekuensiPelaksanaanProject → PenggunaanAnggaran
```

BOS filter dilakukan via `id_item_anggaran` (karena `penggunaan_anggaran` tidak punya kolom `id_sumber_dana`).

### 2.5 `getRealisasiBudget($event, $excludeBos, $onlyBos)`

**Aturan:** SUM `total` dari `realisasi_anggaran` yang terkait dengan event melalui:
```
TanggalPelaksanaanKegiatan → TanggalFrekuensiPelaksanaanProject → RealisasiAnggaran
```

BOS filter via `id_item_anggaran`.

### 2.6 Subquery Methods

Digunakan di Filament Table / widget untuk efisiensi (single query dengan `addSelect()`):

| Method | Mengembalikan |
|--------|--------------|
| `getDesignBudgetSubquery($excludeBos, $onlyBos)` | Subquery dengan CASE: backup exists → SUM backup, else SUM aktif |
| `getPlanningBudgetSubquery($excludeBos, $strictPlanning, $onlyBos)` | Jika strict: SUM aktif untuk event dengan proposal disetujui (readyForPersiapan). Jika tidak: SUM aktif tanpa syarat proposal |
| `getExecutionBudgetSubquery($excludeBos, $onlyBos)` | SUM `jumlah` dari `penggunaan_anggaran` via frekuensi |
| `getRealisasiBudgetSubquery($excludeBos, $onlyBos)` | SUM `total` dari `realisasi_anggaran` via frekuensi |
| `getPersiapanBudget($event, $excludeBos, $onlyBos)` / `getPersiapanBudgetSubquery()` | SUM `jumlah_pengajuan` dari `rincian_item_pencairan_anggarans` JOIN `pengajuan_pencairan_anggarans` WHERE `status_approval = DIAPPROVE_FINANCE` (Untuk `jenis_pencairan_anggaran = 'Cash'`, hanya menghitung proporsi yang sudah diambil via `pengajuan_anggaran_diambil`) |
| `getHonorBudget($event, $excludeBos, $onlyBos, $approvedOnly)` / `getHonorBudgetSubquery()` | SUM `pengajuan_honors.total_amount`; default Approved Finance. Dashboard Preparation mengirim `false` untuk seluruh pengajuan selain ditolak Finance; Reporting mengikuti filter Approved Reporting. |
| `getCashInBudget($event)` / `getCashInBudgetSubquery()` | SUM `jumlah_yang_dikembalikan` dari `cash_ins` via `tanggal_frekuensi_pelaksanaan_projects` |
| `getTotalCashInForEvents(array $eventIds)` | Menghitung array total `CashIn` beserta pecahan `cash` & `transfer` untuk daftar event ID |
| `getDefisitBudget($event)` / `getDefisitBudgetSubquery()` | SUM `jumlah_defisit` dari `defisits` via `tanggal_frekuensi_pelaksanaan_projects` |
| `getTotalDefisitForEvents(array $eventIds)` | Menghitung array total `Defisit` beserta pecahan `cash` & `transfer` untuk daftar event ID |
| `getNetPersiapanBudgetTotal($event)` | Total persiapan bersih: `Persiapan Gross - Cash In + Defisit` |

### 2.7 `applyFilters($query, $excludeBos, $excludeInvestasi, $onlyBudgeted, $onlyBos, $onlyInvestasi)`

Menerapkan filter global pada query `TanggalPelaksanaanKegiatan`:
1. **Investasi:** `whereHas('programKerja', fn($q) => $q->has('programKerjaInvestasi'))` / `doesntHave`
2. **OnlyBudgeted:** Filter `whereHas('anggaranProgramKerja', ...)` dengan logika BOS
3. **Non-budgeted BOS:** `orWhereDoesntHave('anggaranProgramKerja')` untuk tetap menampilkan event tanpa budget

### 2.8 `determineExclusions($filter)`

Menerjemahkan string filter dashboard menjadi boolean:
| Filter String | exclude_bos | exclude_investasi | only_bos | only_investasi |
|---------------|-------------|-------------------|----------|----------------|
| `exclude_all` | true | true | false | false |
| `exclude_bos` | true | false | false | false |
| `exclude_investasi` | false | true | false | false |
| `show_all` | false | false | false | false |
| `only_bos` | false | true | true | false |
| `only_investasi` | true | false | false | true |

### 2.9 EventBudgetDetailsHelper — Modal Detail Action Reference

**File:** [app/Utils/Event/EventBudgetDetailsHelper.php](../../app/Utils/Event/EventBudgetDetailsHelper.php)

Menyediakan modal aksi Filament untuk melihat rincian item anggaran di setiap fase pada widget/tabel:

| Method Action | Modal Heading | Fase | Sumber Data Utama Modal |
|---------------|---------------|------|-------------------------|
| `getDesignBudgetDetailsAction()` | Detail Anggaran Awal (Desain) Event | Desain | `update_anggaran_program_kerja` (fallback `anggaran_program_kerja`) |
| `getBudgetDetailsAction()` | Detail Anggaran Event | Perencanaan | `anggaran_program_kerja` (menampilkan badge perubahan vs Desain) |
| `getPreparationBudgetDetailsAction()` | Detail Anggaran Persiapan Event | Persiapan | `rincian_item_pencairan_anggarans` (`DIAPPROVE_FINANCE`; Cash hanya yang diambil) + `rincian_honor` dengan pengajuan selain ditolak Finance + `cash_ins` (Rincian & Total Pengembalian Dana CashIn) |
| `getExecutionBudgetDetailsAction()` | Detail Anggaran Pelaksanaan Event | Pelaksanaan | `penggunaan_anggarans` via `tanggal_frekuensi_pelaksanaan_projects` |
| `getReportingBudgetDetailsAction()` | Detail Anggaran Pelaporan Event | Pelaporan | `realisasi_anggarans` (lengkap dengan link attachment Nota, badge Auto Sync Transfer vs Manual, seksi rincian CashIn, seksi rincian Defisit LPJ, dan kartu ringkasan Net Disbursed vs Realisasi) + `rincian_honor` (`DIAPPROVE_FINANCE`) |

---

## 3. BudgetStat — API Reference

**File:** [app/Utils/Budget/BudgetStat.php](../../app/Utils/Budget/BudgetStat.php)

**Budget Formula:** `q1_kuantitas * q2_frekuensi * q3_volume * harga_satuan`

> **Catatan:** `BudgetStat` menggunakan formula perkalian komponen, sedangkan `BudgetPhaseCalculator` menggunakan `total_budget_line` (yang juga hasil dari formula yang sama, tapi pre-computed di database). Secara semantik sama, tapi pendekatan berbeda.

### 3.1 `getBudgetStats($filters)`

**Base query builder** untuk semua perhitungan di `BudgetStat`. Fallback ke session jika filter tidak diberikan:
```php
$excludeBos = $filters['exclude_bos'] ?? session('dashboard_exclude_bos', true);
```

**Penanganan Filter Tahun Pelajaran & Presedensi:**
- Jika `$filters['tahun_pelajaran']` disediakan, `BudgetStat` menerapkan `->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)` pada `AnggaranProgramKerja` dan relasi `whereHas('programKerja')` serta `whereHas('tanggalPelaksanaanKegiatan')`.
- Hal ini menjamin bahwa pemilihan tahun ajaran di dashboard tidak akan berbenturan (terkunci) oleh `session('tahun_pelajaran_aktif')` pada topbar switcher.

**Pola BOS berbeda dari BudgetPhaseCalculator:**
- `BudgetStat`: `whereDoesntHave('sumberDana', fn($q) => $q->where('slug', 'bos'))`
- `BudgetPhaseCalculator`: `WHERE (id_sumber_dana IS NULL OR id_sumber_dana NOT IN (...))`

> ⚠️ **Potensi edge case berbeda:** `whereDoesntHave` tidak akan menghitung baris dengan `id_sumber_dana = NULL` (karena tidak ada relasi `sumberDana` yang cocok). Sebaliknya, `BudgetPhaseCalculator` dengan `whereNull` + `whereNotIn` akan tetap menghitungnya. Ini bisa menghasilkan total berbeda untuk event yang item anggarannya belum diset sumber dananya.

### 3.2 `getBudgetPhases($filters)`

**Method agregasi fase anggaran** — memuat `AnggaranProgramKerja` dengan SQL subqueries (`budget_persiapan`, `budget_pelaksanaan`, `budget_realisasi`) dan eager loading:
- `itemAnggaran.kategoriItemAnggaran`
- `honorNonEkskurs.pengajuanHonor` (dengan `withoutGlobalScope` jika filter tahun ajaran aktif)

Kemudian menghitung aggregate per fase, menggabungkan honor ekstra, dan mendukung grouping per kategori / bulan.

### 3.3 `getBudgetPhasesPerCategory($filters)` dan `getBudgetPhasesPerMonth($filters)`

Wrapper di atas `getBudgetPhases()` yang mengelompokkan hasil per kategori atau per bulan.

### 3.4 `getDeletedBackupLines($filters)`

Query untuk `UpdateAnggaranProgramKerja` yang "orphaned" (FK `id_anggaran_program_kerja` NULL atau record aslinya sudah dihapus), juga mendukung `$filters['tahun_pelajaran']` dengan `withoutGlobalScope`.

---

## 4. Widget Mapping

### 4.1 Widget mana menggunakan kalkulator yang mana

| Widget | BudgetPhaseCalculator | BudgetStat | Query Sendiri | Catatan |
|--------|:---:|:---:|:---:|------|
| **BudgetPhaseChartWidget** | ✅ applyFilters + subqueries (tanpa pelaksanaan) | — | Base query (join event→proker→org), addSelect subqueries | Fase Pelaksanaan dihapus dari chart |
| **AnggaranPerBulanChart** | ✅ determineExclusions | ✅ getBudgetPhasesPerMonth | — | |
| **AnggaranPerKategoriChart** | ✅ determineExclusions | ✅ getBudgetPhasesPerCategory | — | |
| **BudgetStatsOverview** | ✅ determineExclusions | ✅ getBudgetPhasesPerCategory | — | Stat tile Pelaksanaan dihapus |
| **SumberDanaDonutChart** | ✅ determineExclusions | — | ✅ Query AnggaranProgramKerja + join sumber_danas | |
| **TopProjectsChart** | ✅ determineExclusions | — | ✅ Query AnggaranProgramKerja + join proker | *(Dinonaktifkan / disembunyikan via `canView(): false`)* |
| **MonitoringBudget** | ✅ applyFilters + subqueries (tanpa pelaksanaan) + EventBudgetDetailsHelper (4 modal) | — | Query event + join + addSelect subqueries | Kolom Execution Budget dihapus |

### 4.2 Fase per Widget

| Widget | Desain | Perencanaan | Persiapan | Pelaksanaan | Pelaporan |
|--------|:---:|:---:|:---:|:---:|:---:|
| **BudgetPhaseChartWidget** | ✅ subquery | ✅ subquery | ✅ subquery + honor | ❌ (dihapus) | ✅ subquery + honor |
| **AnggaranPerBulanChart** | ✅ | ✅ | ✅ | ❌ | ✅ |
| **AnggaranPerKategoriChart** | ✅ | ✅ | ✅ | ❌ | ✅ |
| **MonitoringBudget** | ✅ subquery (modal) | ✅ subquery (modal) | ✅ subquery + honor (modal) | ❌ (dihapus) | ✅ subquery + honor (modal) |
| **BudgetStatsOverview** | ✅ | ✅ | ✅ (via persiapan) | ❌ (dihapus) | ✅ |
| **SumberDanaDonutChart** | ✅/✅ (toggle) | ✅/✅ (toggle) | ❌ | ❌ | ❌ |
| **TopProjectsChart** | ✅/✅ (toggle) | ✅/✅ (toggle) | ❌ | ❌ | ❌ *(Widget dinonaktifkan)* |
| **BudgetHealthAlerts** | ❌ | ✅ subquery | ✅ subquery + honor | ❌ | ❌ |

---

## 5. Known Issues & Discrepancies

> **Status per 2026-07-17:** 5 dari 8 issue telah diperbaiki (✅). 3 issue tersisa memerlukan perubahan di BudgetStat yang dampaknya lebih luas (⚠️).

### 🔴 CRITICAL

#### 5.1 ✅ FIXED — TopProjectsChart — BOS Filter `excludeBos` Menghilangkan NULL `id_sumber_dana`

**File:** [TopProjectsChart.php:62-65](../../app/Filament/Widgets/Anggaran/TopProjectsChart.php#L62-L65)

**Masalah (sebelum fix):** Menggunakan `whereNotIn` **tanpa** `orWhereNull('id_sumber_dana')`. Di SQL, `NULL NOT IN (...)` mengevaluasi ke `NULL`/false, sehingga semua baris dengan `id_sumber_dana IS NULL` akan **hilang** dari hasil.

**Fix:** Diganti dengan pola standar BudgetPhaseCalculator:
```php
$query->where(function ($w) {
    $w->whereNull('anggaran_program_kerja.id_sumber_dana')
      ->orWhereNotIn('anggaran_program_kerja.id_sumber_dana', function ($sq) {
          $sq->select('id')->from('sumber_danas')->where('slug', 'bos');
      });
});
```

---

### 🟡 HIGH

#### 5.2 ✅ FIXED — AnggaranPerBulanChart & AnggaranPerKategoriChart — `strict_planning` Tidak Konsisten Antara Heading dan Chart

**File:** [AnggaranPerBulanChart.php](../../app/Filament/Widgets/Anggaran/AnggaranPerBulanChart.php), [AnggaranPerKategoriChart.php](../../app/Filament/Widgets/Anggaran/AnggaranPerKategoriChart.php)

**Masalah (sebelum fix):** `getHeading()` meneruskan `strict_planning` ke BudgetStat, tapi `getOptions()` tidak.

**Fix:** Menambahkan `$strictPlanning` dan meneruskannya ke `getBudgetPhasesPerMonth()` / `getBudgetPhasesPerCategory()` di dalam `getOptions()`.

---

#### 5.3 ✅ FIXED — MonitoringBudget & BudgetHealthAlerts — `withSum` Pencairan Tidak Konsisten dengan `getPersiapanBudgetSubquery()`

**File:** [MonitoringBudget.php](../../app/Filament/Widgets/Anggaran/MonitoringBudget.php), [BudgetHealthAlerts.php](../../app/Filament/Widgets/Anggaran/BudgetHealthAlerts.php)

**Masalah (sebelum fix):** Kedua widget menggunakan `withSum` pada relasi `pengajuanPencairanAnggaran` dengan filter BOS inline (kolom `total_pencairan`), berbeda dengan `getPersiapanBudgetSubquery()` (kolom `jumlah_pengajuan`).

**Fix:** `withSum` diganti dengan `addSelect(['budget_pencairan_persiapan' => BudgetPhaseCalculator::getPersiapanBudgetSubquery(...)])`. Import `StatusApprovalPencairanAnggaran` yang sudah tidak digunakan dihapus.

---

### 🟠 MEDIUM

#### 5.4 ✅ FIXED — BudgetStat vs BudgetPhaseCalculator — Pola BOS Filter Berbeda

| Kalkulator | Pola excludeBos |
|------------|----------------|
| **BudgetPhaseCalculator** | `WHERE (id_sumber_dana IS NULL OR id_sumber_dana NOT IN (SELECT id FROM sumber_danas WHERE slug='bos'))` |
| **BudgetStat (sebelum fix)** | `whereDoesntHave('sumberDana', fn($q) => $q->where('slug', 'bos'))` |

**Masalah (sebelum fix):** `whereDoesntHave` tidak menghitung baris dengan `id_sumber_dana = NULL`.

**Fix:** `getBudgetStats()` dan `getDeletedBackupLines()` di BudgetStat sekarang menggunakan pola `whereNull + whereNotIn` subquery, konsisten dengan BudgetPhaseCalculator.

---

#### 5.5 ✅ FIXED — BudgetStatsOverview — Variable Naming Confusion

**File:** [BudgetStatsOverview.php](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php)

**Masalah (sebelum fix):**
1. Variable `$totalRealisasi` menampung `persiapan` — menyesatkan
2. Formula `$totalDicairkan = persiapan - pelaporan` tidak intuitif

**Fix:** 
- Rename `$totalRealisasi` → `$totalPersiapan`
- Hapus variable `$totalDicairkan`, stat "Total Dana Dicairkan" sekarang langsung menggunakan `$totalPersiapan`

---

#### 5.6 ✅ FIXED — BudgetStat::getBudgetStats() — Implicit Session Coupling

**File:** [BudgetStat.php:21-24](../../app/Utils/Budget/BudgetStat.php#L21-L24)

**Masalah (sebelum fix):** `getBudgetStats()` dan `getDeletedBackupLines()` menggunakan session fallback:
```php
$excludeBos = isset($filters['exclude_bos']) ? (bool) $filters['exclude_bos'] : session('dashboard_exclude_bos', true);
```

Session ditulis oleh `BudgetStatsOverview` dan `MonitoringBudget` — jika widget-widget ini gagal render, BudgetStat membaca nilai stale.

**Fix:** 
- Session fallback diganti dengan default langsung: `$excludeBos = (bool) ($filters['exclude_bos'] ?? true);`
- Blok `session([...])` dihapus dari `BudgetStatsOverview` dan `MonitoringBudget`

---

### 🔵 LOW

#### 5.7 ✅ FIXED — BudgetStat::getBudgetPhases() — N+1 Performance Pattern

Memuat semua baris `AnggaranProgramKerja` dengan eager loading 6+ relasi, lalu menghitung aggregate di PHP. Untuk dataset besar (>1000 baris), ini akan lambat.

**Fix:** 
- Hanya 2 eager load tersisa: `itemAnggaran.kategoriItemAnggaran` dan `honorNonEkskurs.pengajuanHonor` (honor tetap perlu PHP untuk month-splitting)
- `persiapan`, `pelaksanaan`, `realisasi` sekarang dihitung via SQL `addSelect()` menggunakan BudgetPhaseCalculator subqueries
- Join `tanggal_pelaksanaan_kegiatan` dan left join `update_anggaran_program_kerja` untuk direct column access

---

#### 5.8 ℹ️ NOT A BUG — SumberDanaDonutChart — Pendekatan BOS Filter Berbeda (Tapi Benar)

**File:** [SumberDanaDonutChart.php:57-64](../../app/Filament/Widgets/Anggaran/SumberDanaDonutChart.php#L57-L64)

Pendekatan join langsung ke `sumber_danas` dengan filter pada `sumber_danas.slug` secara semantik setara dengan BudgetPhaseCalculator. `orWhereNull` sudah disertakan. **Bukan bug**, hanya inkonsistensi pola.

---

## 6. Dashboard Filter Flow

```
DashboardAnggaran.filtersForm()
  │
  ├── budget_filter      (Select: exclude_all | exclude_bos | exclude_investasi | show_all | only_bos | only_investasi)
  ├── organization_id    (Select: Semua unit / unit spesifik)
  ├── strict_planning    (Toggle: Approved Planning only)
  └── only_budgeted      (Toggle: hanya event berbudget, default: true)
        │
        ▼
  BudgetPhaseCalculator::determineExclusions($budget_filter)
        │
        ├── excludeBos, excludeInvestasi, onlyBos, onlyInvestasi
        │
        ▼
  Masing-masing widget membaca filters lalu:
    ├── applyFilters()         → BudgetPhaseChartWidget, MonitoringBudget, BudgetHealthAlerts
    ├── getBudgetStats()       → BudgetStat-based widgets
    ├── Custom query           → TopProjectsChart, SumberDanaDonutChart
    └── Session fallback       → BudgetStat (jika filters tidak diberikan)
```

---

### 6.1 Filter Cetak Rekap Program Kerja

Halaman `/program-kerja/cetak-rekap` menyediakan pilihan terlihat untuk `strict_planning` (default nonaktif), `approved_preparation` dan `approved_reporting` (default aktif). Dropdown Status Approval tetap menjadi padanan Approved Executive Director; status eksplisit mengendalikan query project. `only_budgeted` kini default aktif seperti dashboard, dan dapat dinonaktifkan untuk menyertakan project tanpa anggaran.

Filter `selisih_budget` (default nonaktif) memilih event dengan nominal Design berbeda dari Planning menggunakan subquery yang sama dengan Monitoring Budget. Perbandingan mengikuti sumber dana terpilih dan Approved Planning; project tanpa event yang cocok dikeluarkan. Nilai rekap setiap project, arus kas, pembayaran operasional dan rekonsiliasi sumber hanya memakai event terpilih. Honor ekskur tetap dihitung pada level project terpilih sesuai kontrak sumbernya; honor rutin non-event tidak termasuk cakupan filter selisih. Perilaku ini dijelaskan pada form dan keluaran PDF/Excel.

Semua kontrol berada dalam form GET yang sama. Tombol PDF dan Excel menyusun parameter dari form tersebut; preview, PDF dan Excel menerima dataset controller yang sama. Pengaturan approval tetap mengikuti aturan bisnis setiap fase: Approved Preparation hanya mengatur operasional; honor Preparation mencakup pengajuan selain ditolak Finance. Filter selisih pada dashboard berlaku untuk Monitoring Budget, bukan otomatis seluruh kartu/grafik dashboard.

## 7. Rekomendasi Perbaikan

### Prioritas 1 — Bug Data Correctness ✅
1. ✅ **TopProjectsChart**: Tambahkan `orWhereNull('anggaran_program_kerja.id_sumber_dana')` di blok `excludeBos`, mengikuti pola standar BudgetPhaseCalculator. **DONE**

### Prioritas 2 — Konsistensi Filter ✅
2. ✅ **AnggaranPerBulanChart & AnggaranPerKategoriChart**: Teruskan `strict_planning` ke `getOptions()`. **DONE**

### Prioritas 3 — Unifikasi Penghitungan Persiapan ✅
3. ✅ **MonitoringBudget & BudgetHealthAlerts**: Ganti `withSum` custom dengan `getPersiapanBudgetSubquery()` dari BudgetPhaseCalculator. **DONE**

### Prioritas 4 — Standardisasi ✅
4. ✅ **BudgetStat**: Gunakan pola BOS filter yang sama dengan BudgetPhaseCalculator (`whereNull` + `whereNotIn` subquery). **DONE**
5. ✅ **BudgetStatsOverview**: Rename variable `$totalRealisasi` → `$totalPersiapan`, hapus formula `$totalDicairkan`. **DONE**

### Prioritas 5 — Session & Performance ✅
6. ✅ **Session coupling**: Hapus session fallback di BudgetStat, hapus session write di widget. **DONE**
7. ✅ **BudgetStat::getBudgetPhases()**: Ganti PHP aggregation dengan SQL subquery. **DONE**

### Ringkasan Status

Seluruh perbaikan Prioritas 1–5 telah diselesaikan.

---

## 8. Integrasi Honor Ekstrakurikuler & Guard Anggaran

> **Diperbarui:** 2026-08-14

### 8.1 Karakteristik Honor Ekskur
- Honor Ekstrakurikuler ditarik dari kehadiran riil WS-2 dan dilekatkan langsung ke **`ProgramKerja`** melalui relasi [`Ekstrakurikuler`](../../app/Models/Ekstrakurikuler.php) dan [`ProkerIsEkskur`](../../app/Models/ProkerIsEkskur.php) (tidak menempel pada `TanggalPelaksanaanKegiatan` individual).
- Karena berbasis kehadiran aktual yang disetujui Finance, Honor Ekskur dialokasikan ke **Fase Persiapan** (dana cair) dan **Fase Pelaporan** (realisasi riil) secara simultan.

### 8.2 Guard SisaBudgetHelper untuk Ekskur
**File:** [`app/Utils/Budget/SisaBudgetHelper.php`](../../app/Utils/Budget/SisaBudgetHelper.php)

1. **`resolveProkerIdForEkskur($ekskur, ?int $idOrganization)`**:
   - Memetakan ID Program Kerja melalui `Ekstrakurikuler->id_program_kerja`.
   - *Fallback:* Jika kosong, mencocokkan `id_organization` ke model [`ProkerIsEkskur`](../../app/Models/ProkerIsEkskur.php).
2. **`totalBudgetProker($proker)`**:
   - Menghitung total plafon pos *Honorarium Kegiatan* pada level `ProgramKerja`.
3. **`getSisaBudgetHonorEkskur($prokerId, $currentHonorId)`**:
   $$\text{Sisa Budget} = \max\Big(0,\ \text{Total Budget Proker} - \sum \text{Honor Ekskur Terpakai} - \sum \text{Pencairan Umum Pos Terkait}\Big)$$
4. **`canClaimHonorEkskur($amount, $prokerId, $currentHonorId)`**:
   - Memvalidasi kelayakan penarikan/pengajuan nominal honor terhadap sisa plafon proker.

### 8.3 Pemetaan Budget Phase di BudgetStat
**File:** [`app/Utils/Budget/BudgetStat.php`](../../app/Utils/Budget/BudgetStat.php)

- Method **`getHonorEkskurBudgetPhases($filters)`**:
  - Mengambil seluruh `HonorEkskur` berstatus `DIAPPROVE_FINANCE` sesuai filter aktif.
  - Memetakan nominal ke kategori *"Honorarium Kegiatan"* dan bulan administratif.
  - Mengalokasikan nilai ke `'persiapan' => $totalAmount` dan `'pelaporan' => $totalAmount`.
  - Digabungkan ke dalam `getBudgetPhases()`, sehingga otomatis terakumulasi pada chart per kategori, chart bulanan, dan monitoring budget.
  - **Aturan Alokasi Transport Bentrok Tanggal Antar-Unit (Adik Unit):**
    - Jika seorang pelatih mengajar di beberapa unit berbeda pada **tanggal yang sama**, pelatih hanya berhak atas 1x uang transport per hari.
    - Pada perhitungan budget di `BudgetStat`, budget transport dialokasikan ke **unit adik** (unit tingkat lebih rendah) dengan urutan hierarki:
      $$\text{TK / Daycare (Rank 1)} \prec \text{SD (Rank 2)} \prec \text{SMP (Rank 3)} \prec \text{SMA (Rank 4)}$$
    - *Contoh:* Jika bentrok antara TK dan SD pada tanggal yang sama, budget transport (Rp 60.000) dibebankan ke budget **TK**, sedangkan **SD** hanya membebankan `fee` (tanpa transport).
    - Mekanisme ini murni diterapkan pada level **kalkulasi / reporting** `BudgetStat` tanpa mengubah alur fisik database atau workflow approval.

### 8.4 Integrasi LpjBudgetHelper
**File:** [`app/Utils/Budget/LpjBudgetHelper.php`](../../app/Utils/Budget/LpjBudgetHelper.php)

- **`calculateTotalHonor($owner)`**: Menghitung total honor internal (*Non-Ekskur*) approved untuk event/frekuensi.
- **`calculateTotalHonorEkskur($proker)`**: Menghitung total honor eksternal (*Ekskur*) approved untuk `ProgramKerja`.
- **`calculateTotalPelaporan($owner)`**: Total realisasi LPJ + honor approved.
- **`calculateTotalAnggaranTermasukHonor($owner)`**: Total dana keluar persiapan + honor approved.

---

## 9. Penyisipan Pos Anggaran Pasca-Approval Finance (Super Admin Bypass)

> **Diperbarui:** 2026-09-16  
> **Helper:** [`app/Utils/Budget/SuperAdminBudgetInsertionHelper.php`](../../app/Utils/Budget/SuperAdminBudgetInsertionHelper.php)  
> **Resource Table:** [`app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/AnggaranProgramKerjaRelationManager.php`](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/AnggaranProgramKerjaRelationManager.php)

### 9.1 Latar Belakang & Masalah
Ketika proposal kegiatan telah disetujui sampai Finance (`StatusApprovalProposal::DIAPPROVE_FINANCE`), tabel anggaran terkunci (*read-only*) bagi PIC, Kepala Unit, dan Keuangan. Namun, pada operasional riil sering kali ditemukan kebutuhan mendesak untuk menyisipkan pos anggaran tertentu (misalnya: pos *"Honor Pembina"* untuk ekstrakurikuler/bina prestasi) agar dapat dipilih pada form Laporan Honor (`HonorNonEkskurRelationManager`).

Membatalkan (*reject/cancel*) proposal yang sudah di-approve Finance akan:
1. Menghapus data persiapan frekuensi pertama (`LinimasaEventFrekuensi`, panitia persiapan, kebutuhan, rundown).
2. Memaksa pengulangan alur verifikasi (PIC $\rightarrow$ KU $\rightarrow$ Finance) dari awal.

### 9.2 Mekanisme Penyisipan Langsung
Sistem menyediakan aksi khusus:
- **Header Action:** `sisip_anggaran_post_approval` (*"Sisip Pos Anggaran (Super Admin)"*).
- **Akses Ketat:** **Hanya terlihat dan dapat dieksekusi oleh role `SUPER_ADMIN`** saat proposal berstatus `DIAPPROVE_FINANCE`. User dengan role lain tetap berstatus read-only.
- **Validasi Plafon Baseline:** Mengevaluasi batas toleransi 5% baseline yayasan via `SuperAdminBudgetInsertionHelper::checkPlafonLimit()`. Jika penambahan melampaui toleransi, modal menampilkan peringatan (*warning badge*) secara reaktif sebelum disimpan.
- **Audit Trail & Keamanan:** Menyimpan catatan `alasan_penyisipan` dan mencatat aktivitas ke `activity_log` melalui `ActivityLogEngine`.
- **Integritas State Machine:** Status proposal tetap `DIAPPROVE_FINANCE`, linimasa persiapan tetap utuh, dan pos anggaran baru seketika tersedia di dropdown Laporan Honor maupun pencairan.

| Status | Count | Items |
|--------|-------|-------|
| ✅ Fixed | 9 | Semua 9 issue dan modul penyisipan pasca-approval selesai |

## 10. Rekap lintas menu dan rincian komponen (28 Oktober 2026)

Rekap Program Kerja memakai [RekapBudgetSummary](../../app/Services/Budget/RekapBudgetSummary.php) untuk mengambil agregat fase seluruh event terpilih dalam satu query. ID event berasal dari query project yang sudah menerapkan tahun, unit/ACL, status, sumber dana, investasi, hanya beranggaran dan selisih Design/Planning. Service tetap memeriksa ACL. Agregat disimpan di Collection lokal request, di luar atribut model; perubahan data pada pemanggilan berikutnya selalu dibaca ulang.

| Fase | Komponen total yang dijelaskan di rekap HTML/PDF/Excel |
| --- | --- |
| Preparation | Cash mengikuti proporsi pengambilan + rincian pengajuan non-Cash + honor event selain ditolak Finance + honor ekskur hasil resolusi transport + honor terpusat |
| Reporting | Realisasi nota LPJ menurut approval frekuensi + honor event menurut approval pengajuan honor + honor ekskur hasil resolusi transport + honor terpusat |

Approved Preparation hanya membatasi status operasional. Approved Reporting membatasi realisasi pada status LPJ 1/8/12 serta honor Approved Finance. Pengajuan non-Cash belum tentu dibayar; metrik transfer tercatat tetap memerlukan tanggal pembayaran Finance. Cash In/Defisit berada pada rekonsiliasi terpisah dan tidak mengubah komponen bruto.

`BudgetAmount::sum` memakai penjumlahan terkompensasi untuk mempertahankan pecahan sumber saat akumulasi. Pembulatan tetap dilakukan oleh formatter saat penyajian akhir, bukan pada setiap transaksi. Subtotal rekap HTML/PDF/Excel menggunakan hasil controller yang sama; modal empat fase menggunakan helper penjumlahan yang sama.

Kompatibilitas: helper scalar lama dan perilaku default subquery Monitoring/Approval tidak diganti. Batch cetak mempertahankan kontrak lama seluruh sumber yang dapat mencakup pengajuan/honor tanpa tautan RAB; filter sumber hanya menghitung baris yang dapat dipetakan ke sumber itu. Tidak ada penetapan sumber pengganti. Kasus ini diuji eksplisit; audit database lokal tidak menemukannya pada dataset yang diperiksa.

Rincian modal merangkum komponen menurut jenis transaksi sebelum rincian per frekuensi. Ringkasan, rincian, filter serta ekspor modal berasal dari payload service yang sama. Format tabel dan kontrak total Design/Planning tetap berlaku.

## 11. Tingkat rincian cetak rekap: Project, Event, Tanggal Frekuensi

Parameter `detail_level` menerima `project` (awal), `event`, atau `frequency`; pilihan lain ditolak HTTP 422. Pilihan ini mengubah penyajian, bukan filter record. **Project → Event → Tanggal Frekuensi dirender dengan nested loop dalam satu tabel Project**, bukan tabel rincian tambahan. Anak ditempatkan tepat setelah induknya; tingkat Event berhenti pada subtotal Event, tingkat Frekuensi menambahkan subtotal cakupan dan referensi transaksi. Seluruh filter tahun/unit/status/sumber/investasi/approval/hanya beranggaran/selisih tetap berlaku sampai PDF dan Excel.

[RekapBudgetDetails](../../app/Services/Budget/RekapBudgetDetails.php) membentuk hierarki dari project/event yang sudah terfilter, memeriksa ACL dan mencocokkan subtotal event, project serta grand total dengan agregat rekap. Query transaksi dilakukan batch dari sumber yang sama dengan kalkulasi fase. Ketidaksesuaian FK frekuensi terhadap event atau nominal yang tidak dapat dihitung ditolak, tanpa menebak tanggal/sumber.

| Cakupan | Penyajian |
| --- | --- |
| Design/Planning | RAB tingkat event; tidak dibagi atau dikalikan dengan jumlah frekuensi |
| Preparation | Rincian pencairan menurut FK frekuensi, Cash mengikuti proporsi pengambilan; referensi pengajuan/rincian dan status |
| Reporting | Realisasi nota menurut frekuensi dan filter approval; referensi realisasi serta status LPJ |
| Pengajuan tanpa FK frekuensi | Bagian tingkat event / belum terkait frekuensi |
| Honor event bulanan | Bagian honor tingkat event menurut bulan/tahun pengajuan; tidak diduplikasi ke jadwal |
| Honor ekskur | Bagian tingkat project sesuai hasil resolusi transport yang sudah berlaku |
| Honor terpusat | Bagian non-event di luar project, menurut periode hasil kalkulasi |

Format jadwal frekuensi memakai `DisplayJadwalPelaksanaan::getDetailState`, dengan relasi tanggal dan BiWeekly dimuat sekaligus. Makna jadwal single/multi-tanggal tetap mengikuti pedoman tanggal. Baris anak memakai partial bersama [rekap-project-detail-rows](../../resources/views/budget/rekap-project-detail-rows.blade.php) pada HTML, PDF dan sheet utama Excel. Nominal anak sejajar kolom Budget; pembagian BOS/non-BOS tetap pada baris Project (tidak ditebak dari nominal anak). Baris rincian memuat ID project/event agar konteks tetap jelas di halaman lanjutan. Honor ekskur berada di bawah project terkait; honor terpusat berada di luar seluruh project dalam tabel yang sama. Subtotal bertingkat bukan transaksi tambahan; footer tetap memakai agregat sumber, bukan penjumlahan baris tampilan.

Excel Project tetap satu sheet **Ringkasan Project**. Pilihan Event/Frekuensi memakai [RekapProgramKerjaWorkbook](../../app/Exports/RekapProgramKerjaWorkbook.php): sheet pertama mengikuti nested loop tabel Project, nominal anak pada kolom D numerik dengan indentasi/outline dan induk di atas anak. Sheet kedua tetap berisi transaksi/agregat dasar tanpa subtotal antara agar dapat dijumlahkan tanpa penggandaan; nominal H numerik, kolom identitas/referensi teks. Teks berawalan `=` pada ringkasan juga disimpan sebagai teks literal. Lihat [laporan pembaruan nested loop](../reports-investigations/2026-10-28-perbaikan-nested-loop-rekap-project.md).

Filter keberadaan RAB/snapshot kini melepas scope tahun aktif pada relasi anggaran: tahun diputuskan oleh event/project terpilih. Ini memperbaiki rekap tahun historis pada cakupan yang diuji; ACL tetap diterapkan terpisah dan tidak diubah.

