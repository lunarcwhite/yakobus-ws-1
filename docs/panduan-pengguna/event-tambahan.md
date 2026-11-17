# Mengajukan dan Memeriksa Event Tambahan

## Tujuan halaman

Halaman ini memisahkan pengajuan penambahan event dari event operasional dan memperlihatkan riwayat pemeriksaannya.

## Yang perlu disiapkan

Project yang disetujui ED, alasan penambahan, jadwal dan pilihan budget beserta rincian bila diperlukan.

## Langkah kerja

PIC Project atau akun Unit membuka detail project yang sudah disetujui Executive Director (ED), lalu memilih **Pengajuan → Ajukan Event Tambahan**. Dari daftar Program Kerja, pengajuan juga dapat dibuka melalui aksi **Ajukan Event Tambahan** pada baris project (di dalam menu **Aksi** jika tersedia beberapa aksi). Form terbuka pada halaman tersendiri; tombol **Kembali** mengarah ke detail project. PIC harus ditugaskan sebagai PIC Project; Unit hanya dapat mengajukan untuk unitnya sendiri.

Dari halaman **Pengajuan Event Tambahan**, pilih tombol **Ajukan Event Tambahan**, pilih project yang sudah disetujui ED sesuai hak akses Anda, lalu klik **Lanjutkan** untuk membuka form. Tombol ini tersedia bagi Unit dan PIC Project yang memiliki akses Program Kerja; pemeriksa tidak mendapat tombol pengajuan. Jika daftar project kosong, pastikan persetujuan ED dan penugasan/unit Anda sudah sesuai.

Isian event mengikuti bagian Tanggal Pelaksanaan Project pada form Program Kerja (Desain): nama event, tanggal dan jam, frekuensi, hari pelaksanaan, akhir pekan serta jenjang dan jumlah target peserta. Tampilan dan perilaku isian sama dengan form Program Kerja: tanggal selesai terisi saat masih kosong, frekuensi awal Harian, dua hari muncul untuk 2 kali seminggu, dan jumlah target terisi dari data kelas saat memilih jenjang serta tetap dapat diedit. Bagian peserta dapat dilipat, ditambah atau diduplikasi dan menampilkan total peserta. Tambahkan alasan penambahan pada bagian pengajuan. PIC, lokasi dan klasifikasi kalender dilengkapi pada Perencanaan. Frekuensi dua kali seminggu memerlukan dua hari berbeda. Tambahkan jenjang peserta dan jumlah bila diketahui. Bagian Budget memakai form yang sama dengan budget Program Kerja: klik **Tambah Category**, pilih kategori, lalu pilih **Budget item** dan sumber dana. Rate dan satuan awal mengikuti master item. Lengkapi tabel budget line (rate, catatan, Qty/satuan, frekuensi/satuan, volume/satuan); gunakan tambah atau duplikasi budget line bila perlu. Rate memakai money input berawalan Rp dengan pemisah ribuan koma dan desimal titik (misalnya 1,250.12345), mendukung hingga 5 angka desimal. Rate mengikuti aturan boleh diubah dan batas perubahan pada master. Subtotal item/kategori serta total pengajuan dihitung otomatis. Jika tidak membutuhkan biaya, biarkan daftar kategori kosong; tidak ada dropdown Kebutuhan Budget. Total dihitung sistem; periksa seluruh informasi sebelum melanjutkan.

**Simpan Draf** menyimpan data tanpa membuat event operasional. Draf saat ini memerlukan data form lengkap. **Ajukan ke Kepala Unit** menyimpan lalu mengunci pengajuan. Buka **Navigasi → Pengajuan Event Tambahan** dari detail project untuk daftar project tersebut, atau melalui kelompok menu **Perencanaan Project** untuk daftar sesuai akses. Daftar juga tersedia pada bagian relasi di detail project. Gunakan filter status dan project.

## Pemeriksaan Kepala Unit dan ED

1. Kepala Unit membuka pengajuan berstatus **Menunggu Kepala Unit**, memeriksa rincian dan riwayat, lalu membuka menu **Persetujuan** dan memilih **Setujui dan Teruskan ke ED** atau **Tolak (Kepala Unit)**.
2. ED membuka pengajuan **Menunggu Executive Director**, lalu menyetujui penambahan atau menolak. Penolakan wajib disertai catatan.
3. PIC Project/Unit membuka pengajuan ditolak, memilih **Ubah / Ajukan**, memperbaiki rincian dan mengajukan kembali. Setiap pengajuan ulang selalu melalui Kepala Unit, termasuk sesudah ditolak ED. Muat ulang jika draf sudah diubah pengguna lain.

Riwayat menyimpan pelaku, waktu, catatan, versi, data event dan rincian budget setiap putaran.

## Hasil dan tahap berikutnya

Pilih **Lanjutkan Perencanaan Event**. Event dan jadwal frekuensinya telah dibuat dengan penanda permanen **Event Tambahan**. Lengkapi perencanaan dan [ajukan proposal melalui alur yang berlaku](perencanaan-proposal.md). Persetujuan penambahan tidak menyetujui proposal, tidak mengubah baseline dan tidak memeriksa batas 105%; pemeriksaan budget serta eskalasi tetap dilakukan pada proposal.

PIC event dapat memperbarui rincian budget Perencanaan sebelum proposal diajukan sesuai izin yang berlaku. Snapshot pengajuan yang diperiksa ED tetap utuh. Untuk menonaktifkan event, gunakan alur **Nonaktif Event** yang sudah ada.

