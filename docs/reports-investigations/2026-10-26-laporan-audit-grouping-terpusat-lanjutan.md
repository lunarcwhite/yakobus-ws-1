# Audit lanjutan grouping terpusat

- Tanggal: 26 Oktober 2026, Asia/Jakarta.
- Pemicu: pengguna meminta audit grouping lain setelah bug target record yang tertahan ditemukan.
- Basis: commit `ee3ee173`; working tree bersih sebelum audit.
- Status: targeted dan full suite lulus; tidak ditemukan bug fatal tambahan dalam skenario yang diuji.

## Ringkasan

Audit memeriksa pusat grouping record, header, nested group, bulk action, menu Blade dan tema aksi tabel. Tidak ditemukan pola pembentukan grup terlambat pada header. HeaderActionGroup membuat grup saat konfigurasi; bulk memakai BulkActionGroup native Filament tanpa override khusus aplikasi. Tidak ada perubahan kode aplikasi atau data produksi dalam audit ini. Sembilan test regresi ditambahkan untuk mempertahankan bukti pemeriksaan.

Kesimpulan terbatas pada source dan skenario pengujian yang dijelaskan di bawah; bukan jaminan bahwa setiap handler bisnis pada semua halaman telah diaudit otorisasinya atau diuji secara visual.

## Inventaris dan entitas

| Pusat implementasi | Inventaris | Pemeriksaan |
|---|---|---|
| [Table](../../app/Filament/Tables/Table.php) dan [RecordActionGroup](../../app/Filament/Tables/RecordActionGroup.php) | Factory tabel terpusat; menu disiapkan saat registrasi setelah perbaikan sebelumnya | Target baris, aksi tunggal, nested group, pembatalan modal, parent visibility |
| [HeaderActionGroup](../../app/Filament/Tables/HeaderActionGroup.php) | 7 pemanggilan pada 6 file aplikasi | Registrasi instance, parameter/isian modal berulang, export URL, disabled/hidden |
| BulkActionGroup native | Penggunaan pada 83 file aplikasi; tidak ada wrapper grouping bulk khusus | Pemilihan Alpha, Beta dan keduanya setelah aksi record; tidak memakai pilihan batch sebelumnya |
| [table-row-actions](../../resources/views/components/table-row-actions.blade.php) | 23 pemanggilan pada 8 file Blade | Link/parameter/target tab, onclick/data-record dan disabled tetap terikat baris masing-masing |
| [table-actions-theme](../../resources/views/filament/components/table-actions-theme.blade.php) | Tema sticky/dropdown bersama | CSS berada pada media screen dan tidak menulis target record atau mengubah layout PDF |
| AppServiceProvider | Binding `Filament\Tables\Table` ke kelas aplikasi menggunakan bind, bukan singleton | Tidak ditemukan cache grup statis lintas komponen |

Jumlah pemakaian adalah inventaris source, bukan jumlah halaman yang semuanya dibuka secara manual. Fixture baru menggunakan array sintetis Alpha/Beta tanpa database atau mutasi transaksi nyata.

## Kronologi dan bukti

1. Baseline empat file test grouping: **30 test / 240 assertion lulus**.
2. Pembacaan source header menunjukkan grup dibuat sebelum action didaftarkan pada tabel, berbeda dari akar masalah lazy grouping sebelumnya.
3. Test baru menggunakan `mountAction`, `callMountedAction` dan `unmountAction` melalui Livewire langsung, untuk menghindari helper yang dapat menutupi urutan request browser.
4. Targeted setelah tambahan test: **39 test / 275 assertion lulus**.

Tidak ada inspeksi activity log produksi pada audit ini. Penentuan apakah bug sebelumnya pernah menyebabkan mutasi record yang salah memerlukan audit data historis terpisah.

## Hasil pemeriksaan

Sembilan skenario di [CentralGroupingAuditTest](../../tests/Feature/Tables/CentralGroupingAuditTest.php):

1. Header dibuka dengan parameter/isian pertama, ditutup, lalu dibuka dengan parameter/isian kedua; heading, form dan data submit harus menggunakan pembukaan kedua.
2. Aksi record dijalankan sebelum header; header tidak mewarisi record dan export menggunakan parameter unit terbaru beserta tab baru.
3. Modal nested record Alpha dibatalkan lalu Beta disubmit; target dan URL kedua baris tetap independen.
4. Bulk action setelah aksi record memakai pilihan Alpha, kemudian Beta, kemudian keduanya secara tepat.
5. Perubahan role/ketersediaan mengevaluasi ulang visibilitas header dan nested group.
6. Request mount langsung untuk aksi yang grupnya tersembunyi tidak menjalankan handler pada fixture.
7. Perubahan role ketika modal header sudah terbuka tidak menyimpan hasil pada fixture.
8. Header disabled setelah eksekusi pertama tidak dapat dijalankan lagi melalui mount langsung.
9. Render dua baris Blade mempertahankan href, parameter unit, target tab, onclick, data-record dan disabled per baris.

Pengujian visibilitas/penolakan tersebut membuktikan alur fixture dan pipeline grouping. Itu tidak menggantikan kewajiban otorisasi server pada setiap handler bisnis aplikasi. Test lama tetap memeriksa menu kosong, pagination, pencarian, deferred loading, aksi tunggal, real header Program Kerja/ekspor dan komponen laporan honor.

## Tindakan dan kanal hilir

Tidak ada bug baru yang membutuhkan perubahan aplikasi ditemukan pada pemeriksaan ini. Tambahan hanya fixture, test dan dokumentasi. Query/scoping, handler, URL produksi, data cetak/PDF/Excel dan policy tidak diubah. Pemeriksaan URL fixture dan test header produksi memastikan grouping tetap mempertahankan tujuan ekspor; audit ini tidak mengeksekusi seluruh jenis ekspor pada 83 pengguna bulk action.

## Verifikasi dan batas klaim

- Targeted: `php artisan test tests/Feature/Tables/CentralGroupingAuditTest.php tests/Feature/Tables/TableActionsPresentationTest.php tests/Feature/Tables/HeaderActionsPresentationTest.php tests/Feature/Tables/OptionalTableActionsTest.php tests/Feature/Tables/HonorReportTableActionsTest.php --compact`: **39 passed / 275 assertions**, 11,38 detik. Log lokal `storage/logs/central-grouping-audit-targeted.log` diabaikan Git.
- Full suite: `php artisan test --compact`: **1.706 passed / 9.963 assertions**, tanpa failure/error, 586,38 detik. Log lokal `storage/logs/central-grouping-audit-full.log` diabaikan Git. `git diff --check` dan pemeriksaan link lokal laporan lulus.
- Pemeriksaan visual browser (Escape, focus trap, popover/top layer, tema dan area sempit) belum diverifikasi pada sesi audit ini. Alat computer-use sebelumnya memblokir Firefox karena dukungan kebijakan URL browser Windows belum tersedia. Pengujian Blade di sini memeriksa HTML/atribut, bukan eksekusi JavaScript browser.
- Tidak ada klaim audit transaksi historis atau seluruh kombinasi izin handler aplikasi.
