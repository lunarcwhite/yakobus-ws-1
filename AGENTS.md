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
   - **Scorecard Dashboard & Drill-down**: `tests/Unit/Scorecard/` (`ScorecardDetailHelperTest`) dan `tests/Feature/Scorecard/` (`ScorecardDashboardTest`)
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
3. **Pengujian Nyata pada Reactive Closures Filament**:
   - Jika membuat atau memodifikasi closure reaktif pada Form atau Tabel Filament (`options()`, `itemLabel()`, `disabled()`, `visible()`, `tooltip()`, `formatStateUsing()`):
   - **DILARANG** hanya menguji Model Eloquent atau Helper secara terisolasi.
   - **WAJIB** menyertakan test case yang mengeksekusi closure tersebut secara nyata (baik via invokasi closure langsung maupun `Livewire::test(...)`) guna memastikan tidak terjadi error SQL runtime tersembunyi (seperti kolom tidak ditemukan) saat closure dievaluasi Filament di antarmuka pengguna.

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

## 6. Standar Penampilan Jadwal & Format Tanggal Berdasarkan Status Frekuensi

Untuk menjaga konsistensi tampilan tanggal pelaksanaan event di seluruh panel Filament, tabel resource, modal drill-down scorecard/dashboard, widget, dan cetakan dokumen, aplikasi menerapkan aturan sentralisasi format jadwal via [`App\Enums\StatusFrekuensi`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Enums/StatusFrekuensi.php) dan [`App\Utils\Event\DisplayJadwalPelaksanaan`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Event/DisplayJadwalPelaksanaan.php):

1. **Klasifikasi Frekuensi Event (`StatusFrekuensi`)**:
   - **Multi-Tanggal (`isMultiTanggal()` / `isMultiTanggalValue()`)**:
     - Terdiri dari: `Bulanan (3)`, `Bulan2 (5)` (*2 bulan sekali*), `Kuartal (6)` (*3 bulan sekali*).
     - Setiap baris periode frekuensi memiliki record tersendiri di tabel `tanggal_frekuensi_pelaksanaan_projects`.
   - **Single-Tanggal (`isSingleTanggal()` / `isSingleTanggalValue()`)**:
     - Terdiri dari: `Sekali (0)`, `Harian (1)`, `Mingguan (2)`, `BiWeekly (4)` (*2 kali seminggu*), `DuaMingguan (7)` (*2 minggu sekali*).
     - Bersifat rentang berkelanjutan (*single continuous event*).

2. **Sentralisasi Format Jadwal (`DisplayJadwalPelaksanaan`)**:
   - **DILARANG** melakukan penggabungan string tanggal mentah secara manual (misal: `$mulai . ' - ' . $selesai`) di dalam Resource, Controller, Helper, ataupun Blade View. Selalu gunakan `DisplayJadwalPelaksanaan`.
   - **Level Parent Kegiatan (`DisplayJadwalPelaksanaan::fetch(Model $record)`)**:
     - *Multi-Tanggal*: Mengembalikan array daftar rentang per periode (contoh: `['01 Jan 2026 - 31 Jan 2026', '01 Feb 2026 - 28 Feb 2026']`).
     - *BiWeekly (4)*: Mengembalikan rentang total `min - max` disertai hari pelaksanaan dari relasi `biWeeklyDates` (contoh: `['01 Jan 2026 - 30 Jun 2026 (Senin, Kamis)']`).
     - *Single-Tanggal lainnya*: Mengembalikan rentang total dari awal hingga akhir pelaksanaan (contoh: `['01 Jan 2026 - 15 Jan 2026']`).
   - **Level Child / Periode Frekuensi (`DisplayJadwalPelaksanaan::getDetailState(Model $record)`)**:
     - Jika induknya Single-Tanggal: Menghitung rentang agregat saudara (*sibling dates*). Untuk `BiWeekly (4)`, menyertakan hari pelaksanaan `(Hari1, Hari2)`. Jika hanya 1 hari (`minDate == maxDate`), menampilkan 1 tanggal saja (contoh: `'15 Jan 2026'`).
     - Jika induknya Multi-Tanggal: Menampilkan tanggal periode tersebut. Jika `tanggal_mulai == tanggal_selesai`, menampilkan 1 tanggal saja.

3. **Pewarnaan Badge & Tooltip Status Waktu**:
   - Wajib menggunakan `getColor()` / `getDetailColor()` dan `getTooltip()` / `getDetailTooltip()`:
     - 🔴 **Danger (Merah)**: Jadwal adalah **Hari Ini** (`selisih == 0`).
     - 🟡 **Warning (Kuning/Oranye)**: Jadwal mendekati dalam $\le 7$ hari (`H-7` s/d `H-1`).
     - 🟢 **Success (Hijau)**: Jadwal masih $> 7$ hari ke depan.
     - ⚪ **Gray (Abu-abu)**: Jadwal telah terlewati ($< 0$) atau belum diatur.

