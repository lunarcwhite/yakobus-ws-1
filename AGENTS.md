# Antigravity Workspace Guidelines: Yakobus Web App

Dokumen ini berisi pedoman, standar arsitektur, dan instruksi wajib untuk AI Agent (Antigravity) dan tim pengembang saat memodifikasi, merefaktor, atau menambahkan fitur pada repository ini.

---

## 1. Aturan Wajib Pengujian (Testing-First Policy)

Setiap kali melakukan pekerjaan yang melibatkan penambahan atau modifikasi kode di dalam `app/`, AI **WAJIB** mematuhi langkah-langkah berikut:

### A. Pre-Check (Pengecekan Awal Sebelum Mengubah Kode)
1. **Identifikasi Test Terkait**: Sebelum menyentuh file di `app/`, cari test yang relevan di folder `tests/Unit/` atau `tests/Feature/`:
   - **Siklus 5 Fase**: `tests/Unit/Phases/` dan `tests/Feature/Phases/` (Perencanaan, Persiapan, Pelaksanaan, Pelaporan/LPJ, End-to-End)
   - **Keamanan, ACL & Anti-IDOR**: `tests/Feature/Security/` (`UrlAntiIdorAccessTest`, `ResourceAccessControlTest`, `DefisitAccessControlTest`, `LogViewerAccessTest`)
   - **Anggaran, Plafon & Rekonsiliasi**: `tests/Unit/Budget/` (UnitBudget, CashIn, Defisit, PlafonGuard)
   - **Honor & Ekstrakurikuler**: `tests/Unit/Honor/` (`HonorBinaPrestasiSyncTest`, `HonorApprovalFlowTest`)
   - **Multi-Unit & Relasi Organisasi**: `tests/Feature/OrganizationRefactorTest.php` (`user_organization`, `employee_organization`)
   - **Konflik & Penjadwalan**: `tests/Unit/ScheduleConflict/` dan `tests/Unit/PenjadwalanEfektifHelperTest.php`
   - **Event, SLA & Deadline**: `tests/Unit/Event/` (`ApprovalDeadlineHelperTest`, `EventStatusTest`)
   - **Formatter & Terbilang**: `tests/Unit/Formater/` (`FormatRupiahTest`, `FormatTerbilangTest`)
   - **Logging & Aktivitas Pengguna**: `tests/Unit/AktivitasPengguna/` (`ActivityLogSettingTest`) dan `tests/Feature/AktivitasPengguna/` (`AuthActivityLoggingTest`, `GlobalActivityObserverTest`, `DashboardAktivitasPenggunaTest`)
   - **API & Middleware**: `tests/Feature/Api/`
2. **Jalankan Baseline Test**: Jalankan test terkait terlebih dahulu untuk memastikan kondisi awal lulus:
   ```bash
   php artisan test <path-to-test-file>
   ```

### B. Modifikasi & Penambahan Fitur Baru
1. **Fitur Baru (New Feature)**:
   - Setiap kali menambahkan model, service, kalkulator, helper, policy, Filament resource, submit gate, atau endpoint baru, **WAJIB** membuatkan file test unit atau feature test baru di folder `tests/` yang sesuai.
2. **Perubahan Logika (Bugfix / Feature Update)**:
   - Jika mengubah aturan bisnis yang sudah ada, sesuaikan assert pada test terkait atau tambahkan test case baru untuk skenario edge case yang baru.

### C. Post-Check (Verifikasi Pasca Modifikasi)
1. **Targeted Test Execution**: Jalankan test file yang terdampak langsung:
   ```bash
   php artisan test --filter=<NamaTestAtauClass>
   ```
2. **Full Suite Regression Check**: Jalankan keseluruhan test suite untuk memastikan tidak ada efek samping (regression) pada modul lainnya:
   ```bash
   php artisan test
   ```
3. **Standar Keberhasilan**: Pekerjaan dinyatakan selesai **HANYA JIKA** seluruh test berstatus **100% PASS (0 Failure, 0 Error)**.

---

## 2. Standar Logging Aktivitas Pengguna (Universal Activity Log Policy)

Aplikasi menggunakan arsitektur *Full Unification* untuk mencatat seluruh aktivitas data dan autentikasi pengguna:

1. **Global Activity Observer (No Trait on Models)**:
   - **DILARANG** menambahkan trait `LogsActivity` atau method `getActivitylogOptions()` / `tapActivity()` langsung ke dalam model Eloquent baru.
   - Seluruh model dipantau secara global dan otomatis melalui `GlobalActivityObserver` dan `ActivityLogEngine`.
2. **Universal Foreign Key Resolution (`id_*` & `*_id`)**:
   - Selalu perhatikan konvensi foreign key: aplikasi mendukung format awalan `id_nama_tabel` (contoh: `id_organization`, `id_employee`, `id_tahun_pelajaran`) maupun akhiran `nama_tabel_id` (contoh: `organization_id`, `user_id`).
   - `BaseActivityTransformer` secara otomatis menerjemahkan FK numerik menjadi nama record yang *readable* (misal: nama unit, nama pegawai, tahun pelajaran) melalui relasi `BelongsTo` dan map relasi standar.
3. **Dedicated Transformers untuk Model Tertentu**:
   - Jika suatu model memiliki kebutuhan narasi komparatif atau payload kustom (contoh: `Organization` yang mencatat perubahan baseline budget dan jumlah siswa), buat transformer khusus di `app/Services/ActivityLog/Transformers/{ModelName}Transformer.php` yang meng-extend `BaseActivityTransformer`.
4. **Format Standar Moneter & Tanggal**:
   - Kolom keuangan/nominal/anggaran/biaya/fee/transport otomatis diformat ke format Rupiah (`Rp ...`).
   - Kolom tanggal/waktu otomatis diformat ke standar bahasa Indonesia (`d F Y` atau `d F Y H:i`).
   - Kolom bertipe Enum otomatis diterjemahkan labelnya.
5. **Pelacakan Event Autentikasi**:
   - Event login (`Login`), logout (`Logout`), dan percobaan login gagal (`Failed`) dicatat secara otomatis via `LogAuthActivityListener` dengan `log_name = 'auth'` lengkap dengan metadata IP Address dan User Agent.
6. **Kontrol Dinamis & Blacklist Sistem**:
   - Pengaturan aktivasi/pembatasan aksi per model dikelola secara dinamis via tabel `activity_log_settings` dan UI Filament `ActivityLogSettingResource` (khusus `SUPER_ADMIN`).
   - Model internal sistem (`Activity`, `ActivityLogSetting`, `Session`, `Export`, Job/Token/Cache/Migration) otomatis di-blacklist untuk mencegah noise dan rekursi tak terbatas.

---

## 3. Aturan Keamanan & Akses Multi-Tenant (Anti-IDOR Policy)

Repository ini menerapkan isolasi data multi-organisasi/unit secara ketat:

1. **Filament Resource Access Control**:
   - Setiap Filament Resource yang terikat dengan unit organisasi **WAJIB** mengimplementasikan trait `HasRecordAccessControl` dengan mendefinisikan relasi path `$accessControlRelation` (contoh: `'programKerja'` atau `'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'`).
   - Query table pada Resource **WAJIB** memanfaatkan `QueryUtils::applyAccessControl($query, $user, 'id_organization')` agar role non-admin (misal: `KEPALA_UNIT`, `PIC`) hanya dapat melihat data unitnya sendiri.
2. **Proteksi Endpoint Cetak & Export**:
   - Seluruh route cetak PDF dan export data di `CetakDokumenController` atau endpoint web lainnya **WAJIB** berada di dalam middleware auth dan memvalidasi otorisasi kepemilikan unit organisasi pengguna via `$user->organizationIds()`.
   - Role dengan wewenang lintas organisasi (`SUPER_ADMIN`, `PLH`, `KEUANGAN`, `YAYASAN`) diperbolehkan bypass sesuai matriks otorisasi.
3. **Pencegahan Cross-Unit IDOR**:
   - Selalu buat feature test anti-IDOR di `tests/Feature/Security/` setiap kali menambahkan endpoint baru yang menerima parameter `$record` ID dari URL.

---

## 4. Aturan Pemeliharaan Dokumentasi Alur (`docs/alur-phase/`)

Dokumentasi di folder `docs/alur-phase/` adalah *single source of truth* untuk proses bisnis aplikasi:

1. **Wajib Sinkronisasi Dokumen**: Setiap penambahan modul baru (contoh: `alur_defisit.md`, `alur_cash_in.md`, `alur_logging_aktivitas_pengguna.md`) atau perubahan state machine approval LPJ/Proposal, **WAJIB** memperbarui dokumen terkait di `docs/alur-phase/`.
2. **Struktur Standar Dokumen**:
   - **Konteks & Prinsip Bisnis**: Latar belakang, perbedaan peran arus kas (kas masuk/keluar), dan tabel perbandingan.
   - **Diagram Alur (Mermaid)**: Visualisasi tahapan state machine atau flow data.
   - **Formula & Helper**: Detail teknis kalkulasi dan trigger method.
   - **Model, Lifecycle Hook & UI**: Rincian tabel, hook auto-generator, resource tabs, dan format cetakan PDF.

---

## 5. Standar Styling Tampilan & File Blade (Vanilla CSS Policy)

Setiap pembuatan atau modifikasi antarmuka visual kustom di dalam `resources/views/` (termasuk widget kustom, modal pop-up, template cetak PDF, atau komponen Blade Filament):

1. **Wajib Menggunakan Vanilla CSS Murni**:
   - **WAJIB** menggunakan Vanilla CSS terstruktur (melalui tag `<style>` ter-scope atau inline CSS) untuk seluruh styling komponen tampilan kustom.
   - **DILARANG** bergantung semata-mata pada class utilitas framework CSS eksternal (seperti Tailwind CSS utility classes) untuk layout modal dan custom widget agar tidak terjadi benturan styling saat upgrade panel Filament.
2. **Arsitektur CSS Variables & Kompatibilitas Tema (Light & Dark Mode)**:
   - Gunakan CSS Custom Properties (`--nama-variabel`) untuk mengelola warna background, teks, border, dan badge.
   - Selalu sediakan selector `.dark` agar tampilan secara otomatis dan konsisten mendukung Dark Mode bawaan Filament.
3. **Standar Desain & Estetika Visual**:
   - Tata letak responsif menggunakan CSS Grid (`display: grid`) atau Flexbox (`display: flex`).
   - Gunakan border halus, soft shadow, padding yang proporsional, font monospace untuk kode/JSON, serta badge status dengan kontras warna yang mudah dibaca (*accessible*).

---

## 6. Struktur & Konvensi Test

- **Framework**: Menggunakan **Pest PHP** dan **PHPUnit**.
- **Database Testing**: Menggunakan koneksi default SQLite In-Memory (`:memory:`).
- **Schema & Unguard**:
  - Gunakan `Model::unguard();` pada `beforeEach()` saat setup test database.
  - Untuk Unit Test yang membutuhkan model query mandiri, inisialisasi schema yang dibutuhkan via `Schema::create` di `beforeEach()`.
- **Model Events & Activity Log**:
  - Gunakan `Model::withoutEvents(...)` jika model memicu observer audit log (`activity_log`) yang tidak relevan dengan unit test yang sedang diuji.
- **Waktu & Carbon**:
  - Selalu gunakan `Carbon::setTestNow('YYYY-MM-DD HH:MM:SS')` saat menguji alur approval, SLA deadline, atau expiry gate, dan kembalikan dengan `Carbon::setTestNow()` di akhir test.

---

## 7. Perintah Cepat (Cheatsheet)

| Kebutuhan | Perintah |
|---|---|
| Jalankan satu file test | `php artisan test tests/Unit/Budget/LpjDefisitBudgetHelperTest.php` |
| Jalankan test logging aktivitas | `php artisan test tests/Unit/AktivitasPengguna tests/Feature/AktivitasPengguna` |
| Jalankan test spesifik berdasarkan nama | `php artisan test --filter=HonorApprovalFlowTest` |
| Jalankan grup test Keamanan / Anti-IDOR | `php artisan test tests/Feature/Security/` |
| Jalankan hanya kelompok Unit test | `php artisan test --testsuite=Unit` |
| Jalankan hanya kelompok Feature test | `php artisan test --testsuite=Feature` |
| Mode auto re-run saat save | `php artisan test --watch` |
| Jalankan seluruh test suite (Regression Check) | `php artisan test` |
