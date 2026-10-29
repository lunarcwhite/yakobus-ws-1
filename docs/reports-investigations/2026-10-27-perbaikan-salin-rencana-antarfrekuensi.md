# Perbaikan salinan rencana antarfrekuensi

- Tanggal: 27 Oktober 2026.
- Pemicu: persetujuan pengguna atas rekomendasi hasil investigasi event Forum Kurikulum 382.
- Status: implementasi tersedia; targeted lulus; full suite terhalang satu kegagalan pada perubahan tabel pencairan yang sudah ada sebelum sesi. Belum commit.
- Batas data: pengguna meminta Agustus yang sudah terisi dibiarkan. Tidak ada perintah penulisan database bisnis, migration, backfill atau penarikan ulang record 19329.

## Ringkasan

Pada halaman perencanaan frekuensi, aksi `loadAllEventData` kini bernama **Salin Rencana dari Pelaksanaan Sebelumnya**. Sumber dipilih berdasarkan frekuensi/tanggal, bukan event induk. Identitas sumber dipertahankan dari pilihan modal sampai query dan salinan seluruh bagian. Jalur salinan event induk di halaman lain tidak diubah.

## Entitas dan jejak kasus

Kasus pemicu: event induk 382, frekuensi Juli 19328 (13 Juli 2026), Agustus 19329 (10 Agustus 2026). Forensik kasus berada pada [laporan investigasi](2026-10-27-investigasi-penarikan-juli-agustus-forum-kurikulum.md). Sesi implementasi tidak menghasilkan kronologi mutasi bisnis baru; seluruh uji penulisan memakai SQLite in-memory.

## Akar masalah dan solusi

Sebelumnya halaman frekuensi memuat `TanggalPelaksanaanKegiatan` sebagai sumber, sehingga versi blueprint mendahului perubahan Juli. Implementasi baru [RecurringEventPlanCopy](../../app/Services/RecurringEventPlanCopy.php) secara eksplisit memakai `TanggalFrekuensiPelaksanaanProject`.

- Sumber: aktif, tanggal lebih awal, APPROVED, program kerja sama; sumber dan tujuan melewati `QueryUtils::applyAccessControl` serta scope tahun pelajaran. Role salinan tetap PIC/PIC_EVENT. Target harus draft/REJECTED, event multi-tanggal dan bukan frekuensi pertama.
- Semua syarat diulang di server; record target dikunci dalam transaksi saat penulisan. Sumber tidak sah, sumber tanpa linimasa rencana non-Desain dan referensi materi lintas frekuensi ditolak dengan pesan validasi. Tidak ada fallback ke induk/record pertama.
- Daftar fields dinyatakan eksplisit untuk materi, panitia/aktor, kebutuhan/rincian, rundown, SDM/aktor dan linimasa. Seluruh linimasa selain Design disalin dari versi frekuensi sumber; identitas, PIC dan output dipertahankan. Tanggal rencana, kebutuhan dan rundown bergeser sebesar selisih tanggal awal. Tanggal opsional null tetap null.
- Status selesai, aktual, lampiran, approval, peserta, transaksi keuangan dan LPJ sumber tidak disalin. Baris linimasa baru berstatus belum selesai; Design tujuan yang sudah ada dipertahankan.
- Modal menampilkan identitas sumber/tujuan dan jumlah data tiap bagian; konfirmasi penggantian wajib. Bagian sumber kosong mengosongkan bagian rencana tujuan, dengan penjelasan eksplisit. Linimasa yang diganti tidak mempertahankan lampiran pada baris baru.
- Salinan nested memakai ID materi baru. Jika referensi materi tidak tersedia, transaksi dibatalkan, termasuk penghapusan yang sudah berjalan.

## Propagasi hulu ke hilir

1. UI sumber dan ringkasan berada pada [HasLoadAllDataAction](../../app/Traits/HasLoadAllDataAction.php); closure options dan content dievaluasi dengan container schema Filament dalam test.
2. [Halaman frekuensi](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewTanggalFrekuensiPelaksanaanProject.php) memakai aksi baru tanpa mengubah nama registrasi. Setelah salinan, record serta relation manager diperbarui melalui event yang sudah ada.
3. Saat approval frekuensi yang sudah memiliki linimasa, [EventDataSyncHelper](../../app/Utils/Event/EventDataSyncHelper.php) menyalin objek rencana ke Persiapan dengan mode mempertahankan linimasa yang telah disusun. Blueprint tidak menimpa tanggal/isi Juli lagi. Approval dan propagasi berjalan dalam transaksi yang sama.
4. Mode tersebut memetakan materi rundown ke kolom fisik `id_daftar_materi_persiapan`. Pengujian melewati action approval asli, lalu relasi Persiapan dan controller cetak rundown; hasilnya berupa berkas PDF sungguhan. Layout PDF tidak diubah.
5. Aksi ini tidak memiliki ekspor Excel tersendiri. Cetak Persiapan membaca tabel Persiapan sesudah approval; salinan draft tidak langsung mengganti cetakan Persiapan. API/dashboard yang membaca status frekuensi tetap memakai status target, tanpa membawa approval atau realisasi sumber. Tidak ada perubahan pada filter, query atau total keuangan.

