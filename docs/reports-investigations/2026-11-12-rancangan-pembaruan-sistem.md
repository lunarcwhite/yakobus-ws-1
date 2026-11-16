# Rancangan: Apa yang Baru dan Panduan

Status: usulan desain, belum diimplementasikan. Tujuannya membantu pengguna mengetahui perubahan, menemukan fitur atau menu baru, dan mempelajari cara memakainya.

## Kondisi yang sudah ada

- [Pusat Panduan](../alur-phase/alur_pusat_panduan_sistem.md) dan [artikel operasional](../panduan-pengguna/README.md) sudah tersedia. Panduan tetap menjadi sumber langkah kerja; pembaruan menaut ke topik yang relevan.
- Aplikasi memiliki pusat notifikasi dan pemilih peran aktif, termasuk mode gabungan dan simulasi. Rancangan akses dan jumlah belum dibaca harus memperhitungkan konteks tersebut.
- Hak melihat pengumuman tidak memberikan hak membuka fitur atau data tujuan. Otorisasi tujuan tetap diperiksa oleh aplikasi.

## Pengalaman pengguna

Tambahkan halaman **Apa yang Baru** yang bisa diakses pengguna terautentikasi. Daftar menampilkan kategori, judul, modul, tanggal terbit, ringkasan dan status belum dibaca; tersedia pencarian serta filter kategori dan modul. Detail memuat manfaat, peran sasaran, langkah singkat dan tautan ke panduan. Bila relevan, tampilkan lokasi lama dan baru serta tombol **Buka fitur** yang hanya muncul setelah akses tujuan diperiksa.

Kategori awal: **Fitur baru**, **Menu baru atau dipindahkan**, **Perubahan alur**, **Peningkatan**, dan **Perbaikan**. Sebuah fitur pada menu lama termasuk fitur baru; pemindahan fungsi lama menjelaskan kedua lokasinya. Gunakan bahasa kerja pengguna, bukan detail commit.

Penanda jumlah belum dibaca pada pintu masuk Apa yang Baru dihitung dari pengumuman terbit yang terlihat dalam konteks saat ini. Membuka detail menandainya dibaca; membuka menu tujuan saja tidak menandai pengumuman lain. Status baca disimpan per pengguna dan versi pengumuman, bukan per sesi. Riwayat tetap tersedia setelah dibaca. Label **Baru** pada menu tujuan dipertimbangkan pada tahap lanjutan setelah ada pemetaan menu yang andal; jangan menganggap semua pengumuman mempunyai satu menu tujuan.

Untuk tahap awal, pembaruan penting diberi label dan diurutkan jelas di daftar, tanpa modal paksa. Ini mengurangi gangguan dan menghindari kebingungan antara membaca dengan menyetujui perubahan. Tidak ada pengiriman email atau pesan eksternal dalam cakupan awal.

## Sasaran dan keamanan

Penulis memilih **semua pengguna** atau satu atau lebih peran sasaran secara eksplisit. Dalam mode satu peran, tampilkan pengumuman untuk semua pengguna dan peran aktif yang sah; mode gabungan menampilkan gabungan peran sah pengguna tanpa duplikasi. Simulasi harus mengikuti konteks simulasi yang telah diotorisasi oleh mekanisme aplikasi. Peralihan konteks memperbarui daftar dan hitungan; status baca yang sama tidak dibuat ulang. Akses detail dengan URL langsung menerapkan aturan yang sama. Periksa implementasi role switcher dan kebijakan akses aktual saat implementasi, termasuk pencabutan peran dan impersonasi.

Tautan fitur memakai tujuan internal yang terdaftar dan parameter yang divalidasi, bukan URL arbitrer yang ditulis bebas. Akses menu bukan pengganti policy, izin endpoint, atau pembatasan organisasi. Jika pengguna tidak lagi berhak membuka tujuan, sembunyikan tombol tersebut dan tetap tegakkan otorisasi pada endpoint. Artikel panduan harus menggunakan mekanisme registry dan akses yang berlaku; jangan menampilkan tautan yang tidak tersedia bagi pengguna.

## Pengelolaan dan siklus publikasi

Pengelolaan awal dibatasi untuk SUPER_ADMIN; penetapan editor atau peninjau lain dapat ditambahkan setelah matriks izin diputuskan. Satu entri memiliki status **Draf**, **Ditinjau**, **Terbit**, atau **Ditarik**. Hanya konten terbit dan telah mencapai tanggal terbit yang dilihat pengguna. Alur: penulis membuat draf, peninjau memeriksa sasaran, isi, akses dan panduan, lalu penerbit menerbitkan. Untuk tahap awal seorang SUPER_ADMIN dapat melakukan kedua peran; ini bukan pemisahan tugas independen.

