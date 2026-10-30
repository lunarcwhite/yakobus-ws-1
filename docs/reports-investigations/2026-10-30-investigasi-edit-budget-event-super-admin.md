# Akses edit budget event untuk SUPER_ADMIN

- Tanggal: 30 Oktober 2026.
- Pemicu: permintaan pengguna agar SUPER_ADMIN selalu dapat mengedit Event Budget.
- Modul: AnggaranProgramKerjaRelationManager pada Tanggal Pelaksanaan Kegiatan.
- Status: terverifikasi melalui targeted test, test kanal hilir dan full suite; browser interaktif belum diperiksa.

## Ringkasan

`isReadOnly()` sebelumnya hanya mengizinkan PIC/PIC_EVENT pemilik event atau MANAJEMEN dalam unit yang sama, kemudian mengunci proposal selain yang ditolak. SUPER_ADMIN tidak memperoleh pengecualian sehingga EditAction ditolak sebelum pemeriksaan policy.

## Entitas dan cakupan

Entitas terkait: User, Employee, ProgramKerja, TanggalPelaksanaanKegiatan, ApprovalProposal dan AnggaranProgramKerja. Perbaikan berlaku umum, tanpa perubahan data produksi atau record tertentu.

## Kronologi dan audit trail

Investigasi dilakukan pada kode dan fixture pengujian. Tidak ada mutasi data produksi atau pemeriksaan log aktivitas produksi; tidak ada klaim tentang pelaku maupun waktu perubahan historis.

## Akar masalah

Filament memanggil `isReadOnly()` sebelum policy update pada `getDefaultActionAuthorizationResponse()`. Global Gate SUPER_ADMIN yang sudah tersedia tidak dapat melewati penolakan tersebut. Role SUPER_ADMIN juga tidak termasuk dalam perhitungan `$canEdit` sebelumnya.

## Perbaikan

Tambahkan pengecualian SUPER_ADMIN di awal `isReadOnly()`, sebelum evaluasi pegawai, unit dan proposal. Pengguna tanpa autentikasi ditolak secara eksplisit. Aturan PIC/PIC_EVENT dan MANAJEMEN tetap berlaku. Validasi form, callback penyimpanan, perhitungan dan status approval tidak diubah.

Karena `isReadOnly()` merupakan gate bersama Filament, SUPER_ADMIN juga tidak lagi terkunci oleh gate ini untuk CreateAction/DeleteAction yang sudah terdaftar; policy dan validasi masing-masing aksi tetap berlaku. Tidak ada endpoint baru atau bypass query organisasi untuk role lain.

## Penelusuran hilir

EditAction tetap memakai penyimpanan Eloquent dan callback `updateLinimasa()` yang sama. Anggaran aktif tetap menjadi sumber Planning; snapshot Design tidak diubah oleh pengecualian akses ini. Model tetap menjalankan kalkulasi total dan invalidasi cache yang sudah ada.

Header `cetak_proposal` mengarah ke route `submit.perencanaan.budget`; controller `SubmitPerencanaanProjectController::submitPerencanaanBudget()` membaca anggaran aktif untuk Planning dan snapshot untuk Design. Query, parameter, template PDF, rekap dan eksportir tidak dimodifikasi.

## Verifikasi

- Baseline: `php artisan test tests/Unit/Budget/SuperAdminBudgetInsertionTest.php tests/Unit/Event/SuperAdminBudgetResetTest.php --compact`: 13 test, 90 assertion lulus.
- Test akses: `php artisan test tests/Feature/Security/EventBudgetEditAccessTest.php --compact`: 25 test, 59 assertion lulus. Menguji semua case StatusApprovalProposal dan tanpa proposal, tanpa keanggotaan pegawai/unit, otorisasi EditAction Filament, pembatasan role lain dan pengguna tanpa login.
- Fixture otorisasi memakai migration permission resmi; kegagalan awal karena fixture permission belum disiapkan telah diperbaiki pada test.
- Targeted versi akhir: `php artisan test tests/Feature/Security/EventBudgetEditAccessTest.php tests/Unit/Budget/SuperAdminBudgetInsertionTest.php tests/Unit/Event/SuperAdminBudgetResetTest.php --compact`: 38 test, 149 assertion lulus.
- Cetak budget dan anti-IDOR: `php artisan test tests/Feature/Security/UrlAntiIdorAccessTest.php --filter="budget" --compact`: 6 test, 46 assertion lulus; meliputi Planning/Design dan penolakan lintas unit.
- `CetakProgramKerjaTest` dan `RekapBudgetSummaryTest` lulus pada eksekusi gabungan, termasuk output PDF aktual serta format HTML/PDF/Excel. Eksekusi gabungan awal masih mengandung 14 kegagalan fixture permission test baru; targeted versi akhir di atas membuktikan perbaikannya.
- PHP lint kedua file PHP dan `git diff --check` lulus.
- Full suite versi akhir: `php artisan test --compact`: **2.065 test, 13.274 assertion lulus**, exit code 0, durasi 2.166,88 detik. Log lokal: `storage/logs/super-admin-event-budget-full-suite.log` (tidak di-commit). Percobaan sandbox sempat gagal membuka bootstrap `vendor/autoload.php`; suite dijalankan kembali di luar sandbox. Percobaan full suite sebelum perbaikan fixture dihentikan dan diganti eksekusi versi akhir.
- Browser interaktif tidak diperiksa; bukti akses berasal dari method asli dan respons otorisasi EditAction Filament.
