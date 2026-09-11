# Alur & Arsitektur Filter Terpusat (Centralized Filters Single Source of Truth)

Dokumen ini mendefinisikan arsitektur, standarisasi, alur query, dan implementasi komponen filter terpusat (*Single Source of Truth*) pada seluruh Resource, Tabel, dan Halaman Filament di Yakobus Web App.

---

## 1. Konteks & Prinsip Bisnis

Sebelum penerapan arsitektur filter terpusat, filter tabel dan halaman Filament didefinisikan secara manual dan berulang di masing-masing file. Hal ini menimbulkan sejumlah kendala:
1. **Inkonsistensi Urutan Bulan**: Dropdown bulan manual kerap menggunakan urutan kalender masehi umum (Januari - Desember), padahal siklus operasional dan tahun pelajaran persekolahan Yayasan Santo Yakobus **selalu dimulai dari bulan Juli dan berakhir di bulan Juni**.
2. **Duplikasi Query Organisasi**: Logika pemilahan unit/organisasi diduplikasi di lebih dari 22 file tabel dengan penanganan relasi dan scoping IDOR yang rawan berbeda standar.
3. **Transisi Kuartal yang Terlambat**: Seleksi kuartal pada monitoring perencanaan event sebelumnya baru berganti ketika tanggal awal kuartal tiba, padahal PIC dan manajemen butuh persiapan **H-1 bulan** sebelum kuartal baru dimulai.

### Prinsip Desain Filter Terpusat:
- **Single Source of Truth (SSOT)**: Setiap jenis filter utama (`Bulan`, `Organization`, `Quartal`) memiliki satu kelas filter reusable yang bertanggung jawab atas label, indikator, opsi dropdown, dan penanganan query Eloquent.
- **Academic Year Alignment (Tahun Pelajaran)**: Filter bulan selalu berurutan dari bulan ke-7 (Juli) hingga bulan ke-6 (Juni).
- **Fluent API Modifiers**: Setiap filter menyediakan method chaining deklaratif (`->dateColumn()`, `->forEventSchedule()`, `->forRelationship()`, `->matchByName()`, `->twoDigit()`, `->pendidikanOnly()`) untuk memenuhi variasi skema database tanpa perlu menulis callback query manual.
- **Integrasi Keamanan & Anti-IDOR**: Filter organisasi secara otomatis menghormati pembatasan wewenang unit pengguna via `QueryUtils::applyAccessControl()`.

---

## 2. Diagram Alur (Mermaid)

### A. Alur Pemrosesan Query `BulanSelectFilter`

```mermaid
flowchart TD
    Start(["User Memilih Opsi Bulan di UI"]) --> CheckType{"Tipe Konfigurasi Filter?"}

    CheckType -- "dateColumn('kolom_tgl')" --> QueryDate["Query whereMonth('kolom_tgl', value)"]
    CheckType -- "forEventSchedule()" --> QueryEvent["Query whereHas('tanggalFrekuensiPelaksanaanProject',<br/>fn(q) => q.whereMonth('tanggal_mulai', value))"]
    CheckType -- "forRelationship('relasi', 'kolom')" --> QueryRel["Query whereHas('relasi', fn(q) => q.where('kolom', value))"]
    CheckType -- "Default (Kolom Langsung)" --> QueryDirect["Query where('bulan', value)"]

    QueryDate --> Exec(["Terapkan ke Query Tabel Filament"])
    QueryEvent --> Exec
    QueryRel --> Exec
    QueryDirect --> Exec
```

### B. Alur Auto-Select Transisi Kuartal (`QuartalDate::getCurrentQuartalId()`)

```mermaid
flowchart TD
    StartQ(["Halaman Dibuka / Inisialisasi Filter"]) --> CheckDate["Evaluasi Tanggal Hari Ini (now())"]
    CheckDate --> EvalQuartal["Loop QuartalDate (Q1 s/d Q4)"]
    EvalQuartal --> Condition{"now() >= (tanggal_mulai - 1 bulan)<br/>DAN now() <= tanggal_selesai?"}
    
    Condition -- "Ya (Match H-1 Bulan)" --> SelectQ["Pilih Quartal ID Tersebut sebagai Default"]
    Condition -- "Tidak" --> NextQ["Periksa Quartal Berikutnya"]
    NextQ --> Condition
    
    SelectQ --> ApplyFilter["Terapkan Filter Aktif di Tabel"]
```

