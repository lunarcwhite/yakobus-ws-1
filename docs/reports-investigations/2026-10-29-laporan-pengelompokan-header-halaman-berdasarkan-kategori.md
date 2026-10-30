# Pengelompokan header halaman berdasarkan kategori fungsi

- Tanggal: 29 Oktober 2026.
- Pemicu: pengguna menyetujui grouping berdasarkan mapping 13 kategori, setelah meminta rincian Approve/Reject.
- Status: selesai dan terverifikasi; seluruh 2.040 test lulus setelah penyesuaian pencarian action pada test akses Pengurus Yayasan.
- Basis: branch `dev`, commit sebelum implementasi `cf11c886`; working tree bersih saat dimulai.
- Modul terdampak: header halaman persetujuan honor/pencairan/project/event/perencanaan/LPJ/report, navigasi fase, serta pengelolaan Kelas.

## Ringkasan eksekutif

Ditambahkan 14 kelompok kategori pada 11 halaman dengan anggota eksplisit per halaman. Delapan halaman sekarang menaruh Approve/Reject di Persetujuan; event juga memiliki Eskalasi dan Pengajuan, tiga halaman fase memiliki Navigasi, dan View Kelas memiliki Kelola Data untuk Edit/Hapus. Grup yang sudah disepakati sebelumnya dipertahankan. Inventaris akhir berisi 18 halaman yang memiliki kelompok dari 188 deklarasi `getHeaderActions()`; 170 deklarasi lainnya tidak memerlukan grup tambahan karena kosong, tunggal, atau berbeda fungsi.

Tidak dibuat pengelompokan global atau klasifikasi runtime berdasarkan nama action. Aksi tunggal, status dan panduan tetap langsung. Pengecualian tombol linimasa tetap berlaku, termasuk `submit_pelaksanaan` yang dapat berlabel Generate Linimasa Pelaksanaan. Perubahan hanya presentasi dan penyesuaian pencarian action pada test. Aturan AGENTS.md Bagian 5.D diselaraskan dengan keputusan pengguna terbaru yang menggantikan kewajiban lama untuk selalu menampilkan Approve/Reject langsung.

## Entitas dan cakupan perubahan

Tidak ada data produksi atau record bisnis yang dimutasi. Tidak ada perubahan migration, tabel, query, model, layanan approval, route, isi cetak/ekspor atau policy. Entitas yang diproses action tetap mengikuti implementasi asal: honor non-ekskur, pengajuan pencairan, Program Kerja, event, frekuensi pelaksanaan, LPJ, Project Report, dan Kelas.

| Halaman sumber | Kelompok baru | Anggota (nama action asli) |
|---|---|---|
| [ViewHonorNonEkskur](../../app/Filament/Resources/HonorNonEkskurs/Pages/ViewHonorNonEkskur.php) | Persetujuan | `approve`, `reject` |
| [ViewPengajuanPencairanAnggaran](../../app/Filament/Resources/PengajuanPencairanAnggarans/Pages/ViewPengajuanPencairanAnggaran.php) | Persetujuan | `approve`, `reject` |
| [ViewProgramKerja](../../app/Filament/Resources/ProgramKerjas/Pages/ViewProgramKerja.php) | Persetujuan | `Reject project`, `approveProgramKU`, `approveProgramPlh`, `rejectProgramPlh` |
| [ViewProjectReport](../../app/Filament/Resources/ProgramKerjas/Pages/ViewProjectReport.php) | Persetujuan | `approve_project_report`, `reject_project_report` |
| [ViewLpj](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php) | Navigasi | `go_to_pelaksanaan`, `back` |
| [ViewLpj](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php) | Persetujuan | `approve_lpj`, `reject_lpj` |
| [ViewTanggalFrekuensiPelaksanaanProject](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewTanggalFrekuensiPelaksanaanProject.php) | Persetujuan | `approve_perencanaan`, `reject_perencanaan` |
| [ViewProjectManajemen](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewProjectManajemen.php) | Persetujuan | `ApproveKeuangan`, `reject_event_keuangan` |
| [ViewTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php) | Persetujuan | `submit_event_kepala_unit`, `reject_event`, `submit_event_unit`, `ApproveKeuangan`, `RejectED`, `ApproveYayasan`, `RejectYayasan`, `reject_event_keuangan` |
| [ViewTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php) | Eskalasi | `EskalasiKeED`, `EskalasiKeYayasan` |
| [ViewTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php) | Pengajuan | `submit_event`, `resubmit_event` |
| [ViewKelas](../../app/Filament/Resources/Kelas/Pages/ViewKelas.php) | Kelola Data | `edit`, `delete` |
| [ViewPelaksanaan](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPelaksanaan.php) | Navigasi | `go_to_persiapan`, `go_to_lpj`, `back` |
| [ViewPersiapan](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPersiapan.php) | Navigasi | `go_to_pelaksanaan`, `back` |

