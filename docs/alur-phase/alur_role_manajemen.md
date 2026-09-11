# Alur & Arsitektur Operasional Role MANAJEMEN

> Dokumen ini adalah *single source of truth* untuk proses bisnis dan arsitektur teknis dari peran **MANAJEMEN** pada Yakobus Workspace One (WS1).

---

## 1. Konteks & Prinsip Bisnis

Role **MANAJEMEN** dirancang khusus untuk staf dan pimpinan unit kerja operasional/manajerial (seperti **GA1**, **GA2**, dan **Yayasan**) yang memiliki alur kerja berorientasi langsung ke **anggaran operasional dan pencairan (*budget-centric*)**, tanpa memerlukan birokrasi perancangan desain dan pengisian linimasa (*timeline checklist*) seperti pada unit sekolah reguler (TK, SD, SMP, SMA).

### Perbandingan Alur: Reguler (Unit/PIC) vs MANAJEMEN

| Aspek / Fase | Alur Reguler (Unit / PIC Sekolah) | Alur MANAJEMEN (GA1, GA2, Yayasan) |
| :--- | :--- | :--- |
| **Fase 1: Desain Proker** | Wajib input proposal desain lengkap & persetujuan berjenjang: Unit $\rightarrow$ Kepala Unit $\rightarrow$ PLH. | **Di-bypass total**. Diinput via form cepat `InputProjectManajemen` dan langsung berstatus `DIAPPROVE_PLH` (fase `Planning`). Menu Desain di sidebar disembunyikan. |
| **Fase 2: Perencanaan** | Wajib melengkapi 8-10 sub-page linimasa event (Tujuan, Panitia, Materi, Peserta, Kebutuhan, Rundown, dll.) sebelum status perencanaan selesai. | **Bypass Linimasa Total**. Tidak ada linimasa; indikator perencanaan otomatis tuntas (*Perencanaan event selesai*). Data diedit via `ViewProjectManajemen`. |
| **Fase 3: Persiapan** | Pengajuan pencairan anggaran & pendaftaran honorarium. | Pengajuan pencairan anggaran & pendaftaran honorarium operasional (`HonorNonEkskurRelationManager`) terbuka penuh. |
| **Fase 4: Pelaksanaan** | Wajib mengisi linimasa pelaksanaan, mengisi nilai aktual output kunci, dan klik "Submit Pelaksanaan". | **Di-bypass total**. Tidak ada form pelaksanaan atau kewajiban submit pelaksanaan. |
| **Fase 5: Pelaporan (LPJ)** | Submit LPJ mewajibkan `pelaksanaan_submitted_at` dan verifikasi output kunci; antrean persetujuan mulai dari Kepala Unit (`DIAJUKAN`). | Gate submit LPJ mengabaikan pelaksanaan & output kunci; submit LPJ langsung melompat ke antrean Keuangan (`DIAPPROVE_KEPALA_UNIT` / *Submitted to Finance*). |
| **Project Report** | Submit Project Report masuk ke antrean Kepala Unit (`DIAJUKAN`). | Submit Project Report langsung melompat ke antrean Direktur Pelaksana (`DIAJUKAN_KE_PLH`). |
| **Feedback & Refleksi** | Tersedia di level Project Report. | **Hanya di level Project Report** (`FeedbackRefleksiProgramKerjaRelationManager`). Tidak ada refleksi per frekuensi event. |

---

## 2. Diagram Siklus Hidup Alur MANAJEMEN (Mermaid)

```mermaid
flowchart TD
    subgraph F1["Fase 1: Desain (Bypass)"]
        A[InputProjectManajemen] -->|Auto-Approve PLH| B[ProgramKerja: DIAPPROVE_PLH<br/>Phase: Planning]
    end

    subgraph F2["Fase 2: Perencanaan (Tanpa Linimasa)"]
        B --> C[TanggalPelaksanaanKegiatansTable]
        C -->|Bypass Linimasa| D[Status Perencanaan: Selesai Otomatis<br/>isPlanningSelesai = true]
        C -->|Klik Edit / View| E[ViewProjectManajemen<br/>Budget & Event Detail]
    end

    subgraph F3["Fase 3: Persiapan & Anggaran"]
        D --> F[Pencairan Anggaran & Honor Non-Ekskur]
        F -->|Approval Finance| G[Dana Dicairkan / Auto-Sync Transfer]
    end

    subgraph F4["Fase 4: Pelaksanaan (Bypass)"]
        G -->|Bypass Pelaksanaan| H[Siap Buat LPJ<br/>canSubmitLpj = true]
    end

    subgraph F5["Fase 5: Pelaporan (LPJ & Project Report)"]
        H --> I[Isi Nota & Realisasi Anggaran<br/>ViewLpj]
        I -->|Submit LPJ| J[approval_lpj: DIAPPROVE_KEPALA_UNIT<br/>Langsung Masuk Antrean Keuangan]
        J -->|Finance Approve & CashIn/Defisit| K[approval_lpj: DIAJUKAN_KE_EXECUTIVE_DIRECTOR]
        K -->|PLH Approve| L[LPJ Selesai Final]
        
        L --> M[Project Report<br/>ViewProjectReport]
        M -->|Submit Report| N[approval_project_report: DIAJUKAN_KE_PLH<br/>Langsung Masuk Antrean PLH]
        N -->|PLH Approve| O[Project Report Approved Final]
    end

    classDef bypass fill:#fef3c7,stroke:#d97706,stroke-width:2px;
    classDef active fill:#d1fae5,stroke:#059669,stroke-width:2px;
    class F1,F4 bypass;
    class F2,F3,F5 active;
```

