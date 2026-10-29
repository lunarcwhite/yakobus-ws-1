# Tinjauan menyeluruh deklarasi header halaman

## Metadata

- Tanggal: 29 Oktober 2026, Asia/Jakarta.
- Pemicu: pengguna meminta meninjau seluruh 188 deklarasi sebelum perubahan lanjutan.
- HEAD awal: `743b337e` (`fix(schedule): only red events disrupt weekly learning status`). Working tree awal bersih.
- Status: tinjauan kode statis selesai; rekomendasi Siswa/Administrasi LPJ ditindaklanjuti atas persetujuan pengguna. Rekap di bawah merekam kondisi sebelum implementasi.
- Lingkup: method header halaman pada `app/Filament`, file `.bak.php` dikecualikan. Header tabel/Relation Manager, schema/form, aksi baris dan tombol dalam konten bukan bagian hitungan ini.

## Ringkasan eksekutif

Jumlah **188 deklarasi getHeaderActions()** terkonfirmasi lewat parser AST PHP, bukan hanya pencarian teks. Delapan halaman sudah memakai kelompok eksplisit dari pekerjaan sebelumnya. Tidak tepat membungkus seluruh 188 deklarasi ke dropdown: mayoritas kosong, tunggal, atau berisi navigasi/proses dengan fungsi berbeda.

Satu kandidat tambahan yang jelas adalah halaman Siswa: Import data siswa dan Sync Branch Kelas dapat dimasukkan ke kelompok **Kelola Data Siswa**, sementara Tambah tetap langsung terlihat. Satu kandidat bersyarat adalah halaman LPJ: dua kontrol khusus Super Admin dapat dipertimbangkan sebagai **Administrasi LPJ**, dengan Submit/Approve/Reject, status dan navigasi tetap langsung. Tidak ada perubahan aplikasi, query, ACL, data, atau keluaran cetak/ekspor pada sesi ini.

## Metode dan bukti

Parser `nikic/php-parser` yang sudah tersedia di vendor membaca AST kode tanpa menjalankan bootstrap Laravel atau menginvokasi action/closure aplikasi. Nama namespace/alias di-resolve, blok komentar tidak dihitung, isi array return dan grup bersarang ditelusuri. Return dalam closure action tidak dianggap sebagai return method header. Seluruh 188 hasil tercantum pada lampiran, termasuk daftar aksi dan alasan klasifikasi.

Tinjauan lanjutan membaca kondisi visible/hidden, status/role, factory AjukanProgramKerjaAction dan ExecutiveDirectorNotesAction, serta factory Salin/Tarik data yang dirujuk halaman edit. Sebanyak 19 deklarasi meneruskan `parent::getHeaderActions()`; induknya Page/CreateRecord/ListRecords memakai trait InteractsWithHeaderActions yang meneruskan ke getActions() bawaan kosong. Tidak ditemukan override getActions() pada 19 kelas tersebut. Ketiganya yang memakai API lama getActions() dibahas terpisah di bawah.

Hasil ini **bukan** hitungan tombol yang serentak terlihat, bukan bukti semua kelas terdaftar pada route/navigasi, dan bukan simulasi semua kombinasi role/status. Closure otorisasi maupun query tidak dieksekusi; tidak ada klaim verifikasi SQL runtime, browser, atau data produksi. Artefak parser lokal tersimpan di `storage/framework/testing/page-header-audit*.json` dan skrip `audit-page-headers.php`; file tersebut artefak lokal terabaikan Git, bukan dependensi aplikasi.

## Rekap 188 deklarasi

| Kategori | Jumlah | Keputusan tinjauan |
|---|---:|---|
| Sudah terkelompok | 8 | Pertahankan kelompok yang ada |
| Satu aksi eksplisit | 84 | Tidak memerlukan dropdown tambahan |
| Panduan + parent kosong | 19 | Secara sumber hanya satu aksi Panduan; jangan menghitung spread sebagai tombol tambahan |
| Header kosong | 12 | Tidak ada tombol yang perlu dikelompokkan |
| Beberapa aksi berbeda fungsi / proses utama | 63 | Tetap langsung sesuai fungsi dan kondisi aslinya |
| Kandidat prioritas: Siswa | 1 | Kelompokkan dua aksi pendukung, Tambah tetap langsung |
| Kandidat opsional: LPJ | 1 | Administrasi khusus Super Admin; perlu keputusan pengguna |
| **Total** | **188** | |

Kategori beberapa aksi berisi 58 kombinasi sederhana dan lima halaman proses yang diperiksa lebih rinci: ViewProgramKerja, ViewProjectManajemen, ViewTanggalPelaksanaanKegiatan, ViewPelaksanaan dan ViewPersiapan. ViewLpj dipisahkan sebagai kandidat opsional.

## Rekomendasi konkret

### 1. Prioritas: halaman Siswa

Sumber: [ListSiswas](../../app/Filament/Resources/Siswas/Pages/ListSiswas.php).

- Kelompok usulan **Kelola Data Siswa**: `ExcelImportAction` berlabel Import data siswa dan `syncBranchKelas` berlabel Sync Branch Kelas.
- `CreateAction` tetap langsung terlihat.
- Import saat ini dibatasi SUPER_ADMIN; kondisi tersebut harus dipertahankan. Sync Branch Kelas tidak memiliki kondisi visible eksplisit pada definisi action; jangan menambah/menghapus izin sepihak hanya untuk menyamakan anggota grup. Akses halaman/resource dan otorisasi handler tetap perlu ditelusuri bila implementasi disetujui.
- Pertahankan schema import, konfirmasi sync, transaksi, record target dan notifikasi. Tidak menjalankan import/sync pada audit ini.

### 2. Opsional: halaman LPJ

Sumber: [ViewLpj](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php).

- Usulan **Administrasi LPJ** hanya untuk `cancel_submit_lpj` dan `ubah_status_lpj_super_admin`.
- Batalkan Submit saat ini memerlukan canManageStatus() dan LPJ sudah disubmit; Ubah Status memakai canManageStatus(). Grup tidak boleh menghapus perbedaan kondisi kedua action.
- Panduan, Pelaksanaan Event, Submit/Submit Ulang LPJ, Approve LPJ, Reject LPJ, status dan Kembali tetap langsung.
- `import_penggunaan_anggaran` saat ini `visible(false)`; jangan diaktifkan kembali karena terlihat sebagai kandidat menu pada kode. Itu jalur lama yang sengaja disembunyikan.
- Karena Batalkan Submit juga merupakan kontrol proses, penempatannya dalam menu merupakan pilihan UX yang perlu dipilih pengguna, bukan kewajiban otomatis.

