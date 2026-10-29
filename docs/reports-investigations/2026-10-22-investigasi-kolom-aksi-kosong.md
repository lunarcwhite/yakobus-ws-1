# Perbaikan kolom Aksi kosong pada tabel

- Tanggal: 22 Oktober 2026.
- Pemicu: screenshot pengguna pada tabel project dengan header Aksi dan sel kosong.
- Modul: presentasi tabel Filament terpusat, termasuk Resource, Page, Relation Manager dan Widget yang memakai binding Table aplikasi.
- Status: selesai; targeted dan full suite lulus.

## Ringkasan

Header dan sel Aksi sekarang dihilangkan ketika tidak ada aksi terlihat pada seluruh record halaman aktif. Jika satu record memiliki aksi terlihat, kolom tetap tersedia dan baris tanpa aksi tetap memiliki sel kosong agar sejajar. Aksi disabled tetap terlihat sesuai aturan semula.

## Data dan entitas

Screenshot menampilkan project Pembinaan Prestasi (BP) dan Student Led Conference, unit SMA. ID record dan role sesi tidak tersedia dari screenshot. Tidak ada perubahan data produksi atau schema. Reproduksi memakai record in-memory Project Alpha dan Project Beta.

## Kronologi dan audit trail

Investigasi dilakukan berdasarkan screenshot dan kode pada 22 Oktober 2026. Baseline tabel dijalankan sebelum perubahan aplikasi. Test reproduksi menunjukkan kolom tetap muncul untuk seluruh aksi tersembunyi. Tidak ada mutasi data bisnis sehingga pemeriksaan activity log produksi tidak diperlukan.

## Akar masalah

View bawaan Filament menentukan keberadaan header, sel dan colspan dari jumlah action terdaftar. Visibilitas tombol diperiksa per record setelahnya. Akibatnya, menu yang tersembunyi masih menyisakan kolom. Selain itu, grup bertingkat dapat dianggap tersedia walaupun semua action di dalamnya tersembunyi.

## Perbaikan

- [Table](../../app/Filament/Tables/Table.php) memberikan daftar aksi khusus render melalui `getExtraViewData()`. Pemeriksaan menggunakan clone action dan record halaman aktif dari cache record bawaan Filament. Tidak mengambil seluruh halaman atau memicu pemuatan tabel yang masih deferred.
- [RecordActionGroup](../../app/Filament/Tables/RecordActionGroup.php) memeriksa keberadaan aksi terlihat sampai ke anak grup. Kondisi hidden/visible dan otorisasi bawaan tetap dievaluasi.
- Registry action, handler, URL, konfirmasi, header dan bulk action tetap mengikuti konfigurasi asli. Hasil pemeriksaan tidak disimpan lintas request sehingga perubahan role, pencarian dan pagination dievaluasi ulang.
- Aturan kolom kosong dicatat pada [AGENTS.md](../../AGENTS.md), Bagian 5.A.

## Dampak hulu ke hilir

Perubahan terbatas pada daftar action untuk view tabel browser. Query, filter, urutan data, kalkulasi dan registry handler tidak diubah. Cetak/ekspor project tetap memakai action serta controller/template yang sama; tidak ada perubahan isi atau layout PDF/Excel. Komponen Blade kustom tidak memakai renderer Filament ini dan tidak diubah.

## Verifikasi

- Baseline: `php artisan test tests/Feature/Tables --compact`: **18 test, 159 assertion lulus**.
- Targeted sesudah perbaikan: perintah yang sama, **25 test, 204 assertion lulus**.
- [OptionalTableActionsTest](../../tests/Feature/Tables/OptionalTableActionsTest.php) menguji HTML header/sel, nested group tersembunyi, aksi hanya pada baris kedua, disabled, pergantian role, handler record, pagination, pencarian, hasil kosong dan deferred loading. Closure visibilitas dieksekusi melalui Livewire.
- Browser: fixture dengan komponen Filament nyata, tema terang/gelap, kontainer 760/360 px dan scroll horizontal. Kolom tersembunyi pada tabel tanpa aksi; menu tetap di kanan pada tabel campuran. Bukti lokal: `storage/framework/testing/empty-action-light.png` dan `empty-action-dark.png` (diabaikan Git).
- Batas verifikasi browser: data fixture terisolasi; sesi role dan record produksi pada screenshot tidak diakses.
- Full suite: `php artisan test --parallel --processes=4 --compact`: **1.181 test, 6.567 assertion lulus**, 133,90 detik (0 failure/error).
- Pint dijalankan pada seluruh file PHP perubahan. Runner sandbox sempat tidak dapat membaca bootstrap; pengujian diulang di luar sandbox, tanpa mengubah assertion.
