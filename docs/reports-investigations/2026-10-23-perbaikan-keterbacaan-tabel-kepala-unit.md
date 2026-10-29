# Keterbacaan tabel KEPALA_UNIT

Tanggal: 23 Oktober 2026. Lanjutan [standar AGENTS.md Bagian 5.C](../../AGENTS.md) dan tahap [PIC_EVENT](2026-10-23-perbaikan-keterbacaan-tabel-pic-event.md).

## Inventaris akses dan keputusan

Pembacaan read-only permission role KEPALA_UNIT pada database lokal menghasilkan **111 permission**. Cakupan tambahan ditemukan pada approval project/proposal/perencanaan berulang/report/honor, pengajuan project ke PLH, Monitoring Event, Kelas, Penjadwalan Aktivitas, minggu efektif, serta tiga widget tabel Dashboard Penjadwalan. Permission RevisiProgramKerja dipetakan ke resource ApprovalProgramKerja yang memakai model tersebut, bukan diasumsikan sebagai nama menu.

Permission saja tidak menjamin menu tampil: Kelas masih mengikuti kategori organisasi pendidikan; Dashboard Penjadwalan mempertahankan Shield; resource LinimasaProgramKerja/RealisasiAnggaran tidak memiliki halaman mandiri dan tabelnya berada di detail event. Kalender Akademik memakai kalender, bukan tabel daftar baru. PerencanaanProgramKerja tidak memiliki permission halaman pada role lokal ini sehingga tidak diubah. Tidak ada perubahan role, ACL, navigasi, query, filter atau alur approval.

Tabel resource anggaran, Program Kerja, investasi, event/frekuensi, ekstrakurikuler, honor dan master fee telah memakai profil tahap sebelumnya. Approval LPJ, Nonaktif Event, Project Terlibat/Undangan, widget Monitoring dan Relation Manager event/project tetap menggunakan implementasi bersama. Test 39 konfigurasi PIC/PIC_EVENT diperluas ke KEPALA_UNIT; ini kompatibilitas konstruktor, bukan daftar 39 menu langsung KEPALA_UNIT.

Status, deadline, nominal anggaran/honor, jumlah siswa, supply/demand JP dan tanda konflik tetap utama. Kelas pada minggu efektif dapat disembunyikan pada konfigurasi awal karena nama kelas sudah menjadi judul group. Project pada Top Demand menjadi kolom pilihan; event, unit, kelas sasaran dan demand per kelas tetap terlihat. Metadata audit yang sebelumnya tersembunyi tetap mengikuti preferensi pengguna. Tidak ada reset sesi/pilihan kolom.

## 13 profil Filament tambahan

Semua profil memakai [TableReadability](../../app/Filament/Tables/TableReadability.php), membungkus seluruh header dan teks berikut tanpa mengganti object kolom/handler.

| Tabel | Kolom teks utuh | Kolom pilihan tambahan |
|---|---|---|
| [AjukanKePlh](../../app/Filament/Pages/ProgramKerja/AjukanKePlh.php) | `nama_program_kerja` | Tidak ada |
| [ApprovalProjectReport](../../app/Filament/Pages/ProgramKerja/ApprovalProjectReport.php) | `programKerja.organization.nama_organization`, `programKerja.nama_program_kerja`, `pic` | Tidak ada |
| [ApprovalPerencanaan](../../app/Filament/Pages/Event/ApprovalPerencanaan.php) | `tanggalPelaksanaanKegiatan.nama_kegiatan`, `employee.nama` | Tidak ada |
| [MonitoringEvent](../../app/Filament/Pages/Event/MonitoringEvent.php) | `nama_kegiatan`, `programKerja.organization.nama_organization`, `employee.nama` | Tidak ada |
| [ApprovalHonorKepalaUnit](../../app/Filament/Pages/Honor/ApprovalHonorKepalaUnit.php) | `tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization`, `tanggalPelaksanaanKegiatan.nama_kegiatan`, `kegiatan`, `nama_employee` | Tidak ada |
| [ManageEffectiveWeeks](../../app/Filament/Pages/Penjadwalan/ManageEffectiveWeeks.php) | `penjadwalanEfektif.kelas.nama_kelas` | `penjadwalanEfektif.kelas.nama_kelas` |
| [ApprovalProgramKerjasTable](../../app/Filament/Resources/ApprovalProgramKerjas/Tables/ApprovalProgramKerjasTable.php) | `nama_program_kerja` | Tidak ada |
| [ApprovalProposalsTable](../../app/Filament/Resources/ApprovalProposals/Tables/ApprovalProposalsTable.php) | `tanggalPelaksanaanKegiatan.nama_kegiatan`, `programKerja.nama_program_kerja`, `tanggalPelaksanaanKegiatan.employee.nama` | Tidak ada |
| [KelasTable](../../app/Filament/Resources/Kelas/Tables/KelasTable.php) | `nama_kelas` | Tidak ada |
| [PenjadwalanAktivitasTable](../../app/Filament/Resources/PenjadwalanAktivitas/Tables/PenjadwalanAktivitasTable.php) | `nama`, `organisasi.nama_organization` | Tidak ada |
| [JpKelasStatusTableWidget](../../app/Filament/Widgets/Penjadwalan/JpKelasStatusTableWidget.php) | `nama_kelas` | Tidak ada |
| [JpMingguanTableWidget](../../app/Filament/Widgets/Penjadwalan/JpMingguanTableWidget.php) | `nama_kelas` | Tidak ada |
| [TopDemandProjectWidget](../../app/Filament/Widgets/Penjadwalan/TopDemandProjectWidget.php) | `nama_kegiatan`, `programKerja.nama_program_kerja`, `programKerja.organization.nama_organization`, `kelas_target`, `demand_jp_per_kelas` | `programKerja.nama_program_kerja` |

