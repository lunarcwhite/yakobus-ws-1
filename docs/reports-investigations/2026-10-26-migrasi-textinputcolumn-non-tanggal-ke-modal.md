# Migrasi TextInputColumn non-tanggal ke modal

- Tanggal: 26 Oktober 2026, Asia/Jakarta.
- Pemicu: pengguna meminta kelanjutan pola modal setelah Approval Honor dan menegaskan hanya kolom tanpa macro dateInput().
- Status: implementasi, targeted dan full suite lulus; verifikasi visual browser belum tersedia.
- Data produksi: tidak ada record atau transaksi nyata yang diubah.

## Ringkasan dan inventaris

Seluruh 12 TextInputColumn non-tanggal yang tersisa dipindahkan menjadi kolom baca dengan jalur edit modal per baris. Checkbox dan SelectColumn tidak dikonversi. Lima TextInputColumn tanggal yang memakai dateInput() tetap tersedia.

| Tabel | Kolom | Jalur edit |
|---|---|---|
| RekapHonorPerOrangsTable | dibayarkan, catatan | Action baru update_payment: Ubah Pembayaran dan Catatan |
| RealisasiRundownRelationManager | aktual_mulai, aktual_selesai | Edit Realisasi yang sudah ada, nama action edit dipertahankan |
| RealisasiAnggaranRelationManager | q1_kuantitas, q2_frekuensi, q3_volume, harga_satuan | Modal Edit yang sudah ada, label Ubah Realisasi |
| PenggunaanAnggaranRelationManager | kuantitas, frekuensi, volume, harga_satuan | Modal Edit yang sudah ada, label Ubah Penggunaan |

Nominal pembayaran/harga satuan ditampilkan dengan lima desimal agar presisi input moneyInput() tetap dapat dibaca. Catatan dibungkus tanpa aturan lebar minimum 350px. Modal Rekap memakai factory schema dan mengisi ulang state dari record terbaru, mengikuti pelajaran isolasi action pada investigasi sebelumnya.

## Kronologi dan analisis

Baseline empat file test modul terkait lulus **34 test / 156 assertion**. Tiga Relation Manager ternyata sudah mempunyai form dan EditAction lengkap, sehingga tidak dibuat jalur edit duplikat. Rekap Honor mempunyai halaman edit lengkap; modal pembayaran/catatan ditambahkan untuk menggantikan dua input inline tanpa menghapus halaman tersebut.

Tidak ada log aktivitas atau koreksi data historis produksi yang dilakukan. Perubahan tetap menggunakan event model dan observer global.

## Perilaku dan guard

- Rekap: pemeriksaan ulang canManage() dan scope QueryUtils saat membuka/menyimpan. Nominal kosong menjadi null sesuai kontrak lama, nominal invalid ditolak. Perubahan nominal mempertahankan lifecycle tanggal otomatis; perubahan catatan saja tidak mengisi tanggal. Tanggal yang sudah ada dipertahankan kecuali nominal dikosongkan. Guest dan role aktif non-keuangan ditolak pada handler.
- Event: before hook EditAction memeriksa autentikasi, me-refresh owner/record, menjalankan isReadOnly() terkini dan memeriksa record melalui relasi owner. Record dari owner lain dan guest ditolak sebelum update.
- Realisasi: guard LPJ dipertahankan. Ada perbedaan lama antara kolom inline (mengunci nominal terkait pencairan) dan modal Edit (tetap mengizinkan perubahan). Pengguna secara eksplisit memilih **Pertahankan izin modal Edit yang sudah ada**. Karena itu Q1/Q2/Q3/harga satuan tetap editable di modal untuk record terkait pencairan selama pengguna berhak dan fase LPJ mengizinkan; tidak ditambahkan kunci pencairan baru pada modal.
- Rundown: updateLinimasa() tetap dijalankan setelah save. Tanggal yang sengaja dikosongkan di modal tetap null; autoFillAktualTanggalIfEmpty() hanya dijalankan ketika payload tidak membawa aktual_tanggal. Checkbox materi di tabel dipertahankan. Hydration tanggal/jam berdasarkan target pada form lama tidak diubah.
- Formula total tetap pada hook model: realisasi = Q1 × Q2 × Q3 × harga; penggunaan = kuantitas × frekuensi × volume × harga. Tidak ada fallback finansial baru.
- Form harga satuan diberi rules nullable/numeric eksplisit agar teks invalid ditolak sebelum moneyInput() melakukan dehidrasi. Test menjalankan getState() pada field produksi untuk nominal invalid dan nominal berformat ribuan/lima desimal. Nominal kosong tetap mengikuti kontrak nullable lama.