4. **Standar Query & Grouping Frekuensi Event (Monitoring & Scorecard)**:
   - Saat melakukan query atau agregasi data pada `tanggal_frekuensi_pelaksanaan_projects`:
     - **Multi-Tanggal**: Ambil seluruh record periode frekuensi secara langsung.
     - **Single-Tanggal**: **WAJIB** dikelompokkan ke record pertama (`LIMIT 1` via `WHERE id = (SELECT t2.id FROM tanggal_frekuensi_pelaksanaan_projects t2 WHERE t2.id_tanggal_pelaksanaan_kegiatan = ... ORDER BY t2.tanggal_mulai ASC LIMIT 1)`) agar kegiatan berkelanjutan (seperti harian/mingguan) tidak menggandakan baris event di scorecard maupun widget monitoring.

---

## 7. Standar Scorecard Dashboard & Drill-down Modal

Aplikasi menerapkan sistem metrik eksekutif dan operasional terpadu pada halaman utama Dashboard:

1. **Sentralisasi Logika Kalkulasi & Detail**:
   - Nilai metrik kartu dihitung via [`ScorecardCalculator::getScorecardStats()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Scorecard/ScorecardCalculator.php) dengan caching TTL terkontrol via `CacheStd`.
   - Data rincian modal dihitung secara live via [`ScorecardDetailHelper::getDetailData($key)`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Scorecard/ScorecardDetailHelper.php).
2. **Aturan Serapan Budget (Pencairan vs Perencanaan)**:
   - Sesuai `docs/alur-phase/budget_phase.md`, fase **Pelaksanaan (Execution)** telah di-deprecate.
   - Metrik Serapan Budget mengukur persentase **Dana Dicairkan (Fase Persiapan / Disbursed)** terhadap **Total Alokasi (Fase Perencanaan / Planning)**:
     $$\text{Serapan Budget} = \frac{\text{Total Persiapan (Pencairan Disetujui + Honor Disetujui)}}{\text{Total Perencanaan}} \times 100\%$$
3. **Interaktivitas Modal Drill-Down**:
   - Seluruh kartu stat scorecard menggunakan `x-on:click="$wire.mountAction('viewScorecardDetail', { key: '...', heading: '...' })"` untuk membuka modal analitis tanpa benturan expression Livewire 3.
   - Setiap modal menyertakan KPI summary cards, breakdown tabel per kategori/item, badge status, jadwal pelaksanaan berbasis frekuensi, serta tombol CTA link ke Resource terkait.

---

## 8. Standar Role Switcher & Wewenang Berbasis Peran (RBAC Policy)

Aplikasi menerapkan sistem otorisasi multi-role yang fleksibel dengan tiga model kerja: **Model C** (Multi-Role Context Switcher untuk pengguna umum), **Model A** (Simulasi Peran & Unit untuk Super Admin), dan **Model B** (Quick Impersonation). Setiap penambahan role baru atau fungsi/tombol/menu berbasis peran **WAJIB** mematuhi pedoman berikut:

### A. Mekanisme Context-Aware `hasRole()` & `hasAnyRole()`
1. **Pemeriksaan Peran di UI & Controller**:
   - Selalu gunakan `$user->hasRole(...)` atau `$user->hasAnyRole(...)` (atau `$user->hasActiveRole(...)`).
   - Model `App\Models\User` secara otomatis mengevaluasi peran aktif saat ini:
     - Jika sedang memilih fokus peran (`session('active_role')`) atau Super Admin sedang simulasi (`session('simulated_role')`), `hasRole()` hanya mengembalikan `true` jika peran yang diperiksa sesuai dengan peran aktif tersebut.
     - Jika sesi kosong (mode **"Semua Peran (Gabungan)"** / `ALL`), `hasRole()` mengevaluasi seluruh peran database yang dimiliki pengguna secara simultan via `spatieHasRole()`.
2. **Pengecualian Internal (Bypass Switcher)**:
   - Jika suatu kode membutuhkan pengecekan hak istimewa pengguna asli di database tanpa terpengaruh peran aktif sesi (contoh: validasi hak Super Admin di dalam dropdown switcher itu sendiri agar tidak terkunci saat simulasi), gunakan `$user->spatieHasRole('SUPER_ADMIN')` atau `$user->getAvailableRoles()`.

### B. Aturan saat Menambahkan Role Baru
Setiap kali mendaftarkan peran baru ke dalam sistem (via seeder atau migrasi):
1. **Ikon & Visualisasi Topbar**:
   - Daftarkan ikon dan badge untuk peran tersebut di [`resources/views/livewire/topbar/role-switcher-dropdown.blade.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/resources/views/livewire/topbar/role-switcher-dropdown.blade.php).
   - Jika role tersebut relevan untuk diuji coba oleh Super Admin, tambahkan chip simulasi cepat pada tab Super Admin.