---

## 3. Spesifikasi Komponen Filter

### A. [`BulanSelectFilter`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Filters/BulanSelectFilter.php)
Filter terpusat untuk menyaring data bulanan berdasarkan urutan Tahun Pelajaran persekolahan.

- **Namespace**: `App\Filament\Filters\BulanSelectFilter`
- **Extends**: `Filament\Tables\Filters\SelectFilter`
- **Urutan Opsi Default**:
  `Juli (7), Agustus (8), September (9), Oktober (10), November (11), Desember (12), Januari (1), Februari (2), Maret (3), April (4), Mei (5), Juni (6)`
- **Dukungan Tipe Opsi**:
  - Integer ID (`1..12`): `Bulan::getOptionsTahunAjaran()`
  - String Dua Digit (`'01'..'12'`): `->twoDigit()`
  - String Nama Bulan (`'Juli'..'Juni'`): `->matchByName()`
  - Nilai Dinamis dari Database: `->fromDatabaseValues(array $values)` (otomatis diurutkan tahun ajaran via `BulanFormatter::getFilterOptions()`)
- **Fluent Modifiers**:
  | Method | Deskripsi | Skenario Penggunaan |
  |---|---|---|
  | `->dateColumn(string $column)` | Filter kolom tipe `DATE`/`DATETIME` via `whereMonth()` | Tanggal pengajuan pencairan, tanggal pembayaran transfer, dll. |
  | `->forEventSchedule(string $rel, string $col)` | Filter jadwal event via relasi `tanggalFrekuensiPelaksanaanProject` | Seluruh monitoring & tabel fase event (LPJ, Pelaksanaan, Persiapan, Pengajuan Anggaran, Honor Event) |
  | `->forRelationship(string $rel, string $col)` | Filter kolom bulan di relasi tabel lain | Relasi berjenjang |
  | `->matchByName()` | Menggunakan nama bulan string sebagai value query | Tabel pelaporan realisasi anggaran |
  | `->twoDigit()` | Menggunakan kode dua digit (`01`-`12`) | Form / skema legacy |

---

### B. [`OrganizationSelectFilter`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Filters/OrganizationSelectFilter.php)
Filter terpusat untuk menyaring unit/organisasi kerja dengan perlindungan multi-tenant.

- **Namespace**: `App\Filament\Filters\OrganizationSelectFilter`
- **Extends**: `Filament\Tables\Filters\SelectFilter`
- **Opsi Default**: Seluruh unit aktif yang ditampilkan (`Organization::yangDitampilkan()`), berurutan berdasarkan nama.
- **Fluent Modifiers**:
  | Method | Deskripsi | Skenario Penggunaan |
  |---|---|---|
  | `->forRelationship(string $rel, string $col)` | Mengarahkan query ke relasi tertentu (contoh: `programKerja`, `tanggalPelaksanaanKegiatan.programKerja`) | Tabel turunan kegiatan atau pencairan anggaran |
  | `->matchByName()` | Menggunakan `nama_organization` alih-alih `id` | Tabel legacy atau rekap honor berbasis nama unit |
  | `->pendidikanOnly()` | Hanya menampilkan unit jenjang pendidikan formal (KB, TK, SD, SMP, SMA) | Filter honor ekskur / bina prestasi |
  | `->visibleToRoles(array $roles)` | Membatasi visibilitas filter hanya untuk role tertentu | Role manajerial / keuangan |
  | `->alwaysVisible()` | Memaksa filter tetap terlihat tanpa batasan role | Monitoring Super Admin |

---

### C. [`QuartalSelectFilter`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Filters/QuartalSelectFilter.php)
Filter terpusat untuk menyaring periode kuartal kalender program kerja dengan deteksi dini H-1 bulan.