Simpan penulis, peninjau, penerbit, waktu transisi dan riwayat perubahan melalui mekanisme audit yang berlaku. Pengeditan materi yang sudah terbit dilakukan sebagai revisi baru. SUPER_ADMIN yang menerbitkan memilih dan mencatat jenis revisinya: **substantif** untuk perubahan langkah, hak akses, tenggat atau tindakan pengguna; **koreksi kecil** untuk ejaan atau gambar yang tidak mengubah petunjuk. Revisi substantif kembali muncul sebagai belum dibaca. Koreksi kecil mempertahankan status baca sebelumnya tanpa menyatakan pengguna telah membuka isi revisi yang baru. Penarikan menghilangkan entri dari daftar pengguna dan hitungan, tetapi mempertahankan riwayat administratif.

Validasi sebelum terbit: judul, kategori, modul, ringkasan, isi, sasaran, tanggal dan peninjauan terisi; tautan panduan dan tujuan internal valid serta cocok dengan konteks akses. Jika panduan belum tersedia, tandai secara eksplisit dalam draf dan selesaikan sebelum menerbitkan fitur yang membutuhkan langkah penggunaan. Gambar opsional harus menggunakan penyimpanan dan kontrol akses aplikasi yang sesuai.

## Rancangan data dan integrasi

Usulan entitas: pengumuman beserta status dan metadata publikasi; revisi konten berversi; relasi sasaran peran; dan catatan baca unik per pengguna dan revisi. Simpan identitas tujuan sebagai referensi terdaftar, bukan tautan hasil tebakan. Pastikan indeks dan constraint mendukung pencarian terbit, sasaran, serta keunikan status baca. Nama tabel, foreign key, strategi penghapusan, registry tujuan dan integrasi notifikasi harus ditentukan setelah memeriksa migration dan implementasi yang berlaku.

Pusat Panduan yang sudah ada tetap menjadi rujukan, bukan dibuat ulang. Penanda Apa yang Baru dapat ditempatkan dekat navigasi panduan; integrasi ke pusat notifikasi perlu dinilai agar tidak mengubah hitungan tugas persetujuan atau membuat pesan ganda. Status baca pengumuman tidak mengubah status notifikasi operasional. Pengumuman tidak otomatis dipublikasikan dari Git atau deployment: penulis bertanggung jawab memeriksa perilaku yang sudah tersedia pada lingkungan tujuan.

## Tahapan dan kriteria penerimaan

1. **Fondasi:** model dan siklus publikasi, sasaran peran, riwayat revisi dan status baca, halaman daftar/detail serta pengelolaan SUPER_ADMIN.
2. **Integrasi:** tautan terdaftar ke fitur dan Pusat Panduan, penanda jumlah belum dibaca, validasi akses dan pembaruan panduan yang terdampak.
3. **Pengembangan lanjutan:** label menu baru, laporan pembacaan dan pilihan penonjolan perubahan penting setelah kebutuhan dan pemetaan menu diverifikasi.

Penerimaan minimal: draf dan pengumuman ditarik tidak terlihat; pengumuman terbit hanya terlihat oleh sasaran yang berhak; URL langsung dan tujuan fitur tetap terlindungi; hitungan dan status baca benar saat berganti peran, sesi dan revisi; pengguna dapat menemukan panduan yang relevan; revisi dan tindakan penerbitan terlacak. Uji juga konten kosong, tanggal mendatang, peran dicabut, mode gabungan dan simulasi yang sah, serta tampilan ringan/gelap dan layar sempit. Jalankan baseline, test terarah dan full suite sesuai kebijakan repository ketika implementasi dilakukan, serta telusuri dampak ke kanal hilir yang benar-benar terkait.

## Keputusan yang disepakati

- Pengelolaan tahap awal oleh SUPER_ADMIN; hak editorial khusus dapat ditambahkan kemudian.
- Pembaruan penting diberi label dan diprioritaskan dalam daftar, tanpa konfirmasi wajib. Kebutuhan persetujuan formal di masa depan memerlukan tindakan terpisah dari status baca.
- Koreksi kecil mempertahankan status baca; revisi substantif memerlukan pembacaan ulang. SUPER_ADMIN penerbit menentukan jenis revisi dan keputusannya dicatat.