Tiga kolom ukuran pada Kelas (jumlah siswa, JP/minggu dan durasi/JP) memakai class opt-in `table-readable-measure` dengan lebar minimum 6rem di [CSS bersama](../../resources/views/filament/components/table-readability-theme.blade.php). Pemeriksaan ponsel menemukan judul angka terlalu terdesak; lebar minimum ini menjaga keterbacaan sambil membatasi scroll pada tabel. Font dan nilai angka tidak diubah. CSS hanya berlaku untuk media screen.

## Tujuh tabel Blade tambahan

- [Detail scorecard penjadwalan](../../resources/views/filament/widgets/penjadwalan/penjadwalan-scorecard-detail-modal.blade.php): enam tabel bersyarat berupa rincian kelas, hari libur, Top Demand, distribusi prioritas, kegiatan aktif dan pasangan konflik. Sel nama kelas/unit/event/project/kategori/hari libur/kelas sasaran dibungkus secara eksplisit; perhitungan, persentase, progress bar, angka dan status tetap utuh.
- [Halaman detail konflik](../../resources/views/filament/pages/schedule-conflict/conflict-detail-page.blade.php): nama project/unit serta peserta dibungkus; dua link project, periode dan daftar konflik tetap asli.

Seluruh tabel Blade tersebut memakai `table-readable-headings`. Total perubahan **20 konfigurasi tabel tambahan** (13 Filament + 7 Blade); enam tabel detail JP tampil sesuai data/metrik, bukan selalu bersamaan.

Matriks konflik antarunit pada [ConflictMatrixWidget](../../resources/views/livewire/conflict-matrix-widget.blade.php) diperiksa dan dipertahankan. Matriks membutuhkan sumbu unit serta seluruh angka perpotongan untuk perbandingan; label tidak dipotong dan kontainer sudah menyediakan scroll dengan label unit sticky. Tidak diterapkan penyembunyian unit otomatis. Tabel rincian budget pada EventBudgetDetailsHelper juga mempertahankan kuantitas, harga, sumber dan nominal untuk rekonsiliasi sebagaimana keputusan tahap PIC_EVENT; tidak termasuk tabel baru yang diubah.

## Pengujian dan bukti

- [KepalaUnitTableReadabilityTest](../../tests/Feature/Tables/KepalaUnitTableReadabilityTest.php): 13 konfigurasi produksi, kondisi aksi submit proposal sesuai status, URL tujuan event, teks kelas/referensi panjang, nilai siswa/JP, action view/edit, pemunculan metadata audit, seluruh varian detail JP dan dua link project pada detail konflik.
- [PicTableReadabilityTest](../../tests/Feature/Tables/PicTableReadabilityTest.php): tambahan matriks role KEPALA_UNIT pada 39 konfigurasi bersama.
- [PenjadwalanScorecardDashboardTest](../../tests/Feature/Scorecard/PenjadwalanScorecardDashboardTest.php): helper memakai data database dan role KEPALA_UNIT; HTML detail kini juga diperiksa hanya memuat kelas unit sendiri, bukan kelas unit lain. Assertion isolasi sebelumnya dipertahankan.
- Fixture [Kelas](../../tests/Fixtures/KepalaUnitKelasReadabilityComponent.php), [data JP](../../tests/Fixtures/KepalaUnitSchedulingReadabilityData.php) dan [halaman konflik](../../tests/Fixtures/KepalaUnitConflictReadabilityPage.php) menggunakan konfigurasi/Blade produksi dengan record atau hasil konflik dalam memori. Fixture bukan pengganti pengujian lifecycle otorisasi penuh setiap resource.

