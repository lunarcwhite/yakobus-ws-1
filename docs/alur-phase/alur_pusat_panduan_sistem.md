# Alur & Arsitektur Pusat Panduan Sistem (In-App Knowledge Base)

Dokumentasi produksi untuk modul **Pusat Panduan & Bantuan Sistem** (`PanduanSistem`) dan **Bantuan Kontekstual** (`ContextualHelpAction`) di dalam Yakobus Web App.

---

## 1. Konteks & Prinsip Bisnis

Sistem Yakobus Web App mengelola alur siklus program kerja, anggaran, penjadwalan, dan pelaporan yang sangat komprehensif (Siklus 5 Fase, Plafon Unit, Defisit, Cash In, Honor, Anti-IDOR, dan Role Switcher).

Untuk meningkatkan kenyamanan pengguna (guru, PIC kegiatan, kepala unit, keuangan, dan pengurus yayasan), sistem mengintegrasikan **Pusat Panduan di dalam aplikasi** dengan prinsip:
1. **Konten Berbasis Tugas**: Petunjuk operasional disimpan di `docs/panduan-pengguna/`; referensi aturan bisnis dan implementasi tetap di `docs/alur-phase/`. Keduanya dirender dari file Markdown melalui registry. Perubahan proses wajib meninjau petunjuk pengguna dan aturan bisnis terkait; kedua narasi ini tidak tersinkron otomatis.
2. **Petunjuk Sesuai Peran**: Filter peran menyaring katalog. Catatan kerja dalam artikel/panel mengikuti `User::hasRole()` yang menghormati peran aktif, simulasi Super Admin dan mode gabungan. Filter katalog tidak mengganti konteks peran akun maupun otorisasi tindakan.
3. **Pencarian Cepat & Filter Kategori**: Memungkinkan pencarian instan berdasarkan kata kunci (contoh: "pencairan", "anggaran tambahan", "defisit", "single-tanggal").
4. **Bantuan Kontekstual di Tempat**: Tombol **Panduan halaman ini** membuka panel samping berisi petunjuk operasional. Cakupan saat ini 41 halaman: enam halaman pencairan dan 35 halaman Perencanaan, LPJ, Cash In, Defisit serta Honor. Pemetaan eksplisit dikelola PageGuideRegistry dan WorkflowGuideRegistry; belum mencakup seluruh aplikasi. Petunjuk isian yang sudah ada, seperti batas hari kerja Tanggal Dibutuhkan, tetap tersedia pada form.
5. **Dukungan Diagram Alur Interaktif**: Diagram state machine dan flow Mermaid di dalam markdown dirender secara interaktif menggunakan Mermaid.js SVG renderer dengan deteksi Dark Mode otomatis.

---

## 2. Diagram Alur Arsitektur

```mermaid
graph TD
    User([Pengguna Sistem]) -->|1. Akses Menu Sidebar| Page[PanduanSistem Page]
    User -->|2. Klik Tombol Bantuan| Modal[ContextualHelpAction Slide-over]

    Page --> Registry[PanduanRegistry]
    Modal --> Registry
    Registry --> PageGuides[PageGuideRegistry: halaman dan catatan peran]
    Registry --> UserDocs[(docs/panduan-pengguna/*.md)]

    Registry --> DocsDir[(docs/alur-phase/*.md)]
    DocsDir --> Parser[Laravel Str::markdown & TOC Extractor]
    Parser --> HTML[HTML Rendered Article + Anchors]
    HTML --> Client[Blade View: Vanilla CSS + Mermaid.js SVG]
```

---

## 3. Komponen & Detail Teknis

### A. Registry Sentral: `App\Services\Panduan\PanduanRegistry`
- Menyimpan katalog kategori:
  - `siklus-fase`: Fase 1 Desain s/d Fase 5 Pelaporan/LPJ.
  - `anggaran`: Pencairan, Anggaran Tambahan, Defisit, Cash In, Honor, Siklus Plafon.
  - `operasional`: Single vs Multi-Tanggal, Tahun Pelajaran, Filter Terpusat, Notifikasi.
  - `keamanan-role`: Role Switcher, Matriks Hak Akses, Log Aktivitas Pengguna.
