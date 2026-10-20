# Alur & Arsitektur User Role Switcher, Simulasi Peran & Impersonasi

> Dokumen ini adalah *single source of truth* untuk proses bisnis dan arsitektur teknis sistem **Role Switcher**, **Super Admin Role/Unit Simulation**, serta **User Impersonation** pada Yakobus Workspace One (WS1).

---

## 1. Konteks & Prinsip Bisnis

Pada ekosistem sekolah Yakobus, seorang staf/guru dapat memiliki lebih dari satu tanggung jawab (*multi-role*), misalnya bertindak sebagai **Kepala Unit SMP** sekaligus **PIC Proker Bina Prestasi** atau **Panitia Kegiatan**. Di sisi lain, **Super Admin** memerlukan kemampuan untuk memverifikasi tampilan/akses dari kacamata peran dan unit lain (*role & unit simulation*), serta melakukan pengujian langsung ke akun pengguna tertentu (*impersonation*) saat menangani kendala teknis.

### Prinsip Utama Sistem:
1. **Non-Destruktif (No Database Permission Mutation)**:
   Pergantian peran atau simulasi **TIDAK PERNAH** memodifikasi tabel izin dasar (`model_has_roles`). Seluruh status peran aktif disimpan secara terisolasi di dalam **Laravel Session**.
2. **Hierarki Resolusi Peran (Context Precedence)**:
   Sistem mengevaluasi peran aktif dengan urutan prioritas:
   `Simulasi Super Admin (simulated_role)` > `Konteks Multi-Role (active_role)` > `Mode Gabungan / Default (ALL)`.
3. **Audit Trail Penuh (Full Accountability)**:
   Setiap peralihan fokus peran, aktivasi simulasi, mulai impersonasi, dan akhir impersonasi dicatat ke dalam `activity_log` (`log_name = 'auth'`).
4. **Isolasi Multi-Tenant / Anti-IDOR**:
   Simulasi unit (`simulated_org_id`) langsung terintegrasi dengan filter query [`QueryUtils::applyAccessControl()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Database/QueryUtils.php) serta widget/helper terkait. Integrasi di level [`User::organizationId()/organizationIds()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/User.php) masih roadmap (lihat Pilar 1).

---

## 2. Perbandingan 3 Mode Operasional

| Fitur / Mode | Sasaran Pengguna | Mekanisme Sesi | Indikator UI | Tujuan Bisnis |
| :--- | :--- | :--- | :--- | :--- |
| **1. Multi-Role Switching (Model C)** | Pengguna dengan `> 1` role | `session('active_role')` | Pill dropdown di Topbar (`🎭 [Role / Semua Peran]`) | Memungkinkan user fokus pada tugas salah satu peran tanpa distraksi menu/notifikasi role lain. |
| **2. Super Admin Role Simulation (Model A)** | Khusus `SUPER_ADMIN` | `session('simulated_role')`<br>`session('simulated_org_id')` | Badge oranye dengan animasi pulse (`🧪 Simulasi: [Role] • [Unit]`) | Menguji UI, alur approval, dan filter database dari sudut pandang role & unit lain secara instan. |
| **3. Full User Impersonation** | Khusus `SUPER_ADMIN` | `session('impersonator_id')`<br>`Auth::login($target)` | Badge merah berkedip (`👤 Mode Impersonasi: [Nama]`) | Mengambil alih sesi akun pengguna secara penuh untuk investigasi isu data/bug operasional. |

---

## 3. Diagram Alur Sistem (Mermaid)

### 3.1 Resolusi Peran Aktif & Context Precedence
```mermaid
flowchart TD
    Start([Pemeriksaan Hak Akses: hasActiveRole]) --> CekSim{session 'simulated_role' ada?}
    CekSim -->|Ya & != 'ALL'| UseSim[Gunakan simulated_role]
    CekSim -->|Tidak| CekActive{session 'active_role' ada?}
    CekActive -->|Ya & != 'ALL'| UseActive[Gunakan active_role]
    CekActive -->|Tidak / Mode ALL| UseAll[Mode Gabungan: Spatie hasAnyRole]
    
    UseSim --> Eval[Evaluasi: in_array role terhadap target?]
    UseActive --> Eval
    UseAll --> Eval
    Eval --> Result([Return True / False])
```

