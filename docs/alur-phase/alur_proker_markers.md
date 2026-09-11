# Alur & Arsitektur Penanda Program Kerja Khusus (Proker Markers)

> **Single Source of Truth** untuk modul penanda (*marker / mapping*) Program Kerja yang berstatus khusus: **Ekstrakurikuler** (`ProkerIsEkskur`), **Bina Prestasi** (`ProkerIsBinaPrestasi`), dan **Pembinaan & Pengembangan HR** (`ProkerIsPembinaanPengembanganHR`).

---

## 1. Konteks & Prinsip Bisnis

### A. Latar Belakang
Dalam struktur organisasi Yayasan Santo Yakobus, setiap unit sekolah (TK, SD, SMP, SMA) memiliki berbagai macam [ProgramKerja](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/ProgramKerja.php). Beberapa program kerja memiliki perlakuan, alur integrasi, serta sumber anggaran honor yang sangat spesifik, antara lain:
1. **Kegiatan Ekstrakurikuler**: Membutuhkan sinkronisasi data master dari API eksternal (WS-2/WS-4) dan form pengajuan honor pelatih ekstrakurikuler.
2. **Kegiatan Bina Prestasi**: Menampung kegiatan bimbingan olimpiade, lomba akademik, dan non-akademik (olahraga/seni) dengan master fee khusus.
3. **Pembinaan & Pengembangan HR**: Proyek peningkatan kompetensi guru/karyawan yang dipantau secara terpusat oleh divisi HR/Manajemen.

### B. Mengapa Menggunakan Marker Table (Alih-alih Boolean Column)?
Alih-alih menambahkan banyak kolom boolean (seperti `is_ekskur`, `is_bina_prestasi`, `is_hr`) pada tabel utama `program_kerja`:
1. **Pemisahan Tanggung Jawab & Skalabilitas**: Marker table memungkinkan penambahan metadata khusus di masa mendatang tanpa memodifikasi skema inti `program_kerja`.
2. **Isolasi Hak Akses Master Data**: Konfigurasi penandaan dapat dikelola secara independen di menu Master Data oleh admin unit yang berwenang melalui policy Spatie masing-masing.
3. **Integritas Relasional 1-to-1**: Setiap Program Kerja dapat dipetakan secara eksklusif dan unik (`unique` constraint) ke jenis penanda yang relevan.

---

## 2. Diagram Arsitektur & Relasi Model

```mermaid
erDiagram
    PROGRAM_KERJA ||--o| PROKER_IS_EKSKUR : "hasOne / belongsTo"
    PROGRAM_KERJA ||--o| PROKER_IS_BINA_PRESTASI : "hasOne / belongsTo"
    PROGRAM_KERJA ||--o| PROKER_IS_PEMBINAAN_HR : "hasOne / belongsTo"
    
    ORGANIZATION ||--o{ PROGRAM_KERJA : "owns"
    TAHUN_PELAJARAN ||--o{ PROGRAM_KERJA : "scoped to"

    PROKER_IS_EKSKUR ||--o{ EKSTRAKURIKULER : "filters dropdown & fallback sync"
    PROKER_IS_EKSKUR ||--o{ HONOR_EKSKUR : "filters proker selection"
    PROKER_IS_BINA_PRESTASI ||--o{ HONOR_BINA_PRESTASI : "links bina prestasi proker"

    PROGRAM_KERJA {
        bigint id PK
        bigint id_organization FK
        bigint id_tahun_pelajaran FK
        string nama_program_kerja
    }

    PROKER_IS_EKSKUR {
        bigint id PK
        bigint id_program_kerja FK_UK
        timestamp created_at
        timestamp updated_at
    }

    PROKER_IS_BINA_PRESTASI {
        bigint id PK
        bigint id_program_kerja FK_UK
        timestamp created_at
        timestamp updated_at
    }

    PROKER_IS_PEMBINAAN_HR {
        bigint id PK
        bigint id_program_kerja FK_UK
        timestamp created_at
        timestamp updated_at
    }
```

---

## 3. Spesifikasi Teknis Model & Relasi

### A. Model `ProkerIsEkskur` ([ProkerIsEkskur.php](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/ProkerIsEkskur.php))
- **Tabel**: `proker_is_ekskurs`
- **Fillable**: `['id_program_kerja']`
- **Global Scope**: `ActiveTahunPelajaranScope('programKerja')` pada `booted()`
- **Relasi**:
  - `programKerja()`: `belongsTo(ProgramKerja::class, 'id_program_kerja', 'id')`
  - Invers di `ProgramKerja`: `prokerIsEkskur()` $\rightarrow$ `hasOne(ProkerIsEkskur::class, 'id_program_kerja', 'id')`

### B. Model `ProkerIsBinaPrestasi` ([ProkerIsBinaPrestasi.php](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/ProkerIsBinaPrestasi.php))
- **Tabel**: `proker_is_bina_prestasis`
- **Fillable**: `['id_program_kerja']`
- **Global Scope**: `ActiveTahunPelajaranScope('programKerja')` pada `booted()`
- **Relasi**:
  - `programKerja()`: `belongsTo(ProgramKerja::class, 'id_program_kerja', 'id')`
  - Invers di `ProgramKerja`: `prokerIsBinaPrestasi()` $\rightarrow$ `hasOne(ProkerIsBinaPrestasi::class, 'id_program_kerja', 'id')`

