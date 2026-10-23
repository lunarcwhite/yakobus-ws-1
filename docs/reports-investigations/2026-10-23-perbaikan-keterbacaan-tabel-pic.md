# Keterbacaan tabel menu PIC

- Tanggal: 23 Oktober 2026 (Asia/Jakarta).
- Pemicu: pengguna meminta melanjutkan standar keterbacaan tabel dari KEUANGAN ke role PIC.
- Status: implementasi teruji; full suite 1.260 test / 7.001 assertion lulus; browser fixture diperiksa.
- Modul: RKT, Project Terlibat/Undangan, pelaksanaan, LPJ/Project Report, Dashboard Monitoring, serta tabel detail program/kegiatan/frekuensi.

## Ringkasan eksekutif

Sebagian tabel utama PIC sudah memakai TableReadability dari tahap KEUANGAN. Pekerjaan ini menambahkan konfigurasi eksplisit pada **39 tabel**: enam Page, empat widget monitoring dan 29 Relation Manager (enam program, enam kegiatan, 17 frekuensi). Nama panjang, tugas, materi dan tujuan kegiatan membungkus utuh; pemotongan 50 karakter pada kolom yang terdampak dihapus. Query pembatas jumlah record, list yang dapat diperluas, serta kontrol input tidak diubah.

Empat widget monitoring menyediakan kolom Project melalui pemilih kolom. Event, tugas, kepemilikan, fase/progres, jadwal dan status tetap mengikuti masing-masing fungsi tabel. Kategori pada laporan realisasi program juga menjadi kolom pilihan; nota, rincian, faktor perhitungan, harga dan total tetap tersedia sesuai konfigurasi aslinya. Perubahan bukan pembatasan role baru: tabel detail bersama role lain ikut menerima tampilan yang sama.

## Identifikasi entitas dan inventaris

Daftar izin PIC dibaca read-only dari database: 107 izin operasi, bukan 107 menu. Izin dibandingkan dengan registrasi navigasi, Page/Resource, daftar Relation Manager pada halaman detail dan widget yang dipasang Dashboard Monitoring. Tidak ada izin, akun, data transaksi atau schema produksi yang diubah. ID pada test/preview adalah fixture terisolasi, bukan identifikasi record masalah pengguna.

Tabel bersama yang sudah ditangani sebelumnya antara lain ProgramKerjasTable, AnggaranProgramKerjasTable, ProgramKerjaInvestasiResource, TanggalPelaksanaanKegiatansTable, TanggalFrekuensiPelaksanaanProjectsTable dan HonorNonEkskursTable. Konfigurasinya tidak diduplikasi. Resource lama tanpa halaman atau menu yang tidak diberikan kepada PIC bukan alasan untuk menambah akses baru.

Inventaris **konfigurasi baru** berikut juga menjadi dataset pengujian constructor tabel asli:

