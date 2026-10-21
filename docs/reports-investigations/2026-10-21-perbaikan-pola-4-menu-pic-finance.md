# Perbaikan Pola 4: navigasi PIC dan Finance

> Status lanjutan 21 Oktober 2026: API kalender telah diperbaiki pada [laporan API kalender PIC](2026-10-21-perbaikan-pola-4-api-kalender-pic.md). Dashboard Finance versi pertama juga telah [diimplementasikan](2026-10-21-laporan-implementasi-dashboard-finance.md), dengan kebutuhan redesain masih terbuka pada [backlog](2026-10-21-backlog-tindak-lanjut-pola-2-4-dashboard-finance.md). Pernyataan belum diimplementasikan di bawah menggambarkan kondisi saat pekerjaan navigasi dilakukan.

## 1. Metadata

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Pemicu: tindak lanjut [audit Pola 4](2026-10-21-laporan-audit-pola-4-filter-cakupan-data.md), keputusan pengguna bahwa pembatasan hanya menyembunyikan menu dan PIC_EVENT tetap seperti kondisi saat ini.
- Persetujuan tambahan: pengguna menyetujui menyembunyikan menu Kalender Pendidikan untuk Finance setelah konfirmasi khusus.
- Acuan: commit `f82b501b`, branch `dev`, working tree awal bersih.
- Status: perubahan navigasi selesai; targeted test dan full suite final lulus. API kalender serta dashboard Finance baru tetap di luar implementasi ini.

## 2. Ringkasan eksekutif

Dashboard Penjadwalan tidak diregistrasikan sebagai menu untuk fokus peran PIC. Kalender Pendidikan dan Cetak Rekap Latar Belakang tidak ditampilkan untuk fokus peran Finance. PIC_EVENT tetap memenuhi pemeriksaan role navigasi seperti sebelumnya; permission Shield Dashboard Penjadwalan tetap dievaluasi.

Perubahan hanya menentukan visibilitas menu. Tidak mengubah canAccess, middleware, query, route cetak, API kalender eksternal, filter jenjang, atau data transaksi. Mode Semua Peran tetap dapat menampilkan menu jika pengguna mempunyai peran lain yang diizinkan. Usulan dashboard Finance baru belum diimplementasikan karena tujuan, isi dan alurnya belum ditetapkan.

## 3. Entitas dan jalur terdampak

| Titik | Perubahan |
|---|---|
| [DashboardPenjadwalan](../../app/Filament/Pages/Penjadwalan/DashboardPenjadwalan.php) | shouldRegisterNavigation memeriksa allowlist role tanpa PIC, lalu tetap memanggil pemeriksaan navigasi HasPageShield. canAccess tetap berasal dari trait yang sama. |
| [Kalender Pendidikan](../../app/Filament/Pages/Penjadwalan/KalenderAkademik.php) | shouldRegisterNavigation memakai allowlist tanpa KEUANGAN; parent registration flag tetap dihormati. Ini editor lokal, bukan link Kalender Akademik eksternal. |
| [AdminPanelProvider](../../app/Providers/Filament/AdminPanelProvider.php) | Closure visible Cetak Rekap Latar Belakang memakai allowlist tanpa PIC dan KEUANGAN. Label, URL dan handler cetak tetap. |
| [Test navigasi](../../tests/Feature/Navigation/Pola4MenuVisibilityTest.php) | Mengevaluasi method halaman serta closure visible item navigasi panel yang sebenarnya. |

Pemeriksaan memakai hasRole yang mengikuti role aktif/simulasi. Tidak melakukan query manual tabel role untuk menentukan visibilitas. Guest tidak memperoleh ketiga menu. Tidak ada record produksi atau ID organisasi yang disunting.

## 4. Kronologi dan audit trail

1. Memeriksa status repository dan implementasi Shield/navigasi yang berlaku.
2. Baseline role switcher dan scorecard penjadwalan: 17 test, 131 assertion lulus.
3. Meminta dan menerima persetujuan khusus menu Kalender Pendidikan Finance, sesuai instruksi konfirmasi perubahan kalender.
4. Mengubah tiga titik registrasi/visibilitas menu, lalu menjalankan test role nyata dengan relasi role yang sudah dimuat di memori.
5. Menjalankan targeted test dan full suite sebelum commit.