### C. Model `ProkerIsPembinaanPengembanganHR` ([ProkerIsPembinaanPengembanganHR.php](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/ProkerIsPembinaanPengembanganHR.php))
- **Tabel**: `proker_pengembangan_and_pembinaan_hr`
- **Fillable**: `['id_program_kerja']`
- **Global Scope**: `ActiveTahunPelajaranScope('programKerja')` pada `booted()`
- **Relasi**:
  - `programKerja()`: `belongsTo(ProgramKerja::class, 'id_program_kerja', 'id')`
  - Invers di `ProgramKerja`: `prokerIsPembinaanPengembanganHR()` $\rightarrow$ `hasOne(ProkerIsPembinaanPengembanganHR::class, 'id_program_kerja', 'id')`

---

## 4. Filament Resource & Antarmuka Pengguna

| Parameter | Resource Project Ekstrakurikuler | Resource Project Bina Prestasi |
|---|---|---|
| **Class Resource** | [ProkerIsEkskurResource](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/ProkerIsEkskurs/ProkerIsEkskurResource.php) | [ProkerIsBinaPrestasiResource](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/ProkerIsBinaPrestasis/ProkerIsBinaPrestasiResource.php) |
| **Halaman CRUD** | [ManageProkerIsEkskurs](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/ProkerIsEkskurs/Pages/ManageProkerIsEkskurs.php) | [ManageProkerIsBinaPrestasis](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/ProkerIsBinaPrestasis/Pages/ManageProkerIsBinaPrestasis.php) |
| **Grup Navigasi** | `Kelola Master Data` | `Kelola Master Data` |
| **Icon Navigasi** | `Heroicon::Beaker` | `Heroicon::Trophy` |
| **Urutan Sort** | `99` | `100` |
| **Model Label** | `Project Ekstrakurikuler` | `Project Bina Prestasi` |
| **Access Control Trait** | `HasRecordAccessControl` (`$accessControlRelation = 'programKerja'`) | `HasRecordAccessControl` (`$accessControlRelation = 'programKerja'`) |
| **Scoping Query Tabel** | `QueryUtils::applyAccessControl($query, 'programKerja')` | `QueryUtils::applyAccessControl($query, 'programKerja')` |
| **Validasi Form** | `unique('proker_is_ekskurs', 'id_program_kerja')` | `unique('proker_is_bina_prestasis', 'id_program_kerja')` |
| **Policy Spatie** | [ProkerIsEkskurPolicy](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Policies/ProkerIsEkskurPolicy.php) | [ProkerIsBinaPrestasiPolicy](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Policies/ProkerIsBinaPrestasiPolicy.php) |

---

## 5. Integrasi Lintas Modul

### A. Filter Dropdown Pemilihan Project
Pada form yang memerlukan pemilihan Proker khusus, query dropdown dibatasi hanya pada Proker yang memiliki marker:
* **Form Honor Ekskur** ([HonorEkskurForm.php](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/HonorEkskurs/Schemas/HonorEkskurForm.php#L52)):
  ```php
  Select::make('id_program_kerja')
      ->relationship('programKerja', 'nama_program_kerja', modifyQueryUsing: fn(Builder $q) => $q->whereHas('prokerIsEkskur'))
  ```
* **Form Master Ekstrakurikuler** ([EkstrakurikulerForm.php](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/Ekstrakurikulers/Schemas/EkstrakurikulerForm.php#L80)):
  ```php
  Select::make('id_program_kerja')
      ->relationship('programKerja', 'nama_program_kerja', modifyQueryUsing: fn($q) => $q->whereHas('prokerIsEkskur')->with('organization'))
  ```

### B. Fallback Resolusi Anggaran & Sinkronisasi API
1. **Helper Sisa Budget** ([SisaBudgetHelper.php](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Budget/SisaBudgetHelper.php#L135-L144)):
   Jika suatu entitas kegiatan belum di-assign ke `id_program_kerja` secara eksplisit, helper mencari fallback via `ProkerIsEkskur::whereHas('programKerja', fn($q) => $q->where('id_organization', $idOrganization))->first()`.
2. **Sinkronisasi Data API Eksternal** ([SyncEkstrakurikulerFromApi.php](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Services/SyncEkstrakurikulerFromApi.php#L57-L61)):
   Saat sinkronisasi data dari API WS-2, sistem secara otomatis mengaitkan record yang disinkronkan ke Proker Ekskur milik unit terkait.

---

## 6. Standar Pengujian & Verifikasi (Test Suite)

Setiap marker model dan resourcenya wajib memiliki test unit dan test security:

| File Pengujian | Cakupan Uji |
|---|---|
| [ProkerIsEkskurTest.php](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Unit/ProkerIsEkskurTest.php) | Relasi `hasOne`/`belongsTo`, `whereHas`, `ActiveTahunPelajaranScope`, dan `QueryUtils` access control. |
| [ProkerIsBinaPrestasiTest.php](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Unit/ProkerIsBinaPrestasiTest.php) | Relasi `hasOne`/`belongsTo`, `whereHas`, `ActiveTahunPelajaranScope`, dan `QueryUtils` access control. |
| [ResourceAccessControlTest.php](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Feature/Security/ResourceAccessControlTest.php) | Proteksi multi-tenant Anti-IDOR pada route binding Resource Filament. |
