# Alur Bisnis & Arsitektur Filter Tahun Pelajaran Aktif

Dokumen ini menjelaskan proses bisnis, alur data, spesifikasi teknis, dan state machine pengelolaan **Tahun Pelajaran Aktif** di seluruh modul aplikasi Yakobus Web App.

---

## 1. Konteks & Prinsip Bisnis

### A. Latar Belakang & Masalah
Dalam operasional persekolahan Yayasan Santo Yakobus, seluruh siklus program kerja, penganggaran (budget), pelaksanaan kegiatan/event, pencairan dana, pengajuan honor, dan pelaporan (LPJ) terikat pada **Tahun Pelajaran** tertentu (contoh: `2025/2026`).

Sebelumnya, filter tahun pelajaran dilakukan secara parsial di beberapa query controller/resource. Hal ini menimbulkan potensi:
1. Data kegiatan, anggaran, atau honor dari tahun-tahun sebelumnya tercampur pada menu operasional aktif.
2. Notifikasi persetujuan (topbar) memunculkan item pending dari tahun ajaran yang sudah lewat.
3. Kebutuhan isolasi data per tahun ajaran belum seragam di semua relasi turunan.

### B. Prinsip Bisnis Utama
1. **Single-Active Truth**: Hanya ada **satu** tahun pelajaran yang berstatus aktif dalam satu waktu (`is_active = 1`).
2. **Transparent Data Isolation**: Secara default, seluruh menu operasional (Program Kerja, Anggaran, Pencairan Dana, Realisasi, Honor, Kalender, Siswa) hanya menyajikan data yang terkait dengan tahun ajaran aktif melalui **Eloquent Global Scope**.
3. **Privilege-based Historical Switching**:
   - Role manajerial dan keuangan (`SUPER_ADMIN`, `PLH`, `KEUANGAN`, `YAYASAN`, `KEPALA_UNIT`, `UNIT`) dapat melakukan *time-travel* sementara melalui **Topbar Switcher** untuk melihat atau memverifikasi arsip data tahun ajaran sebelumnya.
   - Role operasional/pelaksana lapangan (`PIC`, `PIC_EVENT`, `PIC_LINIMASA`) **terkunci penuh** hanya dapat melihat dan mengeksekusi data pada tahun ajaran yang sedang aktif.
4. **Independent Dashboard Reporting**: Dashboard analitik (Anggaran, Monitoring, Penjadwalan) memiliki filter tahun lokal mandiri untuk keperluan perbandingan performa antar tahun tanpa mengubah konteks session menu list.

---

## 2. Diagram Alur (Mermaid)

### A. Alur Penentuan Konteks Tahun Pelajaran (`TahunPelajaran::currentId()`)

```mermaid
flowchart TD
    Start(["Mulai Query / Request"]) --> CheckAuth{"User Terautentikasi?"}
    
    CheckAuth -- "Tidak" --> GetLatestActive["Ambil Tahun Pelajaran Aktif (is_active = 1)"]
    CheckAuth -- "Ya" --> CheckRole{"Role termasuk PIC / PIC_EVENT / PIC_LINIMASA?"}
    
    CheckRole -- "Ya (Restricted Role)" --> GetLatestActive
    CheckRole -- "Tidak (Privileged Role)" --> CheckSession{"Ada session('tahun_pelajaran_aktif')?"}
    
    CheckSession -- "Ya" --> ReturnSessionId["Gunakan ID dari Session Override"]
    CheckSession -- "Tidak" --> GetLatestActive
    
    GetLatestActive --> ReturnActiveId["Gunakan ID Tahun Aktif Default"]
    ReturnSessionId --> InjectScope["Injeksi ke ActiveTahunPelajaranScope"]
    ReturnActiveId --> InjectScope
    InjectScope --> ExecuteQuery(["Eksekusi Query Eloquent"])
```

### B. Hierarki Relasi Model ke Tahun Pelajaran

