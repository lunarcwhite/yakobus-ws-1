# Informasi cek pada pengajuan pencairan

- Tanggal: 2026-11-17.
- Pemicu: permintaan pengguna menampilkan keterhubungan pengajuan cash dengan cek dan filter tipe pada Approved.
- Modul: Pengajuan Pencairan Anggaran; tidak ada perubahan data transaksi.
- Status: implementasi dan pengujian otomatis selesai; verifikasi visual/deployment belum dilakukan.

## Temuan dan perbaikan

Relasi `id_group_cek` sudah tersedia tetapi daftar dan detail pencairan belum menampilkannya. Kolom Informasi Pembayaran kini menampilkan nomor cek untuk cash dan informasi rekening untuk transfer. Cash tanpa relasi ditandai eksplisit. Detail menampilkan nomor, tanggal dan keterhubungan cek; nilai nomor/tanggal nullable menggunakan placeholder tampilan.

Filter Tipe Pengajuan sebenarnya sudah terdaftar khusus Approved. Filter dipertahankan dengan pilihan Cash dan Transfer (Langsung/PIC), dan nama kolom query dikualifikasi. Closure visibilitas dan query diuji termasuk saat tab berubah; tidak ada reset filter atau perubahan alur approval.

## Entitas dan penelusuran hilir

Schema dibuktikan melalui migration pembuatan pengajuan, group_ceks dan penambahan id_group_cek. Relasi cek dimuat bersama query daftar. Akses unit, nominal, status dan handler tidak diubah. Tidak ada endpoint baru. Tidak ada mutasi database pengguna maupun audit transaksi yang perlu ditelusuri.

Tabel tetap menggunakan profil TableReadability dan komponen aksi terpusat. Informasi cek menggunakan kolom pembayaran yang sudah ada agar tidak menambah lebar tabel. Halaman ini tidak menyediakan ekspor/cetak massal; cetak group cek dan bukti pengambilan mengikuti record masing-masing, tidak menerima filter antrean. Template dan query cetak tersebut tidak berubah.

Panduan antrean dan detail diperbarui; keduanya terdaftar pada PageGuideRegistry. Inventaris browser memperlihatkan sesi remote dev-ws1.theprime.id, bukan hasil kode workspace ini; verifikasi visual browser lokal, PDF, serta deployment belum dilakukan. Tidak ada perubahan template PDF.

## Pengujian

Baseline: 41 test lulus. Targeted: 44 test lulus; test baru dijalankan ulang setelah tambahan assertion preservasi rekening transfer: 3 test / 17 assertion lulus. Regresi query tab Approved, pengambilan cash dan cash-in: 7 test / 21 assertion lulus. Full suite `php artisan test --compact`: **2.156 test / 13.827 assertion lulus**, 0 failure/error, durasi 1.117,02 detik. Percobaan full suite dalam sandbox gagal membuka vendor/autoload.php; pengulangan di luar sandbox berhasil. Log lokal: storage/logs/pencairan-cek-full-suite.log (tidak di-commit). Pemeriksaan tautan lokal panduan/laporan dan git diff --check lulus. Pengujian SQLite tidak membuktikan eksekusi pada MySQL produksi.

## Teks Apa yang Baru — disiapkan untuk ditinjau

- Judul: Lihat cek pengajuan cash dengan lebih mudah.
- Kategori: Peningkatan.
- Modul: Pengajuan Pencairan Anggaran.
- Sasaran: KEUANGAN, SUPER_ADMIN.
- Tanggal berlaku: ditentukan setelah tersedia di lingkungan tujuan; belum dijadwalkan.
- Manfaat: nomor cek dapat dilihat pada kolom Informasi Pembayaran; detail cash menampilkan nomor dan tanggal cek.
- Langkah: buka Pengajuan Pencairan Anggaran, pilih Approved, gunakan filter Tipe Pengajuan Cash/Transfer, lalu buka detail untuk memeriksa Informasi Cek.
- Penting: keterhubungan cek tidak berarti dana sudah diserahkan; tanda kosong pada nomor/tanggal berarti nilainya belum tersedia.
- Panduan: [antrean pencairan](../panduan-pengguna/pencairan-verifikasi.md) dan [detail pencairan](../panduan-pengguna/pencairan-detail.md).

Entri belum dibuat/diterbitkan. Pemeriksaan duplikasi pengumuman di lingkungan tujuan belum dilakukan karena tidak ada sesi pengelolaan target yang diverifikasi. Tidak ada URL Buka fitur baru yang ditambahkan.