## Halaman padat yang tidak boleh digabung sembarangan

| Halaman | Fakta kode dan keputusan |
|---|---|
| ViewProgramKerja | Delapan entri, sebagian aksi approval berbeda role/status. Ajukan, Approve/Reject, Edit, Catatan Executive Director dan Kembali ke perencanaan berbeda fungsi; tidak ada pasangan baru aksi pendukung sejenis yang jelas. |
| ViewTanggalPelaksanaanKegiatan | 17 entri, termasuk approval KU/UNIT/Finance/ED/Yayasan, eskalasi, status, submit/resubmit, catatan dan rollback Super Admin. Kondisi role/status membatasi yang terlihat; jangan menganggap 17 tombol tampil bersamaan. Eskalasi adalah proses utama dan tetap langsung. |
| ViewProjectManajemen | Enam entri untuk Kembali, Edit, Resubmit, Status, Approve dan Reject. Status serta tindakan proses tetap langsung. |
| ViewPelaksanaan | Persiapan Event, Submit/Generate Linimasa Pelaksanaan, LPJ dan Kembali. Label submit berubah menjadi Generate Linimasa ketika tugas belum ada; tetap langsung sesuai pengecualian linimasa. |
| ViewPersiapan | Pelaksanaan Event, status Persiapan yang disabled, Kembali. Ini dua navigasi dan satu status, bukan tiga aksi pendukung sejenis. |

## Cakupan tambahan di luar angka 188

Terdapat tiga override lama `getActions()` pada [ListRoles](../../app/Filament/Resources/Roles/Pages/ListRoles.php), [EditRole](../../app/Filament/Resources/Roles/Pages/EditRole.php), dan [ViewRole](../../app/Filament/Resources/Roles/Pages/ViewRole.php). Masing-masing hanya Create, Delete, atau Edit. Ketiganya relevan sebagai header halaman tetapi **tidak termasuk** angka 188 getHeaderActions; tidak memerlukan grouping. Ini membuat total deklarasi API header yang ditemukan menjadi 191 bila kedua nama method dihitung bersama.

Commit baru `d8524c94` memindahkan Cetak Proposal ke header tabel budget (AnggaranProgramKerjaRelationManager), bukan header halaman. Tombol tersebut tidak termasuk angka 188 dan tidak diusulkan dipindahkan ke menu halaman. Commit `bb6c02af` memperbaiki approval frekuensi/akses Relation Manager; audit ini tidak membatalkan perubahan tersebut. Commit terakhir `743b337e` menyentuh status mingguan penjadwalan dan tidak mengubah inventaris header ini.

## Kronologi dan jejak audit

1. Periksa status Git dan lima commit terbaru; working tree awal bersih.
2. Baca aturan header tabel/halaman dan pengecualian linimasa pada AGENTS.md.
3. Ekstrak 188 deklarasi menggunakan AST, kelompokkan seluruh hasil, periksa halaman multi-aksi dan pewarisan.
4. Arsipkan hasil lengkap dan perbarui indeks laporan. Tidak ada aktivitas transaksi pengguna, akses kredensial, atau pembacaan activity_logs/database produksi.

## Verifikasi dan batas penyelesaian

- Skrip ekstraksi PHP lolos `php -l` dan selesai mengekstrak tepat 188 deklarasi tanpa error parser.
- Jumlah kategori dan lampiran direkonsiliasi menjadi 188. Delapan halaman yang sudah terkelompok memiliki sembilan grup tingkat header; grup anak Ubah Perencanaan tetap tercatat sebagai anak, bukan halaman tambahan.
- Isi laporan dan tautan lokal ditinjau, disertai git diff --check. Tidak ada contoh aplikasi baru yang diklaim teruji runtime.
- Tidak menjalankan baseline/targeted/full suite karena perubahan hanya dokumentasi audit. Hasil test pekerjaan sebelumnya tidak diperlakukan sebagai hasil run baru.
- Tidak ada perubahan grouping saat ini. Jika diterapkan kemudian, jalankan baseline, targeted test, full suite dan verifikasi hilir sesuai AGENTS.md; pertahankan instance, akses, konfirmasi, handler serta filter/URL.

## Lampiran: seluruh 188 deklarasi

Jumlah entri array pada lampiran adalah deklarasi kode, termasuk Panduan, grup dan spread parent; bukan jumlah tombol terlihat setelah evaluasi akses. Nama dalam tanda kurung menunjukkan factory dengan nama default yang tidak dievaluasi dalam audit.

