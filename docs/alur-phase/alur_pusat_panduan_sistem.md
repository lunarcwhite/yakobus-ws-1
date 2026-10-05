# Alur & Arsitektur Pusat Panduan Sistem (In-App Knowledge Base)

Dokumentasi produksi untuk modul **Pusat Panduan & Bantuan Sistem** (`PanduanSistem`) dan **Bantuan Kontekstual** (`ContextualHelpAction`) di dalam Yakobus Web App.

---

## 1. Konteks & Prinsip Bisnis

Sistem Yakobus Web App mengelola alur siklus program kerja, anggaran, penjadwalan, dan pelaporan yang sangat komprehensif (Siklus 5 Fase, Plafon Unit, Defisit, Cash In, Honor, Anti-IDOR, dan Role Switcher).

Untuk meningkatkan kenyamanan pengguna (guru, PIC kegiatan, kepala unit, keuangan, dan pengurus yayasan), sistem mengintegrasikan **Pusat Panduan di dalam aplikasi** dengan prinsip:
1. **Single Source of Truth**: Konten panduan diambil langsung secara dinamis dari file-file dokumentasi `.md` di folder `docs/alur-phase/` menggunakan parser `Str::markdown()`. Pembaruan dokumen teknis otomatis memperbarui panduan di antarmuka sistem tanpa duplikasi pemeliharaan (*zero double-maintenance*).
2. **Role-Tailored Guidance**: Pengguna dapat menyaring panduan berdasarkan peran aktif mereka (`PIC`, `KEPALA_UNIT`, `KEUANGAN`, `DIREKTUR`, `SUPER_ADMIN`).
3. **Pencarian Cepat & Filter Kategori**: Memungkinkan pencarian instan berdasarkan kata kunci (contoh: "pencairan", "anggaran tambahan", "defisit", "single-tanggal").
4. **Bantuan Kontekstual di Tempat (*In-Context Help*)**: Tombol "Panduan Alur" hadir langsung di header tabel atau formulir modul penting (misal: antrean pencairan dana), membuka modal slide-over tanpa mengharuskan pengguna meninggalkan halaman yang sedang dikerjakan.
5. **Dukungan Diagram Alur Interaktif**: Diagram state machine dan flow Mermaid di dalam markdown dirender secara interaktif menggunakan Mermaid.js SVG renderer dengan deteksi Dark Mode otomatis.

---

## 2. Diagram Alur Arsitektur

```mermaid
graph TD
    User([Pengguna Sistem]) -->|1. Akses Menu Sidebar| Page[PanduanSistem Page]
    User -->|2. Klik Tombol Bantuan| Modal[ContextualHelpAction Slide-over]

    Page --> Registry[PanduanRegistry]
    Modal --> Registry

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
  - `searchTopics(string $query, string $category, string $role)`: Pencarian multi-kriteria berbasis judul, ringkasan, dan peran target.
  - `renderMarkdown(string $markdown)`: Mengonversi markdown ke HTML, menambahkan ID slug anchor pada heading, dan mengonversi tautan internal antar file markdown menjadi wire:click interaktif.

### B. Halaman Filament: `App\Filament\Pages\Panduan\PanduanSistem`
- **Grup Navigasi**: `Dokumen`
- **Ikon**: `Heroicon::BookOpen`
- **Hak Akses**: Terbuka untuk seluruh pengguna yang terautentikasi (`canAccess(): bool { return auth()->check(); }`).
- **State Livewire**:
  - `$search`: Kata kunci pencarian dengan *debounce*.
  - `$category`: Kategori aktif (`all`, `siklus-fase`, `anggaran`, dll.).
  - `$role`: Filter peran aktif.
  - `$activeTopicKey`: Kunci topik yang sedang dibuka di panel pembaca.

### C. Helper Bantuan Kontekstual: `App\Utils\Help\ContextualHelpAction`
Menyediakan aksi reusable untuk disematkan pada Header Action halaman list atau form:
```php
use App\Utils\Help\ContextualHelpAction;

// Pada Page Header Actions (getHeaderActions):
ContextualHelpAction::make('fase-persiapan', 'Panduan Pencairan & Anggaran');
```

Menampilkan slide-over modal berisi poin-poin penting (*quick takeaways*), peran yang terlibat, dan tautan langsung untuk membuka artikel lengkap di Pusat Panduan.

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
- Di halaman-halaman utama (seperti *Antrean Pencairan Anggaran*), terdapat tombol **"Panduan Pencairan & Anggaran"** di pojok kanan atas.
- Klik tombol tersebut untuk membuka lembar informasi (*slide-over drawer*) yang merangkum poin-poin penting, syarat berkas, dan tahapan persetujuan tanpa perlu meninggalkan pekerjaan Anda.
- Jika membutuhkan penjelasan lebih detail, klik tombol **"Buka Panduan Lengkap di Pusat Bantuan ↗"** di dalam modal tersebut.

