# Alur & Arsitektur Logging Aktivitas Pengguna (Activity Log)

Dokumen ini mendefinisikan arsitektur, standarisasi, alur kerja, dan konfigurasi logging aktivitas pengguna pada Yakobus Web App.

---

## 1. Konteks & Prinsip Bisnis

Logging aktivitas pengguna dirancang untuk menyediakan *audit trail* yang transparan, aman, dan mudah dibaca (*human-readable*) atas setiap tindakan pengguna di dalam aplikasi:
1. **Full Unification Architecture**: Seluruh 156+ model Eloquent diawasi secara otomatis melalui pipeline tunggal tanpa duplikasi data log.
2. **Universal Foreign Key Resolution**: Mengonversi ID relasi numerik menjadi nama yang bermakna baik dengan konvensi awalan `id_*` (contoh: `id_organization`, `id_employee`, `id_tahun_pelajaran`) maupun akhiran `*_id` (contoh: `organization_id`, `user_id`).
3. **Dedicated Transformers**: Log naratif khusus (seperti komparasi budget baseline dan jumlah siswa pada `Organization`) diisolasi dalam transformer khusus (`OrganizationTransformer`), menjaga model tetap bersih.
4. **Audit Autentikasi**: Mencatat event login berhasil, logout, dan percobaan login gagal beserta metadata alamat IP dan User Agent.
5. **Manajemen Pengaturan Dinamis**: Role `SUPER_ADMIN` dapat mengaktifkan/menonaktifkan pencatatan per model atau membatasi aksi tertentu (`created`, `updated`, `deleted`, `restored`) via antarmuka Filament.
6. **Kebijakan Retensi & Proteksi Permanen Log Finansial/Unit**:
   - **Log Aktivitas Umum**: Log aktivitas umum (autentikasi, CRUD master data biasa) memiliki batas retensi default 90 hari dan dapat dibersihkan secara berkala menggunakan command aman `activitylog:clean-safe`.
   - **Log Unit / Organization (Permanen)**: Seluruh riwayat mutasi unit/organisasi (`log_name = 'organization'` dan narasi komparatif perubahan baseline budget, jumlah siswa, serta anggaran per siswa) **DILINDUNGI SECARA PERMANEN (Exempted)** dan tidak akan pernah dihapus oleh rutinitas pembersihan otomatis untuk menjaga integritas jejak audit historis keuangan yayasan.

---

## 2. Diagram Alur (Architecture Flow)

```mermaid
flowchart TD
    subgraph Trigger
        A1[User Melakukan Aksi CRUD di Model] --> B1[Eloquent Events Wildcard]
        A2[User Login / Logout / Login Gagal] --> B2[Auth Event Listeners]
    end

    subgraph Filter & Settings
        B1 --> C1[GlobalActivityObserver]
        C1 --> C2{Blacklist System / Setting DB?}
        C2 -- Nonaktif / Skip --> END1[Abaikan Log]
        C2 -- Aktif --> D1[ActivityLogEngine]
    end

    subgraph Transformation & Formatting
        D1 --> E1{Ada Transformer Khusus?}
        E1 -- Ya --> E2[OrganizationTransformer dll]
        E1 -- Tidak --> E3[BaseActivityTransformer]
        
        E2 & E3 --> F1[Resolve FK: id_* & *_id]
        E2 & E3 --> F2[Resolve Currency: Format Rupiah]
        E2 & E3 --> F3[Resolve Enum & Tanggal]
        E2 & E3 --> F4[Generate Deskripsi Human-Readable]
    end

    subgraph Storage & Visualization
        B2 --> G1[LogAuthActivityListener]
        G1 & F1 & F2 & F3 & F4 --> H1[(Tabel activity_log)]
        H1 --> I1[Dashboard Aktivitas Pengguna & Log Viewer]
    end

    subgraph Maintenance & Retention
        H1 -.-> J1[Artisan: activitylog:clean-safe]
        J1 --> J2{Kategori == organization?}
        J2 -- Ya --> J3[Pertahankan Permanen / Abadi]
        J2 -- Tidak & Usia > 90 Hari --> J4[Hapus Log Kedaluwarsa]
    end
```

---

## 3. Komponen Utama

### A. Observer & Engine
- **`App\Observers\GlobalActivityObserver`**:
  - Mendaftarkan listener wildcard Eloquent (`eloquent.created: *`, `eloquent.updated: *`, `eloquent.deleted: *`, `eloquent.restored: *`, `eloquent.forceDeleted: *`).
  - Menyaring perubahan kosong (*empty dirty check*) dan field sensitif (`password`, `remember_token`, `token`, `secret`).
  - Melewati model internal sistem (*blacklisted*) seperti `Activity`, `ActivityLogSetting`, `Session`, `Export`, `JobBatch`, dsb.