### 3.2 Siklus Hidup Impersonasi Pengguna (*Impersonation Lifecycle*)
```mermaid
sequenceDiagram
    actor A as Super Admin
    participant W as Topbar / UsersTable
    participant S as Laravel Session
    participant L as ActivityLog
    participant U as Target User
    
    A->>W: Klik "Masuk ➔" atau Action "Impersonasi"
    W->>W: Validasi hak SUPER_ADMIN & bukan diri sendiri
    W->>S: Set impersonator_id = admin.id, impersonator_name = admin.name
    W->>L: Catat event 'impersonate_start'
    W->>W: Auth::login(targetUser) + session()->forget('active_role')
    W-->>A: Redirect ke /admin (Tampilan sebagai Target User + Badge Merah)
    
    Note over A,U: Super Admin beroperasi dengan identitas Target User
    
    A->>W: Klik "✕ Kembali ke [Super Admin]"
    W->>S: Ambil impersonator_id & forget session impersonasi
    W->>L: Catat event 'impersonate_stop'
    W->>W: Auth::login(originalAdmin)
    W-->>A: Redirect ke /admin (Sesi Super Admin pulih)
```

---

## 4. Komponen & Implementasi Teknis

### 4.1 Model User ([`User.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/User.php))
- **`currentActiveRole(): ?string`**: Mengembalikan nama role aktif yang berlaku di sesi saat ini (memprioritaskan simulasi).
- **`hasActiveRole(string|array $roles): bool`**: Memeriksa apakah role target aktif dalam konteks sesi pengguna.
- **`isMultiRole(): bool`**: Mengetahui apakah pengguna memiliki lebih dari 1 role Spatie.
- **`getAvailableRoles(): array`**: Mengambil daftar seluruh nama role yang dimiliki pengguna.

### 4.2 Livewire Dropdown ([`RoleSwitcherDropdown.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Livewire/Topbar/RoleSwitcherDropdown.php) & [`role-switcher-dropdown.blade.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/resources/views/livewire/topbar/role-switcher-dropdown.blade.php))
- **Pemilih Unit Simulasi**: Properti `$selectedSimulatedOrgId` memungkinkan admin mensimulasikan role pada unit tertentu (`TK`, `SD`, `SMP`, `SMA`, `GA1`, `GA2`, dll.).
- **Live Search Impersonasi**: Properti `$searchUser` mencari user secara instan berdasarkan nama/email untuk pemicuan impersonasi cepat dari Topbar.
- **Desain Vanilla CSS & Dark Mode**: Menggunakan CSS Custom Properties (`--rs-bg-panel`, `--rs-amber-bg`, dll.) yang ter-scope dan mendukung `.dark` mode bawaan Filament.

### 4.3 Table Action Impersonasi ([`UsersTable.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/Users/Tables/UsersTable.php))
- Record Action dengan modal konfirmasi dan proteksi otorisasi khusus Super Admin.

### 4.4 Penyelarasan Navigasi Panel ([`AdminPanelProvider.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Providers/Filament/AdminPanelProvider.php))
- Seluruh navigasi Filament dievaluasi menggunakan `auth()->user()->hasActiveRole(...)` sehingga menu langsung merespons perubahan konteks peran.

### 4.5 Scoping Akses Khusus Role Operasional (`QueryUtils.php`)