---

## 3. Rincian Implementasi Teknis per Fase

### 3.1 Identifikasi Project Manajemen
Sistem mengenali suatu proyek sebagai alur manajemen melalui method helper model [`ProgramKerja::isManajemenProject()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/ProgramKerja.php):
- Mengembalikan `true` jika:
  - `status_input_project === StatusInputProject::Utama` (proyek yang diinput melalui jalur `InputProjectManajemen`), ATAU
  - Unit organisasi proyek adalah **GA1**, **GA2**, atau **Yayasan** (`$this->organization?->nama`), ATAU
  - User aktif saat ini memiliki role `MANAJEMEN`.

### 3.2 Fase 1: Desain (Bypass Total)
1. **Navigasi Sidebar Disembunyikan**:
   Pada [`ProgramKerjaResource::shouldRegisterNavigation()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/ProgramKerjas/ProgramKerjaResource.php), role `MANAJEMEN` dieksklusikan dari navigasi Desain Proker agar tidak terjadi kebingungan alur.
2. **Pembuatan Proyek Cepat**:
   User role `MANAJEMEN` membuat proyek melalui halaman [`InputProjectManajemen.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Pages/ProgramKerja/InputProjectManajemen.php). Proyek langsung diinisialisasi dengan:
   - `status_approval = StatusApproval::DIAPPROVE_PLH`
   - `status_phase = 'Planning'`
   - `status_input_project = StatusInputProject::Utama`
   - **Tanpa Task Linimasa Dummy**: Kode lama yang menyisipkan dummy linimasa (`SyncLinimasa`) telah dibersihkan secara penuh.

### 3.3 Fase 2: Perencanaan (Bypass Total Linimasa)
1. **Tabel Perencanaan ([`TanggalPelaksanaanKegiatansTable.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/TanggalPelaksanaanKegiatans/Tables/TanggalPelaksanaanKegiatansTable.php))**:
   - Kolom `status_perencanaan`: Untuk event manajemen, otomatis menampilkan badge hijau `'Perencanaan event selesai'` dengan tooltip:
     `"Alur Manajemen: Tidak memerlukan pengisian linimasa."`
   - Method `isPlanningSelesai()` otomatis mengembalikan `true` tanpa melakukan loop query ke task linimasa.
   - Aksi baris *Edit* dan *View* secara kondisional mengarahkan user role MANAJEMEN ke halaman `ViewProjectManajemen`.
2. **Kalkulasi Task Tertunda ([`TanggalPelaksanaanKegiatan.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/TanggalPelaksanaanKegiatan.php))**:
   - Method `getUnfinishedPlanningActivities()` langsung mengembalikan koleksi kosong `collect()` jika `isManajemenProject()` bernilai `true`.
3. **Penyembunyian Tab Linimasa ([`LinimasaProgramKerjaRelationManager.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/LinimasaProgramKerjaRelationManager.php))**:
   - Method `canViewForRecord()` mengembalikan `false` jika user memiliki role `MANAJEMEN` atau record adalah `isManajemenProject()`.
   - Method `getAllRelationManagers()` dan `aktifRelation()` pada [`ViewTanggalPelaksanaanKegiatan.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php) memfilter `LinimasaProgramKerjaRelationManager` keluar dari daftar tab.
4. **Kalkulator Progres ([`EventProgressCalculator.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Event/EventProgressCalculator.php))**:
   - `getDesainScore()` mengembalikan nilai maksimal **10 poin**.
   - `isDataSyncComplete()` selalu mengembalikan `true` agar tidak menghambat transisi fase.

