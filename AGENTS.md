# Antigravity Workspace Guidelines: Yakobus Web App

Dokumen ini berisi pedoman, standar arsitektur, dan instruksi wajib untuk AI Agent (Antigravity) dan tim pengembang saat memodifikasi, merefaktor, atau menambahkan fitur pada repository ini.

---

## 1. Aturan Wajib Pengujian (Testing-First Policy)

Untuk perubahan perilaku aplikasi (termasuk `app/`, route, konfigurasi runtime, migration, Blade, atau ekspor), AI **WAJIB** menjalankan baseline, targeted test, dan full suite di bawah serta memverifikasi kanal hilir yang terdampak. Perubahan test saja wajib menjalankan test terkait dan full suite.

Untuk perubahan murni dokumentasi tanpa perubahan perilaku aplikasi, lakukan review isi, pemeriksaan tautan yang ditambah/diubah, dan `git diff --check`; lint contoh kode jika ada. Suite aplikasi tidak wajib, tetapi contoh yang belum diuji runtime harus dinyatakan belum terverifikasi. Audit/analisis tanpa perubahan file tidak memerlukan commit.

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
   - Jika baseline gagal atau lingkungan/dependensi tidak tersedia, catat perintah, kegagalan, dan keterbatasan sebelum melanjutkan. Pekerjaan yang tidak bergantung pada blocker boleh diteruskan; jangan menyatakan test lulus, mengubah assert agar kegagalan hilang, atau memperbaiki modul lain di luar cakupan tanpa otorisasi.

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
   - Setiap kali menulis atau mengubah query (`where`, `whereHas`, `orWhere`, `join`, dll.), **WAJIB** memverifikasi tabel, nama kolom, dan foreign key dari migration/schema yang berlaku, termasuk migration lanjutan yang mengubah, mengganti nama, atau menghapus kolom. Ikuti SOP Bagian 10.4.
   - `$fillable`, cast, accessor, dan definisi relasi model hanya referensi pendukung; semuanya **bukan bukti** bahwa kolom fisik tersedia. `$fillable` mengatur mass assignment, bukan definisi schema: kolom dapat ada tanpa tercantum di `$fillable`, dan atribut di `$fillable` belum tentu ada di database.
   - **DILARANG KERAS** menebak atau mengasumsikan nama foreign key tanpa pengecekan fisik.
5. **Verifikasi Null Safety pada Rantai Relasi & Autentikasi**:
   - Selalu asumsikan relasi berpotensi bernilai `null` (data belum diisi, nullable foreign key, atau soft-deleted).
   - Akses pengguna dan relasi nullable **WAJIB** memakai guard eksplisit atau operator nullsafe (`?->`). Null coalescing (`??`) hanya digunakan untuk nilai opsional sesuai kontrak; data wajib yang hilang harus ditolak sesuai Bagian 11 dan 13.
6. **Larangan Keras Fallback Diam-diam (Strict Zero-Fallback Policy)**:
   - **DILARANG KERAS** menambahkan fallback sepihak (default dummy value, auto-fallback ke first record, swallow exception / empty catch, return true/false sembarangan) saat data atau parameter tidak ditemukan.
   - Jika suatu kondisi khusus memang membutuhkan fallback, AI **WAJIB meminta persetujuan eksplisit dari pengguna terlebih dahulu** sebelum menerapkan fallback tersebut (lihat Bagian 13).
7. **Verifikasi Menyeluruh Hulu ke Hilir (End-to-End Upstream-to-Downstream Verification)**:
   - Setiap perubahan kode (terutama filter, parameter, status, atau query) **WAJIB** ditelusuri dampaknya dari titik hulu (input UI/request) hingga seluruh titik hilir (tampilan view web, cetak PDF, ekspor Excel, API, reporting).
   - Dilarang menganggap selesai jika filter/fitur hanya bekerja di layar view web tetapi tidak berpengaruh pada file cetak PDF atau ekspor Excel (lihat Bagian 14).

### C. Post-Check & Auto-Commit Policy (Verifikasi Pasca Modifikasi)
1. **Targeted Test Execution**: Jalankan test file yang terdampak langsung:
   ```bash
   php artisan test --filter=<NamaTestAtauClass>
   ```
2. **Full Suite Regression Check**: Jalankan keseluruhan test suite untuk memastikan tidak ada efek samping (regression) pada modul lainnya:
   ```bash
   php artisan test
   ```
3. **Standar Keberhasilan Perubahan Aplikasi/Test**: Pekerjaan dinyatakan selesai **HANYA JIKA**:
   - Seluruh test berstatus **100% PASS (0 Failure, 0 Error)**.
   - Telah diverifikasi bahwa perubahan berdampak konsisten dari hulu ke seluruh kanal hilir (termasuk cetak PDF & ekspor Excel jika fitur memiliki opsi cetak/ekspor).
   - Jika test terhalang lingkungan atau baseline tetap gagal, laporkan hasil parsial dan blocker; jangan mengklaim pekerjaan aplikasi telah terverifikasi penuh. Untuk docs-only, gunakan pemeriksaan dokumentasi pada pembukaan Bagian 1.
4. **Kewajiban Langsung Commit (Auto-Commit Policy)**:
   - Untuk perubahan aplikasi/test, auto-commit dilakukan setelah seluruh pengujian wajib **100% PASS**. Jika baseline gagal atau pengujian terhalang, commit parsial hanya dilakukan atas instruksi eksplisit pengguna dan harus menyebut keterbatasannya.
   - Untuk docs-only, auto-commit dilakukan setelah pemeriksaan dokumentasi yang relevan lulus; contoh yang belum diuji runtime wajib ditandai. Tidak perlu menjalankan suite aplikasi hanya untuk memenuhi syarat commit dokumentasi.
   - AI **WAJIB LANGSUNG MELAKUKAN COMMIT** ke Git repository tanpa perlu menunggu instruksi tambahan dari user (seperti *"commitkan"*).
   - Periksa `git status` dan `git diff` terlebih dahulu untuk memastikan hanya file kerja yang relevan yang di-stage (`git add <file-terkait>`).
   - Gunakan format conventional commit yang deskriptif (contoh: `feat(...)`, `fix(...)`, `refactor(...)`, `test(...)`).
   - Laporkan commit hash, branch, dan ringkasan perubahan secara transparan kepada pengguna pada respon penutup.

---

### D. Rangkaian Perubahan Kecil dan Penundaan Full Suite

- Jika pengguna menyatakan perubahan akan berlanjut dan meminta **jangan full suite sampai diminta**, pertahankan arahan tersebut sepanjang rangkaian pekerjaan. Tetap jalankan baseline dan targeted test yang relevan; **jangan menjalankan full suite atau menganggap pengguna telah mengizinkannya hanya karena satu perubahan selesai**.
- Penundaan full suite bukan penghapusan kewajiban regresi. Laporkan batas verifikasi secara jujur. Perubahan aplikasi/test belum boleh disebut terverifikasi penuh; commit sebelum full suite hanya atas instruksi eksplisit pengguna, dengan catatan pengujian parsial dalam commit. Instruksi commit tidak otomatis merupakan izin full suite atau push.
- Saat diminta commit, periksa working tree, stage hanya pekerjaan yang relevan dan laporkan hash/branch. Perubahan dokumentasi saja tetap mengikuti kebijakan docs-only; jangan ikut meng-commit perubahan aplikasi yang belum diminta.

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

### A. Pemeriksaan Menu Apa yang Baru dan Panduan Pengguna

1. **Periksa setiap perubahan yang berdampak pada pengguna**: Untuk penambahan fitur atau menu, pemindahan menu, perubahan alur, hak akses, tampilan, cara penggunaan, maupun perbaikan yang relevan bagi pengguna, **WAJIB** menilai apakah perlu diumumkan melalui **Apa yang Baru**. Periksa pengumuman terkait yang sudah ada jika lingkungan dan hak akses tersedia agar informasi tidak duplikat atau bertentangan. Perubahan internal murni yang tidak mengubah pengalaman pengguna tidak otomatis memerlukan pengumuman; catat keputusan dan alasannya dalam laporan pekerjaan.
2. **Siapkan isi yang dapat digunakan**: Untuk perubahan yang perlu diumumkan, siapkan judul, kategori, modul, ringkasan manfaat, peran sasaran, tanggal berlaku, langkah penggunaan dan penanda penting jika relevan. Untuk menu yang dipindahkan, sebutkan lokasi lama dan baru. Gunakan bahasa pengguna dan tautkan panduan yang sesuai; perbarui panduan yang terdampak mengikuti [panduan operasional](docs/panduan-pengguna/README.md) dan [alur Pusat Panduan](docs/alur-phase/alur_pusat_panduan_sistem.md). Jangan mengklaim panduan atau tujuan fitur tersedia tanpa memverifikasinya.
3. **Ikuti mekanisme publikasi yang berlaku**: Pengumuman dikelola SUPER_ADMIN melalui **Kelola Pembaruan Sistem** dengan alur draf, tinjau dan terbit; kontennya tidak otomatis dibuat dari commit atau deployment. Ikuti [alur Pembaruan Sistem](docs/alur-phase/alur_pembaruan_sistem.md), termasuk sasaran peran, tanggal berlaku, status baca dan klasifikasi revisi kecil atau substantif. Jangan mengumumkan fitur yang belum tersedia di lingkungan tujuan, mem-bypass otorisasi, atau mengubah database lingkungan pengguna secara diam-diam. Jika akses ke menu atau lingkungan tujuan tidak tersedia, siapkan teks pengumuman yang siap ditinjau dan laporkan bahwa entri belum dibuat atau diterbitkan.
4. **Tautan dan verifikasi**: Tujuan **Buka fitur** harus terdaftar dan tetap memeriksa hak akses halaman/resource. Jika tujuan belum tersedia, jangan mengarang URL atau menyatakan tombol tersedia; perluasan registry dan pengujiannya mengikuti aturan perubahan aplikasi pada Bagian 1. Periksa kesesuaian langkah dan panduan dengan implementasi serta test yang relevan, dan laporkan status pengumuman secara jelas: tidak diperlukan, disiapkan, draf, ditinjau, atau terbit.

---

## 5. Standar Styling Tampilan & File Blade (Vanilla CSS Policy)

Setiap pembuatan atau modifikasi antarmuka visual kustom di dalam `resources/views/` (termasuk widget kustom, modal pop-up, template cetak PDF, atau komponen Blade Filament):

1. **Wajib Menggunakan Vanilla CSS Murni**:
   - **WAJIB** menggunakan Vanilla CSS terstruktur (melalui tag `<style>` ter-scope atau inline CSS) untuk seluruh styling komponen tampilan kustom.
   - **DILARANG** bergantung semata-mata pada class utilitas framework CSS eksternal (seperti Tailwind CSS utility classes) untuk layout modal dan custom widget agar tidak terjadi benturan styling saat upgrade panel Filament.
2. **Arsitektur CSS Variables & Kompatibilitas Tema (Light & Dark Mode)**:
   - Untuk UI browser, gunakan CSS Custom Properties (`--nama-variabel`) untuk warna background, teks, border, dan badge; sediakan selector `.dark` agar konsisten dengan tema Filament.
3. **Standar Desain & Estetika Visual**:
   - Untuk UI browser, gunakan tata letak responsif dengan CSS Grid (`display: grid`) atau Flexbox (`display: flex`).
   - Gunakan border halus, soft shadow, padding yang proporsional, font monospace untuk kode/JSON, serta badge status dengan kontras warna yang mudah dibaca (*accessible*).
4. **Template Cetak/PDF**:
   - Gunakan Vanilla CSS yang didukung renderer PDF proyek. Aturan dark mode, CSS variables, Grid/Flex, responsivitas, dan shadow untuk browser tidak diwajibkan pada dokumen cetak.
   - Gunakan warna cetak eksplisit dan layout yang kompatibel dengan renderer (misalnya tabel atau block). Periksa ukuran kertas, margin, pemisahan halaman, header/footer, dan keterbacaan melalui PDF hasil render, bukan hanya preview HTML.
   - Jika Blade digunakan untuk browser sekaligus PDF, pisahkan aturan styling kedua kanal secara eksplisit agar tema browser tidak mengubah hasil cetak.

