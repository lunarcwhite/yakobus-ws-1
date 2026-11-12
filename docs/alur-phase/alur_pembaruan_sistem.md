# Alur Pembaruan Sistem

Menu **Apa yang Baru** menyampaikan fitur baru, perubahan menu, alur, peningkatan dan perbaikan. Pengguna membuka detail untuk membaca penjelasan dan langkah, lalu dapat mengikuti tautan panduan atau tujuan fitur yang tersedia. Penanda menu menghitung pembaruan yang belum dibaca dalam konteks peran saat ini; ia terpisah dari notifikasi operasional.

SUPER_ADMIN membuat draf, meninjau dan menerbitkan revisi melalui **Kelola Pembaruan Sistem**. Konten terbit setelah tanggal mulai berlaku; pengelola dapat menariknya. Revisi yang ditinjau dapat dikembalikan ke draf. Tindakan dan data model mengikuti pencatatan aktivitas global aplikasi.

Penulis memilih semua pengguna atau peran sasaran, kategori, modul, ringkasan, langkah, tanggal dan penanda penting. Tautan panduan dipilih dari `PanduanRegistry`; tujuan fitur dipilih dari daftar terdaftar dan diperiksa kembali menggunakan izin halaman atau resource tujuan. Daftar tujuan awal mencakup Pusat Panduan, LPJ Event dan Program Kerja; penambahan tujuan memerlukan pemetaan eksplisit dan pengujian akses. Data peran sasaran tidak memberikan izin ke fitur atau data tujuan.

Mode satu peran menggunakan peran aktif yang sah, mode gabungan menggunakan peran pengguna, dan simulasi mengikuti `User::currentActiveRole()`. Akses langsung ke detail dan pencatatan baca memakai himpunan pengumuman yang sama. Saat konteks berubah, daftar dan hitungan berubah tanpa menghapus riwayat baca.

Membuka detail menyimpan pengguna, revisi yang dibuka, waktu dan generasi baca. Revisi pertama harus substantif. Revisi substantif menaikkan generasi baca saat tanggal berlakunya tercapai; koreksi kecil mempertahankan generasi sebelumnya, tanpa menyatakan bahwa revisi baru telah dibuka. Penerbit bertanggung jawab memilih kategori revisi dengan benar. Tanggal berlaku revisi tidak boleh lebih awal dari revisi yang sudah dijadwalkan. Penarikan menyembunyikan pengumuman dari pengguna, tetapi tidak menghapus riwayat.

Pusat Panduan tetap merupakan sumber petunjuk kerja. Saat proses berubah, artikel yang relevan perlu diperbarui dan tautan panduannya dipilih pada pembaruan. Catatan ini tidak menggantikan kebijakan akses atau proses persetujuan aplikasi.

## Impor draf dari file rilis

File `database/seeders/data/release-system-updates.json` ikut diterapkan bersama kode; file awal berisi daftar kosong. SUPER_ADMIN membuka **Kelola Pembaruan Sistem**, memilih **Tinjau file rilis**, memeriksa isi dan sasaran, lalu **Impor sebagai draf**. Impor tidak meninjau atau menerbitkan pembaruan. Rincian langkah: [panduan impor draf](../panduan-pengguna/pembaruan-impor-rilis.md). File baru tersedia di production hanya setelah administrator memasang rilis dan menjalankan migration yang disertakan.

Setiap elemen JSON memiliki `key` stabil (huruf kecil, angka, titik, garis bawah atau tanda hubung), `version` bilangan mulai dari 1, dan `data`. Data memakai field `title`, `category`, `module`, `summary`, `content`, `important`, `all_roles`, `roles`, `guide_key`, `feature_key`, `substantive`, `publish_at`; kategori, role, panduan, tujuan, dan tanggal divalidasi oleh layanan yang sama dengan form. `guide_key` dan `feature_key` harus ada dan boleh bernilai null. Versi pertama wajib substantif. Tentukan tanggal berlaku secara eksplisit; tidak ada tanggal otomatis.

Tabel `system_update_release_imports` mencatat ID, versi, hash isi dan revisi yang dibuat. Versi sama dengan isi sama dilewati tanpa menimpa suntingan. Isi berbeda pada ID dan versi yang sama, versi melompat, ID duplikat dalam file, revisi sebelumnya belum terbit atau pembaruan ditarik menghentikan impor. Untuk revisi, pertahankan ID dan naikkan versi satu per satu setelah revisi sebelumnya diterbitkan; pilih substantif atau koreksi kecil sesuai dampaknya. Pengumuman lama yang dibuat manual atau oleh seeder historis tidak otomatis dikaitkan dengan ID impor. Pratinjau dibaca ulang saat impor; perubahan file setelah pratinjau mewajibkan peninjauan ulang. Seluruh penambahan dalam satu impor dijalankan dalam transaksi.

## Seeder pengumuman historis

`HistoricalSystemUpdatesSeeder` menerbitkan 20 pengumuman yang diuji secara lokal dari periode Agustus–November 2026. Data berasal dari `database/seeders/data/historical-system-updates-2026.json`. Dua kandidat evaluasi digabung, dan Dashboard Preparation tidak disertakan karena dinonaktifkan pada saat pemetaan. Seeder dijalankan secara eksplisit, tidak terdaftar di `DatabaseSeeder`.

Sebelum dijalankan pada lingkungan tujuan, penanggung jawab harus meninjau isi, sasaran peran, panduan, ketersediaan fitur dan pengumuman yang sudah ada. Pastikan kode dan migration sistem pembaruan telah diterapkan serta semua peran sasaran tersedia. Gunakan ID akun SUPER_ADMIN yang memang berwenang menerbitkan; ID tersebut dicatat sebagai pembuat, peninjau dan penerbit. Jika pengumuman memerlukan peninjau independen, jangan gunakan seeder ini sebagai pengganti proses tersebut.

Contoh PowerShell: ganti angka `1` dengan ID SUPER_ADMIN yang telah diverifikasi pada lingkungan tujuan.

```powershell
$env:SYSTEM_UPDATE_SEEDER_ACTOR_ID = '1'
php artisan db:seed --class=HistoricalSystemUpdatesSeeder --force
```

Pada shell POSIX, nilai dapat diberikan untuk satu perintah: `SYSTEM_UPDATE_SEEDER_ACTOR_ID=1 php artisan db:seed --class=HistoricalSystemUpdatesSeeder --force`. Opsi `--force` melewati konfirmasi production Laravel; perintah ini langsung menerbitkan entri yang belum ada dan membuat penanda belum dibaca bagi sasaran. Tanggal publikasi adalah waktu seeder dijalankan, sedangkan isi menjelaskan bahwa perubahan bersifat historis. Jangan menjalankan beberapa proses seeder ini bersamaan.

Seeder memvalidasi akun, isi, peran, kategori dan kunci panduan/tujuan melalui layanan sistem pembaruan. Entri dengan isi awal identik yang masih terbit dilewati tanpa mereset status baca atau menimpa revisi berikutnya. Judul ganda, isi awal yang berbeda, entri belum terbit atau ditarik menyebabkan proses gagal; seluruh penambahan pada transaksi dibatalkan untuk ditinjau manual. Seeder tidak mengubah entri lain dan tidak mengembalikan pengumuman yang ditarik. Setelah selesai, periksa jumlah yang dilaporkan dan tampilan untuk peran sasaran.
