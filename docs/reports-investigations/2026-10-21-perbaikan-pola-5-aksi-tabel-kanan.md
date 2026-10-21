# Pola 5 — tombol Aksi di kanan dan tetap terjangkau

## 1. Metadata

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Pemicu: keluhan kolom kanan tertutup dari ED, PIC dan Head pada tab sumber audit.
- Keputusan pengguna: tombol aksi per baris tetap di kanan dan dikelompokkan ke dalam tombol Aksi.
- Status: implementasi awal lulus verifikasi yang dicatat di bawah; regresi posisi dropdown di modal kemudian dilaporkan pengguna dan ditindaklanjuti dalam [laporan koreksi modal](2026-10-21-perbaikan-posisi-menu-aksi-modal-scorecard.md). Pemeriksaan browser awal belum mereproduksi konteks modal Filament asli.
- Branch awal: `dev`, HEAD sebelum perubahan `a5187a77`.
- Acuan: [audit awal Pola 5](2026-10-21-laporan-audit-pola-5-struktur-navigasi-cetak.md).

## 2. Ringkasan eksekutif

Seluruh tabel yang dibuat melalui factory Table Filament kini memakai presentasi terpusat: satu dropdown Aksi di ujung kanan, setelah sel lainnya. Kolom aksi dan judulnya tetap terlihat saat tabel digeser horizontal. Pengaturan posisi kiri pada tabel lama ikut dinormalisasi. Tabel dengan layout kartu tetap memakai posisi setelah konten dengan perataan kanan.

Empat template modal kustom dan empat template laporan honor memakai komponen dropdown bersama dan kolom kanan sticky. Pada laporan Bina Prestasi/PM, dua kolom Detail dan Absensi menjadi satu kolom Aksi. Data, query, kolom informasi, role/ACL, handler, konfirmasi dan URL tujuan dipertahankan. Tabel lebar tetap dapat memerlukan scroll untuk membaca semua informasi; perubahan ini menyelesaikan akses aksi yang tersembunyi di ujung tabel, bukan menjanjikan semua kolom muat sekaligus.

## 3. Entitas dan file terdampak

| Bagian | Implementasi |
| --- | --- |
| Factory tabel aplikasi | [Table](../../app/Filament/Tables/Table.php), binding pada [AppServiceProvider](../../app/Providers/AppServiceProvider.php) |
| CSS browser | [table-actions-theme](../../resources/views/filament/components/table-actions-theme.blade.php), dimuat lewat hook HEAD_END [AdminPanelProvider](../../app/Providers/Filament/AdminPanelProvider.php) |
| Menu tabel Blade | [table-row-actions](../../resources/views/components/table-row-actions.blade.php) |
| Modal kustom | [Scorecard](../../resources/views/filament/widgets/scorecard/scorecard-detail-modal.blade.php), [Budget](../../resources/views/filament/widgets/anggaran/budget-scorecard-detail-modal.blade.php), [Monitoring](../../resources/views/filament/widgets/monitoring/monitoring-scorecard-detail-modal.blade.php), [Evaluasi Kuartal](../../resources/views/filament/pages/evaluasi-kuartal/detail-modal.blade.php) |
| Regression | [TableActionsPresentationTest](../../tests/Feature/Tables/TableActionsPresentationTest.php), [fixture](../../tests/Fixtures/TableActionsComponent.php) |
| Laporan honor kustom | [BP Akademik](../../resources/views/filament/pages/bina-prestasi/laporan-honor-bina-prestasi-akademik.blade.php), [BP Non Akademik](../../resources/views/filament/pages/bina-prestasi/laporan-honor-bina-prestasi-non-akademik.blade.php), [PM](../../resources/views/filament/pages/pendalaman-materi/laporan-honor-pendalaman-materi.blade.php), [Ekskur, termasuk halaman arsip](../../resources/views/filament/pages/ekskur/laporan-kehadiran-pelatih-ekskur.blade.php) |
| Regression laporan | [HonorReportTableActionsTest](../../tests/Feature/Tables/HonorReportTableActionsTest.php), [fixture Page](../../tests/Fixtures/HonorReportTableComponent.php) |

