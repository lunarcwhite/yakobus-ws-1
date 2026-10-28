# Memeriksa Approval Honor Keuangan

## Tujuan halaman

Approval Honor Keuangan menggabungkan pemeriksaan beberapa sumber honor dan hubungan pengajuannya dengan rekap penerima.

## Yang perlu disiapkan

- Periode, penerima dan sumber honor.
- Bukti absensi, rincian honor/transport dan catatan revisi.

## Langkah kerja

1. Pilih tab antrean, lalu gunakan filter bulan, unit, sumber dan penerima yang tersedia.
2. Buka Detail untuk memeriksa honor, transport, bukti dan tanggal persetujuan.
3. Pilih Approve atau Reject sesuai pemeriksaan; isi Alasan Penolakan bila diminta.
4. Pada Belum Ter-Rekap, periksa Hubungkan ke Rekap dan rekap tujuan yang benar.
5. Jika perlu Ubah Honor atau Tarik Ulang Data, tinjau sasaran serta dialognya sebelum konfirmasi.
6. Sebelum Sync Honor WS-2 atau Fix Data di header, baca cakupan job: sinkronisasi pending tidak otomatis mengikuti filter periode tabel.

## Hasil dan tahap berikutnya

Keputusan Finance dan hubungan rekap mengikuti proses sistem. Persetujuan honor berbeda dari catatan Dibayarkan pada [rekap per orang](honor-rekap-orang.md).

## Kendala umum

- Data belum muncul: periksa tab, status sumber dan proses sinkronisasi.
- Rekap belum terhubung: telusuri Belum Ter-Rekap dan target yang sesuai.
- Sinkronisasi gagal: baca notifikasi/log proses; jangan menganggap data sudah masuk.

## Filter dan dokumen

Bukti absensi/detail mengikuti sumber record. Sinkronisasi header mempunyai cakupan sendiri sesuai dialog; filter tampilan bukan otomatis filter job.