### A. Standar Tombol Aksi Tabel (Kanan, Terkelompok & Sticky)

Aturan ini berlaku untuk aksi **per baris record** pada tabel browser: Filament Resource, Page, Relation Manager, Table Widget, tabel Blade kustom dan tabel di dalam modal.

1. **Posisi & Pengelompokan Wajib**:
   - Seluruh aksi per baris **WAJIB** berada di ujung kanan. Hitung aksi yang terlihat pada masing-masing record (termasuk anak grup): satu aksi tampil langsung sebagai tombol dengan label aslinya; dua atau lebih aksi dikelompokkan dalam satu dropdown **“Aksi”**. Aksi disabled tetap dihitung; pertahankan kondisi hidden/visible grup induk. Jangan menaruh aksi di kiri atau menampilkan beberapa tombol berjajar di luar menu.
   - Kolom aksi beserta header-nya **WAJIB tetap terlihat saat scroll horizontal** (`position: sticky; right: 0`). Tabel yang memakai layout kartu menempatkan menu setelah konten dengan perataan kanan.
   - Tabel tanpa aksi atau record yang seluruh aksinya tersembunyi tidak boleh menampilkan tombol Aksi kosong. Jika tidak ada aksi terlihat pada seluruh record halaman aktif, hilangkan juga header dan seluruh sel kolom Aksi. Jika setidaknya satu record memiliki aksi terlihat, pertahankan kolom beserta sel kosong baris lainnya agar sejajar; aksi disabled tetap dihitung sebagai terlihat. Evaluasi ulang setelah perubahan role, filter/pencarian dan pagination; jangan memuat halaman lain atau melewati deferred loading untuk pemeriksaan ini.
2. **Gunakan Implementasi Terpusat**:
   - Untuk Filament, gunakan factory `Filament\Tables\Table::make(...)` atau instance `$table` yang diberikan framework. Binding pada [AppServiceProvider](app/Providers/AppServiceProvider.php) mengarah ke [App\Filament\Tables\Table](app/Filament/Tables/Table.php), yang mengatur menu, posisi `AfterCells`, perataan kanan dan cache menu. **DILARANG** melewatinya dengan `new Filament\Tables\Table(...)` pada kode aplikasi atau membuat pengaturan posisi kiri tersendiri.
   - Untuk tabel Blade kustom, gunakan [komponen `<x-table-row-actions>`](resources/views/components/table-row-actions.blade.php) di sel paling kanan; beri class `table-action-cell` pada `<td>` dan `table-action-heading` pada `<th>`. Komponen ini menampilkan aksi tunggal langsung dan mengelompokkan beberapa kontrol per baris seperti Detail dan Absensi, dengan mempertahankan kondisi ketersediaan masing-masing aksi.
   - Gunakan [table-actions-theme](resources/views/filament/components/table-actions-theme.blade.php) yang dimuat oleh [AdminPanelProvider](app/Providers/Filament/AdminPanelProvider.php); jangan menduplikasi aturan sticky/tema per halaman atau mengubah file `vendor/`.
3. **Menu Tidak Boleh Terpotong atau Tertutup**:
   - Untuk ActionGroup tabel Filament, gunakan dropdown `bottom-end` dengan teleport bawaan. Untuk tabel Blade kustom, gunakan native popover pada komponen terpusat: menu dirender di **top layer** browser, diposisikan dari `getBoundingClientRect()` tombol dengan perataan kanan dan penyesuaian batas viewport. Opsi `teleport` dropdown Filament yang terpasang hanya mengatur posisi `fixed`, bukan memindahkan DOM; ini tidak cukup untuk mengatasi containing block modal.
   - Pertahankan menu kustom dalam DOM modal agar focus trap tetap bekerja. Hanya satu menu boleh terbuka, tutup saat scroll kontainer/resize/modal ditutup/pemilihan aksi, dan dukung Escape yang menutup menu serta mengembalikan fokus ke tombol tanpa menutup modal induk. Jangan menambahkan fallback untuk browser tanpa Popover API secara diam-diam.
   - Sel sticky harus memiliki background solid sesuai tema, border/pemisah dan lapisan yang benar. Menu terbuka harus tampil di atas sel sticky baris lain; pertahankan penanganan fokus/menu terbuka pada CSS terpusat.
   - Tetap dukung tema terang/gelap, scroll horizontal dan area sempit. Jangan memaksa seluruh kolom muat dengan mengecilkan teks atau menyembunyikan informasi penting tanpa keputusan pengguna.
4. **Pertahankan Perilaku & Otorisasi**:
   - Pengelompokan hanya mengubah presentasi. Pertahankan nama action, handler asli, record yang dituju, URL, tab baru, konfirmasi, `visible()`, `disabled()`, tooltip, serta otorisasi server sesuai Bagian 8.C.4.
   - Pada tombol Blade, pertahankan `onclick`, atribut `data-*` dan kondisi link; tutup dropdown setelah pemilihan aksi tanpa menghalangi handler atau navigasinya.
   - Tombol tambah/header, bulk action, tombol form, kontrol input sel serta link navigasi pada isi data mengikuti fungsi masing-masing; jangan memasukkannya ke menu record secara otomatis. Aturan ini tidak mengubah layout cetak/PDF/Excel; CSS sticky hanya untuk media `screen`.
5. **Verifikasi Wajib**:
   - Gunakan [TableActionsPresentationTest](tests/Feature/Tables/TableActionsPresentationTest.php) dan [HonorReportTableActionsTest](tests/Feature/Tables/HonorReportTableActionsTest.php) sebagai rujukan regresi. Cari action melalui `getAction($name)` atau `getFlatActions()` ketika menguji handler/aturan bisnis; jangan mengasumsikan elemen `getRecordActions()`/`getActions()` selalu berupa action tunggal, karena dapat berupa `ActionGroup`.
   - Uji render menu per record, kondisi aksi nyata, record/URL tujuan dan handler yang relevan. Untuk perubahan presentasi terpusat, verifikasi browser pada tabel lebar, scroll horizontal, tema terang/gelap, area sempit, baris pertama/terakhir dan tabel dalam modal; pastikan menu tidak tertutup baris lain.
   - Tetap jalankan baseline, targeted test dan full suite sesuai Bagian 1 serta telusuri kanal hilir sesuai Bagian 14. Rincian implementasi: [laporan Pola 5](docs/reports-investigations/2026-10-21-perbaikan-pola-5-aksi-tabel-kanan.md).

---

### B. Standar Pengelompokan Tombol Header Tabel

Aturan ini berlaku untuk tombol **header tabel browser** pada Filament Resource, Page, Relation Manager, Table Widget dan tabel Blade kustom. Header bagian form/schema/infolist serta header halaman yang terpisah dari tabel tidak otomatis termasuk dalam aturan ini.

1. **Kelompokkan Berdasarkan Fungsi**:
   - **WAJIB** menginventarisasi aksi header sebelum mengubah pengelompokan dan menentukan anggota kelompok secara eksplisit pada masing-masing tabel. **DILARANG** mengelompokkan otomatis berdasarkan tebakan nama action atau memasukkan seluruh tombol ke satu menu tanpa mempertimbangkan fungsi.
   - Dua atau lebih aksi pendukung yang sejenis **WAJIB** dikelompokkan dalam dropdown berlabel jelas, misalnya **Pemeliharaan** (perbaikan/sinkronisasi/reset), **Ekspor / Cetak**, **Tarik Data**, **Pengisian Massal**, atau **Bukti Kehadiran**.
   - Tombol utama seperti Tambah/Input dan Validasi tetap terlihat langsung sesuai fungsi tabel. Aksi tunggal tidak perlu dibungkus dropdown; kombinasi Tambah, Validasi dan Cetak yang berbeda fungsi tidak wajib dijadikan satu kelompok.
   - **Pengecualian linimasa:** tombol header pada tabel Linimasa Perencanaan Event dan Linimasa per Frekuensi **WAJIB tampil langsung**, termasuk Pulihkan Linimasa Default, Tarik data linimasa event, Generate Linimasa Default Fase Persiapan/Pelaksanaan, dan Sinkronkan Status dari Perencanaan. **DILARANG** memasukkannya ke dropdown Pemeliharaan atau kelompok lain. Pertahankan kondisi fase, hak akses, konfirmasi dan handler aslinya; tampil langsung tidak berarti memaksa aksi yang tidak tersedia menjadi terlihat. Tombol Tambah linimasa tetap langsung terlihat sesuai kondisi aslinya.
   - Contoh: tiga aksi perbaikan/sinkronisasi pada Program Kerja masuk **Pemeliharaan**, sedangkan **Export PDF** tetap terlihat langsung. Jika terdapat beberapa format keluaran seperti Excel dan PDF, keduanya dapat masuk **Ekspor / Cetak**.
2. **Gunakan Komponen Terpusat**:
   - Untuk header tabel Filament, **WAJIB** menggunakan [HeaderActionGroup](app/Filament/Tables/HeaderActionGroup.php) melalui `HeaderActionGroup::make($label, $actions)` di dalam `headerActions()`. Factory ini memusatkan tampilan tombol, item dropdown, posisi `bottom-end` dan teleport bawaan Filament.
   - Jangan mengubah seluruh header melalui override global yang mengabaikan konteks setiap tabel, menduplikasi konfigurasi dropdown per halaman, atau mengubah file `vendor/`.
   - Untuk tabel Blade kustom, gunakan komponen header bersama dengan Vanilla CSS sesuai Bagian 5 jika membutuhkan pengelompokan. Komponen aksi per baris pada Bagian 5.A tetap khusus record; jangan memakainya untuk menggantikan semantik header.
3. **Pertahankan Perilaku, Akses & Ketersediaan**:
   - Pengelompokan hanya mengubah presentasi. Pertahankan instance dan nama action, handler, schema/form modal, konfirmasi, callback, URL beserta seluruh parameter filter, tab baru, `visible()`, `hidden()`, `disabled()`, tooltip, serta otorisasi server sesuai Bagian 8.C.4.
   - Jangan menampilkan dropdown kosong ketika seluruh aksi di dalamnya tersembunyi. Pertahankan evaluasi kondisi masing-masing aksi; visibilitas menu bukan pengganti otorisasi server.
   - Menu wajib terbaca dan dapat dioperasikan pada tema terang/gelap dan layar sempit, tidak terpotong kontainer, serta tetap mendukung fokus keyboard. Teleport Filament tidak otomatis menyelesaikan containing block modal; verifikasi tabel di dalam modal jika terdampak.
4. **Verifikasi & Regresi Wajib**:
   - Gunakan [HeaderActionsPresentationTest](tests/Feature/Tables/HeaderActionsPresentationTest.php) sebagai rujukan. Uji render, menu tersembunyi, kondisi disabled, konfirmasi, registrasi aksi, handler asli, serta URL/parameter dan tab baru yang relevan. Eksekusi closure reaktif yang terdampak sesuai Bagian 1.B.3.
   - Cari aksi melalui `getAction($name)` atau `getFlatActions()` ketika menguji perilaku. **DILARANG** mengasumsikan setiap elemen `getHeaderActions()` adalah action tunggal atau memanggil `getName()` pada elemen yang mungkin berupa `ActionGroup`. Pertahankan assertion bisnis dan akses ketika menyesuaikan pencarian aksi pada test.
   - Jalankan baseline, targeted test dan full suite sesuai Bagian 1. Periksa browser pada tema terang/gelap, layar sempit dan konteks modal yang terdampak; nyatakan keterbatasan jika hanya fixture yang dapat diperiksa.
   - Telusuri kanal hilir sesuai Bagian 14, termasuk pengujian output cetak/ekspor yang terdampak. Pengelompokan tidak boleh mengubah filter, query, parameter atau isi dokumen. Rincian inventaris dan implementasi: [laporan pengelompokan header tabel](docs/reports-investigations/2026-10-22-pengelompokan-header-tabel.md).

---

### C. Standar Keterbacaan & Lebar Tabel (Berlaku Seluruh Repositori)

