# Mapping kategori tombol header halaman

- Tanggal audit: 29 Oktober 2026.
- Pemicu: pengguna meminta daftar tombol dan kategorinya setelah membahas Approve/Reject.
- Status snapshot audit: pemetaan statis selesai sebelum keputusan grouping tambahan. Pengguna kemudian menyetujui implementasi; lihat [laporan tindak lanjut](2026-10-29-laporan-pengelompokan-header-halaman-berdasarkan-kategori.md).
- Basis: branch `dev`, commit `0aa0f249`.
- Cakupan: deklarasi header halaman di `app/Filament/`; bukan aksi header tabel, per baris, form, maupun modal.

## Ringkasan

Tombol header halaman dapat dipetakan ke 13 fungsi di bawah. Ini merupakan inventaris untuk memilih pengelompokan selanjutnya; tidak mengubah aplikasi atau aturan AGENTS.md. Tombol utama Submit/Approve/Reject, navigasi, status dan panduan masih mengikuti aturan tampil langsung pada AGENTS.md Bagian 5.D. Pengecualian tombol linimasa tetap berlaku.

Ditemukan 188 deklarasi `getHeaderActions()` aktif, dengan 320 kemunculan aksi dalam sumber setelah menelusuri anak grup dan mengeluarkan 19 spread induk. Angka ini mencakup pengulangan CRUD/panduan, aksi tersembunyi, dan factory/helper; bukan 320 tombol unik atau tombol yang tampil bersamaan. Tiga halaman Role memakai API lama `getActions()` dan dicatat terpisah. File backup dikecualikan.

## Kategori fungsi dan contoh tombol

| No. | Kategori | Tombol yang ditemukan / contoh label | Kedudukan pada snapshot sebelum implementasi |
|---|---|---|---|
| 1 | Persetujuan | Approve, Reject, Approve/Reject Project, Approve/Reject Perencanaan, Approve/Reject LPJ, Approve/Reject Project Report; Approve dan Ajukan event | Aksi utama tampil langsung; beberapa label menggabungkan persetujuan dan pengajuan |
| 2 | Pengajuan dan validasi | Ajukan Project, Submit proposal event, Ajukan kembali proposal event, Resubmit Proposal, Submit Perencanaan, Submit/Submit Ulang LPJ Event, Submit/Submit Ulang Project Report, Submit Pelaksanaan Event, Validasi Data | Aksi utama sesuai fase/status |
| 3 | Eskalasi | Eskalasi ke Executive Director, Eskalasi ke Yayasan, Approve dan Ajukan event (Eskalasi) | Proses lanjutan; tombol gabungan bersinggungan dengan kategori 1 dan 2 |
| 4 | Administrasi dan koreksi status | Batalkan Submit LPJ, Ubah Status LPJ (Super Admin), Batalkan Submit Project Report, Kembalikan ke Perencanaan (Super Admin) | Dua aksi LPJ sudah berada di Administrasi LPJ; lainnya mengikuti halaman asal |
| 5 | Pengelolaan record | Tambah/Create, Edit/Ubah, Hapus/Delete, Input Project, Buat project design, Ganti PIC Project | CRUD dan pengelolaan pemilik record; label bawaan Filament mengikuti terjemahan runtime |
| 6 | Perencanaan dan penarikan data | Salin Rencana dari Pelaksanaan Sebelumnya, Tarik Data, Ubah Tanggal & Waktu, Ubah Panitia, Ubah Daftar Materi, Ubah SDM Non Panitia, Ubah Kebutuhan / Sarpras, Ubah Rundown Acara | Salin rencana dan Ubah Perencanaan sudah dikelompokkan pada halaman perencanaan frekuensi |
| 7 | Pemeliharaan dan sinkronisasi | Sync Branch Kelas, Sync Data Pegawai/Unit/Ekskur, Sync Ekstrakurikuler, Sync MPP Teacher Assignments, Sync Master PM/Bina Prestasi, Sync Honor WS-2, Tarik Data Ekskur WS-2, Perbaiki Kode Bidang, Bersihkan Duplikat, Perbaiki Budget Tanpa Event (NULL), Cleansing Frekuensi & Pencairan, Tarik Monitoring ID (Fix Data) | Sebagian sudah masuk Pemeliharaan; sinkronisasi siswa masuk Kelola Data Siswa |
| 8 | Impor | Import data siswa, Import Excel Data Hari Libur/Kategori Project/Master Kategori Project/Seeder, Import data tujuan, Import Status Warna | Sebagian masuk Kelola Data Siswa atau Impor / Ekspor; Import dari Penggunaan Budget pada LPJ sengaja nonaktif |
| 9 | Cetak dan ekspor | Cetak Receipt, Cetak BKM/BKK, Cetak Kwitansi Defisit, Cetak Project Report, Export CSV Report/Seluruh Project, Export Rapor Kuartal (.xlsx), Export Jadwal Pelaksanaan, Export Sebaran Fase Event, Cetak / Export Kalender Keterlibatan, Export Status Warna, Export Event Tanpa Sumber Dana, Preview & Print | Sebagian sudah masuk Cetak atau Ekspor / Cetak; satu aksi keluaran dapat tetap langsung |
| 10 | Navigasi | Kembali, Lihat Project, Lihat event, Lihat LPJ, Persiapan Event, Pelaksanaan Event, Kembali ke perencanaan, Monitoring Duplikat Budget | Navigasi ke halaman/fase lain; `ViewAction` bawaan termasuk di sini |
| 11 | Informasi status | Status Perencanaan, Status LPJ, Status Approval/Proposal, Status Persiapan Event, indikator sudah disubmit | Indikator dapat berbentuk tombol disabled; bukan perintah persetujuan |
| 12 | Catatan dan revisi | Tambah Catatan, Catatan dari Executive Director | Masukan atau informasi revisi sesuai kondisi asal |
| 13 | Bantuan | Panduan halaman ini | Bantuan kontekstual langsung |

Kategori di atas bukan instruksi membuat 13 dropdown. Anggota harus dipilih per halaman berdasarkan fungsi dan kondisi nyata. Dropdown yang sudah ada bisa mencakup dua fungsi, misalnya Kelola Data Siswa berisi impor dan sinkronisasi. Tombol gabungan juga tidak boleh diduplikasi menjadi beberapa aksi hanya karena bersinggungan dengan beberapa kategori.

## Rincian Approve/Reject pada delapan halaman

