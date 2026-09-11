# Alur & Arsitektur Operasional Role PURCHASING

> Dokumen ini adalah *single source of truth* untuk proses bisnis, batasan hak akses, dan arsitektur teknis dari peran **PURCHASING** pada Yakobus Workspace One (WS1).

---

## 1. Konteks & Prinsip Bisnis

Role **PURCHASING** bertugas untuk memantau, merekapitulasi, dan memfasilitasi pengadaan barang, jasa, serta belanja modal investasi di lingkungan Sekolah Santo Yakobus dan Yayasan.

### Prinsip Utama Pembatasan Hak Akses:
1. **Fokus Pengadaan Terpusat**:
   Purchasing bertanggung jawab atas pengadaan barang/jasa untuk sarana prasarana umum dan proyek yang memiliki alokasi belanja modal (*capital expenditure / investasi*).
2. **Kriteria Proyek yang Dapat Diakses**:
   - **Seluruh Proyek GA1 & GA2**: Seluruh program kerja (baik operasional maupun investasi) dari unit **GA1** (*General Affairs 1*) dan **GA2** (*General Affairs 2*) dapat diakses sepenuhnya oleh Purchasing.
   - **Proyek Investasi Lintas Unit**: Seluruh program kerja yang terdaftar sebagai **Proyek Investasi** (`programKerjaInvestasi`) dari **seluruh unit sekolah** (TK, SD, SMP, SMA) maupun divisi Yayasan lainnya dapat diakses oleh Purchasing.
   - **Pengecualian Proyek Non-Investasi**: Proyek rutin/non-investasi dari unit sekolah (TK, SD, SMP, SMA) serta proyek internal divisi Yayasan lainnya (seperti HRD, Pastoral, dll.) **disembunyikan secara ketat** (*anti-IDOR*) dari antarmuka Purchasing.

---

## 2. Profil Akun Utama Purchasing

Berdasarkan audit akun produksi dan migrasi SSO:

| Parameter | Detail / Nilai | Keterangan |
| :--- | :--- | :--- |
| **Email** | `purchasing@mail.com` | Kredensial akun utama tim pengadaan |
| **Nama Pengguna** | `LISA WIBOWO` | Pegawai aktif divisi pengadaan |
| **Divisi** | `PEMBELIAN` | Struktur organisasi operasional |
| **Jabatan** | `SUPERVISOR` | Supervisor Pembelian Yayasan |
| **Unit Organisasi Terikat** | `YAYASAN` (ID: 17) | Terdaftar pada pivot `user_organization` |
| **Role Aktif (Spatie)** | `PURCHASING` | Terdaftar pada tabel `model_has_roles` |
| **Permissions Spatie** | `View:PurchasingProject`<br>`View:ProgramKerja`<br>`View:AnggaranProgramKerja` | Akses membaca daftar pengadaan, melihat detail proyek & anggaran |
| **Menu Navigasi Utama** | *Purchasing Project* (`/admin/purchasing-project`) | Tampil pada grup navigasi *Rencana Kerja Tahunan* |

---

## 3. Matriks Otorisasi & Akses Data (Anti-IDOR Policy)

Aturan pembatasan akses data dievaluasi secara terpusat oleh [`QueryUtils::applyAccessControl()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Database/QueryUtils.php#L74-L100):

| Unit Organisasi Pemilik Proyek | Proyek Non-Investasi (Rutin) | Proyek Investasi (`programKerjaInvestasi`) |
| :--- | :---: | :---: |
| **GA1** (*General Affairs 1*) | ✅ **Dapat Dilihat** | ✅ **Dapat Dilihat** |
| **GA2** (*General Affairs 2*) | ✅ **Dapat Dilihat** | ✅ **Dapat Dilihat** |
| **TK / SD / SMP / SMA** | ❌ **Tersembunyi** (*Filtered Out*) | ✅ **Dapat Dilihat** |
| **YAYASAN (Non-GA)** | ❌ **Tersembunyi** (*Filtered Out*) | ✅ **Dapat Dilihat** |
| **Unit Lainnya (HR, FO, dll)** | ❌ **Tersembunyi** (*Filtered Out*) | ✅ **Dapat Dilihat** |

> **Catatan Penting (Isolasi Non-Investasi Yayasan):**
> Walaupun akun `purchasing@mail.com` terikat dengan unit organisasi `YAYASAN` di tabel `user_organization`, sistem secara eksplisit **tidak** mengizinkan role `PURCHASING` melihat proyek non-investasi milik Yayasan. Hal ini mencegah staf purchasing melihat kegiatan internal divisi lain di bawah naungan Yayasan yang tidak berkaitan dengan pengadaan barang/aset.

---

## 4. Diagram Arsitektur Hak Akses Purchasing (Mermaid)

```mermaid
flowchart TD
    User([Pengguna Login: purchasing@mail.com]) --> CheckRole{Evaluasi Role Aktif}
    
    CheckRole -->|Bukan PURCHASING| OtherFlow[Alur Akses Role Reguler / Multi-Tenant]
    CheckRole -->|Role == PURCHASING| QueryHook[QueryUtils::applyAccessControl]
    
    subgraph QUERY_SCOPING["Scoping Query Database"]
        QueryHook --> Branch{Kriteria Record Proyek}
        Branch -->|Unit == GA1 atau GA2| Allowed1[✅ Izinkan Tampil di Tabel & Form]
        Branch -->|Punya Relasi programKerjaInvestasi| Allowed2[✅ Izinkan Tampil di Tabel & Form]
        Branch -->|Non-Investasi Unit Sekolah / Yayasan| Denied[❌ Filter Out / Abort 404 Route Binding]
    end
    
    subgraph UI_ENDPOINT["Akses Endpoint & Cetakan"]
        Allowed1 --> MenuUI[Menu Filament: Purchasing Project]
        Allowed2 --> MenuUI
        MenuUI --> DetailProker[View Program Kerja & Anggaran]
        MenuUI --> CetakPDF[CetakPurchasingController]
        
        CetakPDF --> AuthGuard{Otorisasi Endpoint Cetak}
        AuthGuard -->|Role == PURCHASING / Eksekutif| RenderPDF[📄 Generate PDF Rekap Pengadaan]
        AuthGuard -->|Role Non-Purchasing| Error403[⛔ HTTP 403 Forbidden]
    end

    classDef allowed fill:#d1fae5,stroke:#059669,stroke-width:2px;
    classDef denied fill:#fee2e2,stroke:#dc2626,stroke-width:2px;
    class Allowed1,Allowed2,RenderPDF allowed;
    class Denied,Error403 denied;
```

---

## 5. Rincian Implementasi Teknis

### 5.1 Query Scoping Terpusat ([`QueryUtils.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Database/QueryUtils.php))