**Keputusan pengguna yang berlaku seterusnya:** kurangi kebutuhan scroll horizontal untuk pekerjaan utama tanpa menghilangkan informasi atau mengecilkan teks. Standar ini berlaku untuk **seluruh tabel browser di repositori**, meliputi Resource, Page, Relation Manager, Table Widget, tabel Blade kustom, dashboard, serta tabel detail/modal. Penerapan dimulai dari menu role **KEUANGAN**, tetapi aturan ini **bukan khusus KEUANGAN**. Agen wajib menerapkannya saat membuat atau mengubah tabel dan meneruskan penerapan pada tabel lama sesuai cakupan tugas; pengguna tidak perlu mengulang arahan ini.

1. **Inventarisasi & Tentukan Prioritas Kolom Secara Eksplisit**:
   - Sebelum mengubah tabel, identifikasi fungsi tabel, role yang mengakses, kolom yang tersedia dan terlihat, grouping, pencarian, sorting, filter, pagination, input di dalam sel, aksi, serta kanal cetak/ekspor yang terkait. Periksa tabel induk dan tabel detail/modal/Relation Manager yang termasuk cakupan tugas.
   - Tentukan kolom utama berdasarkan informasi yang dibutuhkan pengguna untuk mengenali record, membandingkan data dan mengambil keputusan. Identitas, nominal yang diperlukan untuk memeriksa transaksi, status/tenggat yang relevan, kontrol input dan aksi proses harus tetap mudah dijangkau. Jangan menetapkan batas jumlah kolom yang sama untuk semua tabel.
   - Metadata audit atau rincian pendukung dapat dijadikan kolom pilihan, disusun bersama informasi yang berkaitan, atau dipindahkan ke detail yang jelas dan dapat diakses. Tentukan anggota kolom pendukung **per tabel**; **DILARANG** menebaknya otomatis dari nama kolom atau menyembunyikan informasi penting secara massal.
   - Keputusan umum ini sudah mengizinkan perapian presentasi dan penetapan kolom pendukung yang beralasan. Gunakan konteks tugas dan keputusan yang sudah terdokumentasi; jangan meminta persetujuan ulang untuk aturan yang sama. Jika perubahan akan menghilangkan informasi penting, mengubah alur bisnis atau menghadirkan pilihan yang belum diputuskan, selesaikan inventaris dan usulan konkret dahulu lalu klarifikasi bagian tersebut.
2. **Gunakan Implementasi Keterbacaan Terpusat**:
   - Untuk tabel Filament, **WAJIB** memakai [TableReadability](app/Filament/Tables/TableReadability.php) melalui `TableReadability::apply($table, textColumns: [...], optionalColumns: [...])`, **setelah kolom terdaftar**, misalnya melalui `tap()` sesudah `columns()`. Gunakan instance tabel dari framework/factory sesuai Bagian 5.A; jangan membuat binding global yang mengubah pilihan kolom semua tabel tanpa inventaris.
   - `textColumns` berisi nama terdaftar dari **TextColumn** yang perlu membungkus teks lengkap. `optionalColumns` berisi nama kolom pendukung yang tetap tersedia di pemilih kolom bawaan Filament dan tersembunyi pada konfigurasi awal. Kedua daftar boleh kosong; jangan mengarang nama atribut/kolom. Profil tidak valid wajib diperbaiki, bukan ditutupi fallback.
   - Helper membungkus header seluruh kolom yang terdaftar. Jangan memasukkan kolom uang, tanggal, badge atau kontrol input ke `textColumns` secara otomatis; pertahankan format yang diperlukan pengguna dan tentukan kebutuhannya secara eksplisit.
   - Helper mengatur ulang konfigurasi `toggleable()` pada anggota `optionalColumns`. **Jangan menimpa kondisi toggleable berbasis role/izin atau aturan ketersediaan yang sudah ada**; pertahankan aturan tersebut pada konfigurasi kolom dan gunakan helper tanpa memasukkannya ke daftar opsional bila diperlukan. Pilihan kolom bukan pengganti otorisasi.
   - Gunakan [table-readability-theme](resources/views/filament/components/table-readability-theme.blade.php) yang dimuat [AdminPanelProvider](app/Providers/Filament/AdminPanelProvider.php). Untuk header tabel Blade kustom yang perlu membungkus teks, beri class `table-readable-headings` pada `<table>`. Untuk teks panjang pada sel Blade kustom, gunakan class `table-readable-text` dan hapus aturan `nowrap` yang bertentangan pada sel tersebut. Jangan menimpa class atau atribut sel aksi. Perluasan CSS bersama harus ter-scope, mengikuti Vanilla CSS dan kompatibilitas tema pada Bagian 5, serta tidak mengubah file `vendor/`.
3. **Teks Tetap Utuh & Scroll Tetap Terkendali**:
   - Bungkus nama kegiatan/project, nama orang, deskripsi dan judul panjang ke beberapa baris sesuai kebutuhan. Pertahankan nilai lengkap; **DILARANG** mengatasi lebar tabel dengan mengecilkan font, memotong informasi penting memakai elipsis, atau menjadikan tooltip satu-satunya tempat membaca informasi penting.
   - Jangan memaksa semua kolom masuk ke layar dengan mengorbankan keterbacaan. Scroll horizontal tetap diperbolehkan untuk perbandingan lengkap atau layar sangat sempit, tetapi batasi di kontainer tabel agar halaman tidak ikut melebar. Jumlah baris/pagination dan jumlah kolom adalah masalah berbeda; mengurangi baris tidak otomatis menyelesaikan tabel yang lebar.
   - Posisi, pengelompokan, sticky dan perilaku menu aksi tetap mengikuti Bagian 5.A–5.B. Perapian lebar tidak boleh memotong menu atau membuat aksi tertutup baris lain.
4. **Matriks Banyak Indikator: Sediakan Pilihan Kelompok**:
   - Untuk matriks dengan beberapa kelompok indikator, pertimbangkan pilihan kelompok yang jelas dengan opsi **Semua indikator**; pertahankan kolom identitas dan keselarasan header, sel data, total serta colspan pada tampilan kosong. Semua kelompok harus tetap dapat diakses; jangan menghapus indikator dari dataset demi mempersempit layar.
   - Keputusan yang sudah diterapkan pada [matriks Evaluasi Kuartal](resources/views/filament/pages/evaluasi-kuartal/dashboard-evaluasi-kuartal.blade.php): role aktif KEUANGAN mulai dari **Kepatuhan LPJ**, role lainnya mulai dari **Semua indikator**. Satu kelompok menampilkan enam kolom dan tampilan lengkap 18 kolom. Jangan menggeneralisasi pilihan awal ini ke dashboard lain tanpa menilai fungsi tabelnya.
5. **Pertahankan Perilaku, Preferensi & Semua Kanal Hilir**:
   - Perubahan keterbacaan hanya mengubah presentasi. Pertahankan query/scoping, perhitungan dan total, format, validasi, grouping, sorting, pencarian, filter, pagination, nama/instance action, handler, URL/parameter, konfirmasi, tab baru, kondisi visible/hidden/disabled serta otorisasi server.
   - Hormati preferensi kolom dan filter yang sudah disimpan pengguna; jangan mereset sesi atau memaksa pilihan awal baru secara sepihak. Kolom yang tersembunyi oleh otorisasi tidak boleh dapat dimunculkan lewat pemilih kolom.
   - **Pilihan kolom/kelompok indikator layar bukan filter record.** Jangan meneruskannya sebagai filter data cetak/ekspor secara otomatis. PDF/Excel/dokumen resmi tetap mengikuti kontrak keluarannya dan seluruh filter data yang relevan; jelaskan di UI jika ekspor memuat seluruh indikator sementara layar hanya menampilkan satu kelompok. Tetap telusuri dan verifikasi kanal hilir sesuai Bagian 14.
   - Pisahkan CSS browser dari cetak dengan media yang tepat. Jangan menerapkan ukuran/lebar/kolom tersembunyi untuk layar ke PDF atau Excel tanpa kebutuhan dokumen yang jelas.
6. **Verifikasi Wajib & Batas Klaim Penyelesaian**:
   - Gunakan [TableReadabilityTest](tests/Feature/Tables/TableReadabilityTest.php), [DashboardKeuanganTest](tests/Feature/Finance/DashboardKeuanganTest.php), [HonorReportTableActionsTest](tests/Feature/Tables/HonorReportTableActionsTest.php) dan [DashboardEvaluasiKuartalPageTest](tests/Feature/Evaluasi/DashboardEvaluasiKuartalPageTest.php) sebagai rujukan. Uji konfigurasi tabel asli, pemunculan kembali kolom pendukung, cakupan record/nilai, handler/URL dan otorisasi yang relevan; jangan hanya menguji keberadaan class CSS atau helper terisolasi. Closure reaktif mengikuti Bagian 1.B.3.
   - Jalankan baseline, targeted test dan full suite sesuai Bagian 1. Periksa browser dengan teks panjang, referensi tanpa spasi, tema terang/gelap, lebar laptop dan layar sempit, pilihan kolom/kelompok, scroll horizontal, serta menu aksi baris pertama/terakhir dan modal yang terdampak. Verifikasi PDF/Excel fisik jika kanal tersebut terdampak.
   - Laporkan mana yang diperiksa dengan data nyata, fixture browser atau hanya test server. Jangan menyebut seluruh tabel selesai atau seluruh scroll hilang hanya karena helper sudah dipasang atau test lulus. Dokumentasikan sisa cakupan dan blocker login/lingkungan secara eksplisit.

Rujukan penerapan awal dan keputusan kolom KEUANGAN: [laporan keterbacaan tabel](docs/reports-investigations/2026-10-22-perbaikan-keterbacaan-tabel-keuangan.md). Laporan tersebut mencakup 30 tabel Filament, empat laporan honor dan matriks evaluasi; **bukan bukti bahwa seluruh tabel/Relation Manager di repositori sudah dimigrasikan**.

Lanjutan role PIC: [laporan keterbacaan tabel PIC](docs/reports-investigations/2026-10-23-perbaikan-keterbacaan-tabel-pic.md), mencakup 39 tabel Page/widget/Relation Manager tambahan, teks tugas/materi utuh dan batas lebar minimum teks pada ponsel. Baca inventaris serta batas verifikasinya sebelum meneruskan ke role lain; jangan menduplikasi konfigurasi tabel bersama yang sudah ditangani.

Lanjutan role PIC_EVENT: [laporan keterbacaan tabel PIC_EVENT](docs/reports-investigations/2026-10-23-perbaikan-keterbacaan-tabel-pic-event.md), mencakup sembilan tabel Filament dan sembilan tabel Blade tambahan pada alur persiapan, pengajuan budget, honor, daftar frekuensi dan detail pengambilan dana. Dua tanggal induk pada Persiapan Event/Penggunaan Budget arsip menjadi kolom pilihan; jadwal frekuensi dan nominal tetap utama. Pengujian 39 konfigurasi bersama diperluas untuk PIC_EVENT; daftar tersebut bukan daftar menu langsung role ini.

Lanjutan role KEPALA_UNIT: [laporan keterbacaan tabel KEPALA_UNIT](docs/reports-investigations/2026-10-23-perbaikan-keterbacaan-tabel-kepala-unit.md), mencakup 13 konfigurasi Filament dan tujuh tabel Blade tambahan pada persetujuan, penjadwalan dan detail konflik/JP. Kelas pada minggu efektif dan Project pada Top Demand menjadi kolom pilihan; status, tenggat, nominal serta supply/demand JP tetap utama. Class opt-in `table-readable-measure` memberi lebar minimum 6rem pada tiga kolom ukuran Kelas yang terbukti terlalu terdesak di ponsel; jangan menerapkannya otomatis ke seluruh kolom angka. Pengujian konfigurasi bersama juga mencakup KEPALA_UNIT.

