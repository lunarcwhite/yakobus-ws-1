# Pembuktian rekonsiliasi budget lintas menu

Tanggal audit: 28 Oktober 2026. Audit menggunakan database lokal aktual, bukan fixture. Tidak ada perubahan kode aplikasi atau data bisnis.

## Kesimpulan dan kontrak perbandingan

Kesamaan terbukti untuk nominal dan cakupan record yang disamakan pada skenario audit. Total Reporting bukan hanya kolom LPJ: ada honor event, ekstrakurikuler, serta honor terpusat. Preparation menggabungkan Cash yang telah diambil, rincian pengajuan non-Cash dan honor; total ini tidak identik dengan seluruh dana yang telah dibayarkan.

Filter utama: tahun pelajaran ID 1 (2026/2027), seluruh unit, project approved PLH, hanya yang memiliki anggaran, strict planning nonaktif, peran aktif SUPER_ADMIN. Matriks audit mencakup dua fase (Preparation/Reporting), tiga pilihan sumber (`show_all`, `exclude_all`, `only_bos`) dan dua pilihan approval (aktif/nonaktif): 12 kombinasi. `exclude_all` mengikuti kontrak aplikasi, yaitu mengecualikan BOS dan investasi.

Transaksi database menggunakan `SET TRANSACTION READ ONLY`, cache/session array dan rollback dalam `finally`. Kolom serta FK diperiksa melalui schema database. Dataset dasar: 300 project aktif/tidak dihapus, 616 event, 17.562 frekuensi, 482 realisasi, 246 pengajuan pencairan, 124 baris pengambilan, 95 baris pembayaran transfer, 83 pengajuan honor event dan 366 pengajuan honor terpusat. Filter utama menghasilkan 185 project dan 375 event.

## Bukti nominal utama

Semua angka berikut memakai filter approval aktif dan seluruh sumber. Angka ditampilkan dibulatkan ke Rupiah seperti PDF.

| Komponen | Perhitungan sumber | Rekap HTML | PDF | Excel |
| --- | ---: | ---: | ---: | ---: |
| Preparation subtotal project | 1.150.671.926 | 1.150.671.926 | 1.150.671.926 | 1.150.671.926 |
| Honor terpusat Preparation | 53.225.000 | 53.225.000 | 53.225.000 | 53.225.000 |
| Total Preparation | 1.203.896.926 | 1.203.896.926 | 1.203.896.926 | 1.203.896.926 |
| Reporting subtotal project | 449.654.542 | 449.654.542 | 449.654.542 | 449.654.542 |
| Honor terpusat Reporting | 53.225.000 | 53.225.000 | 53.225.000 | 53.225.000 |
| Total Reporting | 502.879.542 | 502.879.542 | 502.879.542 | 502.879.542 |

Excel dibuat melalui controller asli, dibuka kembali dengan PhpSpreadsheet dan diperiksa per project (185 baris untuk masing-masing fase), termasuk tipe sel nominal numerik. Subtotal berada di D192 dan total di D194. PDF asli masing-masing 13 halaman; teks diperiksa dan halaman 12 yang memuat total dirasterisasi serta ditinjau visual. Rekap HTML menggunakan data view controller asli.

Monitoring Budget berisi event, sehingga total event-only adalah Preparation Rp970.621.926 dan Reporting Rp269.604.542. Tambahkan honor ekskur terselesaikan Rp180.050.000 untuk mencapai subtotal project, lalu honor terpusat Rp53.225.000 untuk mencapai total rekap dan scorecard. Membandingkan total event-only langsung dengan grand total menghasilkan selisih cakupan yang sah.

Preparation dapat direkonsiliasi menjadi Cash diambil Rp414.995.504 + pengajuan non-Cash Rp544.106.422 + honor event Rp11.520.000 + ekskur Rp180.050.000 + honor terpusat Rp53.225.000 = Rp1.203.896.926. Transfer yang sudah memiliki tanggal pembayaran hanya Rp502.146.422; nilainya memang berbeda dari seluruh pengajuan non-Cash.

## Pemeriksaan menu aktual

Hasil grand total matriks (sumber, rekap dan scorecard cocok dalam toleransi):

| Filter sumber | Approval | Preparation | Reporting |
| --- | --- | ---: | ---: |
| Semua | Aktif | 1.203.896.926 | 502.879.542 |
| Semua | Nonaktif | 1.211.876.926 | 928.452.797 |
| Tanpa BOS/investasi | Aktif | 1.148.503.496 | 500.898.112 |
| Tanpa BOS/investasi | Nonaktif | 1.156.483.496 | 904.733.867 |
| Hanya BOS non-investasi | Aktif | 54.497.500 | 1.085.500 |
| Hanya BOS non-investasi | Nonaktif | 54.497.500 | 22.823.000 |

Audit menjalankan `getState()` pada kolom tabel asli dengan model database aktual, bukan membuat ulang formatter menu:

