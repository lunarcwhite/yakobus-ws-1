# Planning aktif, riwayat event nonaktif dan penutupan Preparation

## Hasil

Planning berjalan konsisten mengecualikan event Non Active untuk seluruh role. Design dan anggaran asli tetap tersimpan. Dashboard Preparation ditutup sementara untuk seluruh role melalui konfigurasi, termasuk akses langsung dan ekspor.

Ringkasan Dashboard Anggaran menggunakan tiga kartu ringkas dengan penjelasan cakupan pada panel terpisah. Tabel Event Nonaktif berada paling bawah, setelah Monitoring Budget. Kolom event/ID, project/unit dan nominal membantu perbandingan; aksi Rincian Anggaran membuka sumber asli beserta ID baris, item, sumber dana dan nominal. Status tersedia sebagai kolom pilihan. Dataset dan total mengikuti filter dashboard, bukan hanya halaman pagination.

## Penelusuran dan kanal hilir

- Kalkulator Planning, subquery agregasi, BudgetStat, rekonsiliasi dan kolom Planning Project memakai aturan event aktif yang sama. QueryUtils global dipertahankan agar halaman pengelolaan event nonaktif tetap berfungsi.
- Riwayat nonaktif menggunakan dataset terotorisasi dengan filter tahun/unit/approval project/proposal/sumber yang sama. Aksi modal memeriksa ulang keanggotaan event dalam cakupan server.
- Rekap PDF dan Excel memisahkan nominal nonaktif dari Planning; memuat jumlah, nominal sebelum pengecualian dan rincian ID sumber. Excel mempertahankan nilai numerik.
- Penutupan Preparation berlaku melalui konfigurasi `budget.preparation_dashboard_enabled=false`, pemeriksaan halaman/navigation dan service laporan. Penolakan halaman admin mengikuti handler 403 aplikasi yang mengalihkan ke `/admin`; ekspor tetap 403.

Pemeriksaan read-only database lokal, seluruh sumber dengan approval project ED: Planning kartu dan rekonsiliasi sama-sama Rp5.325.291.940. Riwayat empat event Rp8.985.000. Dengan semua status project, Planning Rp5.336.686.940 dan sebelum pengecualian Rp5.345.671.940. Karena itu status approval project harus sama ketika membandingkan halaman.

Riwayat: #710 Community Event 2 Rp3.705.000 (baris 5668–5671); #712 Branding Performance 2 Rp2.100.000 (5674–5675); #713 Branding Performance 3 Rp2.100.000 (5676–5677); #404 Rapat Awal Tahun Rp1.080.000 (8916).

## Verifikasi

Baseline: 72 tes, 671 assertions lulus. Targeted akhir: 231 tes, 1.824 assertions lulus, meliputi Preparation/penutupan, budget, Scorecard, cetak dan anti-IDOR. Tes baru mengeksekusi widget/kolom/action Filament asli, alokasi cakupan, akses lintas role, PDF dan XLSX fisik.

Pratinjau lokal memakai view/widget aplikasi dan data database read-only: tema terang desktop, tema gelap layar 390 px, tiga kartu masing-masing 136 px, tidak ada overflow halaman (375 px client/scroll width). Modal Community Event 2 menampilkan empat sumber dengan total Rp3.705.000. Pratinjau ini bukan halaman dashboard penuh dalam sesi login pengguna; urutan widget paling bawah diverifikasi melalui konfigurasi halaman dan test.

PDF fixture dua halaman dirender dengan Poppler dan diperiksa visual: penjelasan/rincian nonaktif terpisah dari Planning nol dan Design tetap Rp3.000,67. Dokumen Excel fisik dan nilai numeriknya diperiksa oleh feature test. Bukti lokal tersimpan di `storage/framework/testing/dashboard-preparation/` (diabaikan Git).

Full suite: **1.773 tes, 10.538 assertions lulus**, 0 failure/error, durasi 1.005,99 detik. Log: `explanation-full-suite.log`; targeted: `explanation-regression-final.log`. Pemeriksaan whitespace staged, lint PHP widget dan tautan laporan lulus.

Schema fisik lokal diverifikasi read-only melalui Schema::getColumns: event `id_program_kerja` bigint nullable, `is_active` tinyint nonnullable; anggaran `id_tanggal_pelaksanaan_kegiatan`/`id_sumber_dana` bigint nullable dan `total_budget_line` decimal(18,5) nullable. FK project diverifikasi pada migration 2025_11_07_083606. XML XLSX mempertahankan nominal 3000.66666 sebagai sel numerik B24–B26 dan total Design B34, sedangkan Planning bernilai nol. Pemeriksaan metadata database awal diblokir sandbox socket; pengulangan read-only dengan izin eksekusi berhasil.

## Referensi

- [Kontrak fase budget](../alur-phase/budget_phase.md)
- [Dashboard Preparation](../alur-phase/dashboard_preparation.md)
- [Widget riwayat](../../app/Filament/Widgets/Anggaran/InactiveBudgetEvents.php)
- [Test sinkronisasi dashboard/dokumen](../../tests/Feature/Scorecard/ScorecardDashboardAnggaranSyncAuditTest.php)
- [Test penutupan Preparation](../../tests/Feature/Budget/DashboardPreparationAvailabilityTest.php)