2. **Hak Switcher Tahun Pelajaran**:
   - Jika role baru bersifat manajerial (dapat mengelola lintas tahun pelajaran), daftarkan ke dalam daftar peran yang diizinkan di [`TahunPelajaranSwitcher::canUserAccessSwitcher()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Livewire/Topbar/TahunPelajaranSwitcher.php) dan [`TahunPelajaran::currentId()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/TahunPelajaran.php).
3. **Aturan Query Scoping di `QueryUtils`**:
   - Evaluasi bagaimana role baru berinteraksi dengan isolasi data di [`QueryUtils::applyAccessControl()`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Database/QueryUtils.php):
     - Apakah role memiliki hak lintas organisasi (seperti `SUPER_ADMIN`, `PLH`, `KEUANGAN`, `YAYASAN`)?
     - Apakah role memiliki batasan personal (seperti `PIC`)? Jika iya, pastikan saat mode **Semua Peran (Gabungan)**, keberadaan role manajerial (seperti `KEPALA_UNIT` atau `UNIT`) tidak tertindih oleh restriksi PIC.

### C. Aturan saat Membuat Menu Navigasi & Tombol Aksi Berbasis Role
1. **Registrasi Menu Navigasi (`shouldRegisterNavigation` & `canAccess`)**:
   - **WAJIB** mendefinisikan daftar role yang diizinkan secara eksplisit menggunakan `$user->hasRole([...])`.
   - **DILARANG KERAS** menggunakan fallback longgar seperti `return true;` di akhir method jika menu tersebut dirancang khusus untuk role tertentu (misal: hanya Kepala Unit).
2. **Visibilitas Tombol Aksi (`Action::visible`, Table Actions, Form Actions)**:
   - Gunakan `->visible(fn() => $user->hasRole('NAMA_ROLE'))`.
   - **DILARANG** melakukan query manual ke tabel `model_has_roles` atau memanggil `$user->roles()` langsung untuk mengecek visibilitas tombol di antarmuka pengguna, karena akan merusak pengalaman pengguna saat beralih peran.
3. **Keamanan Mode "Semua Peran (Gabungan)"**:
   - Pastikan setiap tombol dan menu yang dibuat tetap aman dan tidak saling bentrok saat pengguna berada dalam mode gabungan (ketika seluruh peran yang dimiliki aktif bersamaan).
   - Seluruh mutasi status wajib dikawal oleh state machine (contoh: [`ProgramKerjaStatusUpdater`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Services/ProgramKerjaStatusUpdater.php)) dan pengecekan organisasi (`id_organization`).

### D. Pencegahan Admin Lockout, Sesi Impersonasi & Audit Trail
1. **Anti-Lockout Impersonasi**:
   - Dilarang mengizinkan *nested impersonation* (`session()->has('impersonator_id')`).
   - Dilarang mengizinkan impersonasi ke sesama akun `SUPER_ADMIN`.
   - Pada `stopImpersonation()`, selalu validasi bahwa akun asal masih aktif dan tetap memiliki hak `SUPER_ADMIN`.
2. **Audit Logging Impersonator**:
   - Seluruh aksi database (CUD) yang dilakukan saat mode impersonasi aktif wajib menyertakan metadata `impersonated_by` dan `impersonator_name` ke dalam audit log melalui observer global.
3. **Sinkronisasi Sesi Password Hash (`AuthenticateSession`)**:
   - Saat beralih identitas via `Auth::login($target)` pada fitur impersonasi maupun saat kembali (`stopImpersonation`), **WAJIB** menyinkronkan nilai `password_hash_*` pada sesi ke hash password akun baru (`$target->getAuthPassword()`) serta membersihkan cookie remember lama.
   - Jika tidak disinkronkan, middleware `Illuminate\Session\Middleware\AuthenticateSession` bawaan Laravel pada panel Filament akan menganggap hash sesi *mismatch* dan otomatis mengeksekusi `flush()` yang me-logout pengguna ke `/admin/login`.

---

## 9. Struktur & Konvensi Test

