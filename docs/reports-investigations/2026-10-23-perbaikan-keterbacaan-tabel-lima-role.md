# Keterbacaan tabel MANAJEMEN, PENGURUS_YAYASAN, PURCHASING, UNIT dan YAYASAN

## Metadata dan ringkasan

- Tanggal: 23 Oktober 2026.
- Pemicu: pengguna meminta melanjutkan penerapan standar tabel untuk kelima role setelah tahap PLH.
- Cakupan baru: **56 konfigurasi Filament dan 13 tabel Blade**; bukan 69 menu langsung atau tabel unik per role.
- Keputusan sebelumnya: SUPER_ADMIN tidak dihitung sebagai tahap role dan PIC_LINIMASA tetap dilewati.

Nama, deskripsi dan header panjang dibungkus utuh melalui implementasi terpusat. Kolom pendukung ditentukan per tabel dan tetap tersedia melalui pemilih kolom. Tabel bersama dari tahap sebelumnya dipertahankan serta diuji dalam konteks lima role tambahan. Tidak ada perubahan data bisnis, query produksi, izin, handler atau definisi dokumen cetak/ekspor.

## Pemetaan akses dan kronologi

Daftar permission role lokal dibaca tanpa mengubah data/transaksi. Jumlah permission total (bukan jumlah menu):

| Role | Permission | Penekanan tahap ini |
|---|---:|---|
| MANAJEMEN | 52 | Alur project/event, pengajuan dan LPJ memakai tabel bersama; Input Project Manajemen merupakan form, bukan tabel daftar tersendiri |
| PENGURUS_YAYASAN | 276 | Akses baca luas mencakup master, aktivitas pengguna, pemeliharaan, penjadwalan dan rincian keuangan; sebagian menu masih memiliki pembatasan kode tersendiri |
| PURCHASING | 3 | Purchasing Project dan tujuan detail/cetaknya; tiga permission tidak berarti tiga halaman daftar |
| UNIT | 62 | Program kerja/investasi, penjadwalan, keterlibatan dan master fee memakai konfigurasi bersama; organisasi tetap disembunyikan pada Perencanaan Program Kerja sesuai kondisi asli |
| YAYASAN | 69 | Approval Event, project, anggaran dan organisasi memakai konfigurasi bersama; kondisi approval ke Yayasan tetap asli |

Permission tidak dianggap sebagai izin melewati `canAccess()`, policy, kondisi navigasi atau cakupan unit. Activity Log Settings dan Monitoring Duplikat Budget yang dibatasi SUPER_ADMIN dikecualikan. Resource honor arsip yang navigasinya khusus SUPER_ADMIN tidak dihitung sebagai menu kelima role; laporan honor browser yang tersedia tetap menggunakan perbaikan tahap KEUANGAN. BudgetHealthAlerts tidak diubah karena `canView()` selalu false. StatusWarnaKegiatan dan UndanganKegiatan tidak dimasukkan sebagai menu berdasarkan permission yang tidak tersedia. Project Recycle Bin memiliki permission PENGURUS_YAYASAN sehingga kini termasuk; Purchasing Project tetap hanya dinavigasikan PURCHASING/SUPER_ADMIN.

Tidak ada insiden mutasi data atau ID transaksi nyata dalam pekerjaan presentasi ini. Activity log tidak diubah. Baseline dijalankan sebelum perubahan aplikasi; implementasi, pengujian render dan browser dilakukan sesudahnya.

## Akar masalah dan keputusan presentasi

Konfigurasi tersisa belum memakai profil keterbacaan terpusat. Daftar pegawai/siswa dan dashboard sesi memuat rincian pendukung pada tampilan awal. Deskripsi aktivitas dibatasi 100 karakter dan perangkat sesi 50 karakter. Project Recycle Bin membatasi daftar PIC tanpa kontrol perluasan. Batas tersebut dilepas agar nilai lengkap dapat dibaca; daftar PIC Perencanaan Program Kerja yang sudah memiliki kontrol perluasan tetap dipertahankan.

Kolom pilihan tambahan ditentukan sebagai berikut; aturan visibilitas/otorisasi yang sudah ada tidak ditimpa:

| Tabel | Kolom pilihan tambahan | Informasi utama tetap langsung tersedia |
|---|---|---|
| Approved Pengajuan | approved_at | Kebutuhan/tanggal, pengaju, rekening sesuai tab, nominal dan rincian |
| Aktivitas Terbaru | Role dan subjek | Waktu, pengguna, unit, kategori, deskripsi utuh dan Detail |
| Riwayat Sesi | IP dan perangkat | Nama/email, unit, role, aktivitas terakhir |
| Pengguna Online | IP sesi terakhir | Identitas, unit, role, waktu dan jumlah sesi |
| Ekstrakurikuler WS4 | Employee ID | Nama pengajar, kegiatan, unit, posisi, tahun dan jumlah kelas |
| Pegawai | Telepon, email, level jabatan | Kode, nama, unit, jabatan, ikatan kerja dan aktif |
| Item Anggaran | Keterangan | Item, satuan, durasi, budget dan status dapat diedit |
| Kategori Penjadwalan | Contoh kegiatan | Nama kategori, prioritas dan sifat waktu |
| Siswa | Jenis kelamin dan wali kelas | Nama/NIS, kelas, tingkat, unit dan tahun pelajaran |

Preferensi kolom tersimpan tidak direset. Tabel dua/tiga kolom cukup mendapat header terbungkus dan profil teks; tidak dipaksa memiliki kolom pilihan. Seluruh nominal perbandingan pada Monitoring Budget dipertahankan untuk rekonsiliasi, bukan disembunyikan massal.

## Inventaris 56 konfigurasi Filament

Daftar teks dan kolom pilihan berikut eksplisit, bukan aturan pencocokan nama otomatis. Nama adalah nama kolom terdaftar, termasuk relasi dan atribut virtual.