Nama kategori adalah fungsi bersama, bukan daftar dropdown yang harus muncul semua pada setiap halaman. Aksi gabungan Approve dan Ajukan event tetap satu action di Persetujuan; variasi eskalasinya juga tetap satu action. Eskalasi eksplisit ke ED/Yayasan dikelompokkan terpisah, sedangkan Submit dan Submit Ulang event berada di Pengajuan. View/Lihat tidak dicampur dengan Hapus karena termasuk navigasi. Grup Kelola Data Siswa dan Administrasi LPJ yang sebelumnya disepakati tetap dipertahankan.

## Kronologi dan analisis

1. Commit terakhir dan working tree diperiksa sebelum perubahan; basis mencakup grouping Siswa/Administrasi LPJ dan audit kategori terbaru.
2. Baseline presentasi header dan baseline alur bisnis dijalankan sebelum perubahan. Perintah baseline bisnis pertama di sandbox tidak dapat membuka bootstrap `vendor/autoload.php`; pengulangan di luar sandbox lulus.
3. Inventaris statis 188 deklarasi digunakan untuk memilih anggota secara eksplisit pada 11 halaman. Definisi action dipindahkan utuh ke factory terpusat, bukan dibuat ulang.
4. Definisi header dinormalisasi melalui AST untuk membandingkan seluruh action dan kode non-header dengan basis Git. Semua 72 ekspresi action asal pada 11 halaman tetap identik; perbedaan adalah pembungkus serta susunan kategori.
5. Test konfigurasi diperluas dan pencarian action lama diperbaiki agar menelusuri `ActionGroup`. Assertion bisnis tetap dipertahankan. Schema frekuensi pada fixture event memakai migration asli, dan test modal memakai assertion field/schema karena Filament memperbarui modal melalui partial render Livewire.

6. Full suite pertama menyelesaikan seluruh 2.040 test: 2.039 lulus dan satu gagal karena PengurusYayasanAccessTest masih memanggil `getName()` pada grup. Test diubah hanya pada pencarian action melalui `getFlatActions()`; assertion larangan submit tetap utuh. Test file tersebut kemudian lulus 5 test/43 assertion. Seluruh suite diulang dengan empat worker setelah memeriksa isolasi SQLite in-memory, suffix disk fake per token worker dan lokasi artefak test.

Kebutuhan perubahan berasal dari keputusan presentasi pengguna, bukan perubahan alur persetujuan. Tidak ada analisis activity log atau identifikasi pelaku transaksi karena data bisnis tidak diubah.

## Perilaku dan otorisasi yang dipertahankan

- Factory [PageHeaderActionGroup](../../app/Filament/Actions/PageHeaderActionGroup.php) tetap meneruskan instance action yang sama ke implementasi terpusat; hanya komentar cakupannya disesuaikan.
- Nama, handler, schema/form, URL/filter/parameter, tujuan record, tab baru, konfirmasi, callback, warna/icon, visibilitas, disabled, dan otorisasi tetap berasal dari definisi action asal.
- Persetujuan disembunyikan ketika kedua aksi pencairan tidak tersedia. Kondisi per aksi dan per tahap tetap menentukan ketersediaan; kelompok bukan pengganti kontrol server.
- URL navigasi frekuensi/LPJ tetap memakai record yang sama. Label LPJ Event/LPJ Event (Cicil), warna dan tooltip tetap reaktif terhadap status submit pelaksanaan.
- Import dari Penggunaan Budget pada LPJ tetap `visible(false)`. Menu Administrasi LPJ tetap khusus kondisi Super Admin yang sudah berlaku.
- Tombol header tabel linimasa dan handler Generate/Submit Pelaksanaan tidak dimasukkan ke kategori baru.

## Verifikasi hulu ke hilir