| Tabel | Kolom teks yang membungkus | Kolom pilihan baru |
|---|---|---|
| [LpjEvent](../../app/Filament/Pages/Event/LpjEvent.php) | `nama_kegiatan`, `employee.nama`, `jadwal_pelaksanaan` | Tidak ada kolom baru disembunyikan |
| [NonaktifEvent](../../app/Filament/Pages/Event/NonaktifEvent.php) | `nama_kegiatan`, `programKerja.nama_program_kerja`, `employee.nama`, `jadwal_pelaksanaan` | Tidak ada kolom baru disembunyikan |
| [TabelPelaksanaanEvent](../../app/Filament/Pages/Event/TabelPelaksanaanEvent.php) | `nama_kegiatan`, `employee.nama`, `jadwal_pelaksanaan` | Tidak ada kolom baru disembunyikan |
| [ProjectReport](../../app/Filament/Pages/ProgramKerja/ProjectReport.php) | `nama_program_kerja`, `pic`, `event_status` | Tidak ada kolom baru disembunyikan |
| [ProjectTerlibat](../../app/Filament/Pages/ProgramKerja/ProjectTerlibat.php) | `programKerja.nama_program_kerja`, `employee.nama`, `peran.peran` | Tidak ada kolom baru disembunyikan |
| [ProjectUndangan](../../app/Filament/Pages/ProgramKerja/ProjectUndangan.php) | `nama_program_kerja`, `aktor.employee.nama` | Tidak ada kolom baru disembunyikan |
| [AnggaranProgramKerjaRelationManager](../../app/Filament/Resources/ProgramKerjas/RelationManagers/AnggaranProgramKerjaRelationManager.php) | `itemAnggaran.nama_item_anggaran`, `sumberDana.sumber_dana` | Tidak ada kolom baru disembunyikan |
| [FeedbackRefleksiProgramKerjaRelationManager](../../app/Filament/Resources/ProgramKerjas/RelationManagers/FeedbackRefleksiProgramKerjaRelationManager.php) | `feedback`, `creator.name` | Tidak ada kolom baru disembunyikan |
| [IndikatorOutcomeRelationManager](../../app/Filament/Resources/ProgramKerjas/RelationManagers/IndikatorOutcomeRelationManager.php) | `indikator_outcome`, `aktual` | Tidak ada kolom baru disembunyikan |
| [PelaksanaanEventRelationManager](../../app/Filament/Resources/ProgramKerjas/RelationManagers/PelaksanaanEventRelationManager.php) | `jadwal_pelaksanaan`, `ketercapaian_output`, `ketercapaian_tujuan`, `kesesuaian_rundown`, `penyampaian_materi` | Tidak ada kolom baru disembunyikan |
| [RealisasiAnggaranReportRelationManager](../../app/Filament/Resources/ProgramKerjas/RelationManagers/RealisasiAnggaranReportRelationManager.php) | `notaRealisasiAnggaran.nama_nota`, `itemAnggaran.nama_item_anggaran`, `keterangan` | `itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran` |
| [TanggalPelaksanaanKegiatanRelationManager](../../app/Filament/Resources/ProgramKerjas/RelationManagers/TanggalPelaksanaanKegiatanRelationManager.php) | `nama_kegiatan` | Tidak ada kolom baru disembunyikan |
| [DaftarMateriEventFrekuensiRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/DaftarMateriEventFrekuensiRelationManager.php) | `materi`, `deskripsi` | Tidak ada kolom baru disembunyikan |
| [DaftarSDMEventFrekuensiRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/DaftarSDMEventFrekuensiRelationManager.php) | `peran`, `aktorSdmPersiapan.nama`, `tugas` | Tidak ada kolom baru disembunyikan |
| [KebutuhanEventFrekuensiRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/KebutuhanEventFrekuensiRelationManager.php) | `item_kebutuhan` | Tidak ada kolom baru disembunyikan |
| [KehadiranPanitiaRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/KehadiranPanitiaRelationManager.php) | `employee.nama` | Tidak ada kolom baru disembunyikan |
| [KehadiranPesertaRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/KehadiranPesertaRelationManager.php) | `kategoriAktor.kategori`, `jenjang`, `nama_peserta` | Tidak ada kolom baru disembunyikan |
| [KehadiranSdmRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/KehadiranSdmRelationManager.php) | `nama` | Tidak ada kolom baru disembunyikan |
| [LinimasaEventFrekuensiRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/LinimasaEventFrekuensiRelationManager.php) | `kegiatan`, `output`, `employee.nama` | Tidak ada kolom baru disembunyikan |
| [NotaPenggunaanAnggaranRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/NotaPenggunaanAnggaranRelationManager.php) | `nama_nota`, `deskripsi` | Tidak ada kolom baru disembunyikan |
| [NotaRealisasiAnggaranRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/NotaRealisasiAnggaranRelationManager.php) | `nama_nota` | Tidak ada kolom baru disembunyikan |
| [OutputKunciFrekuensiKegiatanRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/OutputKunciFrekuensiKegiatanRelationManager.php) | `target`, `output_kunci`, `aktual` | Tidak ada kolom baru disembunyikan |
| [PanitiaEventFrekuensiRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/PanitiaEventFrekuensiRelationManager.php) | `peranPanitia.peran_panitia`, `aktorPanitiaPersiapan.employee.nama`, `tugas` | Tidak ada kolom baru disembunyikan |
| [PenggunaanAnggaranRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/PenggunaanAnggaranRelationManager.php) | Header saja; kontrol input dipertahankan | Tidak ada kolom baru disembunyikan |
| [RealisasiAnggaranRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/RealisasiAnggaranRelationManager.php) | `keterangan` | Tidak ada kolom baru disembunyikan |
| [RealisasiRundownRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/RealisasiRundownRelationManager.php) | `aktivitas`, `daftarMateriPersiapan.materi`, `PIC`, `lokasi` | Tidak ada kolom baru disembunyikan |
| [RincianPesertaEventFrekuensiRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/RincianPesertaEventFrekuensiRelationManager.php) | `kategoriAktor.kategori`, `jenjang`, `unit`, `nama_peserta` | Tidak ada kolom baru disembunyikan |
| [RundownTanggalFrekuensiRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/RundownTanggalFrekuensiRelationManager.php) | `aktivitas`, `daftarMateriPersiapan.materi`, `PIC`, `lokasi` | Tidak ada kolom baru disembunyikan |
| [TujuanEventFrekuensiRelationManager](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/RelationManagers/TujuanEventFrekuensiRelationManager.php) | `tujuan_event`, `target`, `aktual` | Tidak ada kolom baru disembunyikan |
| [AnggaranProgramKerjaRelationManager](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/AnggaranProgramKerjaRelationManager.php) | `itemAnggaran.nama_item_anggaran`, `sumberDana.sumber_dana` | Tidak ada kolom baru disembunyikan |
| [HonorNonEkskurRelationManager](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/HonorNonEkskurRelationManager.php) | `kegiatan`, `nama_employee` | Tidak ada kolom baru disembunyikan |
| [LinimasaProgramKerjaRelationManager](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/LinimasaProgramKerjaRelationManager.php) | `kegiatan`, `output`, `employee.nama` | Tidak ada kolom baru disembunyikan |
| [PengajuanAnggaranTambahanRelationManager](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/PengajuanAnggaranTambahanRelationManager.php) | `keterangan_kebutuhan`, `rincianItems.itemAnggaran.nama_item_anggaran` | Tidak ada kolom baru disembunyikan |
| [PengajuanPencairanAnggaranRelationManager](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/PengajuanPencairanAnggaranRelationManager.php) | `keterangan_kebutuhan_anggaran`, `rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.nama_item_anggaran` | Tidak ada kolom baru disembunyikan |
| [TanggalFrekuensiPelaksanaanProjectRelationManager](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/RelationManagers/TanggalFrekuensiPelaksanaanProjectRelationManager.php) | Header saja; kontrol input dipertahankan | Tidak ada kolom baru disembunyikan |
| [KeterlibatanLinimasaTableWidget](../../app/Filament/Widgets/Monitoring/KeterlibatanLinimasaTableWidget.php) | `tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja`, `tanggalFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan`, `kegiatan` | `tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja` |
| [KeterlibatanPanitiaTableWidget](../../app/Filament/Widgets/Monitoring/KeterlibatanPanitiaTableWidget.php) | `tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja`, `tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan`, `peranPanitia.peran_panitia`, `tugas`, `tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.employee.nama` | `tanggalPelaksanaanKegiatanFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja` |
| [MonitoringEventTableWidget](../../app/Filament/Widgets/Monitoring/MonitoringEventTableWidget.php) | `tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja`, `tanggalPelaksanaanKegiatan.nama_kegiatan`, `pic` | `tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja` |
| [ProgresIndikatorEventTableWidget](../../app/Filament/Widgets/Monitoring/ProgresIndikatorEventTableWidget.php) | `tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja`, `tanggalPelaksanaanKegiatan.nama_kegiatan` | `tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja` |