| Menu | Kolom/kontrol yang diperiksa | Hasil |
| --- | --- | --- |
| Approval LPJ | `total_lpj` per frekuensi, dibandingkan penjumlahan `realisasi_anggarans.total` | 66 sel, tidak ada selisih |
| Pengajuan pencairan | `total_pencairan`, kecuali Draft yang disembunyikan query menu | Termasuk 481 pemeriksaan nominal keuangan, tidak ada selisih |
| Pengambilan Dana | `pengajuan_anggaran_diambil_sum_jumlah_anggaran_yang_diambil` untuk Cash approved Finance | Termasuk pemeriksaan nominal di atas, tidak ada selisih |
| Transfer Pengajuan | `total_pencairan` untuk non-Cash approved Finance | Termasuk pemeriksaan nominal di atas, tidak ada selisih |
| Transfer Pengajuan | keberadaan tanggal pada `ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer.tanggal_pembayaran` | 96 pengajuan cocok; 95 bertanggal, pengajuan #97 belum bertanggal |

Angka di Approval LPJ baru boleh dibandingkan dengan komponen realisasi Reporting pada cakupan frekuensi dan status yang sama. Approval Reporting menggunakan status LPJ 1, 8, 12. Pengajuan/transfer mempunyai status dan cakupan pembayaran sendiri. Pilihan approval nonaktif pada rekap tidak otomatis sama dengan tab menu yang sedang aktif.

## Bukti kasus 7 KAIH

Event #706, project #347: **7 KAIH: Pemberian Makan Gizi Seimbang**.

| Frekuensi | Sumber LPJ | Nominal | Status LPJ | Masuk Approved Reporting |
| --- | --- | ---: | ---: | --- |
| #35966, 31 Agustus 2026 | realisasi #339 = 198.000; #340 = 787.500; #341 = 100.000 | 1.085.500 | 12 | Ya |
| #35967, 28 September 2026 | realisasi #499 = 33.000; #500 = 945.000; #501 = 200.000 | 1.178.000 | 6 | Tidak |

Dengan Approved Reporting aktif, angka yang benar adalah **Rp1.085.500**. Jika dinonaktifkan, kedua frekuensi menjadi **Rp2.263.500**. Perbedaan tersebut adalah filter approval, bukan dua nilai untuk transaksi yang sama.

Preparation event ini: pengajuan Cash #58/frekuensi #35966 sebesar Rp1.277.500, #291/#35967 Rp1.260.000, #292/#35968 Rp1.400.000; ketiganya approved Finance dan sudah diambil penuh. Total **Rp3.937.500**. Pengajuan #287/#35969 Rp1.295.000 berstatus ditolak (3), belum diambil, tidak menambah Preparation.

## Metode, bukti dan batas klaim

Sumber Cash, non-Cash, LPJ, honor event dan honor terpusat dihitung dari tabel fisik lalu dibandingkan dengan controller cetak, query Monitoring Budget dan scorecard. Perhitungan honor ekskur tetap menggunakan resolver bisnis `BudgetStat::getResolvedHonorEkskurs`; audit ini membuktikan konsistensi pemakaian resolver, bukan pengujian independen algoritme benturan jadwal/transport honor ekskur.

Toleransi pembandingan mentah 0,0001 Rupiah untuk float. Contoh scorecard Preparation mentah 1.203.896.925,9999998 vs sumber 1.203.896.926; keduanya sama pada penyajian Rupiah. Reporting mentah 502.879.541,99978, ditampilkan 502.879.542. Audit tidak menyatakan bit float identik.

Artefak lokal di `storage/framework/testing/budget-cross-menu-proof/`: `proof.json` (hasil matriks akhir), `menu-proof.json` (snapshot pemeriksaan kolom), `cases.json`, trace CSV, `transfer-date-checks.json`, `xlsx-totals.json`, `preparation.html/pdf/xlsx`, `reporting.html/pdf/xlsx`, teks PDF dan raster halaman total. Artefak runtime diabaikan Git; [ringkasan bukti JSON](2026-10-28-bukti-rekonsiliasi-budget.json) disimpan bersama laporan ini. Hasil akhir: 12 kombinasi cocok, nol selisih project/event/kolom menu, nol anomali header-rincian/FK pada pemeriksaan yang dijalankan. Tanggal transfer diperiksa pada snapshot terpisah yang dekat waktunya dengan audit matriks.

Audit memanggil komponen/controller aktual secara programatis. Browser interaktif, seluruh kombinasi filter unit/tahun lain, dan seluruh tab/pagination tidak diperiksa manual. PDF/Excel dibuktikan pada skenario seluruh sumber dengan approval aktif; matriks 12 kombinasi memeriksa data controller, monitoring dan scorecard. Tidak ada klaim bahwa semua kemungkinan filter aplikasi sudah dibuktikan.

Audit ini tidak mengubah perilaku aplikasi, sehingga suite aplikasi tidak dijalankan ulang. Validasi audit mencakup hasil perbandingan nyata, PDF/Excel, pemeriksaan tautan dokumentasi dan `git diff --check`.
