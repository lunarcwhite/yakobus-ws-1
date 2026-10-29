# Kejelasan scorecard Preparation dan pembayaran operasional

- Tanggal: 22 Oktober 2026
- Pemicu: judul scorecard belum membedakan pengajuan, pengambilan Cash dan transfer.
- Status: selesai dan terverifikasi melalui targeted test, full suite dan pemeriksaan ekspor.
- Modul: Dashboard Anggaran, rincian scorecard, rekap web/PDF/Excel.

## Ringkasan eksekutif

Preparation merupakan basis campuran: Cash mengikuti pengambilan proporsional, non-Cash mengikuti rincian pengajuan sesuai filter approval, dan honor mencakup pengajuan selain ditolak Finance. Karena itu total tidak dapat diartikan seluruhnya sebagai dana sudah dibayar. Judul diperjelas dan pembayaran operasional disajikan terpisah tanpa mengubah formula fase dan sisa budget.

Pengguna secara eksplisit memilih catatan pembayaran Finance sebagai dasar sudah ditransfer, tanpa kewajiban unggah bukti. Pengajuan honor tetap dinyatakan sebagai pengajuan.

## Entitas dan bukti schema

Tidak ada mutasi data pengguna atau ID transaksi produksi. Investigasi dilakukan pada kode dan fixture pengujian.

| Entitas | Bukti migration |
|---|---|
| Rincian item dan FK pengajuan/anggaran | `2026_05_06_113135_create_rincian_item_pencairan_anggarans_table.php` |
| Pengambilan Cash dan nominal | `2026_05_12_203209_update_relationship_in_pengajuan_anggaran_diambil_table.php`, `2026_05_15_190700_add_jumlah_anggaran_yang_diambil_to_pengajuan_anggaran_diambil_table.php`, `2026_06_03_121000_update_foreign_key_in_pengajuan_anggaran_diambil_table.php` |
| Transfer dan FK pencairan | `2025_11_17_033110_create_if_jenis_pengajuan_pencairan_anggaran_is_transfers_table.php`, `2025_11_17_034022_add_foreign_on_transfer_pencairan_anggaran.php` |
| Catatan pembayaran dan FK transfer | `2025_11_26_113539_create_pengajuan_anggaran_transfers_table.php`, `2025_11_26_134939_add_foreign_transfer_pencairan_on_pengajuan_anggaran_transfer_table.php` |
| Perubahan lokasi bukti transfer | `2026_05_08_160602_add_bukti_transfer_to_transfer_pencairan_anggaran_table.php`, `2026_05_11_150446_move_bukti_transfer_column.php` |

## Kronologi dan audit trail

1. Penelusuran menemukan total campuran dalam `BudgetPhaseCalculator` dan `BudgetStat`.
2. Aksi persetujuan Finance juga menyimpan tanggal pembayaran melalui `pengajuanAnggaranTransfer()`; keberadaan tanggal tidak memverifikasi mutasi bank.
3. Pengguna memilih tanggal pembayaran Finance sebagai dasar metrik transfer.
4. Implementasi menambahkan metrik Cash diambil dan transfer tercatat, tanpa mengubah state approval atau data finansial.

Tidak ada pembacaan atau perubahan `activity_logs` produksi; tidak ada timestamp/pelaku transaksi individual yang disimpulkan.

## Akar masalah

Label “Total Pencairan & Pengajuan Honor” tidak menjelaskan bahwa bagian non-Cash masih mengikuti rincian pengajuan dan honor dapat belum approved. Label nominal yang sama berpotensi dibaca sebagai pembayaran selesai.

## Perbaikan

Implementasi: [kalkulator pembayaran](../../app/Utils/Budget/BudgetPhaseCalculator.php), [kartu scorecard](../../app/Filament/Widgets/Anggaran/BudgetStatsOverview.php), [rincian modal](../../app/Utils/Scorecard/BudgetScorecardDetailHelper.php), dan [controller rekap web/PDF/Excel](../../app/Http/Controllers/Cetak/CetakProgramKerjaController.php).

- Judul kartu/modal/rekap: “Total Cash Diambil & Pengajuan Non-Cash/Honor (Preparation)”.
- Dua metrik tambahan hanya menggunakan operasional Approved Finance, dengan filter event dan sumber dana yang sama; transfer mensyaratkan tanggal pembayaran terisi.
- `EXISTS` catatan transfer menghindari penggandaan nominal apabila ada beberapa catatan pembayaran.
- Kedua metrik tidak termasuk honor dan tidak mengubah total, serapan, atau rekonsiliasi.
- Controller hanya menghitung rincian pembayaran untuk rekap Preparation, karena fase lain tidak menampilkan informasi tersebut.
- Tidak ada fallback baru atau endpoint baru. Otorisasi mengikuti query event terfilter dan dataset controller yang sudah diotorisasi.

## Verifikasi

- Baseline: `php artisan test tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php --compact`: 40 lulus, 394 assertion setelah autoload dipulihkan melalui Composer.
- Targeted: file yang sama, 41 lulus, 405 assertion, termasuk Cash parsial, transfer tercatat tanpa unggah bukti, transfer tanpa tanggal, filter BOS/unit serta keluaran XLSX/PDF nyata.
- Pada sandbox, eksekusi sempat terhalang hak tulis `bootstrap/cache`; pengujian dilanjutkan di luar sandbox setelah persetujuan.
- Pengujian khusus ekspor: 1 test/13 assertion lulus; workbook nyata dibaca kembali dan memuat Cash Rp 250 serta transfer Rp 300. PDF dua halaman dirender dan diperiksa visual: kedua angka terbaca di halaman kedua tanpa terpotong.
- Full suite pertama: 1.164 lulus, 4 gagal (6.411 assertion). Satu ekspektasi judul lama telah diperbarui; tiga preview cetak fase lain memanggil query pembayaran yang tidak diperlukan. Query dibatasi ke Preparation, tanpa menambah fallback atau mengubah otorisasi.
- Pengujian ulang helper: 11 test/131 assertion lulus. Anti-IDOR: 10 test/154 assertion lulus setelah pembatasan fase.
- Full suite final: `php artisan test --compact` — **1.168 lulus, 6.442 assertion, 0 failure/error**, durasi 1.081,29 detik. Log lokal: `storage/logs/preparation-full-final.log`.
- `git diff --check` dan pemeriksaan tautan dokumentasi lulus. Pemeriksaan visual dilakukan pada PDF hasil fixture; browser aplikasi dengan data pengguna tidak dijalankan.