- **Framework**: Menggunakan **Pest PHP** dan **PHPUnit**.
- **Database Testing**: Menggunakan koneksi default SQLite In-Memory (`:memory:`).
- **Schema & Unguard**:
  - Gunakan `Model::unguard();` pada `beforeEach()` saat setup test database.
  - Untuk Unit Test yang membutuhkan model query mandiri, inisialisasi schema yang dibutuhkan via `Schema::create` di `beforeEach()`.
  - Jika menguji model kegiatan/event dengan relasi jadwal, sertakan inisialisasi tabel `tanggal_frekuensi_pelaksanaan_projects` dan `bi_weekly_dates`.
- **Model Events & Activity Log**:
  - Gunakan `Model::withoutEvents(...)` jika model memicu observer audit log (`activity_log`) yang tidak relevan dengan unit test yang sedang diuji.
- **Waktu & Carbon**:
  - Selalu gunakan `Carbon::setTestNow('YYYY-MM-DD HH:MM:SS')` saat menguji alur approval, SLA deadline, atau expiry gate, dan kembalikan dengan `Carbon::setTestNow()` di akhir test.

---

## 10. Standar Integritas Query, Eloquent Accessor & Filament Reactive Closures

Untuk mencegah error SQL runtime (seperti *1054 Unknown column in field list*) saat melakukan optimasi performa query:

1. **Aturan Eloquent Accessor vs Kolom Database Fisik**:
   - **DILARANG KERAS** memanggil `pluck()`, `select()`, `where()`, atau `orderBy()` pada Query Builder (`Model::query()`) menggunakan nama atribut yang merupakan **virtual attribute / Eloquent Accessor** (seperti `Attribute::get()` atau `get...Attribute()`).
   - Query Builder mengeksekusi langsung perintah SQL ke database (`SELECT nama_kolom FROM ...`). Jika nama atribut tersebut bukan kolom fisik di tabel database, database (terutama MySQL) akan melempar fatal error *Unknown column in field list*.
   - Evaluasi nilai *Accessor* untuk `pluck()` **WAJIB** dilakukan pada level Collection di memori:
     ```php
     // SALAH (memicu error SQL jika 'outputKunci' adalah accessor):
     Model::where(...)->pluck('outputKunci', 'id')->toArray();

     // BENAR (evaluasi aman via Collection setelah data model dimuat):
     Model::where(...)->get()->pluck('outputKunci', 'id')->toArray();
     ```
   - Sebelum menyederhanakan suatu query dengan membuang `->get()`, AI **WAJIB** memeriksa file migration atau skema model Eloquent untuk memastikan apakah kolom tersebut benar-benar ada di tabel fisik.

2. **Standar Event Listener pada Relation Manager (`$listeners`)**:
   - Ketika Relation Manager perlu me-refresh tampilannya saat event dari luar di-*dispatch* (contoh: `'proposalCreated'`), gunakan aksi bawaan resmi Livewire:
     ```php
     protected $listeners = [
         'proposalCreated' => '$refresh',
     ];
     ```
   - **DILARANG** mengarahkan event listener ke getter method Filament (contoh keliru: `'proposalCreated' => 'isReadOnly'`). Method getter bertipe boolean bukanlah *action handler* Livewire dan menyalahi semantik arsitektur komponen.

3. **Verifikasi Kompatibilitas Engine Database (SQLite vs MySQL)**:
   - Tes database unit menggunakan SQLite In-Memory (`:memory:`), yang dalam beberapa kasus memiliki perilaku parsial yang berbeda dari MySQL produksi.
   - AI harus selalu memastikan bahwa konstruksi query SQL, fungsi string, dan nama kolom yang ditulis sepenuhnya valid dan kompatibel dengan dialek MySQL yang digunakan pada server produksi.

---

## 11. Perintah Cepat (Cheatsheet)

| Kebutuhan | Perintah |
|---|---|
| Jalankan satu file test | `php artisan test tests/Unit/Budget/LpjDefisitBudgetHelperTest.php` |
| Jalankan test logging aktivitas | `php artisan test tests/Unit/AktivitasPengguna tests/Feature/AktivitasPengguna` |
| Jalankan test scorecard dashboard | `php artisan test tests/Unit/Scorecard/ tests/Feature/Scorecard/` |
| Jalankan test role switcher & RBAC | `php artisan test tests/Unit/Sso/RoleSwitcherContextTest.php` |
| Jalankan test spesifik berdasarkan nama | `php artisan test --filter=HonorApprovalFlowTest` |
| Jalankan grup test Keamanan / Anti-IDOR | `php artisan test tests/Feature/Security/` |
| Jalankan hanya kelompok Unit test | `php artisan test --testsuite=Unit` |
| Jalankan hanya kelompok Feature test | `php artisan test --testsuite=Feature` |
| Mode auto re-run saat save | `php artisan test --watch` |
| Jalankan seluruh test suite (Regression Check) | `php artisan test` |