Tidak mengakses activity_log atau database produksi. Tidak ada mutasi status, dispatch job, notifikasi bisnis, atau backfill permission. Test navigasi tidak membuat schema buatan dan tidak mematikan mass-assignment guard.

## 5. Analisis dan batas cakupan

Navigasi sebelumnya mengikuti permission Shield atau pengecualian PIC saja, sehingga role Finance masih memperoleh menu dokumen yang tidak dibutuhkan. allowlist eksplisit memberi perilaku sesuai peran aktif dan menghindari hilangnya hak peran lain pada mode gabungan.

Aliran hilir perubahan ini adalah registrasi menu/tautan. Target tautan dan pemeriksaan akses langsung dipertahankan; tidak ada parameter filter atau dataset yang diubah, sehingga tidak ada perubahan keluaran PDF/Excel/API yang perlu direkonsiliasi ulang. Test memeriksa canAccess tetap true pada pengguna dengan izin, meskipun menu disembunyikan, serta false ketika Shield menolak Dashboard Penjadwalan. Ini verifikasi kontrak akses halaman, bukan klaim request HTTP penuh ke seluruh halaman/cetakan telah dijalankan.

API kalender dan filter jenjang tetap menunggu konfirmasi perubahan konkret. Nomor 3 terkait token/cache ditunda sesuai instruksi pengguna. Tidak mengimplementasikan ulang ekspor rekap yang sudah lulus paritas, sisa definisi angka Pola 2, atau warna/ikon Pola 3.

## 6. Verifikasi

- Baseline: `php artisan test tests/Unit/Sso/RoleSwitcherContextTest.php tests/Feature/Scorecard/PenjadwalanScorecardDashboardTest.php --compact` → 17 test, 131 assertion lulus.
- Targeted: `php artisan test tests/Feature/Navigation/Pola4MenuVisibilityTest.php tests/Unit/Sso/RoleSwitcherContextTest.php tests/Feature/Scorecard/PenjadwalanScorecardDashboardTest.php --compact` → 29 test, 197 assertion lulus, exit code 0.
- Test baru: 12 test, 66 assertion; PIC, Finance, PIC_EVENT, UNIT, peran gabungan, fokus role, simulasi SUPER_ADMIN, guest, dan permission Shield ditolak. Closure item navigasi panel dievaluasi langsung.
- Full suite final di luar sandbox: `php artisan test --parallel --processes=4 --compact` → **1.106 test, 5.898 assertion lulus**, exit code 0, durasi 147,64 detik. Log lokal: `storage/framework/testing/pola4-menu/full-suite-final.log`. Paralelisasi ini hanya proses test, bukan delegasi agent.
- Run full suite awal dalam sandbox (`php artisan test --parallel --processes=4 --compact`) selesai dengan 1.100 passed, 6 failed, 5.865 assertion, durasi 536,82 detik. Kegagalan berada pada pembacaan file Excel/HTML sementara serta unduhan OpenAPI/sample Excel, termasuk pesan File must be readable dan Could not open ... for reading. Tidak ada kegagalan test navigasi baru. Log: `storage/framework/testing/pola4-menu/full-suite.log`. Run diulang di luar sandbox melalui izin, tanpa mengubah kode aplikasi lain atau melonggarkan assert; hasil run awal tidak dihitung sebagai lulus.
- Pemeriksaan sintaks PHP, tautan lokal laporan dan git diff --check dilakukan sebelum commit.
- Tidak ada inspeksi browser/login produksi. Visibilitas diuji melalui method registrasi dan closure Filament yang sebenarnya; tidak ada perubahan layout atau Blade.

## 7. Tindak lanjut

Dashboard Finance baru merupakan usulan terpisah: calon isi yang perlu disepakati adalah antrean proposal, event beranggaran dan LPJ, memakai otorisasi/filter fase yang berlaku. Belum menambah model, service, query atau halaman baru berdasarkan usulan ini.
