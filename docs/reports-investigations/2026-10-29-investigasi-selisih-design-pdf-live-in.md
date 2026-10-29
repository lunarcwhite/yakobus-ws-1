# Investigasi selisih Design dan PDF Live-in

## Metadata

- Tanggal audit: 2026-10-29 (Asia/Jakarta).
- Pemicu: pengguna melaporkan modal Design Rp181.099.500, tetapi PDF Rp191.093.000.
- Status: selesai; targeted test, full suite dan PDF event 70 terverifikasi.
- Modul: anggaran event, modal Design, cetak budget perencanaan.

## Ringkasan eksekutif

Modal dan PDF memakai himpunan baris berbeda. Modal membaca seluruh snapshot Design milik event. PDF mulai dari anggaran aktif, lalu mengganti nominal dengan snapshot hanya bila relasi snapshot tersedia. Akibatnya, tambahan Planning ikut tercetak dan snapshot yang tidak memiliki pasangan aktif tidak tercetak.

Total Design berdasarkan 28 snapshot adalah Rp181.099.500. Reproduksi perhitungan controller PDF menghasilkan Rp191.093.000, sama dengan gambar pengguna. Ini kesalahan pemilihan dataset cetak, bukan pembulatan atau penjumlahan footer.

## Identifikasi data

- Event ID 70: Live-in dan Pengabdian Masyarakat.
- Program kerja ID 67.
- Snapshot: `update_anggaran_program_kerja`, relasi event melalui `id_tgl_event`.
- Anggaran aktif: `anggaran_program_kerja`, relasi event melalui `id_tanggal_pelaksanaan_kegiatan`.
- Snapshot ke anggaran aktif: `id_anggaran_program_kerja`; model aktif memakai relasi `hasOne`.
- Ditemukan 28 snapshot dan 19 baris aktif (17 berpasangan dengan snapshot, dua tanpa snapshot).

| Komponen rekonsiliasi | Nilai |
|---|---:|
| Seluruh snapshot Design | Rp181.099.500 |
| Snapshot tidak ikut PDF: ID 897–907, 11 baris obat/perlengkapan P3K | -Rp461.500 |
| Tambahan Planning ID 9267: Box container untuk simpan HP | +Rp455.000 |
| Tambahan Planning ID 9268: Bus medium stasiun-paroki-stasiun | +Rp10.000.000 |
| Total jalur PDF saat ini | Rp191.093.000 |
| Selisih terhadap Design | Rp9.993.500 |

Sebelas snapshot tersebut mempunyai `id_anggaran_program_kerja = null`. Audit ini tidak menyimpulkan penyebab historis putusnya pasangan tersebut.

## Kronologi dan batas forensik

Timestamp record menunjukkan snapshot ID 897–907 dibuat pada 24 September 2026 pukul 14.40.56 WIB. Tambahan Planning ID 9267 dibuat 27 Oktober 2026 pukul 16.12.20 WIB dan ID 9268 pukul 16.29.45 WIB. Timestamp ini berasal dari record database, bukan audit aktivitas. Pelaku dan riwayat mutasi `activity_log` belum diperiksa; tidak ada kesimpulan tentang siapa yang mengubah data atau kapan pasangan snapshot menjadi null.

## Analisis akar masalah

1. [EventBudgetDetailsHelper](../../app/Utils/Event/EventBudgetDetailsHelper.php), `getDesignBudgetDetailsSchema()`, mengambil seluruh `updateAnggaranProgramKerja()` ketika snapshot tersedia. Total menjumlahkan `total_budget_line` seluruh snapshot.
2. Tombol cetak meneruskan `projectId=67`, `eventId=70`, dan `phase=design` ke route `submit.perencanaan.budget`.
3. [SubmitPerencanaanProjectController](../../app/Http/Controllers/Web/SubmitPerencanaanProjectController.php), `submitPerencanaanBudget()`, selalu mengambil anggaran aktif. Pada `phase=design`, controller hanya menyalin nilai snapshot ke baris aktif yang memiliki pasangan. Baris Planning tanpa snapshot tetap masuk; snapshot tanpa baris aktif tidak pernah masuk.
4. [Template PDF](../../resources/views/perencanaan-project/submit-budget.blade.php) menjumlahkan koleksi hasil controller menjadi `$grandTotal`. Selisih sudah terjadi sebelum rendering PDF.

