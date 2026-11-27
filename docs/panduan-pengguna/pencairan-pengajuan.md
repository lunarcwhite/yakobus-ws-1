# Membuat dan Mengirim Pengajuan Pencairan

## Tujuan halaman

Halaman pengajuan event menampilkan ringkasan budget serta tabel **Pencairan Anggaran** dan **Anggaran Tambahan**. Gunakan tabel pencairan untuk kebutuhan yang dialokasikan pada budget event.

## Yang perlu disiapkan

- Tanggal pelaksanaan dan tanggal dana dibutuhkan.
- Jenis pencairan: **Cash**, **Transfer PIC** atau **Transfer Langsung**.
- Item budget, rincian kebutuhan dan nominal.
- Nama bank, atas nama dan nomor rekening untuk transfer; invoice untuk Transfer Langsung sesuai isian form.

## Langkah kerja

1. Periksa ringkasan **Budget**, terutama **Draft / Rejected**, **Submitted**, **Approved**, dan sisa budget. Status Approved berbeda dari bukti pembayaran.
2. Buka tabel pencairan dan pilih tombol tambah yang tersedia. Pilih jadwal dan tanggal kebutuhan dengan benar.
3. Isi jenis pencairan, keterangan dan rincian item budget. Lengkapi informasi transfer sesuai jenis yang dipilih.
4. Simpan pengajuan, lalu periksa kembali rincian dan totalnya. Data yang baru disimpan masih berupa draft.
5. Pilih **Submit** pada baris pengajuan dan baca konfirmasinya. Setelah dikirim, data tidak dapat diedit seperti draft.
6. Pantau status pengajuan. Jika ditolak, baca **Catatan Approval**, perbaiki data yang diperlukan dan Submit kembali.

## Hasil dan tahap berikutnya

Setelah Submit berhasil, pengajuan masuk ke antrean Keuangan. Dana belum otomatis ditransfer atau diserahkan saat pengajuan dikirim.

## Kendala umum

- **Tombol tambah tidak tersedia:** periksa hak input dan sisa budget event. Hubungi pengelola apabila data alokasi belum sesuai.
- **Submit tidak aktif:** periksa tooltip tanggal kebutuhan dan status LPJ periode terkait. Ketentuan hari kerja: transfer minimal 1 hari; Cash sampai Rp1.000.000 minimal 3 hari, di atas Rp1.000.000 minimal 7 hari. Jika LPJ periode pelaksanaan sudah disubmit, pencairan reguler maupun anggaran tambahan untuk periode tersebut diblokir dan pengajuan yang masih menunggu persetujuan otomatis ditolak dengan pemberitahuan ke Pusat Notifikasi.
- **Edit tidak tersedia:** periksa status. Pengajuan yang sudah dikirim tidak diperlakukan sebagai draft.
- **Tanggal pelaksanaan pada pengajuan yang disetujui salah:** SUPER_ADMIN dapat membuka **Aksi → Koreksi Tanggal Pelaksanaan**, memilih periode yang benar pada kegiatan yang sama, mengisi alasan, dan mengonfirmasi. Untuk Cash pada kegiatan multiperiode, LPJ asal yang masih dalam proses dapat dikoreksi tanpa mengubah status LPJ; dasar anggaran LPJ asal dan tujuan berubah, sehingga periksa kembali keduanya. Sistem tetap menolak jika LPJ tujuan sudah disubmit/selesai, LPJ asal sudah selesai, terdapat pengembalian atau defisit terkait, atau realisasi memiliki nota/catatan. Alasan penolakan muncul pada formulir dan notifikasi. Nominal, tanggal dibutuhkan dan status persetujuan pencairan tidak diubah; riwayat koreksi dicatat dalam aktivitas.
- **Anggaran tambahan:** gunakan tabel proses Anggaran Tambahan bila sesuai kebutuhan, bukan menambah nominal melebihi alokasi pada pencairan biasa.

## Filter dan dokumen

Pencarian atau filter tabel hanya membantu menemukan pengajuan. **Lihat Invoice** tersedia sesuai jenis dan keberadaan dokumen. Jangan menganggap preview invoice sebagai bukti transfer. Untuk langkah Keuangan, baca [verifikasi pencairan](pencairan-verifikasi.md).
