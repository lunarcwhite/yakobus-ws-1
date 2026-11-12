# Alur Pembaruan Sistem

Menu **Apa yang Baru** menyampaikan fitur baru, perubahan menu, alur, peningkatan dan perbaikan. Pengguna membuka detail untuk membaca penjelasan dan langkah, lalu dapat mengikuti tautan panduan atau tujuan fitur yang tersedia. Penanda menu menghitung pembaruan yang belum dibaca dalam konteks peran saat ini; ia terpisah dari notifikasi operasional.

SUPER_ADMIN membuat draf, meninjau dan menerbitkan revisi melalui **Kelola Pembaruan Sistem**. Konten terbit setelah tanggal mulai berlaku; pengelola dapat menariknya. Revisi yang ditinjau dapat dikembalikan ke draf. Tindakan dan data model mengikuti pencatatan aktivitas global aplikasi.

Penulis memilih semua pengguna atau peran sasaran, kategori, modul, ringkasan, langkah, tanggal dan penanda penting. Tautan panduan dipilih dari `PanduanRegistry`; tujuan fitur dipilih dari daftar terdaftar dan diperiksa kembali menggunakan izin halaman atau resource tujuan. Daftar tujuan awal mencakup Pusat Panduan, LPJ Event dan Program Kerja; penambahan tujuan memerlukan pemetaan eksplisit dan pengujian akses. Data peran sasaran tidak memberikan izin ke fitur atau data tujuan.

Mode satu peran menggunakan peran aktif yang sah, mode gabungan menggunakan peran pengguna, dan simulasi mengikuti `User::currentActiveRole()`. Akses langsung ke detail dan pencatatan baca memakai himpunan pengumuman yang sama. Saat konteks berubah, daftar dan hitungan berubah tanpa menghapus riwayat baca.

Membuka detail menyimpan pengguna, revisi yang dibuka, waktu dan generasi baca. Revisi pertama harus substantif. Revisi substantif menaikkan generasi baca saat tanggal berlakunya tercapai; koreksi kecil mempertahankan generasi sebelumnya, tanpa menyatakan bahwa revisi baru telah dibuka. Penerbit bertanggung jawab memilih kategori revisi dengan benar. Tanggal berlaku revisi tidak boleh lebih awal dari revisi yang sudah dijadwalkan. Penarikan menyembunyikan pengumuman dari pengguna, tetapi tidak menghapus riwayat.

Pusat Panduan tetap merupakan sumber petunjuk kerja. Saat proses berubah, artikel yang relevan perlu diperbarui dan tautan panduannya dipilih pada pembaruan. Catatan ini tidak menggantikan kebijakan akses atau proses persetujuan aplikasi.