## Verifikasi schema

Query baru dibatasi pada primary key dan relasi owner yang sudah didefinisikan model. FK diverifikasi terhadap migration asli beserta perubahan lanjutannya:

- Realisasi: create_realisasi_anggarans (2025-11-10), penghapusan id_program_kerja (2025-11-14), penggantian id_bulan_pelaporan_lpj menjadi id_tgl_frekuensi (2026-06-23), penambahan id_pencairan_anggaran (2026-07-27), monetary decimal 18,5 (2026-09-28).
- Penggunaan: migration 2026_06_26_105211, kolom id_tanggal_frekuensi_pelaksanaan_project dan kolom perhitungan fisik.
- Rundown: migration 2026_05_04_013821/013824, execution fields 2026-06-22 dan aktual_tanggal 2026-07-15; relasi HasManyThrough memakai id_tgl_frekuensi dan id_tanggal_rundown_persiapan.
- Rekap: migration 2026_06_04_074500, dibayarkan/tanggal_dibayarkan/catatan/id_organization.

Fixture optimization test diperbaiki dari nama tabel approval_lpjs dan linimasa_event_frekuensi menjadi nama fisik approval_lpj dan linimasa_event_frekuensis. Kolom id_pencairan_anggaran serta komponen hitung penggunaan yang diperlukan ditambahkan sesuai migration. Fixture menggunakan SQLite dan tidak membuktikan presisi/constraint identik dengan MySQL.

## Hulu ke hilir

Input berubah menjadi modal; penyimpanan tetap melalui EditAction/model update, sehingga perhitungan, status pembayaran, cache model dan pembaca laporan memakai kolom tersimpan yang sama. Tidak ada perubahan query dokumen atau filter cetak/ekspor. Pengujian menghitung total setelah save modal dan memeriksa linimasa aktual. Regresi CetakProgramKerja mencakup PDF fase persiapan/pelaporan, Excel serta paritas filter web/PDF/Excel; pengujian LPJ helper tetap dijalankan.

## Hasil pengujian dan keterbatasan

- Baseline: **34 passed / 156 assertions**.
- Targeted modul dan kanal hilir awal: **56 passed / 308 assertions**, 54,46 detik.
- Regresi dengan seluruh tests/Feature/Tables: **601 passed / 3.722 assertions**, 428,38 detik. Setelah penambahan aturan validasi harga, targeted modul dan full suite diulang pada versi akhir.
- Targeted setelah validasi harga: **56 passed / 314 assertions**, termasuk PDF/Excel. Setelah keputusan izin modal pencairan dan penguatan assertion perubahan nilai per kolom, dua file test terakhir lulus **19 test / 134 assertion** (17,88 detik). Test membuktikan nilai berubah dari kondisi awal berbeda, catatan tersimpan pada record tujuan dan record lain tidak ikut berubah.
- Run full suite sementara dihentikan saat validasi/test dan keputusan pengguna masih disesuaikan; hanya hasil full suite versi akhir yang digunakan sebagai dasar commit.
- Pengujian baru menjalankan kode aplikasi dengan mass assignment aktif dan memulihkan state sebelumnya setelah test.
- Test mencakup state modal rekap A/B, validasi nominal, role berubah, tanggal otomatis dan catatan-only; save event, total model, linimasa; guard guest/cross-owner; edit nominal item terkait pencairan yang tetap diizinkan, dan penolakan setelah LPJ terkunci. Field form harga satuan dievaluasi lewat validasi/dehidrasi nyata.
- Verifikasi visual browser belum dilakukan karena alat computer-use sebelumnya memblokir Firefox pada Windows. Tidak ada klaim bahwa semua modal telah diperiksa secara visual. Eksekusi query dan test menggunakan SQLite; database MySQL berjalan tidak diinspeksi atau diubah.

- Targeted akhir rundown: **10 passed / 52 assertions**, 8,86 detik; termasuk tanggal aktual yang sengaja dikosongkan.

- Full suite versi akhir: **1.711 passed / 10.020 assertions**, 1.492,83 detik, exit code 0.
- Pemeriksaan tautan lokal dokumentasi dan git diff --check lulus.
