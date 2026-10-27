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
