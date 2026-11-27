# Notifikasi keputusan dan warna status Event Tambahan

## Metadata
Tanggal 2026-11-16. Pemicu: Kepala Unit berhasil menolak namun tidak mendapat notifikasi hasil; badge penolakan tetap biru. Status: diperbaiki dan diverifikasi melalui targeted test. Modul: Pengajuan Event Tambahan.

## Ringkasan
Handler keputusan sebelumnya memanggil service dan refresh record tanpa mengirim notifikasi keberhasilan. Badge detail menggunakan warna biru yang sama untuk semua status. Perbaikan menambahkan notifikasi pascakeputusan dan pemetaan warna status bersama.

## Entitas terdampak
ViewPengajuanEventTambahan, StatusPengajuanEventTambahan, kolom status resource serta Blade detail/riwayat. Tidak mengubah record pengguna pada database.

## Kronologi dan bukti
Keluhan dan screenshot pengguna menunjukkan status Ditolak Kepala Unit dengan badge biru. Pemeriksaan kode mengonfirmasi tidak ada Notification::send pada akhir handler keputusan. Tidak membaca log atau menyimpulkan pelaku/waktu mutasi tertentu di database pengguna.

## Akar masalah
Handler belum memberi umpan balik setelah service selesai. Tampilan detail hard-code badge biru dan tabel belum menentukan warna per status.

## Perbaikan
Setujui/tolak pada kedua tahap mengirim toast sesuai hasil setelah refresh record; exception/penolakan validasi tetap menghentikan handler. Enum memetakan warna status untuk detail, riwayat dan tabel. Tidak mengubah transaksi, izin, approval, query atau data laporan. Perubahan hanya umpan balik aktor dan presentasi; tidak membuat notifikasi terkirim terpisah ke akun pengaju.

## Verifikasi
Baseline 2 test lulus. Setelah perubahan, 6 targeted test lulus (72 assertions), mencakup empat kombinasi keputusan Kepala Unit/ED, notifikasi, status tersimpan, badge detail dan callback kolom tabel, serta regresi pengajuan modal dan penolakan/revisi. Full suite tidak dijalankan sesuai arahan pengguna; browser belum diperiksa langsung. Panduan dan alur diperbarui; materi Apa yang Baru disiapkan pada alur, belum dibuat atau diterbitkan.
