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

## 2. Aturan Keamanan & Akses Multi-Tenant (Anti-IDOR Policy)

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

## 3. Aturan Pemeliharaan Dokumentasi Alur (`docs/alur-phase/`)

Dokumentasi di folder `docs/alur-phase/` adalah *single source of truth* untuk proses bisnis aplikasi:

1. **Wajib Sinkronisasi Dokumen**: Setiap penambahan modul baru (contoh: `alur_defisit.md`, `alur_cash_in.md`) atau perubahan state machine approval LPJ/Proposal, **WAJIB** memperbarui dokumen terkait di `docs/alur-phase/`.
2. **Struktur Standar Dokumen**:
   - **Konteks & Prinsip Bisnis**: Latar belakang, perbedaan peran arus kas (kas masuk/keluar), dan tabel perbandingan.
   - **Diagram Alur (Mermaid)**: Visualisasi tahapan state machine atau flow data.
   - **Formula & Helper**: Detail teknis kalkulasi dan trigger method.
   - **Model, Lifecycle Hook & UI**: Rincian tabel, hook auto-generator, resource tabs, dan format cetakan PDF.

---

## 4. Struktur & Konvensi Test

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

## 5. Perintah Cepat (Cheatsheet)

| Kebutuhan | Perintah |
|---|---|
| Jalankan satu file test | `php artisan test tests/Unit/Budget/LpjDefisitBudgetHelperTest.php` |
| Jalankan test spesifik berdasarkan nama | `php artisan test --filter=HonorApprovalFlowTest` |
| Jalankan grup test Keamanan / Anti-IDOR | `php artisan test tests/Feature/Security/` |
| Jalankan hanya kelompok Unit test | `php artisan test --testsuite=Unit` |
| Jalankan hanya kelompok Feature test | `php artisan test --testsuite=Feature` |
| Mode auto re-run saat save | `php artisan test --watch` |
| Jalankan seluruh test suite (Regression Check) | `php artisan test` |