PIC Event tidak dipilih pada pengajuan tambahan. Setelah disetujui ED, tetapkan PIC melalui alur Perencanaan Event yang sudah ada saat menarik linimasa. Persetujuan penambahan tidak memberikan peran PIC Event.

## Tindakan Super Admin

Tindakan khusus berikut berada dalam menu **Administrasi** pada detail pengajuan.

**Batalkan Pengajuan / Event** mempertahankan pengajuan dan menonaktifkan event yang sudah terbentuk. **Hapus Pengajuan** mengarsipkan pengajuan dan menonaktifkan event; seluruh riwayat serta data proses tetap disimpan. Super Admin dapat memakai filter arsip untuk membacanya kembali.

**Hapus Event yang Belum Digunakan** menghapus event beserta jadwal, target peserta dan budget awal hanya bila belum memiliki ketergantungan proses lanjutan. Jika sudah memiliki proposal atau data terkait, sistem menolak penghapusan: gunakan pembatalan/nonaktif. Alasan tindakan dicatat dalam riwayat.

## Kendala umum

Jika tombol tidak tersedia, periksa peran aktif, penugasan PIC Project, unit dan status project. Jika rincian terkunci, tunggu keputusan pemeriksa. Jika jadwal tidak menghasilkan pelaksanaan, periksa dua hari BiWeekly serta rentang tanggal dan minta pemeriksa menolak untuk direvisi. Jangan membuat pengajuan ganda untuk mengatasi kesalahan.

## Filter dan dokumen

Draf, penolakan dan antrean belum menjadi event/jadwal atau budget operasional. Setelah ED menyetujui, kalender mengikuti klasifikasi warna serta akses yang berlaku. Budget tambahan masuk Planning; angka Design tetap berasal dari desain semula. Filter Approved Planning tetap membutuhkan persetujuan proposal. Cetak/Excel mengikuti kanal laporan yang sudah ada; pengajuan sementara tidak memiliki ekspor tersendiri.

Jika Simpan Draf atau Ajukan ditolak, notifikasi dan daftar kesalahan muncul di dekat tombol. Isian tetap tersedia: perbaiki bagian yang disebutkan lalu klik kembali. Sumber Dana wajib diisi pada setiap item budget. Penyimpanan berhasil ditandai notifikasi sukses dan perpindahan ke detail pengajuan.

Halaman detail memisahkan ringkasan project/unit/pengaju, jadwal, target peserta, rincian budget dan riwayat keputusan. Tanggal tampil dalam format yang mudah dibaca. Kolom Perhitungan memuat kuantitas, frekuensi dan volume beserta satuannya; rate dan total memakai format Rupiah. Buka riwayat untuk melihat snapshot saat keputusan, termasuk data pengajuan lama yang tersedia.

Pada detail draf atau pengajuan yang ditolak, tombol **Ajukan ke Kepala Unit** tersedia langsung di header untuk mengajukan rincian yang sudah tersimpan, dengan konfirmasi. Jika ingin memperbaiki rincian, buka **Ubah / Ajukan**; tombol **Ajukan ke Kepala Unit** tetap tersedia di dalam modal dan menyimpan perubahan sebelum mengajukan. Setelah diajukan, rincian terkunci selama pemeriksaan.

Kepala Unit dan ED dapat melihat angka pada menu **Pengajuan Event Tambahan** jika ada pengajuan yang menunggu persetujuannya. Kepala Unit hanya melihat antrean unitnya; ED melihat pengajuan yang telah diteruskan ke ED. Buka **Pusat Notifikasi & Tindakan → Persetujuan → Tinjau Event Tambahan** untuk menuju detail pengajuan. Pengajuan Kepala Unit juga tampil di pop-up **Persetujuan Pending Unit** pada dashboard, mengikuti pengaturan penyembunyian tiga hari yang sudah ada. Setelah pengajuan diproses, angka dan daftar mengikuti status terbaru saat dimuat ulang.

Setelah Kepala Unit atau ED menyetujui/menolak, notifikasi hasil keputusan tampil dan status detail diperbarui. Warna status konsisten pada daftar, detail dan riwayat: draf/dibatalkan abu-abu, menunggu kuning, ditolak merah, disetujui hijau.

Jika ditolak Kepala Unit atau ED, akun pengaju mendapat kartu **Event Tambahan Ditolak** pada **Pusat Notifikasi & Tindakan → Perlu Perbaikan**, lengkap dengan **Alasan penolakan** dan tombol **Perbaiki Pengajuan**. Detail pengajuan menampilkan alasan terbaru di bagian atas, beserta pemeriksa dan waktu keputusan. Perbaiki data lalu ajukan kembali; kartu penolakan hilang setelah diajukan ulang. Riwayat keputusan lama tetap tersedia.

Tombol **Lanjutkan Perencanaan Event** hanya tampil setelah ED menyetujui, event masih aktif/tersedia, pengajuan tidak diarsipkan, dan akun Anda memiliki izin membuka Perencanaan Event untuk record tersebut. Pengguna tanpa akses tujuan tidak mendapat tombol; pengaturan ini tidak menambah hak akses baru.

Ketentuan tombol **Lanjutkan Perencanaan Event**: hanya peran aktif **PIC** yang ditugaskan sebagai PIC Project pada project terkait, atau **PIC_EVENT** yang ditetapkan pada event tersebut. Peran UNIT, Kepala Unit, ED maupun Super Admin saja tidak menampilkan tombol. Status disetujui, event aktif dan izin halaman tujuan tetap harus terpenuhi. Ketentuan ini tidak menambah akses ke halaman pengajuan atau perencanaan.
