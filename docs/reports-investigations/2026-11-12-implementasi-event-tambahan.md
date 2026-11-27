# Implementasi Event Tambahan

## Metadata

- Tanggal: 12 November 2026, Asia/Jakarta.
- Pemicu: pengguna meminta penyelesaian rancangan Event Tambahan pada branch `dev`.
- Status: implementasi dan pengujian otomatis lengkap; migration lokal aktif; pemeriksaan visual browser terhalang alat.
- Modul: Project, Perencanaan Event, jadwal, anggaran Planning, API, panduan dan riwayat.
- Data pengujian: fixture terpisah; tidak membuat pengajuan/event bisnis pada database pengguna.

## Ringkasan eksekutif

Pengajuan tambahan kini memiliki form, daftar pada detail project, antrean lintas project, pemeriksaan Kepala Unit dan ED, penolakan/revisi, riwayat, serta tindakan Super Admin. Draf dan antrean disimpan terpisah. Persetujuan ED membentuk event, jadwal dan anggaran Planning dalam satu transaksi; proposal tetap harus diajukan melalui mekanisme biasa.

Penanda `is_event_tambahan` disimpan permanen pada event, dilindungi dari perubahan dan tidak bergantung pada status pengajuan/proposal. Snapshot riwayat mempertahankan nilai anggaran beserta label master yang dilihat pada keputusan, meskipun rincian Planning atau nama master kemudian berubah. Implementasi tidak memeriksa 105%, tidak menaikkan baseline dan tidak mengeskalasi ke Yayasan pada persetujuan penambahan.

## Entitas dan schema

| Entitas | Penyimpanan / kontrak |
| --- | --- |
| Pengajuan | `pengajuan_event_tambahan`: project, pengaju, versi, status, JSON event, pilihan anggaran, soft delete dan FK unik ke event hasil. |
| Anggaran sementara | `pengajuan_event_tambahan_anggaran`: item, sumber, ketiga faktor/satuan, harga dan total desimal. |
| Riwayat | `pengajuan_event_tambahan_riwayat`: aktor, waktu, aksi, status sebelum/sesudah, catatan dan snapshot lengkap; model menolak update/delete. |
| Event operasional | `tanggal_pelaksanaan_kegiatan.is_event_tambahan`; event lama mendapat default false, tanpa menebak asalnya. Replikasi membuat event baru tanpa mewarisi penanda. |
| Anggaran operasional | `anggaran_program_kerja`, selalu `input_phase = Planning` untuk hasil persetujuan ini. |

Sumber schema utama:

- [Migration fitur](../../database/migrations/2026_11_12_130000_create_pengajuan_event_tambahan_tables.php).
- Event: migration pembuatan 7 November 2025, penambahan nama 17 November 2025, jadwal/frekuensi 12 Februari 2026, PIC/lokasi 8 April 2026, status aktif 15 Mei 2026 dan klasifikasi kalender 13 Oktober 2026.
- Jadwal: migration `2026_02_25_131209_create_tanggal_frekuensi_pelaksanaan_projects_table.php` dan perubahan lanjutannya; BiWeekly memakai `bi_weekly_dates.id_tgl_event`.
- Peserta: `sasaran_peserta_program_kerja.id_tgl_event`, `id_jenjang`, `id_satuan_peserta`, `jumlah_peserta`; jenjang/jumlah boleh belum diketahui.
- Anggaran: migration awal 9 November 2025, perubahan faktor ke integer, penambahan ID satuan, relasi event/sumber dana, `input_phase`, total baris dan perubahan nominal ke `decimal(18,5)` pada 28 September 2026.
- Master item: `item_anggaran.kategori_item_anggaran_id`, sesuai migration 4 November 2025 dan FK lanjutannya. Satuan memakai tabel `satuan_kuantitas`, `satuan_frekuensis`, `satuan_volumes`.
- Inspeksi read-only database lokal membuktikan PK `program_kerja`, `users`, `tanggal_pelaksanaan_kegiatan`, `item_anggaran`, `sumber_danas` bertipe `bigint unsigned`. Ini membuktikan target lokal, bukan schema lingkungan remote.

## Kronologi dan jejak audit

Implementasi awal yang belum di-commit hanya mencakup enum, tiga model, migration dan sebagian submit/pemeriksaan unit. Baseline yang diulang pada sesi ini lulus **30 tes / 283 assertion**, termasuk approval project/proposal, PDF dan anti-IDOR.

Pengembangan selanjutnya melengkapi UI, materialisasi ED, frekuensi, validasi, versi draf, perlindungan asal event dan penghapusan. Pengujian Filament nyata menemukan dan memperbaiki penanganan enum frekuensi serta pilihan boolean anggaran. Fixture diperluas menggunakan kolom fisik yang sesuai saat skenario peserta/proposal ditambahkan; assertion bisnis tidak dihapus atau dilonggarkan.

