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
4. **Verifikasi Wajib Foreign Key & Kolom Fisik Database**:
   - Setiap kali menulis atau mengubah query (`where`, `whereHas`, `orWhere`, `join`, dll.), **WAJIB** memverifikasi nama kolom dan foreign key langsung dari file migration atau `$fillable` model terkait.
   - **DILARANG KERAS** menebak atau mengasumsikan nama foreign key tanpa pengecekan fisik.
5. **Verifikasi Null Safety pada Rantai Relasi & Autentikasi**:
   - Selalu asumsikan relasi berpotensi bernilai `null` (data belum diisi, nullable foreign key, atau soft-deleted).
   - Seluruh pemanggilan `auth()->user()`, `employee`, dan nested Eloquent relation (`$record->relation?->nested`) **WAJIB** dikawal oleh operator nullsafe (`?->`) dan null coalescing (`??`) untuk mencegah fatal error *Attempt to read property on null*.

### C. Post-Check & Auto-Commit Policy (Verifikasi Pasca Modifikasi)
1. **Targeted Test Execution**: Jalankan test file yang terdampak langsung:
   ```bash
   php artisan test --filter=<NamaTestAtauClass>
   ```
2. **Full Suite Regression Check**: Jalankan keseluruhan test suite untuk memastikan tidak ada efek samping (regression) pada modul lainnya:
   ```bash
   php artisan test
   ```
3. **Standar Keberhasilan**: Pekerjaan dinyatakan selesai **HANYA JIKA** seluruh test berstatus **100% PASS (0 Failure, 0 Error)**.
4. **Kewajiban Langsung Commit (Auto-Commit Policy)**:
   - Setiap kali AI Agent selesai mengerjakan suatu task, fitur baru, perbaikan bug, atau refactoring, dan seluruh pengujian telah berstatus **100% PASS**:
   - AI **WAJIB LANGSUNG MELAKUKAN COMMIT** ke Git repository tanpa perlu menunggu instruksi tambahan dari user (seperti *"commitkan"*).
   - Periksa `git status` dan `git diff` terlebih dahulu untuk memastikan hanya file kerja yang relevan yang di-stage (`git add <file-terkait>`).
   - Gunakan format conventional commit yang deskriptif (contoh: `feat(...)`, `fix(...)`, `refactor(...)`, `test(...)`).
   - Laporkan commit hash, branch, dan ringkasan perubahan secara transparan kepada pengguna pada respon penutup.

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

Untuk menjaga konsistensi tampilan tanggal pelaksanaan event di seluruh panel Filament, tabel resource, modal drill-down scorecard/dashboard, widget, formulir pemilihan event (Cash In/Defisit), dan cetakan dokumen, aplikasi menerapkan aturan sentralisasi format jadwal via [`App\Enums\StatusFrekuensi`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Enums/StatusFrekuensi.php) dan [`App\Utils\Event\DisplayJadwalPelaksanaan`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Event/DisplayJadwalPelaksanaan.php).

---

### A. Konsep Fundamental: Single-Tanggal vs Multi-Tanggal

Aplikasi membagi seluruh frekuensi kegiatan ke dalam dua paradigma arsitektur utama:

| Aspek | Single-Tanggal (`isSingleTanggal()`) | Multi-Tanggal (`isMultiTanggal()`) |
|---|---|---|
| **Daftar Kasus Frekuensi** | `Sekali (0)`, `Harian (1)`, `Mingguan (2)`, `BiWeekly (4)` (*2x seminggu*), `DuaMingguan (7)` (*2 minggu 1x*) | `Bulanan (3)`, `Bulan2 (5)` (*2 bulan 1x*), `Kuartal (6)` (*3 bulan 1x*) |
| **Konsep Bisnis** | **Satu Kesatuan Event Berkelanjutan** (*Single Continuous Event*) | **Periode-Periode Siklus Mandiri** (*Independent Periodic Cycles*) |
| **Contoh Riil Kegiatan** | Ekstrakurikuler Basket mingguan, Senam Pagi harian, Retret 3 hari | Rapat Koordinasi Bulanan, Pelatihan Guru Kuartalan |
| **Record di Database (`tanggal_frekuensi_...`)** | Memiliki banyak baris sesi jadwal (misal: 40 pertemuan mingguan) sebagai rincian agenda, namun merupakan **satu program utuh**. | Setiap baris record mewakili satu **periode pelaporan tersendiri** (misal: "Periode Agustus", "Periode September"). |
| **Siklus LPJ & Pertanggungjawaban** | **Satu LPJ untuk keseluruhan kegiatan** (dipertanggungjawabkan sekaligus untuk seluruh rangkaian sesi). | **Satu LPJ per masing-masing periode** (setiap bulan/kuartal memiliki approval LPJ mandiri). |
| **Pencairan & Budgeting Filter** | Filter anggaran terikat pada level induk kegiatan: `id_tanggal_pelaksanaan_kegiatan = $parent->id`. | Filter anggaran terikat pada level baris periode spesifik: `id_tgl_frekuensi = $owner->id`. |
| **Tampilan Dropdown & Monitoring** | **Wajib Dikelompokkan (LIMIT 1 / Distinct Parent)**: Hanya record pertama yang dimunculkan agar tidak terjadi duplikasi puluhan baris kembar. | **Wajib Ditampilkan Seluruhnya**: Seluruh baris periode dimunculkan agar pengguna dapat memilih periode target yang tepat. |
| **Format Jadwal di Tampilan** | Menghitung rentang agregat seluruh saudara (*sibling dates*): `min(tanggal_mulai)` s/d `max(tanggal_selesai)` (disertai nama hari untuk `BiWeekly`). | Menampilkan rentang tanggal periode tersebut: `tanggal_mulai` s/d `tanggal_selesai` baris yang bersangkutan. |