Inventarisasi header Aksi pada Blade panel menemukan empat template tersebut, dengan 19 lokasi sel aksi (6 Scorecard, 7 Budget, 1 Monitoring, 5 Evaluasi). Tabel kustom tanpa aksi tidak diberi menu kosong. Link pada nama/isi data tetap menjadi tautan navigasi; toolbar, bulk action, kontrol input sel dan tombol form tetap mengikuti fungsinya masing-masing. Tidak ada ID atau transaksi produksi yang diubah.

Pemeriksaan lanjutan menemukan empat laporan honor dengan header Detail/Absensi, bukan Aksi. Keempatnya ikut dinormalisasi. Tombol membuka rincian mempertahankan onclick dan data-*; link absensi tetap bersyarat sesuai data semula. Link pertemuan/absensi di dalam rincian dinamis tetap merupakan navigasi data; tidak ada perubahan renderer/serialisasi payload rincian.

## 4. Kronologi dan audit trail

1. Audit awal menemukan banyak tabel mengikuti posisi aksi kanan bawaan, sementara daftar Event secara eksplisit memindahkannya ke kiri.
2. Pengguna memilih kanan dengan pengelompokan tombol; urutan tanggal sebelumnya dibatalkan dan tetap tidak disentuh.
3. Baseline 31 test terkait aksi event dan akses resource lulus sebelum perubahan aplikasi.
4. Implementasi terpusat dipakai agar tidak perlu mengganti deklarasi handler di banyak resource/page/relation manager/widget.
5. Pemeriksaan browser fixture menemukan dropdown terhalang sel sticky pada baris berikutnya; z-index sel dengan menu terbuka/fokus diperbaiki dan diperiksa ulang.

Tidak ada pembacaan activity log atau perubahan database produksi pada investigasi ini.

## 5. Akar masalah dan solusi

Tabel yang lebih lebar dari area konten menempatkan aksi setelah seluruh kolom tanpa sticky, sehingga aksi baru tampak setelah scroll ke kanan. Banyak tombol yang ditampilkan berjajar menambah kebutuhan lebar. Posisi sebelum kolom di daftar Event membuat pengalaman antarhalaman berbeda.

Subclass tabel hanya mengubah presentasi. Daftar action asli tetap terdaftar pada cache Filament, kemudian dibungkus satu ActionGroup saat dibaca renderer; action memakai tampilan item dropdown, nested group tetap dipertahankan. Penambahan/penggantian daftar action membatalkan cache menu agar tidak menampilkan daftar lama. Tidak ada action pada tabel berarti tidak ada menu. Cloning per record oleh renderer Filament tetap berjalan, termasuk evaluasi visible/disabled dan propagasi record.

Dropdown memakai bottom-end dan teleport posisi fixed bawaan Filament untuk melewati area overflow. CSS Vanilla memakai variabel tema, background solid, border, bayangan dan lapisan aktif yang menghindari menu tertutup sel sticky baris lain. Aturan hanya aktif pada media screen. Header aksi berada di kanan bersama tombolnya.

## 6. Hulu ke hilir dan batas cakupan

- Hulu: deklarasi action pada tabel dan kondisi role/record yang sudah ada; input/filter/urutan tanggal tidak diubah.
- Tengah: cache action asli, handler dan otorisasi server tetap dipakai. Tidak ada query, FK, migration atau aturan bisnis baru.
- Hilir web: factory Filament mencakup resource, custom page, relation manager dan widget; empat modal Blade dan empat laporan honor menggunakan komponen bersama. Header/bulk actions tidak dibungkus menjadi menu record.
- PDF/Excel/API: tidak mengonsumsi subclass presentasi atau komponen menu; hook CSS hanya dipasang pada panel dan dibatasi media screen. Tidak ada perubahan dataset, filter, format angka atau template cetak/ekspor. Full suite mencakup regresi cetak/ekspor yang sudah ada; tidak ada render PDF baru untuk perubahan ini.
- Scope penundaan tetap: JP penjadwalan, warna kalender merah/akhir pekan, P4-03, Panduan Persekolahan; redesain Finance terpisah. Tidak ada perubahan kalkulasi atau tampilan khusus kalender.

## 7. Verifikasi