### 3.4 Fase 3: Persiapan & Pengelolaan Honor
- Role `MANAJEMEN` memiliki akses penuh untuk mengajukan pencairan anggaran operasional.
- Pada [`HonorNonEkskurRelationManager.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/HonorNonEkskurRelationManager.php), method `isReadOnly()` mengizinkan manipulasi data (create, edit, delete) bagi user `MANAJEMEN` yang berada pada unit organisasi yang sama dengan event.

### 3.5 Fase 4: Pelaksanaan (Bypass Total)
- Alur MANAJEMEN tidak mewajibkan pengisian linimasa pelaksanaan maupun pelaporan output kunci.
- Pada method validation gate LPJ [`TanggalFrekuensiPelaksanaanProject::getLpjSubmitValidationDetails()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/TanggalFrekuensiPelaksanaanProject.php):
  - Syarat `pelaksanaan_submitted_at` dan kegiatan linimasa `'Update Output Kunci'` **diabaikan sepenuhnya** untuk project manajemen.
  - Event langsung berstatus valid untuk disubmit LPJ (`can_submit = true`).

### 3.6 Fase 5: Pelaporan LPJ & Project Report
1. **Daftar LPJ ([`LpjEvent.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Pages/Event/LpjEvent.php))**:
   - Query tabel dikawal dengan `QueryUtils::applyAccessControl($query, 'programKerja')` sehingga role MANAJEMEN dapat melihat seluruh LPJ di unit organisasinya.
2. **Form Realisasi & Nota**:
   - [`NotaRealisasiAnggaranRelationManager.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/NotaRealisasiAnggaranRelationManager.php) dan [`RealisasiAnggaranRelationManager.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/RealisasiAnggaranRelationManager.php) mengizinkan pembuatan dan pengubahan rekor oleh role `MANAJEMEN`.
3. **Submit LPJ Langsung ke Keuangan ([`ViewLpj.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php))**:
   - Tombol submit LPJ pada proyek manajemen menuliskan status approval langsung ke:
     `ApprovalLpj::updateOrCreate(['status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT])`
   - Ini menempatkan LPJ langsung pada tab **"Submitted to Finance"** di antrean Keuangan (`ApprovalLpj.php`), melewati tahap review Kepala Unit.
4. **Submit Project Report Langsung ke PLH ([`ViewProjectReport.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/ProgramKerjas/Pages/ViewProjectReport.php))**:
   - Tombol submit Project Report pada proyek manajemen menuliskan status approval langsung ke:
     `ApprovalProjectReport::updateOrCreate(['status_approved' => StatusApproval::DIAJUKAN_KE_PLH])`
   - Ini menempatkan Project Report langsung pada antrean Direktur Pelaksana (PLH), melewati tahap review Kepala Unit.
5. **Sentralisasi Refleksi / Feedback**:
   - Sesuai keputusan arsitektur, refleksi kegiatan dikonsolidasikan pada level program kerja via [`FeedbackRefleksiProgramKerjaRelationManager.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/ProgramKerjas/RelationManagers/FeedbackRefleksiProgramKerjaRelationManager.php) di halaman Project Report, dan tidak diduplikasi pada level frekuensi event individual.

---

## 4. Matriks Izin Spatie (Role & Permissions)

Sinkronisasi izin Spatie untuk role `MANAJEMEN` dilakukan melalui migrasi:
[`database/migrations/2026_09_11_000001_sync_manajemen_role_permissions.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/database/migrations/2026_09_11_000001_sync_manajemen_role_permissions.php)

Izin yang diberikan mencakup:
- **Perencanaan & Event**: `view_any_tanggal::pelaksanaan::kegiatan`, `view_tanggal::pelaksanaan::kegiatan`, `update_tanggal::pelaksanaan::kegiatan`, `view_any_tanggal::frekuensi::pelaksanaan::project`, `view_tanggal::frekuensi::pelaksanaan::project`, `update_tanggal::frekuensi::pelaksanaan::project`.
- **Realisasi & Nota**: `view_any_nota::realisasi::anggaran`, `create_nota::realisasi::anggaran`, `update_nota::realisasi::anggaran`, `delete_nota::realisasi::anggaran`, `view_any_realisasi::anggaran`, `create_realisasi::anggaran`, `update_realisasi::anggaran`, `delete_realisasi::anggaran`.
- **Honorarium**: `view_any_honor::non::ekskur`, `create_honor::non::ekskur`, `update_honor::non::ekskur`, `delete_honor::non::ekskur`.
- **Project Report**: `view_any_approval::project::report`, `view_approval::project::report`, `update_approval::project::report`.

---

## 5. Pengujian Terkait (Test Suite)

| File Test | Cakupan Uji |
| :--- | :--- |
| [`tests/Feature/Phases/ManajemenWorkflowTest.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Feature/Phases/ManajemenWorkflowTest.php) | **End-to-end lifecycle test**: Desain bypass, status perencanaan instan tanpa linimasa, penyembunyian relation manager linimasa, submit LPJ bypass pelaksanaan ke Keuangan, submit Project Report langsung ke PLH, serta refleksi di level project report. |
| [`tests/Feature/Security/ResourceAccessControlTest.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Feature/Security/ResourceAccessControlTest.php) | Isolasi akses data unit untuk role MANAJEMEN. |
