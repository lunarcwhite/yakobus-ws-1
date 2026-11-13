# Koreksi tanggal pelaksanaan pencairan

- Tanggal: 2026-11-13. Pemicu: pengguna melaporkan pilihan tanggal pelaksanaan yang keliru pada pengajuan event 603 yang sudah disetujui.
- Status: implementasi dan suite terverifikasi; data event 603 tidak diperiksa atau diubah.
- Modul: pencairan event, realisasi LPJ dan pengembalian.

## Temuan dan penyebab

Tabel menampilkan tanggal dari relasi periode pengajuan. Tombol Edit biasa terbatas pada draft dan pengajuan yang ditolak, sehingga pengajuan yang sudah disetujui tidak dapat dikoreksi dari tabel tersebut. Perubahan periode memengaruhi pengelompokan LPJ dan realisasi; hook penyimpanan pengajuan normal membangun ulang realisasi transfer.

## Tindakan

Aksi khusus SUPER_ADMIN mengubah periode pengajuan dalam transaksi setelah memeriksa event, status, periode, LPJ dan pengembalian. Realisasi multiperiode yang terhubung dipindahkan tanpa membangun ulang kontennya. Realisasi berkonflik atau memiliki nota/catatan dan pengembalian terkait menghentikan aksi. LPJ tunggal tetap menggunakan periode LPJ pertama. Status, nominal dan tanggal kebutuhan tidak diubah. Aktivitas memuat identitas periode asal/tujuan, alasan, aktor dan ID realisasi; kegagalan pencatatan membatalkan koreksi. Tidak ada pembetulan data produksi otomatis.

## Verifikasi

Pada branch dev asal, baseline perlindungan tanggal: 6 tes / 25 assertion lulus. Pengujian terarah: 36 tes / 174 assertion, mencakup peran, handler dan opsi tabel, status, periode lain, LPJ, pengembalian, nota, rollback log, cash dan realisasi. Dua tes template cetak Cash dan Transfer menghasilkan PDF. Suite penuh paralel pada dev asal: 2.386 tes / 16.031 assertion lulus. Setelah dipindahkan ke dasar origin/main, 14 tes khusus / 53 assertion dan suite penuh paralel 2.122 tes / 13.617 assertion lulus. Verifikasi menggunakan database uji SQLite dan fixture cetak; keadaan data aktual event 603 dan hasil visual browser belum diperiksa.

## Materi Apa yang Baru untuk ditinjau

- Judul: Koreksi tanggal pelaksanaan pengajuan pencairan yang sudah disetujui
- Kategori: Penyempurnaan; modul: Pengajuan Pencairan Anggaran; sasaran: SUPER_ADMIN; tanggal berlaku: setelah fitur tersedia di lingkungan tujuan.
- Ringkasan: Perbaiki pilihan tanggal pelaksanaan yang keliru tanpa mengubah status persetujuan atau nominal pengajuan.
- Langkah: Buka pencairan pada event, pilih **Aksi → Koreksi Tanggal Pelaksanaan** pada pengajuan yang telah disetujui, pilih periode yang benar, isi alasan, lalu konfirmasi. Lihat [panduan pengajuan](../panduan-pengguna/pencairan-pengajuan.md).
- Penting: LPJ yang telah disubmit atau selesai, pengembalian terkait, atau realisasi dengan nota/catatan memerlukan pemeriksaan terlebih dahulu.
- Status: teks disiapkan; entri belum dibuat atau diterbitkan. Jangan mengumumkan sebelum fitur tersedia pada lingkungan tujuan.
