# Ringkasan Approved Planning pada Rekonsiliasi Budget

- Tanggal: 2026-10-22
- Pemicu: permintaan tambahan total budget proposal disetujui pada ringkasan anggaran.
- Status: terverifikasi; seluruh 1.185 test / 6.674 assertion lulus.
- Modul: Dashboard Anggaran, Program Kerja, Anggaran Program Kerja, Approval Program Kerja, Ajukan ke PLH, modal scorecard dan rekap web/PDF/Excel.

## Ringkasan

Komponen rekonsiliasi bersama kini menampilkan panel **Total Approved Planning** berikut empat bagian investasi/non-investasi dan SPP/BOS. Nominal berasal dari Planning aktif pada cakupan filter yang sama, dibatasi proposal dengan status `StatusApprovalProposal::readyForPersiapan()`, melalui `BudgetPhaseCalculator::approvedPlanningEventIds()` yang juga digunakan toggle dashboard.

Saat toggle nonaktif, Planning mencakup seluruh proposal sesuai filter dan Approved Planning hanya bagian yang disetujui. Saat toggle aktif, keduanya sama. Design tetap memakai sumber Design yang sudah berlaku. Proposal approval berbeda dari approval project.

## Entitas dan Schema

Tidak ada mutasi data produksi atau perubahan migration. `BudgetReconciliation::fromLines()` mencocokkan ID event dengan proposal disetujui tanpa join yang menggandakan baris budget. Duplikasi proposal tidak menggandakan nominal.

Kolom proposal diverifikasi dari migration `2025_11_18_045533_create_approval_proposals_table.php` dan penambahan FK event `2026_04_22_065625_add_field_id_tanggal_pelaksanaan_kegiatan_on_approval_proposal.php`. Fixture SQLite memakai kolom yang sama. Verifikasi ini tidak menyatakan pengujian runtime pada MySQL produksi.

## Kronologi dan Akar Masalah

Ini penambahan informasi, bukan investigasi transaksi tertentu; tidak ada ID transaksi, pelaku atau mutasi activity log yang diaudit. Penelusuran kode menemukan bahwa tiga lokasi awal menggunakan komponen yang juga dipakai Approval Program Kerja, Ajukan ke PLH dan rekap. Modal scorecard serta controller cetak menggunakan hasil helper yang sama.

Baseline terkait lulus 45 test / 480 assertion. Setelah penambahan fitur, targeted lulus 45 test / 501 assertion. Full suite pertama menemukan 15 kegagalan pada fixture cetak, modal detail, scorecard dan anti-IDOR yang belum memiliki tabel approval proposal. Keempat fixture dilengkapi sesuai schema; tidak ada assertion bisnis yang dilonggarkan atau fallback schema pada aplikasi.

## Implementasi dan Kanal Hilir

- [Helper rekonsiliasi](../../app/Utils/Budget/BudgetReconciliation.php): menambah matriks `approved_planning`, total dan selisih pembulatan.
- [Komponen web](../../resources/views/filament/widgets/anggaran/budget-reconciliation.blade.php): panel tambahan dengan CSS terpusat yang sudah mendukung tema terang/gelap.
- [PDF](../../resources/views/pdf/budget-reconciliation.blade.php) dan [Excel](../../resources/views/excel/rekap-program-kerja.blade.php): kolom baru pada empat bagian dan total. Nilai Excel tetap numerik.
- Filter, ACL, tahun dan pencarian tetap berasal dari query/data sumber yang sudah dipakai pemanggil; tidak ada endpoint baru atau perubahan parameter ekspor.

## Bukti Verifikasi

- Baseline: `php artisan test tests/Unit/Budget/BudgetReconciliationTest.php tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php --compact`: 45 test / 480 assertion lulus.
- Targeted perintah yang sama setelah perubahan: 45 test / 501 assertion lulus.
- Test cetak: 10 test / 65 assertion lulus.
- Test scorecard dan anti-IDOR tambahan: 25 test / 268 assertion lulus.
- Test unit modal detail: 11 test / 131 assertion lulus.
- Test menjalankan closure deskripsi empat tabel, pergantian toggle nonaktif/aktif/nonaktif, pemeriksaan nilai Approved Planning pada XLSX aktual dan render PDF aktual.
- Render dua halaman PDF fixture diperiksa; kolom baru terbaca tanpa tumpang tindih. Pemeriksaan visual browser terautentikasi belum dilakukan.
- Full suite final: **1.185 test / 6.674 assertion lulus**, tanpa failure/error (308,97 detik). Perintah `php artisan test --parallel --processes=4 --compact`; log berada di `storage/framework/testing/budget-sync/approved-summary-full-verified.log`.
- `git diff --check` dan pemeriksaan tautan lokal laporan lulus. Pembacaan bootstrap pengujian gagal di sandbox; seluruh hasil lulus di atas diperoleh melalui eksekusi di luar sandbox yang diizinkan.