```mermaid
graph TD
    TP["Tahun Pelajaran (is_active = 1)"]
    
    subgraph "Direct Column Models"
        PK["ProgramKerja (id_tahun_pelajaran)"]
        BD["Bidang (tahun_pelajaran_id)"]
        SW["Siswa (id_tahun_pelajaran)"]
        KA["KalenderAkademik (id_tahun_pelajaran)"]
        PO["PanduanOrangTua (id_tahun_pelajaran)"]
    end

    subgraph "1-Hop Relational Models"
        EV["TanggalPelaksanaanKegiatan"]
        AG["AnggaranProgramKerja"]
        HE["HonorEkskur"]
        PA["PenjadwalanAktivitas"]
        PEX["ProkerIsEkskur"]
        PBP["ProkerIsBinaPrestasi"]
        PHR["ProkerIsPembinaanPengembanganHR"]
    end

    subgraph "2-Hop & Multi-Hop Models"
        FR["TanggalFrekuensiPelaksanaanProject"]
        UAG["UpdateAnggaranProgramKerja"]
        PPA["PengajuanPencairanAnggaran"]
        RPA["RincianItemPencairanAnggaran"]
        REA["RealisasiAnggaran"]
        CIN["CashIn"]
        HNE["HonorNonEkskur"]
        PH["PengajuanHonor (Polymorphic Scope)"]
    end

    TP --> PK
    TP --> BD
    TP --> SW
    TP --> KA
    TP --> PO

    PK --> EV
    PK --> AG
    PK --> HE
    PK --> PA
    PK --> PEX
    PK --> PBP
    PK --> PHR

    EV --> FR
    EV --> HNE
    AG --> UAG
    EV --> PPA
    FR --> PPA
    PPA --> RPA
    PPA --> REA
    FR --> REA
    PPA --> CIN
    FR --> CIN
    HNE --> PH
    HE --> PH
```

---

## 3. Formula, Scope & Helper Teknis

### A. Injeksi Global Scope (`ActiveTahunPelajaranScope`)
Scope dieksekusi secara otomatis saat model di-boot:

```php
// Direct Model
ProgramKerja::addGlobalScope(new ActiveTahunPelajaranScope());

// 1-Hop Model
TanggalPelaksanaanKegiatan::addGlobalScope(new ActiveTahunPelajaranScope('programKerja'));

// 2-Hop Model
HonorNonEkskur::addGlobalScope(new ActiveTahunPelajaranScope('tanggalPelaksanaanKegiatan.programKerja'));

// Dual FK Model (PengajuanPencairanAnggaran, RealisasiAnggaran, CashIn)
PengajuanPencairanAnggaran::addGlobalScope(new ActiveTahunPelajaranScope(customCallback: function ($builder, $currentId) {
    $builder->where(function ($q) use ($currentId) {
        $q->whereHas('tanggalPelaksanaanKegiatan.programKerja', fn ($pk) => $pk->where('program_kerja.id_tahun_pelajaran', $currentId))
          ->orWhereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', fn ($pk) => $pk->where('program_kerja.id_tahun_pelajaran', $currentId));
    });
}));
```

### B. Helper Model `TahunPelajaran`
- `TahunPelajaran::currentId()`: Mengembalikan integer ID tahun ajaran yang berlaku pada konteks request saat ini.
- `TahunPelajaran::current()`: Mengembalikan instance model `TahunPelajaran` aktif.
- `TahunPelajaran::scopeActive($query)`: Scope lokal untuk memfilter record aktif.
- `TahunPelajaran::canAccessGlobalFilter(?User $user)`: Memeriksa apakah user berhak menggunakan topbar switcher (semua role kecuali `PIC`, `PIC_EVENT`, `PIC_LINIMASA`).

---

## 4. Model, Lifecycle Hook & UI Components

### A. Lifecycle Hook: Single-Active Enforce
Pada model `TahunPelajaran`:
```php
protected static function booted()
{
    static::saving(function ($model) {
        if ($model->is_active) {
            static::withoutGlobalScopes()
                ->where('id', '!=', $model->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);
        }
    });
}
```