Lanjutan role PLH: [laporan keterbacaan tabel PLH](docs/reports-investigations/2026-10-23-perbaikan-keterbacaan-tabel-plh.md), mencakup tujuh konfigurasi Filament dan delapan tabel Blade detail scorecard. Nama lengkap organisasi, cabang utama dan struktural MPP menjadi kolom pilihan; nominal/status utama dan seluruh sebelas kolom ekspor MPP dipertahankan. Akses bersyarat Project Pengembangan tetap mengikuti logika asal. Pengujian konfigurasi bersama juga mencakup PLH; browser memakai fixture, bukan login nyata setiap menu. PIC_LINIMASA dilewati sebagai tahap role sesuai keputusan pengguna.

Lanjutan lima role MANAJEMEN, PENGURUS_YAYASAN, PURCHASING, UNIT dan YAYASAN: [laporan keterbacaan tabel lima role](docs/reports-investigations/2026-10-23-perbaikan-keterbacaan-tabel-lima-role.md), mencakup 56 konfigurasi Filament serta 13 tabel Blade tambahan. Kontak/level pegawai, rincian sesi, wali kelas/jenis kelamin siswa dan metadata pendukung tertentu menjadi kolom pilihan sesuai inventaris per tabel; query, akses dan dokumen tidak berubah. Tema evaluasi membungkus badge unit panjang, menjaga nomor minimal 3rem dan nominal terpilih minimal 8rem tanpa mengubah aturan ukuran tabel Kelas. Pengujian 39 konfigurasi bersama mencakup kelima role. Baca batas verifikasi fixture dan pengecualian menu pada laporan; jangan menganggap seluruh tabel SUPER_ADMIN atau PIC_LINIMASA telah selesai.

---

### D. Standar Pengelompokan Tombol Header Halaman

- Aturan ini khusus header halaman (`getHeaderActions()`), terpisah dari header tabel pada Bagian 5.B. Inventarisasi aksi dan periksa commit terbaru serta working tree sebelum mengubah susunan; pertahankan fitur baru dari branch/merge lain.
- Tentukan anggota kelompok secara eksplisit per halaman dan gunakan [PageHeaderActionGroup](app/Filament/Actions/PageHeaderActionGroup.php). Keputusan pengguna 29 Oktober 2026 mengizinkan pengelompokan berdasarkan [mapping kategori tombol](docs/reports-investigations/2026-10-29-laporan-audit-kategori-tombol-header-halaman.md): **Persetujuan**, **Pengajuan**, **Eskalasi**, **Administrasi**, **Kelola Data**, **Perencanaan**, **Pemeliharaan**, **Impor**, **Ekspor / Cetak**, **Navigasi**, **Informasi Status**, **Catatan**, dan **Bantuan**. Dua atau lebih aksi sejenis pada satu halaman dikelompokkan; jangan membuat 13 dropdown wajib pada setiap halaman, menebak kategori dari nama action saat runtime, atau membungkus seluruh halaman secara global. Kelompok pendukung yang sudah disepakati seperti Impor / Ekspor dan Kelola Data Siswa tetap dipertahankan.
- **Kelompokkan Approve/Reject ke Persetujuan jika terdapat beberapa aksi persetujuan pada halaman yang sama**; ini menggantikan aturan sebelumnya yang selalu menampilkan keduanya langsung. Aksi gabungan **Approve dan Ajukan event**, termasuk variasi eskalasinya, masuk Persetujuan satu kali dengan label dan handler asli. Eskalasi ke Executive Director/Yayasan masuk Eskalasi; Submit/Ajukan/Submit Ulang masuk Pengajuan bila ada beberapa aksi sejenis. Navigasi beberapa tujuan masuk Navigasi dan pasangan Edit/Hapus masuk Kelola Data; View/Lihat tidak dicampur dengan Hapus karena fungsinya navigasi. Aksi tunggal atau aksi yang berbeda fungsi tetap langsung. Indikator status dan Panduan halaman ini tetap langsung karena fungsi informasinya. Pengecualian enam tombol linimasa pada Bagian 5.B tetap berlaku; `submit_pelaksanaan` yang dapat berlabel Generate Linimasa Pelaksanaan juga tetap langsung. Pengelompokan aksi Salin Rencana di header halaman Perencanaan tidak mengubah tombol pada tabel linimasa.
- Keputusan lanjutan pengguna: **Kelola Data Siswa** memuat Import data siswa dan Sync Branch Kelas, sedangkan Tambah tetap langsung. **Administrasi LPJ** memuat Batalkan Submit LPJ dan Ubah Status LPJ (Super Admin); pertahankan izin Super Admin masing-masing aksi serta syarat LPJ sudah disubmit untuk pembatalan. Menu LPJ tersembunyi bila seluruh aksinya tidak tersedia. Jangan mengaktifkan kembali Import dari Penggunaan Budget yang sengaja disembunyikan.
- Pertahankan instance/nama aksi, handler, form, konfirmasi, callback, kondisi fase/role/visible/hidden/disabled, tooltip, URL/filter dan tab baru. Grup anak yang sudah ada harus mempertahankan kondisi aksesnya sendiri. Menu yang seluruh isinya tersembunyi tidak boleh tampil; menu bukan pengganti otorisasi server.
- Gunakan [tema header halaman](resources/views/filament/components/page-header-actions-theme.blade.php) dari AdminPanelProvider untuk pembungkusan judul, tombol dan label dropdown. Jangan mengecilkan font, memotong label penting, memaksa semua tombol tetap satu baris, atau mengubah vendor. CSS hanya berlaku pada header halaman browser, tidak pada tabel/form/PDF/Excel; warna mengikuti komponen tema Filament.
- Rujuk [PageHeaderActionsPresentationTest](tests/Feature/Tables/PageHeaderActionsPresentationTest.php). Verifikasi konfigurasi halaman asli, registrasi aksi bernama melalui lifecycle Filament, render/form/handler Livewire, kondisi akses serta URL dan parameter. Test pencarian aksi memakai registri aksi atau `getFlatActions()` ketika menemukan grup; jangan melonggarkan assertion bisnis. Jalankan baseline, targeted test dan full suite sesuai Bagian 1, telusuri seluruh kanal hilir terkait dan uji browser terang/gelap, layar sempit, keyboard serta label panjang. Nyatakan apakah browser memakai fixture atau halaman terautentikasi.

---

## 6. Standar Penampilan Jadwal & Format Tanggal Berdasarkan Status Frekuensi

Untuk menjaga konsistensi tampilan tanggal pelaksanaan event di seluruh panel Filament, tabel resource, modal drill-down scorecard/dashboard, widget, formulir pemilihan event (Cash In/Defisit), dan cetakan dokumen, aplikasi menerapkan aturan sentralisasi format jadwal via [`App\Enums\StatusFrekuensi`](app/Enums/StatusFrekuensi.php) dan [`App\Utils\Event\DisplayJadwalPelaksanaan`](app/Utils/Event/DisplayJadwalPelaksanaan.php).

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
  - **WAJIB** mengelompokkan ke record pertama (`LIMIT 1 via subquery ORDER BY tanggal_mulai ASC, id ASC`) sebagaimana diatur dalam Bagian 6.E.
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

Saat membangun query dropdown pemilihan event (seperti pada [`EventTargetPickerHelper::modifyEventQuery`](app/Utils/Budget/EventTargetPickerHelper.php)) atau tabel monitoring scorecard:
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

### F. Filter Rentang Kalender API (Irisan per Occurrence)

- Daftar API kalender **WAJIB** memilih occurrence yang beririsan dengan rentang request secara inklusif: bila `start_date` tersedia, `tanggal_selesai >= start_date`; bila `end_date` tersedia, `tanggal_mulai <= end_date`. Jika keduanya tersedia, kedua kondisi berlaku. Jangan hanya memfilter tanggal mulai di dalam rentang.
- Evaluasi tanggal pada masing-masing occurrence, bukan rentang agregat induk. Event 28 Oktober–3 November tetap tampil pada kalender November; payload mempertahankan tanggal asli tanpa dipotong ke batas request.
- Tanpa batas tanggal, pertahankan perilaku daftar yang berlaku. Tanggal null tidak boleh diganti dengan hari ini atau tanggal buatan; pada filter batas awal saja, tanggal mulai tetap wajib tersedia agar tidak terjadi `Carbon::parse(null)`.
- Pertahankan ACL unit/PIC, filter peserta, role dan tahun. Terapkan konsisten pada kedua endpoint daftar serta invalidasi/versi cache terkait; uji batas inklusif, lintas bulan, satu batas, tanggal null dan isolasi akses. Rincian: [laporan rentang kalender](docs/reports-investigations/2026-10-21-perbaikan-pola-4-rentang-kalender.md).

---

## 7. Standar Scorecard Dashboard & Drill-down Modal

Aplikasi menerapkan sistem metrik eksekutif dan operasional terpadu pada halaman utama Dashboard:

1. **Sentralisasi Logika Kalkulasi & Detail**:
   - Nilai metrik kartu dihitung via [`ScorecardCalculator::getScorecardStats()`](app/Utils/Scorecard/ScorecardCalculator.php) dengan caching TTL terkontrol via `CacheStd`.
   - Data rincian modal dihitung secara live via [`ScorecardDetailHelper::getDetailData($key)`](app/Utils/Scorecard/ScorecardDetailHelper.php).
2. **Preparation, Pembayaran & Serapan Budget**:
   - Ikuti [aturan fase anggaran](docs/alur-phase/budget_phase.md). Metrik anggaran **Pelaksanaan (Execution)** tidak ditampilkan di Dashboard Anggaran; fase operasional Pelaksanaan beserta tugas dan gate menuju LPJ tetap berlaku.
   - Preparation memakai basis campuran: Cash mengikuti proporsi pengambilan, non-Cash mengikuti rincian pengajuan sesuai filter Approved Preparation, dan honor mencakup seluruh pengajuan selain `DIREJECT_FINANCE`, termasuk yang masih menunggu persetujuan. Toggle Approved Preparation hanya mengatur pencairan operasional; Reporting/honor mengikuti aturan fase masing-masing. **DILARANG** menyebut total Preparation sebagai seluruh dana sudah dibayar atau seluruh honor disetujui.
   - Gunakan judul **Total Cash Diambil & Pengajuan Non-Cash/Honor (Preparation)**. Serapan Pencairan tetap **Preparation / Planning × 100%**; rasio tersebut membandingkan nominal fase, bukan jumlah transaksi/LPJ selesai. Penanganan penyebut nol mengikuti kontrak helper yang berlaku, tanpa fallback baru.
   - Informasi pembayaran operasional dipisahkan melalui `BudgetPhaseCalculator::getRecordedDisbursements()`: **Cash Sudah Diambil (Non-Honor)** memakai proporsi pengambilan atas rincian Approved Finance; **Sudah Ditransfer (Catatan Finance, Non-Honor)** memakai rincian Transfer PIC/Langsung Approved Finance dengan tanggal pembayaran Finance terisi. Bukti transfer tidak diwajibkan untuk metrik tersebut; catatan Finance bukan verifikasi mutasi bank.
   - Angka pembayaran mengikuti cakupan event/unit/tahun/approval project/sumber dana yang sama, tetap mensyaratkan Approved Finance terlepas dari toggle Approved Preparation, tidak mencakup honor, dan tidak dijumlahkan kembali ke total Preparation atau mengubah serapan/rekonsiliasi. Pertahankan paritas kartu, modal, rekap web, PDF dan Excel. Rincian: [laporan Preparation dan pembayaran](docs/reports-investigations/2026-10-22-investigasi-judul-scorecard-preparation.md).
3. **Interaktivitas Modal Drill-Down**:
   - Seluruh kartu stat scorecard menggunakan `x-on:click="$wire.mountAction('viewScorecardDetail', { key: '...', heading: '...' })"` untuk membuka modal analitis tanpa benturan expression Livewire 3.
   - Setiap modal menyertakan KPI summary cards, breakdown tabel per kategori/item, badge status, jadwal pelaksanaan berbasis frekuensi, serta tombol CTA link ke Resource terkait.