| Konfigurasi asli | TextColumn dibungkus | Pilihan tambahan |
|---|---|---|
| [PurchasingProject](../../app/Filament/Pages/ProgramKerja/PurchasingProject.php) | `nama_program_kerja`, `organization.nama_organization`, `pic` | Tidak ada |
| [ProjectRecycleBin](../../app/Filament/Pages/ProgramKerja/ProjectRecycleBin.php) | `nama_program_kerja`, `organization.nama_organization`, `pic` | Tidak ada |
| [PerencanaanProgramKerja](../../app/Filament/Pages/ProgramKerja/PerencanaanProgramKerja.php) | `nama_program_kerja`, `organization.nama_organization`, `aktor.employee.nama`, `status_perencanaan` | Tidak ada |
| [ApprovedPengajuan](../../app/Filament/Pages/Anggaran/ApprovedPengajuan.php) | `tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization`, `tanggalPelaksanaanKegiatan.nama_kegiatan`, `tanggalPelaksanaanKegiatan.employee.nama`, `ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank`, `rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran`, `keterangan_kebutuhan_anggaran` | `approved_at` |
| [CetakProposal](../../app/Filament/Pages/Anggaran/CetakProposal.php) | `programKerja.organization.nama_organization`, `programKerja.nama_program_kerja`, `nama_kegiatan`, `employee.nama` | Tidak ada |
| [SortAnggaranProgramKerja](../../app/Filament/Pages/Anggaran/SortAnggaranProgramKerja.php) | `itemAnggaran.nama_item_anggaran` | Tidak ada |
| [MonitoringTanggalPelaksanaan](../../app/Filament/Pages/Event/MonitoringTanggalPelaksanaan.php) | `tanggalPelaksanaanKegiatan.nama_kegiatan` | Tidak ada |
| [PerencanaanBerulang](../../app/Filament/Pages/Event/PerencanaanBerulang.php) | Header saja | Tidak ada |
| [AktivitasTerbaruTableWidget](../../app/Filament/Widgets/AktivitasPengguna/AktivitasTerbaruTableWidget.php) | `causer.name`, `causer_roles`, `description`, `subject_info` | `causer_roles`, `subject_info` |
| [RiwayatLoginTableWidget](../../app/Filament/Widgets/AktivitasPengguna/RiwayatLoginTableWidget.php) | `user.name`, `user.email`, `user_roles`, `user_agent` | `ip_address`, `user_agent` |
| [OnlineUsersTableWidget](../../app/Filament/Widgets/AktivitasPengguna/OnlineUsersTableWidget.php) | `name`, `email`, `roles_names` | `latest_session` |
| [MonitoringBudget](../../app/Filament/Widgets/Anggaran/MonitoringBudget.php) | `programKerja.organization.nama_organization`, `nama_kegiatan` | Tidak ada |
| [BranchKelasResource](../../app/Filament/Resources/BranchKelas/BranchKelasResource.php) | `nama_branch`, `employee.nama`, `kelas.nama_kelas` | Tidak ada |
| [BidangsTable](../../app/Filament/Resources/Bidangs/Tables/BidangsTable.php) | `kode_bidang`, `unit.nama_organization`, `nama_bidang` | Tidak ada |
| [BiWeeklyDatesResource](../../app/Filament/Resources/BiWeeklyDates/BiWeeklyDatesResource.php) | `tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja`, `tanggalPelaksanaanKegiatan.nama_kegiatan`, `tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization` | Tidak ada |
| [DefisitsRelationManager](../../app/Filament/Resources/BuktiPengeluarans/RelationManagers/DefisitsRelationManager.php) | `tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization`, `tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.nama_kegiatan` | Tidak ada |
| [CashInsRelationManager](../../app/Filament/Resources/BuktiPenerimaans/RelationManagers/CashInsRelationManager.php) | `tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization`, `tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.nama_kegiatan` | Tidak ada |
| [DarcisTable](../../app/Filament/Resources/Darcis/Tables/DarcisTable.php) | `darci` | Tidak ada |
| [EkstrakurikulerWs4Resource](../../app/Filament/Resources/EkstrakurikulerWs4/EkstrakurikulerWs4Resource.php) | `organization.nama_organization`, `extracurricular_name`, `employee_name`, `position` | `employee_id` |
| [EmployeesTable](../../app/Filament/Resources/Employees/Tables/EmployeesTable.php) | `nama`, `email`, `unit`, `job_position`, `job_level` | `mobile_phone`, `email`, `job_level` |
| [PositionsRelationManager](../../app/Filament/Resources/Employees/RelationManagers/PositionsRelationManager.php) | `job_name`, `job_level_name`, `branch_name` | Tidak ada |
| [ExcludeProjectFromCalculateJpResource](../../app/Filament/Resources/ExcludeProjectFromCalculateJps/ExcludeProjectFromCalculateJpResource.php) | `tanggalPelaksanaanKegiatan.nama_kegiatan`, `tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja`, `tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization` | Tidak ada |
| [FaseAktifitasTable](../../app/Filament/Resources/FaseAktifitas/Tables/FaseAktifitasTable.php) | `fase` | Tidak ada |
| [PengajuanPencairanAnggaranRelationManager](../../app/Filament/Resources/GroupCeks/RelationManagers/PengajuanPencairanAnggaranRelationManager.php) | `tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja`, `tanggalPelaksanaanKegiatan.nama_kegiatan`, `rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran`, `tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization` | Tidak ada |
| [InternalEksternalResource](../../app/Filament/Resources/InternalEksternals/InternalEksternalResource.php) | `kategori` | Tidak ada |
| [ItemAnggaransTable](../../app/Filament/Resources/ItemAnggarans/Tables/ItemAnggaransTable.php) | `nama_item_anggaran`, `satuan_item_anggaran`, `isEditable.name`, `keterangan` | `keterangan` |
| [JenjangResource](../../app/Filament/Resources/Jenjangs/JenjangResource.php) | `jenjang`, `kelas.nama_kelas` | Tidak ada |
| [JoinTanggalPelaksanaanKegiatanResource](../../app/Filament/Resources/JoinTanggalPelaksanaanKegiatans/JoinTanggalPelaksanaanKegiatanResource.php) | `event1.nama_kegiatan`, `event2.nama_kegiatan`, `nama_kegiatan` | Tidak ada |
| [KalenderAkademiksTable](../../app/Filament/Resources/KalenderAkademiks/Tables/KalenderAkademiksTable.php) | `nama_sekolah`, `yayasan` | Tidak ada |
| [KategoriAktorResource](../../app/Filament/Resources/KategoriAktors/KategoriAktorResource.php) | `kategori` | Tidak ada |
| [KategoriItemAnggaransTable](../../app/Filament/Resources/KategoriItemAnggarans/Tables/KategoriItemAnggaransTable.php) | `nama_kategori_item_anggaran`, `satuanKuantitas.satuan_kuantitas`, `satuanFrekuensi.satuan_frekuensi`, `satuanVolume.satuan_volume` | Tidak ada |
| [KategoriOutcomeResource](../../app/Filament/Resources/KategoriOutcomes/KategoriOutcomeResource.php) | `kategori_outcome` | Tidak ada |
| [KategoriProgramKerjaResource](../../app/Filament/Resources/KategoriProgramKerjas/KategoriProgramKerjaResource.php) | `kategori_program_kerja` | Tidak ada |
| [KlasifikasiKebutuhanResource](../../app/Filament/Resources/KlasifikasiKebutuhans/KlasifikasiKebutuhanResource.php) | `klasifikasi_kebutuhan` | Tidak ada |
| [PenjadwalanHariLibursTable](../../app/Filament/Resources/PenjadwalanHariLiburs/Tables/PenjadwalanHariLibursTable.php) | `name` | Tidak ada |
| [PenjadwalanHariPondasisTable](../../app/Filament/Resources/PenjadwalanHariPondasis/Tables/PenjadwalanHariPondasisTable.php) | `name` | Tidak ada |
| [PenjadwalanKategorisTable](../../app/Filament/Resources/PenjadwalanKategoris/Tables/PenjadwalanKategorisTable.php) | `name`, `contoh_kegiatan` | `contoh_kegiatan` |
| [PenyediaKebutuhanResource](../../app/Filament/Resources/PenyediaKebutuhans/PenyediaKebutuhanResource.php) | `penyedia_kebutuhan` | Tidak ada |
| [PeranPanitiaResource](../../app/Filament/Resources/PeranPanitias/PeranPanitiaResource.php) | `peran_panitia` | Tidak ada |
| [PeransTable](../../app/Filament/Resources/Perans/Tables/PeransTable.php) | `peran` | Tidak ada |
| [ProkerIsBinaPrestasiResource](../../app/Filament/Resources/ProkerIsBinaPrestasis/ProkerIsBinaPrestasiResource.php) | `programKerja.nama_program_kerja`, `programKerja.organization.nama_organization` | Tidak ada |
| [ProkerIsEkskurResource](../../app/Filament/Resources/ProkerIsEkskurs/ProkerIsEkskurResource.php) | `programKerja.nama_program_kerja`, `programKerja.organization.nama_organization` | Tidak ada |
| [ProkerIsPendalamanMateriResource](../../app/Filament/Resources/ProkerIsPendalamanMateris/ProkerIsPendalamanMateriResource.php) | `programKerja.nama_program_kerja`, `programKerja.organization.nama_organization` | Tidak ada |
| [QuartalDateResource](../../app/Filament/Resources/QuartalDates/QuartalDateResource.php) | `nama_quartal` | Tidak ada |
| [PengajuanHonorRelationManager](../../app/Filament/Resources/RekapHonorPerOrangs/RelationManagers/PengajuanHonorRelationManager.php) | `kegiatan`, `unit`, `source` | Tidak ada |
| [RoleResource](../../app/Filament/Resources/Roles/RoleResource.php) | `name`, `guard_name`, `team.name` | Tidak ada |
| [SatuanFrekuensisTable](../../app/Filament/Resources/SatuanFrekuensis/Tables/SatuanFrekuensisTable.php) | `satuan_frekuensi` | Tidak ada |
| [SatuanKuantitasTable](../../app/Filament/Resources/SatuanKuantitas/Tables/SatuanKuantitasTable.php) | `satuan_kuantitas` | Tidak ada |
| [SatuanVolumesTable](../../app/Filament/Resources/SatuanVolumes/Tables/SatuanVolumesTable.php) | `satuan_volume` | Tidak ada |
| [SiswasTable](../../app/Filament/Resources/Siswas/Tables/SiswasTable.php) | `nama_lengkap`, `nama_rombongan_belajar`, `organization.nama_organization`, `kelas.nama_kelas`, `branchKelas.employee.nama` | `jenis_kelamin`, `branchKelas.employee.nama` |
| [SumberDanaResource](../../app/Filament/Resources/SumberDanas/SumberDanaResource.php) | `sumber_dana`, `slug` | Tidak ada |
| [TahunPelajaransTable](../../app/Filament/Resources/TahunPelajarans/Tables/TahunPelajaransTable.php) | `tahun_pelajaran` | Tidak ada |
| [TanggalTerakhirApprovePlhsTable](../../app/Filament/Resources/TanggalTerakhirApprovePlhs/Tables/TanggalTerakhirApprovePlhsTable.php) | Header saja | Tidak ada |
| [TujuanKarakterSpiritualResource](../../app/Filament/Resources/TujuanKarakterSpirituals/TujuanKarakterSpiritualResource.php) | `tujuan` | Tidak ada |
| [TujuanStrategisResource](../../app/Filament/Resources/TujuanStrategis/TujuanStrategisResource.php) | `tujuan_strategis` | Tidak ada |
| [UsersTable](../../app/Filament/Resources/Users/Tables/UsersTable.php) | `name`, `email` | Tidak ada |

