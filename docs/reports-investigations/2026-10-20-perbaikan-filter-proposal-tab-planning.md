# Filter Proposal Disetujui pada tab Planning

## 1. Metadata

- Tanggal: 20 Oktober 2026 (Asia/Jakarta).
- Pemicu: persetujuan pengguna untuk menambahkan filter opsional pada tab Planning setelah [audit Pola 2](2026-10-20-laporan-audit-pola-2-label-definisi-angka.md).
- Cakupan implementasi laporan ini: keterangan Design/Planning dan filter daftar event pada detail Project.
- Status: implementasi selesai; verifikasi akhir dicatat pada bagian 7.

## 2. Ringkasan eksekutif

Tab Planning tetap menampilkan seluruh event project secara default. Tombol filter **Proposal Disetujui: Nonaktif/Aktif** membatasi daftar ke proposal yang telah mendapat persetujuan akhir sesuai alur yang ada. Filter dapat dimatikan kembali dan tidak mengubah data atau status proposal.

Keterangan tambahan menjelaskan Design sebagai data awal/snapshot, sedangkan Planning merupakan data terkini yang menjadi acuan fase selanjutnya. Persetujuan proposal tidak disamakan dengan selesainya seluruh perencanaan per periode. Pengguna menyatakan kasus kehilangan/perbedaan data Design/Planning sebelumnya telah diperbaiki; pekerjaan ini tidak mengulang perbaikan tersebut.

## 3. Data dan entitas terdampak

Tidak ada data produksi yang dimutasi. Filter membaca `ProgramKerja::tanggalPelaksanaanKegiatan()` kemudian `TanggalPelaksanaanKegiatan::approvalProposal()` dengan `approval_proposal.status_approved` pada status `StatusApprovalProposal::readyForPersiapan()`: `DIAPPROVE_FINANCE`, `DIAPPROVE_KEPALA_UNIT`, dan `DIAPPROVE_UNIT`. Dua status terakhir meliputi jalur tanpa anggaran. Proposal yang belum ada, diajukan, ditolak, atau masih dieskalasi tidak masuk hasil aktif.

Schema diperiksa melalui migration 7 November 2025 (project/event), 18 November 2025 (approval_proposal), serta 22 April 2026 (FK event pada approval_proposal dan penghapusan status_proposal), dan pencarian migration lanjutan. Ini bukti riwayat repository, bukan inspeksi schema produksi. SQLite mengadaptasi boolean status sebagai integer; test tidak membuktikan DDL MySQL atau schema drift produksi.

## 4. Kronologi dan audit trail

1. Pengguna menetapkan Design sebagai data awal yang disnapshot dan Planning sebagai data hasil pembaruan yang dipakai selanjutnya.
2. Pengguna menyetujui filter Proposal Disetujui dengan default nonaktif. Panduan Persekolahan ditunda.
3. Baseline scorecard/sinkronisasi dan monitoring lulus 31 test, 201 assertion.
4. Filter dan keterangan ditambahkan, dengan test closure Filament nyata untuk seluruh enum status, pembatasan project, kondisi kosong, dan toggle ulang.

Tidak ada pembacaan activity_log produksi, perubahan transaksi, atau perubahan Google Docs. Tidak ada klaim reproduksi kasus Misa Hari Besar terhadap database produksi.

## 5. Akar masalah

Tab menampilkan data Planning aktif tanpa menjelaskan perbedaannya dengan snapshot Design atau cakupan approval. Menyembunyikan seluruh event yang belum approved secara default akan menyulitkan pengguna melihat pekerjaan yang masih berlangsung. Filter opsional menyediakan kedua kebutuhan tersebut tanpa mengubah aturan approval.

## 6. Implementasi dan kanal hilir

- [ProgramKerjaTabs](../../app/Filament/Components/Tabs/ProgramKerjaTabs.php): keterangan data, aksi filter, query event milik project, dan pesan hasil kosong sesuai kondisi filter.
- [ViewProgramKerja](../../app/Filament/Resources/ProgramKerjas/Pages/ViewProgramKerja.php): properti boolean UI dengan default `false`.
- [Test filter](../../tests/Unit/Budget/PlanningProposalFilterTest.php): schema Filament aktif, closure state/label/placeholder serta action dievaluasi langsung. Test memeriksa tidak ada mutasi status dan hasil tidak meluas ke project lain.

Filter hanya berlaku pada daftar event tab Planning di halaman detail Project. Tab ini berupa infolist, bukan tabel ekspor, dan tidak memiliki tombol PDF/Excel untuk daftar hasil filter tersebut. Tidak ada parameter filter baru yang diteruskan ke rekap budget, API atau dokumen resmi. Snapshot Design, total anggaran project, dan approval tetap mengikuti jalur sebelumnya. Tidak ada pemanggilan resetTable atau perubahan filter tabel lain; state boolean bertahan saat schema tab dibangun ulang dan kembali nonaktif saat halaman baru dibuka.

Keputusan Pola 2 lainnya tetap dicatat untuk pekerjaan berikutnya: nama Serapan Pencairan/Serapan LPJ; judul Total Pencairan & Pengajuan Honor; honor Preparation seluruh pengajuan dan Reporting hanya Approved Finance; keyword sumber dana **Bukan Dana BOS, Bukan Project Investasi**. Implementasi filter ini tidak mengklaim keputusan-keputusan tersebut sudah diterapkan. Nomor 5 (Panduan Persekolahan) ditunda atas arahan pengguna.

## 7. Verifikasi

- Baseline: `php artisan test tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php tests/Unit/Budget/MonitoringBudgetTableTest.php` — 31 test, 201 assertion lulus.
- PHP dalam sandbox tidak dapat membuka `vendor/autoload.php`; baseline di atas berhasil setelah dijalankan di luar sandbox dengan persetujuan.
- Targeted final: `php artisan test tests/Unit/Budget/PlanningProposalFilterTest.php tests/Unit/Budget/BudgetItemCounterTest.php` — 6 test, 41 assertion lulus, termasuk pesan hasil kosong. Setup test filter sempat gagal karena container schema belum diinisialisasi; setup diperbaiki dengan boot `getComponents()`, tanpa melonggarkan assert aplikasi.
- Full suite pertama: `php artisan test --parallel --processes=4 --compact` — 1.076 test, 5.737 assertion lulus, exit 0 (295,10 detik). Assertion pesan kosong terakhir ditambahkan saat run berlangsung; run final diulang untuk mencakup assertion tersebut.
- Full suite final: `php artisan test --parallel --processes=4 --compact` — **1.076 test, 5.738 assertion, 0 failure/error**, exit 0, durasi 262,01 detik. Log lokal: `storage/logs/pola2-planning-full-suite-final.log` (tidak di-commit).
- Sintaks PHP, review diff, pemeriksaan tautan lokal dokumentasi yang diubah, serta `git diff --check` lulus. Belum ada klaim pengujian browser interaktif atau MySQL.
