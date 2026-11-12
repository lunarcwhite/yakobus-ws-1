# Materi Apa yang Baru — Event Tambahan

Status: **disiapkan untuk ditinjau**, belum dibuat atau diterbitkan pada database lingkungan pengguna. Pemeriksaan read-only judul pada database lokal tidak menemukan revisi Event Tambahan; lingkungan remote belum diperiksa. SUPER_ADMIN tetap perlu memeriksa duplikasi di lingkungan tujuan sebelum impor/input. Materi ini hanya boleh diterbitkan setelah kode dan migration tersedia di lingkungan tujuan.

| Field | Isi |
| --- | --- |
| Judul | Ajukan Event Tambahan pada Project yang Sudah Disetujui |
| Kategori | Fitur baru (`feature`) |
| Modul | Perencanaan |
| Ringkasan | Tambahkan event melalui pemeriksaan Kepala Unit dan ED tanpa membuka ulang persetujuan seluruh project. |
| Sasaran | PIC, UNIT, KEPALA_UNIT, PLH, SUPER_ADMIN |
| Penting | Ya |
| Revisi | Pertama, substantif |
| Tanggal berlaku usulan | 12 November 2026 pukul 00.00 WIB; sesuaikan dengan tanggal penerapan nyata sebelum meninjau/menerbitkan. |
| Panduan | `event-tambahan` — Mengajukan dan Memeriksa Event Tambahan |
| Tujuan Buka fitur | `program-kerja` — Program Kerja, tujuan yang sudah terdaftar dan tetap memeriksa akses. Tombol pengajuan ada pada detail project yang memenuhi syarat. |

## Isi siap ditempel

PIC Project dan Unit kini dapat mengajukan **Event Tambahan** dari detail project yang sudah disetujui Executive Director.

1. Buka detail project, lalu pilih **Pengajuan → Ajukan Event Tambahan**.
2. Lengkapi alasan, jadwal/frekuensi, lokasi, PIC dan target peserta bila diketahui. Pilih **Ada anggaran** beserta rincian, atau **Tanpa anggaran** dengan rincian kosong.
3. Pilih **Simpan Draf** atau **Ajukan ke Kepala Unit**. Draf belum menjadi event operasional dan belum menambah anggaran aktif.
4. Kepala Unit memeriksa melalui menu **Persetujuan** sebelum meneruskan ke ED. Jika ditolak, baca catatan dan ajukan revisi kembali melalui Kepala Unit.
5. Setelah ED menyetujui, buka **Lanjutkan Perencanaan Event**, lengkapi perencanaan dan ajukan proposal seperti biasa.

Pantau status dan riwayat melalui **Perencanaan Project → Pengajuan Event Tambahan**, atau **Navigasi → Pengajuan Event Tambahan** dan daftar relasi pada detail project. Penanda **Event Tambahan** tetap melekat pada event. Persetujuan penambahan berbeda dari persetujuan proposal; pemeriksaan batas anggaran dan eskalasi tetap berada pada tahap proposal.

PIC menggunakan proses Nonaktif Event yang berlaku setelah event terbentuk. Tindakan pembatalan/penghapusan khusus Super Admin menjaga riwayat dan menolak penghapusan fisik bila ada data proses lanjutan.