## Bukti schema

Nama FK/tanggal diperiksa pada migration pembuatan frekuensi 25 Februari 2026, status perencanaan 15 Mei, flag aktif 15 Mei, materi 20 April, panitia/aktor 20 April, SDM/aktor 20 April, sinkronisasi kebutuhan dan rundown 30 April, linimasa 3 Mei, serta tabel Persiapan 3–4 Mei. Kolom rundown Persiapan ialah `id_tanggal_rundown_persiapan` dan `id_daftar_materi_persiapan`, berbeda dari fase Planning. Migration lanjutan perubahan tipe teks dan field aktual tidak mengubah identitas FK yang dipakai. Tidak ada perubahan schema produksi.

## Pengujian

- Baseline perencanaan: 16 test, 61 assertion lulus.
- Baseline tambahan helper/event, end-to-end dan cetak Persiapan: 147 test, 728 assertion lulus.
- Test baru mencakup sumber per frekuensi, closure modal nyata, perbedaan blueprint/Juli, seluruh fase, pergeseran tanggal, reset status/bukti, Design, referensi nested, sumber tidak sah, target terkunci, kegagalan dan rollback, ACL, approval serta output PDF.
- Fixture schema lama dipindahkan ke [fixture bersama](../../tests/Fixtures/RecurringEventPlanSchema.php); test salinan blueprint lama pada halaman frekuensi diganti regresi frekuensi eksplisit, bukan dipertahankan sebagai kontrak bug.
- Targeted regression: `php artisan test tests/Feature/Phases/Perencanaan tests/Unit/Event tests/Feature/Phases/EndToEndLifecyclePhaseFlowTest.php tests/Feature/Cetak/CetakPersiapanEventTest.php tests/Feature/Security/UrlAntiIdorAccessTest.php --compact`: **190 test / 1.039 assertion lulus**. Log lokal: `storage/framework/testing/recurring-copy-targeted.log`.
- Sesudah penambahan test konfirmasi, tanggal nullable dan aktor nested, `php artisan test tests/Feature/Phases/Perencanaan/RecurringEventPlanCopyTest.php --compact`: **14 test / 72 assertion lulus**.
- Full suite `php artisan test --compact`: **1 gagal, 1.735 lulus / 10.292 assertion**, durasi 1.437,62 detik. Log lokal: `storage/framework/testing/recurring-copy-full-suite.log`.
- Kegagalan: `Tests\Feature\Tables\Batch1ToggleableColumnsTest`, dataset PengajuanPencairanAnggaransTable, baris 48: kolom `jenis_pencairan_anggaran` diharapkan tampil secara default, tetapi konfigurasi sekarang menyembunyikannya. File tabel tersebut sudah modified pada pemeriksaan status awal sesi ini; diff menunjukkan penambahan `toggleable(isToggledHiddenByDefault: true)` pada kolom itu. Sesi ini tidak mengedit file tersebut atau test-nya.
- Isolasi `php artisan test tests/Feature/Tables/Batch1ToggleableColumnsTest.php --compact`: **1 gagal, 4 lulus / 103 assertion**, dengan kegagalan yang sama. Log lokal: `storage/framework/testing/recurring-copy-unrelated-failure.log`. Test hanya memeriksa konfigurasi tabel dan tidak menjalankan service salinan frekuensi.
- Hambatan runner sandbox membuka `vendor/autoload.php` ditangani dengan menjalankan ulang perintah test melalui eskalasi; tidak mengubah assertion atau konfigurasi aplikasi untuk menghindari error.
- Syntax PHP file yang diubah, pemeriksaan tautan laporan/dokumen alur dan `git diff --check` lulus. Commit ditahan sesuai AGENTS.md Bagian 1.C: full suite belum 100% PASS dan belum ada instruksi commit parsial. Tidak memperbaiki modul pencairan di luar cakupan tanpa otorisasi.

## Batasan

Pada verifikasi awal, browser dengan akun nyata belum dioperasikan; closure dan schema modal diverifikasi runtime melalui test. Pada tindak lanjut 27 Oktober, modal diperbaiki dengan Vanilla CSS dan diperiksa di browser nyata; lihat [laporan perbaikan modal](2026-10-27-perbaikan-vanilla-css-modal-salin-rencana.md). Database lokal/server tidak dimutasi untuk menguji fitur. Tidak dilakukan perbaikan retroaktif Agustus sesuai instruksi pengguna.
