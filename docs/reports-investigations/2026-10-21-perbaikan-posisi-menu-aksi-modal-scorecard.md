# Perbaikan posisi menu Aksi dalam modal drill-down scorecard

## 1. Metadata

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Pemicu: screenshot pengguna menunjukkan menu Lihat Event jauh di kiri tombol Aksi dan menu tertinggal di luar tabel modal.
- Status: selesai; baseline, targeted, browser modal asli dan full suite lulus.
- Cakupan: komponen menu per baris Blade yang dipakai modal Scorecard, Budget, Monitoring, Evaluasi Kuartal dan laporan honor kustom.
- Acuan: [implementasi awal Pola 5](2026-10-21-perbaikan-pola-5-aksi-tabel-kanan.md), commit `9306f11e`.

## 2. Ringkasan eksekutif

Regresi posisi menu berhasil direproduksi di dalam modal Filament asli menggunakan data contoh. Pengujian browser implementasi awal memakai tabel halaman biasa sehingga tidak membuktikan ketepatan posisi menu di konteks modal. Dropdown berposisi fixed pada implementasi awal memakai sistem koordinat yang tidak sesuai pada modal; menu juga dapat tetap terbuka ketika tombol lain dipilih atau kontainer digeser.

Komponen Blade kini memakai native Popover API (`popover="auto"`) pada top layer browser. Menu tetap merupakan anak DOM modal, sehingga fokus keyboard tetap berada dalam cakupan focus trap. Posisi dihitung dari persegi tombol pada viewport, rata kanan, berjarak 8 px, dan dapat berpindah ke atas bila ruang bawah tidak cukup. Browser menegakkan satu menu auto terbuka serta penutupan klik di luar. Komponen menutup menu saat scroll kontainer, resize, modal ditutup atau aksi dipilih; Escape mengembalikan fokus ke tombol tanpa menutup modal induk.

## 3. Entitas dan file terdampak

- [table-row-actions](../../resources/views/components/table-row-actions.blade.php): native popover, posisi viewport, fokus dan lifecycle penutupan.
- [table-actions-theme](../../resources/views/filament/components/table-actions-theme.blade.php): warna teks/background, ukuran, scroll menu dan styling popover pada media screen.
- [TableActionsPresentationTest](../../tests/Feature/Tables/TableActionsPresentationTest.php) dan [ModalTableActionsComponent](../../tests/Fixtures/ModalTableActionsComponent.php): render template Evaluasi Kuartal produksi di modal Filament asli, delapan record contoh dengan URL masing-masing.
- [AGENTS.md](../../AGENTS.md) bagian 5.A: membedakan fixed dropdown bawaan dari top layer yang diperlukan menu Blade dalam modal.

Tidak ada query, migration, transaksi atau data produksi yang diubah. Pengguna tidak memberikan ID transaksi untuk ditelusuri; reproduksi menggunakan fixture terisolasi, bukan akses akun produksi.

## 4. Kronologi dan audit trail

1. Pengguna mengirim gambar regresi setelah perubahan pengelompokan aksi.
2. Baseline terkait tabel dan Evaluasi Kuartal dijalankan: 17 test, 122 assertion lulus. Kelulusan server-side ini tidak mencakup geometri dropdown browser.
3. Kode modal, dropdown dan plugin floating yang terpasang diperiksa; opsi teleport plugin hanya memilih strategi fixed, tidak memindahkan DOM ke lapisan lain.
4. Reproduksi browser pada modal asli menunjukkan tombol kanan pada x=1.032,80, tetapi menu kanan pada x=840,80, selisih 192 px; posisi vertikal menu juga meleset.
5. Setelah koreksi, tepi kanan menu dan tombol sama, dengan jarak bawah 8 px pada skenario ruang cukup. Template Evaluasi Kuartal asli juga diuji dengan scroll dan pergantian baris.

Tidak ada pembacaan activity log produksi. Tidak ada perubahan pada kalkulasi anggaran, izin atau fitur Pola 6.

## 5. Analisis akar masalah

Komponen sebelumnya membungkus link dalam dropdown Filament `bottom-end` dengan opsi teleport. Implementasi plugin terpasang mengubah strategi menjadi fixed, tetapi elemen tetap di dalam kontainer modal. Pada konteks layout modal, hasil perhitungan posisi dropdown tidak cocok dengan posisi yang dirender browser; hasil reproduksi menyimpang sebesar offset modal.