- **Namespace**: `App\Filament\Filters\QuartalSelectFilter`
- **Extends**: `Filament\Tables\Filters\SelectFilter`
- **Aturan Seleksi Default**: Otomatis memilih kuartal aktif berdasarkan [`QuartalDate::getCurrentQuartalId()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/QuartalDate.php), di mana transisi kuartal terjadi **H-1 bulan** sebelum tanggal mulai kuartal berikutnya (contoh: transisi ke Q2 terjadi sejak 1 September jika Q2 dimulai 1 Oktober).
- **Fluent Modifiers**:
  | Method | Deskripsi | Skenario Penggunaan |
  |---|---|---|
  | `->forRelationship(string $rel, string $col)` | Query relasi kuartal pada entitas lain | Tabel turunan |
  | `->forPlanningSchedule()` | Menghubungkan filter dengan jadwal perencanaan event | Monitoring event & kalender |

---

## 4. Matriks Implementasi pada Tabel & Halaman

### A. Distribusi `BulanSelectFilter` (20 Halaman & Tabel)

| Kategori | Halaman / Tabel | Konfigurasi |
|---|---|---|
| **Anggaran & Pencairan** | `PengajuanPencairanAnggaransTable` | `BulanSelectFilter::make('bulan')->dateColumn('tanggal_dibutuhkan')` |
| | `ApprovedPengajuan` | `BulanSelectFilter::make('bulan')->dateColumn('tanggal_dibutuhkan')` |
| | `PengambilanDana` | `BulanSelectFilter::make('bulan')->dateColumn('tanggal_dibutuhkan')` |
| | `TransferPengajuan` | `BulanSelectFilter::make('bulan')->dateColumn('tanggal_dibutuhkan')` |
| | `TransferCashIn` | `BulanSelectFilter::make('bulan')->dateColumn('tanggal_pengembalian')` |
| | `TransferDefisit` | `BulanSelectFilter::make('bulan')->dateColumn('tanggal_pembayaran')` |
| **Jadwal Event** | `MonitoringEvent` | `BulanSelectFilter::make('bulan_pelaksanaan')->forEventSchedule()` |
| | `LpjEvent` | `BulanSelectFilter::make('bulan_pelaksanaan')->forEventSchedule()` |
| | `TabelPelaksanaanEvent` | `BulanSelectFilter::make('bulan_pelaksanaan')->forEventSchedule()` |
| | `TabelPenggunaanAnggaran` | `BulanSelectFilter::make('bulan_pelaksanaan')->forEventSchedule()` |
| | `TabelPersiapanEvent` | `BulanSelectFilter::make('bulan_pelaksanaan')->forEventSchedule()` |
| | `PengajuanAnggaran` | `BulanSelectFilter::make('bulan_pelaksanaan')->forEventSchedule()` |
| | `HonorEvent` | `BulanSelectFilter::make('bulan_pelaksanaan')->forEventSchedule()` |
| **Honor & Realisasi** | `HonorBinaPrestasiAkademiksTable` | `BulanSelectFilter::make()` |
| | `HonorBinaPrestasiNonAkademiksTable` | `BulanSelectFilter::make()` |
| | `HonorEkskursTable` | `BulanSelectFilter::make()` |
| | `RekapHonorPerOrangsTable` | `BulanSelectFilter::make()` |
| | `ApprovalHonorKeuangan` | `BulanSelectFilter::make()` |
| | `ApprovalHonorKepalaUnit` | `BulanSelectFilter::make()->options(...)` |
| | `RekapHonorPerUnit` | `BulanSelectFilter::make()` |
| | `HonorNonEkskursTable` | `BulanSelectFilter::make()->options(...)` |
| | `RealisasiAnggaransTable` | `BulanSelectFilter::make('bulan_pelaporan')->matchByName()` |

### B. Distribusi `OrganizationSelectFilter` (22+ Halaman & Tabel)

| Resource / Tabel / Halaman | Konfigurasi |
|---|---|
| `ProgramKerjasTable` | `OrganizationSelectFilter::make('id_organization')` |
| `ProgramKerjaInvestasisTable` | `OrganizationSelectFilter::make('id_organization')` |
| `AnggaranProgramKerjasTable` | `OrganizationSelectFilter::make('id_organization')->forRelationship('programKerja')` |
| `UpdateAnggaranProgramKerjasTable` | `OrganizationSelectFilter::make('id_organization')->forRelationship('programKerja')` |
| `MasterFeesTable` | `OrganizationSelectFilter::make('id_organization')->pendidikanOnly()` |
| `HonorBinaPrestasiAkademiksTable` | `OrganizationSelectFilter::make()` |
| `HonorBinaPrestasiNonAkademiksTable` | `OrganizationSelectFilter::make()` |
| `HonorEkskursTable` | `OrganizationSelectFilter::make('unit')->matchByName()->pendidikanOnly()` |
| `HonorNonEkskursTable` | `OrganizationSelectFilter::make('organization')->matchByName()` |
| `RekapHonorPerOrangsTable` | `OrganizationSelectFilter::make()` |
| `RekapHonorPerUnit` | `OrganizationSelectFilter::make('unit')->matchByName()` |
| `ApprovalHonorKeuangan` | `OrganizationSelectFilter::make('unit')->matchByName()` |
| `PengajuanPencairanAnggaransTable` | `OrganizationSelectFilter::make('organization')->forRelationship('tanggalPelaksanaanKegiatan.programKerja')` |
| `ApprovedPengajuan` | `OrganizationSelectFilter::make('organization')->forRelationship('tanggalPelaksanaanKegiatan.programKerja')` |
| `PengambilanDana` | `OrganizationSelectFilter::make('organization')->forRelationship('tanggalPelaksanaanKegiatan.programKerja')` |
| `TransferPengajuan` | `OrganizationSelectFilter::make('organization')->forRelationship('tanggalPelaksanaanKegiatan.programKerja')` |
| `TransferCashIn` | `OrganizationSelectFilter::make('organization')->forRelationship('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja')` |
| `TransferDefisit` | `OrganizationSelectFilter::make('organization')->forRelationship('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja')` |
| `PelaporanDefisitsTable` | `OrganizationSelectFilter::make('id_organization')->forRelationship('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja')` |
| `PelaporanCashInsTable` | `OrganizationSelectFilter::make('id_organization')->forRelationship('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja')` |
| `SiswasTable` | `OrganizationSelectFilter::make('id_organization')->pendidikanOnly()` |
| `KepalaUnitsTable` | `OrganizationSelectFilter::make('id_organization')` |
| `MppEmployeesTable` | `OrganizationSelectFilter::make('id_organization')` |

---

## 5. Panduan Menambahkan Filter pada Modul Baru

Jika Anda membuat Resource atau Table baru di panel Filament yang membutuhkan filter Bulan, Organisasi, atau Kuartal:

### Contoh Menambahkan Filter Bulan:
```php
use App\Filament\Filters\BulanSelectFilter;

// Skenario 1: Kolom tanggal langsung
BulanSelectFilter::make('bulan')->dateColumn('tanggal_kegiatan'),

// Skenario 2: Menyaring jadwal pelaksanaan event
BulanSelectFilter::make('bulan_pelaksanaan')->forEventSchedule(),

// Skenario 3: Nilai tersimpan adalah nama bulan (string)
BulanSelectFilter::make('bulan')->matchByName(),
```

### Contoh Menambahkan Filter Organisasi:
```php
use App\Filament\Filters\OrganizationSelectFilter;

// Skenario 1: Kolom id_organization langsung di model tabel
OrganizationSelectFilter::make('id_organization'),

// Skenario 2: Berada di relasi programKerja
OrganizationSelectFilter::make('id_organization')->forRelationship('programKerja'),

// Skenario 3: Khusus jenjang sekolah formal
OrganizationSelectFilter::make('id_organization')->pendidikanOnly(),
```

---

## 6. Pengujian & Verifikasi

Komponen filter terpusat diuji secara otomatis melalui Unit Test khusus di folder `tests/Unit/Filter/`:
1. **[`tests/Unit/Filter/BulanSelectFilterTest.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Unit/Filter/BulanSelectFilterTest.php)**: Menguji urutan bulan Tahun Pelajaran (Juli-Juni), format `matchByName`, `twoDigit`, `fromDatabaseValues`, serta query `dateColumn` dan `forEventSchedule`.
2. **[`tests/Unit/Filter/OrganizationSelectFilterTest.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Unit/Filter/OrganizationSelectFilterTest.php)**: Menguji pemilahan unit, relasi berjenjang, opsi jenjang pendidikan, dan visibilitas peran.
3. **[`tests/Unit/Event/QuartalAutoSelectTest.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Unit/Event/QuartalAutoSelectTest.php)**: Menguji ketepatan auto-select default kuartal dengan aturan H-1 bulan sebelum kuartal baru dimulai.
