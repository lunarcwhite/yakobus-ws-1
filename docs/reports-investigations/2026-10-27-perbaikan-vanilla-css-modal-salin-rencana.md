# Perbaikan Vanilla CSS modal salin rencana

- Tanggal: 27 Oktober 2026.
- Pemicu: pengguna menunjukkan modal salinan frekuensi yang masih berupa teks panjang dan menanyakan kepatuhan terhadap Vanilla CSS pada AGENTS.md Bagian 5.
- Status: perbaikan presentasi tersedia dan diperiksa di browser; targeted lulus; full suite 1.736 lulus / 1 gagal pada konfigurasi tabel pencairan yang sudah berubah sebelumnya; belum commit.
- Modul: modal `loadAllEventData` pada perencanaan frekuensi.
- Referensi: [implementasi salinan antarfrekuensi](2026-10-27-perbaikan-salin-rencana-antarfrekuensi.md).

## Ringkasan

Implementasi awal memakai Placeholder Filament dengan `nl2br`, tanpa layout dan CSS khusus. Ringkasan menjadi paragraf panjang; nama event mendahului tanggal pada select sehingga periode sumber mudah terpotong. Pengguna meminta penerapan Vanilla CSS sekarang. Perbaikan memindahkan konten ke Blade terstruktur dengan CSS ter-scope, CSS custom properties, tema terang/gelap dan grid responsif, tanpa mengubah aturan salinan.

## Identitas dan batas data

Kasus awal event 382, Juli 19328 dan Agustus 19329. Pemeriksaan browser dilakukan di halaman **September 19330**, menggunakan pilihan sumber Juli 19328. Semua interaksi hanya membuka modal, memilih sumber untuk pratinjau, scroll, membatalkan dan menguji tema/zoom. Tidak menjalankan tombol Salin Rencana, Submit atau Approval. Tidak ada mutasi data bisnis atau perbaikan retroaktif Agustus.

## Kronologi

1. Pengguna menunjukkan screenshot modal awal dan mengklarifikasi bahwa pertanyaannya mengenai Tailwind versus Vanilla CSS.
2. Baseline test salinan lulus: 14 test / 72 assertion.
3. Ringkasan diubah menjadi data terstruktur dan dirender melalui Blade; shell tetap menggunakan mekanisme modal, fokus, validasi dan action Filament.
4. Regresi terarah dijalankan. Browser Chrome yang sudah login dipakai untuk memeriksa hasil sebenarnya pada localhost.
5. Tema dan zoom dipulihkan ke kondisi awal: terang, zoom 80%.

Tidak ada audit trail mutasi bisnis baru yang diklaim; uji penulisan menggunakan SQLite in-memory.

## Akar masalah dan perubahan

- [HasLoadAllDataAction](../../app/Traits/HasLoadAllDataAction.php): memakai view ringkasan, modal lebih lebar, footer aksi tetap tersedia, tombol Batal/Salin Rencana, placeholder Indonesia. Pilihan sumber mendukung pencarian dan pembungkusan label.
- [RecurringEventPlanCopy](../../app/Services/RecurringEventPlanCopy.php): ringkasan menghasilkan array identitas dan jumlah, bukan string paragraf. Label sumber dimulai dari jadwal; format memakai `DisplayJadwalPelaksanaan::getDetailState` dengan locale Indonesia yang dipulihkan sesudah pemanggilan. Tidak ada query/scoping atau aturan transaksi yang diubah.
- [Blade ringkasan](../../resources/views/filament/components/recurring-plan-copy-summary.blade.php): seluruh layout kustom memakai selector `rpc-summary`/`recurring-plan-copy-modal`, bukan utility Tailwind. Dua panel identitas, tabel enam bagian rencana, peringatan penggantian dan catatan cakupan dipisahkan. CSS variables mendefinisikan warna; `.dark` mengganti palet. Pada lebar di bawah 640 px, panel menjadi satu kolom. Nama panjang membungkus utuh; angka rata kanan; font tidak diperkecil. Tabel tidak memiliki aksi record, filter atau pagination; semua tiga kolom tetap tersedia.
- Blade meng-escape nama sumber dan tujuan. Test memasukkan nama panjang dengan markup script untuk membuktikan konten tidak dirender sebagai HTML aktif.

## Verifikasi

- Baseline: `php artisan test tests/Feature/Phases/Perencanaan/RecurringEventPlanCopyTest.php --compact`: **14 lulus / 72 assertion**. Log lokal `storage/framework/testing/recurring-copy-vanilla-baseline.log`.
- Targeted: file di atas, `PerencanaanBerulangFlowTest.php` dan `PerencanaanBerulangMenuAccessTest.php`: **30 lulus / 135 assertion**. Meliputi closure options/content Filament, label tanggal, ringkasan Blade, nama panjang/escaping, rentang jadwal, keadaan tanpa sumber, salinan dan approval sampai PDF rundown. Log lokal `storage/framework/testing/recurring-copy-vanilla-targeted.log`.
- Browser nyata: Chrome pada localhost halaman 19330. Keadaan kosong, pilihan sumber, panel terisi, tabel dan peringatan diperiksa dalam tema terang/gelap. Jendela yang tersedia sekitar 773 px, dengan zoom 80%, 100% dan 125%. Pada 125% lebar efektif melewati breakpoint sempit: panel menjadi satu kolom, label select membungkus, seluruh catatan/konfirmasi dapat dijangkau dengan scroll. Ini uji browser desktop yang dipersempit secara efektif, bukan uji perangkat ponsel fisik. Tema dan zoom dikembalikan setelah pemeriksaan.
- PDF/Excel/API: perubahan ini hanya menyusun presentasi pratinjau. Tidak mengubah handler salinan, approval, dataset atau filter dokumen. Test PDF fisik pada alur salinan tetap termasuk targeted; modal ini tidak memiliki ekspor Excel tersendiri.
- Full suite `php artisan test --compact`: **1 gagal, 1.736 lulus / 10.307 assertion**, durasi 1.451,68 detik. Log lokal `storage/framework/testing/recurring-copy-vanilla-full-suite.log`.
- Satu kegagalan tetap pada `Tests\Feature\Tables\Batch1ToggleableColumnsTest`, baris 48, dataset PengajuanPencairanAnggaransTable: kolom `jenis_pencairan_anggaran` diharapkan terlihat secara default tetapi disembunyikan oleh perubahan yang sudah ada sebelum tugas salinan frekuensi. Penyebab dan isolasi test sudah dicatat pada laporan implementasi sebelumnya. File tabel maupun assertion tersebut tidak diubah dalam perbaikan modal ini.
- Pemeriksaan syntax PHP, tautan lokal laporan dan `git diff --check` lulus.

## Tindak lanjut dan batas klaim

Commit ditahan mengikuti syarat 100% PASS pada AGENTS.md; belum ada instruksi commit parsial. Perbaikan modal terverifikasi secara terarah dan visual, tetapi keseluruhan suite belum 100% PASS. Data Agustus tetap dibiarkan sesuai instruksi pengguna.