Riwayat bisnis dihasilkan pada simpan, ajukan, keputusan, pembatalan dan penghapusan. Snapshot memuat data event, seluruh rincian anggaran, label item/kategori/sumber/satuan/PIC/project/unit/peserta, versi dan ID event hasil bila tersedia. Model baru tetap mengikuti observer aktivitas global tanpa trait logging per model. Data audit produksi tidak diubah untuk pengujian.

## Analisis dan solusi

`PengajuanEventTambahanService` menjadi pintu mutasi terpusat. Semua operasi membaca ulang record server, memeriksa peran aktif dan organisasi/penugasan, lalu mengunci pengajuan. Project juga dikunci pada simpan, submit dan persetujuan ED. Draf memakai pemeriksaan versi agar suntingan lama tidak menimpa revisi baru. Kepala Unit hanya memproses unitnya; ED memakai peran `PLH`. Setiap revisi diajukan kembali melalui Kepala Unit.

ED memvalidasi ulang project, master, pilihan anggaran dan jadwal. Faktor wajib numerik/positif, harga nonnegatif dengan paling banyak lima desimal, serta total dibatasi kapasitas schema. Brick Math menghitung total server; total klien diabaikan. Hasil operasional diperiksa terhadap rincian yang disetujui dan transaksi dibatalkan jika presisinya berbeda. PIC harus memiliki akun; sistem tidak membuat akun/password tebakan. Peran PIC Event diberikan pada akun yang ditunjuk dalam transaksi yang sama.

Pembuatan event, konfigurasi BiWeekly, peserta, anggaran dan occurrence bersifat atomik. Generator dijalankan sinkron, bukan job yang dapat meninggalkan data setengah terbentuk. Sekali kontinu mempertahankan tanggal akhir pada occurrence tunggal. Persetujuan ulang tidak membuat event/riwayat ED kedua; kegagalan generator me-rollback seluruh perubahan. Cache kalender/budget diinvalisasi kembali setelah commit.

Pembatalan atau arsip pengajuan menonaktifkan event tanpa membuang proposal/transaksi. Penghapusan fisik memeriksa ketergantungan FK terpasang pada event, jadwal, anggaran dan data awal lainnya; bila ada proses lanjutan, gunakan nonaktif. Model event menolak jalur penghapusan langsung yang melewati service. Riwayat dan alasan tetap tersimpan; penghapusan event tidak memungkinkan materialisasi ulang.

## Inventaris UI dan akses

| Bagian | Kolom / aksi / akses |
| --- | --- |
| Antrean dan relasi project | Utama: event, project, unit, mulai/selesai event, status dan anggaran. Waktu perubahan dan arsip menjadi kolom pilihan. Filter project/status/arsip, pencarian project, sorting/pagination bawaan tetap tersedia. |
| Aksi tabel | Satu aksi Lihat per baris; memakai factory tabel, sticky dan keterbacaan terpusat. Tidak ada kolom Aksi pada tabel rincian anggaran riwayat. |
| Detail project | Pengajuan: aksi project semula dan Ajukan Event Tambahan. Navigasi: daftar pengajuan dan kembali ke Perencanaan. Persetujuan project semula dipertahankan. |
| Detail pengajuan | Persetujuan: setujui/tolak unit dan ED; Administrasi: hapus event, batalkan dan arsipkan pengajuan. Panduan, Ubah/Ajukan dan navigasi tunggal tetap langsung. |
| Batas akses | PIC hanya project dengan peran PIC Project; Unit dan Kepala Unit mengikuti organisasi; ED dan Super Admin sesuai fungsi. Filter arsip tersembunyi bukan pengganti scope server; injeksi state filter tidak membuka arsip kepada Unit. |

Form menyajikan project/unit/pengaju, informasi dan alasan event, jadwal/frekuensi, dua hari BiWeekly, akhir pekan, lokasi, PIC, klasifikasi kalender, peserta bila diketahui, pilihan ada/tanpa anggaran dan rincian kategori/item/faktor/satuan/harga/sumber. Total baris/pengajuan serta ringkasan tersedia, dengan Simpan Draf dan Ajukan ke Kepala Unit. Draf saat ini memerlukan data form lengkap.

## Verifikasi hulu ke hilir