| Kanal | Bukti / hasil |
|---|---|
| Konfigurasi header asli | 18 halaman yang mempunyai kelompok diuji; keanggotaan eksplisit, aksi langsung dan registrasi bernama diperiksa |
| Ketersediaan persetujuan | Closure asli pencairan dijalankan pada empat status enum dan dua kondisi izin; grup kosong tersembunyi, konfirmasi tetap aktif |
| Modal Livewire | Header pencairan asli dirender melalui fixture; modal approve Transfer Langsung dan reject dipasang dengan field wajib bank, tanggal pembayaran dan alasan reject |
| Handler pencairan asli | Closure approve/reject dipanggil dengan record model mock, ekspektasi update status/timestamp dan pembuatan catatan penolakan untuk pengguna yang sama; bukan transaksi pencairan nyata |
| Navigasi | URL record LPJ, label, warna dan tooltip reaktif diperiksa pada kondisi pelaksanaan belum/sudah disubmit |
| Alur bisnis / keamanan | Perencanaan, Project, Event, LPJ, Project Report, honor, pencairan, akses lintas unit/anti-IDOR dan pembatalan Super Admin masuk targeted test |
| Linimasa | Test Generate/Submit Pelaksanaan tetap memeriksa perubahan label, handler dan kondisi fase; test header tabel turut dijalankan |
| PDF / Excel / CSV | Targeted test mencakup CetakProgramKerjaTest dan ProjectReportCsvExportTest; konsistensi preview web/PDF/Excel dan akses CSV lulus. Tidak ada perubahan implementasi keluaran atau filter |
| Browser | Fixture terisolasi memakai render komponen Filament asli dan aset proyek; tema terang/gelap, lebar normal browser dan iframe viewport 390px, menu Persetujuan, label panjang Perencanaan, fokus Tab dan penutupan Escape diperiksa |

Browser tidak memakai login nyata seluruh role atau seluruh halaman produksi. Fixture memakai record in-memory dan tidak mengirim approval/reject melalui browser. Pengujian form/handler dilakukan pada test di atas. Server lokal sementara, tab dan tiga aset preview di `public/` sudah dibersihkan setelah pemeriksaan.

## Hasil pengujian

- Baseline presentasi: **19 passed, 124 assertions**.
- Baseline alur bisnis: **49 passed, 275 assertions**.
- Targeted setelah perubahan: **157 passed, 1.034 assertions**, 173,35 detik.
- Targeted tambahan setelah temuan regresi: **5 passed, 43 assertions** pada PengurusYayasanAccessTest.
- Full suite awal: **1 failed, 2.039 passed, 13.211 assertions**, 1.903,13 detik; penyebab dan penyesuaian test dicatat di atas.
- Full regression akhir: **2.040 passed, 13.215 assertions, 0 failure/error**, 668,04 detik, empat worker paralel. Jumlah test sama dengan daftar lengkap suite (2.040); tidak ada filter atau pengecualian test.
- Pemeriksaan AST: **11 halaman, 72 ekspresi action asli identik, seluruh kode non-header identik**.
- Pemeriksaan dokumentasi/format: tautan lokal dan `git diff --check` diperiksa sebelum commit.

Perintah targeted mencakup dua test header halaman, HeaderActionsPresentationTest, ViewTanggalPelaksanaanKegiatanActionTest, SubmitPelaksanaanGenerateLinimasaTest, RecurringEventPlanCopyTest, ProgramKerjaApprovalFlowTest, PengajuanPencairanApprovalFlowTest, HonorApprovalFlowTest, LpjApprovalFlowTest, ProjectReportFlowTest, ProjectReportCsvExportTest, SuperAdminLpjAndCancelApprovalTest, LpjRejectionAwarenessTest, ProjectUndanganTerlibatAccessTest, UrlAntiIdorAccessTest dan CetakProgramKerjaTest. Full suite awal menggunakan `php artisan test --compact`; pengulangan akhir menggunakan `php artisan test --parallel --processes=4 --compact`. Log lokal berada di `storage/framework/testing/header-category-{baseline,targeted,yayasan,full-suite,full-suite-final}.log` dan tidak dimasukkan ke Git.

## Berkas rujukan

- [Aturan header halaman pada AGENTS.md](../../AGENTS.md).
- [Mapping kategori sebelum implementasi](2026-10-29-laporan-audit-kategori-tombol-header-halaman.md).
- [Test konfigurasi dan akses header halaman](../../tests/Feature/Tables/PageHeaderActionsPresentationTest.php).
- [Test perilaku kategori](../../tests/Feature/Tables/PageHeaderCategoryBehaviorTest.php).
- [Fixture header pencairan asli](../../tests/Fixtures/CategorizedHeaderActionsPage.php).
- [Tema header halaman yang dipertahankan](../../resources/views/filament/components/page-header-actions-theme.blade.php).
