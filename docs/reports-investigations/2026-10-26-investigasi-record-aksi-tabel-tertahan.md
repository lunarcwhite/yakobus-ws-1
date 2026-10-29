# Investigasi record aksi tabel tertahan

- Tanggal: 26 Oktober 2026, Asia/Jakarta.
- Pemicu: pengguna melaporkan seluruh data modal tetap menunjuk record pertama dan perilaku serupa pada tombol di berbagai halaman.
- Modul: grouping record action terpusat; status: direproduksi dan diperbaiki, targeted/full suite lulus; verifikasi visual dibatasi alat.

## Ringkasan dan entitas

Grup Aksi dibuat terlalu lambat, saat view memanggil `getRecordActions()`. Pada request berikutnya Filament dapat memasang record langsung pada child action sebelum grup tersedia. Record itu terbawa ke clone tombol baris lain. Pusat masalah ada di [Table.php](../../app/Filament/Tables/Table.php); `RecordActionGroup` menerima action yang sudah terikat record lama.

Tidak ada query baru, perubahan skema atau koreksi data produksi. Reproduksi memakai fixture in-memory `TableActionsComponent` dengan record `alpha` dan `beta`. Masalah menyangkut ID target tombol, bukan hanya label modal. Belum dilakukan audit aktivitas produksi untuk menentukan apakah pernah terjadi perubahan record yang tidak dimaksudkan.

## Kronologi dan bukti

1. Baseline `TableActionsPresentationTest`: 10 test / 67 assertion lulus.
2. Test baru mengirim request browser langsung: `mountAction('inspect', [], ['table' => true, 'recordKey' => 'alpha'])`, tanpa helper `callTableAction()`.
3. Setelah aksi, HTML tombol Lihat pada baris Project Beta berisi `recordKey: alpha`. Assertion yang mengharuskan `beta` gagal.
4. Grup disiapkan segera setelah `parent::pushRecordActions()`. Test reproduksi kemudian lulus.

Tidak ada log aktivitas pengguna nyata yang diperiksa. Semua bukti menggunakan data sintetis.

Riwayat source: commit `9306f11e` (21 Oktober 2026, grouping aksi ke kolom kanan) sudah menunda pembentukan grup sampai `getRecordActions()`; commit `63477aec` (22 Oktober 2026) menambahkan penyembunyian kolom aksi kosong. Ini bukti riwayat kode, bukan bukti kapan pengguna pertama kali mengalami salah target.

## Akar masalah

`resolveTableAction()` pada Filament memasang record pada root group jika tersedia, atau pada action jika belum tersedia. `InteractsWithRecord::getRecord()` mengutamakan record langsung pada action daripada record milik grup. Karena pembentukan grup tertunda sampai render, registry child action sempat membawa record langsung; clone anak untuk baris berikutnya ikut membawa record tersebut.

Test lama menggunakan helper Filament yang melakukan resolusi/penyiapan action lebih dahulu. Test itu memeriksa handler dengan ID yang dipilih manual dan tidak memeriksa target tombol hasil render setelah request asli.

## Perbaikan

`Table::pushRecordActions()` mendaftarkan instance asli, lalu menyiapkan grup melalui `getRecordActions()` sebelum mounted action diselesaikan. Tidak ada perubahan vendor, handler bisnis, filter, URL, header/bulk action atau keluaran dokumen. Dropdown kanan, sticky, kondisi visible/disabled dan aksi tunggal dipertahankan.

Workaround `forceRender()` khusus honor dihapus. Factory schema modal honor tetap digunakan untuk mengisolasi field antar-clone; perubahan itu bukan solusi bug grouping global. Laporan perubahan honor: [modal update honor](2026-10-26-perubahan-modal-update-honor-keuangan.md).

## Verifikasi

Regresi baru memeriksa handler HTML yang benar-benar dikirim setelah request Livewire: dropdown role ED, aksi tunggal role PIC, serta pembukaan dan pembatalan konfirmasi bertingkat. Regresi honor meliputi A → B, penyimpanan B tanpa mengubah A, total rekap, sumber honor dan PDF aktual.

Targeted: `php artisan test tests/Feature/Tables tests/Unit/Honor/ApprovalHonorNominalUpdateTest.php tests/Unit/Honor/ApprovalHonorKeuanganActionsComprehensiveTest.php tests/Unit/Honor/ApprovalHonorKeuanganPerformanceTest.php tests/Feature/Cetak/CetakHonorTest.php --compact` lulus **560 test / 3.570 assertion**, 147,68 detik. Log lokal: `storage/logs/table-group-record-targeted.log` (diabaikan Git).

Full suite: `php artisan test --compact` lulus **1.697 test / 9.928 assertion**, tanpa failure/error, 604,53 detik. Log lokal: `storage/logs/table-group-record-full.log` (diabaikan Git). `git diff --check` dan pemeriksaan link laporan lokal lulus. Baseline dan targeted membutuhkan eksekusi test di luar sandbox karena subprocess test dalam sandbox gagal membaca `vendor/autoload.php` meskipun file tersedia; tidak dilakukan perubahan dependency.

Pemeriksaan visual Firefox diblokir alat computer-use karena dukungan kebijakan URL browser Windows belum tersedia. Semua halaman belum diperiksa satu per satu secara visual. Tidak ada klaim koreksi data historis.