| Kanal | Bukti / hasil |
| --- | --- |
| UI dan server | Livewire merender antrean/detail/form, mengevaluasi options/visibility/format/total, menjalankan revisi, submit, keputusan unit/ED dan penolakan penghapusan. |
| Otorisasi | Request lintas unit, pemanggilan service dengan role tidak sah, peran simulasi, PIC tanpa penugasan/pegawai, status terkunci, versi lama dan injeksi arsip ditolak. |
| Jadwal | Delapan frekuensi diuji; BiWeekly dua hari dan rentang kontinu benar; kegagalan generator/percobaan ulang atomik. |
| Dashboard/scorecard | Draf tidak masuk operasional; hasil ED masuk Planning, tidak masuk Design; Approved Planning tetap membutuhkan proposal. |
| Proposal | Event hasil ED dapat menjalankan handler submit proposal yang ada setelah linimasa lengkap. Status pengajuan tetap terpisah; budget masih dapat diedit PIC sebelum proposal. Tepat 105% dan di atasnya mempertahankan aturan pemeriksaan proposal. |
| API | Kalender dan jadwal project menerima event hasil ED serta boolean asal. Kalender memakai irisan tanggal; draf tidak tampil dan pembatalan menyingkirkan event dari daftar aktif. |
| Cetak dan Excel | PDF nyata dihasilkan, Excel nyata dibaca kembali; rekap Planning dan preview sesuai nominal **1.738,86415** pada fixture yang mencakup tambahan **738,74070**. Template ekspor/cetak tidak diubah. |
| Penghapusan | Event belum digunakan dapat dihapus dengan histori tetap ada. Proposal/dependensi menghentikan penghapusan. Arsip mempertahankan event nonaktif dan relasi asal. |
| MySQL | Dua proses persetujuan ED berkompetisi pada lock InnoDB; tepat satu event, lima occurrence, satu baris anggaran desimal Planning dan satu keputusan ED. Database uji terisolasi dibersihkan. |

Log pengujian berada di `storage/framework/testing/event-tambahan/` (artefak lokal, tidak di-commit). Full suite serial pertama lulus **2.359 tes / 15.896 assertion**. Targeted akhir lulus **77 tes / 408 assertion** sebelum assertion tanggal antrean ditambahkan. Kedua halaman PDF fixture telah dirender dan diperiksa; angka Planning Rp1.738,86 dan Design Rp1.000,12 sesuai sumbernya. Angka suite final dicatat pada penutupan verifikasi di bawah.

## Panduan, pengumuman dan batas verifikasi

- [Alur Event Tambahan](../alur-phase/alur_event_tambahan.md), [panduan pengguna](../panduan-pengguna/event-tambahan.md) dan [kontrak API tambahan](../api/event-tambahan.md) tersedia. Panduan kontekstual mencakup dua halaman baru, total 41 halaman / 38 artikel operasional.
- [Materi Apa yang Baru](2026-11-12-pengumuman-event-tambahan.md) berstatus **disiapkan**, belum dibuat/ditinjau/diterbitkan pada database. Pencarian judul pada database lokal tidak menemukan revisi Event Tambahan; lingkungan remote belum diperiksa. Publikasi tetap melalui Super Admin setelah kode/migration tersedia.
- Browser in-app gagal menjangkau server fixture lokal. Computer-use kemudian menghentikan akses karena URL browser Windows tidak dapat dipastikan. Pemeriksaan visual terang/gelap/sempit/keyboard belum selesai; render dan handler diuji otomatis dengan Filament asli. Tidak mengklaim verifikasi visual browser.
- Tidak melakukan push atau deployment remote. Perubahan YAML API dan Excel pengguna tidak termasuk staging/commit.

## Penutupan verifikasi

- Baseline relevan: **30 tes / 283 assertion**, lulus.
- Targeted akhir: **77 tes / 408 assertion**, lulus; setelah penambahan assertion tanggal, test antrean Filament dijalankan kembali dan lulus **1 tes / 10 assertion**.
- Full suite pada kode final: **2.372 tes / 15.978 assertion**, tanpa failure/error, empat proses paralel, durasi **805,74 detik**.
- Integrasi MySQL **8.4.3** dengan dua proses persetujuan bersaing lulus; database uji terisolasi telah dibersihkan.
- Lint PHP **32 file**, pemeriksaan format file baru, pemeriksaan **176 tautan relatif pada 11 dokumen**, dan `git diff --check` lulus. Dua route panduan baru terdaftar.
- Migration `2026_11_12_130000_create_pengajuan_event_tambahan_tables` telah diterapkan pada lingkungan **local**, batch **71**. Marker event dan tiga tabel tersedia; seluruh FK terbentuk. Ketiga tabel pengajuan masih kosong dan seluruh role prasyarat tersedia.
- Pemeriksaan PDF dilakukan pada kedua halaman hasil render; Excel diverifikasi melalui pembacaan nilai hasil ekspor. Pemeriksaan visual browser tetap belum terverifikasi karena kendala alat yang dicatat di atas.
- Commit hanya mencakup file fitur, test dan dokumentasi pada branch `dev`; hash dilaporkan pada penutupan pekerjaan. Tidak melakukan push.