Dashboard Monitoring juga memiliki kartu/grafik dan modal rincian. Modal scorecard monitoring serta komponen linimasa-detail sudah menyediakan kontainer scroll dan teks multi-baris; tidak diganti dengan tabel baru. Inventaris dan constructor test tidak setara dengan inspeksi visual seluruh menu berisi data pengguna.

## Kronologi dan audit trail

1. Baseline tabel/navigasi PIC/Project Report: **81 test, 372 assertion lulus**.
2. Baseline siklus fase dan anti-IDOR: **207 test, 1.131 assertion lulus**.
3. Baseline monitoring/rundown: **26 test, 111 assertion lulus**.
4. Penerapan TableReadability per tabel, tanpa perubahan query atau isi reactive closure bisnis.
5. Test baru menjalankan 39 konfigurasi tabel asli dan render materi PIC panjang beserta kondisi lampiran.
6. Browser fixture memperlihatkan teks terlalu sempit pada 390 piksel; CSS bersama ditambah lebar minimum 10rem agar tidak membungkus menjadi satu-dua huruf per baris. Setelah diperbaiki, teks tetap selebar 160 piksel dan scroll berada dalam kontainer.
7. Targeted regression **370 test, 2.005 assertion lulus**; full suite dijalankan setelah perubahan aplikasi terakhir.