- Menyediakan metode:
  - `getTopics()`: Mengambil seluruh metadata topik dan pemetaan file fisiknya.
  - `getArticle(string $key)`: Membaca file `.md`, mengekstrak TOC (heading level 2 dan 3), menghitung estimasi waktu baca, serta merender HTML.
  - `searchTopics(string $query, string $category, string $role)`: Pencarian judul, ringkasan, kategori, peran, isi artikel dan catatan kerja.
  - `renderMarkdown(string $markdown)`: HTML mentah dihapus dan URL tidak aman ditolak. Heading hasil render menjadi sumber tunggal TOC dan ID unik, termasuk heading berulang dan judul dalam kurung. Heading dalam blok kode tidak menjadi daftar isi.
  - Tautan relatif ke file topik terdaftar diubah menjadi URL Page Filament yang sesungguhnya. Link eksternal dipertahankan. Fragmen dikenal disesuaikan dengan ID heading target; fragmen lainnya dipertahankan.
  - File panduan hilang memicu error eksplisit; topik salah tidak diganti dengan artikel generik.

### B. Halaman Filament: `App\Filament\Pages\Panduan\PanduanSistem`
- **Grup Navigasi**: `Dokumen`
- **Ikon**: `Heroicon::BookOpen`
- **Hak Akses**: Terbuka untuk seluruh pengguna yang terautentikasi (`canAccess(): bool { return auth()->check(); }`).
- **State Livewire**:
  - `$search`: Kata kunci pencarian dengan *debounce*.
  - `$category`: Kategori aktif (`all`, `siklus-fase`, `anggaran`, dll.).
  - `$role`: Filter peran aktif.
  - `$activeTopicKey`: Kunci topik yang sedang dibuka di panel pembaca.
- URL menyimpan `topic`, `category`, `role`, dan `search`. Perpindahan topik memakai browser history; URL dapat dibuka kembali untuk artikel yang sama. Artikel awal adalah panduan memilih event untuk pencairan.
- State dari URL/properti divalidasi sebelum render; parameter tidak sah mendapat HTTP 422. Method pemilihan menolak nilai salah dengan validation error tanpa mengganti pilihan lama. Kata pencarian dibatasi 250 karakter.
- Panduan dapat dibaca pengguna terautentikasi. Label peran adalah relevansi pembelajaran, bukan pembatas akses artikel atau pemberian akses record.

### C. Helper Bantuan Kontekstual: `App\Utils\Help\ContextualHelpAction`
Menyediakan aksi reusable untuk disematkan pada Header Action halaman list atau form:
```php
use App\Utils\Help\ContextualHelpAction;

// Pada Page Header Actions (getHeaderActions):
ContextualHelpAction::forPage(static::class);
```

Panggilan tersebut hanya berlaku bagi class halaman yang sudah dipetakan. Pemetaan yang belum terdaftar ditolak secara eksplisit. Panel operasional memuat artikel lengkap, catatan peran yang dievaluasi ketika dirender, tanggal tinjau, penanggung jawab konten dan tautan pusat panduan pada tab baru. Method `make()` tetap mendukung ringkasan topik referensi lama.

### D. Cakupan Pilot Pencairan

| Halaman | Topik | Tugas utama |
|---|---|---|
| PengajuanAnggaran | pencairan-event | Pilih event melalui Buat Pengajuan |
| ViewPencairan | pencairan-pengajuan | Buat draft, perbaiki dan Submit |
| ListPengajuanPencairanAnggarans | pencairan-verifikasi | Pilih antrean dan periksa pengajuan |
| ViewPengajuanPencairanAnggaran | pencairan-detail | Keputusan approval dan tindak lanjut Cash/transfer |
| TransferPengajuan | pencairan-transfer | Bank sumber, tanggal pembayaran, invoice dan cetakan |
| PengambilanDana | pencairan-cash | Pengambilan bertahap, sisa, pengembalian dan kwitansi |

Sumber langkah kerja tersedia di [folder petunjuk operasional](../panduan-pengguna/README.md). Tabel detail pengambilan dijelaskan dalam artikel detail dan tunai; belum ada pemetaan bantuan terpisah untuk setiap Relation Manager/modal.

Tidak ada query transaksi, perhitungan, policy, handler keuangan, route cetak atau ekspor yang diubah. Bantuan menjelaskan cakupan keluaran yang sudah ada: Cetak Transfer per pengajuan dan Cetak Pengambilan per transaksi pengambilan; kedua halaman tersebut tidak memiliki ekspor Excel. Pilihan topik/peran panduan tidak dikirim sebagai filter dokumen keuangan.


### E. Perluasan Workflow dan Review Pengguna

| Modul tambahan | Halaman | Artikel operasional |
|---|---:|---:|
| Perencanaan | 8 | 7 |
| LPJ | 4 | 4 |
| Cash In | 5 | 4 |
| Defisit | 5 | 4 |
| Honor | 13 | 13 |
| Total tambahan | 35 | 32 |

Dengan pilot pencairan, total menjadi **41 halaman dan 38 artikel operasional**. Form tambah/edit Cash In dan Defisit memakai artikel yang sama, sedangkan daftar/detail/transfer memiliki petunjuk tersendiri. Daftar dan laporan sumber honor dibedakan dari approval, rekap unit, rekap penerima serta catatan pembayaran.

