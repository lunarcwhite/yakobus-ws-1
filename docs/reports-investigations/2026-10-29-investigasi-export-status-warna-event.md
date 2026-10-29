# Ekspor status warna event untuk pengisian melalui Excel

- Tanggal: 2026-10-29
- Pemicu: permintaan pengguna untuk mengekspor data kegiatan beserta status warna dari Monitoring Event.
- Status: selesai / terverifikasi; test terarah dan regresi penuh lulus.
- Modul: Monitoring Event, Excel export/import, cache kalender.

## Ringkasan eksekutif

Tombol **Export Status Warna** ditambahkan di samping tombol import untuk Super Admin. File mengikuti filter/pencarian tabel dan tahun pelajaran aktif. Secara default hanya event dengan status warna kosong diekspor; tersedia pilihan menyertakan seluruh hasil filter.

## Entitas terdampak

`TanggalPelaksanaanKegiatan` memakai `id_status_warna_kegiatan`, `id_program_kerja`, dan `id_employee` sesuai model/migration. Konteks ekspor berasal dari relasi status warna, program kerja/unit, dan pegawai. Tidak ada ID produksi yang diproses dalam pekerjaan ini.

## Kronologi dan audit trail

Pemeriksaan kode menemukan bahwa import lama mencocokkan nama kegiatan tanpa ID, sehingga nama sama dapat memperbarui beberapa record. Baseline sebelum perubahan: **9 test lulus, 49 assertion** pada test import dan Monitoring Event PIC. Tidak ada akses atau mutasi database produksi maupun pemeriksaan aktivitas pengguna produksi.

## Analisis akar masalah

Tombol unduh sample hanya menyediakan contoh format, bukan data event aktual. Pengguna memerlukan daftar kegiatan kosong yang dapat diisi lalu diimport. Nama saja tidak cukup untuk membedakan kegiatan lintas program/unit yang memiliki nama sama.

## Solusi dan tindakan perbaikan

- Tambahkan exporter query XLSX dan aksi Livewire terproteksi Super Admin. Kolom inti `event`, `warna`, `id_event` diikuti unit, program kerja, sub-event, tanggal, dan PIC.
- Kolom warna menyediakan dropdown; ID ditulis sebagai teks. Tanggal tetap berupa nilai tanggal Excel. Relasi yang tidak terisi tetap kosong.
- Import file dengan kolom `id_event` wajib menggunakan ID tersebut; ID kosong/tidak valid menghentikan import sebelum mutasi. Format lama tanpa ID tetap didukung dengan perilaku sebelumnya.
- Aksi ekspor tidak memakai pembatasan merah/biru API, sehingga event yang perlu dilengkapi tetap tersedia. Cache project diperbarui oleh mekanisme import yang sudah ada.
- Dokumentasi alur: [Pengisian status warna event melalui Excel](../alur-phase/alur_status_warna_event.md).

## Hasil verifikasi

- Baseline: `php artisan test tests/Feature/Event/StatusWarnaKegiatanImportTest.php tests/Feature/Event/MonitoringEventPicTest.php --compact` → 9 lulus, 49 assertion.
- Test terarah: exporter, import, dan Monitoring Event PIC → 13 lulus, 95 assertion. Setelah memperkuat skenario filter aktif dan default opsi, test aksi ekspor diulang dan lulus (17 assertion).
- Bukti XLSX nyata: file diekspor, dibaca dengan PhpSpreadsheet, satu baris diisi warna biru, kemudian diimport kembali; kegiatan lain yang bernama sama tetap kosong dan warna lama kegiatan lain tidak berubah.
- Regresi penuh: **1.059 test lulus, 5.725 assertion, 0 failure, 0 error** (428,06 detik), dengan log `storage/framework/testing/status-warna-export-full-suite.log`.
- Sintaks seluruh tiga file aplikasi yang ditambah/diubah diperiksa dengan `php -l` dan valid. `git diff --check` juga lulus.