---

### B. Karakteristik & Aturan Implementasi Detail

#### 1. Single-Tanggal (`isSingleTanggal()` / `isSingleTanggalValue()`)
- **Mengapa Disebut "Single-Tanggal" padahal Punya Banyak Jadwal Pertemuan?**
  Disebut *Single-Tanggal* karena dari sudut pandang siklus hidup program dan akuntansi yayasan, kegiatan tersebut diperlakukan sebagai **satu entitas tunggal**. Pertemuan rutin (harian/mingguan/bi-weekly) hanyalah jadwal logistik pelaksanaan, bukan pemisahan entitas anggaran.
- **Aturan Dropdown Picker & Monitoring Table (Pencegahan Baris Duplikat)**:
  - **DILARANG** melakukan query `TanggalFrekuensiPelaksanaanProject::all()` tanpa filter grouping untuk kegiatan Single-Tanggal. Hal ini akan menyebabkan puluhan baris jadwal (misal 50 sesi pertemuan) muncul dengan nama event dan tanggal agregat yang 100% identik di dropdown atau tabel scorecard.
  - **WAJIB** mengelompokkan ke record pertama (`LIMIT 1 via subquery ORDER BY tanggal_mulai ASC, id ASC`) sebagaimana diatur dalam Rule 6.D.
- **Aturan Budgeting & LPJ (`LpjBudgetHelper::getBudgetFilter`)**:
  ```php
  // Untuk Single-Tanggal, dana pencairan dan realisasi dicari berdasarkan parent kegiatan:
  if ($frekuensi?->isSingleTanggal()) {
      return ['id_tanggal_pelaksanaan_kegiatan', $parent->id];
  }
  ```

#### 2. Multi-Tanggal (`isMultiTanggal()` / `isMultiTanggalValue()`)
- **Mengapa Disebut "Multi-Tanggal"?**
  Disebut *Multi-Tanggal* karena setiap baris jadwal adalah **periode akuntansi dan pelaporan yang berbeda**. Misalnya, "Rapat Bulanan Unit" yang berlangsung di bulan Agustus memiliki anggaran, pencairan, dan kewajiban LPJ tersendiri yang terpisah dari bulan September.
- **Aturan Dropdown Picker & Monitoring Table**:
  - Seluruh record periode frekuensi **wajib diambil secara lengkap**, karena user/keuangan harus dapat memilih periode spesifik mana yang ingin dicairkan, dilaporkan, atau dicatat defisit/cash in-nya.
- **Aturan Budgeting & LPJ (`LpjBudgetHelper::getBudgetFilter`)**:
  ```php
  // Untuk Multi-Tanggal, dana pencairan dan realisasi dicari berdasarkan baris frekuensi spesifik:
  return ['id_tgl_frekuensi', $owner->id];
  ```

---

### C. Sentralisasi Format Jadwal (`DisplayJadwalPelaksanaan`)

- **DILARANG** melakukan perangkaian string tanggal mentah secara manual (misal: `$mulai . ' - ' . $selesai`) di dalam Resource, Controller, Helper, ataupun Blade View. Selalu gunakan `DisplayJadwalPelaksanaan`.
- **Level Parent Kegiatan (`DisplayJadwalPelaksanaan::fetch(Model $record)`)**:
  - *Multi-Tanggal*: Mengembalikan array daftar rentang per periode (contoh: `['01 Jan 2026 - 31 Jan 2026', '01 Feb 2026 - 28 Feb 2026']`).
  - *BiWeekly (4)*: Mengembalikan rentang total `min - max` disertai hari pelaksanaan dari relasi `biWeeklyDates` (contoh: `['01 Jan 2026 - 30 Jun 2026 (Senin, Kamis)']`).
  - *Single-Tanggal lainnya*: Mengembalikan rentang total dari awal hingga akhir pelaksanaan (contoh: `['01 Jan 2026 - 15 Jan 2026']`).