- **`App\Services\ActivityLog\ActivityLogEngine`**:
  - Mengarahkan model ke transformer yang sesuai (transformer spesifik seperti `OrganizationTransformer` atau standar `BaseActivityTransformer`).

### B. Transformers
- **`App\Services\ActivityLog\Transformers\BaseActivityTransformer`**:
  - Menerjemahkan foreign key relasi `BelongsTo` secara dinamis dan tabel referensi standar.
  - Memformat nilai moneter menjadi format mata uang Rupiah (`Rp 150.000`).
  - Memformat waktu ke standar bahasa Indonesia (`d F Y` atau `d F Y H:i`).
  - Memformat enum casts menjadi label manusia.
- **`App\Services\ActivityLog\Transformers\OrganizationTransformer`**:
  - Menghasilkan narasi komparatif saat baseline budget, budget awal, jumlah siswa, atau anggaran per siswa berubah.
  - Record log diberi kategori `log_name = 'organization'`.

### C. Listener Autentikasi
- **`App\Listeners\LogAuthActivityListener`**:
  - Menangani event `Illuminate\Auth\Events\Login` (`event = 'login'`).
  - Menangani event `Illuminate\Auth\Events\Logout` (`event = 'logout'`).
  - Menangani event `Illuminate\Auth\Events\Failed` (`event = 'login_failed'`).

### D. Pengaturan & Manajemen
- **`App\Models\ActivityLogSetting`**:
  - Konfigurasi whitelist/blacklist per model.
  - Didukung in-memory caching via `CacheStd` untuk performa tinggi.
- **`App\Filament\Resources\ActivityLogSettings\ActivityLogSettingResource`**:
  - Antarmuka Filament di grup menu `Settings` khusus untuk role `SUPER_ADMIN`.

### E. Visualisasi & Modal Detail (Vanilla CSS)
- **`App\Filament\Widgets\AktivitasPengguna\AktivitasTerbaruTableWidget`**:
  - Menampilkan ringkasan aktivitas terkini dengan filter waktu, unit, dan role.
  - Dilengkapi tombol aksi **"Detail"** (modal width `4xl`).
- **`resources/views/filament/widgets/activity-log-detail-modal.blade.php`**:
  - Menampilkan informasi metadata aktivitas (Pengguna, Waktu, Aksi & Kategori, Subjek/Model).
  - Menampilkan tabel perbandingan nilai sebelum (*old*) dan sesudah (*new*) dengan aksen warna yang jelas.
  - Seluruh komponen tampilan di-*style* menggunakan **Vanilla CSS murni** dengan dukungan penuh untuk Light Mode dan Dark Mode.

### F. Pemeliharaan & Pembersihan Aman (*Safe Cleanup Command*)
- **`App\Console\Commands\CleanupActivityLogs` (`activitylog:clean-safe`)**:
  - Menjalankan pembersihan log yang lebih tua dari batas hari tertentu (opsi `--days=`, default 90 hari).
  - **Proteksi Permanen**: Secara mutlak mengecualikan `log_name = 'organization'` dan `subject_type = App\Models\Organization` dari kueri penghapusan sehingga jejak riwayat anggaran unit tetap tersimpan abadi.
  - Rencana penjadwalan (*planned cron*): Dapat dipasang pada scheduler harian `routes/console.php` saat rilis operasional (`Schedule::command('activitylog:clean-safe')->dailyAt('03:00');`).

---

## 4. Pengujian & Verifikasi

Pengujian modul ini dikelompokkan dalam:
- `tests/Unit/AktivitasPengguna/ActivityLogSettingTest.php` (Model & Caching settings)
- `tests/Feature/AktivitasPengguna/AuthActivityLoggingTest.php` (Login, Logout, Login Failed)
- `tests/Feature/AktivitasPengguna/GlobalActivityObserverTest.php` (Universal CRUD, FK translation, comparative narrative)
- `tests/Feature/AktivitasPengguna/DashboardAktivitasPenggunaTest.php` (Dashboard widgets, queries & detail modal)
- `tests/Feature/AktivitasPengguna/CleanupActivityLogsCommandTest.php` (Safe cleanup logic & permanent protection for organization logs)

Semua pengujian wajib lulus 100% (0 failure, 0 error).