Pada method `QueryUtils::applyAccessControl($query, $user, $organizationColumn, $relationToProgram)`:
1. Jika pengguna memiliki peran aktif `PURCHASING`:
   ```php
   if ($user->hasActiveRole('PURCHASING')) {
       $gaOrgIds = Organization::whereIn('nama_organization', ['GA1', 'GA2'])
           ->pluck('id')
           ->all();

       if ($relationToProgram) {
           return $query->whereHas($relationToProgram, function ($q) use ($gaOrgIds) {
               $q->where(function ($sub) use ($gaOrgIds) {
                   $sub->whereIn('id_organization', $gaOrgIds)
                       ->orWhereHas('programKerjaInvestasi');
               });
           });
       }

       return $query->where(function ($sub) use ($gaOrgIds, $organizationColumn) {
           $sub->whereIn($organizationColumn, $gaOrgIds)
               ->orWhereHas('programKerjaInvestasi');
       });
   }
   ```
2. **Penerapan pada Model Anak (*Child Models*)**:
   Ketika query dipanggil pada entitas anak (seperti [`TanggalPelaksanaanKegiatan`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/TanggalPelaksanaanKegiatan.php) atau [`AnggaranProgramKerja`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/AnggaranProgramKerja.php)), parameter `$relationToProgram = 'programKerja'` digunakan untuk menyaring record anak melalui relasi induknya.

### 5.2 Perlindungan Anti-IDOR pada Route Model Binding ([`ProgramKerjaResource.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Filament/Resources/ProgramKerjas/ProgramKerjaResource.php))

Untuk mencegah eksploitasi URL langsung (misal: user purchasing menebak ID proyek non-investasi di `/admin/program-kerjas/{id}`), method `getRecordRouteBindingEloquentQuery()` di-override untuk menerapkan `QueryUtils::applyAccessControl()`. Proyek yang tidak memenuhi kriteria otomatis melempar respons HTTP 404 (*Not Found*).

### 5.3 Otorisasi Endpoint Cetak ([`CetakPurchasingController.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Http/Controllers/Cetak/CetakPurchasingController.php))

Controller cetak dokumen purchasing menyediakan 2 aksi pencetakan dokumen A4 Portrait/Landscape:
1. **`cetakSemua(Request $request)`**: Mencetak rekapitulasi seluruh pengadaan barang & proyek investasi.
2. **`cetakSatu($record)`**: Mencetak lembar detail pengadaan untuk program kerja tertentu.

Kedua endpoint dikawal dengan pengecekan otorisasi ketat:
```php
if (! $user->hasAnyRole(['PURCHASING', 'SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN'])) {
    abort(403, 'Akses tidak diizinkan. Menu ini khusus untuk bagian Purchasing.');
}
```
Role non-purchasing (seperti guru, unit, atau kepala unit biasa) akan langsung ditolak dengan status HTTP 403.

---

## 6. Pengujian Terkait (Test Suite)

Pengujian komprehensif untuk memastikan keamanan dan fungsionalitas role `PURCHASING` dikonsolidasikan pada:
[`tests/Feature/Security/PurchasingAccessControlTest.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/tests/Feature/Security/PurchasingAccessControlTest.php)

| Kasus Uji | Verifikasi |
| :--- | :--- |
| `it verifies purchasing@mail.com account setup, role, and permissions` | Memastikan akun Lisa Wibowo memiliki role `PURCHASING` dan seluruh izin Spatie yang diwajibkan. |
| `it restricts purchasing role table query to GA1, GA2, and investment projects only` | Memverifikasi proyek GA1, GA2, dan Investasi seluruh unit muncul, sedangkan proyek non-investasi sekolah & Yayasan disembunyikan. |
| `it scopes child models via relationToProgram for purchasing role` | Memverifikasi filtering otomatis pada model anak (`TanggalPelaksanaanKegiatan`) melalui relasi induk. |
| `it enforces route binding anti-IDOR in ProgramKerjaResource for purchasing role` | Memverifikasi bahwa percobaan akses URL langsung ke ID proyek non-investasi unit lain ditolak oleh route binding. |
| `it authorizes CetakPurchasingController only for purchasing and executive roles` | Memverifikasi bahwa role non-purchasing ditolak dengan HTTP 403 saat mengakses endpoint cetak. |