## Tiga belas tabel Blade dan CSS bersama

- [Monitoring scorecard](../../resources/views/filament/widgets/monitoring/monitoring-scorecard-detail-modal.blade.php): sembilan tabel bersyarat berupa project, event, outcome, output, partisipasi, dua rincian fase dan dua rincian panitia. Sel deskripsi/nama/unit/pegawai/PIC dibungkus eksplisit; jumlah, capaian, progress, tanggal, status dan aksi tetap asli.
- [Detail Evaluasi Kuartal](../../resources/views/filament/pages/evaluasi-kuartal/detail-modal.blade.php): satu tabel dengan varian proposal, budget, output, linimasa dan LPJ. Sel identitas dibungkus; filter/klasifikasi, nilai keuangan, status dan URL tetap asli.
- [Riwayat perubahan](../../resources/views/filament/components/history-table.blade.php), [detail aktivitas](../../resources/views/filament/widgets/activity-log-detail-modal.blade.php), dan [detail linimasa](../../resources/views/filament/components/linimasa-detail.blade.php): tiga tabel dengan header dan teks utuh. Nilai old/new, JSON, fase, PIC, jadwal, status serta link lampiran dipertahankan.

Semuanya memakai `table-readable-headings` dan sel terpilih memakai `table-readable-text`. Pemeriksaan browser menemukan badge unit evaluasi yang `nowrap` meluber ke nominal serta nomor yang terpecah. [Tema bersama](../../resources/views/filament/components/table-readability-theme.blade.php) kini membungkus badge hanya pada sel keterbacaan tabel evaluasi, menjaga nomor minimal 3rem dan kolom nominal terpilih minimal 8rem. Class `table-readable-measure` dipasang eksplisit pada kolom pagu/selisih; ukuran global 6rem untuk Kelas dari tahap sebelumnya tetap berlaku pada konteksnya. CSS baru seluruhnya di dalam media screen. Tidak ada font yang diperkecil, kolom penting dipotong atau perubahan vendor.

