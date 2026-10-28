# Mencatat Transfer Pengajuan

## Tujuan halaman

Halaman **Transfer Pengajuan** menampilkan pencairan **Transfer PIC** dan **Transfer Langsung** yang sudah disetujui Finance. Halaman ini mencatat informasi pembayaran, bukan menjalankan transfer melalui bank.

## Yang perlu disiapkan

- Nama penerima, bank tujuan dan nomor rekening yang sudah diperiksa.
- Invoice untuk Transfer Langsung bila tersedia.
- Bank sumber dan tanggal pembayaran sesuai transaksi sebenarnya.

## Langkah kerja

1. Cari pengajuan, lalu periksa unit, event, tanggal kebutuhan, penerima dan nominal.
2. Gunakan filter unit, bulan atau **Bank Sumber** sesuai kebutuhan. Filter bulan menggunakan tanggal dana dibutuhkan.
3. Bila tersedia, pilih **Lihat Invoice** untuk memeriksa dokumen Transfer Langsung.
4. Pilih **Update bank sumber** bila Anda berwenang. Isi **Bank Sumber** dan **Tanggal Pembayaran**, lalu periksa sebelum menyimpan.
5. Periksa kembali catatan yang tersimpan. Aksi ini tidak menyediakan unggah bukti transfer; jangan menganggap tanggal pembayaran sebagai verifikasi mutasi rekening.
6. Pilih **Cetak** pada pengajuan yang benar jika memerlukan dokumen transfer.

## Hasil dan tahap berikutnya

Informasi bank sumber dan tanggal pembayaran tercatat pada pengajuan. Cocokkan dengan administrasi pembayaran yang sebenarnya sesuai prosedur Keuangan.

## Kendala umum

- **Pengajuan tidak ditemukan:** periksa status Approved Finance, jenis pencairan, pencarian dan filter.
- **Lihat Invoice tidak tampil:** aksi ini memerlukan Transfer Langsung dengan invoice yang tersimpan.
- **Update bank sumber tidak tersedia:** periksa peran aktif dan hak akses akun.
- **Rincian tambahan tidak terlihat:** gunakan pemilih kolom tabel untuk membuka kolom pendukung yang tersedia.

## Filter dan dokumen

**Cetak** membuka dokumen untuk **satu pengajuan yang dipilih**, bukan seluruh hasil filter. **Download** pada preview invoice mengunduh invoice pengajuan tersebut. Tidak ada ekspor Excel pada halaman ini.
