# Alur & Arsitektur Operasional Role PENGURUS YAYASAN

> Dokumen ini adalah *single source of truth* untuk proses bisnis, batasan hak akses, kredensial akun, dan arsitektur teknis dari peran eksekutif **Pengurus Yayasan** (`PENGURUS_YAYASAN`) pada Yakobus Workspace One (WS1).

---

## 1. Konteks & Prinsip Bisnis

Role **Pengurus Yayasan** dirancang khusus untuk pimpinan tertinggi yayasan ("boss besar") yang membutuhkan transparansi dan pengawasan menyeluruh terhadap seluruh siklus kerja institusi pendidikan Santo Yakobus: mulai dari perencanaan strategis, eksekusi anggaran, persiapan kegiatan, pelaksanaan di lapangan, hingga pelaporan pertanggungjawaban (LPJ) dan evaluasi capaian.

### Prinsip Utama Hak Akses:
1. **Visibilitas Penuh Lintas Unit (Global Cross-Organization Visibility)**:
   - Pengurus Yayasan memiliki hak pandang global tanpa batasan isolasi unit (*cross-unit bypass*).
   - Seluruh program kerja, anggaran, pengajuan pencairan, event, dan laporan pertanggungjawaban dari seluruh unit sekolah (**TK, SD, SMP, SMA, Daycare, GA1, GA2, Kantor Yayasan**) dapat dipantau langsung.
2. **Strict Read-Only (Murni Pemantau / Pengawas)**:
   - Pengurus Yayasan **TIDAK MEMILIKI HAK MUTASI DATA**.
   - Tidak memiliki permission Spatie untuk `Create`, `Update`, `Delete`, `Restore`, `ForceDelete`, `Reorder`, atau `Replicate`.
   - Tidak terlibat dalam alur persetujuan operasional (*operational approval state machine*): tidak dapat melakukan approve/reject proposal, approval LPJ, submit pelaksanaan, atau submit LPJ.
   - Tombol-tombol aksi pemicu alur (*action buttons*) seperti `submit_lpj`, `submit_pelaksanaan`, dan `edit_lokasi` secara otomatis disembunyikan dan diproteksi dari akun ini.
3. **Akses Dokumen & Analitika Eksekutif**:
   - Dapat melihat dan mencetak (*stream PDF / export CSV*) rekapitulasi program kerja, anggaran, kwitansi pencairan, group cek, cash in, defisit, dan laporan proyek di seluruh unit.
   - Dapat mengakses penuh **Scorecard Dashboard**, **Evaluasi Kuartal**, **Monitoring Anggaran**, dan beralih antar **Tahun Pelajaran** aktif maupun arsip lampau.

---

## 2. Profil Akun Utama Pengurus Yayasan

Berdasarkan database migrasi dan seeder aplikasi:

