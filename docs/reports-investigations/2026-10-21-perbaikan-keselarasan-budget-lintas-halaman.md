# Keselarasan anggaran lintas halaman dan keluaran

## 1. Metadata

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Pemicu: keluhan total Budget Project berbeda dari RKT/dashboard/cetak, disertai screenshot Rp5.203.909.940.
- Keputusan pengguna: SPP = seluruh anggaran non-BOS; irisan BOS/investasi harus dihitung satu kali.
- Cakupan: RKT, Budget Project, antrean approval, Dashboard Budget, detail, Design Project, cetak normal/investasi, PDF dan Excel.
- Status: selesai; full suite 1.144 test dan 6.276 assertion lulus.

## 2. Ringkasan eksekutif

Ketidakkonsistenan tidak hanya berasal dari filter. Budget Project sebelumnya menampilkan total Planning non-BOS/non-investasi sementara nominal per baris mencakup seluruh sumber; totalnya tidak mengikuti pencarian tabel dan memakai cache. Ringkasan dua antrean approval juga memakai total yang lebih luas daripada daftar project. RKT sudah memakai Design, sehingga total berlabel Budget di halaman berbeda memang memiliki makna berbeda.

Ringkasan bersama sekarang menjelaskan Design dan Planning dengan empat bagian sumber/kategori yang tidak beririsan. Setiap halaman menjelaskan cakupannya. Ditemukan pula perbedaan ketika snapshot hanya tersedia untuk BOS atau non-BOS; jalur hitung dan detail kini konsisten per kelompok sumber. Tidak ada mutasi transaksi atau klaim angka screenshot telah direproduksi pada database produksi.

## 3. Entitas dan sumber angka

- `program_kerja`: tahun, unit, status approval dan identitas project.
- `tanggal_pelaksanaan_kegiatan`: event sumber anggaran.
- `anggaran_program_kerja`: nominal Planning aktif.
- `update_anggaran_program_kerja`: snapshot Design beserta kategori/sumber awal; pos yang dihapus saat Planning tetap bagian Design.
- `sumber_danas.slug=bos`: BOS; selain itu, termasuk null, adalah SPP/non-BOS sesuai keputusan pengguna.
- `program_kerja_investasis.id_program_kerja`: klasifikasi investasi. Duplikasi relasi kategori tidak boleh menggandakan uang.

Tidak ada ID project/unit produksi yang diterima. Fixture mencakup BOS pada investasi, sumber null/non-SPP, snapshot parsial, pos Design terhapus, status proposal, filter/pencarian kosong dan tahun berbeda.

## 4. Kronologi dan audit trail

1. Audit awal menyimpulkan perbaikan nomor 2 terpisah; Approved Planning telah memakai persetujuan proposal.
2. Pengguna menegaskan definisi SPP dan meminta penelusuran halaman Budget Project beserta penanganan hitung ganda.
3. Baseline terkait: 46 test, 353 assertion lulus. Test dijalankan di luar sandbox karena keterbatasan akses runtime sebelumnya.
4. Penelusuran menemukan cakupan total/header, snapshot parsial, dan cabang bawaan cetak investasi yang hanya mengenali sumber SPP tertentu.
5. Perbaikan kode dan regression test dilakukan; tidak membaca activity log atau mengubah data produksi.

## 5. Akar masalah dan tindakan

| Masalah | Tindakan |
|---|---|
| Header Budget Project berbeda cakupan dengan baris | Ringkasan Design dan Planning semua sumber dari hasil filter/pencarian tabel; hapus cache total lintas seleksi |
| Header approval tidak mengikuti antrean | Closure memakai query tabel yang sudah difilter dan dibatasi akses |
| BOS dan investasi dianggap tiga komponen yang bisa dijumlahkan | Matriks non-investasi/investasi × non-BOS/BOS; total hanya empat sel |
| Irisan BOS-investasi sulit dipilih | Tambah `only_bos_investasi`; label dua pilihan lama menjelaskan eksklusi yang memang sudah berlaku |
| Snapshot parsial membuat Design semua sumber berbeda dari penjumlahan sumber | Calculator dan SQL menjumlahkan BOS + non-BOS; BudgetStat membaca sumber Design mandiri, terpisah dari baris Planning |
| Mengikuti relasi baris aktif dapat mengubah kategori/sumber Design atau menggandakan Planning | Hapus join snapshot pada query Planning; snapshot diproses sebagai dataset Design mandiri |
| Detail Design Project memakai snapshot seluruh event sekaligus | BudgetItemCounter mengikuti kelompok sumber BOS/non-BOS yang sama |
| Cetak investasi bawaan melewatkan donasi dari kolom non-BOS | Cabang bawaan memakai calculator Planning dan membagi semua sumber menjadi BOS/non-BOS |
| Excel investasi gagal dibuka oleh parser HTML saat benar-benar diekspor | Escape ampersand pada keterangan menjadi entity HTML yang valid; endpoint Excel nyata diuji |
| Global scope kategori investasi mengganggu filter tahun historis | Filter kategori memakai keberadaan relasi investasi dengan cakupan tahun ditentukan project luar |
| Fase `all` sebenarnya menghitung Planning | Alias lama diterima dan dinormalisasi menjadi label Planning |
| Selisih satu sen akibat tampilan | Browser/PDF menjelaskan selisih pembulatan empat sel; Excel tetap menyimpan nilai asli |