- **Level Child / Periode Frekuensi (`DisplayJadwalPelaksanaan::getDetailState(Model $record)`)**:
  - Jika induknya Single-Tanggal: Menghitung rentang agregat saudara (*sibling dates*). Untuk `BiWeekly (4)`, menyertakan hari pelaksanaan `(Hari1, Hari2)`. Jika hanya 1 hari (`minDate == maxDate`), menampilkan 1 tanggal saja (contoh: `'15 Jan 2026'`).
  - Jika induknya Multi-Tanggal: Menampilkan tanggal periode tersebut. Jika `tanggal_mulai == tanggal_selesai`, menampilkan 1 tanggal saja.

---

### D. Pewarnaan Badge & Tooltip Status Waktu

Wajib menggunakan `getColor()` / `getDetailColor()` dan `getTooltip()` / `getDetailTooltip()`:
- 🔴 **Danger (Merah)**: Jadwal adalah **Hari Ini** (`selisih == 0`).
- 🟡 **Warning (Kuning/Oranye)**: Jadwal mendekati dalam $\le 7$ hari (`H-7` s/d `H-1`).
- 🟢 **Success (Hijau)**: Jadwal sedang berlangsung atau masih $> 7$ hari ke depan.
- ⚪ **Gray (Abu-abu)**: Jadwal telah terlewati ($< 0$) atau belum diatur.

---

### E. Standar Query & Grouping Frekuensi Event (Dropdown & Monitoring)

Saat membangun query dropdown pemilihan event (seperti pada [`EventTargetPickerHelper::modifyEventQuery`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Utils/Budget/EventTargetPickerHelper.php)) atau tabel monitoring scorecard:
```php
$multiTanggalCases = StatusFrekuensi::multiTanggalCases();

$query->where(function (Builder $q) use ($multiTanggalCases) {
    // 1. Multi-Tanggal: Tampilkan seluruh periode secara mandiri
    $q->whereHas('tanggalPelaksanaanKegiatan', function (Builder $sq) use ($multiTanggalCases) {
        $sq->whereIn('frekuensi', $multiTanggalCases);
    })
    // 2. Single-Tanggal: Kelompokkan hanya ke record pertama (LIMIT 1)
    ->orWhere(function (Builder $sq) use ($multiTanggalCases) {
        $sq->where(function (Builder $ssq) use ($multiTanggalCases) {
            $ssq->whereHas('tanggalPelaksanaanKegiatan', function (Builder $sssq) use ($multiTanggalCases) {
                $sssq->whereNotIn('frekuensi', $multiTanggalCases)
                    ->orWhereNull('frekuensi');
            });
        })
        ->whereRaw('tanggal_frekuensi_pelaksanaan_projects.id = (
            SELECT t2.id 
            FROM tanggal_frekuensi_pelaksanaan_projects t2 
            WHERE t2.id_tanggal_pelaksanaan_kegiatan = tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan
            ORDER BY t2.tanggal_mulai ASC, t2.id ASC
            LIMIT 1
        )');
    });
});
```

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
  - **Integritas Skema Test vs Skema Fisik Produksi (Anti-Kolom Fiktif)**:
    - **DILARANG KERAS** menambahkan kolom fiktif atau menebak atribut tambahan pada `Schema::create` di file test yang sebenarnya tidak ada di file migration MySQL produksi (contoh keliru: mendefinisikan `id_tanggal_frekuensi_pelaksanaan_project` pada mock `realisasi_anggarans`).
    - Penambahan kolom buatan pada SQLite in-memory akan menyebabkan test lolos secara semu (*false positive*) dan menyamarkan bug fatal *SQL 1054 Unknown column* saat dijalankan di server produksi.
    - Seluruh definisi kolom skema test **WAJIB 100% identik** dengan skema tabel database produksi.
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