WorkflowGuideRegistry berisi pemetaan class dan metadata per tugas. Daftar role tetap merupakan relevansi petunjuk, bukan pemberian hak akses. Tombol asli, handler, query, kebijakan dan URL cetak dipertahankan. Panduan menjelaskan Receipt/BKM Cash In dan Kwitansi/BKK Defisit menurut ID record yang benar.

[Indeks review](../panduan-pengguna/daftar-review-panduan.md) memuat halaman, artikel, role dan tautan aplikasi dari route yang terdaftar. Detail yang memerlukan record diarahkan melalui daftar induk. Konten sudah disiapkan untuk review pengguna; ketercakupan otomatis tidak menggantikan pemeriksaan kecocokan isi oleh pengguna.

---

## 4. Standar Tampilan & Kompatibilitas Dark Mode

Mengikuti aturan Section 5 `AGENTS.md` (Vanilla CSS Policy):
- Menggunakan CSS Custom Properties (`--ps-bg`, `--ps-card-bg`, `--ps-text-main`, `--ps-primary`, `--ps-card-border`, dll.).
- Selector `.dark` terpasang penuh untuk sinkronisasi warna gelap bawaan tema panel Filament.
- Responsive layout 2-kolom: Sidebar daftar topik di kiri (sticky) dan panel pembaca artikel di kanan.

---

## 5. Panduan bagi Pengguna Akhir (Cara Menggunakan Fitur Bantuan)

Pengguna sistem dapat memanfaatkan fitur bantuan ini melalui dua cara:

### A. Melalui Halaman Pusat Panduan (Menu "Dokumen > Panduan Sistem")
1. **Mencari Topik Cepat**:
   - Ketik kata kunci pada kotak pencarian (contoh: `"pencairan"`, `"anggaran tambahan"`, `"lpj"`, `"honor"`, `"jadwal"`).
   - Daftar panduan di bilah samping kiri akan langsung tersaring secara *real-time*.
2. **Menyaring Berdasarkan Peran Kerja**:
   - Klik pil peran (misal: **PIC / Pengusul**, **Kepala Unit**, atau **Keuangan**) untuk menampilkan panduan yang sesuai dengan wewenang Anda.
3. **Menavigasi Dokumen**:
   - Klik judul pada kotak **Daftar Isi Bagian Dokumen** untuk melompat langsung ke sub-bab yang dituju.
   - Gunakan tombol **Topik Sebelumnya** dan **Topik Selanjutnya** di bagian bawah halaman untuk membaca alur secara berurutan.

### B. Melalui Bantuan Kontekstual di Halaman Modul
- Pada 41 halaman yang dipetakan, terdapat tombol **Panduan halaman ini** pada header halaman. Lihat [daftar review lengkap dan tautannya](../panduan-pengguna/daftar-review-panduan.md).
- Klik tombol tersebut untuk membuka lembar informasi (*slide-over drawer*) yang merangkum poin-poin penting, syarat berkas, dan tahapan persetujuan tanpa perlu meninggalkan pekerjaan Anda.
- Untuk membaca atau mencari topik lain, pilih **Buka di Pusat Panduan (tab baru)**.

## 6. Verifikasi dan Pemeliharaan

Jalankan `php artisan test tests/Unit/Panduan tests/Feature/Panduan` untuk memeriksa cakupan pemetaan, dokumen fisik, render action, pergantian peran, URL, validasi, TOC dan preservasi isian/filter pada tabel aktif. Setelah perubahan aplikasi, jalankan targeted test modul terkait dan full suite sesuai AGENTS.md. Test modal menggunakan konteks render Livewire yang eksplisit, memeriksa isian/filter pada tabel aktif dan memastikan membaca panduan tidak mengirim request ke layanan sumber.

Contoh factory di atas dieksekusi oleh test pada enam class pilot dan 33 class tambahan; menambahkan class baru tetap memerlukan pemetaan, konten dan pengujian. Setiap artikel memuat tujuan, persiapan, langkah, hasil, kendala serta cakupan filter/dokumen. Catatan peran berada di registry; tinjau bersama file artikel saat aturan berubah.

Tampilan memakai Vanilla CSS ter-scope, variabel warna dan tema gelap; daftar topik menggunakan tombol yang dapat dioperasikan lewat keyboard. Diagram referensi masih mengimpor Mermaid dari CDN, dengan security level strict; ketersediaan diagram tetap membutuhkan akses ke CDN. Pemeriksaan visual browser aktual belum selesai karena alat computer-use menghentikan akses ketika URL Windows tidak dapat dipastikan.