## 6. Kanal hilir

- [BudgetReconciliation](../../app/Utils/Budget/BudgetReconciliation.php), [BudgetStat](../../app/Utils/Budget/BudgetStat.php), [calculator](../../app/Utils/Budget/BudgetPhaseCalculator.php), [detail Design Project](../../app/Utils/Budget/BudgetItemCounter.php).
- RKT Project, Budget Project, dua antrean approval, Dashboard Budget dan modal Design/Planning memakai dataset yang sesuai konteks halaman.
- [Rekap normal](../../app/Http/Controllers/Cetak/CetakProgramKerjaController.php) mengirim satu matriks ke web/PDF/Excel; nominal tetap mengikuti fase terpilih.
- [Cetak investasi](../../app/Http/Controllers/Cetak/CetakProgramKerjaInvestasi.php) mengisi total dan kedua sumber dari calculator, termasuk pada fase bawaan.
- Cetak detail Project tetap memakai Planning; judul dan format nominal diperjelas agar tidak dianggap Design.

Tidak ada endpoint baru, migration, perubahan saldo produksi, atau penghapusan snapshot. Nominal yang tidak terikat event tetap perlu ditangani sesuai kontrak detail Project; audit ini tidak membuktikan keberadaan pos semacam itu pada produksi. Perbandingan header tetap memerlukan fase, tahun, unit, status, serta cakupan sumber/kategori yang sama.

## 7. Verifikasi

- Baseline: 46 test, 353 assertion lulus.
- Regression empat bagian dan closure empat halaman: 2 test, 75 assertion lulus sebelum penambahan skenario lanjutan.
- Cetak normal dan unit rekonsiliasi: 12 test, 59 assertion lulus pada iterasi awal.
- XLSX nyata dibaca kembali untuk memeriksa BOS-investasi, total Design dan Planning numerik.
- PDF nyata dihasilkan, dua halaman dirender ke PNG dan diperiksa: nominal, empat bagian, total, unit dan tanda tangan terbaca tanpa overlap. Poppler mengeluarkan peringatan font Symbol/ArialUnicode; render tetap berhasil. Ekstraktor teks bawaan Laragon gagal karena DLL, sehingga verifikasi nominal menggunakan data view/XLSX dan inspeksi render PDF.
- Targeted cetak normal/investasi, anti-IDOR dan detail Design setelah koreksi fixture: **25 test, 247 assertion lulus**, 30,71 detik. Endpoint PDF dan Excel investasi diuji dengan sumber Donasi, BOS dan tahun historis.
- Targeted matriks/closure setelah fixture label sumber diperjelas: **2 test, 75 assertion lulus**, 9,66 detik.
- **Full suite:** `php artisan test --parallel --processes=4 --compact` — **1.144 test, 6.276 assertion, 0 failure/error**, exit 0, 309,87 detik. Log lokal: `storage/framework/testing/reconciliation-full-suite.log` (tidak di-commit).
- Iterasi targeted sempat gagal karena fixture belum menyediakan tabel/kolom fisik yang kini dibaca (`sumber_danas`, `sumber_dana`, `program_kerja_investasis`). Fixture dilengkapi sesuai migration; assert bisnis tidak dilonggarkan. Ekspor investasi nyata juga mengungkap entity ampersand HTML yang tidak valid dan diperbaiki pada template.
- PDF terbaru juga diekstrak dengan `pypdf`: subtotal Design Rp4.006,17, Planning Rp3.756,17 dan keterangan selisih pembulatan Rp0,01 terbukti muncul. Render terakhir halaman rincian diperiksa ulang setelah penambahan keterangan tersebut.
- Dua template PDF detail Project dirender memakai data contoh tanpa transaksi produksi; label Planning dan nominal Rp1.000,12 terbaca. Template gabungan masih memakai pemisah halaman per unit bawaan, termasuk halaman kosong tambahan pada contoh satu unit; perombakan paginasi template gabungan tidak termasuk perbaikan angka ini.
- Sintaks PHP, tautan lokal laporan dan `git diff --check` lulus. Tidak ada klaim pengujian browser interaktif atau MySQL produksi.

Schema diverifikasi melalui migration pembentuk project/event/anggaran, kolom dan FK event pada Januari 2026, sumber dana Maret 2026, snapshot April 2026 beserta rename `id_tgl_event`, dan kategori investasi April 2026. Ini bukti repository, bukan inspeksi schema produksi.