## Pengujian dan bukti

Baseline: **643 test / 3.858 assertion PASS**, 104,04 detik. Fokus konfigurasi pertama gagal karena assertion memakai nama method yang tidak tersedia (`isHeaderWrapped`); diperbaiki memakai API Filament terpasang `canHeaderWrap`, tanpa mengubah perilaku aplikasi. Fokus sesudah koreksi: **56 test / 611 assertion PASS**. Fokus lengkap: **71 test / 683 assertion PASS**, 49,54 detik. Angka fokus bertumpang tindih, bukan penjumlahan test unik.

- [RemainingRolesTableReadabilityTest](../../tests/Feature/Tables/RemainingRolesTableReadabilityTest.php) dan [profil eksplisit](../../tests/Fixtures/RemainingRolesReadabilityProfiles.php): 56 konfigurasi produksi, header/teks/pilihan, render pegawai serta pemunculan kembali kontak via column manager, lima kondisi navigasi purchasing/URL cetak/tab baru dan penolakan visibilitas impersonasi untuk kelima role, sembilan tabel monitoring, nilai old/new, evaluasi dan lampiran linimasa.
- [PicTableReadabilityTest](../../tests/Feature/Tables/PicTableReadabilityTest.php): 39 konfigurasi bersama ditambah dataset MANAJEMEN, PENGURUS_YAYASAN, PURCHASING, UNIT dan YAYASAN (195 kasus tambahan). Ini pengujian konstruktor dalam konteks role, bukan pemberian izin setiap menu kepada semua role.
- Fixture [pegawai](../../tests/Fixtures/RemainingRoleEmployeeReadabilityComponent.php), [data detail](../../tests/Fixtures/RemainingRoleDetailData.php) dan [modal Filament](../../tests/Fixtures/RemainingRolesDetailModalComponent.php) memakai konfigurasi/view produksi dengan data dalam memori. Filter referensi pegawai dikeluarkan hanya dari fixture. Mock query linimasa memverifikasi hasil render, bukan SQL FIELD MySQL; query produksi tidak berubah.
- Setup konstruktor menggunakan migration referensi asli; adaptasi SQLite is_active event mengikuti catatan schema drift yang sudah didokumentasikan tahap PIC/PLH. Tidak ada schema produksi baru atau klaim kesetaraan penuh SQLite/MySQL.