Selain hierarki peran umum, sistem menerapkan aturan *scoping access control* khusus via [`QueryUtils::applyAccessControl()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Database/QueryUtils.php) untuk peran operasional tertentu:
1. **Role `PURCHASING`**:
   - Dibatasi secara ketat untuk **hanya melihat**:
     - Seluruh proyek dari unit **GA1** dan **GA2**.
     - Proyek investasi (`programKerjaInvestasi`) dari **seluruh unit**.
   - Proyek non-investasi dari unit sekolah (TK, SD, SMP, SMA) maupun Yayasan disaring keluar dari hasil query.
   - Endpoint cetak Purchasing ([`CetakPurchasingController`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Http/Controllers/Cetak/CetakPurchasingController.php)) dilindungi otorisasi khusus (`PURCHASING`, `SUPER_ADMIN`, atau manajemen).
   - Didokumentasikan lengkap pada [`alur_role_purchasing.md`](alur_role_purchasing.md).
2. **Role `MANAJEMEN`**:
   - Terikat pada unit organisasinya (GA1, GA2, Yayasan).
   - Memiliki alur kerja cepat tanpa linimasa (*streamlined workflow*) yang didokumentasikan lengkap pada [`alur_role_manajemen.md`](alur_role_manajemen.md).

---

## 5. Rencana Pematangan Tingkat Lanjut (*Advanced Maturation Roadmap*)

Berikut adalah 5 pilar penyempurnaan sistem Role Switcher & Impersonasi yang dirancang untuk fase pematangan berikutnya:

```mermaid
graph TD
    P1[Pilar 1: Sinkronisasi Unit Model User] --> Core[Enterprise-Grade Role Switcher]
    P2[Pilar 2: Audit Trail Preservasi Causer] --> Core
    P3[Pilar 3: Safeguard & Keamanan Sesi] --> Core
    P4[Pilar 4: Global Sticky Warning Bar] --> Core
    P5[Pilar 5: One-Click Unified Reset] --> Core
```

> **Status Implementasi (verifikasi 2026-10-20):**
> - ✅ **Pilar 2 — SELESAI**: metadata `impersonated_by` otomatis dicatat oleh `BaseActivityTransformer` saat sesi impersonasi aktif.
> - ⚠️ **Pilar 3 — SEBAGIAN**: anti-nested impersonation dan blokir target `SUPER_ADMIN` sudah aktif di `RoleSwitcherDropdown::impersonateUser()`; `session()->regenerate()` dan *action lock* belum diterapkan.
> - ❌ **Pilar 1 — BELUM**: `User::organizationId()`/`organizationIds()` belum membaca `session('simulated_org_id')`.
> - ❌ **Pilar 4 — BELUM**: belum ada sticky warning bar khusus simulasi/impersonasi (render hook `BODY_START` yang ada hanya banner monitoring/KU/keuangan).
> - ❌ **Pilar 5 — BELUM**: belum ada aksi reset terpadu; yang tersedia baru `resetSimulation()` untuk konteks simulasi peran.

### Pilar 1: Sinkronisasi Unit Organisasi pada Level Model [`User`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/User.php)
- **Tujuan**: Memastikan method `$user->organizationId()` dan `$user->organizationIds()` membaca `session('simulated_org_id')`.
- **Manfaat**: Seluruh controller cetak PDF ([`CetakDokumenController`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Http/Controllers/Cetak/CetakDokumenController.php)), Form Filament, dan Policy otomatis tersinkronisasi dengan unit simulasi tanpa perlu modifikasi query manual.

### Pilar 2: Jejak Audit Preservasi Causer (`impersonated_by`)
- **Tujuan**: Menyisipkan metadata `impersonated_by` ke dalam properti `activity_log` saat Super Admin melakukan mutasi data atas nama akun yang di-impersonate.
- **Manfaat**: Menjamin transparansi hukum/audit sistem dan mencegah tuduhan salah (*false accountability*) kepada pemilik akun asli.

### Pilar 3: Penguatan Keamanan & Safeguard Sesi Impersonasi
- **Tujuan**:
  1. *Anti-Nested Impersonation*: Menolak impersonasi baru jika sesi impersonasi sedang aktif.
  2. *Session Regeneration*: Memanggil `session()->regenerate()` saat login dan stop impersonasi untuk mencegah *session fixation*.
  3. *Action Lock*: Menyembunyikan aksi penggantian password dan penghapusan akun pada tabel pengguna saat mode impersonasi aktif.

### Pilar 4: UI/UX Global Sticky Warning Bar di Panel Filament
- **Tujuan**: Menambahkan banner peringatan sticky di atas panel Filament (`PanelsRenderHook::BODY_START`) berwarna kuning bergaris (simulasi) atau merah (impersonasi) agar admin selalu menyadari kondisi sesinya.

### Pilar 5: Tombol Reset Cepat Seluruh Konteks (*One-Click Context Reset*)
- **Tujuan**: Menyediakan satu tombol pintas untuk mereset seluruh filter konteks sekaligus (mengembalikan Tahun Pelajaran ke Tahun Aktif dan Peran ke *Semua Peran*).

---

## 6. Daftar Pengujian Terkait (*Test Suite*)

| File Test | Cakupan Uji |
| :--- | :--- |
| [`tests/Unit/Sso/RoleSwitcherContextTest.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Unit/Sso/RoleSwitcherContextTest.php) | Multi-role context switching, Super Admin simulation with organization scoping, Livewire rendering, quick user search, impersonation & stop impersonation flow, audit logging. |
| [`tests/Feature/Security/PurchasingAccessControlTest.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Feature/Security/PurchasingAccessControlTest.php) | Scoping akses khusus role `PURCHASING` (GA1, GA2, dan proyek investasi) serta proteksi cetak purchasing. |
| [`tests/Feature/Security/PengurusYayasanAccessTest.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Feature/Security/PengurusYayasanAccessTest.php) | Pengujian end-to-end akun, role `PENGURUS_YAYASAN`, visibilitas cross-unit, dan proteksi strict read-only. |
| [`tests/Feature/Phases/ManajemenWorkflowTest.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Feature/Phases/ManajemenWorkflowTest.php) | Alur siklus hidup lengkap role `MANAJEMEN` tanpa linimasa dan bypass approval KU. |
| [`tests/Feature/Security/ResourceAccessControlTest.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Feature/Security/ResourceAccessControlTest.php) | Validasi isolasi data unit dan pembatasan akses berbasis peran. |

