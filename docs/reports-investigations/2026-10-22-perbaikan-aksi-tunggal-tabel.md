# Aksi tunggal tabel tampil langsung

- Tanggal: 22 Oktober 2026.
- Pemicu: pengguna meminta satu tombol tidak dikelompokkan.
- Modul: aksi per record tabel Filament dan komponen Blade bersama, termasuk modal drill-down.
- Status: selesai, targeted dan full suite lulus.

## Ringkasan

Jumlah aksi yang terlihat menentukan presentasi per record: nol tanpa tombol, satu tampil langsung dengan label asli, dua atau lebih masuk dropdown Aksi. Aksi disabled tetap dihitung. Posisi kanan, sticky dan penghilangan kolom kosong tetap mengikuti perbaikan sebelumnya.

## Entitas dan data

Tidak ada perubahan database atau data produksi. Fixture Project Alpha/Beta dan Event Modal 1–8 dipakai untuk verifikasi, termasuk role ED/PIC, record draft/approved dan tabel laporan honor dengan Detail serta Absensi.

## Kronologi dan audit trail

Setelah permintaan pengguna, baseline tabel lulus sebelum perubahan aplikasi. Pemeriksaan menemukan pengelompokan sebelumnya selalu membungkus satu aksi. Perubahan hanya presentasi, tanpa transaksi bisnis atau activity log produksi yang diubah.

## Analisis dan solusi

- [RecordActionGroup](../../app/Filament/Tables/RecordActionGroup.php) menghitung aksi terlihat secara rekursif, menghormati hidden/visible grup induk. Untuk satu aksi, render clone sebagai tombol langsung dengan record dan table asli. Registry serta instance handler asli tetap dipertahankan; clone untuk tombol tidak mengubah menu record lainnya.
- [Komponen Blade](../../resources/views/components/table-row-actions.blade.php) menghitung kontrol link/button yang dirender oleh kondisi Blade. Satu kontrol memakai slot asli secara inline; beberapa kontrol tetap menggunakan native popover. MutationObserver mengevaluasi ulang perubahan isi slot Livewire dan dibersihkan saat komponen dihancurkan. Slot tidak dipindahkan sehingga atribut, handler dan scope modal tetap tersedia.
- [Tema bersama](../../resources/views/filament/components/table-actions-theme.blade.php) memberi border dan warna tema untuk tombol/link tunggal. Aturan sticky tetap sama.
- [AGENTS.md](../../AGENTS.md) Bagian 5.A diselaraskan dengan keputusan pengguna; pengelompokan header tabel tetap mengikuti Bagian 5.B.

## Dampak hulu ke hilir

Input visibilitas tetap berasal dari kondisi asli masing-masing action dan role/record aktif. Handler, URL/tab baru, konfirmasi, disabled dan otorisasi server tidak diganti. Query, filter, kalkulasi, isi PDF/Excel dan API tidak diubah; komponen yang diubah khusus browser. Aksi ekspor record yang tersedia tunggal kini dapat tampil langsung dengan handler ekspor aslinya.

## Verifikasi

- Baseline `php artisan test tests/Feature/Tables --compact`: **25 test / 204 assertion lulus**.
- Targeted perintah sama: **27 test / 220 assertion lulus**. Meliputi tombol langsung, label, URL/tab baru, disabled, handler record, role berubah, nested group, kolom kosong, pencarian, pagination, deferred loading dan regresi header/modal.
- Pint pada file PHP perubahan dan pemeriksaan diff dokumentasi.
- Browser fixture terisolasi: tombol Lihat Event tampil langsung pada modal scorecard, menu Detail/Absensi tetap popover untuk beberapa aksi, Escape menutup menu dan mengembalikan fokus, scroll modal, tema terang/gelap serta kontainer sempit. Bukti lokal `storage/framework/testing/single-action-modal.png` (diabaikan Git).
- Batas browser: sesi/record produksi tidak diakses. Handler Filament dibuktikan melalui Livewire test; server fixture browser memakai sesi array dan tidak dipakai untuk verifikasi request mutasi.
- Full suite: `php artisan test --parallel --processes=4 --compact`: **1.183 test / 6.583 assertion lulus**, 119,60 detik, 0 failure/error.