| Halaman / kelas | Tombol persetujuan dan penolakan |
|---|---|
| ViewHonorNonEkskur | Approve; Reject |
| ViewPengajuanPencairanAnggaran | Approve; Reject |
| ViewProgramKerja | Approve Project (Kepala Unit dan PLH); Reject project/Reject Project |
| ViewProjectReport | Approve Project Report; Reject Project Report |
| ViewLpj | Approve LPJ; Reject LPJ |
| ViewTanggalFrekuensiPelaksanaanProject | Approve Perencanaan; Reject Perencanaan |
| ViewProjectManajemen | Approve (Keuangan); Reject event |
| ViewTanggalPelaksanaanKegiatan | Approve dan Ajukan event; Approve dan Ajukan event (Eskalasi); Approve (Keuangan/Yayasan); Reject event pada tahap terkait |

Satu label bisa dipakai oleh action berbeda untuk role atau tahap berbeda, misalnya `ApproveKeuangan`, `ApproveYayasan`, `RejectED`, dan `RejectYayasan`. Jangan menyatukannya menjadi satu handler. Label sama tidak berarti kondisi akses sama. Eskalasi ke Executive Director/Yayasan dicatat tersendiri sebagai proses lanjutan.

## Batas dan kondisi khusus

- Ini audit sumber, bukan simulasi login seluruh role dan status. Daftar tidak memaksa aksi hidden menjadi terlihat dan tidak menilai ulang izin bisnis.
- `submit_pelaksanaan` bisa berlabel Generate Linimasa Pelaksanaan atau Submit Pelaksanaan Event berdasarkan kondisi. Aksi ini bersinggungan dengan linimasa; tetap langsung sesuai keputusan pengguna.
- Submit LPJ dan Project Report dapat berganti menjadi Submit Ulang. Daftar sumber tetap menghitung masing-masing satu deklarasi.
- `import_penggunaan_anggaran` pada LPJ mempunyai `visible(false)`; dicatat sebagai sumber nonaktif, bukan tombol yang tersedia bagi pengguna.
- Nama CRUD default pada lampiran adalah nama factory. Label runtime terlokalisasi; bukan seluruhnya label literal yang ditulis di kode.
- Enam tombol linimasa yang sudah diputuskan langsung tidak diusulkan masuk grup baru. Header tabel linimasa berada di luar inventaris header halaman ini.

## Entitas, kronologi dan analisis

Tidak ada record, tabel database, ID transaksi, unit, ataupun activity log yang dibaca atau diubah. Objek audit adalah deklarasi UI, factory action dan helper. Pada 29 Oktober 2026, inventaris sebelumnya diperbarui terhadap commit terakhir agar perubahan Siswa dan Administrasi LPJ ikut tercatat, lalu label, grup anak, indikator dan tindakan gabungan dibedakan. Tidak ditemukan atau diklaim bug bisnis dalam audit ini. Banyaknya deklarasi berasal dari penyebaran header pada halaman list/view/edit dan pengulangan aksi framework; jumlah deklarasi bukan jumlah menu yang perlu dibuat.

## Verifikasi dan tindak lanjut

- Ekstraksi AST terhadap metode aktif; anak grup ditelusuri, return di dalam callback tidak dihitung sebagai header, dan file backup dikecualikan.
- Factory bantuan/persetujuan/pengajuan/catatan dan helper Tarik Data dirujuk untuk menafsirkan tombol yang tidak mempunyai label literal di pemanggil.
- Hanya laporan dan indeks laporan berubah. Tidak ada perubahan handler, query, otorisasi, route, parameter atau keluaran PDF/Excel. Tidak ada pengujian runtime/browser baru atau full suite pada audit dokumentasi ini.
- Pemeriksaan dokumen: tinjau isi, tautan lokal dan `git diff --check`.
- Pada saat audit ini disusun, tindak lanjut menunggu pilihan pengguna. Pengguna kemudian menyetujui grouping kategori, termasuk Approve/Reject; hasil implementasi dicatat pada [laporan tindak lanjut](2026-10-29-laporan-pengelompokan-header-halaman-berdasarkan-kategori.md). Isi inventaris di bawah tetap merupakan snapshot basis audit.

## Lampiran: inventaris sumber per halaman

Kolom tombol mempertahankan struktur grup dengan tanda `Grup → [anggota]`. Identitas teknis dicantumkan bila label tidak literal; factory custom disingkat untuk menghindari menampilkan seluruh closure. `parent` adalah spread induk, bukan tombol tambahan. Tautan menunjuk file sumber; nomor baris metode dicantumkan sebagai referensi snapshot.

