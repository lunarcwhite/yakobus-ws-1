# Antigravity Workspace Guidelines: Yakobus Web App

Dokumen ini berisi pedoman dan instruksi wajib untuk AI Agent (Antigravity) dan tim pengembang saat memodifikasi, merefaktor, atau menambahkan fitur pada repository ini.

---

## 1. Aturan Wajib Pengujian (Testing-First Policy)

Setiap kali melakukan pekerjaan yang melibatkan penambahan atau modifikasi kode di dalam `app/`, AI **WAJIB** mematuhi langkah-langkah berikut:

### A. Pre-Check (Pengecekan Awal Sebelum Mengubah Kode)
1. **Identifikasi Test Terkait**: Sebelum menyentuh file di `app/`, cari test yang relevan di folder `tests/Unit/` atau `tests/Feature/`.
   - Modul Siklus Fase: `tests/Unit/Phases/` dan `tests/Feature/Phases/`
   - Anggaran & Plafon: `tests/Unit/Budget/`
   - Konflik & Penjadwalan: `tests/Unit/ScheduleConflict/`
   - Event & Deadline: `tests/Unit/Event/`
   - Formatter: `tests/Unit/Formater/`
   - API & Middleware: `tests/Feature/Api/`
2. **Jalankan Baseline Test**: Jalankan test terkait terlebih dahulu untuk memastikan kondisi awal lulus:
   ```bash
   php artisan test <path-to-test-file>
   ```

### B. Modifikasi & Penambahan Fitur Baru
1. **Fitur Baru (New Feature)**:
   - Setiap kali menambahkan service, kalkulator, helper, policy, submit gate, atau endpoint baru, **WAJIB** membuatkan file test unit atau integrasi baru di folder `tests/` yang sesuai.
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

## 2. Struktur & Konvensi Test

- **Framework**: Menggunakan **Pest PHP** dan **PHPUnit**.
- **Database Testing**: Menggunakan koneksi default SQLite In-Memory (`:memory:`).
- **Schema & Events**:
  - Untuk Unit Test yang membutuhkan model query sederhana, gunakan `Schema::create` di `beforeEach()` atau gunakan mock (`Mockery`).
  - Gunakan `Model::withoutEvents(...)` jika model menggunakan audit log / `activity_log` yang tidak relevan dengan unit test yang sedang diuji.
- **Waktu & Carbon**:
  - Selalu gunakan `Carbon::setTestNow('YYYY-MM-DD HH:MM:SS')` saat menguji alur approval, SLA deadline, atau expiry gate, dan kembalikan dengan `Carbon::setTestNow()` di akhir test.

---

## 3. Perintah Cepat (Cheatsheet)

| Kebutuhan | Perintah |
|---|---|
| Jalankan satu file test | `php artisan test tests/Unit/Budget/UnitBudgetPlafonGuardTest.php` |
| Jalankan test spesifik berdasarkan nama | `php artisan test --filter=HonorApprovalFlowTest` |
| Jalankan hanya kelompok Unit test | `php artisan test --testsuite=Unit` |
| Jalankan hanya kelompok Feature test | `php artisan test --testsuite=Feature` |
| Mode auto re-run saat save | `php artisan test --watch` |
| Jalankan seluruh test | `php artisan test` |
