# Penyelesaian keputusan warna dan ikon Pola 3

## 1. Metadata

- Tanggal: 20 Oktober 2026 (Asia/Jakarta).
- Pemicu: pengguna menyetujui dua usulan lanjutan: warna oranye/warning untuk penambahan anggaran, serta ikon informasi disertai Belum terdata untuk data perencanaan yang belum terisi.
- Acuan awal: commit `06f686de`, branch `dev`; working tree bersih sebelum perubahan.
- Status: implementasi selesai; targeted test dan full suite final lulus.
- Acuan: [audit Pola 3](2026-10-20-laporan-audit-pola-3-istilah-visual.md) dan [perbaikan istilah sebelumnya](2026-10-20-perbaikan-pola-3-istilah.md).

## 2. Ringkasan eksekutif

Penambahan pagu kini menggunakan warna warning pada kartu evaluasi kuartal, matriks per unit, selisih nominal positif, dan badge rincian. Keterangan kartu menjelaskan **Planning lebih besar dari Design**. Warna tersebut menandai perubahan untuk diperhatikan, tanpa menambahkan aturan bahwa setiap penambahan merupakan pelanggaran.

Status keterisian pada perencanaan utama dan periode berulang memakai ikon informasi ketika data belum ada. Teks Belum terdata dan ikon centang pada data terisi tetap tersedia. Ikon penolakan, keterlambatan, hapus, dan aturan submit tidak diubah. Sisa Pola 2 tetap di luar pekerjaan ini.

## 3. Entitas dan jalur terdampak

| Jalur | Perubahan |
|---|---|
| [Dashboard evaluasi kuartal](../../resources/views/filament/pages/evaluasi-kuartal/dashboard-evaluasi-kuartal.blade.php) | Baris Menambah Anggaran dan kolom Tambah bernilai positif menjadi warning; label Planning > Design dan tooltip eksplisit. |
| [Helper evaluasi](../../app/Utils/Evaluasi/EvaluasiKuartalHelper.php) → [modal rincian](../../resources/views/filament/pages/evaluasi-kuartal/detail-modal.blade.php) | `status_color` untuk jenis `increased` menjadi `warning`; selisih positif dan badge khusus memakai palet oranye. Formula, jumlah, filter dan kategori tetap. |
| [Perencanaan utama](../../app/Filament/Resources/TanggalPelaksanaanKegiatans/Pages/ViewTanggalPelaksanaanKegiatan.php) | Helper keterisian mengganti X dengan `heroicon-s-information-circle` untuk data kosong. Tab yang sebelumnya sudah memakai informasi dipertahankan. |
| [Perencanaan periode berulang](../../app/Filament/Resources/TanggalFrekuensiPelaksanaanProjects/Pages/ViewTanggalFrekuensiPelaksanaanProject.php) | Helper, ikon lima tab, dan lima empty state Panitia/Materi/SDM/Kebutuhan/Rundown memakai informasi saat kosong. Cabang terisi tetap centang. |

Tidak ada query, kolom, relasi, route, otorisasi, nilai status, atau data produksi yang diubah. Tidak ada migration baru. API dan dokumen cetak tidak menampilkan ikon keterisian ini; template cetak tidak diubah. Dashboard evaluasi menyediakan ekspor Excel, yang tetap diuji dengan keluaran file nyata.

## 4. Kronologi dan audit trail

1. Membaca persetujuan pengguna dan laporan Pola 3, memeriksa working tree serta sumber tampilan terbaru.
2. Baseline kelompok evaluasi, skema presentasi, dan gate perencanaan: **23 test, 157 assertion lulus**. Baseline akses perencanaan berulang: **6 test, 18 assertion lulus**.
3. Menelusuri penambahan pagu dari kartu ke matriks dan modal; menemukan modal sebelumnya memakai danger untuk kategori yang sama. Mengubah seluruh representasi penambahan pada jalur ini agar konsisten warning.
4. Mengganti ikon kosong pada kedua halaman tanpa mengubah ikon aksi/status lain.
5. Menjalankan targeted test, memeriksa fixture HTML terang/gelap melalui browser, dan menjalankan full suite final.