4. **Standar Validasi Nama Foreign Key & Kolom Database (Cross-Check Wajib Migrasi)**:
   - **DILARANG MENGASUMSIKAN NAMA KOLOM / FOREIGN KEY**:
     Di dalam codebase ini terdapat perbedaan penamaan foreign key antar tabel meskipun merujuk ke entitas yang sama. Contoh krusial yang **WAJIB DIPERHATIKAN**:
     - Relasi ke `tanggal_frekuensi_pelaksanaan_projects`:
       - Pada tabel `realisasi_anggarans`: kolom fisiknya adalah **`id_tgl_frekuensi`** (BUKAN `id_tanggal_frekuensi_pelaksanaan_project`).
       - Pada tabel `pengajuan_pencairan_anggarans`: kolom fisiknya adalah **`id_tgl_frekuensi`**.
       - Pada tabel `nota_realisasi_anggarans`, `penggunaan_anggarans`, `cash_ins`, `defisits`: kolom fisiknya adalah **`id_tanggal_frekuensi_pelaksanaan_project`**.
     - Kesalahan penulisan nama FK di query (`whereHas('realisasiAnggaran', fn($q) => $q->where('id_tanggal_frekuensi_pelaksanaan_project', ...))`) akan langsung melempar fatal exception `1054 Unknown column in 'where clause'`.
   - **Prosedur Tetap (SOP) Sebelum Menulis Query Baru atau Memodifikasi Kode**:
     1. **Cek `$fillable` dan Relasi Model**: Buka model target (misal: [`RealisasiAnggaran.php`](file:///d:/Gawe/Yakobus%20web%20apps/yakobus-workspace-one/app/Models/RealisasiAnggaran.php)) untuk melihat nama kolom foreign key yang didefinisikan pada relasi `belongsTo()` atau array `$fillable`.
     2. **Cek File Migration Fisik Database**: Selalu cari migrasi tabel terkait di `database/migrations/` guna memvalidasi nama kolom riil yang dieksekusi di database MySQL.
     3. **Review Query pada Closure Reaktif**: Seluruh query di dalam badge tab, dropdown options, conditional visibility, dan action form/table wajib menggunakan nama kolom fisik yang telah terverifikasi.

5. **Standar Typehint Closure Filament Table Summarizer (`Summarizer::using`)**:
   - Pada closure `Summarizer::make()->using(...)` di tabel Filament, parameter `$query` yang di-*inject* oleh engine Filament adalah instans dari **`\Illuminate\Database\Query\Builder`** (base query builder), **BUKAN** `\Illuminate\Database\Eloquent\Builder`.
   - Jika closure ditulis dengan `using(function (Builder $query) { ... })` sementara file tersebut meng-import `use Illuminate\Database\Eloquent\Builder;`, PHP runtime akan melempar fatal error saat view render baris ringkasan tabel (`summary/row.blade.php`):
     ```
     TypeError: Argument #1 ($query) must be of type Illuminate\Database\Eloquent\Builder, Illuminate\Database\Query\Builder given
     ```
   - **ATURAN**: Selalu gunakan typehint eksplisit **`\Illuminate\Database\Query\Builder $query`** pada method `using()` milik `Summarizer`.

6. **Standar Properti Memoization/Cache pada Model Eloquent vs Kolom Fisik (Anti-Pollution Attributes)**:
   - **Bahaya Penugasan Properti Dinamis Tanpa Deklarasi**:
     - Jika sebuah properti PHP tidak dideklarasikan secara eksplisit di dalam class Model Eloquent, penugasan nilai dinamis (misal: `$record->cachedQuartal = $val` atau `$record->_workingDaysCount = 4`) akan ditangkap oleh magic method Eloquent `__set()`.
     - Method `__set()` secara otomatis memasukkan properti tersebut ke dalam array internal model `$this->attributes['properti'] = $val`.
     - Akibatnya, Eloquent menganggap properti ini sebagai kolom database riil yang telah dimodifikasi (*dirty attribute* via `$record->isDirty(...) === true`).
     - Ketika model disimpan (melalui `$record->save()`, `$record->update()`, lifecycle hook Filament `beforeSave()`, atau callback `action()` pada tombol submit Filament), Eloquent menyertakan atribut tersebut ke dalam query SQL:
       ```sql
       -- Contoh kasus 1: cachedQuartal pada edit TanggalPelaksanaanKegiatan
       UPDATE `tanggal_pelaksanaan_kegiatan` SET ..., `cachedQuartal` = ..., ... WHERE `id` = 664
       
       -- Contoh kasus 2: _workingDaysCount pada submit PengajuanPencairanAnggaran
       UPDATE `pengajuan_pencairan_anggarans` SET `status_approval` = 1, `submitted_at` = ..., `_workingDaysCount` = 4 WHERE `id` = 212
       ```
     - Database MySQL akan melempar fatal error:
       ```
       SQLSTATE[42S22]: Column not found: 1054 Unknown column 'cachedQuartal' in 'field list'
       SQLSTATE[42S22]: Column not found: 1054 Unknown column '_workingDaysCount' in 'field list'
       ```
     - Selain itu, pemanggilan `$record->toArray()` (misal pada `->fillForm(fn($record) => $record->toArray())` atau duplikasi data seperti `TanggalPelaksanaanKegiatanDesain::create($attributes)`) akan ikut membawa atribut non-kolom tersebut dan berpotensi merusak insert/update tabel lain.
   - **Aturan Wajib (SOP) untuk Properti Memoization / In-Memory Cache**:
     1. **Wajib Deklarasi Properti Eksplisit pada Model Class**:
        Setiap kali menambahkan properti in-memory cache / memoization pada model Eloquent, **WAJIB** mendeklarasikannya sebagai properti publik eksplisit di dalam class Model target:
        ```php
        // Pada TanggalPelaksanaanKegiatan.php
        class TanggalPelaksanaanKegiatan extends Model
        {
            public ?\Illuminate\Support\Collection $unfinishedPlanningActivitiesCache = null;
            public mixed $cachedQuartal = null;
            public ?bool $isPlanningSelesaiCache = null;
            public mixed $_memoizedTanggalTerdekat = null;
        }

        // Pada PengajuanPencairanAnggaran.php
        class PengajuanPencairanAnggaran extends Model
        {
            public ?int $_workingDaysCount = null;
        }

        // Pada LinimasaProgramKerja.php & LinimasaEventFrekuensi.php
        class LinimasaProgramKerja extends Model
        {
            public ?int $_daysLeft = null;
        }
        ```
        Dengan deklarasi properti publik ini, PHP langsung mengakses properti kelas tanpa memicu `__set()` Eloquent, sehingga properti **tidak akan pernah masuk ke `$attributes`**, tidak pernah berstatus *dirty*, tidak masuk ke `toArray()`, dan tidak akan pernah mencemari query `UPDATE`/`INSERT`.
     2. **Penerapan Sanitasi / Defense-in-Depth pada Helper & Table Methods**:
        Pada method atau helper yang melakukan memoization (contoh: `getQuartalForRecord()`, `getWorkingDaysCountForRecord()`, `isPlanningSelesai()`, `getTanggalTerdekat()`), selalu lakukan pembersihan defensif jika atribut tersebut sempat masuk ke `$attributes`:
        ```php
        if ($record->offsetExists('_workingDaysCount')) {
            $record->offsetUnset('_workingDaysCount');
        }
        ```
        Serta batasi penugasan nilai hanya jika properti tersebut telah dideklarasikan di class target:
        ```php
        if ($record instanceof PengajuanPencairanAnggaran || property_exists($record, '_workingDaysCount')) {
            $record->_workingDaysCount = $count;
        }
        ```
     3. **Pembersihan pada Filament Form Save Hook (`beforeSave()`) & Action Callbacks**:
        - Jika sebuah hook Filament (seperti `beforeSave()`) memanggil helper sebelum penyimpanan record, pastikan atribut virtual dibersihkan sebelum `$record->save()` dieksekusi:
          ```php
          $record->offsetUnset('cachedQuartal');
          $record->offsetUnset('isPlanningSelesaiCache');
          $record->offsetUnset('_memoizedTanggalTerdekat');
          ```
        - Jika tombol aksi tabel (seperti `Action::make('submit')`) mengevaluasi memoization pada closure `disabled()` atau `tooltip()` sebelum user menekan submit, bersihkan atribut virtual sebelum memanggil `$record->update([...])`:
          ```php
          Action::make('submit')
              ->disabled(fn($record) => $this->getWorkingDaysCountForRecord($record) < $batasHari)
              ->action(function ($record, $livewire) {
                  $record->offsetUnset('_workingDaysCount');
                  $record->update([
                      'submitted_at' => now(),
                      'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
                  ]);
                  ...
              })
          ```

   - **Checklist Kewaspadaan: Cara Mengenali & Mencegah Kasus Serupa (Early Warning System)**:
     Setiap pengembang dan AI Agent **WAJIB** mewaspadai tanda-tanda berikut saat memodifikasi model, tabel, atau helper:

     > [!CAUTION]
     > **Tanda Bahaya Utama (The Trigger Pattern)**:
     > Kapan pun Anda menulis kode yang menugaskan nilai sementara ke objek model Eloquent dengan format:
     > ```php
     > $record->cachedXxx = $val;
     > $record->_workingDaysCount = $val;
     > $record->isXxxDone = $val;
     > ```
     > **ALARM BAHAYA HARUS LANGSUNG MENYALA!** Model Eloquent Laravel **TIDAK SAMA** dengan objek PHP biasa (`stdClass`). Menugaskan properti tanpa deklarasi class akan langsung memicu magic method `__set()` yang menjadikannya *dirty column* di `$record->attributes`.

     1. **Karakteristik & Gejala Error yang Wajib Diwaspadai**:
        - Terjadi error `SQLSTATE[42S22]: Column not found: 1054 Unknown column '...' in 'field list'`.
        - Error muncul **BUKAN saat SELECT**, melainkan saat:
          - Menekan tombol **Simpan** pada form edit (`EditRecord::save()`).
          - Menekan tombol aksi tabel Filament yang memanggil `$record->update([...])` (misal: Submit, Approve, Reject).
          - Eksekusi duplikasi record via `$record->toArray()` (misal: `DesainModel::create($record->toArray())`).
        - Nama kolom yang error di SQL persis sama dengan nama variabel/properti sementara yang dibuat di helper atau closure tabel (contoh: `cachedQuartal`, `_workingDaysCount`, `_daysLeft`, `isPlanningSelesaiCache`).

     2. **Penyebab Sering Lolos di Unit Test Lokal (False Positive Trap)**:
        - Di unit test lokal, developer sering kali hanya menguji output kalkulasi helper secara terisolasi (`expect(Helper::get($record))->toBe(...)`) **tanpa menguji pemanggilan `->update()` atau `->save()` setelahnya**.
        - Akibatnya, query SQL `UPDATE` tidak pernah dieksekusi saat test berjalan di SQLite, sehingga bug fatal ini lolos ke produksi dan baru meledak ketika pengguna nyata menekan tombol simpan/submit di MySQL.

     3. **SOP 3 Langkah Cepat Pencegahan (Quick Action Checklist)**:
        Sebelum melakukan commit pada kode yang melibatkan memoization / properti sementara di `$record`:
        - [ ] **Langkah 1 (Model Class)**: Buka model Eloquent target, deklarasikan properti publik nyata di class model (contoh: `public mixed $cachedQuartal = null;`, `public ?int $_workingDaysCount = null;`).
        - [ ] **Langkah 2 (Helper / Sanitasi)**: Di method helper, tambahkan sanitasi `$record->offsetUnset('namaProperti')` jika sempat masuk ke attributes.
        - [ ] **Langkah 3 (Action Callback)**: Di callback action Filament, tambahkan `$record->offsetUnset('namaProperti')` sebelum memanggil `$record->update([...])`.
        - [ ] **Langkah 4 (Unit Test)**: Selalu sertakan test case yang memanggil `$record->update([...])` setelah helper dievaluasi untuk memastikan `expect($record->getAttributes())->not->toHaveKey('namaProperti')`.

---

## 11. Standar Penerapan Null Safety & Defensive Programming

Untuk mencegah runtime error PHP (*Attempt to read property on null*, *Call to a member function on null*, atau *TypeError*), seluruh kode di repository ini **WAJIB** menerapkan prinsip pertahanan berlapis (*defensive programming*):

### A. Rantai Autentikasi & Pegawai (`auth()->user()` & `employee`)
1. **Wajib Menggunakan Nullsafe Operator (`?->`)**:
   - Akun Super Admin, seeder, akun sistem/audit, atau sesi pengujian sering kali tidak memiliki relasi record di tabel `employee` (`auth()->user()?->employee === null`).
   - **DILARANG KERAS**: `auth()->user()->employee->id`.
   - **WAJIB**: `auth()->user()?->employee?->id`.
2. **Pola Pengecekan Otorisasi / Kepemilikan Record (PIC)**:
   - Saat memeriksa apakah user yang login adalah pemilik record:
     ```php
     // SALAH (Fatal Error jika user tidak punya employee):
     if (auth()->user()->employee->id == $record->id_employee)

     // BENAR (Aman):
     if (auth()->user()?->employee?->id == $record->id_employee)
     ```
   - Dalam method `isReadOnly()`, selalu periksa wewenang Super Admin terlebih dahulu dan tangani kondisi record null:
     ```php
     public function isReadOnly(): bool
     {
         if (auth()->user()?->hasRole('SUPER_ADMIN')) {
             return false;
         }

         $owner = $this->getOwnerRecord();
         if (! $owner) {
             return true;
         }

         return auth()->user()?->employee?->id !== $owner->id_employee;
     }
     ```

### B. Rantai Relasi Eloquent (`BelongsTo`, `HasMany`, Nested Relations)
1. **Chaining Relasi Wajib Nullsafe**:
   - Jangan pernah mengasumsikan record relasi selalu ada. Relasi bisa bernilai `null` akibat data historis, form baru, atau soft delete.
   - **DILARANG**: `$record->itemAnggaran->kategoriItemAnggaran->nama_kategori`.
   - **WAJIB**: `$record->itemAnggaran?->kategoriItemAnggaran?->nama_kategori ?? '-'`.
2. **Null Safety pada Kolom Tabel & View Blade**:
   - Seluruh penampil data di Blade view atau closure kolom tabel Filament (`formatStateUsing`, `description`, `placeholder`):
     ```php
     // BENAR:
     TextColumn::make('itemAnggaran.nama_item_anggaran')
         ->placeholder('-')

     // Atau jika dievaluasi via closure:
     ->content(fn ($record) => $record?->itemAnggaran?->nama_item_anggaran ?? '-')
     ```
3. **Defensive Defaulting pada Blade Component (Anti-Undefined Variable)**:
   - Pada file Blade view/komponen kustom yang dapat dipanggil dari berbagai konteks (misal: `ViewEntry`, modal Filament, `@include`, atau Controller):
   - **DILARANG** mengakses variabel opsional secara langsung tanpa guard (misal: `$fileUrl = $url ?? ($attachment ? ... : null);` — saat `$url` bernilai `null` dan `$attachment` tidak dikirim di array view data, ekspresi sebelah kanan `??` tetap dievaluasi oleh PHP dan memicu crash `Undefined variable $attachment`).
   - **WAJIB** menginisialisasi seluruh parameter view opsional di blok `@php` paling atas menggunakan null coalescing (`$var ?? null`) atau `isset()` sebelum digunakan di logika percabangan.

### C. Operasi Matematika, Keuangan & Agregasi Query
1. **Null Coalescing Defaulting**:
   - Hindari kalkulasi langsung pada properti model yang dapat bernilai `null` dari database.
   - **DILARANG**:
     ```php
     $total = $model->q1_kuantitas * $model->q2_frekuensi * $model->harga_satuan;
     ```
   - **WAJIB**:
     ```php
     $q1 = (float) ($model->q1_kuantitas ?? 1);
     $q2 = (float) ($model->q2_frekuensi ?? 1);
     $q3 = (float) ($model->q3_volume ?? 1);
     $harga = (float) ($model->harga_satuan ?? 0);
     $total = ($q1 * $q2 * $q3) * $harga;
     ```
2. **Agregasi Database Query**:
   - Method agregasi Eloquent/Query Builder (`sum`, `avg`, `value`) dapat mengembalikan `null` jika baris data kosong.
   - **WAJIB**: `(float) ($query->sum('total') ?? 0)` atau `(float) $query->sum('total')` (casting ke float/int secara otomatis mengubah `null` menjadi `0`).

### D. Penanganan Backed Enum (`tryFrom` vs `from`)
1. **Dilarang Menggunakan `from()` pada Input yang Berpotensi Null**:
   - `Enum::from($val)` akan melempar unhandled `ValueError` jika `$val` bernilai `null` atau integer/string yang tidak ada di daftar case Enum.
   - **WAJIB**: Gunakan `Enum::tryFrom($val)` atau cek tipe terlebih dahulu:
     ```php
     $status = $record->status_approval instanceof StatusApprovalProposal
         ? $record->status_approval
         : StatusApprovalProposal::tryFrom((int) $record->status_approval);

     if ($status?->isApproved()) { ... }
     ```

### E. Form & Table Context pada Filament (CreateAction vs EditAction)
1. **Guard pada Komponen yang Menggunakan `$record`**:
   - Pada form `CreateAction`, `$record` bernilai `null`.
   - Closure pada field (`disabled()`, `visible()`, `afterStateUpdated()`):
     ```php
     ->disabled(fn ($record) => $this->isReadOnly() || ($record && $record->id_pencairan_anggaran !== null))
     ```
   - Gunakan `$record?->...` agar form pembuatan record baru tidak crash saat dievaluasi Filament.

---

## 12. Standar Preservasi Filter Tabel Filament (Anti-Filter Reset Policy)

Untuk mencegah hilangnya filter tabel yang sedang aktif digunakan pengguna (seperti filter Bulan, Unit, Tipe/Sumber, Status Transport, dsb.) saat berpindah tab status atau saat sistem selesai menarik/menyegarkan data di latar belakang, seluruh halaman tabel Filament kustom **WAJIB** mematuhi aturan berikut:

### A. Bahaya Pemanggilan `resetTable()` Bawaan Filament
Trait bawaan Filament `Filament\Tables\Concerns\InteractsWithTable` mendefinisikan method `resetTable()` sebagai berikut:
```php
public function resetTable(): void
{
    $this->bootedInteractsWithTable();

    $this->resetTableFiltersForm(); // <-- DESTRUKTIF: Mereset seluruh formulir filter pengguna ke default/kosong

    $this->resetPage();

    $this->flushCachedTableRecords();
}
```
> [!CAUTION]
> **DILARANG KERAS** memanggil `$this->resetTable()` jika tujuan Anda hanya menyegarkan baris data tabel (*refresh table*) atau berpindah tab tampilan! Pemanggilan `resetTable()` akan menghapus seluruh isian filter pencarian dan dropdown pengguna di properti `$this->tableFilters`.

### B. Skenario yang Sering Menjadi Korban Bug
1. **Perpindahan Tab Status (`updatedActiveTab()`)**:
   Pengguna sedang memfilter data (misal: Unit SMA dan Bulan September), lalu mengklik tab *Approved* atau *Belum Ter-Rekap*. Jika `updatedActiveTab()` memanggil `resetTable()`, seluruh filter yang dipilih pengguna mendadak terhapus.
2. **Pasca-Sinkronisasi & Background Job (`checkSyncStatus()`)**:
   Ketika background job penarikan data (seperti WS-2 fix-data/sync) selesai dan polling Livewire (`wire:poll`) mengevaluasi `checkSyncStatus()`, memanggil `resetTable()` akan menghapus filter tepat di hadapan pengguna yang sedang menunggu data dimuat.
3. **Pasca-Impor Data / Bulk Action**:
   Setelah eksekusi penarikan atau perubahan data massal, data tabel perlu di-*refresh* tanpa mengorbankan filter yang sedang aktif.

### C. Pola Baku: Filter-Safe Table Refresh & Dynamic Tab Switching

Untuk menjamin data tabel ter-load dengan benar sekaligus menjaga filter pengguna tetap utuh, terapkan tiga pilar arsitektur berikut:

1. **Wajib Menggunakan Closure pada `$table->query(...)` untuk Tab Dinamis**:
   - **DILARANG** mengoper objek Eloquent Builder statis langsung ke `$table->query($query)` jika kondisi query bergantung pada properti Livewire dinamis seperti `$this->activeTab`.
   - **Penyebab**: Pada siklus hidup Livewire, metode `table()` dievaluasi saat *booting* sebelum Livewire memperbarui nilai properti publik `$activeTab`. Jika menggunakan objek Builder statis, query akan terkunci secara permanen pada nilai tab sebelumnya.
   - **WAJIB**: Bungkus pembentukan query di dalam Closure agar selalu dievaluasi dinamis setiap kali Filament mengambil record:
     ```php
     public function table(Table $table): Table
     {
         return $table
             ->query(function () {
                 $query = PengajuanHonor::query()->with(['honorable']);

                 match ($this->activeTab) {
                     'Pending' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
                     'Approved' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)->whereNotNull('rekap_honor_per_orang_id'),
                     'Belum Ter-Rekap' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)->whereNull('rekap_honor_per_orang_id'),
                     'Rejected' => $query->where('status_approval', StatusApprovalProposal::DIREJECT_FINANCE),
                     default => null,
                 };

                 return $query;
             })
             ->striped()
             ...;
     }
     ```

2. **Pola Standar Perpindahan Tab (`updatedActiveTab` & `selectTab`)**:
   Saat berpindah tab, re-boot tabel agar seluruh konfigurasi aksi/kolom terbarui, namun **simpan dan pulihkan kembali filter pengguna**:
   ```php
   public function updatedActiveTab(): void
   {
       $activeFilters = $this->tableFilters ?? [];

       if (isset($this->table)) {
           // 1. Re-boot struktur tabel untuk tab baru
           $this->bootedInteractsWithTable();

           // 2. Pulihkan filter aktif agar tidak terhapus
           if (!empty($activeFilters)) {
               $this->tableFilters = $activeFilters;
               $this->getTableFiltersForm()->fill($activeFilters);
           }

           // 3. Bersihkan seleksi centang, kembalikan ke halaman 1, dan flush cache baris
           $this->deselectAllTableRecords();
           $this->resetPage();
           $this->flushCachedTableRecords();
       }
   }

   public function selectTab(string $tab): void
   {
       $this->activeTab = $tab;
       $this->updatedActiveTab();
   }
   ```

3. **Pencegahan DOM Morphing Artifacts di Blade (`wire:key`)**:
   Pada file Blade, selalu gunakan `wire:click="selectTab('{{ $tabKey }}')"` dan bungkus tabel dengan `wire:key` yang terikat ke `$activeTab`:
   ```blade
   <x-filament::tabs class="mb-4">
       @foreach ($this->getTabs() as $tabKey => $tab)
       <x-filament::tabs.item
           :active="$activeTab === $tabKey"
           wire:click="selectTab('{{ $tabKey }}')"
           :icon="$tab->getIcon()"
           :badge="$tab->getBadge()">
           {{ $tabKey }}
       </x-filament::tabs.item>
       @endforeach
   </x-filament::tabs>

   {{-- Render Tabel dengan key terisolasi per tab --}}
   <div wire:key="approval-honor-table-{{ $activeTab }}">
       {{ $this->table }}
   </div>
   ```
   *Manfaat:* Livewire 3 akan me-mount tabel secara bersih saat berpindah tab tanpa terjebak artefak diffing DOM (seperti baris lama yang tertinggal atau status collapse grouping yang rusak).

4. **Pola Standar Pasca-Sinkronisasi / Impor Data (`checkSyncStatus` / `importData`)**:
   Ketika data baru selesai diproses di latar belakang, muat ulang data database dengan filter pengguna yang tetap utuh:
   ```php
   if (isset($this->table)) {
       $this->deselectAllTableRecords();
       $this->flushCachedTableRecords();
   }
   ```

### D. Wajib Guard `isset($this->table)`
Properti `$table` pada trait `InteractsWithTable` dideklarasikan sebagai *typed property* (`protected Table $table`).
- Jika method tabel seperti `deselectAllTableRecords()`, `resetPage()`, atau `flushCachedTableRecords()` dipanggil sebelum Livewire mem-boot tabel (misalnya saat pengujian unit test yang hanya menginisialisasi `$page = new ApprovalHonorKeuangan()`), PHP akan melempar fatal error:
  `Typed property ...::$table must not be accessed before initialization`.
- **WAJIB**: Selalu bungkus manipulasi tabel dengan pengecekan `if (isset($this->table))` agar aman dieksekusi di seluruh siklus hidup Livewire maupun Unit Test.

### E. Opsi Persistensi Filter ke Sesi Browser (`persistFiltersInSession`)
Jika suatu tabel mengharuskan filter pengguna tetap tersimpan bahkan ketika pengguna me-refresh browser (F5) atau bernavigasi ke menu lain lalu kembali:
```php
return $table
    ->persistFiltersInSession()
    ->filters([ ... ]);
```

### F. Aturan Wajib Pengujian (Unit Test Requirement)
Setiap halaman yang mengelola tab atau background sync **WAJIB** memiliki test case yang menguji bahwa filter tidak hilang:
```php
test('halaman preserves active table filters on tab change and sync completion', function () {
    $page = new NamaHalaman();
    $page->tableFilters = [
        'bulan' => ['value' => '8'],
        'unit' => ['value' => 'SMA'],
    ];

    $page->activeTab = 'Approved';
    $page->updatedActiveTab();

    expect($page->tableFilters)->toBe([
        'bulan' => ['value' => '8'],
        'unit' => ['value' => 'SMA'],
    ]);
});
```

---

## 13. Perintah Cepat (Cheatsheet)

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
| Auto-commit pasca test 100% pass | `git add <files> && git commit -m "<conventional: deskripsi>"` |