Baseline: **506 test / 2.948 assertion PASS**, 126,40 detik. Fokus awal: satu kegagalan karena fixture belum memuat tabel `pj_categories`; setup diperbaiki dengan migration asli `2025_12_05_100724_create_pj_categories_table.php`, tanpa perubahan query produksi. Fokus setelah koreksi: **21 test / 97 assertion PASS** (termasuk scorecard). Fokus final seluruh varian/halaman: **17 test / 87 assertion PASS**. Hasil ini bertumpang tindih dan tidak dijumlahkan sebagai test unik.

Fixture referensi memakai migration asli, termasuk Kelas dan kategori jadwal. Catatan schema drift `is_active` pada fixture event mengikuti bukti fisik dan batas SQLite yang terdokumentasi pada laporan PIC/PIC_EVENT. Tidak ada migration produksi baru. Konstruktor TopDemand pada fixture kelas kosong tidak membuktikan jalur kalkulasi demand dengan kelas terisi; regresi kalkulasi/isolasi diperiksa oleh suite penjadwalan/scorecard terkait.

Perintah final:

```powershell
php artisan test --parallel --processes=4 --filter="(TableReadabilityTest|TableActionsPresentationTest|HeaderActionsPresentationTest|HonorReportTableActionsTest|Tests.Feature.Phases|Tests.Unit.Phases|Tests.Feature.Security|Tests.Feature.Scorecard|Tests.Unit.ScheduleConflict|PenjadwalanEfektifHelperTest|Pola4MenuVisibilityTest|MonitoringEventPicTest|Tests.Feature.Cetak|Tests.Feature.Export|Tests.Feature.Api|EventBudgetDetailsHelperLpjTest)" --compact
php artisan test --parallel --processes=4 --compact
```

Targeted final: **654 test / 3.768 assertion PASS**, 168,52 detik, empat proses. Full suite final: **1.368 test / 7.664 assertion PASS**, 335,49 detik, empat proses, **0 failure / 0 error**. Pemeriksaan sintaks PHP, tautan relatif dokumentasi dan `git diff --check` lulus. Eksekusi sebelumnya yang dihentikan saat koreksi lebar ponsel/pelengkapan varian tidak diklaim sebagai hasil akhir.

## Hulu-hilir dan batas verifikasi

Kolom pilihan layar bukan filter record; tidak diteruskan ke PDF/Excel/API. Query/scoping organisasi, pencarian, grouping, sorting, pagination, tooltip, format nominal/jadwal, konfirmasi, nama action, URL/filter export dan handler persetujuan dipertahankan. Regresi terarah mencakup alur fase, akses/anti-IDOR, penjadwalan/scorecard, cetak, ekspor dan API. Tidak ada perubahan layout PDF/Excel; audit visual ulang seluruh dokumen tidak dilakukan.

Browser fixture pada lebar desktop memuat seluruh kolom utama Kelas tanpa scroll horizontal. Nama panjang dan referensi tanpa spasi membungkus. Tema terang/gelap serta menu Aksi baris pertama/terakhir diperiksa. Pada 390 px, scroll tabel tetap di kontainer dan Aksi tetap sticky; setelah scroll, header serta nilai ukuran dapat dibaca. Rincian kelas/JP serta hari libur memakai Blade asli dalam halaman fixture. Varian Top Demand/prioritas/kegiatan/konflik dan halaman konflik diperiksa server, bukan masing-masing di browser. Viewport dikembalikan setelah pemeriksaan.

Tidak ada pemeriksaan browser satu per satu dengan sesi login KEPALA_UNIT nyata atau focus trap modal Filament penuh. Tidak mengklaim seluruh scroll hilang pada layar sempit atau seluruh tabel repositori selesai. Artefak lokal diabaikan Git: `storage/framework/testing/kepala-unit-readability-*.log`, `kepala-unit-readability-desktop.png`, `kepala-unit-readability-dark-menu.png`, `kepala-unit-readability-mobile.png`.