## Solusi dan tindakan yang disarankan

Perbaikan pada `submitPerencanaanBudget()` mengambil seluruh relasi snapshot event untuk `phase=design` ketika snapshot tersedia. Seluruh atribut item, keterangan, satuan dan sumber dana kini berasal dari snapshot yang sama. Jika snapshot belum tersedia, pemilihan baris mengikuti kontrak modal yang sudah ada: anggaran aktif dengan `input_phase` null atau selain `Planning`. Ini mempertahankan perilaku modal yang sudah ada, bukan menambahkan kebijakan fallback baru. Cetak fase berjalan tetap menggunakan anggaran aktif. Data anggaran di database tidak diubah.

Regresi ditambahkan pada [UrlAntiIdorAccessTest](../../tests/Feature/Security/UrlAntiIdorAccessTest.php): snapshot tanpa pasangan aktif, tambahan Planning, snapshot event lain, metadata Design yang berbeda dari data aktif, kondisi belum ada snapshot, cetak Planning, penolakan lintas unit dan pasangan project/event yang salah. Test mengeksekusi controller melalui endpoint HTTP, membuat PDF nyata, memeriksa dataset/template yang dipakai PDF dan menjalankan konten modal Design.

## Hasil verifikasi

- Pembacaan database lokal melalui bootstrap Laravel berhasil setelah izin akses socket diberikan.
- Perhitungan read-only yang mengikuti controller mereproduksi Rp191.093.000; jumlah snapshot mereproduksi Rp181.099.500.
- Rekonsiliasi: Rp181.099.500 − Rp461.500 + Rp455.000 + Rp10.000.000 = Rp191.093.000.
- PDF tidak dirender ulang dan browser tidak dioperasikan; bukti visual berasal dari gambar pengguna, didukung reproduksi dataset database dan penelusuran template.
- Tidak menjalankan suite aplikasi karena perubahan hanya laporan dokumentasi. Pemeriksaan dokumentasi: tinjauan isi, tautan lokal, dan `git diff --check`.

### Verifikasi setelah perbaikan

- Baseline sebelum mengubah aplikasi: `php artisan test tests/Unit/Event/EventBudgetDetailsHelperLpjTest.php tests/Feature/Security/UrlAntiIdorAccessTest.php --compact` — 17 test, 202 assertion lulus.
- Targeted: `php artisan test tests/Feature/Security/UrlAntiIdorAccessTest.php tests/Unit/Event/EventBudgetDetailsHelperLpjTest.php --compact` — 21 test, 232 assertion lulus.
- Sebagian percobaan test di dalam sandbox tidak dapat membuka `vendor/autoload.php`; eksekusi di luar sandbox berhasil. Kegagalan awal fixture akibat schema minimal yang tidak lengkap telah diperbaiki dengan migration/kolom fisik terkait; tidak ada perubahan assertion untuk menyembunyikan kegagalan.
- Controller dijalankan terhadap event lokal ID 70 dengan konteks otorisasi Super Admin melalui bootstrap Laravel tanpa menulis data bisnis. Hasilnya 28 snapshot dengan total Rp181.099.500, lalu PDF nyata dibuat di `storage/framework/testing/design-pdf/live-in-design.pdf`.
- Ketiga halaman A4 landscape dirender menggunakan Poppler dan diperiksa visual. Baris P3K yang sebelumnya hilang muncul; total pada halaman terakhir Rp181.099.500; tabel, header berulang, nominal dan batas halaman terbaca. Poppler mengeluarkan peringatan font Symbol/ArialUnicode, tetapi hasil yang diperiksa tidak menunjukkan cacat visual terkait.
- Kanal terdampak: tautan modal Design (`phase=design`), modal Planning (`phase=planning`), dan Cetak Proposal tanpa parameter fase. Cabang anggaran aktif tetap dipertahankan; endpoint ini hanya mengeluarkan PDF, tidak memiliki kanal Excel/API tersendiri. Modal tidak diubah dan sudah dibandingkan dengan hasil cetak melalui test.
- Full suite: `php artisan test --compact` — 1.988 test, 12.900 assertion lulus, 0 failure/error, durasi 993,24 detik. Log di `storage/logs/design-pdf-full-suite.log`.
- Tidak menjalankan interaksi browser; verifikasi memakai endpoint HTTP pada test, controller lokal, template nyata dan render PDF.
