# Investigasi selisih Planning antardashboard

- Tanggal audit: 2026-10-27 (Asia/Jakarta).
- Pemicu: pengguna melaporkan Planning Dashboard Preparation Rp5.325.291.940 dan Dashboard Anggaran Rp5.334.276.940.
- Status: penyebab dan nominal selisih terverifikasi; belum mengubah kontrak/kode aplikasi.
- Modul: Dashboard Anggaran, Dashboard Preparation, kalkulasi Planning dan konsumen PDF/Excel.

## Ringkasan eksekutif

Selisih tepat Rp8.985.000 berasal dari sembilan baris anggaran pada empat event berstatus NON_ACTIVE (is_active=0). Tidak ada baris tambahan pada Preparation yang tidak dimiliki dataset Planning lama. Dengan tahun pelajaran, unit, approval project dan cakupan semua sumber/investasi yang sama, query lama tetap menghitung keempat event; query baru mengecualikannya.

Ini perbedaan perlakuan status event, bukan pembulatan atau perbedaan nominal tersimpan. Aturan bisnis apakah budget event nonaktif termasuk Planning berjalan belum diputuskan secara eksplisit dalam diskusi pemisahan dashboard; angka tidak diubah sepihak hanya untuk membuat total sama.

## Data dan entitas terdampak

Tahun pelajaran ID 1; konteks akun Finance lintas unit; hanya project Approved Executive Director; Approved Planning nonaktif; seluruh BOS/non-BOS dan investasi/non-investasi; tanpa pencarian.

| Event ID | Event | Project | Planning | ID baris anggaran |
|---|---|---|---:|---|
| 710 | Community Event 2 | Community Activation - Seminar & Events | Rp3.705.000 | 5668, 5669, 5670, 5671 |
| 712 | Branding Performance 2 | Community Activation - Seminar & Events | Rp2.100.000 | 5674, 5675 |
| 713 | Branding Performance 3 | Community Activation - Seminar & Events | Rp2.100.000 | 5676, 5677 |
| 404 | Rapat Awal Tahun | Rapat Pleno | Rp1.080.000 | 8916 |

Seluruh event di atas memiliki is_active=0. Project Community Activation - Seminar & Events ber-ID 272, Project Rapat Pleno ber-ID 300. Sumber nominal: anggaran_program_kerja.total_budget_line, melalui FK id_tanggal_pelaksanaan_kegiatan dan id_program_kerja yang sudah diverifikasi pada schema fisik sesi implementasi.

Rp5.334.276.940 - Rp8.985.000 = Rp5.325.291.940.

## Kronologi dan audit trail

Audit membaca snapshot database lokal dan membandingkan ID baris sumber, tanpa mengubah transaksi, status event, approval atau pembayaran. Riwayat siapa/kapan menonaktifkan event di activity_log tidak diaudit pada sesi ini; tidak ada kesimpulan mengenai pelaku atau waktu perubahan status.

## Analisis akar masalah

[PreparationBudgetReport](../../app/Services/Budget/PreparationBudgetReport.php) membangun event dengan is_active != NON_ACTIVE sebelum mengambil baris Planning.

[BudgetStat::getBudgetStats](../../app/Utils/Budget/BudgetStat.php) memakai [QueryUtils::applyAccessControl](../../app/Utils/Database/QueryUtils.php). Untuk role lintas unit tanpa simulasi organisasi, QueryUtils mengembalikan query lebih awal. Akibatnya, eksekusi tidak mencapai excludeNonActiveEvents() di akhir method. Untuk role unit, pengecualian event nonaktif dapat diterapkan. Bypass ACL dengan demikian sekaligus melewati pembatasan status event.

Dokumentasi [penonaktifan event](../alur-phase/nonaktif-event-flow-analysis.md) menjelaskan NON_ACTIVE sebagai status final dan penonaktifan hanya boleh diajukan sebelum ada pengajuan pencairan. Dokumen tersebut tidak menetapkan secara eksplisit perlakuan angka Planning pada seluruh dashboard. Karena itu, penyelarasan perlu menjelaskan kontrak bisnis, bukan hanya mengejar kesamaan total.

## Rekomendasi dan tindakan berikutnya

Rekomendasi: Planning berjalan menggunakan event yang belum dinonaktifkan. Anggaran event nonaktif tetap tersimpan dan dapat disajikan sebagai rincian historis/anggaran dibatalkan yang terpisah. Jika keputusan ini dipakai, selaraskan Dashboard Anggaran lama beserta grafik, monitoring, modal, rekap web/PDF/Excel; Planning semua sumber menjadi Rp5.325.291.940 pada snapshot ini.