| Sumber | Baris metode | Tombol / struktur header |
|---|---|---|
| [DashboardAnggaran](../../app/Filament/Pages/Anggaran/DashboardAnggaran.php) | 139 | Export Event Tanpa Sumber Dana (`export_missing_sumber_dana`) |
| [PengajuanAnggaran](../../app/Filament/Pages/Anggaran/PengajuanAnggaran.php) | 43 | Panduan halaman ini |
| [PengambilanDana](../../app/Filament/Pages/Anggaran/PengambilanDana.php) | 91 | Panduan halaman ini |
| [TransferPengajuan](../../app/Filament/Pages/Anggaran/TransferPengajuan.php) | 63 | Panduan halaman ini |
| [LaporanHonorBinaPrestasiAkademik](../../app/Filament/Pages/BinaPrestasi/LaporanHonorBinaPrestasiAkademik.php) | 41 | Panduan halaman ini; `parent::getHeaderActions()` |
| [LaporanHonorBinaPrestasiNonAkademik](../../app/Filament/Pages/BinaPrestasi/LaporanHonorBinaPrestasiNonAkademik.php) | 41 | Panduan halaman ini; `parent::getHeaderActions()` |
| [Dashboard](../../app/Filament/Pages/Dashboard.php) | 53 | Import Excel Data Seeder (`(ExcelImportAction)`) |
| [LaporanKehadiranPelatihEkskur](../../app/Filament/Pages/Ekskur/LaporanKehadiranPelatihEkskur.php) | 40 | Panduan halaman ini; `parent::getHeaderActions()` |
| [DashboardEvaluasiKuartal](../../app/Filament/Pages/EvaluasiKuartal/DashboardEvaluasiKuartal.php) | 124 | Export Rapor Kuartal (.xlsx) (`export_excel`) |
| [ApprovalLpj](../../app/Filament/Pages/Event/ApprovalLpj.php) | 36 | Panduan halaman ini; `parent::getHeaderActions()` |
| [ApprovalPerencanaan](../../app/Filament/Pages/Event/ApprovalPerencanaan.php) | 41 | Panduan halaman ini; `parent::getHeaderActions()` |
| [ListFrekuensiLpj](../../app/Filament/Pages/Event/ListFrekuensiLpj.php) | 38 | Panduan halaman ini; Kembali (`back`) |
| [ListFrekuensiPelaksanaan](../../app/Filament/Pages/Event/ListFrekuensiPelaksanaan.php) | 38 | Kembali (`back`) |
| [ListFrekuensiPenggunaanAnggaran](../../app/Filament/Pages/Event/ListFrekuensiPenggunaanAnggaran.php) | 38 | Kembali (`back`) |
| [ListFrekuensiPersiapan](../../app/Filament/Pages/Event/ListFrekuensiPersiapan.php) | 38 | Kembali (`back`) |
| [LpjEvent](../../app/Filament/Pages/Event/LpjEvent.php) | 46 | Panduan halaman ini; `parent::getHeaderActions()` |
| [MonitoringDuplikatBudget](../../app/Filament/Pages/Event/MonitoringDuplikatBudget.php) | 35 | Kembali (`back`); Pemeliharaan → [Bersihkan Semua Duplikat Budget (`clean_all_duplicates`); Perbaiki Budget Tanpa Event (NULL) (`repair_null_events`)] |
| [MonitoringEvent](../../app/Filament/Pages/Event/MonitoringEvent.php) | 69 | Pemeliharaan → [Monitoring Duplikat Budget (`monitoring_duplikat_budget`); Cleansing Frekuensi & Pencairan (`cleansing_frekuensi`)]; Impor / Ekspor → [Import Status Warna (`import_status_warna_kegiatan`); Export Status Warna (`export_status_warna_kegiatan`); Export Jadwal Pelaksanaan (`export_jadwal`)] |
| [MonitoringTanggalPelaksanaan](../../app/Filament/Pages/Event/MonitoringTanggalPelaksanaan.php) | 34 | Kembali (`back`); Bersihkan Duplikat Kosong (`clean_duplicates`) |
| [PerencanaanBerulang](../../app/Filament/Pages/Event/PerencanaanBerulang.php) | 37 | Panduan halaman ini; `parent::getHeaderActions()` |
| [ApprovalHonorKepalaUnit](../../app/Filament/Pages/Honor/ApprovalHonorKepalaUnit.php) | 53 | Panduan halaman ini; `parent::getHeaderActions()` |
| [ApprovalHonorKeuangan](../../app/Filament/Pages/Honor/ApprovalHonorKeuangan.php) | 1086 | Panduan halaman ini; Pemeliharaan → [Sync Honor WS-2 (`tarik_data_honor_ws2`); Tarik Monitoring ID (Fix Data) (`fix_data_ws2`); Tarik Data Ekskur WS-2 (`tarik_data_ekskur`)] |
| [HonorEvent](../../app/Filament/Pages/Honor/HonorEvent.php) | 47 | Panduan halaman ini; `parent::getHeaderActions()` |
| [RekapHonorPerUnit](../../app/Filament/Pages/Honor/RekapHonorPerUnit.php) | 44 | Panduan halaman ini; `parent::getHeaderActions()` |
| [DashboardMonitoring](../../app/Filament/Pages/MonitoringKeterlibatan/DashboardMonitoring.php) | 142 | Ekspor / Cetak → [Cetak / Export Kalender Keterlibatan (`cetak_kalender_keterlibatan`); Export Sebaran Fase Event (`export_sebaran_fase`)] |
| [LaporanHonorPendalamanMateri](../../app/Filament/Pages/PendalamanMateri/LaporanHonorPendalamanMateri.php) | 41 | Panduan halaman ini; `parent::getHeaderActions()` |
| [TransferCashIn](../../app/Filament/Pages/Penerimaan/TransferCashIn.php) | 50 | Panduan halaman ini; `parent::getHeaderActions()` |
| [TransferDefisit](../../app/Filament/Pages/Penerimaan/TransferDefisit.php) | 51 | Panduan halaman ini; `parent::getHeaderActions()` |
| [PerencanaanProgramKerja](../../app/Filament/Pages/ProgramKerja/PerencanaanProgramKerja.php) | 47 | Panduan halaman ini; `parent::getHeaderActions()` |
| [ProjectReport](../../app/Filament/Pages/ProgramKerja/ProjectReport.php) | 218 | Export Seluruh Project (CSV) (`export_all_project_report_csv`) |
| [ManageActivityLogSettings](../../app/Filament/Resources/ActivityLogSettings/Pages/ManageActivityLogSettings.php) | 13 | Tambah Aturan Logging (`(CreateAction)`) |
| [EditAnggaranProgramKerja](../../app/Filament/Resources/AnggaranProgramKerjas/Pages/EditAnggaranProgramKerja.php) | 174 | `(ViewAction)`; `(DeleteAction)` |
| [ViewAnggaranProgramKerja](../../app/Filament/Resources/AnggaranProgramKerjas/Pages/ViewAnggaranProgramKerja.php) | 34 | Ajukan Project (`ajukanProgram`); `(EditAction)` |
| [ListApprovalAnggaranTambahans](../../app/Filament/Resources/ApprovalAnggaranTambahans/Pages/ListApprovalAnggaranTambahans.php) | 29 | Tidak ada aksi |
| [EditApprovalProgramKerjaPLH](../../app/Filament/Resources/ApprovalProgramKerjaPLHS/Pages/EditApprovalProgramKerjaPLH.php) | 13 | Tidak ada aksi |
| [ListApprovalProgramKerjaPLHS](../../app/Filament/Resources/ApprovalProgramKerjaPLHS/Pages/ListApprovalProgramKerjaPLHS.php) | 13 | Tidak ada aksi |
| [EditApprovalProgramKerja](../../app/Filament/Resources/ApprovalProgramKerjas/Pages/EditApprovalProgramKerja.php) | 14 | `(ViewAction)`; `(DeleteAction)` |
| [ListApprovalProgramKerjas](../../app/Filament/Resources/ApprovalProgramKerjas/Pages/ListApprovalProgramKerjas.php) | 13 | Tidak ada aksi |
| [ViewApprovalProgramKerja](../../app/Filament/Resources/ApprovalProgramKerjas/Pages/ViewApprovalProgramKerja.php) | 13 | `(EditAction)` |
| [EditApprovalProposal](../../app/Filament/Resources/ApprovalProposals/Pages/EditApprovalProposal.php) | 14 | `(ViewAction)`; `(DeleteAction)` |
| [ListApprovalProposals](../../app/Filament/Resources/ApprovalProposals/Pages/ListApprovalProposals.php) | 18 | Tidak ada aksi |
| [ViewApprovalProposal](../../app/Filament/Resources/ApprovalProposals/Pages/ViewApprovalProposal.php) | 13 | `(EditAction)` |
| [ManageBiWeeklyDates](../../app/Filament/Resources/BiWeeklyDates/Pages/ManageBiWeeklyDates.php) | 13 | `(CreateAction)` |
| [EditBidang](../../app/Filament/Resources/Bidangs/Pages/EditBidang.php) | 19 | `(DeleteAction)` |
| [ListBidangs](../../app/Filament/Resources/Bidangs/Pages/ListBidangs.php) | 15 | Perbaiki Kode Bidang; Tambah Bidang (`(CreateAction)`) |
| [ManageBranchKelas](../../app/Filament/Resources/BranchKelas/Pages/ManageBranchKelas.php) | 15 | Sync Branch Kelas; `(CreateAction)` |
| [EditBuktiPenerimaan](../../app/Filament/Resources/BuktiPenerimaans/Pages/EditBuktiPenerimaan.php) | 14 | `(ViewAction)`; `(DeleteAction)`; Cetak (`cetak`) |
| [ListBuktiPenerimaans](../../app/Filament/Resources/BuktiPenerimaans/Pages/ListBuktiPenerimaans.php) | 13 | `(CreateAction)` |
| [ViewBuktiPenerimaan](../../app/Filament/Resources/BuktiPenerimaans/Pages/ViewBuktiPenerimaan.php) | 13 | `(EditAction)`; Cetak (`cetak`) |
| [EditBuktiPengeluaran](../../app/Filament/Resources/BuktiPengeluarans/Pages/EditBuktiPengeluaran.php) | 14 | `(ViewAction)`; `(DeleteAction)` |
| [ListBuktiPengeluarans](../../app/Filament/Resources/BuktiPengeluarans/Pages/ListBuktiPengeluarans.php) | 13 | `(CreateAction)` |
| [ViewBuktiPengeluaran](../../app/Filament/Resources/BuktiPengeluarans/Pages/ViewBuktiPengeluaran.php) | 13 | `(EditAction)` |
| [CreateCashIn](../../app/Filament/Resources/CashIns/Pages/CreateCashIn.php) | 11 | Panduan halaman ini; `parent::getHeaderActions()` |
| [EditCashIn](../../app/Filament/Resources/CashIns/Pages/EditCashIn.php) | 14 | Panduan halaman ini; `(ViewAction)`; `(DeleteAction)` |
| [ListCashIns](../../app/Filament/Resources/CashIns/Pages/ListCashIns.php) | 18 | Panduan halaman ini; `(CreateAction)` |
| [ViewCashIn](../../app/Filament/Resources/CashIns/Pages/ViewCashIn.php) | 17 | Panduan halaman ini; `(EditAction)`; Cetak → [Cetak Receipt (`cetak`); Cetak BKM (`cetak_bkm`)]; Lihat LPJ (`view_lpj`) |
| [EditDarci](../../app/Filament/Resources/Darcis/Pages/EditDarci.php) | 15 | `(DeleteAction)` |
| [ListDarcis](../../app/Filament/Resources/Darcis/Pages/ListDarcis.php) | 13 | Tambah ARCI (`(CreateAction)`) |
| [CreateDefisit](../../app/Filament/Resources/Defisits/Pages/CreateDefisit.php) | 11 | Panduan halaman ini; `parent::getHeaderActions()` |
| [EditDefisit](../../app/Filament/Resources/Defisits/Pages/EditDefisit.php) | 14 | Panduan halaman ini; `(ViewAction)`; `(DeleteAction)` |
| [ListDefisits](../../app/Filament/Resources/Defisits/Pages/ListDefisits.php) | 18 | Panduan halaman ini; `(CreateAction)` |
| [ViewDefisit](../../app/Filament/Resources/Defisits/Pages/ViewDefisit.php) | 17 | Panduan halaman ini; `(EditAction)`; Cetak → [Cetak Kwitansi Defisit (`cetak`); Cetak BKK (`cetak_bkk`)]; Lihat LPJ (`view_lpj`) |
| [ManageEkstrakurikulerWs4](../../app/Filament/Resources/EkstrakurikulerWs4/Pages/ManageEkstrakurikulerWs4.php) | 15 | Sync Ekstrakurikuler; `(CreateAction)` |
| [EditEkstrakurikuler](../../app/Filament/Resources/Ekstrakurikulers/Pages/EditEkstrakurikuler.php) | 13 | `(DeleteAction)` |
| [ListEkstrakurikulers](../../app/Filament/Resources/Ekstrakurikulers/Pages/ListEkstrakurikulers.php) | 15 | Sync Data Ekskur (`sync_ekskur`); Tambah Ekstrakurikuler (`(CreateAction)`) |
| [EditEmployee](../../app/Filament/Resources/Employees/Pages/EditEmployee.php) | 12 | Tidak ada aksi |
| [ListEmployees](../../app/Filament/Resources/Employees/Pages/ListEmployees.php) | 15 | Sync Data Pegawai; Tambah Pegawai (`(CreateAction)`) |
| [ManageExcludeProjectFromCalculateJps](../../app/Filament/Resources/ExcludeProjectFromCalculateJps/Pages/ManageExcludeProjectFromCalculateJps.php) | 13 | `(CreateAction)` |
| [EditFaseAktifitas](../../app/Filament/Resources/FaseAktifitas/Pages/EditFaseAktifitas.php) | 13 | `(DeleteAction)` |
| [ListFaseAktifitas](../../app/Filament/Resources/FaseAktifitas/Pages/ListFaseAktifitas.php) | 13 | Tambah Fase Aktifitas (`(CreateAction)`) |
| [ManageFeeTransports](../../app/Filament/Resources/FeeTransports/Pages/ManageFeeTransports.php) | 13 | `(CreateAction)` |
| [EditGroupCek](../../app/Filament/Resources/GroupCeks/Pages/EditGroupCek.php) | 13 | Cetak; Kembali (`lihat_group`) |
| [ListGroupCeks](../../app/Filament/Resources/GroupCeks/Pages/ListGroupCeks.php) | 13 | `(CreateAction)` |
| [EditHonorBinaPrestasiAkademik](../../app/Filament/Resources/HonorBinaPrestasiAkademiks/Pages/EditHonorBinaPrestasiAkademik.php) | 14 | `(ViewAction)`; `(DeleteAction)` |
| [ViewHonorBinaPrestasiAkademik](../../app/Filament/Resources/HonorBinaPrestasiAkademiks/Pages/ViewHonorBinaPrestasiAkademik.php) | 13 | `(EditAction)` |
| [EditHonorBinaPrestasiNonAkademik](../../app/Filament/Resources/HonorBinaPrestasiNonAkademiks/Pages/EditHonorBinaPrestasiNonAkademik.php) | 14 | `(ViewAction)`; `(DeleteAction)` |
| [ViewHonorBinaPrestasiNonAkademik](../../app/Filament/Resources/HonorBinaPrestasiNonAkademiks/Pages/ViewHonorBinaPrestasiNonAkademik.php) | 13 | `(EditAction)` |
| [EditHonorEkskur](../../app/Filament/Resources/HonorEkskurs/Pages/EditHonorEkskur.php) | 14 | `(ViewAction)`; `(DeleteAction)` |
| [ListHonorEkskurs](../../app/Filament/Resources/HonorEkskurs/Pages/ListHonorEkskurs.php) | 20 | Panduan halaman ini; `parent::getHeaderActions()` |
| [ViewHonorEkskur](../../app/Filament/Resources/HonorEkskurs/Pages/ViewHonorEkskur.php) | 13 | `(EditAction)` |
| [EditHonorNonEkskur](../../app/Filament/Resources/HonorNonEkskurs/Pages/EditHonorNonEkskur.php) | 14 | `(ViewAction)`; `(DeleteAction)` |
| [ListHonorNonEkskurs](../../app/Filament/Resources/HonorNonEkskurs/Pages/ListHonorNonEkskurs.php) | 17 | Panduan halaman ini; `parent::getHeaderActions()` |
| [ViewHonorNonEkskur](../../app/Filament/Resources/HonorNonEkskurs/Pages/ViewHonorNonEkskur.php) | 16 | Kembali (`lihat_event`); Approve (`approve`); Reject (`reject`) |
| [EditHonorPendalamanMateri](../../app/Filament/Resources/HonorPendalamanMateris/Pages/EditHonorPendalamanMateri.php) | 14 | `(ViewAction)`; `(DeleteAction)` |
| [ViewHonorPendalamanMateri](../../app/Filament/Resources/HonorPendalamanMateris/Pages/ViewHonorPendalamanMateri.php) | 13 | `(EditAction)` |
| [ManageInternalEksternals](../../app/Filament/Resources/InternalEksternals/Pages/ManageInternalEksternals.php) | 13 | `(CreateAction)` |
| [EditItemAnggaran](../../app/Filament/Resources/ItemAnggarans/Pages/EditItemAnggaran.php) | 14 | `(DeleteAction)` |
| [ListItemAnggarans](../../app/Filament/Resources/ItemAnggarans/Pages/ListItemAnggarans.php) | 13 | Tambah Item Budget (`(CreateAction)`) |
| [ViewItemAnggaran](../../app/Filament/Resources/ItemAnggarans/Pages/ViewItemAnggaran.php) | 22 | `(EditAction)` |
| [ManageJenjangs](../../app/Filament/Resources/Jenjangs/Pages/ManageJenjangs.php) | 13 | `(CreateAction)` |
| [ViewJenjangs](../../app/Filament/Resources/Jenjangs/Pages/ViewJenjangs.php) | 15 | `(EditAction)` |
| [ManageJoinTanggalPelaksanaanKegiatans](../../app/Filament/Resources/JoinTanggalPelaksanaanKegiatans/Pages/ManageJoinTanggalPelaksanaanKegiatans.php) | 13 | `(CreateAction)` |
| [EditKalenderAkademik](../../app/Filament/Resources/KalenderAkademiks/Pages/EditKalenderAkademik.php) | 13 | Preview & Print (`preview`); `(DeleteAction)` |
| [ListKalenderAkademiks](../../app/Filament/Resources/KalenderAkademiks/Pages/ListKalenderAkademiks.php) | 13 | `(CreateAction)` |
| [ManageKategoriAktors](../../app/Filament/Resources/KategoriAktors/Pages/ManageKategoriAktors.php) | 13 | `(CreateAction)` |
| [EditKategoriItemAnggaran](../../app/Filament/Resources/KategoriItemAnggarans/Pages/EditKategoriItemAnggaran.php) | 15 | `(DeleteAction)` |
| [ListKategoriItemAnggarans](../../app/Filament/Resources/KategoriItemAnggarans/Pages/ListKategoriItemAnggarans.php) | 15 | Tambah Kategori Item Budget (`(CreateAction)`) |
| [ManageKategoriOutcomes](../../app/Filament/Resources/KategoriOutcomes/Pages/ManageKategoriOutcomes.php) | 13 | `(CreateAction)` |
| [ManageKategoriProgramKerjas](../../app/Filament/Resources/KategoriProgramKerjas/Pages/ManageKategoriProgramKerjas.php) | 15 | Import Excel Data Master Kategori Project (`(ExcelImportAction)`); `(CreateAction)` |
| [EditKelas](../../app/Filament/Resources/Kelas/Pages/EditKelas.php) | 233 | `(ViewAction)`; `(DeleteAction)` |
| [ListKelas](../../app/Filament/Resources/Kelas/Pages/ListKelas.php) | 13 | `(CreateAction)` |
| [ViewKelas](../../app/Filament/Resources/Kelas/Pages/ViewKelas.php) | 14 | `(EditAction)`; `(DeleteAction)` |
| [EditKepalaUnit](../../app/Filament/Resources/KepalaUnits/Pages/EditKepalaUnit.php) | 13 | `(DeleteAction)` |
| [ListKepalaUnits](../../app/Filament/Resources/KepalaUnits/Pages/ListKepalaUnits.php) | 13 | Tidak ada aksi |
| [ManageKlasifikasiKebutuhans](../../app/Filament/Resources/KlasifikasiKebutuhans/Pages/ManageKlasifikasiKebutuhans.php) | 13 | `(CreateAction)` |
| [ListMasterFeeBinaPrestasiAkademiks](../../app/Filament/Resources/MasterFeeBinaPrestasiAkademiks/Pages/ListMasterFeeBinaPrestasiAkademiks.php) | 15 | Sync Master Bina Prestasi (`sync_master_bina_prestasi`); Tambah Master Fee (`(CreateAction)`) |
| [ListMasterFeeBinaPrestasiNonAkademiks](../../app/Filament/Resources/MasterFeeBinaPrestasiNonAkademiks/Pages/ListMasterFeeBinaPrestasiNonAkademiks.php) | 16 | Sync Master Bina Prestasi Non-Akademik (`sync_master_bina_prestasi_non_akademik`); Tambah Master Fee (`(CreateAction)`) |
| [EditMasterFeePendalamanMateri](../../app/Filament/Resources/MasterFeePendalamanMateris/Pages/EditMasterFeePendalamanMateri.php) | 13 | `(DeleteAction)` |
| [ListMasterFeePendalamanMateris](../../app/Filament/Resources/MasterFeePendalamanMateris/Pages/ListMasterFeePendalamanMateris.php) | 16 | Sync Master PM (`sync_master_pendalaman_materi`); Tambah Master Fee (`(CreateAction)`) |
| [EditMessageTemplate](../../app/Filament/Resources/MessageTemplates/Pages/EditMessageTemplate.php) | 13 | `(DeleteAction)` |
| [ListMessageTemplates](../../app/Filament/Resources/MessageTemplates/Pages/ListMessageTemplates.php) | 13 | Tambah Template (`(CreateAction)`) |
| [ManageMppTeacherAssignments](../../app/Filament/Resources/MppTeacherAssignment/Pages/ManageMppTeacherAssignments.php) | 15 | Sync MPP Teacher Assignments; `(CreateAction)` |
| [EditOrganization](../../app/Filament/Resources/Organizations/Pages/EditOrganization.php) | 17 | `(DeleteAction)` |
| [ListOrganizations](../../app/Filament/Resources/Organizations/Pages/ListOrganizations.php) | 15 | Sync Data Unit; Tambah Unit/division (`(CreateAction)`) |
| [EditPengajuanPencairanAnggaran](../../app/Filament/Resources/PengajuanPencairanAnggarans/Pages/EditPengajuanPencairanAnggaran.php) | 16 | Tidak ada aksi |
| [ListPengajuanPencairanAnggarans](../../app/Filament/Resources/PengajuanPencairanAnggarans/Pages/ListPengajuanPencairanAnggarans.php) | 91 | Panduan halaman ini |
| [ViewPengajuanPencairanAnggaran](../../app/Filament/Resources/PengajuanPencairanAnggarans/Pages/ViewPengajuanPencairanAnggaran.php) | 22 | Panduan halaman ini; Approve (`approve`); Reject (`reject`) |
| [EditPenjadwalanAktivitas](../../app/Filament/Resources/PenjadwalanAktivitas/Pages/EditPenjadwalanAktivitas.php) | 138 | Lihat Project (`programKerjaSee`); `(DeleteAction)` |
| [ListPenjadwalanAktivitas](../../app/Filament/Resources/PenjadwalanAktivitas/Pages/ListPenjadwalanAktivitas.php) | 13 | Tambah Event (`(CreateAction)`) |
| [EditPenjadwalanHariLibur](../../app/Filament/Resources/PenjadwalanHariLiburs/Pages/EditPenjadwalanHariLibur.php) | 18 | Tidak ada aksi |
| [ListPenjadwalanHariLiburs](../../app/Filament/Resources/PenjadwalanHariLiburs/Pages/ListPenjadwalanHariLiburs.php) | 21 | Import Excel Data Hari Libur (`(ExcelImportAction)`); Tambah Hari Libur (`(CreateAction)`) |
| [EditPenjadwalanHariPondasi](../../app/Filament/Resources/PenjadwalanHariPondasis/Pages/EditPenjadwalanHariPondasi.php) | 13 | `(DeleteAction)` |
| [ListPenjadwalanHariPondasis](../../app/Filament/Resources/PenjadwalanHariPondasis/Pages/ListPenjadwalanHariPondasis.php) | 13 | Tambah Agenda Yayasan (`(CreateAction)`) |
| [EditPenjadwalanKategori](../../app/Filament/Resources/PenjadwalanKategoris/Pages/EditPenjadwalanKategori.php) | 13 | Tidak ada aksi |
| [ListPenjadwalanKategoris](../../app/Filament/Resources/PenjadwalanKategoris/Pages/ListPenjadwalanKategoris.php) | 13 | Tidak ada aksi |
| [ManagePenyediaKebutuhans](../../app/Filament/Resources/PenyediaKebutuhans/Pages/ManagePenyediaKebutuhans.php) | 13 | Tambah Penyedia Kebutuhan (`(CreateAction)`) |
| [ManagePeranPanitias](../../app/Filament/Resources/PeranPanitias/Pages/ManagePeranPanitias.php) | 13 | `(CreateAction)` |
| [EditPeran](../../app/Filament/Resources/Perans/Pages/EditPeran.php) | 13 | `(DeleteAction)` |
| [ListPerans](../../app/Filament/Resources/Perans/Pages/ListPerans.php) | 13 | `(CreateAction)` |
| [ManageProgramKerjaInvestasis](../../app/Filament/Resources/ProgramKerjaInvestasis/Pages/ManageProgramKerjaInvestasis.php) | 13 | `(CreateAction)` |
| [EditProgramKerja](../../app/Filament/Resources/ProgramKerjas/Pages/EditProgramKerja.php) | 364 | `(ViewAction)`; `(DeleteAction)` |
| [ListProgramKerjas](../../app/Filament/Resources/ProgramKerjas/Pages/ListProgramKerjas.php) | 18 | Import Excel Data Kategori Project (`(ExcelImportAction)`); Buat project design (`(CreateAction)`) |
| [ViewProgramKerja](../../app/Filament/Resources/ProgramKerjas/Pages/ViewProgramKerja.php) | 28 | Ajukan Project (`ajukanProgram`); Catatan dari Executive Director; `Reject project`; Approve Project (`approveProgramKU`); Approve Project (`approveProgramPlh`); Reject Project (`rejectProgramPlh`); `(EditAction)`; Kembali ke perencanaan (`lihat_perencanaan`) |
| [ViewProjectReport](../../app/Filament/Resources/ProgramKerjas/Pages/ViewProjectReport.php) | 69 | `status_approval_indicator` (label dinamis); Ganti PIC Project; Ekspor / Cetak → [Cetak Project Report (`cetak_project_report`); Export CSV Report (`export_csv_project_report`)]; `submit_project_report` (label dinamis); Approve Project Report (`approve_project_report`); Reject Project Report (`reject_project_report`); Batalkan Submit Project Report (`batalkan_submit_project_report`) |
| [ManageProkerIsBinaPrestasis](../../app/Filament/Resources/ProkerIsBinaPrestasis/Pages/ManageProkerIsBinaPrestasis.php) | 13 | `(CreateAction)` |
| [ManageProkerIsEkskurs](../../app/Filament/Resources/ProkerIsEkskurs/Pages/ManageProkerIsEkskurs.php) | 13 | `(CreateAction)` |
| [ManageProkerIsPendalamanMateris](../../app/Filament/Resources/ProkerIsPendalamanMateris/Pages/ManageProkerIsPendalamanMateris.php) | 13 | `(CreateAction)` |
| [ManageQuartalDates](../../app/Filament/Resources/QuartalDates/Pages/ManageQuartalDates.php) | 13 | `(CreateAction)` |
| [EditRekapHonorPerOrang](../../app/Filament/Resources/RekapHonorPerOrangs/Pages/EditRekapHonorPerOrang.php) | 23 | Panduan halaman ini; `(DeleteAction)` |
| [ListRekapHonorPerOrangs](../../app/Filament/Resources/RekapHonorPerOrangs/Pages/ListRekapHonorPerOrangs.php) | 19 | Panduan halaman ini; `parent::getHeaderActions()` |
| [EditSatuanFrekuensi](../../app/Filament/Resources/SatuanFrekuensis/Pages/EditSatuanFrekuensi.php) | 13 | `(DeleteAction)` |
| [ListSatuanFrekuensis](../../app/Filament/Resources/SatuanFrekuensis/Pages/ListSatuanFrekuensis.php) | 13 | `(CreateAction)` |
| [EditSatuanKuantitas](../../app/Filament/Resources/SatuanKuantitas/Pages/EditSatuanKuantitas.php) | 13 | `(DeleteAction)` |
| [ListSatuanKuantitas](../../app/Filament/Resources/SatuanKuantitas/Pages/ListSatuanKuantitas.php) | 13 | `(CreateAction)` |
| [EditSatuanVolume](../../app/Filament/Resources/SatuanVolumes/Pages/EditSatuanVolume.php) | 13 | `(DeleteAction)` |
| [ListSatuanVolumes](../../app/Filament/Resources/SatuanVolumes/Pages/ListSatuanVolumes.php) | 13 | `(CreateAction)` |
| [EditSiswa](../../app/Filament/Resources/Siswas/Pages/EditSiswa.php) | 14 | `(ViewAction)`; `(DeleteAction)` |
| [ListSiswas](../../app/Filament/Resources/Siswas/Pages/ListSiswas.php) | 18 | Kelola Data Siswa → [Import data siswa (`(ExcelImportAction)`); Sync Branch Kelas (`syncBranchKelas`)]; `(CreateAction)` |
| [ViewSiswa](../../app/Filament/Resources/Siswas/Pages/ViewSiswa.php) | 13 | `(EditAction)` |
| [EditStatusWarnaKegiatan](../../app/Filament/Resources/StatusWarnaKegiatans/Pages/EditStatusWarnaKegiatan.php) | 13 | `(DeleteAction)` |
| [ListStatusWarnaKegiatans](../../app/Filament/Resources/StatusWarnaKegiatans/Pages/ListStatusWarnaKegiatans.php) | 13 | Tambah Status Warna (`(CreateAction)`) |
| [ManageSumberDanas](../../app/Filament/Resources/SumberDanas/Pages/ManageSumberDanas.php) | 13 | `(CreateAction)` |
| [EditTahunPelajaran](../../app/Filament/Resources/TahunPelajarans/Pages/EditTahunPelajaran.php) | 13 | `(DeleteAction)` |
| [ListTahunPelajarans](../../app/Filament/Resources/TahunPelajarans/Pages/ListTahunPelajarans.php) | 13 | Tambah Tahun Pelajaran (`(CreateAction)`) |
| [EditDaftarMateriFrekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditDaftarMateriFrekuensi.php) | 26 | Kembali (`back`); Tarik Data (helper) |
| [EditPanitiaEventFrekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditPanitiaEventFrekuensi.php) | 34 | Kembali (`back`); Tarik Data (helper) |
| [EditRincianKebutuhanEventFrekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditRincianKebutuhanEventFrekuensi.php) | 30 | Kembali (`back`); Tarik Data (helper) |
| [EditRundownEventFrekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditRundownEventFrekuensi.php) | 32 | Kembali (`back`); Tarik Data (helper) |
| [EditSdmEventFrekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditSdmEventFrekuensi.php) | 32 | Kembali (`back`); Tarik Data (helper) |
| [EditTanggalFrekuensiPelaksanaanProject](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditTanggalFrekuensiPelaksanaanProject.php) | 14 | `(DeleteAction)` |
| [ListTanggalFrekuensiPelaksanaanProjects](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ListTanggalFrekuensiPelaksanaanProjects.php) | 13 | Tidak ada aksi |
| [ViewLpj](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php) | 72 | Panduan halaman ini; Import dari Penggunaan Budget (`import_penggunaan_anggaran`); `go_to_pelaksanaan` (label dinamis); `submit_lpj` (label dinamis); Administrasi LPJ → [Batalkan Submit LPJ (`cancel_submit_lpj`); Ubah Status LPJ (Super Admin) (`ubah_status_lpj_super_admin`)]; Approve LPJ (`approve_lpj`); Reject LPJ (`reject_lpj`); `status_lpj_indicator` (label dinamis); Kembali (`back`) |
| [ViewPelaksanaan](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPelaksanaan.php) | 154 | Persiapan Event (`go_to_persiapan`); `submit_pelaksanaan` (label dinamis); `go_to_lpj` (label dinamis); Kembali (`back`) |
| [ViewPenggunaanAnggaran](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPenggunaanAnggaran.php) | 36 | Validasi Data (`submit_laporan`); Kembali (`kembali`) |
| [ViewPersiapan](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPersiapan.php) | 82 | Pelaksanaan Event (`go_to_pelaksanaan`); Status Persiapan Event (`submit_persiapan`); Kembali (`back`) |
| [ViewTanggalFrekuensiPelaksanaanProject](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewTanggalFrekuensiPelaksanaanProject.php) | 90 | Panduan halaman ini; Lihat event (`lihat_event`); `status_indicator` (label dinamis); Perencanaan → [Salin Rencana dari Pelaksanaan Sebelumnya (helper); Ubah Perencanaan → [Ubah Tanggal & Waktu (`ubah_tanggal`); Ubah Panitia (`ubah_panitia`); Ubah Daftar Materi (`ubah_materi`); Ubah SDM Non Panitia (`ubah_sdm`); Ubah Kebutuhan / Sarpras (`ubah_kebutuhan`); Ubah Rundown Acara (`ubah_rundown`)]]; Submit Perencanaan (`submit_perencanaan`); Approve Perencanaan (`approve_perencanaan`); Reject Perencanaan (`reject_perencanaan`) |
| [EditDaftarKebutuhan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditDaftarKebutuhan.php) | 31 | Kembali (`back`); Tarik Data (helper) |
| [EditDaftarMateriEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditDaftarMateriEvent.php) | 26 | Kembali (`back`); Tarik Data (helper) |
| [EditJoinedTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditJoinedTanggalPelaksanaanKegiatan.php) | 14 | `(ViewAction)`; `(DeleteAction)` |
| [EditPanitiaEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditPanitiaEvent.php) | 34 | Kembali (`back`); Tarik Data (helper) |
| [EditPesertaEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditPesertaEvent.php) | 26 | Kembali (`back`) |
| [EditRundownEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditRundownEvent.php) | 31 | Kembali (`back`); Tarik Data (helper) |
| [EditSdmNonPanitiaEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditSdmNonPanitiaEvent.php) | 31 | Kembali (`back`); Tarik Data (helper) |
| [EditTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditTanggalPelaksanaanKegiatan.php) | 80 | Kembali (`back`) |
| [EditTujuanEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditTujuanEvent.php) | 32 | Kembali (`back`); Tarik Data (helper) |
| [ListTanggalPelaksanaanKegiatans](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ListTanggalPelaksanaanKegiatans.php) | 20 | Panduan halaman ini; Input Project (`create_project_manajemen`) |
| [ViewHonor](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewHonor.php) | 148 | Panduan halaman ini; Kembali (`lihat_event`) |
| [ViewJoinedTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewJoinedTanggalPelaksanaanKegiatan.php) | 13 | `(EditAction)` |
| [ViewPencairan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewPencairan.php) | 194 | Panduan halaman ini; Kembali (`lihat_event`) |
| [ViewProjectManajemen](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewProjectManajemen.php) | 30 | Kembali (`kembali`); `(EditAction)`; Resubmit Proposal (`resubmitProposal`); `statusProposal` (label dinamis); Approve (`ApproveKeuangan`); Reject event (`reject_event_keuangan`) |
| [ViewTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php) | 154 | Panduan halaman ini; Approve dan Ajukan event (`submit_event_kepala_unit`); Reject event (`reject_event`); Tambah Catatan (`tambah_catatan`); Approve dan Ajukan event (Eskalasi) (`submit_event_unit`); Approve (`ApproveKeuangan`); Eskalasi ke Executive Director (`EskalasiKeED`); Eskalasi ke Yayasan (`EskalasiKeYayasan`); Reject event (`RejectED`); Approve (`ApproveYayasan`); Reject event (`RejectYayasan`); Reject event (`reject_event_keuangan`); Kembalikan ke Perencanaan (Super Admin) (`kembalikan_ke_perencanaan_super_admin`); Lihat project (`lihat_project`); `disubmit` (label dinamis); Submit proposal event (`submit_event`); Ajukan kembali proposal event (`resubmit_event`) |
| [EditTanggalTerakhirApprovePlh](../../app/Filament/Resources/TanggalTerakhirApprovePlhs/Pages/EditTanggalTerakhirApprovePlh.php) | 13 | `(DeleteAction)` |
| [ListTanggalTerakhirApprovePlhs](../../app/Filament/Resources/TanggalTerakhirApprovePlhs/Pages/ListTanggalTerakhirApprovePlhs.php) | 14 | Tambah Tanggal Terakhir Approve PLH (`(CreateAction)`) |
| [ManageTujuanKarakterSpirituals](../../app/Filament/Resources/TujuanKarakterSpirituals/Pages/ManageTujuanKarakterSpirituals.php) | 15 | Import data tujuan (`(ExcelImportAction)`); `(CreateAction)` |
| [ManageTujuanStrategis](../../app/Filament/Resources/TujuanStrategis/Pages/ManageTujuanStrategis.php) | 13 | Tambah Tujuan Strategis (`(CreateAction)`) |
| [EditUndanganKegiatan](../../app/Filament/Resources/UndanganKegiatans/Pages/EditUndanganKegiatan.php) | 13 | `(DeleteAction)` |
| [EditUser](../../app/Filament/Resources/Users/Pages/EditUser.php) | 17 | `(DeleteAction)` |
| [ListUsers](../../app/Filament/Resources/Users/Pages/ListUsers.php) | 13 | Tambah Pengguna (`(CreateAction)`) |

### Deklarasi legacy Role

| Sumber | API | Tombol |
|---|---|---|
| [ListRoles](../../app/Filament/Resources/Roles/Pages/ListRoles.php) | `getActions()` | CreateAction |
| [ViewRole](../../app/Filament/Resources/Roles/Pages/ViewRole.php) | `getActions()` | EditAction |
| [EditRole](../../app/Filament/Resources/Roles/Pages/EditRole.php) | `getActions()` | DeleteAction |

### Rujukan keputusan dan implementasi

- [AGENTS.md Bagian 5.B dan 5.D](../../AGENTS.md).
- [Audit seluruh deklarasi header halaman](2026-10-29-audit-seluruh-header-halaman.md).
- [Implementasi Siswa dan Administrasi LPJ](2026-10-29-implementasi-header-siswa-administrasi-lpj.md).
- [Factory grup header halaman](../../app/Filament/Actions/PageHeaderActionGroup.php).