- Baseline: `php artisan test tests/Unit/Event/ViewTanggalPelaksanaanKegiatanActionTest.php tests/Unit/Event/SuperAdminLpjAndCancelApprovalTest.php tests/Feature/Security/ResourceAccessControlTest.php --compact` — **31 test, 125 assertion lulus**.
- Targeted modul event, ACL, seluruh Feature Scorecard dan Evaluasi Kuartal beserta test presentasi awal — **113 test, 758 assertion lulus**.
- Targeted presentasi final — **7 test, 49 assertion lulus**: posisi kanan meskipun dideklarasikan kiri, nested group, pendaftaran action, penambahan/pengosongan action, visible/disabled berbasis role dan record, konfirmasi, handler Livewire memilih record benar, satu trigger per record, URL/tab baru serta header/bulk action.
- Baseline laporan honor sebelum perubahan empat template: **10 test, 70 assertion lulus** (HonorBinaPrestasiSyncTest dan HonorPendalamanMateriSyncTest). Targeted final `tests/Feature/Tables`: **11 test, 72 assertion lulus**, termasuk render nyata keempat template laporan melalui Page fixture, posisi menu terakhir, URL absensi serta handler tombol detail.
- Full suite pertama setelah implementasi selesai: **5 gagal, 1.146 lulus, 6.298 assertion**, 292,29 detik. Lima kegagalan berasal dari test yang mengasumsikan daftar action datar dan memanggil `getName()` pada ActionGroup. Tiga file test Approval Design, otoritas Rekap Honor dan awareness LPJ disesuaikan: panggil menu terkelompok lalu gunakan cache flat action untuk mencari action asli. Seluruh assert bisnis, izin, warna, label dan tooltip dipertahankan. Targeted ulang ketiga file beserta test presentasi: **21 test, 150 assertion lulus**, 17,11 detik.
- Test awal mengharapkan hidden action tetap enabled; Filament memang menonaktifkan action dari group tersembunyi. Ekspektasi diperbaiki agar mengikuti kontrak tersebut, bukan mengubah aturan aplikasi.
- Browser: fixture Livewire dan komponen Blade asli dengan data array terisolasi, aset Filament lokal. Area tabel 760 px dan 360 px, terang/gelap, menu baris pertama/terakhir, scroll horizontal dan menu tabel kustom diperiksa. Saat scrollLeft=640 pada konten 1400 px dengan viewport tabel 760 px, batas kanan sel aksi tetap sama dengan batas kanan kontainer (784 px).
- Bukti visual lokal (tidak di-commit): `storage/framework/testing/pola5-dark-narrow.png` dan `storage/framework/testing/pola5-light-laptop.png`. Router QA hanya mendengarkan loopback, memakai database in-memory/cache/session array; tidak menjadi route aplikasi. Menu laporan PM juga dibuka lewat browser dan tombolnya tetap membuka modal serta menutup dropdown. Payload PM pada fixture menampilkan rincian kosong karena jalur encode/parse JSON bawaan; ekspresi data-detail dan handler serialisasi tersebut tidak diubah dan tidak diklaim diperbaiki pada pekerjaan presentasi ini. Bukan pengujian seluruh layar atau akun produksi ED/PIC/Head satu per satu.
- Targeted awal terhalang sandbox saat membaca vendor/autoload.php; rerun dengan izin di luar sandbox lulus. Koneksi server QA awal juga terhalang sandbox dan dijalankan ulang dengan izin. Harness QA sempat perlu binding request serta aset CSS/Livewire lengkap sebelum bisa dinilai visual; tidak mengubah konfigurasi aplikasi untuk mengatasinya.
- Full suite setelah adaptasi lima test: **1.151 test, 6.325 assertion lulus**, 264,15 detik. Penambahan empat test laporan dilakukan setelah run ini dimulai, sehingga suite diulang untuk cakupan final.
- **Full suite final:** `php artisan test --parallel --processes=4 --compact` — **1.155 test, 6.348 assertion, 0 failure/error**, exit 0, 269,99 detik. Log lokal `storage/framework/testing/pola5-complete-suite.log` tidak di-commit. Run awal yang terpisah dihentikan karena koreksi posisi sel/judul dan pengujian tambahan; bukan bukti kelulusan final.
- Sintaks PHP baru, Pint lima file baru, tautan lokal laporan dan `git diff --check` lulus. Tidak ada pemeriksaan MySQL atau akun produksi pada sesi ini karena perubahan hanya presentasi dan tidak menambah query.

Auto-commit dilakukan setelah seluruh verifikasi wajib lulus.
