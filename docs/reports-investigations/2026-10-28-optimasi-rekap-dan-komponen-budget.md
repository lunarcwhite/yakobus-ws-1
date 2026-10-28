# Optimasi rekap dan kejelasan komponen budget

## Masalah dan perubahan

Rekap Program Kerja menghitung fase per event berulang untuk BOS, non-BOS, total terpilih dan rekonsiliasi. Tampilan total juga belum memberikan pemisahan langsung nota LPJ, honor dan pengajuan non-Cash yang belum dibayar.

Implementasi:

- `RekapBudgetSummary` mengambil agregat seluruh event terpilih sekaligus, dengan ACL tambahan. Tidak menggunakan cache nilai lintas request atau atribut model sementara.
- Query batch memakai subquery bisnis yang sudah ada. Opsi eksplisit `includeUnlinked` mempertahankan kontrak scalar cetak untuk seluruh sumber; default helper yang dipakai monitoring/modal/approval tidak berubah.
- `phaseBreakdown` menjadi sumber komponen rekap HTML, PDF, Excel. Filter tahun/unit/sumber/kategori/status/approval/hanya beranggaran/selisih ditulis di ringkasan. Label Reporting menyebut honor dan realisasi LPJ.
- Modal Monitoring menampilkan ringkasan jenis transaksi sebelum rincian per frekuensi; payload yang sama digunakan PDF/Excel modal.
- `BudgetAmount::sum` memakai penjumlahan terkompensasi tanpa pembulatan per transaksi. Nilai nonnumerik/nonfinite ditolak. Subtotal ketiga kanal rekap menggunakan subtotal controller.

Tidak ada perubahan status approval, record transaksi, formula pembayaran sebagian atau keputusan penerima transport honor ekskur. Rekap investasi dan modal approval lama tidak dialihkan ke service cetak ini.

## Hulu ke hilir dan schema

Input filter/request → query project/event yang sudah terotorisasi → agregat batch → subtotal project/komponen/rekonsiliasi → preview HTML, PDF dan Excel. Modal Monitoring → rincian terfilter → ringkasan per jenis dan per frekuensi → HTML/PDF/Excel modal.

Verifikasi schema memakai migration, termasuk `2026_05_06_113135_create_rincian_item_pencairan_anggarans_table`, `2026_06_02_112500_add_id_anggaran_program_kerja_to_rincian_honor_table`, migration realisasi beserta perubahan lanjutannya, dan inspeksi kolom/FK aktual dari audit sebelumnya. Nama relasi frekuensi tetap `id_tgl_frekuensi` pada pengajuan/realisasi/approval LPJ. Tidak ada migration aplikasi baru.

Fixture CetakProgramKerja dilengkapi tabel `rincian_honor`, kolom item RAB dan tautan RAB realisasi yang memang tersedia di schema produksi. Query batch mengevaluasi referensi tersebut meskipun tabel kosong; sebelumnya helper scalar melewati bagian honor bila tabel tidak dibuat. Assertion nominal lama dipertahankan.

## Pengukuran database lokal aktual

Request Reporting: tahun 2026/2027, seluruh unit, project approved PLH, semua sumber/kategori, approval Preparation/Reporting aktif; 185 project. Dua proses PHP terpisah memakai cache/session array dan transaksi read-only yang di-rollback.

| Ukuran | Sebelum | Sesudah |
| --- | ---: | ---: |
| Query | 9.820 | 71 |
| Waktu SQL | 18.372 ms | 2.877 ms |
| Durasi request controller | 25,83 detik | 4,60 detik |
| Subtotal project | 449.654.541,99978 | 449.654.541,99978 |
| Honor terpusat | 53.225.000 | 53.225.000 |

Penurunan query sekitar 99,3%, durasi sekitar 82,2%. Ini satu pasang pengukuran lokal, bukan jaminan durasi produksi dan tidak mencakup waktu rendering PDF. Infrastruktur/database load/cache dapat memengaruhi waktu.

[Bukti terstruktur pengukuran dan matriks](2026-10-28-bukti-optimasi-rekap-budget.json) menyimpan hasil sebelum/sesudah, komponen, perbandingan tiap filter dan jumlah baris ekspor.

## Verifikasi

- Baseline: 41 test, 287 assertion lulus.
- Regresi lintas menu: 119 test, 887 assertion lulus sebelum pemeriksaan final.
- Test baru membandingkan batch dengan scalar untuk empat fase, tiga pilihan sumber dan dua pilihan approval; mengunci nominal kasus 7 KAIH, pembayaran Cash sebagian/non-Cash belum dibayar, akses unit, pembacaan terbaru setelah mutasi, query yang tidak bertambah per event, dan tipe numerik sel Excel.
- Benturan honor ekskur diperiksa melalui test dengan hasil aritmetika eksplisit: dua fee Rp150.000, transport sekali Rp60.000, total Rp360.000; alokasi SD Rp210.000 dan SMP Rp150.000.
- Audit ulang database aktual: 12 kombinasi filter cocok; nol selisih project/event, 66 sel LPJ dan 481 pemeriksaan nominal keuangan cocok; 185 baris project Excel per fase cocok.
- PDF final Preparation/Reporting masing-masing 14 halaman. Teks dan raster halaman ringkasan komponen ditinjau: kolom nominal terbaca, total utuh dan tidak ada tumpang tindih pada bagian baru. Pengujian dokumen tidak menggantikan verifikasi browser.
- File Excel final dibuka ulang: seluruh komponen Preparation D214:D219 dan Reporting D214:D218 bertipe numerik dan cocok dengan payload controller; penjumlahan komponen sama dengan total fase.
- Targeted final: 121 test, 891 assertion lulus. Full suite: **1.837 test, 10.822 assertion lulus**, durasi 1.787,10 detik; nol failure/error.
- Pemeriksaan tambahan hasil filter kosong dan endpoint anti-IDOR: 38 test, 208 assertion lulus. Pilihan event kosong yang valid tidak menjalankan query agregat; fase tidak dikenal tetap ditolak.

Artefak lokal berada di `storage/framework/testing/`: `budget-improvements-before.json`, `budget-improvements-after.json`, log baseline/targeted/full, serta folder `budget-improvements-proof` berisi hasil matriks, trace, komponen dan HTML/PDF/XLSX.

## Batas dan temuan lain

Computer Use menghentikan pemeriksaan karena URL browser Windows tidak dapat dipastikan oleh kontrol keamanan. Tidak ada upaya melewati pembatas tersebut. Browser interaktif, tema gelap dan ukuran layar sempit belum dapat diverifikasi manual; pengujian closure/modal serta render dokumen tetap dijalankan.

Ada perbedaan kontrak lama untuk pengajuan/honor tanpa tautan RAB: scalar cetak seluruh sumber dapat memasukkannya, sedangkan subquery Monitoring default mensyaratkan tautan RAB. Optimasi mempertahankan kontrak masing-masing dan menambahkan test eksplisit; dataset audit aktual tidak menunjukkan selisih. Menyamakan kontrak untuk data seperti ini membutuhkan keputusan tentang pengelompokan sumber, sehingga tidak dilakukan dengan fallback sumber sepihak.

Perubahan lain yang sudah berada di working tree pengguna tidak termasuk cakupan commit pekerjaan ini.

Pemeriksaan akhir dokumentasi, tautan baru, JSON bukti dan whitespace Git dilakukan sebelum commit.