### B. UI Filament Resource (`TahunPelajaranResource`)
1. **Form Schema**:
   - `TextInput::make('tahun_pelajaran')` berformat `YYYY/YYYY` (wajib dan unique).
   - `Toggle::make('is_active')` untuk menentukan tahun aktif.
2. **Table Schema**:
   - Visual Badge status aktif / non-aktif.
   - Quick Row Action **"Jadikan Aktif"** untuk mengaktifkan tahun pelajaran secara instan dengan dialog konfirmasi.
   - `TernaryFilter::make('is_active')` untuk memfilter data aktif/arsip.
   - Proteksi `DeleteAction` yang memblokir penghapusan tahun ajaran yang sedang aktif.
3. **Topbar Switcher (`TahunPelajaranSwitcher`)**:
   - Komponen Livewire yang disematkan di topbar header Filament.
   - Menampilkan indikator tahun ajaran berjalan atau status switch aktif.
   - Menu aksi cepat untuk mengganti tahun atau tombol "Reset ke Tahun Aktif".

---

## 5. Hierarki Presedensi & Resolusi Konflik Filter

### A. Aturan Presedensi (Page-Level Precedence Principle)
Ketika pengguna menggunakan **filter tahun ajaran pada level halaman/widget/tabel** (misalnya pada Dashboard Anggaran, Dashboard Monitoring, Dashboard Penjadwalan, Rekap Honor, Kalender Akademik, atau filter tabel Siswa/Bidang), pilihan pada halaman tersebut **WAJIB mengambil presedensi tertinggi** dan mengesampingkan (`bypass`) nilai `session('tahun_pelajaran_aktif')` yang ada di topbar switcher.

```
┌────────────────────────────────────────────────────────┐
│ Filter Level Halaman / Widget / Tabel (Presedensi #1)   │ ──► Override & withoutGlobalScope
├────────────────────────────────────────────────────────┤
│ Topbar Switcher: session('tahun_pelajaran_aktif') (#2) │ ──► ActiveTahunPelajaranScope
├────────────────────────────────────────────────────────┤
│ Default Database: Tahun Pelajaran Aktif (is_active=1)  │ ──► Fallback Default
└────────────────────────────────────────────────────────┘
```

### B. Mekanisme Resolusi Query (`withoutGlobalScope`)
Untuk mencegah konflik kondisi SQL (`WHERE id_tahun_pelajaran = TopbarYear AND id_tahun_pelajaran = PageYear` yang selalu menghasilkan 0 baris):
1. **Helper & Kalkulator (`BudgetStat`, `BudgetPhaseCalculator`, `LpjBudgetHelper`, `ProgramKerjaStat`)**:
   - Jika `$filters['tahun_pelajaran']` disediakan, base query dan relasi `whereHas`/`with` memanggil `->withoutGlobalScope(ActiveTahunPelajaranScope::class)`.
   - Subquery agregat (`getPersiapanBudgetSubquery`, `getRealisasiBudgetSubquery`, `getHonorBudgetSubquery`, `getCashInBudget`) selalu mengabaikan `ActiveTahunPelajaranScope` agar agregasi terikat murni ke parent event tanpa terinterupsi filter global.
2. **Dashboard Widgets (Anggaran, Monitoring, Penjadwalan)**:
   - Mengekstrak `$tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;` dan menyertakannya ke dalam cache key serta parameter helper.
3. **Custom Pages (`RekapHonorPerUnit`, `KalenderAkademik`)**:
   - Menghapus global scope pada query internal dan memfilter data berdasarkan `$this->selectedTahunPelajaran`.
4. **Filament Table Filters (`SiswasTable`, `BidangsTable`)**:
   - Filter dropdown tahun pelajaran mengimplementasikan `query()` callback yang memanggil `->withoutGlobalScope(ActiveTahunPelajaranScope::class)->where(...)`.

