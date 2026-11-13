# Koreksi tanggal pelaksanaan pencairan

- Tanggal: 2026-11-13. Pemicu: pengguna melaporkan pilihan tanggal pelaksanaan yang keliru pada pengajuan event 603 yang sudah disetujui.
- Status: implementasi dan suite terverifikasi; data event 603 tidak diperiksa atau diubah.
- Modul: pencairan event, realisasi LPJ dan pengembalian.

## Temuan dan penyebab

Tabel menampilkan tanggal dari relasi periode pengajuan. Tombol Edit biasa terbatas pada draft dan pengajuan yang ditolak, sehingga pengajuan yang sudah disetujui tidak dapat dikoreksi dari tabel tersebut. Perubahan periode memengaruhi pengelompokan LPJ dan realisasi; hook penyimpanan pengajuan normal membangun ulang realisasi transfer.

## Tindakan

Aksi khusus SUPER_ADMIN mengubah periode pengajuan dalam transaksi setelah memeriksa event, status, periode, LPJ, pengembalian dan defisit. Cash multiperiode dapat dikoreksi dari LPJ asal yang masih dalam proses sesuai keputusan pengguna, tanpa mengubah status LPJ; dasar anggaran per periode berubah. Realisasi multiperiode yang terhubung dipindahkan tanpa membangun ulang kontennya. Realisasi berkonflik atau memiliki nota/catatan, pengembalian dan defisit terkait menghentikan aksi. LPJ tunggal tetap menggunakan periode LPJ pertama. Status pencairan, nominal dan tanggal kebutuhan tidak diubah. Aktivitas memuat identitas periode asal/tujuan, alasan, aktor, status LPJ asal dan ID realisasi; kegagalan pencatatan membatalkan koreksi. Tidak ada pembetulan data produksi otomatis.

## Verifikasi

Pada branch dev asal, baseline perlindungan tanggal: 6 tes / 25 assertion lulus. Pengujian terarah: 36 tes / 174 assertion, mencakup peran, handler dan opsi tabel, status, periode lain, LPJ, pengembalian, nota, rollback log, cash dan realisasi. Dua tes template cetak Cash dan Transfer menghasilkan PDF. Suite penuh paralel pada dev asal: 2.386 tes / 16.031 assertion lulus. Setelah dipindahkan ke dasar origin/main, 14 tes khusus / 53 assertion dan suite penuh paralel 2.122 tes / 13.617 assertion lulus. Verifikasi menggunakan database uji SQLite dan fixture cetak; keadaan data aktual event 603 dan hasil visual browser belum diperiksa.

## Materi Apa yang Baru untuk ditinjau

- Judul: Koreksi tanggal pelaksanaan pengajuan pencairan yang sudah disetujui
- Kategori: Penyempurnaan; modul: Pengajuan Pencairan Anggaran; sasaran: SUPER_ADMIN; tanggal berlaku: setelah fitur tersedia di lingkungan tujuan.
- Ringkasan: Perbaiki pilihan tanggal pelaksanaan yang keliru tanpa mengubah status persetujuan atau nominal pengajuan.
- Langkah: Buka pencairan pada event, pilih **Aksi → Koreksi Tanggal Pelaksanaan** pada pengajuan yang telah disetujui, pilih periode yang benar, isi alasan, lalu konfirmasi. Lihat [panduan pengajuan](../panduan-pengguna/pencairan-pengajuan.md).
- Penting: Cash multiperiode dapat dikoreksi dari LPJ asal yang sedang diproses dengan status LPJ tetap; dasar anggaran LPJ berubah. LPJ tujuan yang telah disubmit/selesai, LPJ asal yang selesai, pengembalian terkait, atau realisasi dengan nota/catatan memerlukan pemeriksaan terlebih dahulu.
- Status: teks disiapkan; entri belum dibuat atau diterbitkan. Jangan mengumumkan sebelum fitur tersedia pada lingkungan tujuan.

## Tindak lanjut: alasan penolakan tidak terlihat

Saat pengujian, formulir tetap terbuka tanpa menampilkan alasan ketika pemeriksaan server menolak koreksi. Error validasi menggunakan nama field tanpa jalur state modal Livewire. Aksi kini mengaitkan error dengan field modal yang aktif dan menampilkan notifikasi berisi alasan; pemeriksaan data tetap berlaku. Tes menjalankan mounted action Livewire untuk skenario berhasil dan ditolak.

Pemeriksaan lokal baca-saja pada 13 November 2026 menunjukkan pengajuan cek kesehatan Rp400.000 (ID 159) berada pada periode mulai 3 Agustus 2026, yang LPJ-nya sudah disubmit dan memiliki status persetujuan unit. Pengambilan dana tercatat Rp400.000. Tidak ditemukan realisasi yang tertaut langsung ke pengajuan atau pengembalian/defisit pada kedua periode. Dasar anggaran LPJ asal saat diperiksa Rp812.500 dan realisasinya Rp227.800; perpindahan tersebut mengurangi dasar anggaran asal menjadi Rp412.500. Pengguna mengonfirmasi periode tujuan 19 Oktober–20 November 2026 dan menyetujui koreksi dengan mempertahankan status LPJ serta approval. Sistem mengizinkan kasus Cash multiperiode ketika LPJ asal masih diproses sebelum keputusan akhir Finance, dan memperingatkan bahwa dasar anggaran LPJ berubah; batasan lain tetap berlaku. Tes mencakup nilai anggaran LPJ sebelum dan sesudah, serta status LPJ dan pencairan yang tetap. Data lokal belum diubah melalui investigasi ini.

Verifikasi tindak lanjut: baseline 27 tes / 136 assertion; pengujian terarah 38 tes / 190 assertion; suite penuh paralel 2.127 tes / 13.646 assertion lulus. Pengujian memakai SQLite dan fixture Livewire; interaksi browser aktual tidak berhasil diperiksa karena alat tidak dapat memastikan URL browser.