Perintah regresi final:

```powershell
php artisan test --parallel --processes=4 --filter="(TableReadabilityTest|TableActionsPresentationTest|HeaderActionsPresentationTest|HonorReportTableActionsTest|Tests.Feature.Phases|Tests.Unit.Phases|Tests.Feature.Security|Tests.Feature.Scorecard|Tests.Unit.Scorecard|OrganizationRefactorTest|MppTeacherAssignmentExportTest|Tests.Feature.Cetak|Tests.Feature.Export|Tests.Feature.Api|Tests.Feature.AktivitasPengguna|Tests.Feature.Evaluasi|ProgramKerjaActivityHistoryTest|Manajemen|Purchasing)" --compact
php artisan test --parallel --processes=4 --filter="(PicTableReadabilityTest|RemainingRolesTableReadabilityTest)" --compact
php artisan test --parallel --processes=4 --compact
```

Regresi luas pertama selesai dengan **1.019 PASS / 2 gagal**, 6.291 assertion, 372,20 detik. Kedua kegagalan berasal dari fixture PURCHASING pada pengujian bersama: query akses investasi asli memerlukan tabel `program_kerja_investasis`. Setup dilengkapi migration asli `2026_04_09_150748_create_program_kerja_investasis_table.php` dan migration foreign key `2026_04_09_152102_add_foreign_on_program_kerja_investasi_table.php`; tidak mengubah query/akses produksi atau melemahkan assert. Targeted final mengulang seluruh PicTableReadabilityTest dan RemainingRolesTableReadabilityTest sebelum full suite. Targeted final: **423 test / 2.816 assertion PASS**, 253,81 detik. Full suite final: **1.693 test / 9.857 assertion PASS**, 514,51 detik, empat proses, **0 failure / 0 error**. Pemeriksaan sintaks PHP, tautan laporan, whitespace dan daftar 71 file sesuai cakupan lulus. Eksekusi sebelum koreksi visual dihentikan dan tidak diklaim sebagai hasil final.

## Hulu-hilir, browser dan batas klaim

Perubahan hanya presentasi layar: query/scoping unit, input, perhitungan/total, format nominal, sorting, pencarian, filter, grouping, pagination, konfirmasi, callback, action, URL/parameter dan otorisasi dipertahankan. Kolom pilihan bukan filter record dan tidak diteruskan ke PDF/Excel/API. Definisi ekspor/cetak tidak diubah; targeted/full suite memeriksa kanal cetak/ekspor/API serta akses Purchasing/Pengurus Yayasan dan alur Manajemen. Tidak ada perubahan layout dokumen, sehingga tidak dilakukan audit visual ulang seluruh PDF/Excel.

Browser memakai fixture terisolasi dengan tabel pegawai asli dan detail evaluasi di dalam modal Filament nyata. Diperiksa pada 1280 px terang/gelap serta 390 px gelap: teks panjang/referensi tanpa spasi utuh, pemilih kolom menampilkan kontak yang opsional, aksi baris pertama/terakhir tetap terlihat setelah scroll, nominal tidak tertimpa badge, Escape menutup modal dan fokus kembali ke pemicu. Pada 390 px lebar dokumen tetap 390 px; tabel pegawai sekitar 809 px dan evaluasi sekitar 1.002 px berada di kontainer scroll. Viewport dikembalikan dan server preview dihentikan. Penyimpanan perubahan pemilih kolom diperiksa lewat test Livewire, bukan POST pada halaman fixture statis.

Tidak ada pemeriksaan sesi login nyata satu per satu untuk kelima role atau setiap tabel master. Sembilan tabel monitoring serta history/linimasa diperiksa server, bukan masing-masing di browser. Tidak mengklaim seluruh tabel repositori selesai atau seluruh scroll hilang pada ponsel. Matriks evaluasi dan konflik tetap memakai perbandingan/kelompok yang sudah diputuskan tahap sebelumnya. Sisa role PIC_LINIMASA tetap dilewati dan SUPER_ADMIN tidak dihitung.

Artefak lokal diabaikan Git: `storage/framework/testing/remaining-roles-*`, termasuk daftar permission, log regresi, preview serta screenshot desktop/modal gelap.