Tidak ada mutasi bisnis sehingga audit log transaksi/causer tidak menjadi objek investigasi ini. Pembacaan izin dan metadata schema tidak mengubah data pengguna.

## Analisis akar masalah

- Halaman dan tabel detail PIC belum seluruhnya memakai profil keterbacaan yang sudah dipakai tabel KEUANGAN.
- Beberapa materi, tujuan, tugas panitia/SDM dan kegiatan linimasa dibatasi 50 karakter; tooltip tidak cukup sebagai sarana utama membaca instruksi kerja.
- Widget monitoring menampilkan Project dan Event secara terpisah bersama banyak atribut tugas/status.
- CSS sebelumnya hanya membatasi lebar maksimum dan mengizinkan pemenggalan kata panjang. Pada layar sangat sempit, browser dapat memampatkan teks hingga satu-dua huruf per baris.

## Solusi dan tindakan perbaikan

Gunakan [TableReadability](../../app/Filament/Tables/TableReadability.php) pada 39 lokasi sesuai inventaris. Daftar kolom ditulis eksplisit, nama kolom asli dan registrasi action dipertahankan. Tidak ada perubahan sumber data, perhitungan nominal, summarizer, otorisasi server, kondisi visibility, grouping, filter, pencarian, pagination, tab atau handler mutasi. Tombol header linimasa tetap langsung tersedia sesuai pengecualian AGENTS.md.

[CSS bersama](../../resources/views/filament/components/table-readability-theme.blade.php) kini memberi `min-width: 10rem` dan mempertahankan `max-width: 22rem` pada teks yang memilih class tersebut, hanya untuk media screen. Ini juga memperbaiki perilaku teks pada tabel KEUANGAN yang menggunakan komponen sama. Nominal dan kontrol input tidak diberi class teks secara otomatis. Pada layar sempit tabel boleh tetap memerlukan scroll; teks tidak diperkecil untuk memaksakan semua kolom masuk.

Preferensi kolom yang sudah tersimpan dihormati, tanpa reset sesi/filter. Kolom Project dapat dimunculkan kembali menggunakan pemilih kolom. Pilihan kolom layar tidak diteruskan menjadi filter record PDF/Excel/CSV.

### Bukti schema untuk fixture constructor

Referensi fixture berasal dari migration asli: organization, employee beserta user_id dan unit, kepala_unit, peran, darci, group_ceks, program_kerja beserta soft delete, tanggal_pelaksanaan_kegiatan dan aktor. Owner program/event/frekuensi dibentuk sebagai graph model in-memory; test ini tidak menguji constraint mutasi bisnisnya.