| No. | Halaman / sumber | Klasifikasi | Isi header |
|---:|---|---|---|
| 1 | [DashboardAnggaran](../../app/Filament/Pages/Anggaran/DashboardAnggaran.php#L139) | Satu aksi | export_missing_sumber_dana |
| 2 | [PengajuanAnggaran](../../app/Filament/Pages/Anggaran/PengajuanAnggaran.php#L43) | Satu aksi | Panduan halaman ini |
| 3 | [PengambilanDana](../../app/Filament/Pages/Anggaran/PengambilanDana.php#L91) | Satu aksi | Panduan halaman ini |
| 4 | [TransferPengajuan](../../app/Filament/Pages/Anggaran/TransferPengajuan.php#L63) | Satu aksi | Panduan halaman ini |
| 5 | [LaporanHonorBinaPrestasiAkademik](../../app/Filament/Pages/BinaPrestasi/LaporanHonorBinaPrestasiAkademik.php#L41) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 6 | [LaporanHonorBinaPrestasiNonAkademik](../../app/Filament/Pages/BinaPrestasi/LaporanHonorBinaPrestasiNonAkademik.php#L41) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 7 | [Dashboard](../../app/Filament/Pages/Dashboard.php#L53) | Satu aksi | (ExcelImportAction) |
| 8 | [LaporanKehadiranPelatihEkskur](../../app/Filament/Pages/Ekskur/LaporanKehadiranPelatihEkskur.php#L40) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 9 | [DashboardEvaluasiKuartal](../../app/Filament/Pages/EvaluasiKuartal/DashboardEvaluasiKuartal.php#L124) | Satu aksi | export_excel |
| 10 | [ApprovalLpj](../../app/Filament/Pages/Event/ApprovalLpj.php#L36) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 11 | [ApprovalPerencanaan](../../app/Filament/Pages/Event/ApprovalPerencanaan.php#L41) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 12 | [ListFrekuensiLpj](../../app/Filament/Pages/Event/ListFrekuensiLpj.php#L38) | Tetap langsung: fungsi berbeda | Panduan halaman ini; back |
| 13 | [ListFrekuensiPelaksanaan](../../app/Filament/Pages/Event/ListFrekuensiPelaksanaan.php#L38) | Satu aksi | back |
| 14 | [ListFrekuensiPenggunaanAnggaran](../../app/Filament/Pages/Event/ListFrekuensiPenggunaanAnggaran.php#L38) | Satu aksi | back |
| 15 | [ListFrekuensiPersiapan](../../app/Filament/Pages/Event/ListFrekuensiPersiapan.php#L38) | Satu aksi | back |
| 16 | [LpjEvent](../../app/Filament/Pages/Event/LpjEvent.php#L46) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 17 | [MonitoringDuplikatBudget](../../app/Filament/Pages/Event/MonitoringDuplikatBudget.php#L35) | Sudah terkelompok | back; **Pemeliharaan** (clean_all_duplicates, repair_null_events) |
| 18 | [MonitoringEvent](../../app/Filament/Pages/Event/MonitoringEvent.php#L69) | Sudah terkelompok | **Pemeliharaan** (monitoring_duplikat_budget, cleansing_frekuensi); **Impor / Ekspor** (import_status_warna_kegiatan, export_status_warna_kegiatan, export_jadwal) |
| 19 | [MonitoringTanggalPelaksanaan](../../app/Filament/Pages/Event/MonitoringTanggalPelaksanaan.php#L34) | Tetap langsung: fungsi berbeda | back; clean_duplicates |
| 20 | [PerencanaanBerulang](../../app/Filament/Pages/Event/PerencanaanBerulang.php#L37) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 21 | [ApprovalHonorKepalaUnit](../../app/Filament/Pages/Honor/ApprovalHonorKepalaUnit.php#L53) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 22 | [ApprovalHonorKeuangan](../../app/Filament/Pages/Honor/ApprovalHonorKeuangan.php#L1086) | Sudah terkelompok | Panduan halaman ini; **Pemeliharaan** (tarik_data_honor_ws2, fix_data_ws2, tarik_data_ekskur) |
| 23 | [HonorEvent](../../app/Filament/Pages/Honor/HonorEvent.php#L47) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 24 | [RekapHonorPerUnit](../../app/Filament/Pages/Honor/RekapHonorPerUnit.php#L44) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 25 | [DashboardMonitoring](../../app/Filament/Pages/MonitoringKeterlibatan/DashboardMonitoring.php#L142) | Sudah terkelompok | **Ekspor / Cetak** (cetak_kalender_keterlibatan, export_sebaran_fase) |
| 26 | [LaporanHonorPendalamanMateri](../../app/Filament/Pages/PendalamanMateri/LaporanHonorPendalamanMateri.php#L41) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 27 | [TransferCashIn](../../app/Filament/Pages/Penerimaan/TransferCashIn.php#L50) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 28 | [TransferDefisit](../../app/Filament/Pages/Penerimaan/TransferDefisit.php#L51) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 29 | [PerencanaanProgramKerja](../../app/Filament/Pages/ProgramKerja/PerencanaanProgramKerja.php#L47) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 30 | [ProjectReport](../../app/Filament/Pages/ProgramKerja/ProjectReport.php#L218) | Satu aksi | export_all_project_report_csv |
| 31 | [ManageActivityLogSettings](../../app/Filament/Resources/ActivityLogSettings/Pages/ManageActivityLogSettings.php#L13) | Satu aksi | (CreateAction) |
| 32 | [EditAnggaranProgramKerja](../../app/Filament/Resources/AnggaranProgramKerjas/Pages/EditAnggaranProgramKerja.php#L174) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 33 | [ViewAnggaranProgramKerja](../../app/Filament/Resources/AnggaranProgramKerjas/Pages/ViewAnggaranProgramKerja.php#L34) | Tetap langsung: fungsi berbeda | (AjukanProgramKerjaAction); (EditAction) |
| 34 | [ListApprovalAnggaranTambahans](../../app/Filament/Resources/ApprovalAnggaranTambahans/Pages/ListApprovalAnggaranTambahans.php#L29) | Kosong | (kosong) |
| 35 | [EditApprovalProgramKerjaPLH](../../app/Filament/Resources/ApprovalProgramKerjaPLHS/Pages/EditApprovalProgramKerjaPLH.php#L13) | Kosong | (kosong) |
| 36 | [ListApprovalProgramKerjaPLHS](../../app/Filament/Resources/ApprovalProgramKerjaPLHS/Pages/ListApprovalProgramKerjaPLHS.php#L13) | Kosong | (kosong) |
| 37 | [EditApprovalProgramKerja](../../app/Filament/Resources/ApprovalProgramKerjas/Pages/EditApprovalProgramKerja.php#L14) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 38 | [ListApprovalProgramKerjas](../../app/Filament/Resources/ApprovalProgramKerjas/Pages/ListApprovalProgramKerjas.php#L13) | Kosong | (kosong) |
| 39 | [ViewApprovalProgramKerja](../../app/Filament/Resources/ApprovalProgramKerjas/Pages/ViewApprovalProgramKerja.php#L13) | Satu aksi | (EditAction) |
| 40 | [EditApprovalProposal](../../app/Filament/Resources/ApprovalProposals/Pages/EditApprovalProposal.php#L14) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 41 | [ListApprovalProposals](../../app/Filament/Resources/ApprovalProposals/Pages/ListApprovalProposals.php#L18) | Kosong | (kosong) |
| 42 | [ViewApprovalProposal](../../app/Filament/Resources/ApprovalProposals/Pages/ViewApprovalProposal.php#L13) | Satu aksi | (EditAction) |
| 43 | [ManageBiWeeklyDates](../../app/Filament/Resources/BiWeeklyDates/Pages/ManageBiWeeklyDates.php#L13) | Satu aksi | (CreateAction) |
| 44 | [EditBidang](../../app/Filament/Resources/Bidangs/Pages/EditBidang.php#L19) | Satu aksi | (DeleteAction) |
| 45 | [ListBidangs](../../app/Filament/Resources/Bidangs/Pages/ListBidangs.php#L15) | Tetap langsung: fungsi berbeda | Perbaiki Kode Bidang; (CreateAction) |
| 46 | [ManageBranchKelas](../../app/Filament/Resources/BranchKelas/Pages/ManageBranchKelas.php#L15) | Tetap langsung: fungsi berbeda | Sync Branch Kelas; (CreateAction) |
| 47 | [EditBuktiPenerimaan](../../app/Filament/Resources/BuktiPenerimaans/Pages/EditBuktiPenerimaan.php#L14) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction); cetak |
| 48 | [ListBuktiPenerimaans](../../app/Filament/Resources/BuktiPenerimaans/Pages/ListBuktiPenerimaans.php#L13) | Satu aksi | (CreateAction) |
| 49 | [ViewBuktiPenerimaan](../../app/Filament/Resources/BuktiPenerimaans/Pages/ViewBuktiPenerimaan.php#L13) | Tetap langsung: fungsi berbeda | (EditAction); cetak |
| 50 | [EditBuktiPengeluaran](../../app/Filament/Resources/BuktiPengeluarans/Pages/EditBuktiPengeluaran.php#L14) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 51 | [ListBuktiPengeluarans](../../app/Filament/Resources/BuktiPengeluarans/Pages/ListBuktiPengeluarans.php#L13) | Satu aksi | (CreateAction) |
| 52 | [ViewBuktiPengeluaran](../../app/Filament/Resources/BuktiPengeluarans/Pages/ViewBuktiPengeluaran.php#L13) | Satu aksi | (EditAction) |
| 53 | [CreateCashIn](../../app/Filament/Resources/CashIns/Pages/CreateCashIn.php#L11) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 54 | [EditCashIn](../../app/Filament/Resources/CashIns/Pages/EditCashIn.php#L14) | Tetap langsung: fungsi berbeda | Panduan halaman ini; (ViewAction); (DeleteAction) |
| 55 | [ListCashIns](../../app/Filament/Resources/CashIns/Pages/ListCashIns.php#L18) | Tetap langsung: fungsi berbeda | Panduan halaman ini; (CreateAction) |
| 56 | [ViewCashIn](../../app/Filament/Resources/CashIns/Pages/ViewCashIn.php#L17) | Sudah terkelompok | Panduan halaman ini; (EditAction); **Cetak** (cetak, cetak_bkm); view_lpj |
| 57 | [EditDarci](../../app/Filament/Resources/Darcis/Pages/EditDarci.php#L15) | Satu aksi | (DeleteAction) |
| 58 | [ListDarcis](../../app/Filament/Resources/Darcis/Pages/ListDarcis.php#L13) | Satu aksi | (CreateAction) |
| 59 | [CreateDefisit](../../app/Filament/Resources/Defisits/Pages/CreateDefisit.php#L11) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 60 | [EditDefisit](../../app/Filament/Resources/Defisits/Pages/EditDefisit.php#L14) | Tetap langsung: fungsi berbeda | Panduan halaman ini; (ViewAction); (DeleteAction) |
| 61 | [ListDefisits](../../app/Filament/Resources/Defisits/Pages/ListDefisits.php#L18) | Tetap langsung: fungsi berbeda | Panduan halaman ini; (CreateAction) |
| 62 | [ViewDefisit](../../app/Filament/Resources/Defisits/Pages/ViewDefisit.php#L17) | Sudah terkelompok | Panduan halaman ini; (EditAction); **Cetak** (cetak, cetak_bkk); view_lpj |
| 63 | [ManageEkstrakurikulerWs4](../../app/Filament/Resources/EkstrakurikulerWs4/Pages/ManageEkstrakurikulerWs4.php#L15) | Tetap langsung: fungsi berbeda | Sync Ekstrakurikuler; (CreateAction) |
| 64 | [EditEkstrakurikuler](../../app/Filament/Resources/Ekstrakurikulers/Pages/EditEkstrakurikuler.php#L13) | Satu aksi | (DeleteAction) |
| 65 | [ListEkstrakurikulers](../../app/Filament/Resources/Ekstrakurikulers/Pages/ListEkstrakurikulers.php#L15) | Tetap langsung: fungsi berbeda | sync_ekskur; (CreateAction) |
| 66 | [EditEmployee](../../app/Filament/Resources/Employees/Pages/EditEmployee.php#L12) | Kosong | (kosong) |
| 67 | [ListEmployees](../../app/Filament/Resources/Employees/Pages/ListEmployees.php#L15) | Tetap langsung: fungsi berbeda | Sync Data Pegawai; (CreateAction) |
| 68 | [ManageExcludeProjectFromCalculateJps](../../app/Filament/Resources/ExcludeProjectFromCalculateJps/Pages/ManageExcludeProjectFromCalculateJps.php#L13) | Satu aksi | (CreateAction) |
| 69 | [EditFaseAktifitas](../../app/Filament/Resources/FaseAktifitas/Pages/EditFaseAktifitas.php#L13) | Satu aksi | (DeleteAction) |
| 70 | [ListFaseAktifitas](../../app/Filament/Resources/FaseAktifitas/Pages/ListFaseAktifitas.php#L13) | Satu aksi | (CreateAction) |
| 71 | [ManageFeeTransports](../../app/Filament/Resources/FeeTransports/Pages/ManageFeeTransports.php#L13) | Satu aksi | (CreateAction) |
| 72 | [EditGroupCek](../../app/Filament/Resources/GroupCeks/Pages/EditGroupCek.php#L13) | Tetap langsung: fungsi berbeda | Cetak; lihat_group |
| 73 | [ListGroupCeks](../../app/Filament/Resources/GroupCeks/Pages/ListGroupCeks.php#L13) | Satu aksi | (CreateAction) |
| 74 | [EditHonorBinaPrestasiAkademik](../../app/Filament/Resources/HonorBinaPrestasiAkademiks/Pages/EditHonorBinaPrestasiAkademik.php#L14) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 75 | [ViewHonorBinaPrestasiAkademik](../../app/Filament/Resources/HonorBinaPrestasiAkademiks/Pages/ViewHonorBinaPrestasiAkademik.php#L13) | Satu aksi | (EditAction) |
| 76 | [EditHonorBinaPrestasiNonAkademik](../../app/Filament/Resources/HonorBinaPrestasiNonAkademiks/Pages/EditHonorBinaPrestasiNonAkademik.php#L14) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 77 | [ViewHonorBinaPrestasiNonAkademik](../../app/Filament/Resources/HonorBinaPrestasiNonAkademiks/Pages/ViewHonorBinaPrestasiNonAkademik.php#L13) | Satu aksi | (EditAction) |
| 78 | [EditHonorEkskur](../../app/Filament/Resources/HonorEkskurs/Pages/EditHonorEkskur.php#L14) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 79 | [ListHonorEkskurs](../../app/Filament/Resources/HonorEkskurs/Pages/ListHonorEkskurs.php#L20) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 80 | [ViewHonorEkskur](../../app/Filament/Resources/HonorEkskurs/Pages/ViewHonorEkskur.php#L13) | Satu aksi | (EditAction) |
| 81 | [EditHonorNonEkskur](../../app/Filament/Resources/HonorNonEkskurs/Pages/EditHonorNonEkskur.php#L14) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 82 | [ListHonorNonEkskurs](../../app/Filament/Resources/HonorNonEkskurs/Pages/ListHonorNonEkskurs.php#L17) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 83 | [ViewHonorNonEkskur](../../app/Filament/Resources/HonorNonEkskurs/Pages/ViewHonorNonEkskur.php#L16) | Tetap langsung: fungsi berbeda | lihat_event; approve; reject |
| 84 | [EditHonorPendalamanMateri](../../app/Filament/Resources/HonorPendalamanMateris/Pages/EditHonorPendalamanMateri.php#L14) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 85 | [ViewHonorPendalamanMateri](../../app/Filament/Resources/HonorPendalamanMateris/Pages/ViewHonorPendalamanMateri.php#L13) | Satu aksi | (EditAction) |
| 86 | [ManageInternalEksternals](../../app/Filament/Resources/InternalEksternals/Pages/ManageInternalEksternals.php#L13) | Satu aksi | (CreateAction) |
| 87 | [EditItemAnggaran](../../app/Filament/Resources/ItemAnggarans/Pages/EditItemAnggaran.php#L14) | Satu aksi | (DeleteAction) |
| 88 | [ListItemAnggarans](../../app/Filament/Resources/ItemAnggarans/Pages/ListItemAnggarans.php#L13) | Satu aksi | (CreateAction) |
| 89 | [ViewItemAnggaran](../../app/Filament/Resources/ItemAnggarans/Pages/ViewItemAnggaran.php#L22) | Satu aksi | (EditAction) |
| 90 | [ManageJenjangs](../../app/Filament/Resources/Jenjangs/Pages/ManageJenjangs.php#L13) | Satu aksi | (CreateAction) |
| 91 | [ViewJenjangs](../../app/Filament/Resources/Jenjangs/Pages/ViewJenjangs.php#L15) | Satu aksi | (EditAction) |
| 92 | [ManageJoinTanggalPelaksanaanKegiatans](../../app/Filament/Resources/JoinTanggalPelaksanaanKegiatans/Pages/ManageJoinTanggalPelaksanaanKegiatans.php#L13) | Satu aksi | (CreateAction) |
| 93 | [EditKalenderAkademik](../../app/Filament/Resources/KalenderAkademiks/Pages/EditKalenderAkademik.php#L13) | Tetap langsung: fungsi berbeda | preview; (DeleteAction) |
| 94 | [ListKalenderAkademiks](../../app/Filament/Resources/KalenderAkademiks/Pages/ListKalenderAkademiks.php#L13) | Satu aksi | (CreateAction) |
| 95 | [ManageKategoriAktors](../../app/Filament/Resources/KategoriAktors/Pages/ManageKategoriAktors.php#L13) | Satu aksi | (CreateAction) |
| 96 | [EditKategoriItemAnggaran](../../app/Filament/Resources/KategoriItemAnggarans/Pages/EditKategoriItemAnggaran.php#L15) | Satu aksi | (DeleteAction) |
| 97 | [ListKategoriItemAnggarans](../../app/Filament/Resources/KategoriItemAnggarans/Pages/ListKategoriItemAnggarans.php#L15) | Satu aksi | (CreateAction) |
| 98 | [ManageKategoriOutcomes](../../app/Filament/Resources/KategoriOutcomes/Pages/ManageKategoriOutcomes.php#L13) | Satu aksi | (CreateAction) |
| 99 | [ManageKategoriProgramKerjas](../../app/Filament/Resources/KategoriProgramKerjas/Pages/ManageKategoriProgramKerjas.php#L15) | Tetap langsung: fungsi berbeda | (ExcelImportAction); (CreateAction) |
| 100 | [EditKelas](../../app/Filament/Resources/Kelas/Pages/EditKelas.php#L233) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 101 | [ListKelas](../../app/Filament/Resources/Kelas/Pages/ListKelas.php#L13) | Satu aksi | (CreateAction) |
| 102 | [ViewKelas](../../app/Filament/Resources/Kelas/Pages/ViewKelas.php#L14) | Tetap langsung: fungsi berbeda | (EditAction); (DeleteAction) |
| 103 | [EditKepalaUnit](../../app/Filament/Resources/KepalaUnits/Pages/EditKepalaUnit.php#L13) | Satu aksi | (DeleteAction) |
| 104 | [ListKepalaUnits](../../app/Filament/Resources/KepalaUnits/Pages/ListKepalaUnits.php#L13) | Kosong | (kosong) |
| 105 | [ManageKlasifikasiKebutuhans](../../app/Filament/Resources/KlasifikasiKebutuhans/Pages/ManageKlasifikasiKebutuhans.php#L13) | Satu aksi | (CreateAction) |
| 106 | [ListMasterFeeBinaPrestasiAkademiks](../../app/Filament/Resources/MasterFeeBinaPrestasiAkademiks/Pages/ListMasterFeeBinaPrestasiAkademiks.php#L15) | Tetap langsung: fungsi berbeda | sync_master_bina_prestasi; (CreateAction) |
| 107 | [ListMasterFeeBinaPrestasiNonAkademiks](../../app/Filament/Resources/MasterFeeBinaPrestasiNonAkademiks/Pages/ListMasterFeeBinaPrestasiNonAkademiks.php#L16) | Tetap langsung: fungsi berbeda | sync_master_bina_prestasi_non_akademik; (CreateAction) |
| 108 | [EditMasterFeePendalamanMateri](../../app/Filament/Resources/MasterFeePendalamanMateris/Pages/EditMasterFeePendalamanMateri.php#L13) | Satu aksi | (DeleteAction) |
| 109 | [ListMasterFeePendalamanMateris](../../app/Filament/Resources/MasterFeePendalamanMateris/Pages/ListMasterFeePendalamanMateris.php#L16) | Tetap langsung: fungsi berbeda | sync_master_pendalaman_materi; (CreateAction) |
| 110 | [EditMessageTemplate](../../app/Filament/Resources/MessageTemplates/Pages/EditMessageTemplate.php#L13) | Satu aksi | (DeleteAction) |
| 111 | [ListMessageTemplates](../../app/Filament/Resources/MessageTemplates/Pages/ListMessageTemplates.php#L13) | Satu aksi | (CreateAction) |
| 112 | [ManageMppTeacherAssignments](../../app/Filament/Resources/MppTeacherAssignment/Pages/ManageMppTeacherAssignments.php#L15) | Tetap langsung: fungsi berbeda | Sync MPP Teacher Assignments; (CreateAction) |
| 113 | [EditOrganization](../../app/Filament/Resources/Organizations/Pages/EditOrganization.php#L17) | Satu aksi | (DeleteAction) |
| 114 | [ListOrganizations](../../app/Filament/Resources/Organizations/Pages/ListOrganizations.php#L15) | Tetap langsung: fungsi berbeda | Sync Data Unit; (CreateAction) |
| 115 | [EditPengajuanPencairanAnggaran](../../app/Filament/Resources/PengajuanPencairanAnggarans/Pages/EditPengajuanPencairanAnggaran.php#L16) | Kosong | (kosong) |
| 116 | [ListPengajuanPencairanAnggarans](../../app/Filament/Resources/PengajuanPencairanAnggarans/Pages/ListPengajuanPencairanAnggarans.php#L91) | Satu aksi | Panduan halaman ini |
| 117 | [ViewPengajuanPencairanAnggaran](../../app/Filament/Resources/PengajuanPencairanAnggarans/Pages/ViewPengajuanPencairanAnggaran.php#L22) | Tetap langsung: fungsi berbeda | Panduan halaman ini; approve; reject |
| 118 | [EditPenjadwalanAktivitas](../../app/Filament/Resources/PenjadwalanAktivitas/Pages/EditPenjadwalanAktivitas.php#L138) | Tetap langsung: fungsi berbeda | programKerjaSee; (DeleteAction) |
| 119 | [ListPenjadwalanAktivitas](../../app/Filament/Resources/PenjadwalanAktivitas/Pages/ListPenjadwalanAktivitas.php#L13) | Satu aksi | (CreateAction) |
| 120 | [EditPenjadwalanHariLibur](../../app/Filament/Resources/PenjadwalanHariLiburs/Pages/EditPenjadwalanHariLibur.php#L18) | Kosong | (kosong) |
| 121 | [ListPenjadwalanHariLiburs](../../app/Filament/Resources/PenjadwalanHariLiburs/Pages/ListPenjadwalanHariLiburs.php#L21) | Tetap langsung: fungsi berbeda | (ExcelImportAction); (CreateAction) |
| 122 | [EditPenjadwalanHariPondasi](../../app/Filament/Resources/PenjadwalanHariPondasis/Pages/EditPenjadwalanHariPondasi.php#L13) | Satu aksi | (DeleteAction) |
| 123 | [ListPenjadwalanHariPondasis](../../app/Filament/Resources/PenjadwalanHariPondasis/Pages/ListPenjadwalanHariPondasis.php#L13) | Satu aksi | (CreateAction) |
| 124 | [EditPenjadwalanKategori](../../app/Filament/Resources/PenjadwalanKategoris/Pages/EditPenjadwalanKategori.php#L13) | Kosong | (kosong) |
| 125 | [ListPenjadwalanKategoris](../../app/Filament/Resources/PenjadwalanKategoris/Pages/ListPenjadwalanKategoris.php#L13) | Kosong | (kosong) |
| 126 | [ManagePenyediaKebutuhans](../../app/Filament/Resources/PenyediaKebutuhans/Pages/ManagePenyediaKebutuhans.php#L13) | Satu aksi | (CreateAction) |
| 127 | [ManagePeranPanitias](../../app/Filament/Resources/PeranPanitias/Pages/ManagePeranPanitias.php#L13) | Satu aksi | (CreateAction) |
| 128 | [EditPeran](../../app/Filament/Resources/Perans/Pages/EditPeran.php#L13) | Satu aksi | (DeleteAction) |
| 129 | [ListPerans](../../app/Filament/Resources/Perans/Pages/ListPerans.php#L13) | Satu aksi | (CreateAction) |
| 130 | [ManageProgramKerjaInvestasis](../../app/Filament/Resources/ProgramKerjaInvestasis/Pages/ManageProgramKerjaInvestasis.php#L13) | Satu aksi | (CreateAction) |
| 131 | [EditProgramKerja](../../app/Filament/Resources/ProgramKerjas/Pages/EditProgramKerja.php#L364) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 132 | [ListProgramKerjas](../../app/Filament/Resources/ProgramKerjas/Pages/ListProgramKerjas.php#L18) | Tetap langsung: fungsi berbeda | (ExcelImportAction); (CreateAction) |
| 133 | [ViewProgramKerja](../../app/Filament/Resources/ProgramKerjas/Pages/ViewProgramKerja.php#L28) | Tetap langsung: proses/status/navigasi | (AjukanProgramKerjaAction); (ExecutiveDirectorNotesAction); Reject project; (ApproveProgramKerjaAction); approveProgramPlh; rejectProgramPlh; (EditAction); lihat_perencanaan |
| 134 | [ViewProjectReport](../../app/Filament/Resources/ProgramKerjas/Pages/ViewProjectReport.php#L69) | Sudah terkelompok | status_approval_indicator; (ReassignPicProjectAction); **Ekspor / Cetak** (cetak_project_report, export_csv_project_report); submit_project_report; approve_project_report; reject_project_report; batalkan_submit_project_report |
| 135 | [ManageProkerIsBinaPrestasis](../../app/Filament/Resources/ProkerIsBinaPrestasis/Pages/ManageProkerIsBinaPrestasis.php#L13) | Satu aksi | (CreateAction) |
| 136 | [ManageProkerIsEkskurs](../../app/Filament/Resources/ProkerIsEkskurs/Pages/ManageProkerIsEkskurs.php#L13) | Satu aksi | (CreateAction) |
| 137 | [ManageProkerIsPendalamanMateris](../../app/Filament/Resources/ProkerIsPendalamanMateris/Pages/ManageProkerIsPendalamanMateris.php#L13) | Satu aksi | (CreateAction) |
| 138 | [ManageQuartalDates](../../app/Filament/Resources/QuartalDates/Pages/ManageQuartalDates.php#L13) | Satu aksi | (CreateAction) |
| 139 | [EditRekapHonorPerOrang](../../app/Filament/Resources/RekapHonorPerOrangs/Pages/EditRekapHonorPerOrang.php#L23) | Tetap langsung: fungsi berbeda | Panduan halaman ini; (DeleteAction) |
| 140 | [ListRekapHonorPerOrangs](../../app/Filament/Resources/RekapHonorPerOrangs/Pages/ListRekapHonorPerOrangs.php#L19) | Panduan + induk kosong | Panduan halaman ini; parent::getHeaderActions() → kosong |
| 141 | [EditSatuanFrekuensi](../../app/Filament/Resources/SatuanFrekuensis/Pages/EditSatuanFrekuensi.php#L13) | Satu aksi | (DeleteAction) |
| 142 | [ListSatuanFrekuensis](../../app/Filament/Resources/SatuanFrekuensis/Pages/ListSatuanFrekuensis.php#L13) | Satu aksi | (CreateAction) |
| 143 | [EditSatuanKuantitas](../../app/Filament/Resources/SatuanKuantitas/Pages/EditSatuanKuantitas.php#L13) | Satu aksi | (DeleteAction) |
| 144 | [ListSatuanKuantitas](../../app/Filament/Resources/SatuanKuantitas/Pages/ListSatuanKuantitas.php#L13) | Satu aksi | (CreateAction) |
| 145 | [EditSatuanVolume](../../app/Filament/Resources/SatuanVolumes/Pages/EditSatuanVolume.php#L13) | Satu aksi | (DeleteAction) |
| 146 | [ListSatuanVolumes](../../app/Filament/Resources/SatuanVolumes/Pages/ListSatuanVolumes.php#L13) | Satu aksi | (CreateAction) |
| 147 | [EditSiswa](../../app/Filament/Resources/Siswas/Pages/EditSiswa.php#L14) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 148 | [ListSiswas](../../app/Filament/Resources/Siswas/Pages/ListSiswas.php#L18) | Prioritas: kelompok pendukung | (ExcelImportAction); syncBranchKelas; (CreateAction) |
| 149 | [ViewSiswa](../../app/Filament/Resources/Siswas/Pages/ViewSiswa.php#L13) | Satu aksi | (EditAction) |
| 150 | [EditStatusWarnaKegiatan](../../app/Filament/Resources/StatusWarnaKegiatans/Pages/EditStatusWarnaKegiatan.php#L13) | Satu aksi | (DeleteAction) |
| 151 | [ListStatusWarnaKegiatans](../../app/Filament/Resources/StatusWarnaKegiatans/Pages/ListStatusWarnaKegiatans.php#L13) | Satu aksi | (CreateAction) |
| 152 | [ManageSumberDanas](../../app/Filament/Resources/SumberDanas/Pages/ManageSumberDanas.php#L13) | Satu aksi | (CreateAction) |
| 153 | [EditTahunPelajaran](../../app/Filament/Resources/TahunPelajarans/Pages/EditTahunPelajaran.php#L13) | Satu aksi | (DeleteAction) |
| 154 | [ListTahunPelajarans](../../app/Filament/Resources/TahunPelajarans/Pages/ListTahunPelajarans.php#L13) | Satu aksi | (CreateAction) |
| 155 | [EditDaftarMateriFrekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditDaftarMateriFrekuensi.php#L26) | Tetap langsung: fungsi berbeda | back; Tarik Data (getLoadDataAction) |
| 156 | [EditPanitiaEventFrekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditPanitiaEventFrekuensi.php#L34) | Tetap langsung: fungsi berbeda | back; Tarik Data (getLoadNestedDataAction) |
| 157 | [EditRincianKebutuhanEventFrekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditRincianKebutuhanEventFrekuensi.php#L30) | Tetap langsung: fungsi berbeda | back; Tarik Data (getLoadNestedDataAction) |
| 158 | [EditRundownEventFrekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditRundownEventFrekuensi.php#L32) | Tetap langsung: fungsi berbeda | back; Tarik Data (getLoadNestedDataAction) |
| 159 | [EditSdmEventFrekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditSdmEventFrekuensi.php#L32) | Tetap langsung: fungsi berbeda | back; Tarik Data (getLoadNestedDataAction) |
| 160 | [EditTanggalFrekuensiPelaksanaanProject](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/EditTanggalFrekuensiPelaksanaanProject.php#L14) | Satu aksi | (DeleteAction) |
| 161 | [ListTanggalFrekuensiPelaksanaanProjects](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ListTanggalFrekuensiPelaksanaanProjects.php#L13) | Kosong | (kosong) |
| 162 | [ViewLpj](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewLpj.php#L72) | Opsional: Administrasi LPJ | Panduan halaman ini; import_penggunaan_anggaran; go_to_pelaksanaan; submit_lpj; cancel_submit_lpj; ubah_status_lpj_super_admin; approve_lpj; reject_lpj; status_lpj_indicator; back |
| 163 | [ViewPelaksanaan](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPelaksanaan.php#L154) | Tetap langsung: proses/status/navigasi | go_to_persiapan; submit_pelaksanaan; go_to_lpj; back |
| 164 | [ViewPenggunaanAnggaran](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPenggunaanAnggaran.php#L36) | Tetap langsung: fungsi berbeda | submit_laporan; kembali |
| 165 | [ViewPersiapan](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewPersiapan.php#L82) | Tetap langsung: proses/status/navigasi | go_to_pelaksanaan; submit_persiapan; back |
| 166 | [ViewTanggalFrekuensiPelaksanaanProject](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewTanggalFrekuensiPelaksanaanProject.php#L90) | Sudah terkelompok | Panduan halaman ini; lihat_event; status_indicator; **Perencanaan** (Tarik Data (getLoadDataAction), **Ubah Perencanaan** (ubah_tanggal, ubah_panitia, ubah_materi, ubah_sdm, ubah_kebutuhan, ubah_rundown)); submit_perencanaan; approve_perencanaan; reject_perencanaan |
| 167 | [EditDaftarKebutuhan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditDaftarKebutuhan.php#L31) | Tetap langsung: fungsi berbeda | back; Tarik Data (getLoadNestedDataAction) |
| 168 | [EditDaftarMateriEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditDaftarMateriEvent.php#L26) | Tetap langsung: fungsi berbeda | back; Tarik Data (getLoadDataAction) |
| 169 | [EditJoinedTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditJoinedTanggalPelaksanaanKegiatan.php#L14) | Tetap langsung: fungsi berbeda | (ViewAction); (DeleteAction) |
| 170 | [EditPanitiaEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditPanitiaEvent.php#L34) | Tetap langsung: fungsi berbeda | back; Tarik Data (getLoadNestedDataAction) |
| 171 | [EditPesertaEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditPesertaEvent.php#L26) | Satu aksi | back |
| 172 | [EditRundownEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditRundownEvent.php#L31) | Tetap langsung: fungsi berbeda | back; Tarik Data (getLoadNestedDataAction) |
| 173 | [EditSdmNonPanitiaEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditSdmNonPanitiaEvent.php#L31) | Tetap langsung: fungsi berbeda | back; Tarik Data (getLoadNestedDataAction) |
| 174 | [EditTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditTanggalPelaksanaanKegiatan.php#L80) | Satu aksi | back |
| 175 | [EditTujuanEvent](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/EditTujuanEvent.php#L32) | Tetap langsung: fungsi berbeda | back; Tarik Data (getLoadDataAction) |
| 176 | [ListTanggalPelaksanaanKegiatans](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ListTanggalPelaksanaanKegiatans.php#L20) | Tetap langsung: fungsi berbeda | Panduan halaman ini; create_project_manajemen |
| 177 | [ViewHonor](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewHonor.php#L148) | Tetap langsung: fungsi berbeda | Panduan halaman ini; lihat_event |
| 178 | [ViewJoinedTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewJoinedTanggalPelaksanaanKegiatan.php#L13) | Satu aksi | (EditAction) |
| 179 | [ViewPencairan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewPencairan.php#L194) | Tetap langsung: fungsi berbeda | Panduan halaman ini; lihat_event |
| 180 | [ViewProjectManajemen](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewProjectManajemen.php#L30) | Tetap langsung: proses/status/navigasi | kembali; (EditAction); resubmitProposal; statusProposal; ApproveKeuangan; reject_event_keuangan |
| 181 | [ViewTanggalPelaksanaanKegiatan](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php#L154) | Tetap langsung: proses/status/navigasi | Panduan halaman ini; submit_event_kepala_unit; reject_event; tambah_catatan; submit_event_unit; ApproveKeuangan; EskalasiKeED; EskalasiKeYayasan; RejectED; ApproveYayasan; RejectYayasan; reject_event_keuangan; kembalikan_ke_perencanaan_super_admin; lihat_project; disubmit; submit_event; resubmit_event |
| 182 | [EditTanggalTerakhirApprovePlh](../../app/Filament/Resources/TanggalTerakhirApprovePlhs/Pages/EditTanggalTerakhirApprovePlh.php#L13) | Satu aksi | (DeleteAction) |
| 183 | [ListTanggalTerakhirApprovePlhs](../../app/Filament/Resources/TanggalTerakhirApprovePlhs/Pages/ListTanggalTerakhirApprovePlhs.php#L14) | Satu aksi | (CreateAction) |
| 184 | [ManageTujuanKarakterSpirituals](../../app/Filament/Resources/TujuanKarakterSpirituals/Pages/ManageTujuanKarakterSpirituals.php#L15) | Tetap langsung: fungsi berbeda | (ExcelImportAction); (CreateAction) |
| 185 | [ManageTujuanStrategis](../../app/Filament/Resources/TujuanStrategis/Pages/ManageTujuanStrategis.php#L13) | Satu aksi | (CreateAction) |
| 186 | [EditUndanganKegiatan](../../app/Filament/Resources/UndanganKegiatans/Pages/EditUndanganKegiatan.php#L13) | Satu aksi | (DeleteAction) |
| 187 | [EditUser](../../app/Filament/Resources/Users/Pages/EditUser.php#L17) | Satu aksi | (DeleteAction) |
| 188 | [ListUsers](../../app/Filament/Resources/Users/Pages/ListUsers.php#L13) | Satu aksi | (CreateAction) |

## Tindak lanjut implementasi

Pengguna menyetujui kedua rekomendasi. Menu Kelola Data Siswa dan Administrasi LPJ telah diterapkan tanpa mengubah handler/akses; lihat [laporan implementasi dan verifikasi](2026-10-29-implementasi-header-siswa-administrasi-lpj.md). Rekap delapan halaman terkelompok dan dua kandidat di atas adalah snapshot audit awal; setelah implementasi ada sepuluh halaman terkelompok, dengan jumlah deklarasi tetap 188.