4. **Approved Planning Berbasis Proposal**:
   - Saat `strict_planning` aktif, nominal Planning hanya berasal dari event dengan proposal berstatus final `StatusApprovalProposal::readyForPersiapan()` melalui `BudgetPhaseCalculator::approvedPlanningEventIds()`. Approval project atau snapshot Design bukan pengganti approval proposal; jangan memperluas daftar status secara sepihak.
   - Saat toggle nonaktif, seluruh Planning sesuai filter dihitung tanpa syarat proposal. Toggle hanya menyaring nominal Planning, bukan Design/Preparation/Reporting atau menghilangkan event yang masih diperlukan fase lain. Pertahankan filter tahun, unit, approval project dan sumber dana pada kartu, grafik, monitoring, modal dan rekap web/PDF/Excel. Uji perpindahan nonaktif → aktif → nonaktif serta proposal kosong/pending/rejected. Rincian: [laporan Approved Planning](docs/reports-investigations/2026-10-21-perbaikan-approved-planning-proposal.md).
5. **Pemisahan Design/Planning & Rekonsiliasi Sumber**:
   - Design memakai snapshot `update_anggaran_program_kerja` per event dan kelompok **BOS/non-BOS**, termasuk pos yang sudah dihapus dari Planning; kategori/sumber mengikuti snapshot asli. Jika kelompok sumber tersebut belum memiliki snapshot, gunakan pos Design aktif (`input_phase` bukan Planning, termasuk null) sesuai kontrak bisnis yang sudah disetujui. Ini aturan sumber yang berlaku, bukan izin menambahkan fallback baru. Planning selalu berasal dari anggaran aktif `anggaran_program_kerja`.
   - SPP berarti seluruh non-BOS, termasuk sumber yang belum diisi. Total memakai empat sel yang tidak beririsan: **investasi/non-investasi × BOS/non-BOS**. BOS pada project investasi dihitung satu kali; duplikasi relasi kategori tidak boleh menggandakan nominal. Jangan menggabungkan dataset snapshot ke baris aktif sehingga mengubah sumber Design atau menggandakan Planning.
   - Ringkasan header/footer wajib mengikuti query tabel setelah filter, pencarian, tahun dan akses diterapkan. Jelaskan fase dan cakupan angka; jangan menyamakan total berlabel Design dengan Planning. Pertahankan presisi nominal tersimpan dan angka numerik Excel; pembulatan tampilan maksimal dua desimal dan selisih pembulatan bukan transaksi tambahan. Rincian: [laporan keselarasan budget](docs/reports-investigations/2026-10-21-perbaikan-keselarasan-budget-lintas-halaman.md).
6. **Kalkulasi Grafik & Status Loading Dashboard**:
   - Gunakan satu hasil kalkulasi yang sama untuk judul dan series/options dalam lifecycle widget. Hasil wajib diperbarui pada request/refresh atau perubahan konteks filter, role, unit dan tahun yang relevan; jangan menambahkan cache lintas request untuk menyembunyikan biaya query tanpa analisis dan invalidasi yang jelas.
   - Status loading wajib melacak request aktif serta kesiapan grafik; penyelesaian request lama tidak boleh mengakhiri indikator request yang lebih baru. Tampilkan kegagalan/retry secara jelas, jangan menelan error, dan bersihkan listener saat navigasi. Pertahankan aksesibilitas (`aria-busy`, reduced motion, timer tidak diumumkan berulang) serta tema terang/gelap dan layar sempit.
   - Loading selesai hanya menyatakan pekerjaan aktif selesai, bukan seluruh widget lazy di luar viewport sudah dimuat. Bedakan pengukuran fixture/jumlah query dari waktu halaman terautentikasi; jangan mengklaim perbaikan waktu produksi dari benchmark fixture. Uji lifecycle Livewire, pembaruan data/filter serta JavaScript untuk request bersamaan, event grafik, kegagalan/retry dan cleanup. Rincian: [laporan loading dashboard](docs/reports-investigations/2026-10-21-perbaikan-pola-6-loading-dashboard-budget.md).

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
   - Daftarkan ikon dan badge untuk peran tersebut di [`resources/views/livewire/topbar/role-switcher-dropdown.blade.php`](resources/views/livewire/topbar/role-switcher-dropdown.blade.php).
   - Jika role tersebut relevan untuk diuji coba oleh Super Admin, tambahkan chip simulasi cepat pada tab Super Admin.
2. **Hak Switcher Tahun Pelajaran**:
   - Jika role baru bersifat manajerial (dapat mengelola lintas tahun pelajaran), daftarkan ke dalam daftar peran yang diizinkan di [`TahunPelajaranSwitcher::canUserAccessSwitcher()`](app/Livewire/Topbar/TahunPelajaranSwitcher.php) dan [`TahunPelajaran::currentId()`](app/Models/TahunPelajaran.php).
3. **Aturan Query Scoping di `QueryUtils`**:
   - Evaluasi bagaimana role baru berinteraksi dengan isolasi data di [`QueryUtils::applyAccessControl()`](app/Utils/Database/QueryUtils.php):
     - Apakah role memiliki hak lintas organisasi (seperti `SUPER_ADMIN`, `PLH`, `KEUANGAN`, `YAYASAN`)?
     - Apakah role memiliki batasan personal (seperti `PIC`)? Jika iya, pastikan saat mode **Semua Peran (Gabungan)**, keberadaan role manajerial (seperti `KEPALA_UNIT` atau `UNIT`) tidak tertindih oleh restriksi PIC.

### C. Aturan saat Membuat Menu Navigasi & Tombol Aksi Berbasis Role
1. **Registrasi Menu Navigasi (`shouldRegisterNavigation` & `canAccess`)**:
   - **WAJIB** mendefinisikan daftar role yang diizinkan secara eksplisit menggunakan `$user->hasRole([...])`.
   - **DILARANG KERAS** menggunakan fallback longgar seperti `return true;` di akhir method jika menu tersebut dirancang khusus untuk role tertentu (misal: hanya Kepala Unit).
2. **Visibilitas Tombol Aksi (`Action::visible`, Table Actions, Form Actions)**:
   - Gunakan `->visible(fn() => $user->hasRole('NAMA_ROLE'))`.
   - `visible()`, `disabled()`, dan menu navigasi hanya mengatur antarmuka; semuanya **bukan pengganti otorisasi server**.
   - **DILARANG** melakukan query manual ke tabel `model_has_roles` atau memanggil `$user->roles()` langsung untuk mengecek visibilitas tombol di antarmuka pengguna, karena akan merusak pengalaman pengguna saat beralih peran.
3. **Keamanan Mode "Semua Peran (Gabungan)"**:
   - Pastikan setiap tombol dan menu yang dibuat tetap aman dan tidak saling bentrok saat pengguna berada dalam mode gabungan (ketika seluruh peran yang dimiliki aktif bersamaan).
   - Seluruh mutasi status wajib dikawal oleh state machine (contoh: [`ProgramKerjaStatusUpdater`](app/Services/ProgramKerjaStatusUpdater.php)) dan pengecekan organisasi (`id_organization`).
4. **Otorisasi Ulang pada Handler Mutasi**:
   - Setiap handler mutasi (Filament/Livewire action, endpoint, bulk action, dan operasi ekspor yang mengubah data) **WAJIB** memeriksa pengguna terautentikasi, peran aktif, akses organisasi, serta izin operasi/status record sebelum menulis data atau menjadwalkan efek samping. Gunakan policy/gate/service otorisasi terpusat yang sesuai; jangan hanya mengandalkan kondisi saat tombol dirender.
   - Ambil record dari server melalui scope akses yang berlaku. ID record, unit, status, dan parameter dari properti publik Livewire atau request bukan bukti otorisasi. Untuk bulk action, validasi setiap record; jangan mengotorisasi seluruh batch hanya dari record pertama.
   - Jika pengguna tidak berhak, hentikan aksi dengan respons penolakan otorisasi yang eksplisit (misalnya `AuthorizationException`/HTTP 403), tanpa mutasi data atau pengiriman job/notifikasi bisnis. Perubahan status tetap harus mengikuti state machine pada saat eksekusi.
   - Tambahkan test pemanggilan handler secara langsung atau request Livewire/HTTP yang melewati visibilitas UI: pengguna tanpa hak, lintas unit, perubahan peran aktif, dan status record tidak sah wajib ditolak tanpa perubahan data atau efek samping; sertakan skenario pengguna berhak yang berhasil.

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
  - Gunakan factory atau atribut yang diizinkan model untuk fixture jika memungkinkan. Jangan mewajibkan `Model::unguard()` secara global pada `beforeEach()`.
  - Jika fixture memang membutuhkan bypass mass assignment, batasi dengan `Model::unguarded(function () { /* pembuatan fixture */ });`. Callback tersebut memulihkan state sebelumnya, termasuk jika terjadi exception. Eksekusi kode aplikasi yang sedang diuji harus berada di luar callback agar proteksi mass assignment tetap diuji.
  - Untuk setup lama yang harus mengubah state secara manual, simpan `Model::isUnguarded()` sebelum perubahan dan pulihkan dengan `Model::unguard($stateSebelumnya)` dalam `finally`/teardown yang tetap berjalan ketika test gagal. Jangan selalu memanggil `reguard()` tanpa mengetahui state awal, dan jangan menelan exception dari fixture.
  - Untuk Unit Test yang membutuhkan model query mandiri, inisialisasi schema yang dibutuhkan via `Schema::create` di `beforeEach()`.
  - Jika menguji model kegiatan/event dengan relasi jadwal, sertakan inisialisasi tabel `tanggal_frekuensi_pelaksanaan_projects` dan `bi_weekly_dates`.
  - **Integritas Skema Test vs Skema Fisik Produksi (Anti-Kolom Fiktif)**:
    - **DILARANG KERAS** menambahkan kolom fiktif atau menebak atribut tambahan pada `Schema::create` di file test yang sebenarnya tidak ada di file migration MySQL produksi (contoh keliru: mendefinisikan `id_tanggal_frekuensi_pelaksanaan_project` pada mock `realisasi_anggarans`).
    - Penambahan kolom buatan pada SQLite in-memory akan menyebabkan test lolos secara semu (*false positive*) dan menyamarkan bug fatal *SQL 1054 Unknown column* saat dijalankan di server produksi.
    - Skema test wajib menjaga nama tabel/kolom, key relasi, nullability, serta makna tipe dan constraint yang relevan dengan perilaku yang diuji sesuai migration/schema yang berlaku. Fixture minimal boleh hanya membuat tabel/kolom yang dibutuhkan, tetapi tidak boleh menambah kolom fiktif atau menghilangkan constraint yang menentukan hasil test.
    - SQLite dan MySQL tidak diwajibkan memakai DDL identik. Setiap adaptasi tipe/constraint atau fitur engine harus didokumentasikan pada setup test beserta batas verifikasinya; jangan menganggap SQLite membuktikan kesetaraan perilaku MySQL.
    - Untuk perubahan yang bergantung pada fitur khusus MySQL (misalnya collation, JSON SQL, locking, atau fungsi SQL khusus), wajib verifikasi pada database MySQL test yang terisolasi, bukan database produksi. Jika lingkungan itu tidak tersedia, laporkan blocker dan jangan mengklaim kompatibilitas MySQL telah teruji.
- **Model Events & Activity Log**:
  - Gunakan `Model::withoutEvents(...)` jika model memicu observer audit log (`activity_log`) yang tidak relevan dengan unit test yang sedang diuji.
- **Waktu & Carbon**:
  - Selalu gunakan `Carbon::setTestNow('YYYY-MM-DD HH:MM:SS')` saat menguji alur approval, SLA deadline, atau expiry gate, dan kembalikan dengan `Carbon::setTestNow()` di akhir test.

---

## 10. Standar Integritas Query, Eloquent Accessor & Filament Reactive Closures

Untuk mencegah error SQL runtime (seperti *1054 Unknown column in field list*) saat melakukan optimasi performa query:

1. **Aturan Eloquent Accessor vs Kolom Database Fisik**:
   - **DILARANG KERAS** memakai nama atribut virtual yang tidak memiliki kolom fisik pada operasi SQL seperti `select()`, `where()`, `orderBy()`, atau `pluck()` yang diteruskan ke SQL tanpa ekspresi/alias SQL yang sah. Keberadaan accessor sendiri tidak berarti atribut tersebut virtual: accessor juga dapat mentransformasi kolom fisik yang memang ada.
   - Query Builder mengeksekusi langsung perintah SQL ke database (`SELECT nama_kolom FROM ...`). Jika nama atribut tersebut bukan kolom fisik di tabel database, database (terutama MySQL) akan melempar fatal error *Unknown column in field list*.
   - Query terhadap kolom fisik tetap sah walaupun model memiliki accessor dengan nama yang sama. Filter/sort SQL bekerja pada nilai database, bukan hasil transformasi accessor PHP. Jika membutuhkan hasil accessor, muat model dan evaluasi pada Collection; jangan mengandalkan perilaku `pluck()` Eloquent sebagai bukti bahwa SQL dapat mengakses atribut virtual.
     ```php
     // SALAH jika outputKunci murni accessor tanpa kolom fisik/ekspresi SQL:
     Model::where(...)->pluck('outputKunci', 'id')->toArray();

     // BENAR (evaluasi aman via Collection setelah data model dimuat):
     Model::where(...)->get()->pluck('outputKunci', 'id')->toArray();
     ```
   - Sebelum menyederhanakan suatu query dengan membuang `->get()`, AI **WAJIB** memeriksa migration/schema yang berlaku untuk memastikan kolom fisik tersedia, serta model untuk membedakan kolom dari accessor. Definisi model saja tidak membuktikan keberadaan kolom; ikuti SOP Bagian 10.4.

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
     1. **Identifikasi Tabel dan Relasi pada Model**: Buka model target (misal: [`RealisasiAnggaran.php`](app/Models/RealisasiAnggaran.php)) untuk memeriksa nama tabel, koneksi, key relasi, cast, dan accessor. Gunakan `$fillable` sebagai petunjuk atribut mass assignment, bukan daftar kolom fisik.
     2. **Validasi dari Migration/Schema yang Berlaku**: Telusuri `database/migrations/` dan schema dump jika tersedia, termasuk perubahan lanjutan terhadap tabel/kolom. Konfirmasi nama kolom serta key yang dipakai query terhadap definisi schema tersebut. Bedakan kolom foreign key dari constraint foreign key; keberadaan kolom tidak otomatis membuktikan constraint ada.
     3. **Tangani Schema yang Tidak Dapat Dibuktikan atau Berbeda**: Jika tabel berasal dari sistem eksternal, riwayat migration tidak lengkap, atau ada indikasi schema drift, lakukan inspeksi schema secara read-only pada koneksi yang relevan jika akses tersedia dan diizinkan. Jangan mengklaim migration membuktikan kondisi database yang sedang berjalan; jika bukti belum tersedia, laporkan keterbatasannya dan jangan menebak nama kolom atau mengubah schema untuk membuat asumsi lolos.
     4. **Review Query pada Closure Reaktif**: Seluruh query di dalam badge tab, dropdown options, conditional visibility, dan action form/table wajib menggunakan nama kolom fisik yang telah terverifikasi. Catat sumber verifikasi dan jalankan test yang mengeksekusi closure terkait sesuai Bagian 1.B.3.

5. **Standar Typehint Closure Filament Table Summarizer (`Summarizer::using`)**:
   - Pada closure `Summarizer::make()->using(...)` di tabel Filament, parameter `$query` yang di-*inject* oleh engine Filament adalah instans dari **`\Illuminate\Database\Query\Builder`** (base query builder), **BUKAN** `\Illuminate\Database\Eloquent\Builder`.
   - Jika closure ditulis dengan `using(function (Builder $query) { ... })` sementara file tersebut meng-import `use Illuminate\Database\Eloquent\Builder;`, PHP runtime akan melempar fatal error saat view render baris ringkasan tabel (`summary/row.blade.php`):
     ```
     TypeError: Argument #1 ($query) must be of type Illuminate\Database\Eloquent\Builder, Illuminate\Database\Query\Builder given
     ```
   - **ATURAN**: Selalu gunakan typehint eksplisit **`\Illuminate\Database\Query\Builder $query`** pada method `using()` milik `Summarizer`.