Constructor dua widget mengeksekusi query yang menggunakan `tanggal_pelaksanaan_kegiatan.is_active`. Definisinya tidak ditemukan dalam migration lokal. Sebelum menambah kolom pada fixture, dilakukan inspeksi **read-only** `Schema::getColumns` pada koneksi aplikasi tanggal 23 Oktober 2026: kolom fisik tersebut adalah **tinyint(1), NOT NULL, DEFAULT 1**. Fixture SQLite memakai boolean/integer affinity dengan nullability dan default tersebut. Ini bukti kolom tersedia pada koneksi yang diperiksa, bukan bukti kelengkapan riwayat migration atau kesetaraan MySQL–SQLite. Tidak ada migration aplikasi baru atau perubahan schema produksi; kelengkapan riwayat kolom lama merupakan catatan pemeliharaan terpisah.

## Verifikasi hulu ke hilir

- [PicTableReadabilityTest](../../tests/Feature/Tables/PicTableReadabilityTest.php): 39 konfigurasi asli, nama kolom/style yang sah, tidak ada batas karakter pada teks terpilih, serta default kolom pendukung. Render sumber Daftar Materi asli membuktikan teks panjang utuh dan aksi lampiran terlihat/tersembunyi sesuai record.
- [KeterlibatanPanitiaTableTabsTest](../../tests/Feature/Scorecard/KeterlibatanPanitiaTableTabsTest.php): teks tugas panjang pada panitia dan linimasa tetap utuh; kolom Project dapat dimunculkan kembali tanpa kehilangan kedua event; tab sendiri/rekan dan badge count tetap diperiksa.
- Targeted mencakup seluruh Feature/Unit Phases, tabel, navigasi, MonitoringEventPic, monitoring scorecard, anti-IDOR URL, rundown, Cetak serta ekspor Project Report CSV. PDF/Excel/CSV tetap memakai controller/template/helper asli; test terkait menghasilkan dokumen dan memeriksa konten/parameter.
- Tidak ada perubahan route, endpoint API, query, schema runtime, exporter atau template PDF. Aturan lebar baru dibatasi media screen agar tidak masuk ke PDF.

## Hasil dan keterbatasan

- Test konfigurasi/render PIC: **40 test, 245 assertion lulus**.
- Targeted regression: **370 test, 2.005 assertion lulus**, log `storage/framework/testing/pic-table-readability-targeted.log`.
- Full suite `php artisan test --parallel --processes=4 --compact`: **1.260 test, 7.001 assertion lulus; 0 failure, 0 error**, durasi 310,74 detik. Empat proses ini hanya paralelisasi test, bukan delegasi agent. Log `storage/framework/testing/pic-table-readability-full.log`.
- Browser memeriksa [fixture materi PIC](../../tests/Fixtures/PicMaterialReadabilityComponent.php) yang menggunakan kolom dan action produksi, dengan data in-memory: tema terang/gelap, nama panjang, referensi tanpa spasi, menu aksi baris pertama/terakhir, lebar 1280/768/390 piksel, serta scroll horizontal dan aksi sticky pada ponsel. Pada 768/1280 piksel halaman tidak melebar; pada 390 piksel lebar tabel 600 piksel dengan teks minimum 160 piksel, dan scroll tetap di dalam kontainer.
- Bukti lokal: `storage/framework/testing/pic-readability-desktop.png` dan `storage/framework/testing/pic-readability-dark-menu.png` (artefak, tidak di-commit). Preview statis tidak dipakai menjalankan mutasi; kondisi action dan pilihan kolom server diverifikasi melalui Livewire test.
- Seluruh halaman, modal dan isi data nyata pada sesi login PIC **belum diverifikasi visual satu per satu**. Tidak ada klaim seluruh tabel di repositori selesai atau semua scroll horizontal hilang. Tabel anggaran dengan banyak input/faktor perhitungan tetap dapat memerlukan scroll untuk menjaga keterbacaan dan akses kontrol.