Alternatif bisnis: bila pengguna menghendaki Planning tetap mencakup event nonaktif, definisi dan label tersebut perlu diterapkan eksplisit pada semua kanal; total pada snapshot menjadi Rp5.334.276.940. Jangan memasukkannya kembali ke Preparation secara diam-diam sebagai fallback.

Jangan mengubah bypass QueryUtils secara global tanpa menginventarisasi konsumen yang memang perlu melihat event nonaktif, termasuk halaman Nonaktif Event dan penggunaan includeNonActiveEvent. Perbaikan terbatas pada kanal budget atau pengecualian eksplisit untuk konsumen lain harus dipilih setelah kontrak ditetapkan.

## Hasil verifikasi

- Audit read-only mereproduksi kedua total persis dan mengidentifikasi sembilan baris selisih; jumlahnya Rp8.985.000.
- ID baris lama minus baru sesuai tabel; ID baris baru minus lama kosong.
- Baseline: php artisan test tests/Feature/Budget/DashboardPreparationTest.php tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php --compact: 60 test / 601 assertion lulus.
- Tidak ada perubahan perilaku aplikasi pada sesi ini. Full suite tidak dijalankan ulang untuk perubahan dokumentasi saja. Pemeriksaan tautan dan diff dokumentasi dilakukan sebelum commit.


## Tambahan: total Planning pada halaman Project

Pengguna kemudian melaporkan Total Planning pada `/admin/program-kerjas` sebesar Rp5.345.671.940 dan memberikan screenshot dengan keterangan bahwa seluruh status project dihitung. Pengguna mengonfirmasi penyebab tambahan berasal dari status approval.

Query halaman Project direproduksi read-only dengan seluruh project pada hasil scope sesi (300 project). [BudgetReconciliation::tableSummary](../../app/Utils/Budget/BudgetReconciliation.php) meneruskan ID project yang tampil dan tidak menambahkan syarat Approved Executive Director. Nilai hasil query persis sesuai screenshot: Planning Rp5.345.671.940 dan Approved Planning Rp2.574.383.440.

Selisih terhadap Dashboard Anggaran Rp11.395.000 berasal dari 19 baris anggaran pada 14 project yang belum berstatus Approved Executive Director:

| Status project | Planning |
|---|---:|
| Pending | Rp6.150.000 |
| Rejected By Head Unit/Division | Rp245.000 |
| Submitted to Executive Director | Rp5.000.000 |

| **Total** | **Rp11.395.000** |

Rincian sumber:

| Project ID | Project | Status | Planning | ID baris anggaran |
|---|---|---|---:|---|
| 391 | Perayaan Natal | Pending | Rp210.000 | 5049 |
| 402 | Cooking Class! | Pending | Rp1.200.000 | 6609 |
| 404 | Daycare's Birthday Celebration | Pending | Rp500.000 | 6610, 6611 |
| 403 | Kegiatan Makan Bersama | Pending | Rp900.000 | 6612 |
| 411 | Merchandise Daycare | Pending | Rp1.500.000 | 6613 |
| 401 | Perayaan 17 Agustus | Pending | Rp210.000 | 6633 |
| 398 | Perayaan Hari Ayah | Pending | Rp200.000 | 6666 |
| 400 | Perayaan Hari Ibu Nasional | Pending | Rp200.000 | 6667 |
| 396 | Perayaan Hari Kartini | Pending | Rp150.000 | 6668, 6669 |
| 407 | Sharing and Evaluation Session | Pending | Rp525.000 | 6695 |
| 379 | Perayaan Paskah  | Pending | Rp310.000 | 6698 |
| 406 | Professional Development Day: Self Management | Rejected By Head Unit/Division | Rp245.000 | 7523, 7524 |
| 405 | Professional Development Day: Daycare's Room Management | Pending | Rp245.000 | 7525, 7526 |
| 458 | Pra Raker 2027 | Submitted to Executive Director | Rp5.000.000 | 9265, 9266 |

Rekonsiliasi tiga angka:

1. Semua status project pada halaman Project: Rp5.345.671.940.
2. Dikurangi project yang belum Approved Executive Director Rp11.395.000: Rp5.334.276.940 (Dashboard Anggaran lama pada cakupan audit).
3. Dikurangi event Non Active Rp8.985.000: Rp5.325.291.940 (Dashboard Preparation dengan filter approval project aktif).

Selisih status approval adalah perbedaan cakupan filter yang dapat dijelaskan, terpisah dari perbedaan perlakuan event Non Active pada temuan awal. Label Approved Planning pada kartu rekonsiliasi mengacu pada approval proposal event, bukan sinonim approval Executive Director pada project. Tidak ada perubahan nominal, status atau kode aplikasi dalam audit tambahan ini.