6. **Memoization Model Eloquent**:
   - **WAJIB membaca dan menerapkan** [rincian memoization](docs/alur-phase/pedoman-agent-contoh-teknis.md#memoization-eloquent) sebelum menambah cache/properti sementara pada model.
   - Deklarasikan properti cache secara eksplisit agar tidak masuk ke atribut SQL; jangan menugaskan properti dinamis yang dianggap kolom oleh Eloquent.
   - Terapkan sanitasi helper dan hook/action penyimpanan sesuai rincian. Uji helper diikuti `save()`/`update()` dan pastikan atribut cache tidak masuk ke `getAttributes()` atau payload duplikasi.
7. **Optimasi Query & Cache Dalam Request**:
   - Gunakan [ReadQueryContext](app/Utils/Database/ReadQueryContext.php) untuk pemakaian ulang metadata/resolusi baca yang sesuai kontraknya. Isolasi berdasarkan request, koneksi/database dan identitas PDO; pergantian request tidak boleh memakai hasil request sebelumnya. Pemeriksaan role dan override sesi tetap dievaluasi sesuai konteks aktif.
   - Pertahankan invalidasi nilai setelah query tulis, metadata dan nilai setelah DDL, serta keduanya setelah commit/rollback. Sertakan jalur penghapusan catalog SQLite pada test bila relevan. Cache tidak boleh membuat data/schema lama tetap terbaca setelah mutasi atau perubahan koneksi.
   - Untuk kalkulasi fase per record gunakan penyimpanan di luar atribut model seperti `WeakMap`, dengan reset ketika konteks widget berubah. Jangan menambahkan atribut SQL buatan atau melanggar aturan memoization Bagian 10.6.
   - Saat membuka rincian modal, jangan membangun ulang statistik kartu yang tidak diperlukan. Muat dependensi sesuai metrik dan gunakan agregasi bersama/batch bila hasilnya setara; pertahankan ACL, filter, presisi dan data terbaru pada request rincian. Buktikan pengurangan query disertai paritas hasil dan pengujian invalidasi, bukan sekadar memindahkan biaya atau melemahkan assertion. Rincian: [laporan optimasi query](docs/reports-investigations/2026-10-21-perbaikan-query-dashboard-budget-dan-drilldown.md).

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

     // BENAR: kedua ID wajib tersedia sebelum dibandingkan secara ketat.
     $employeeId = auth()->user()?->employee?->id;
     $ownerEmployeeId = $record?->id_employee;

     if ($employeeId !== null && $ownerEmployeeId !== null && $employeeId === $ownerEmployeeId)
     ```
   - Nullsafe hanya mencegah error akses properti; `null == null` bukan bukti kepemilikan. Pastikan tipe kedua ID konsisten melalui cast model sebelum perbandingan ketat.
   - Dalam method `isReadOnly()`, tolak perubahan jika pengguna atau owner record tidak tersedia, lalu evaluasi hak Super Admin dan kepemilikan:
     ```php
     public function isReadOnly(): bool
     {
         $user = auth()->user();
         $owner = $this->getOwnerRecord();
         if ($user === null || $owner === null) {
             return true;
         }

         if ($user->hasRole('SUPER_ADMIN')) {
             return false;
         }

         $employeeId = $user?->employee?->id;
         $ownerEmployeeId = $owner?->id_employee;

         return $employeeId === null
             || $ownerEmployeeId === null
             || $employeeId !== $ownerEmployeeId;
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
1. **Validasi Operand Sebelum Kalkulasi**:
   - Data wajib yang `null`, kosong, atau bukan angka harus menghentikan kalkulasi dengan error eksplisit. **DILARANG** mengganti faktor yang hilang dengan `1` atau harga yang hilang dengan `0` untuk membuat kalkulasi tetap berjalan.
   - Nilai `0` yang diisi secara sah berbeda dari data yang hilang. Validitas nol, nilai negatif, rentang, dan presisi mengikuti aturan bisnis masing-masing kolom; jangan memakai `empty()` untuk menentukan apakah nominal tersedia.
   - Contoh berikut memvalidasi ketersediaan dan bentuk numerik operand; validasi rentang dan presisi tetap wajib sesuai modul:
     ```php
     foreach (['q1_kuantitas', 'q2_frekuensi', 'q3_volume', 'harga_satuan'] as $field) {
         $value = $model?->getAttribute($field);

         if ($value === null || ! is_numeric($value)) {
             throw new \DomainException("Operand anggaran tidak lengkap atau tidak numerik: {$field}");
         }
     }

     // Setelah validasi, gunakan mekanisme kalkulasi dan presisi resmi modul.
     ```
2. **Agregasi Database Query**:
   - Jangan menyamakan `sum()`, `avg()`, dan `value()`: jumlah himpunan kosong dapat bernilai nol sesuai kontrak agregasi, sedangkan rata-rata tanpa data atau pencarian nilai yang tidak ditemukan tidak otomatis berarti nol.
   - **DILARANG** memakai `?? 0` atau casting numerik untuk menyembunyikan nilai wajib yang hilang. `SUM` juga dapat mengabaikan operand `NULL`; hasil total saja tidak membuktikan bahwa seluruh data lengkap.
   - Pastikan kelengkapan data wajib dan scope query sebelum agregasi. Pertahankan status tidak tersedia atau hentikan proses jika kontrak mewajibkan data ada.
3. **Default Domain dan Nilai Tampilan Opsional**:
   - Default yang sudah ditetapkan secara eksplisit dalam aturan bisnis dan dokumentasi modul boleh digunakan pada tahap yang ditentukan oleh kontrak tersebut. Ketentuan ini bukan izin menetapkan default baru atau memperbaiki data historis dengan tebakan.
   - Placeholder untuk data tampilan opsional (misalnya `'-'`) tidak boleh dipakai sebagai nilai perhitungan atau disimpan sebagai pengganti data wajib.
   - Default/fallback baru yang mengubah makna data tetap mengikuti prosedur persetujuan Bagian 13.C.

### D. Penanganan Backed Enum (`tryFrom` vs `from`)
1. **Validasi Tipe dan Domain Sebelum Resolusi Enum**:
   - `from()` melempar `ValueError` untuk backing value yang tidak terdaftar; tipe input yang tidak sesuai juga dapat memicu `TypeError`. `tryFrom()` bukan pengganti validasi tipe dan tidak menjadikan input `null` aman secara otomatis.
   - **DILARANG** melakukan casting `(int)` pada status mentah sebelum validasi: `null`, string kosong, teks nonnumerik, boolean, atau pecahan dapat berubah menjadi nilai status lain yang sah.
   - Contoh untuk `StatusApprovalProposal` (backed enum integer): terima instance enum yang tepat, integer case yang sah, atau string persis representasi desimal case tersebut (misalnya `'0'`). Nilai lain wajib ditolak; tidak ada trimming, pembulatan, atau default status:
     ```php
     // Import di tingkat file: use App\Enums\StatusApprovalProposal;
     $rawStatus = $record?->status_approval;
     $status = null;

     if ($rawStatus instanceof StatusApprovalProposal) {
         $status = $rawStatus;
     } elseif (is_int($rawStatus)) {
         $status = StatusApprovalProposal::tryFrom($rawStatus);
     } elseif (is_string($rawStatus)) {
         foreach (StatusApprovalProposal::cases() as $case) {
             if ($rawStatus === (string) $case->value) {
                 $status = $case;
                 break;
             }
         }
     }

     if ($status === null) {
         throw new \DomainException('Status approval wajib tersedia dan sesuai enum.');
     }
     ```
   - Contoh ini untuk status wajib. Jika suatu field memang nullable menurut kontrak bisnis, tangani `null` secara eksplisit sebagai belum diisi; jangan mengubahnya menjadi case `0`. Enum dengan backing string harus divalidasi terhadap nilai string case-nya tanpa casting integer.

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

**WAJIB membaca dan menerapkan** [pola dan contoh lengkap](docs/alur-phase/pedoman-agent-contoh-teknis.md#12-standar-preservasi-filter-tabel-filament-anti-filter-reset-policy) saat mengubah tab, refresh tabel, impor, atau background sync. Ketentuan rincinya tetap wajib; aturan inti:

### A. Refresh Tanpa Menghapus Filter
- Jangan memakai `resetTable()` hanya untuk refresh record atau perpindahan tab.
- Guard manipulasi tabel dengan `isset($this->table)`; bersihkan seleksi, reset pagination jika relevan, dan flush cache record tanpa menghapus filter.

### B. Perpindahan Tab dan Sinkronisasi
- Berlaku untuk pergantian tab, completion background sync, dan impor/bulk action.
- Gunakan closure query untuk tab dinamis. Tolak tab tidak valid meski properti Livewire dimodifikasi langsung; jangan bypass filter status.

### C. Pola Implementasi
- Saat konfigurasi tabel perlu di-boot ulang, simpan dan pulihkan filter serta isi form filternya sesuai contoh lengkap.
- Gunakan handler `selectTab()` dan `wire:key` per tab sesuai pola dokumen pendukung. Setelah sync, refresh data dengan filter tetap utuh.

### D. Lifecycle Tabel
- Test guard sebelum boot tidak menggantikan test dengan tabel aktif.

### E. Persistensi Sesi
- Gunakan `persistFiltersInSession()` bila filter harus bertahan saat refresh browser atau navigasi kembali.

### F. Pengujian Wajib
- Boot tabel secara eksplisit atau gunakan Livewire; uji filter, perubahan query tab, dan handler penyelesaian sync jika halaman memilikinya.
- Uji tab kosong/tidak dikenal serta fixture record cocok/tidak cocok untuk membuktikan hasil query/render, bukan hanya state filter. Ikuti prasyarat dan batas contoh pada dokumen pendukung.

---

## 13. Standar Larangan Fallback Diam-diam (Strict Zero-Fallback Policy)

Aplikasi ini mengelola data finansial, anggaran sekolah, dan administrasi operasional yayasan yang membutuhkan presisi tinggi. Oleh karena itu, sistem menerapkan **kebijakan nol toleransi terhadap fallback diam-diam**:

### A. Definisi & Larangan Mutlak (Zero Silent Fallback)
1. **DILARANG KERAS** menuliskan logika fallback sepihak, default palsu (*pseudo-defaults*), atau penanganan bisu (*silent suppression*) saat suatu data, model, relasi, parameter, atau konfigurasi bernilai `null`, kosong, atau tidak valid.
   - Bedakan fallback yang menutupi data wajib hilang dari default domain yang sudah terdokumentasi, hasil agregasi himpunan kosong yang sah, dan placeholder tampilan opsional (Bagian 11.C). Ketiganya hanya boleh mengikuti kontrak yang sudah ditetapkan; tidak boleh mengubah data hilang menjadi data finansial yang tampak valid.
2. **Bentuk-Bentuk Fallback yang Dilarang Keras**:
   - **First Record Fallback**: Mengambil sembarang record pertama jika record target tidak ditemukan (contoh: `Organization::first()`, `TahunPelajaran::first()`, atau `$user->organizations->first()`). Jika unit/organisasi pengguna tidak ada, sistem tidak boleh menebak atau memilihkan unit secara acak.
   - **Silent Filter Bypass**: Menghilangkan filter atau menjalankan query tanpa batas jika parameter filter yang dikirim kosong atau tidak dikenali, tanpa memberitahu pengguna.
   - **Permissive Gate / Loose Return**: Mengizinkan operasi (`return true` atau respons allow) ketika syarat otorisasi belum terpenuhi atau tidak dapat dibuktikan. **Penolakan akses** (`return false`/respons deny pada policy, atau `return true` pada `isReadOnly()`) adalah perilaku fail-closed yang sah, bukan fallback terlarang. Makna nilai balik harus mengikuti kontrak method.
   - **Menyamarkan Kegagalan Teknis sebagai Penolakan Biasa**: Error query, konfigurasi, atau layanan otorisasi tidak boleh ditelan lalu diubah menjadi hasil bisnis biasa. Tetap tolak operasi dan propagasikan atau laporkan error melalui mekanisme exception/logging yang berlaku; jangan menganggap penolakan akses saja membuktikan evaluasi izin berhasil.
   - **Dummy Value Defaulting**: Memasukkan nominal `0`, status default semu, atau ID dummy untuk menutupi foreign key/relasi yang hilang atau kalkulasi yang gagal.
   - **Silent Exception Swallowing**: Membungkus blok kode dengan `try { ... } catch (\Throwable $e) {}` kosong yang menelan error tanpa melempar exception atau mencatat log kesalahan.

### B. Alasan Mengapa Fallback Diam-diam Sangat Berbahaya
- **Menyembunyikan Akar Masalah (*Masking Root Cause*)**: Fallback membuat bug tampak seolah-olah "berjalan normal", menyamarkan kesalahan konfigurasi data atau kegagalan query.
- **Data Korup & Efek Domino**: Data dengan fallback palsu akan tersimpan ke database, mencemari jurnal akuntansi, merusak laporan pertanggungjawaban (LPJ), dan sangat sulit dilacak di kemudian hari.
- **Ilusi Keamanan (*False Confidence*)**: Pengembang dan pengguna merasa fitur telah selesai dan aman, padahal sistem bekerja di atas data fiktif atau data unit lain.

### C. Prosedur Wajib: Persetujuan Pengguna Sebelum Menerapkan Fallback
Penolakan akses sesuai kontrak policy/gate tidak memerlukan persetujuan fallback. Prosedur berikut berlaku untuk mekanisme pengganti yang mengubah makna data atau melanjutkan proses saat data wajib tidak tersedia.
Jika dalam situasi yang sangat spesifik dan mendesak AI Agent atau pengembang menilai bahwa mekanisme fallback **benar-benar dibutuhkan** (misalnya: penanganan data historis warisan/legacy yang belum memiliki foreign key lengkap, atau masa transisi migrasi data):
1. **Dilarang Mengambil Keputusan Sendiri**: AI **WAJIB BERHENTI** dan meminta persetujuan eksplisit dari pengguna terlebih dahulu sebelum menuliskan kode fallback tersebut.
2. **Format Pengajuan Persetujuan Fallback**:
   - Jelaskan anomali/ketiadaan data yang ditemukan.
   - Jelaskan risiko jika fallback diterapkan vs jika sistem melempar error (*fail-fast*).
   - Berikan opsi fallback yang diusulkan dan tunggu respon user:
     > *"Ditemukan data X yang bernilai null pada kondisi Y. Apakah disetujui untuk menerapkan fallback ke Z, atau sistem harus melempar exception / menghentikan proses?"*
3. **Penerapan Hanya dengan Izin**: Kode fallback hanya boleh ditulis jika pengguna secara eksplisit membalas setuju.

### D. Pola yang Benar: Fail Fast, Explicit Exception & User Alert
- Jika data esensial tidak ditemukan: lemparkan exception yang eksplisit (`ModelNotFoundException`, `InvalidArgumentException`, atau `DomainException`).
- Di antarmuka Filament/Livewire: tampilkan `Notification::make()->danger()->title('Data Tidak Valid / Tidak Ditemukan')->send()` dan hentikan aksi form/tabel, bukan melanjutkan proses dengan data tebakan.

---

## 14. Standar Analisis Dampak Menyeluruh Hulu ke Hilir (End-to-End Upstream-to-Downstream Verification)

Dalam ekosistem aplikasi enterprise berbasis web, sebuah fungsionalitas **tidak pernah hanya hidup di layar tampilan (view/browser)**. Setiap perubahan kode wajib ditelusuri dan diuji dari titik paling hulu sampai ke seluruh titik hilir.

### A. Studi Kasus Riil: Tragedi Presentasi Filter Cetak vs Ekspor
> [!CAUTION]
> **Peringatan Keras (The Presentation Disaster Trap)**:
> Pernah terjadi insiden fatal di mana pengembang menambahkan filter baru pada halaman cetak/monitoring. Di tampilan web (Blade/Livewire view), filter berhasil memfilter data dengan sempurna. Pengembang merasa pekerjaan telah selesai tanpa memeriksa saluran hilirnya.
> Ketika presentasi langsung berlangsung di hadapan jajaran pimpinan/direksi/boss besar, tombol **"Export PDF"** dan **"Export Excel"** ditekan untuk menunjukkan laporan resmi. Ternyata, dokumen PDF dan Excel yang diunduh mencetak seluruh data mentah tanpa filter sama sekali! Insiden ini mempermalukan tim di depan pimpinan, memicu kepanikan, dan merusak kredibilitas sistem secara menyeluruh.

### B. Peta 3 Tingkat Rantai Aliran Data (Hulu ke Hilir)
Setiap kali menambah filter, parameter, kolom baru, atau mengubah query, AI **WAJIB** menelusuri 3 lapisan rantai berikut:

```
[ HULU (Upstream) ]
  • Form input, Livewire filter formulir, tableFilters
  • Query string / URL parameters (?unit=...&bulan=...&status=...)
  • Context sesi aktif (active_role, unit switcher, active_academic_year)
         │
         ▼
[ TENGAH (Midstream - Business Logic & Scoping) ]
  • Query Builder & Eloquent Model Scopes
  • QueryUtils::applyAccessControl() & multi-tenant isolation
  • Service Classes, Action Helpers, State Machine
         │
         ▼
[ HILIR (Downstream - All Output Consumers) ]
  ├── 1. Tampilan Web Interaktif (HTML Blade, Livewire Table, Drill-down Modal)
  ├── 2. Ekspor Dokumen PDF (CetakDokumenController, Blade PDF DomPDF/Snappy)
  ├── 3. Ekspor Spreadsheet (Excel / CSV via Maatwebsite Excel / Filament Export)
  ├── 4. Cetakan Dokumen Resmi (BA, LPJ, Form Pencairan, Rekap Keuangan)
  ├── 5. Endpoint REST API / Webhooks
  └── 6. Kartu Rekapitulasi, Widget Dashboard & Scorecard Metrics
```

### C. Checklist Wajib Sebelum Menyatakan Pekerjaan Selesai
Sebelum menganggap modifikasi selesai, AI **WAJIB** memvalidasi checklist berikut:
- [ ] **1. Inventarisasi Seluruh Saluran Hilir**: Cek apakah halaman/tabel memiliki tombol *Cetak PDF*, *Export Excel*, *Download CSV*, atau link ke controller cetak (misal: [`CetakDokumenController`](app/Http/Controllers/Cetak/CetakDokumenController.php)).
- [ ] **2. Propagasi Parameter Utuh**: Pastikan parameter filter yang dipilih di form/tabel UI diteruskan secara lengkap ke parameter URL cetak atau ke constructor class exporter Excel.
- [ ] **3. Paritas Query Builder**: Pastikan query yang dieksekusi di controller cetak PDF dan class export Excel menggunakan logika filter, access control, dan periode yang **100% identik** dengan query tabel di web view.
- [ ] **4. Uji Coba Fisik Ekspor/Cetak**: Jangan hanya mengecek view HTML. Eksekusi atau uji URL cetak PDF dan file download Excel untuk memastikan data yang keluar benar-benar tersaring sesuai filter yang aktif.
- [ ] **5. Sinkronisasi Ringkasan/Footer**: Jika ada baris total (*summary row* / footer kalkulasi rupiah) di tabel web, pastikan baris total pada cetakan PDF dan Excel juga menghitung data yang terfilter, bukan total keseluruhan.

---

## 15. Standar Dokumentasi Laporan Audit & Investigasi (`docs/reports-investigations/`)

Setiap kali melakukan sesi investigasi masalah (bug, anomali finansial, selisih anggaran, ketidaksinkronan data, keluhan pengguna) atau audit sistem (audit kode, audit izin/security, performa query, foreign key integrity):

### A. Kewajiban Pembuatan File Laporan Terpisah
1. **Wajib Simpan ke File Markdown**:
   - AI **WAJIB** menyusun laporan investigasi/audit secara komprehensif dan menyimpannya sebagai file Markdown (`.md`) di dalam folder:
     `docs/reports-investigations/`
   - Dilarang hanya menyampaikan analisis panjang di jendela percakapan chat tanpa mengarsipkannya ke dalam folder tersebut.
2. **Format Penamaan File**:
   - Gunakan format tanggal ISO riil saat audit dilakukan:
     ```
     docs/reports-investigations/YYYY-MM-DD-investigasi-[topik-spesifik].md
     docs/reports-investigations/YYYY-MM-DD-laporan-audit-[topik-spesifik].md
     ```
   - Contoh:
     - `docs/reports-investigations/2026-10-13-investigasi-cash-in-event-7-kaih.md`
     - `docs/reports-investigations/2026-10-14-laporan-penyelesaian-dan-perbaikan-cash-in-7kaih.md`

### B. Struktur Standar Dokumen Laporan
Setiap file laporan investigasi/audit wajib memiliki struktur baku berikut:
1. **Header & Metadata**:
   - Tanggal Audit, Pelapor/Pemicu Investigasi, Status Temuan (*Selesai / Terverifikasi / Menunggu Keputusan*), Modul/Unit Terdampak.
2. **Ringkasan Eksekutif (*Executive Summary*)**:
   - Penjelasan singkat 1-2 paragraf mengenai inti masalah, temuan utama, dan kesimpulan langsung.
3. **Identifikasi Data & Entitas Terdampak**:
   - Tabel/model yang terlibat, ID record spesifik, kode transaksi, unit organisasi, nama event/program kerja terkait.
4. **Kronologi & Forensik Log Aktivitas (*Timeline & Audit Trail*)**:
   - Urutan kejadian berbasis timestamp, pelaku (*causer*), dan mutasi data yang terekam pada `activity_logs`.
5. **Analisis Akar Masalah (*Root Cause Analysis - RCA*)**:
   - Bedah mendalam mengenai letak bug pada kode, kesalahan logika helper, anomali query SQL, atau human error saat penginputan data.
6. **Solusi & Tindakan Perbaikan (*Resolution & Action Plan*)**:
   - Rincian perbaikan kode (disertai referensi link file), script perbaikan data (jika ada), atau rekomendasi SOP operasional bagi pengguna/keuangan.
7. **Hasil Verifikasi & Bukti Pengujian**:
   - Bukti test suite lulus (`php artisan test ...`), output verifikasi database pasca-perbaikan, atau simulasi end-to-end.

### C. Kewajiban Pembaruan Indeks `README.md`
Setelah membuat file laporan investigasi baru di `docs/reports-investigations/`:
- AI **WAJIB** membuka dan memperbarui tabel pada [`docs/reports-investigations/README.md`](docs/reports-investigations/README.md) dengan menambahkan baris baru yang mencantumkan tanggal, link file markdown baru, topik/kasus, dan status penyelesaiannya.

---

## 16. Perintah Cepat (Cheatsheet)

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
| Simpan laporan audit / investigasi | Buat file `docs/reports-investigations/YYYY-MM-DD-*.md` & perbarui `README.md` |
| Auto-commit pasca test 100% pass | `git add <files> && git commit -m "<conventional: deskripsi>"` |

---

## 17. Patokan Konsistensi Form, Keputusan dan Notifikasi

Keputusan dari sesi Event Tambahan, 16–17 November 2026. Terapkan prinsip berikut pada fitur baru/perubahan dalam cakupan tugas; tidak mengizinkan refactor seluruh repositori, penggantian data pengguna, atau perluasan hak akses tanpa kebutuhan yang jelas.

### A. “Samakan dengan Form Acuan” Berarti Layout dan Perilaku

- Sebelum implementasi, periksa **form input** yang disebut pengguna, bukan hanya tab/infolist detail. Inventaris urutan field, grouping/kolom, default, pilihan, validasi, callback reaktif, pengisian otomatis, tambah/duplikasi, total dan penyimpanan.
- Jika pengguna meminta sama, gunakan komponen/schema bersama bila memungkinkan; jangan hanya menyamakan daftar field atau menyalin versi yang disederhanakan. Bedakan adapter state/relasi dari tampilan bersama, dan uji kedua pemakainya. Jangan mengubah alur acuan agar cocok dengan fitur baru.
- Jangan menambahkan field wajib pada tahap lebih awal daripada form acuan tanpa kebutuhan yang disetujui. Data yang memang baru ditetapkan pada Perencanaan tidak dipaksa diisi saat pengajuan penambahan. Jangan menutup ketidaksesuaian ini dengan PIC/default/record tebakan.
- Pilihan UI harus konsisten dengan kontrol dan validasi: jangan menawarkan “Tanpa budget” sambil tetap mendorong pengisian rincian yang akan ditolak. Perubahan pilihan tidak boleh menghapus isian pengguna secara diam-diam.
- Acuan implementasi: [EventDesignFields](app/Filament/Components/Schema/EventDesignFields.php), [ProjectBudgetCategoryFields](app/Filament/Components/Schema/ProjectBudgetCategoryFields.php) dan [adapter budget pengajuan](app/Filament/Components/Schema/EventTambahanBudgetFormData.php).

### B. Istilah, Uang dan Keterbacaan

- Pada UI Event Tambahan, gunakan istilah **Budget** secara konsisten pada daftar, form, modal, detail, riwayat dan pesan. Jangan mengganti identifier `anggaran`, nama model/tabel/kolom, URL atau isi master pengguna hanya untuk mengganti istilah tampilan. Terapkan konsistensi istilah yang disepakati pada seluruh permukaan fitur yang sedang diubah.
- Gunakan `TextInput::moneyInput()` dari [AppServiceProvider](app/Providers/AppServiceProvider.php) untuk rate. Periksa pemisah ribuan/desimal pada callback batas rate, hint, subtotal, validasi dan dehidrasi; jangan melakukan cast langsung terhadap input bermasker yang masih memiliki pemisah ribuan.
- Gunakan formatter Rupiah bersama untuk nominal tampilan dan total, misalnya **Rp 325.000**, bukan `IDR 325,000.00`. Format input dan format keluaran boleh berbeda sesuai helper yang berlaku; jangan mengubah nilai tersimpan, presisi bisnis atau kalkulasi hanya untuk merapikan tampilannya.
- Detail dibagi menjadi bagian yang jelas: identitas/status, alasan, jadwal, peserta, rincian budget, total dan riwayat. Teks/alasan panjang tetap utuh. Gabungkan kolom terkait bila membantu, tanpa menghilangkan nilai/satuan. Modal rincian budget harus cukup lebar dan tabel tetap memiliki scroll lokal pada layar sempit. Tetap ikuti Bagian 5 untuk tema, CSS dan aksi tabel/header.

### C. Aksi Harus Memberi Hasil yang Terlihat

- Simpan, ajukan, setujui dan tolak harus memberikan umpan balik setelah operasi berhasil: notifikasi, status/data yang diperbarui serta redirect bila relevan. Jangan menganggap spinner yang berhenti sebagai bukti sukses, atau mengirim toast sukses sebelum transaksi berhasil.
- Jika validasi gagal, tampilkan pesan yang jelas di dekat aksi dan/atau notifikasi yang terlihat; pertahankan isian. Petakan path error service/adapter ke state form yang benar. Jangan menelan exception teknis atau melonggarkan validasi agar tombol tampak bekerja.
- Uji **tombol/handler yang dilaporkan pengguna** dengan data valid dan data yang ditolak, termasuk koreksi lalu simpan ulang. Pisahkan temuan yang direproduksi dari dugaan penyebab pada isian pengguna; jangan menyatakan kasus pengguna selesai hanya karena fixture valid berhasil disimpan.
- Catatan approve diberi keterangan **opsional**; alasan reject tetap wajib sesuai kontrak keputusan. Bedakan toast untuk aktor dari pemberitahuan tugas kepada pengaju: keduanya bukan pengganti satu sama lain.
- Warna harus bermakna: ajukan/setujui hijau, ubah/draf kuning, navigasi biru, tolak/batalkan/hapus merah, kembali/tutup netral. Pusatkan warna status pada enum/helper: draf/dibatalkan netral, menunggu kuning, ditolak merah, disetujui hijau. Jangan membiarkan badge detail/riwayat berbeda dari status yang sama pada tabel.

### D. Integrasikan Antrean pada Seluruh Titik Tindakan

- Saat menambah alur persetujuan, inventaris dan integrasikan **badge resource, Pusat Notifikasi & Tindakan, serta banner dashboard yang relevan**. Gunakan sumber antrean/status/otorisasi bersama; jangan menyalin query dengan aturan unit atau tahap yang berbeda. Jangan mengaktifkan banner untuk role lain tanpa memeriksa alur banner tersebut.
- Penghitung dan kartu mengikuti peran aktif, seluruh unit berizin, tahun ajaran, simulasi, status dan arsip. Tidak ada antrean berarti tidak ada badge kosong. Tautan kartu tetap menuju halaman yang memeriksa akses server.
- Setelah keputusan, pindahkan/hapus item dari antrean dan invalidasi cache **setelah commit**. Uji perpindahan Kepala Unit → ED, penolakan → pengaju, perubahan konteks peran/unit dan pengajuan ulang; mempertahankan cache lama tidak boleh membuat tindakan yang sudah selesai tetap ditawarkan.
- Penolakan Event Tambahan masuk **Perlu Perbaikan** untuk akun pengaju yang masih berizin, dengan alasan penolakan terbaru dan tautan perbaikan. Detail menampilkan alasan, pemeriksa dan waktu tanpa harus membuka riwayat. Ambil dari keputusan nyata untuk tahap/status terkait; jangan mengarang alasan bila riwayat wajib hilang. Alasan di-escape dan ditampilkan lengkap; setelah submit ulang, kartu penolakan tidak lagi aktif, tetapi histori tetap utuh.
- Acuan: [antrean Event Tambahan](app/Services/Event/EventTambahanApprovalQueue.php), [NotificationHubService](app/Services/Notification/NotificationHubService.php) dan [alur notifikasi](docs/alur-phase/alur_unified_notification_center.md).

### E. Visibilitas Berdasarkan Peran, Penugasan dan Tujuan

- Kepemilikan role atau unit saja belum membuktikan pengguna adalah penanggung jawab record. Periksa peran aktif, penugasan PIC Project/PIC Event yang tepat, status, arsip/event aktif dan izin tujuan. Link yang berakhir 403/404 bagi pengguna tidak boleh dianggap navigasi yang berfungsi.
- Tombol **Lanjutkan Perencanaan Event** pada detail Event Tambahan hanya untuk **PIC** yang menjadi PIC Project terkait, atau **PIC_EVENT** yang ditetapkan pada event tersebut. Tetap wajib DISETUJUI, event tersedia/aktif, pengajuan tidak diarsipkan, serta lolos akses resource dan route-binding tujuan. Role UNIT/KEPALA_UNIT/PLH/SUPER_ADMIN saja tidak membuat tombol terlihat. Ini tidak mengizinkan perluasan akses halaman sumber atau bypass policy tujuan.
- Tombol header **Ajukan ke Kepala Unit** mengajukan data yang sudah tersimpan dengan konfirmasi; tombol di modal menyimpan perubahan lalu mengajukan. Keduanya tetap memanggil service dan aturan server yang sama, bukan dua alur bisnis baru.

### F. Pertahankan Tahap Bisnis dan Jelaskan Sesuai Kode

- Persetujuan ED atas **penambahan Event Tambahan bukan persetujuan proposal**. Event/jadwal/budget Planning dibuat dalam transaksi persetujuan; PIC tetap ditetapkan melalui Perencanaan yang sudah ada. Jangan mengubah SyncLinimasa atau alur perencanaan sebagai jalan pintas memperbaiki integrasi pengajuan tambahan.
- Saat menjelaskan apakah job berjalan, periksa jalur panggilannya: pemanggilan sinkron generator berbeda dari dispatch job antrean. Sebutkan transaksi, rollback dan batas bukti pengujian yang benar; jangan menyimpulkan “tidak mengganggu alur” tanpa menelusuri titik integrasinya.
- Penambahan aturan ini tidak menggantikan kebijakan schema, anti-IDOR, zero-fallback, targeted/full-suite, kanal hilir dan pengumuman pada bagian sebelumnya. Gunakan cakupan tugas dan arahan eksplisit pengguna untuk menentukan perubahan yang benar-benar diperlukan.