Tidak mengakses database atau activity log produksi. Contoh Design Rp100.000 → Planning Rp150.000 berasal dari fixture test, bukan transaksi pengguna.

## 5. Analisis dan keputusan implementasi

- Literal warna terpisah antara kartu, matriks, helper status dan modal menyebabkan jenis penambahan yang sama tampil biru/merah. Semua jalur tersebut sekarang warning.
- Warna khusus penambahan menggunakan CSS variables ter-scope: teks terang `#b45309`, teks gelap `#fbbf24`; badge modal memakai background sesuai tema. Kategori warning lainnya tidak direklasifikasi.
- Ikon X keterisian berada di helper utama dan closure tab/empty state berulang. Seluruh closure ikon yang berubah dieksekusi dalam test untuk kondisi kosong dan terisi. Query relation tetap sama; test skema menggunakan mock relation untuk count/exists, bukan klaim verifikasi SQL baru.
- Fixture tampilan anggaran memakai `Model::withoutEvents`, sehingga nominal fisik `total_budget_line` diberikan secara eksplisit. Kolom dibuktikan oleh migration penambahan pada April 2026 dan perubahan desimal `2026_09_28_121500_update_monetary_columns_to_decimal_18_5.php`. Tidak menambahkan kolom test fiktif atau mengubah perhitungan aplikasi agar fixture lolos.

## 6. Verifikasi

- Targeted final: **36 test, 222 assertion lulus**, mencakup feature evaluasi, unit helper evaluasi, skema presentasi, gate submit, dan akses perencanaan berulang. Log: `storage/framework/testing/pola3-visual/targeted.log`.
- Test skema memeriksa empat kombinasi helper utama/berulang dan kosong/terisi, serta menjalankan sepuluh closure ikon berulang pada kedua kondisi. Ikon centang dan label Belum terdata diperiksa.
- Feature test merender Livewire dengan pagu Design Rp100.000 dan Planning Rp150.000, memeriksa class warning kartu/matriks serta status modal. Ekspor `.xlsx` dibuka kembali dengan PhpSpreadsheet; sel J6 pada Rekapitulasi Per Unit tetap berisi satu event tambah pagu.
- Fixture HTML hasil render dibuka pada browser lokal untuk tema terang dan gelap. Computed color kartu/matriks terkonfirmasi `rgb(180, 83, 9)` dan `rgb(251, 191, 36)`; teks dapat membungkus tanpa menutupi angka. Ini inspeksi fixture dengan CSS komponen, bukan simulasi login dan seluruh interaksi panel produksi.
- Sintaks PHP pada tiga file aplikasi yang berubah dan `git diff --check` lulus.
- Full suite final `php artisan test --parallel --processes=4 --compact`: **1.094 test, 5.832 assertion lulus**, exit code 0, durasi 282,11 detik. Log: `storage/framework/testing/pola3-visual/full-suite-final.log`. ParaTest sudah tersedia; ini paralelisasi proses test, bukan delegasi agent. Run awal dihentikan saat penyesuaian kontras masih berlangsung, sehingga hanya run final setelah kode stabil yang dijadikan hasil regresi.
- Gangguan lingkungan: akses `vendor/autoload.php` sempat ditolak sandbox dan koneksi browser ke server preview sandbox timeout. Test/server preview dijalankan ulang di luar sandbox melalui izin yang tersedia. Tidak ada perubahan dependency untuk mengatasi hal tersebut.

## 7. Status tindak lanjut

Dua keputusan warna/ikon Pola 3 sudah disetujui dan diterapkan. Pernyataan menunggu keputusan pada laporan sebelumnya merupakan status historis yang digantikan laporan ini. Keluhan historis tanggal merah/akhir pekan dan Kabid Keu tetap memerlukan data kasus bila berulang; tidak ada klaim reproduksi produksi baru. Sisa definisi angka Pola 2 serta Panduan Persekolahan tetap terpisah.