Penutupan menu juga bergantung pada listener klik di luar bawaan, sedangkan trigger memakai `click.stop`. Klik tombol baris lain dapat terhalang mencapai listener tersebut, sehingga menu lama tidak tertutup. Menu yang terus terbuka selama scroll menambah kesan menu melayang atau tertinggal.

Top layer native mengatasi konteks posisi tanpa memindahkan menu keluar dari DOM modal atau melemahkan focus trap. Mode auto memberikan perilaku satu menu serta light-dismiss. Perhitungan posisi sendiri diperlukan untuk meratakan menu dengan tombol dan membatasi ukuran pada viewport. Dukungan Popover API merupakan prasyarat browser; tidak ditambahkan fallback diam-diam. ActionGroup tabel Filament tetap memakai implementasinya sendiri; perbaikan ini khusus komponen Blade bersama yang menimbulkan regresi gambar pengguna.

## 6. Solusi dan dampak hulu ke hilir

- Trigger Aksi di kolom kanan sticky tetap dipertahankan.
- Link/handler/data-* dan kondisi ketersediaan slot tidak diubah. Penutupan memakai fase capture agar link dengan `click.stop` tetap menutup menu tanpa menghalangi aksi aslinya.
- Fokus pertama diarahkan ke link/tombol menu tanpa scroll; Escape menutup menu dan memulihkan fokus trigger. ID menu unik dibuat Alpine `x-id`; `aria-expanded` mengikuti keadaan native.
- Scroll di dalam menu panjang tetap diizinkan; scroll di luar menu menutupnya. Resize dan event modal-closed juga menutup menu.
- Semua pemakai komponen Blade menerima koreksi yang sama. Tidak ada perubahan pada filter, urutan, ACL, label status, nominal atau dataset.
- CSS baru hanya untuk browser/media screen. Template PDF, Excel, API dan query tidak mengonsumsi menu ini; tidak ada render PDF baru pada koreksi posisi browser.
- Backlog Pola 5 lainnya, penundaan lama dan prioritas Pola 6 sesi baru tetap berlaku.

## 7. Verifikasi

- Baseline: **17 test, 122 assertion lulus**, 25,14 detik.
- Targeted: `php artisan test tests/Feature/Tables tests/Feature/Evaluasi/DashboardEvaluasiKuartalPageTest.php tests/Feature/Scorecard --compact` — **95 test, 684 assertion lulus**, 64,89 detik. Percobaan sandbox sempat gagal membaca vendor/autoload.php; rerun berizin di luar sandbox lulus.
- Regression baru memverifikasi delapan popover native di dalam modal nyata dan URL sesuai record, selain pengujian visible/disabled/handler/URL yang sudah ada. Test server-side tidak dianggap sebagai bukti posisi pixel.
- Browser: reproduksi sebelum koreksi dan pengukuran sesudahnya pada modal Filament; template Evaluasi Kuartal asli, baris pertama/terakhir dan pergantian baris, fokus serta Escape tanpa menutup modal. Setelah scroll vertikal dan horizontal, jumlah menu terbuka kembali nol.
- Browser viewport tablet **768×900**, tema gelap: tepi kanan menu dan tombol berbeda kurang dari 0,001 px; hanya satu menu terbuka. Scroll horizontal 76,8 px menutup menu, kemudian menu pada baris lain berhasil dibuka. Viewport dikembalikan ke pengaturan awal.
- Bukti lokal (tidak di-commit): `storage/framework/testing/pola5-modal-fixed.png` dan `storage/framework/testing/pola5-modal-dark-tablet.png`. Harness QA memakai loopback dan data in-memory; bukan route publik atau database produksi.
- **Full suite:** `php artisan test --parallel --processes=4 --compact` — **1.161 test, 6.383 assertion, 0 failure/error**, exit 0, 217,34 detik. Log lokal `storage/framework/testing/pola5-modal-full-suite.log` tidak di-commit. Suite mencakup tambahan test Pola 6 dari pembaruan repository sesi lain yang sudah tersedia pada run ini; perubahan Pola 6 tidak dimasukkan ulang dalam commit koreksi modal.
- Pint dua file PHP yang ditambah/diubah, review diff, tautan lokal dan `git diff --check` lulus. Aturan AGENTS.md diperbarui untuk membedakan fixed positioning dan top layer, serta mengharuskan pengujian konteks modal, scroll dan fokus.