| Parameter | Detail / Nilai | Keterangan |
| :--- | :--- | :--- |
| **Email Akun** | `pengurus_yayasan@mail.com` | Kredensial akun resmi pengurus yayasan |
| **Nama Pengguna** | `Pengurus Yayasan` | Label nama akun di topbar dan profil |
| **Password Default** | *(tidak didokumentasikan — dikelola IT; wajib diganti saat onboarding)* | Terenkripsi bcrypt |
| **Unit Organisasi Terikat** | `YAYASAN` (ID: 17) | Terdaftar pada pivot `user_organization` |
| **Role Code (Spatie)** | `PENGURUS_YAYASAN` | Terdaftar pada tabel `roles` dan `model_has_roles` |
| **Display Label** | `Pengurus Yayasan` | Terdaftar di [`User::roleLabels()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/User.php) |
| **Permissions Spatie** | Seluruh permission `View:*` dan `ViewAny:*` | Hak akses baca ke seluruh resource, page, dan widget |
| **Switching & Simulasi** | Tersedia di Topbar Role Switcher | Super Admin dapat melakukan simulasi peran `PENGURUS_YAYASAN` |

---

## 3. Matriks Hak Akses Sepanjang 5 Fase Siklus Program

| Fase Siklus | Modul / Entitas Terkait | Hak Baca (`View` / `ViewAny`) | Hak Aksi Operasional | Catatan Proteksi |
| :--- | :--- | :---: | :---: | :--- |
| **Fase 1: Desain** | Program Kerja (RKT), Outcome, Output, Aktor (DARCI) | ✅ **Bisa Lihat Semua Unit** | ❌ **Dilarang Tambah/Ubah/Hapus** | Tidak dapat membuat/mengedit draft proker |
| **Fase 2: Perencanaan** | Tanggal Kegiatan, Linimasa, Anggaran (RAPB), Revisi | ✅ **Bisa Lihat Semua Unit** | ❌ **Dilarang Submit / Approve** | Tidak memvalidasi approval perencanaan |
| **Fase 3: Persiapan** | Pencairan Dana, Kwitansi, Group Cek, Transfer, Honor | ✅ **Bisa Lihat Semua Unit** | ❌ **Dilarang Ajukan / Cairkan** | Hanya memantau status pencairan & honor |
| **Fase 4: Pelaksanaan** | Pemantauan Agenda, Tugas Linimasa, PIC Pelaksana | ✅ **Bisa Lihat Semua Unit** | ❌ **Tombol Submit Disembunyikan** | Action `submit_pelaksanaan` hidden & guarded |
| **Fase 5: Pelaporan (LPJ)** | Realisasi Anggaran, Nota, Cash In, Defisit, Project Report | ✅ **Bisa Lihat Semua Unit** | ❌ **Tombol Submit Disembunyikan** | Action `submit_lpj` hidden & guarded |
| **Eksekutif & Reporting** | Scorecard Dashboard, Evaluasi Kuartal, Cetak Rekap PDF | ✅ **Akses Penuh Seluruh Unit** | ℹ️ **Download & Cetak Diizinkan** | Bypass anti-IDOR di seluruh Cetak Controller |

---

## 4. Diagram Alur & Arsitektur Hak Akses (Mermaid)

```mermaid
flowchart TD
    User([Pengguna Login: pengurus_yayasan@mail.com]) --> RoleCheck{Role: PENGURUS_YAYASAN}
    
    subgraph MultiTenantScoping["1. Resolusi Multi-Tenant (QueryUtils)"]
        RoleCheck --> QueryScope[QueryUtils::applyAccessControl]
        QueryScope -->|PENGURUS_YAYASAN terdaftar| BypassOrg[Bypass Filter Organisasi: Tampilkan Semua Unit]
    end

    subgraph PermissionPolicy["2. Kebijakan Izin (Spatie & Shield)"]
        RoleCheck --> CheckPerm{Jenis Aksi}
        CheckPerm -->|View / ViewAny| AllowView[Izinkan Tampilan Data & Tabel]
        CheckPerm -->|Create / Update / Delete| DenyMutation[Tolak Aksi: 403 Forbidden]
    end

    subgraph ActionGuards["3. Proteksi Halaman Khusus"]
        RoleCheck --> PageLPJ[Halaman ViewLpj]
        RoleCheck --> PagePelaksanaan[Halaman ViewPelaksanaan]
        PageLPJ --> HideSubmitLpj[Sembunyikan Tombol submit_lpj]
        PagePelaksanaan --> HideSubmitPelaksanaan[Sembunyikan Tombol submit_pelaksanaan]
    end

    subgraph ReportingAccess["4. Cetak & Analitika Eksekutif"]
        RoleCheck --> DocControllers[CetakDokumen & Export CSV]
        RoleCheck --> Dashboard[Scorecard & Evaluasi Kuartal]
        DocControllers --> AllowStream[Stream PDF & Unduh Laporan Bebas 403]
        Dashboard --> FullExecutive[Akses Metrik Agregat Seluruh Unit]
    end
```

---

## 5. Implementasi Teknis & Titik Integrasi Kode

1. **Definisi Role & Label**:
   - Model [`User`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/User.php): Mendaftarkan `'PENGURUS_YAYASAN' => 'Pengurus Yayasan'` pada `roleLabels()`.
2. **Pengecualian Scoping Multi-Tenant**:
   - [`QueryUtils::applyAccessControl()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Database/QueryUtils.php#L27): Menambahkan `PENGURUS_YAYASAN` ke dalam daftar role lintas unit.
   - [`QueryUtils::getAllowedOrganizationIds()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Database/QueryUtils.php#L207): Mengembalikan `null` saat user aktif memiliki role ini.
3. **Analitika & Dashboard Scorecard**:
   - [`BudgetScorecardDetailHelper.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Scorecard/BudgetScorecardDetailHelper.php#L35): Membebaskan pembatasan unit organisasi.
   - [`EvaluasiKuartalHelper.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Evaluasi/EvaluasiKuartalHelper.php#L39): `isGlobalExecutiveUser()` mengembalikan `true`.
   - [`BudgetStat.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Budget/BudgetStat.php): Memasukkan `PENGURUS_YAYASAN` ke dalam pengecualian restriksi PIC.
4. **Navigasi Panel & Pemilih Tahun Pelajaran**:
   - [`TahunPelajaranSwitcher.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Livewire/Topbar/TahunPelajaranSwitcher.php) & [`TahunPelajaran.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/TahunPelajaran.php): Mendaftarkan role ke `$managerialRoles`.
   - Resource Navigation: Terdaftar pada `shouldRegisterNavigation()` di `ProgramKerjaResource`, `TanggalPelaksanaanKegiatanResource`, `TanggalFrekuensiPelaksanaanProjectResource`, `AnggaranProgramKerjaResource`, `PengajuanPencairanAnggaranResource`, dan halaman rekap honor.
5. **Proteksi Tombol Aksi Mutasi**:
   - [`ViewLpj.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php): `submit_lpj` disembunyikan via `->visible(...)` dan ditolak saat invokasi aksi.
   - [`ViewPelaksanaan.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPelaksanaan.php): `submit_pelaksanaan` dan `edit_lokasi` disembunyikan via `->visible(...)` dan diproteksi di closure action.
6. **Controller Cetak & Export**:
   - Seluruh endpoint di [`CetakDokumenController.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Http/Controllers/Cetak/CetakDokumenController.php), [`CetakProgramKerjaController.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Http/Controllers/Cetak/CetakProgramKerjaController.php), [`CetakPurchasingController.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Http/Controllers/Cetak/CetakPurchasingController.php), dan [`ExportProjectReportCsvController.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Http/Controllers/Export/ExportProjectReportCsvController.php) memasukkan `PENGURUS_YAYASAN` ke dalam otorisasi manajerial.
